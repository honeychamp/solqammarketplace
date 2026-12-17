<?php

namespace App\Services\Card;

use App\Models\DukandarProfileModel;
use App\Models\DukandarScanModel;
use App\Models\SolqamCardModel;
use App\Models\UserModel;
use App\Services\Platform\SchemaHeal;
use App\Services\Sms\SmsNotifier;
use App\Services\Wallet\WalletService;
use Config\Database;
use RuntimeException;

class CardNetworkService
{
    public const CASHBACK_PERCENT = 5.0;
    public const MIN_BILL         = 50.0;
    public const MAX_BILL         = 500000.0;
    public const MAX_SCANS_DAY    = 0;
    public const MAX_CREDIT_DAY   = 10000.0;
    public const CVV_REQUIRED_AT  = 5000.0;
    public const PAN_PREFIX       = '8808';

    public const CATEGORIES = [
        'Grocery',
        'Pharmacy',
        'Fashion',
        'Electronics',
        'Restaurant',
        'Mobile',
        'Hardware',
        'Beauty',
        'Fuel',
        'General',
    ];

    public const SERVICES = [
        ['slug' => 'health', 'name' => 'Solqam Health', 'icon' => 'bi-heart-pulse', 'blurb' => 'Clinics, labs and pharmacy partners. Pay with Solqam credits when live.', 'url' => ''],
        ['slug' => 'ride', 'name' => 'Solqam Ride', 'icon' => 'bi-car-front', 'blurb' => 'City rides billed to your Solqam Card wallet.', 'url' => ''],
        ['slug' => 'education', 'name' => 'Solqam Education', 'icon' => 'bi-mortarboard', 'blurb' => 'Courses and tuition partners that accept Solqam credits.', 'url' => ''],
        ['slug' => 'bills', 'name' => 'Solqam Bills', 'icon' => 'bi-receipt', 'blurb' => 'Utility and mobile load — credits apply at checkout.', 'url' => ''],
        ['slug' => 'grocery', 'name' => 'Solqam Grocery', 'icon' => 'bi-basket', 'blurb' => 'Neighbourhood stores on the Solqam Card network.', 'url' => '/card/shops'],
    ];

    protected SolqamCardModel $cards;
    protected DukandarProfileModel $shops;
    protected DukandarScanModel $scans;
    protected WalletService $wallet;

    public function __construct()
    {
        SchemaHeal::ensureCardNetwork();
        $this->cards  = new SolqamCardModel();
        $this->shops  = new DukandarProfileModel();
        $this->scans  = new DukandarScanModel();
        $this->wallet = new WalletService();
        $this->syncMonthlyPaymentBlocks();
    }

    public function issueCard(int $userId): array
    {
        if ($userId < 1) {
            throw new RuntimeException('Sign in to open your Solqam Card.');
        }
        $existing = $this->cards->forUser($userId);
        if ($existing) {
            return $this->hydrateCard($existing, $userId);
        }
        for ($i = 0; $i < 8; $i++) {
            $code = 'SQC-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            if (! $this->cards->byCode($code)) {
                $this->cards->insert([
                    'user_id'   => $userId,
                    'card_code' => $code,
                    'status'    => 'active',
                    'issued_at' => date('Y-m-d H:i:s'),
                ]);

                return $this->hydrateCard($this->cards->forUser($userId) ?? [], $userId);
            }
        }

        throw new RuntimeException('Could not issue a Solqam Card. Try again.');
    }

    public function customerDashboard(int $userId): array
    {
        $card    = $this->issueCard($userId);
        $balance = $this->wallet->getBalance($userId);
        $pending = $this->pendingCreditsForCustomer($userId);
        $ledger  = $this->wallet->getTransactions($userId, 40);
        $holds   = $this->scans
            ->select('dukandar_scans.*, dukandar_profiles.shop_name, dukandar_profiles.city as shop_city')
            ->join('dukandar_profiles', 'dukandar_profiles.id = dukandar_scans.dukandar_id', 'left')
            ->where('dukandar_scans.customer_user_id', $userId)
            ->whereIn('dukandar_scans.status', ['pending_payment', 'processing'])
            ->orderBy('dukandar_scans.created_at', 'ASC')
            ->orderBy('dukandar_scans.id', 'ASC')
            ->findAll(40);
        $insights = $this->customerInsights($userId);
        $card['tier'] = $insights['tier'];
        if (($card['id'] ?? 0) && ($card['tier'] ?? '') !== ($insights['tier'] ?? '')) {
            try {
                $this->cards->update((int) $card['id'], ['tier' => $insights['tier']]);
            } catch (\Throwable $e) {
            }
        }
        $visitsHistory = $this->scans
            ->select('dukandar_scans.*, dukandar_profiles.shop_name, dukandar_profiles.city as shop_city, dukandar_profiles.category')
            ->join('dukandar_profiles', 'dukandar_profiles.id = dukandar_scans.dukandar_id', 'left')
            ->where('dukandar_scans.customer_user_id', $userId)
            ->orderBy('dukandar_scans.id', 'DESC')
            ->findAll(12);

        return [
            'card'           => $card,
            'balance'        => $balance,
            'pending'        => $pending,
            'available'      => $balance,
            'ledger'         => $ledger,
            'holds'          => $holds,
            'visits_history' => $visitsHistory,
            'share_url'      => (string) ($card['share_url'] ?? ''),
            'services'       => self::SERVICES,
            'categories'     => array_column(SolqamGeoCatalog::merchantCategories(), 'name') ?: self::CATEGORIES,
            'insights'       => $insights,
            'qrPayload'      => (string) ($card['share_url'] ?? $card['qr'] ?? ''),
            'cvvRequiredAt'  => 0,
        ];
    }

    public function freeze(int $userId, bool $frozen): void
    {
        $card = $this->issueCard($userId);
        $this->cards->update((int) $card['id'], [
            'frozen_at' => $frozen ? date('Y-m-d H:i:s') : null,
            'status'    => $frozen ? 'frozen' : 'active',
        ]);
    }

    public function setPin(int $userId, string $pin): void
    {
        $pin = preg_replace('/\D+/', '', $pin) ?? '';
        if (! preg_match('/^\d{4}$/', $pin)) {
            throw new RuntimeException('PIN must be exactly 4 digits.');
        }
        $card = $this->issueCard($userId);
        $this->cards->update((int) $card['id'], [
            'pin_hash' => password_hash($pin, PASSWORD_DEFAULT),
        ]);
    }

    public function rotateCvv(int $userId): string
    {
        $card = $this->issueCard($userId);
        $cvv  = str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
        $this->cards->update((int) $card['id'], ['cvv' => $cvv]);

        return $cvv;
    }

    public function customerInsights(int $userId): array
    {
        $db     = Database::connect();
        $month  = $db->table('dukandar_scans')
            ->selectSum('credit_amount', 'total')
            ->where('customer_user_id', $userId)
            ->where('status', 'released')
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->get()->getRowArray();
        $life   = $db->table('dukandar_scans')
            ->selectSum('credit_amount', 'total')
            ->where('customer_user_id', $userId)
            ->where('status', 'released')
            ->get()->getRowArray();
        $today  = $db->table('dukandar_scans')
            ->selectSum('credit_amount', 'total')
            ->where('customer_user_id', $userId)
            ->where('created_at >=', date('Y-m-d 00:00:00'))
            ->whereNotIn('status', ['rejected'])
            ->get()->getRowArray();
        $visits = (int) $db->table('dukandar_scans')->where('customer_user_id', $userId)->countAllResults();
        $earned = round((float) ($life['total'] ?? 0), 2);
        $tier   = 'blue';
        if ($earned >= 15000) {
            $tier = 'platinum';
        } elseif ($earned >= 2000) {
            $tier = 'gold';
        }
        $todayUsed = round((float) ($today['total'] ?? 0), 2);

        return [
            'month_earned'    => round((float) ($month['total'] ?? 0), 2),
            'lifetime_earned' => $earned,
            'visits'          => $visits,
            'today_used'      => $todayUsed,
            'today_left'      => max(0, round(self::MAX_CREDIT_DAY - $todayUsed, 2)),
            'tier'            => $tier,
            'tier_label'      => $tier === 'platinum' ? 'Platinum' : ($tier === 'gold' ? 'Gold' : 'Blue'),
        ];
    }

    public function pendingCreditsForCustomer(int $userId): float
    {
        $row = Database::connect()->query(
            'SELECT COALESCE(SUM(GREATEST(credit_amount - COALESCE(paid_amount, 0) - COALESCE(queued_amount, 0), 0)), 0) AS total
             FROM dukandar_scans
             WHERE customer_user_id = ?
               AND status IN ("pending_payment", "processing")',
            [$userId]
        )->getRowArray();

        return round((float) ($row['total'] ?? 0), 2);
    }

    public function shops(array $filters = []): array
    {
        $rows  = $this->shops->publicDirectory($filters);
        $place = $this->activePlacementMap();
        foreach ($rows as $i => &$row) {
            $id = (int) ($row['id'] ?? 0);
            $p  = $place[$id] ?? [];
            $row['boost_active']     = ! empty($p['boost']);
            $row['spotlight_active'] = ! empty($p['spotlight']);
            $row['boost_until']      = $p['boost_until'] ?? null;
            $row['spotlight_until']  = $p['spotlight_until'] ?? null;
            $row['_ord']             = $i;
        }
        unset($row);
        usort($rows, static function (array $a, array $b): int {
            $sa = ! empty($a['spotlight_active']) ? 1 : 0;
            $sb = ! empty($b['spotlight_active']) ? 1 : 0;
            if ($sa !== $sb) {
                return $sb <=> $sa;
            }
            $ba = ! empty($a['boost_active']) ? 1 : 0;
            $bb = ! empty($b['boost_active']) ? 1 : 0;
            if ($ba !== $bb) {
                return $bb <=> $ba;
            }

            return ((int) ($a['_ord'] ?? 0)) <=> ((int) ($b['_ord'] ?? 0));
        });
        foreach ($rows as &$row) {
            unset($row['_ord']);
        }
        unset($row);

        if (($filters['near'] ?? '') === 'nearby') {
            $hasCity = trim((string) ($filters['near_city'] ?? '')) !== '';
            $hasGps  = isset($filters['lat']) && $filters['lat'] !== null && $filters['lat'] !== ''
                && isset($filters['lng']) && $filters['lng'] !== null && $filters['lng'] !== '';
            if ($hasCity || $hasGps) {
                $rows = array_values(array_filter($rows, static function (array $row) use ($hasCity, $hasGps): bool {
                    if (! empty($row['near_city'])) {
                        return true;
                    }
                    $km = $row['distance_km'] ?? null;
                    if ($km !== null) {
                        return (float) $km <= 25;
                    }

                    return $hasGps && ! $hasCity;
                }));
            }
        }

        return $rows;
    }

    /**
     * Live Nearby Boost and Shop Spotlight windows, keyed by shop id.
     *
     * @return array<int, array{boost:bool,spotlight:bool,boost_until:?string,spotlight_until:?string}>
     */
    public function activePlacementMap(): array
    {
        SchemaHeal::ensureCardNetwork();
        $db = Database::connect();
        if (! $db->tableExists('dukandar_marketing_orders')) {
            return [];
        }
        $now = date('Y-m-d H:i:s');
        $db->table('dukandar_marketing_orders')
            ->where('status', 'active')
            ->where('ends_at <', $now)
            ->update(['status' => 'expired']);
        $rows = $db->table('dukandar_marketing_orders')
            ->where('status', 'active')
            ->where('ends_at >=', $now)
            ->whereIn('package_code', ['boost_nearby', 'spotlight'])
            ->get()->getResultArray();
        $map = [];
        foreach ($rows as $r) {
            $id = (int) ($r['dukandar_id'] ?? 0);
            if ($id < 1) {
                continue;
            }
            if (! isset($map[$id])) {
                $map[$id] = [
                    'boost'           => false,
                    'spotlight'       => false,
                    'boost_until'     => null,
                    'spotlight_until' => null,
                ];
            }
            if (($r['package_code'] ?? '') === 'boost_nearby') {
                $map[$id]['boost']       = true;
                $map[$id]['boost_until'] = (string) ($r['ends_at'] ?? '');
            }
            if (($r['package_code'] ?? '') === 'spotlight') {
                $map[$id]['spotlight']       = true;
                $map[$id]['spotlight_until'] = (string) ($r['ends_at'] ?? '');
            }
        }

        return $map;
    }

    /** @return array{boost:bool,spotlight:bool,boost_until:?string,spotlight_until:?string} */
    public function shopPlacement(int $dukandarId): array
    {
        $empty = ['boost' => false, 'spotlight' => false, 'boost_until' => null, 'spotlight_until' => null];
        if ($dukandarId < 1) {
            return $empty;
        }

        return $this->activePlacementMap()[$dukandarId] ?? $empty;
    }

    public function cities(): array
    {
        $rows = Database::connect()->table('dukandar_profiles')
            ->select('city')
            ->where('approval_status', 'approved')
            ->where('city !=', '')
            ->groupBy('city')
            ->orderBy('city', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_filter(array_map(static fn ($r) => (string) ($r['city'] ?? ''), $rows)));
    }

    public function profileForUser(int $userId): ?array
    {
        return $this->shops->getByUserId($userId);
    }

    public function upsertProfile(int $userId, array $data, bool $resetApproval = false): int
    {
        $row = [
            'user_id'    => $userId,
            'owner_name' => trim((string) ($data['owner_name'] ?? '')),
            'shop_name'  => trim((string) ($data['shop_name'] ?? '')),
            'phone'      => $this->profilePhoneToStore((string) ($data['phone'] ?? '')),
            'email'      => trim((string) ($data['email'] ?? '')),
            'city'          => trim((string) ($data['city'] ?? '')),
            'province'      => trim((string) ($data['province'] ?? '')),
            'whatsapp'      => trim((string) ($data['whatsapp'] ?? '')),
            'opening_hours' => trim((string) ($data['opening_hours'] ?? '')),
            'area'          => trim((string) ($data['area'] ?? '')),
            'address'    => trim((string) ($data['address'] ?? '')),
            'category'      => SolqamGeoCatalog::resolveMerchantCategory((string) ($data['category_code'] ?? $data['category'] ?? ''))['name'],
            'category_code' => SolqamGeoCatalog::resolveMerchantCategory((string) ($data['category_code'] ?? $data['category'] ?? ''))['code'],
            'shop_image'     => $data['shop_image'] ?? null,
            'shop_image_in'  => $data['shop_image_in'] ?? null,
            'shop_gallery'   => $data['shop_gallery'] ?? null,
            'occupancy_type' => self::normalizeOccupancy($data['occupancy_type'] ?? ''),
            'business_year'  => self::normalizeBusinessYear($data['business_year'] ?? null),
            'lat'            => $data['lat'] ?? null,
            'lng'            => $data['lng'] ?? null,
            'location_url'   => $data['location_url'] ?? null,
            'program_tier'   => MerchantProgram::normalizeTier($data['program_tier'] ?? null),
            'benefit_percent'=> MerchantProgram::normalizeBenefitPercent($data['benefit_percent'] ?? 5),
        ];
        $existing = $this->shops->getByUserId($userId);
        $postedPhone = trim((string) ($data['phone'] ?? ''));
        if ($existing && str_starts_with(strtolower($postedPhone), 'oauth:') && pk_local_phone($postedPhone) === '') {
            $keep = trim((string) ($existing['phone'] ?? ''));
            if ($keep !== '') {
                $row['phone'] = $this->profilePhoneToStore($keep);
            }
        }
        if ($existing) {
            if ($resetApproval && ($existing['approval_status'] ?? '') === 'rejected') {
                $row['approval_status']  = 'pending';
                $row['rejection_reason'] = null;
            }
            unset($row['user_id']);
            if (array_key_exists('shop_gallery', $data)) {
                $row['shop_gallery']  = $data['shop_gallery'];
                $row['shop_image']    = $data['shop_image'] ?? null;
                $row['shop_image_in'] = $data['shop_image_in'] ?? null;
            } else {
                unset($row['shop_gallery']);
                if (empty($row['shop_image'])) {
                    unset($row['shop_image']);
                }
                if (empty($row['shop_image_in'])) {
                    unset($row['shop_image_in']);
                }
            }
            if ($row['occupancy_type'] === null) {
                unset($row['occupancy_type']);
            }
            if ($row['business_year'] === null) {
                unset($row['business_year']);
            }
            if (! array_key_exists('lat', $data)) {
                unset($row['lat'], $row['lng'], $row['location_url']);
            }
            // Category and benefit stay as chosen at register unless Admin or an explicit program update.
            if (empty($data['force_program_update'])) {
                unset($row['program_tier'], $row['benefit_percent']);
            }
            $this->shops->update((int) $existing['id'], $row);
            $this->adoptAccountPhone($userId, (string) ($row['phone'] ?? ''));
            $oldCat = (string) ($existing['category_code'] ?? '');
            if ($oldCat !== (string) $row['category_code']) {
                try {
                    $this->refreshMerchantCategoryPan($userId);
                } catch (\Throwable $e) {
                }
            }

            return (int) $existing['id'];
        }
        // A new shop always starts as Solqam Merchant at 5%. Category and benefit change only after Admin approval.
        $row['program_tier']    = 'solqam';
        $row['benefit_percent'] = 5;
        $row['approval_status'] = 'pending';
        $row['accepts_card']    = 1;
        $row['mbf_balance']     = 0;
        $this->shops->insert($row);
        $this->adoptAccountPhone($userId, (string) ($row['phone'] ?? ''));
        $id = (int) $this->shops->getInsertID();
        try {
            $this->remintAsMerchant($userId);
        } catch (\Throwable $e) {
            log_message('error', 'Merchant card remint: ' . $e->getMessage());
        }
        if ($id > 0) {
            $this->shops->update($id, [
                'merchant_code' => 'M' . str_pad((string) $id, 7, '0', STR_PAD_LEFT),
            ]);
        }

        return $id;
    }

    public function posContext(int $merchantUserId): array
    {
        $shop = $this->profileForUser($merchantUserId);
        $id   = (int) ($shop['id'] ?? 0);
        $used = 0;
        if ($id > 0) {
            $used = $this->scans->where('dukandar_id', $id)
                ->where('created_at >=', date('Y-m-d 00:00:00'))
                ->whereNotIn('status', ['rejected'])
                ->countAllResults();
        }

        $last = null;
        if ($id > 0) {
            $last = $this->scans->where('dukandar_id', $id)->orderBy('id', 'DESC')->first();
        }

        return [
            'shop'        => $shop,
            'scans_today' => $used,
            'scans_left'  => null,
            'min_bill'    => self::MIN_BILL,
            'max_bill'    => self::MAX_BILL,
            'percent'     => MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? self::CASHBACK_PERCENT),
            'program'     => MerchantProgram::tierMeta($shop['program_tier'] ?? 'solqam'),
            'last_sale'   => $last,
        ];
    }

    public function shopHistoryForCustomer(int $merchantUserId, int $customerUserId): array
    {
        $shop = $this->profileForUser($merchantUserId);
        $id   = (int) ($shop['id'] ?? 0);
        if ($id < 1 || $customerUserId < 1) {
            return [];
        }

        return $this->scans->where('dukandar_id', $id)
            ->where('customer_user_id', $customerUserId)
            ->orderBy('id', 'DESC')
            ->findAll(8);
    }

    public function lookupCard(string $raw): array
    {
        $code = $this->extractCardCode($raw);
        $card = $this->findCard($raw);
        if (! $card) {
            throw new RuntimeException('No Solqam Card found. Scan the QR or type the number (example 01-01-C-00000002).');
        }
        $user = (new UserModel())->find((int) $card['user_id']);
        if (! $user) {
            throw new RuntimeException('Customer account not found for this card.');
        }
        $uid  = (int) $user['id'];
        $card = $this->hydrateCard($card, $uid);
        if (($card['status'] ?? '') === 'frozen' || ! empty($card['frozen_at'])) {
            throw new RuntimeException('This Solqam Card is frozen. The customer must unfreeze it in their wallet.');
        }
        if (($card['status'] ?? '') !== 'active') {
            throw new RuntimeException('This Solqam Card is not active.');
        }
        $exp = (string) ($card['expires_at'] ?? '');
        if ($exp !== '' && $exp !== '0000-00-00' && $exp < date('Y-m-d')) {
            throw new RuntimeException('This Solqam Card has expired. Ask the customer to open the wallet for a new virtual card.');
        }

        return [
            'card'      => $card,
            'customer'  => [
                'id'        => $uid,
                'name'      => (string) ($user['name'] ?? 'Customer'),
                'phone'     => $this->maskPhone((string) ($user['phone'] ?? '')),
                'phone_raw' => (string) ($user['phone'] ?? ''),
            ],
            'balance'   => $this->wallet->getBalance($uid),
            'pending'   => $this->pendingCreditsForCustomer($uid),
            'insights'  => $this->customerInsights($uid),
            'visits'    => $this->scans->where('customer_user_id', $uid)->orderBy('id', 'DESC')->findAll(8),
            'code'      => $code,
        ];
    }

    public function redactForPos(array $card): array
    {
        unset($card['pin_hash']);
        $card['cvv'] = '•••';
        $card['has_pin'] = ! empty($card['has_pin']);

        return $card;
    }

    public function recordSale(int $dukandarUserId, string $rawCode, float $billAmount, string $cvv = '', string $pin = ''): array
    {
        $shop = $this->requireApprovedShop($dukandarUserId);
        $bill = round($billAmount, 2);
        if ($bill < self::MIN_BILL) {
            throw new RuntimeException('Minimum bill is Rs. ' . number_format(self::MIN_BILL, 0) . '.');
        }
        if ($bill > self::MAX_BILL) {
            throw new RuntimeException('Bill is too large. Split the sale.');
        }
        $found  = $this->lookupCard($rawCode);
        if (! empty($found['card']['has_pin'])) {
            $this->assertPin($found['card'], $pin);
        }
        $tier   = MerchantProgram::normalizeTier($shop['program_tier'] ?? 'solqam');
        $pct    = MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? self::CASHBACK_PERCENT);
        $split  = MerchantProgram::splitSale($bill, $pct, $tier);
        $credit = $split['benefit_amount'];
        $custId = (int) $found['customer']['id'];
        if ((int) $found['customer']['id'] === $dukandarUserId) {
            throw new RuntimeException('You cannot scan your own Solqam Card.');
        }
        $recent = $this->scans->where('dukandar_id', (int) $shop['id'])
            ->where('customer_user_id', $custId)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 120))
            ->whereNotIn('status', ['rejected'])
            ->first();
        if ($recent) {
            throw new RuntimeException('This card was just scanned here. Wait two minutes or correct the bill on the previous sale.');
        }
        $daySum = Database::connect()->table('dukandar_scans')
            ->selectSum('credit_amount', 'total')
            ->where('customer_user_id', $custId)
            ->where('created_at >=', date('Y-m-d 00:00:00'))
            ->whereNotIn('status', ['rejected'])
            ->get()
            ->getRowArray();
        if (((float) ($daySum['total'] ?? 0) + $credit) > self::MAX_CREDIT_DAY) {
            throw new RuntimeException('This customer has reached the daily Solqam Card credit cap.');
        }

        // Merchant pays FULL benefit pool to Admin. MBF/marketing are Admin-paid later — never self-deducted.
        $this->scans->insert([
            'dukandar_id'        => (int) $shop['id'],
            'customer_user_id'   => $custId,
            'card_code'          => (string) $found['card']['card_code'],
            'pan'                => SolqamCardNumber::normalize((string) ($found['card']['pan'] ?? '')),
            'bill_amount'        => $bill,
            'credit_percent'     => $pct,
            'credit_amount'      => $credit,
            'program_tier'       => $tier,
            'reward_base'        => $split['reward_base'],
            'net_turnover'       => $split['net_turnover'],
            'mbf_amount'         => $split['mbf_amount'],
            'marketing_credits'  => $split['marketing_credits'],
            'immediate_amount'   => $split['immediate_amount'],
            'installment_amount' => $split['installment_amount'],
            'wallet_credited'    => 0,
            'installment_held'   => 0,
            'mbf_status'         => 'pending',
            'paid_amount'        => 0,
            'queued_amount'      => 0,
            'status'             => 'pending_payment',
        ]);
        $id = (int) $this->scans->getInsertID();
        // MBF + marketing stay pending until merchant pays Admin and Admin divides.
        try {
            $pending = (float) ($shop['mbf_pending'] ?? 0) + (float) $split['mbf_amount'];
            $mktPend = (float) ($shop['marketing_pending'] ?? 0) + (float) $split['marketing_credits'];
            $this->shops->update((int) $shop['id'], [
                'mbf_pending'       => round($pending, 2),
                'marketing_pending' => round($mktPend, 2),
            ]);
        } catch (\Throwable $e) {
        }
        try {
            SmsNotifier::send(
                (string) $found['customer']['phone_raw'],
                'Solqam Card: Rs. ' . number_format($credit, 0) . ' (' . $pct . '%) benefit is PENDING on your account from ' . ($shop['shop_name'] ?? 'a partner shop') . '. It releases after the shop pays Solqam and Admin approves.',
                'card_credit_pending'
            );
        } catch (\Throwable $e) {
        }

        return $this->scans->find($id) ?: [];
    }

    public function dukandarOverview(int $userId): array
    {
        $shop = $this->profileForUser($userId);
        $id   = (int) ($shop['id'] ?? 0);
        $rows = [];
        if ($id) {
            $rows = $this->scans
                ->select('dukandar_scans.*, users.name as customer_name, users.phone as customer_phone')
                ->join('users', 'users.id = dukandar_scans.customer_user_id', 'left')
                ->where('dukandar_scans.dukandar_id', $id)
                ->orderBy('dukandar_scans.id', 'DESC')
                ->findAll(200);
        }
        $sum  = [
            'sales'      => 0.0,
            'credits'    => 0.0,
            'pending'    => 0.0,
            'processing' => 0.0,
            'released'   => 0.0,
            'visits'     => 0,
        ];
        $today = [
            'sales'   => 0.0,
            'credits' => 0.0,
            'scans'   => 0,
        ];
        if ($id) {
            $db  = Database::connect();
            $agg = $db->query(
                'SELECT COUNT(*) AS visits,
                        COALESCE(SUM(bill_amount),0) AS sales,
                        COALESCE(SUM(credit_amount),0) AS credits,
                        COALESCE(SUM(CASE WHEN status <> "rejected" THEN GREATEST(credit_amount - COALESCE(paid_amount, 0) - COALESCE(queued_amount, 0), 0) ELSE 0 END),0) AS pending,
                        COALESCE(SUM(CASE WHEN status <> "rejected" THEN COALESCE(queued_amount, 0) ELSE 0 END),0) AS processing,
                        COALESCE(SUM(LEAST(COALESCE(paid_amount, 0), credit_amount)),0) AS released
                 FROM dukandar_scans WHERE dukandar_id = ? AND status <> "rejected"',
                [$id]
            )->getRowArray() ?: [];
            $sum['visits']     = (int) ($agg['visits'] ?? 0);
            $sum['sales']      = (float) ($agg['sales'] ?? 0);
            $sum['credits']    = (float) ($agg['credits'] ?? 0);
            $sum['pending']    = (float) ($agg['pending'] ?? 0);
            $sum['processing'] = (float) ($agg['processing'] ?? 0);
            $sum['released']   = (float) ($agg['released'] ?? 0);

            $day = $db->query(
                'SELECT COUNT(*) AS scans,
                        COALESCE(SUM(bill_amount),0) AS sales,
                        COALESCE(SUM(credit_amount),0) AS credits
                 FROM dukandar_scans
                 WHERE dukandar_id = ? AND status <> "rejected" AND created_at >= ?',
                [$id, date('Y-m-d 00:00:00')]
            )->getRowArray() ?: [];
            $today['scans']   = (int) ($day['scans'] ?? 0);
            $today['sales']   = (float) ($day['sales'] ?? 0);
            $today['credits'] = (float) ($day['credits'] ?? 0);
        }

        $customers = $id ? $this->shopCustomerLedger($id) : [];
        $fifo      = $id ? $this->fifoUnpaidQueue($id) : [];

        return [
            'shop'      => $shop,
            'scans'     => $rows,
            'summary'   => $sum,
            'today'     => $today,
            'customers' => $customers,
            'fifo'      => $fifo,
        ];
    }

    /**
     * Month clock and repeat-visit counts for the merchant bill desk.
     * Amounts follow the same unpaid rules as the dashboard. This does not move money.
     *
     * @return array<string, mixed>
     */
    public function merchantDesk(int $userId): array
    {
        $shop  = $this->profileForUser($userId);
        $id    = (int) ($shop['id'] ?? 0);
        $start = date('Y-m-01 00:00:00');
        $month = [
            'sales'      => 0.0,
            'credits'    => 0.0,
            'visits'     => 0,
            'customers'  => 0,
            'returning'  => 0,
            'fresh'      => 0,
        ];
        $open = ['pending' => 0.0, 'processing' => 0.0];
        if ($id > 0) {
            $db = Database::connect();
            $row = $db->query(
                'SELECT COUNT(*) AS visits,
                        COUNT(DISTINCT customer_user_id) AS customers,
                        COALESCE(SUM(bill_amount), 0) AS sales,
                        COALESCE(SUM(credit_amount), 0) AS credits
                 FROM dukandar_scans
                 WHERE dukandar_id = ? AND status <> "rejected" AND created_at >= ?',
                [$id, $start]
            )->getRowArray() ?: [];
            $month['visits']    = (int) ($row['visits'] ?? 0);
            $month['customers'] = (int) ($row['customers'] ?? 0);
            $month['sales']     = (float) ($row['sales'] ?? 0);
            $month['credits']   = (float) ($row['credits'] ?? 0);

            $repeat = $db->query(
                'SELECT COUNT(*) AS n FROM (
                    SELECT customer_user_id
                    FROM dukandar_scans
                    WHERE dukandar_id = ? AND status <> "rejected" AND created_at >= ?
                    GROUP BY customer_user_id
                    HAVING COUNT(*) > 1
                 ) repeats',
                [$id, $start]
            )->getRowArray() ?: [];
            $month['returning'] = (int) ($repeat['n'] ?? 0);

            $fresh = $db->query(
                'SELECT COUNT(DISTINCT s.customer_user_id) AS n
                 FROM dukandar_scans s
                 WHERE s.dukandar_id = ? AND s.status <> "rejected" AND s.created_at >= ?
                   AND NOT EXISTS (
                       SELECT 1 FROM dukandar_scans earlier
                       WHERE earlier.dukandar_id = s.dukandar_id
                         AND earlier.customer_user_id = s.customer_user_id
                         AND earlier.created_at < ?
                         AND earlier.status <> "rejected"
                   )',
                [$id, $start, $start]
            )->getRowArray() ?: [];
            $month['fresh'] = (int) ($fresh['n'] ?? 0);

            $due = $db->query(
                'SELECT COALESCE(SUM(GREATEST(credit_amount - COALESCE(paid_amount, 0) - COALESCE(queued_amount, 0), 0)), 0) AS pending,
                        COALESCE(SUM(COALESCE(queued_amount, 0)), 0) AS processing
                 FROM dukandar_scans
                 WHERE dukandar_id = ? AND status <> "rejected"',
                [$id]
            )->getRowArray() ?: [];
            $open['pending']    = (float) ($due['pending'] ?? 0);
            $open['processing'] = (float) ($due['processing'] ?? 0);
        }

        $today    = (int) date('j');
        $last     = (int) date('t');
        $daysLeft = max(0, $last - $today);
        $weeksLeft = $daysLeft === 0 ? 1 : max(1, (int) ceil($daysLeft / 7));

        return [
            'shop'        => $shop,
            'month'       => $month,
            'open'        => $open,
            'days_left'   => $daysLeft,
            'weeks_left'  => $weeksLeft,
            'month_label' => date('F Y'),
            'weekly_send' => $weeksLeft > 0 ? round($open['pending'] / $weeksLeft, 2) : $open['pending'],
        ];
    }

    /**
     * Per-customer credit history for one shop (all-time, unpaid split out).
     *
     * @return list<array<string, mixed>>
     */
    public function shopCustomerLedger(int $dukandarId): array
    {
        if ($dukandarId < 1) {
            return [];
        }
        $rows = Database::connect()->query(
            'SELECT s.customer_user_id,
                    u.name AS customer_name,
                    u.phone AS customer_phone,
                    MAX(s.pan) AS pan,
                    MAX(s.card_code) AS card_code,
                    COUNT(*) AS visits,
                    COALESCE(SUM(s.bill_amount), 0) AS sales,
                    COALESCE(SUM(CASE WHEN s.status <> "rejected" THEN s.credit_amount ELSE 0 END), 0) AS credits,
                    COALESCE(SUM(CASE WHEN s.status <> "rejected" THEN GREATEST(s.credit_amount - COALESCE(s.paid_amount, 0) - COALESCE(s.queued_amount, 0), 0) ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN s.status <> "rejected" THEN COALESCE(s.queued_amount, 0) ELSE 0 END), 0) AS processing,
                    COALESCE(SUM(LEAST(COALESCE(s.paid_amount, 0), s.credit_amount)), 0) AS released
             FROM dukandar_scans s
             LEFT JOIN users u ON u.id = s.customer_user_id
             WHERE s.dukandar_id = ?
             GROUP BY s.customer_user_id, u.name, u.phone
             ORDER BY pending DESC, credits DESC, visits DESC',
            [$dukandarId]
        )->getResultArray();

        return array_map(static function (array $r) {
            $r['customer_user_id'] = (int) ($r['customer_user_id'] ?? 0);
            $r['visits']           = (int) ($r['visits'] ?? 0);
            $r['sales']            = (float) ($r['sales'] ?? 0);
            $r['credits']          = (float) ($r['credits'] ?? 0);
            $r['pending']          = (float) ($r['pending'] ?? 0);
            $r['processing']       = (float) ($r['processing'] ?? 0);
            $r['released']         = (float) ($r['released'] ?? 0);

            return $r;
        }, $rows);
    }

    /**
     * Admin settlement: one row per shop with customer lines and unpaid / processing totals.
     *
     * @return list<array<string, mixed>>
     */
    public function adminShopSettlements(): array
    {
        $shops = Database::connect()->query(
            'SELECT p.id, p.shop_name, p.city, p.merchant_code, p.owner_name, p.program_tier, p.benefit_percent,
                    COALESCE(SUM(CASE WHEN s.status <> "rejected" THEN s.credit_amount ELSE 0 END), 0) AS credits,
                    COALESCE(SUM(CASE WHEN s.status <> "rejected" THEN GREATEST(s.credit_amount - COALESCE(s.paid_amount, 0) - COALESCE(s.queued_amount, 0), 0) ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN s.status <> "rejected" THEN COALESCE(s.queued_amount, 0) ELSE 0 END), 0) AS processing,
                    COALESCE(SUM(LEAST(COALESCE(s.paid_amount, 0), s.credit_amount)), 0) AS released,
                    COUNT(s.id) AS visits
             FROM dukandar_profiles p
             LEFT JOIN dukandar_scans s ON s.dukandar_id = p.id
             GROUP BY p.id, p.shop_name, p.city, p.merchant_code, p.owner_name, p.program_tier, p.benefit_percent
             HAVING visits > 0
             ORDER BY pending DESC, processing DESC, p.shop_name ASC'
        )->getResultArray();

        foreach ($shops as &$shop) {
            $id = (int) $shop['id'];
            $shop['id']         = $id;
            $shop['credits']    = (float) ($shop['credits'] ?? 0);
            $shop['pending']    = (float) ($shop['pending'] ?? 0);
            $shop['processing'] = (float) ($shop['processing'] ?? 0);
            $shop['released']   = (float) ($shop['released'] ?? 0);
            $shop['visits']     = (int) ($shop['visits'] ?? 0);
            $shop['customers']  = $this->shopCustomerLedger($id);
            $shop['approved_waiting'] = $this->approvedWaitingForShop($id);
        }
        unset($shop);

        return $shops;
    }

    public function shopCreditTotals(int $dukandarId): array
    {
        $row = Database::connect()->query(
            'SELECT COUNT(*) AS visits,
                    COALESCE(SUM(CASE WHEN status <> "rejected" THEN credit_amount ELSE 0 END), 0) AS credits,
                    COALESCE(SUM(CASE WHEN status <> "rejected" THEN GREATEST(credit_amount - COALESCE(paid_amount, 0) - COALESCE(queued_amount, 0), 0) ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN status <> "rejected" THEN COALESCE(queued_amount, 0) ELSE 0 END), 0) AS processing,
                    COALESCE(SUM(LEAST(COALESCE(paid_amount, 0), credit_amount)), 0) AS released,
                    COALESCE(SUM(CASE WHEN status <> "rejected" THEN bill_amount ELSE 0 END), 0) AS sales
             FROM dukandar_scans WHERE dukandar_id = ?',
            [$dukandarId]
        )->getRowArray() ?: [];

        return [
            'visits'     => (int) ($row['visits'] ?? 0),
            'credits'    => (float) ($row['credits'] ?? 0),
            'pending'    => (float) ($row['pending'] ?? 0),
            'processing' => (float) ($row['processing'] ?? 0),
            'released'   => (float) ($row['released'] ?? 0),
            'sales'      => (float) ($row['sales'] ?? 0),
        ];
    }

    public function releaseShopProcessing(int $dukandarId, int $adminId, string $note = '', ?float $amount = null): float
    {
        if ($dukandarId < 1) {
            throw new RuntimeException('Merchant not found.');
        }
        SchemaHeal::ensureCardNetwork();
        $db = Database::connect();
        $lines = $db->query(
            'SELECT l.*
             FROM dukandar_payout_lines l
             JOIN dukandar_payouts p ON p.id = l.payout_id
             JOIN dukandar_scans s ON s.id = l.scan_id
             WHERE p.dukandar_id = ? AND p.status = "approved" AND l.released_at IS NULL
             ORDER BY s.created_at ASC, s.id ASC, l.id ASC',
            [$dukandarId]
        )->getResultArray();
        $waiting = 0.0;
        foreach ($lines as $line) {
            $waiting += $this->lineWaitingAmount($line);
        }
        $waiting = round($waiting, 2);
        if ($waiting <= 0) {
            throw new RuntimeException('No approved payment is waiting for release. Approve the screenshot first, then release when you are ready.');
        }
        $left = $this->releaseAmountOrAll($amount, $waiting);
        $released = 0.0;
        $touched = [];
        foreach ($lines as $line) {
            if ($left <= 0.009) {
                break;
            }
            $take = $this->releasePayoutLine(
                $line,
                $adminId,
                $note !== '' ? $note : ('shop_' . $dukandarId . '_admin_' . $adminId),
                $left
            );
            if ($take > 0) {
                $released = round($released + $take, 2);
                $left = round($left - $take, 2);
                $touched[(int) $line['payout_id']] = true;
            }
        }
        foreach (array_keys($touched) as $payoutId) {
            $this->markPayoutReleasedIfDone((int) $payoutId);
        }
        if ($released <= 0) {
            throw new RuntimeException('Nothing was released from this approved payment.');
        }

        return $released;
    }

    public function approvedWaitingForShop(int $dukandarId): float
    {
        if ($dukandarId < 1) {
            return 0.0;
        }
        $db = Database::connect();
        if (! $db->tableExists('dukandar_payout_lines') || ! $db->fieldExists('released_at', 'dukandar_payout_lines')) {
            return 0.0;
        }
        $sum = $db->fieldExists('released_amount', 'dukandar_payout_lines')
            ? 'COALESCE(SUM(GREATEST(l.amount - COALESCE(l.released_amount, 0), 0)), 0)'
            : 'COALESCE(SUM(l.amount), 0)';
        $row = $db->query(
            'SELECT ' . $sum . ' AS total
             FROM dukandar_payout_lines l
             JOIN dukandar_payouts p ON p.id = l.payout_id
             WHERE p.dukandar_id = ? AND p.status = "approved" AND l.released_at IS NULL',
            [$dukandarId]
        )->getRowArray();

        return round((float) ($row['total'] ?? 0), 2);
    }

    public function approvedWaitingForScan(int $scanId): float
    {
        if ($scanId < 1) {
            return 0.0;
        }
        $db = Database::connect();
        if (! $db->tableExists('dukandar_payout_lines') || ! $db->fieldExists('released_at', 'dukandar_payout_lines')) {
            return 0.0;
        }
        $sum = $db->fieldExists('released_amount', 'dukandar_payout_lines')
            ? 'COALESCE(SUM(GREATEST(l.amount - COALESCE(l.released_amount, 0), 0)), 0)'
            : 'COALESCE(SUM(l.amount), 0)';
        $row = $db->query(
            'SELECT ' . $sum . ' AS total
             FROM dukandar_payout_lines l
             JOIN dukandar_payouts p ON p.id = l.payout_id
             WHERE l.scan_id = ? AND p.status = "approved" AND l.released_at IS NULL',
            [$scanId]
        )->getRowArray();

        return round((float) ($row['total'] ?? 0), 2);
    }

    public function remainingDue(array $row): float
    {
        $status = (string) ($row['status'] ?? '');
        if ($status === 'rejected' || $status === 'released') {
            return 0.0;
        }
        $credit = round((float) ($row['credit_amount'] ?? 0), 2);
        $paid   = round((float) ($row['paid_amount'] ?? 0), 2);
        $queued = round((float) ($row['queued_amount'] ?? 0), 2);

        return max(0.0, round($credit - $paid - $queued, 2));
    }

    /**
     * Oldest unpaid credits first (9am customer before later visits).
     *
     * @return list<array<string, mixed>>
     */
    public function fifoUnpaidQueue(int $dukandarId): array
    {
        if ($dukandarId < 1) {
            return [];
        }
        $rows = $this->scans
            ->select('dukandar_scans.*, users.name as customer_name, users.phone as customer_phone')
            ->join('users', 'users.id = dukandar_scans.customer_user_id', 'left')
            ->where('dukandar_scans.dukandar_id', $dukandarId)
            ->whereNotIn('dukandar_scans.status', ['rejected', 'released'])
            ->orderBy('dukandar_scans.created_at', 'ASC')
            ->orderBy('dukandar_scans.id', 'ASC')
            ->findAll(200);
        $out = [];
        foreach ($rows as $row) {
            $due = $this->remainingDue($row);
            if ($due <= 0) {
                continue;
            }
            $row['remaining'] = $due;
            $out[]            = $row;
        }

        return $out;
    }

    /**
     * Preview how a payment amount is split: first-come, first-released.
     *
     * @return list<array{scan_id:int,customer:string,take:float,remaining_after:float,fully_released:bool}>
     */
    public function previewFifoAllocation(int $dukandarId, float $amount): array
    {
        $left = round($amount, 2);
        $plan = [];
        foreach ($this->fifoUnpaidQueue($dukandarId) as $row) {
            if ($left <= 0) {
                break;
            }
            $due  = (float) $row['remaining'];
            $take = min($due, $left);
            $plan[] = [
                'scan_id'         => (int) $row['id'],
                'customer'        => (string) ($row['customer_name'] ?? 'Customer'),
                'when'            => (string) ($row['created_at'] ?? ''),
                'take'            => $take,
                'remaining_after' => round($due - $take, 2),
                'fully_released'  => ($due - $take) <= 0.009,
            ];
            $left = round($left - $take, 2);
        }

        return $plan;
    }

    /**
     * Merchant pays Solqam (full or partial) with screenshot. FIFO queue only —
     * wallets stay pending until admin approves this payout.
     *
     * @return array{payout_id:int,allocated:float,customers:int,lines:list<array<string,mixed>>}
     */
    public function applyMerchantPayout(int $dukandarUserId, float $amount, string $path, string $note = '', ?int $onlyScanId = null): array
    {
        $shop = $this->requireApprovedShop($dukandarUserId, true);
        $id   = (int) $shop['id'];
        $pay  = round($amount, 2);
        if ($pay <= 0) {
            throw new RuntimeException('Enter the amount you sent to Solqam.');
        }
        if (trim($path) === '') {
            throw new RuntimeException('Payment screenshot is required. Admin cannot approve without it.');
        }
        $queue = $this->fifoUnpaidQueue($id);
        if ($onlyScanId) {
            $queue = array_values(array_filter($queue, static fn ($r) => (int) $r['id'] === $onlyScanId));
        }
        $unpaid = 0.0;
        foreach ($queue as $row) {
            $unpaid += (float) $row['remaining'];
        }
        $unpaid = round($unpaid, 2);
        if ($unpaid <= 0) {
            throw new RuntimeException('No unpaid credits to cover.');
        }
        if ($pay > $unpaid + 0.009) {
            throw new RuntimeException('Amount is more than unpaid Rs. ' . number_format($unpaid, 0) . '.');
        }

        $db = Database::connect();
        $db->table('dukandar_payouts')->insert([
            'dukandar_id' => $id,
            'amount'      => $pay,
            'allocated'   => 0,
            'proof_path'  => $path,
            'proof_note'  => $note !== '' ? $note : null,
            'status'      => 'pending',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $payoutId = (int) $db->insertID();
        $left     = $pay;
        $lines    = [];
        $custIds  = [];

        foreach ($queue as $row) {
            if ($left <= 0) {
                break;
            }
            $scanId = (int) $row['id'];
            $due    = $this->remainingDue($row);
            if ($due <= 0) {
                continue;
            }
            $take   = min($due, $left);
            $queued = round((float) ($row['queued_amount'] ?? 0) + $take, 2);
            $this->scans->update($scanId, [
                'queued_amount' => $queued,
                'proof_path'    => $path,
                'proof_note'    => $note !== '' ? $note : ($row['proof_note'] ?? null),
                'submitted_at'  => date('Y-m-d H:i:s'),
                'status'        => 'processing',
            ]);
            $db->table('dukandar_payout_lines')->insert([
                'payout_id'  => $payoutId,
                'scan_id'    => $scanId,
                'amount'     => $take,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $lines[] = [
                'scan_id'  => $scanId,
                'customer' => (string) ($row['customer_name'] ?? 'Customer'),
                'take'     => $take,
                'when'     => (string) ($row['created_at'] ?? ''),
            ];
            $custIds[(int) $row['customer_user_id']] = true;
            $left = round($left - $take, 2);
        }

        $allocated = round($pay - $left, 2);
        $db->table('dukandar_payouts')->where('id', $payoutId)->update(['allocated' => $allocated]);
        $this->syncMonthlyPaymentBlocks();

        return [
            'payout_id'  => $payoutId,
            'allocated'  => $allocated,
            'customers'  => count($custIds),
            'lines'      => $lines,
        ];
    }

    /**
     * Admin accepts the merchant screenshot. Customer wallets stay unchanged
     * until Admin releases this payment.
     */
    public function approvePayout(int $payoutId, int $adminId, string $note = ''): int
    {
        $db     = Database::connect();
        $payout = $db->table('dukandar_payouts')->where('id', $payoutId)->get()->getRowArray();
        if (! $payout) {
            throw new RuntimeException('Payment not found.');
        }
        if (in_array((string) ($payout['status'] ?? ''), ['approved', 'released'], true)) {
            return 0;
        }
        if (($payout['status'] ?? '') === 'rejected') {
            throw new RuntimeException('This payment was rejected.');
        }
        if (($payout['status'] ?? '') !== 'pending') {
            throw new RuntimeException('This payment cannot be approved.');
        }
        if (trim((string) ($payout['proof_path'] ?? '')) === '') {
            throw new RuntimeException('No screenshot on this payment. Cannot approve.');
        }
        $lines = $db->table('dukandar_payout_lines')->where('payout_id', $payoutId)->countAllResults();
        $db->table('dukandar_payouts')->where('id', $payoutId)->update(['status' => 'approved']);

        return max(1, (int) $lines);
    }

    /**
     * Admin releases an approved merchant payment. Money is split by category:
     * immediate → customer wallet now; installment → held for later Admin release.
     */
    public function releasePayout(int $payoutId, int $adminId, string $note = '', ?float $amount = null): float
    {
        SchemaHeal::ensureCardNetwork();
        $db     = Database::connect();
        $payout = $db->table('dukandar_payouts')->where('id', $payoutId)->get()->getRowArray();
        if (! $payout) {
            throw new RuntimeException('Payment not found.');
        }
        if (($payout['status'] ?? '') === 'released') {
            return 0;
        }
        if (($payout['status'] ?? '') !== 'approved') {
            throw new RuntimeException('Approve this payment before releasing it to customers.');
        }
        $lines = $db->query(
            'SELECT l.*
             FROM dukandar_payout_lines l
             JOIN dukandar_scans s ON s.id = l.scan_id
             WHERE l.payout_id = ? AND l.released_at IS NULL
             ORDER BY s.created_at ASC, s.id ASC, l.id ASC',
            [$payoutId]
        )->getResultArray();
        $waiting = 0.0;
        foreach ($lines as $line) {
            $waiting += $this->lineWaitingAmount($line);
        }
        $waiting = round($waiting, 2);
        if ($waiting <= 0) {
            $this->markPayoutReleasedIfDone($payoutId);

            return 0;
        }
        $left = $this->releaseAmountOrAll($amount, $waiting);
        $released = 0.0;
        foreach ($lines as $line) {
            if ($left <= 0.009) {
                break;
            }
            $take = $this->releasePayoutLine(
                $line,
                $adminId,
                $note !== '' ? $note : ('payout_' . $payoutId . '_admin_' . $adminId),
                $left
            );
            if ($take > 0) {
                $released = round($released + $take, 2);
                $left = round($left - $take, 2);
            }
        }
        $this->markPayoutReleasedIfDone($payoutId);
        if ($released <= 0) {
            throw new RuntimeException('Nothing was released from this approved payment.');
        }

        return $released;
    }

    protected function lineWaitingAmount(array $line): float
    {
        if (! empty($line['released_at'])) {
            return 0.0;
        }
        $already = round((float) ($line['released_amount'] ?? 0), 2);

        return max(0.0, round((float) ($line['amount'] ?? 0) - $already, 2));
    }

    protected function releaseAmountOrAll(?float $amount, float $waiting): float
    {
        if ($amount === null) {
            return $waiting;
        }
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException('Enter the benefit amount to release now.');
        }
        if ($amount > $waiting + 0.009) {
            throw new RuntimeException('Amount is more than the approved benefit still waiting. Waiting Rs. ' . number_format($waiting, 0) . '.');
        }

        return min($amount, $waiting);
    }

    protected function releasePayoutLine(array $line, int $adminId, string $note, ?float $maxTake = null): float
    {
        $waiting = $this->lineWaitingAmount($line);
        if ($waiting <= 0) {
            return 0.0;
        }
        $scan = $this->scans->find((int) $line['scan_id']);
        if (! $scan || ($scan['status'] ?? '') === 'rejected') {
            Database::connect()->table('dukandar_payout_lines')->where('id', (int) $line['id'])->update([
                'released_at' => date('Y-m-d H:i:s'),
            ]);

            return 0.0;
        }
        $take = $maxTake === null ? $waiting : min($waiting, round($maxTake, 2));
        if ($take <= 0) {
            return 0.0;
        }
        $room = max(0.0, round((float) $scan['credit_amount'] - (float) ($scan['paid_amount'] ?? 0), 2));
        $take = min($take, $room);
        if ($take > 0) {
            $this->applyApprovedBenefitToCustomer($scan, $take, $adminId, $note);
        }
        $already = round((float) ($line['released_amount'] ?? 0) + $take, 2);
        $done = $already + 0.009 >= (float) $line['amount'] || $room <= $take + 0.009;
        $update = [];
        if (Database::connect()->fieldExists('released_amount', 'dukandar_payout_lines')) {
            $update['released_amount'] = $already;
        }
        if ($done) {
            $update['released_at'] = date('Y-m-d H:i:s');
        }
        if ($update !== []) {
            Database::connect()->table('dukandar_payout_lines')->where('id', (int) $line['id'])->update($update);
        }

        return $take;
    }

    protected function markPayoutReleasedIfDone(int $payoutId): void
    {
        $db = Database::connect();
        $lines = $db->table('dukandar_payout_lines')->where('payout_id', $payoutId)->get()->getResultArray();
        foreach ($lines as $line) {
            if ($this->lineWaitingAmount($line) > 0.009) {
                return;
            }
        }
        $db->table('dukandar_payouts')->where('id', $payoutId)->update(['status' => 'released']);
    }

    /**
     * After Admin confirms merchant paid `take` PKR of a scan's benefit pool:
     * fill category immediate into wallet first, hold the rest as installments.
     *
     * @return array{wallet:float,held:float,full:bool}
     */
    protected function applyApprovedBenefitToCustomer(array $scan, float $take, int $adminId, string $note): array
    {
        $take = round($take, 2);
        $targets = $this->customerBenefitTargets($scan);
        $alreadyWallet = round((float) ($scan['wallet_credited'] ?? 0), 2);
        $alreadyHeld   = round((float) ($scan['installment_held'] ?? 0), 2);
        $immRoom       = max(0.0, round($targets['immediate'] - $alreadyWallet, 2));
        $instRoom      = max(0.0, round($targets['installment'] - $alreadyHeld, 2));

        // Immediate first (category %), remainder held for installments.
        $toWallet = min($take, $immRoom);
        $toHold   = min(round($take - $toWallet, 2), $instRoom);
        // Any leftover (rounding / old rows) goes to wallet if room, else hold.
        $leftover = round($take - $toWallet - $toHold, 2);
        if ($leftover > 0) {
            if ($immRoom - $toWallet >= $leftover) {
                $toWallet = round($toWallet + $leftover, 2);
            } else {
                $toHold = round($toHold + $leftover, 2);
            }
        }

        if ($toWallet > 0) {
            $ok = $this->wallet->credit(
                (int) $scan['customer_user_id'],
                $toWallet,
                'solqam_card',
                (int) $scan['id'],
                'Solqam Card ' . (int) ($scan['credit_percent'] ?? 0) . '% sale #' . $scan['id'] . ' (admin approved)'
            );
            if (! $ok) {
                throw new RuntimeException('Wallet credit failed for sale #' . $scan['id']);
            }
        }

        $paid   = round((float) ($scan['paid_amount'] ?? 0) + $take, 2);
        $queued = max(0.0, round((float) ($scan['queued_amount'] ?? 0) - $take, 2));
        $wallet = round($alreadyWallet + $toWallet, 2);
        $held   = round($alreadyHeld + $toHold, 2);
        $full   = $paid + 0.009 >= (float) $scan['credit_amount'];
        $this->scans->update((int) $scan['id'], [
            'paid_amount'       => $paid,
            'queued_amount'     => $queued,
            'wallet_credited'   => $wallet,
            'installment_held'  => $held,
            'status'            => $full ? 'released' : ($queued > 0 ? 'processing' : 'pending_payment'),
            'released_at'       => $full ? date('Y-m-d H:i:s') : ($scan['released_at'] ?? null),
            'admin_note'        => $note,
        ]);
        if ($toHold > 0) {
            $this->scheduleCustomerInstallments(
                array_merge($scan, [
                    'id'               => (int) $scan['id'],
                    'dukandar_id'      => (int) ($scan['dukandar_id'] ?? 0),
                    'customer_user_id' => (int) ($scan['customer_user_id'] ?? 0),
                ]),
                $toHold
            );
        }
        if ($full) {
            $fresh = $this->scans->find((int) $scan['id']) ?: $scan;
            $this->settleMerchantRewardAfterAdminApprove($fresh);
        }

        $user = (new UserModel())->find((int) $scan['customer_user_id']);
        try {
            $msg = 'Solqam Card: ';
            if ($toWallet > 0) {
                $msg .= 'Rs. ' . number_format($toWallet, 0) . ' is now in your wallet.';
            }
            if ($toHold > 0) {
                $msg .= ($toWallet > 0 ? ' ' : '') . 'Rs. ' . number_format($toHold, 0) . ' is scheduled in installments.';
            }
            if ($toWallet > 0 || $toHold > 0) {
                SmsNotifier::send((string) ($user['phone'] ?? ''), $msg, 'card_credit_released');
            }
        } catch (\Throwable $e) {
        }

        return ['wallet' => $toWallet, 'held' => $toHold, 'full' => $full];
    }

    /** @return array{immediate:float,installment:float} */
    protected function customerBenefitTargets(array $scan): array
    {
        $credit = round((float) ($scan['credit_amount'] ?? 0), 2);
        $imm    = round((float) ($scan['immediate_amount'] ?? 0), 2);
        $inst   = round((float) ($scan['installment_amount'] ?? 0), 2);
        if ($imm <= 0 && $inst <= 0 && $credit > 0) {
            $split = MerchantProgram::splitSale(
                (float) ($scan['bill_amount'] ?? 0),
                (int) ($scan['credit_percent'] ?? 5),
                (string) ($scan['program_tier'] ?? 'solqam')
            );
            $imm  = (float) $split['immediate_amount'];
            $inst = (float) $split['installment_amount'];
        }
        if (round($imm + $inst, 2) < $credit) {
            $inst = round($credit - $imm, 2);
        }

        return ['immediate' => $imm, 'installment' => $inst];
    }

    /** Admin releases held customer installment amount into wallet. */
    public function settleCustomerInstallment(int $scanId, int $adminId, ?float $amount = null): float
    {
        $scan = $this->scans->find($scanId);
        if (! $scan) {
            throw new RuntimeException('Scan not found.');
        }
        $held = round((float) ($scan['installment_held'] ?? 0), 2);
        if ($held <= 0) {
            throw new RuntimeException('No customer installment held on this sale.');
        }
        $take = $amount === null ? $held : round($amount, 2);
        if ($take <= 0 || $take > $held + 0.009) {
            throw new RuntimeException('Invalid installment amount. Held: Rs. ' . number_format($held, 0));
        }
        $take = min($take, $held);
        $ok = $this->wallet->credit(
            (int) $scan['customer_user_id'],
            $take,
            'solqam_card',
            $scanId,
            'Solqam Card installment sale #' . $scanId
        );
        if (! $ok) {
            throw new RuntimeException('Wallet credit failed.');
        }
        $this->scans->update($scanId, [
            'installment_held' => round($held - $take, 2),
            'wallet_credited'  => round((float) ($scan['wallet_credited'] ?? 0) + $take, 2),
            'admin_note'       => trim((string) ($scan['admin_note'] ?? '') . ' | cust_inst_by_' . $adminId),
        ]);
        $this->markInstallmentRowsReleased($scanId, $take);
        $user = (new UserModel())->find((int) $scan['customer_user_id']);
        try {
            SmsNotifier::send(
                (string) ($user['phone'] ?? ''),
                'Solqam Card: installment Rs. ' . number_format($take, 0) . ' is now in your wallet.',
                'card_credit_released'
            );
        } catch (\Throwable $e) {
        }

        return $take;
    }

    /** FIFO-mark pending installment schedule rows as released after a wallet credit. */
    protected function markInstallmentRowsReleased(int $scanId, float $amount): void
    {
        $db = Database::connect();
        if (! $db->tableExists('dukandar_installments') || $amount <= 0) {
            return;
        }
        $left = round($amount, 2);
        $rows = $db->table('dukandar_installments')
            ->where('scan_id', $scanId)
            ->where('status', 'pending')
            ->orderBy('due_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            if ($left <= 0.009) {
                break;
            }
            $rowAmt = round((float) ($row['amount'] ?? 0), 2);
            if ($rowAmt <= $left + 0.009) {
                $db->table('dukandar_installments')->where('id', (int) $row['id'])->update([
                    'status'      => 'released',
                    'released_at' => $now,
                ]);
                $left = round($left - $rowAmt, 2);
            }
        }
    }

    public function rejectPayout(int $payoutId, string $reason): void
    {
        $db     = Database::connect();
        $payout = $db->table('dukandar_payouts')->where('id', $payoutId)->get()->getRowArray();
        if (! $payout || ! in_array((string) ($payout['status'] ?? ''), ['pending', 'approved'], true)) {
            throw new RuntimeException('This payment cannot be rejected.');
        }
        $lines = $db->table('dukandar_payout_lines')->where('payout_id', $payoutId)->get()->getResultArray();
        foreach ($lines as $line) {
            if (! empty($line['released_at'])) {
                continue;
            }
            $scan = $this->scans->find((int) $line['scan_id']);
            if (! $scan) {
                continue;
            }
            $open = $this->lineWaitingAmount($line);
            $queued = max(0.0, round((float) ($scan['queued_amount'] ?? 0) - $open, 2));
            $paid = round((float) ($scan['paid_amount'] ?? 0), 2);
            $status = $paid + 0.009 >= (float) $scan['credit_amount']
                ? 'released'
                : ($queued > 0 ? 'processing' : 'pending_payment');
            $this->scans->update((int) $scan['id'], [
                'queued_amount' => $queued,
                'status'        => $status,
                'admin_note'    => $reason,
            ]);
        }
        $db->table('dukandar_payouts')->where('id', $payoutId)->update(['status' => 'rejected']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pendingPayouts(?int $dukandarId = null): array
    {
        return $this->payoutsByStatus('pending', $dukandarId);
    }

    public function approvedPayouts(?int $dukandarId = null): array
    {
        return $this->payoutsByStatus('approved', $dukandarId);
    }

    protected function payoutsByStatus(string $status, ?int $dukandarId = null): array
    {
        $db = Database::connect();
        $b  = $db->table('dukandar_payouts p')
            ->select('p.*, dukandar_profiles.shop_name, dukandar_profiles.city, dukandar_profiles.merchant_code, dukandar_profiles.owner_name')
            ->join('dukandar_profiles', 'dukandar_profiles.id = p.dukandar_id', 'left')
            ->where('p.status', $status)
            ->orderBy('p.id', 'ASC');
        if ($dukandarId) {
            $b->where('p.dukandar_id', $dukandarId);
        }
        $rows = $b->get()->getResultArray();
        foreach ($rows as &$row) {
            $extra = $db->fieldExists('released_amount', 'dukandar_payout_lines')
                ? ', l.released_amount, l.released_at'
                : ', l.released_at';
            $row['lines'] = $db->query(
                'SELECT l.amount, s.id AS scan_id, s.created_at, s.pan, s.card_code, s.credit_amount, u.name AS customer_name, u.phone AS customer_phone' . $extra . '
                 FROM dukandar_payout_lines l
                 JOIN dukandar_scans s ON s.id = l.scan_id
                 LEFT JOIN users u ON u.id = s.customer_user_id
                 WHERE l.payout_id = ?
                 ORDER BY s.created_at ASC, s.id ASC',
                [(int) $row['id']]
            )->getResultArray();
            $waiting = 0.0;
            $sent = 0.0;
            foreach ($row['lines'] as $line) {
                $already = round((float) ($line['released_amount'] ?? 0), 2);
                $sent += $already;
                if (empty($line['released_at'])) {
                    $waiting += max(0.0, round((float) ($line['amount'] ?? 0) - $already, 2));
                }
            }
            $row['released_so_far'] = round($sent, 2);
            $row['waiting_amount'] = round($waiting, 2);
        }
        unset($row);

        return $rows;
    }

    public function submitProof(int $dukandarUserId, int $scanId, string $path, string $note = ''): void
    {
        $shop = $this->requireApprovedShop($dukandarUserId);
        $row  = $this->scans->find($scanId);
        if (! $row || (int) $row['dukandar_id'] !== (int) $shop['id']) {
            throw new RuntimeException('Sale not found.');
        }
        $due = $this->remainingDue($row);
        if ($due <= 0) {
            throw new RuntimeException('This sale is already paid.');
        }
        $this->applyMerchantPayout($dukandarUserId, $due, $path, $note, $scanId);
    }

    public function submitProofForOpen(int $dukandarUserId, string $path, string $note = '', ?float $amount = null): int
    {
        $shop = $this->requireApprovedShop($dukandarUserId);
        $id   = (int) $shop['id'];
        $due  = 0.0;
        foreach ($this->fifoUnpaidQueue($id) as $row) {
            $due += (float) $row['remaining'];
        }
        $pay = $amount === null ? $due : round($amount, 2);
        $res = $this->applyMerchantPayout($dukandarUserId, $pay, $path, $note);

        return count($res['lines']);
    }

    public function adminQueue(string $status = 'processing'): array
    {
        $builder = $this->scans
            ->select('dukandar_scans.*, dukandar_profiles.shop_name, dukandar_profiles.city, users.name as customer_name, users.phone as customer_phone')
            ->join('dukandar_profiles', 'dukandar_profiles.id = dukandar_scans.dukandar_id')
            ->join('users', 'users.id = dukandar_scans.customer_user_id', 'left');
        if ($status !== '' && $status !== 'all') {
            $builder->where('dukandar_scans.status', $status);
        }

        return $builder->orderBy('dukandar_scans.id', 'DESC')->findAll(120);
    }

    public function release(int $scanId, int $adminId, string $note = ''): void
    {
        $row = $this->scans->find($scanId);
        if (! $row) {
            throw new RuntimeException('Sale not found.');
        }
        if ($row['status'] === 'released') {
            return;
        }
        $db = Database::connect();
        $lines = $db->query(
            'SELECT l.*
             FROM dukandar_payout_lines l
             JOIN dukandar_payouts p ON p.id = l.payout_id
             WHERE l.scan_id = ? AND p.status = "approved" AND l.released_at IS NULL
             ORDER BY l.id ASC',
            [$scanId]
        )->getResultArray();
        if ($lines === []) {
            throw new RuntimeException('Approve the merchant payment first. Release to the customer stays a separate step.');
        }
        $earlier = $db->query(
            'SELECT COUNT(*) AS n
             FROM dukandar_payout_lines l
             JOIN dukandar_payouts p ON p.id = l.payout_id
             JOIN dukandar_scans s ON s.id = l.scan_id
             JOIN dukandar_scans cur ON cur.id = ?
             WHERE p.dukandar_id = cur.dukandar_id
               AND p.status = "approved"
               AND l.released_at IS NULL
               AND (s.created_at < cur.created_at OR (s.created_at = cur.created_at AND s.id < cur.id))
               AND (l.amount - COALESCE(l.released_amount, 0)) > 0.009',
            [$scanId]
        )->getRowArray();
        if ((int) ($earlier['n'] ?? 0) > 0) {
            throw new RuntimeException('Release earlier customers first. Benefit goes to the customer who came first.');
        }
        $touched = [];
        foreach ($lines as $line) {
            $this->releasePayoutLine(
                $line,
                $adminId,
                $note !== '' ? $note : ('released_by_' . $adminId)
            );
            $touched[(int) $line['payout_id']] = true;
        }
        foreach (array_keys($touched) as $payoutId) {
            $this->markPayoutReleasedIfDone((int) $payoutId);
        }
    }

    /**
     * After Admin approves merchant batch payment for a fully covered scan:
     * - Add net turnover (bill − benefit) to shop carry-forward ledger
     * - Release marketing credits
     * - On-approve tiers: MBF → merchant Solqam wallet/card (solqam.com shopping)
     * - Simple: MBF stays installment until Admin settles
     */
    protected function settleMerchantRewardAfterAdminApprove(array $scan): void
    {
        if (($scan['mbf_status'] ?? '') === 'settled' || ($scan['mbf_status'] ?? '') === 'installment') {
            return;
        }
        $shopId = (int) ($scan['dukandar_id'] ?? 0);
        if ($shopId < 1) {
            return;
        }
        $shop = $this->shops->find($shopId);
        if (! $shop) {
            return;
        }

        $mbf = round((float) ($scan['mbf_amount'] ?? 0), 2);
        $mkt = round((float) ($scan['marketing_credits'] ?? 0), 2);
        $net = round((float) ($scan['net_turnover'] ?? 0), 2);
        if ($net <= 0) {
            $net = round(max(0.0, (float) ($scan['bill_amount'] ?? 0) - (float) ($scan['credit_amount'] ?? 0)), 2);
        }

        $patch = [
            'net_turnover_balance' => round((float) ($shop['net_turnover_balance'] ?? 0) + $net, 2),
        ];
        if ($mkt > 0) {
            $patch['marketing_pending'] = max(0.0, round((float) ($shop['marketing_pending'] ?? 0) - $mkt, 2));
            $patch['marketing_balance'] = round((float) ($shop['marketing_balance'] ?? 0) + $mkt, 2);
        }

        $tier    = MerchantProgram::tierMeta($scan['program_tier'] ?? 'solqam');
        $timing  = (string) ($tier['mbf_timing'] ?? 'on_approve');
        $pending = max(0.0, round((float) ($shop['mbf_pending'] ?? 0) - $mbf, 2));

        if ($mbf <= 0 || $timing === 'marketing_only') {
            $patch['mbf_pending'] = $pending;
            $this->shops->update($shopId, $patch);
            $this->scans->update((int) $scan['id'], ['mbf_status' => 'settled']);

            return;
        }

        if ($timing === 'installment') {
            $this->shops->update($shopId, $patch);
            $this->scans->update((int) $scan['id'], ['mbf_status' => 'installment']);

            return;
        }

        // on_approve: credit merchant Solqam card/wallet for marketplace shopping.
        $this->creditMerchantCardMbf($shop, $mbf, (int) $scan['id']);
        $patch['mbf_pending'] = $pending;
        $patch['mbf_balance'] = round((float) ($shop['mbf_balance'] ?? 0) + $mbf, 2);
        $this->shops->update($shopId, $patch);
        $this->scans->update((int) $scan['id'], ['mbf_status' => 'settled']);
    }

    /** MBF → merchant user wallet (Solqam Card / solqam.com shopping). */
    protected function creditMerchantCardMbf(array $shop, float $mbf, int $scanId): void
    {
        $mbf = round($mbf, 2);
        if ($mbf <= 0) {
            return;
        }
        $uid = (int) ($shop['user_id'] ?? 0);
        if ($uid < 1) {
            return;
        }
        $ok = $this->wallet->credit(
            $uid,
            $mbf,
            'merchant_mbf',
            $scanId,
            'Merchant MBF to Solqam Card · sale #' . $scanId
        );
        if (! $ok) {
            throw new RuntimeException('Merchant card credit failed for sale #' . $scanId);
        }
    }

    /** Admin settles Simple-tier MBF installment (pending → merchant Solqam card). */
    public function settleInstallmentMbf(int $scanId, int $adminId = 0): void
    {
        $row = $this->scans->find($scanId);
        if (! $row) {
            throw new RuntimeException('Scan not found.');
        }
        if (($row['mbf_status'] ?? '') !== 'installment' && ($row['mbf_status'] ?? '') !== 'pending') {
            throw new RuntimeException('This scan MBF is already settled or not ready.');
        }
        $mbf = round((float) ($row['mbf_amount'] ?? 0), 2);
        $shopId = (int) ($row['dukandar_id'] ?? 0);
        $shop = $shopId > 0 ? $this->shops->find($shopId) : null;
        if (! $shop) {
            throw new RuntimeException('Merchant shop not found.');
        }
        if ($mbf > 0) {
            $this->creditMerchantCardMbf($shop, $mbf, $scanId);
            $pending = max(0.0, round((float) ($shop['mbf_pending'] ?? 0) - $mbf, 2));
            $bal     = round((float) ($shop['mbf_balance'] ?? 0) + $mbf, 2);
            $this->shops->update($shopId, [
                'mbf_pending' => $pending,
                'mbf_balance' => $bal,
            ]);
        }
        $this->scans->update($scanId, [
            'mbf_status' => 'settled',
            'admin_note' => trim((string) ($row['admin_note'] ?? '') . ' | mbf_settled_by_' . $adminId),
        ]);
    }

    /**
     * Move settled Solqam Card shopping reward into digital marketing.
     * One way only. Marketing credits cannot return to the card.
     *
     * @return array{moved:float,shopping_left:float,marketing_balance:float}
     */
    public function moveShoppingRewardToMarketing(int $userId, float $amount): array
    {
        $shop = $this->profileForUser($userId);
        if (! $shop || ($shop['approval_status'] ?? '') !== 'approved') {
            throw new RuntimeException('Approved shop required.');
        }
        $rule = MerchantProgram::rewardUseRule($shop['program_tier'] ?? 'solqam');
        if (! $rule['can_move_to_marketing']) {
            throw new RuntimeException('This category keeps the reward in digital marketing. There is no shopping balance to move.');
        }

        $amount = round($amount, 2);
        if ($amount < 1) {
            throw new RuntimeException('Enter at least Rs. 1.');
        }

        $shopping = round((float) ($shop['mbf_balance'] ?? 0), 2);
        $wallet   = round($this->wallet->getBalance($userId), 2);
        $movable  = round(min($shopping, max(0.0, $wallet)), 2);
        if ($movable < 1) {
            throw new RuntimeException('No shopping reward is on the card yet. It arrives after Admin approves your payment. Solqam Merchant waits until Admin settles the card reward.');
        }
        if ($amount > $movable + 0.001) {
            throw new RuntimeException('You can move up to Rs. ' . number_format($movable, 2) . ' from shopping to marketing.');
        }

        $ok = $this->wallet->debit(
            $userId,
            $amount,
            'merchant_mbf_to_marketing',
            (int) $shop['id'],
            'Moved Solqam Card shopping reward to digital marketing'
        );
        if (! $ok) {
            throw new RuntimeException('Could not move the shopping reward.');
        }

        $marketing = round((float) ($shop['marketing_balance'] ?? 0) + $amount, 2);
        $left      = round($shopping - $amount, 2);
        $this->shops->update((int) $shop['id'], [
            'mbf_balance'       => $left,
            'marketing_balance' => $marketing,
        ]);

        return [
            'moved'             => $amount,
            'shopping_left'     => $left,
            'marketing_balance' => $marketing,
        ];
    }

    public function reject(int $scanId, string $reason): void
    {
        $row = $this->scans->find($scanId);
        if (! $row) {
            throw new RuntimeException('Sale not found.');
        }
        if ($row['status'] === 'released') {
            throw new RuntimeException('Already released. Cannot reject.');
        }
        $this->scans->update($scanId, [
            'status'      => 'rejected',
            'rejected_at' => date('Y-m-d H:i:s'),
            'admin_note'  => $reason,
        ]);
    }

    public function setApproval(int $profileId, string $status, string $reason = ''): void
    {
        if (! in_array($status, ['approved', 'rejected', 'pending', 'suspended'], true)) {
            throw new RuntimeException('Invalid status.');
        }
        $existing = $this->shops->find($profileId) ?: [];
        $note = in_array($status, ['rejected', 'suspended'], true) ? $reason : null;
        $this->shops->update($profileId, [
            'approval_status'  => $status,
            'rejection_reason' => $note,
        ]);
        if ($status === 'approved' && ($existing['approval_status'] ?? '') !== 'approved') {
            $user = (new UserModel())->find((int) ($existing['user_id'] ?? 0));
            if ($user) {
                try {
                    \App\Services\Mail\MailService::sendMerchantApproved($user, $existing);
                } catch (\Throwable $e) {
                    log_message('error', 'Merchant approval email failed: ' . $e->getMessage());
                }
            }
        }
    }

    public function extractCardCode(string $raw): string
    {
        $raw = trim($raw);
        if (preg_match('#(?:card/c/|card_code=|code=)([A-Za-z0-9\-]+)#i', $raw, $m)) {
            $raw = $m[1];
        }
        $id = SolqamCardNumber::normalize($raw);
        if ($id !== '') {
            return $id;
        }
        $raw = strtoupper(trim($raw));
        if (preg_match('/SQC-[A-Z0-9]{6,12}/', $raw, $m)) {
            return $m[0];
        }
        $digitsOnly = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digitsOnly) >= 16) {
            if (preg_match('/8808\d{12}/', $digitsOnly, $m)) {
                return $m[0];
            }
            if (strlen($digitsOnly) === 16) {
                return $digitsOnly;
            }
        }
        $digits = preg_replace('/[^A-Z0-9]/', '', $raw) ?? '';
        if (str_starts_with($digits, 'SQC') && strlen($digits) >= 9) {
            return 'SQC-' . substr($digits, 3, 8);
        }

        return '';
    }

    public function formatPan(string $pan): string
    {
        $id = SolqamCardNumber::normalize($pan);
        if ($id !== '') {
            return SolqamCardNumber::display($id);
        }
        $pan = preg_replace('/\D+/', '', $pan) ?? '';

        return trim(chunk_split($pan, 4, ' '));
    }

    public function maskPan(string $pan): string
    {
        $id = SolqamCardNumber::normalize($pan);
        if ($id !== '') {
            $parts = SolqamCardNumber::decode($id);

            return ($parts['division_code'] ?: $id[0]) . '-••-' . ($parts['type'] ?? 'C') . '-••••' . substr((string) ($parts['unique'] ?? $id), -4);
        }
        $pan = preg_replace('/\D+/', '', $pan) ?? '';
        if (strlen($pan) < 8) {
            return '•••• •••• •••• ••••';
        }

        return substr($pan, 0, 4) . ' •••• •••• ' . substr($pan, -4);
    }

    protected function findCard(string $raw): ?array
    {
        $token = $this->extractCardCode($raw);
        if ($token === '') {
            return null;
        }
        $byPan = $this->cards->byPan($token);
        if ($byPan) {
            return $byPan;
        }
        if (preg_match('/^\d{16}$/', $token)) {
            return $this->cards->byCode($token);
        }

        return $this->cards->byCode($token);
    }

    protected function hydrateCard(array $card, int $userId): array
    {
        if ($card === [] || empty($card['id'])) {
            return $card;
        }
        $patch = [];
        if (! SolqamCardNumber::isValid((string) ($card['pan'] ?? ''))) {
            $pan = $this->mintPan((int) $card['id'], $userId);
            $patch['pan']   = $pan;
            $patch['last4'] = substr($pan, -4);
            $card['pan']    = $pan;
            $card['last4']  = $patch['last4'];
        }
        if (empty($card['cvv'])) {
            $patch['cvv'] = str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
            $card['cvv']  = $patch['cvv'];
        }
        if (empty($card['expires_at']) || $card['expires_at'] === '0000-00-00') {
            $issued = $card['issued_at'] ?? date('Y-m-d');
            $patch['expires_at'] = date('Y-m-d', strtotime($issued . ' +5 years'));
            $card['expires_at']  = $patch['expires_at'];
        }
        if (empty($card['holder_name'])) {
            $user = (new UserModel())->find($userId);
            $patch['holder_name'] = strtoupper((string) ($user['name'] ?? 'SOLQAM MEMBER'));
            $card['holder_name']  = $patch['holder_name'];
        }
        if ($patch !== []) {
            try {
                $this->cards->update((int) $card['id'], $patch);
            } catch (\Throwable $e) {
            }
        }
        $pan = (string) ($card['pan'] ?? '');
        $exp = (string) ($card['expires_at'] ?? '');
        $card['pan_grouped']  = $this->formatPan($pan);
        $card['pan_masked']   = $this->maskPan($pan);
        $card['id_parts']     = SolqamCardNumber::decode($pan);
        $unique               = (string) ($card['id_parts']['unique'] ?? '');
        $card['last4']        = $unique !== '' ? substr($unique, -4) : substr($pan, -4);
        $card['expires_fmt']  = $exp !== '' ? date('m/y', strtotime($exp)) : '—';
        $card['member_since'] = ! empty($card['issued_at']) ? date('m/y', strtotime((string) $card['issued_at'])) : date('m/y');
        $card['is_frozen']    = ($card['status'] ?? '') === 'frozen' || ! empty($card['frozen_at']);
        $card['has_pin']      = ! empty($card['pin_hash']);
        $card['network']      = 'SOLQAM';
        $card['product']      = 'Marketplace Credit';
        $compact              = SolqamCardNumber::normalize($pan) ?: $pan;
        $card['share_url']    = $compact !== '' ? site_url('card/c/' . $compact) : '';
        $card['qr']           = $card['share_url'] !== '' ? $card['share_url'] : SolqamCardNumber::display($pan);

        return $card;
    }

    protected function mintPan(int $cardId, int $userId, ?string $forcedSerial = null): string
    {
        $user = (new UserModel())->find($userId) ?: [];
        $shop = $this->profileForUser($userId);
        $type = SolqamCardNumber::typeForUser($user, (bool) $shop);

        return SolqamCardNumber::mintFromGeo($user, $type, $shop, $forcedSerial);
    }

    public function remintAsMerchant(int $userId): void
    {
        $card = $this->cards->forUser($userId);
        if (! $card) {
            $this->issueCard($userId);

            return;
        }
        $pan = $this->mintPan((int) $card['id'], $userId);
        $this->cards->update((int) $card['id'], [
            'pan'   => $pan,
            'last4' => substr($pan, -4),
        ]);
    }

    public function refreshMerchantCategoryPan(int $userId): void
    {
        $card = $this->cards->forUser($userId);
        if (! $card) {
            return;
        }
        $parts  = SolqamCardNumber::decode((string) ($card['pan'] ?? ''));
        $serial = (string) ($parts['unique'] ?? '');
        if (($parts['type'] ?? '') !== 'M' || $serial === '') {
            $this->remintAsMerchant($userId);

            return;
        }
        $user = (new UserModel())->find($userId) ?: [];
        $shop = $this->profileForUser($userId);
        $pan  = SolqamCardNumber::mintFromGeo($user, 'M', $shop, $serial);
        $this->cards->update((int) $card['id'], [
            'pan'   => $pan,
            'last4' => substr($pan, -4),
        ]);
    }

    public function assignGoldenNumber(int $userId, int $goldenId): string
    {
        $goldModel = new \App\Models\SolqamGoldenNumberModel();
        $gold      = $goldModel->find($goldenId);
        if (! $gold) {
            throw new RuntimeException('Golden number not found.');
        }
        if (($gold['status'] ?? '') === 'assigned') {
            throw new RuntimeException('This golden number is already assigned.');
        }
        $serial = (string) $gold['serial'];
        $type   = strtoupper((string) $gold['member_type']);
        $width  = $type === 'M' ? 7 : 8;
        $serial = str_pad(preg_replace('/\D+/', '', $serial) ?? '', $width, '0', STR_PAD_LEFT);
        $used   = $this->cards->findAll(5000);
        foreach ($used as $row) {
            $parts = SolqamCardNumber::decode((string) ($row['pan'] ?? ''));
            if (SolqamGeoCatalog::memberType((string) ($parts['type'] ?? '')) === ($type === 'M' ? 'M' : 'C')
                && (string) ($parts['unique'] ?? '') === $serial
                && (int) ($row['user_id'] ?? 0) !== $userId
            ) {
                throw new RuntimeException('That serial is already on another Solqam Card.');
            }
        }
        $this->issueCard($userId);
        $card = $this->cards->forUser($userId);
        if (! $card) {
            throw new RuntimeException('Could not issue a Solqam Card for this member.');
        }
        $user = (new UserModel())->find($userId) ?: [];
        $shop = $this->profileForUser($userId);
        $want = strtoupper((string) $gold['member_type']);
        $have = SolqamCardNumber::typeForUser($user, (bool) $shop);
        if ($want === 'M' && ! $shop) {
            throw new RuntimeException('Assign a merchant golden number only to a registered merchant.');
        }
        if ($want === 'C' && $have === 'M') {
            throw new RuntimeException('This is a customer golden number. Pick a merchant golden number for this shop.');
        }
        $pan = SolqamCardNumber::mintFromGeo($user, $want === 'M' ? 'M' : $have, $shop, (string) $gold['serial']);
        $this->cards->update((int) $card['id'], [
            'pan'   => $pan,
            'last4' => substr($pan, -4),
        ]);
        $goldModel->update($goldenId, [
            'status'  => 'assigned',
            'user_id' => $userId,
            'card_id' => (int) $card['id'],
        ]);

        return SolqamCardNumber::display($pan);
    }

    protected function userGeo(int $userId): array
    {
        try {
            $user = (new UserModel())->find($userId);
            if ($user && trim((string) ($user['city'] ?? '')) !== '') {
                return [
                    'city'     => (string) $user['city'],
                    'province' => (string) ($user['province'] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
        }
        try {
            $addr = (new \App\Models\AddressModel())->getDefaultAddress($userId);
            if ($addr && trim((string) ($addr['city'] ?? '')) !== '') {
                return [
                    'city'     => (string) $addr['city'],
                    'province' => (string) ($addr['province'] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
        }
        $shop = $this->profileForUser($userId);
        if ($shop) {
            return [
                'city'     => (string) ($shop['city'] ?? ''),
                'province' => '',
            ];
        }
        try {
            $seller = (new \App\Models\SellerProfileModel())->getByUserId($userId);
            if ($seller) {
                return [
                    'city'     => (string) ($seller['city'] ?? ''),
                    'province' => '',
                ];
            }
        } catch (\Throwable $e) {
        }

        return ['city' => 'Abbottabad', 'province' => 'KPK'];
    }

    protected function luhnCheckDigit(string $number): string
    {
        $sum    = 0;
        $alt    = true;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $n = (int) $number[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = ! $alt;
        }

        return (string) ((10 - ($sum % 10)) % 10);
    }

    protected function assertCvv(array $card, string $cvv): void
    {
        $cvv = preg_replace('/\D+/', '', $cvv) ?? '';
        if ($cvv === '' || ! hash_equals((string) ($card['cvv'] ?? ''), $cvv)) {
            throw new RuntimeException('CVV does not match this Solqam Card.');
        }
    }

    protected function assertPin(array $card, string $pin): void
    {
        $pin = preg_replace('/\D+/', '', $pin) ?? '';
        if ($pin === '' || empty($card['pin_hash']) || ! password_verify($pin, (string) $card['pin_hash'])) {
            throw new RuntimeException('Shop PIN is required and must match the customer card.');
        }
    }

    /** Keep a typed mobile. A Google placeholder is not a phone, so it is stored blank. */
    private function profilePhoneToStore(string $phone): string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return '';
        }
        $local = pk_store_phone($phone);
        if ($local !== '') {
            return $local;
        }
        if (str_starts_with(strtolower($phone), 'oauth:')) {
            return '';
        }

        return $phone;
    }

    /** If the account still has a Google placeholder, save the real mobile the shop typed. */
    private function adoptAccountPhone(int $userId, string $phone): void
    {
        $local = pk_store_phone($phone);
        if ($local === '' || $userId < 1) {
            return;
        }
        try {
            $db   = \Config\Database::connect();
            $user = $db->table('users')->select('id, phone')->where('id', $userId)->get()->getRowArray();
            if (! $user) {
                return;
            }
            $current = strtolower(trim((string) ($user['phone'] ?? '')));
            if ($current !== '' && ! str_starts_with($current, 'oauth:')) {
                return;
            }
            if (str_starts_with($current, 'oauth:g')) {
                return;
            }
            $ten   = substr($local, 1);
            $taken = $db->table('users')->select('id')
                ->groupStart()
                ->where('phone', $local)
                ->orWhere('phone', $ten)
                ->orWhere('phone', '+92' . $ten)
                ->orWhere('phone', '92' . $ten)
                ->groupEnd()
                ->where('id !=', $userId)
                ->get()
                ->getRowArray();
            if ($taken) {
                return;
            }
            $db->table('users')->where('id', $userId)->update([
                'phone'      => $local,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if ((int) session()->get('user.id') === $userId) {
                session()->set('user.phone', $local);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Adopt shop phone: ' . $e->getMessage());
        }
    }

    public function maskPhone(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($d) < 6) {
            return '—';
        }

        return substr($d, 0, 4) . '••••' . substr($d, -3);
    }

    public static function normalizeOccupancy($raw): ?string
    {
        $v = strtolower(trim((string) $raw));
        if (in_array($v, ['owner', 'owned'], true)) {
            return 'owner';
        }
        if (in_array($v, ['rent', 'rented', 'rental', 'tenant'], true)) {
            return 'rent';
        }

        return null;
    }

    public static function normalizeBusinessYear($raw): ?int
    {
        $y   = (int) preg_replace('/[^0-9]/', '', (string) $raw);
        $max = (int) date('Y');
        if ($y < 1900 || $y > $max) {
            return null;
        }

        return $y;
    }

    /**
     * Split newly held installment amount into weekly dues (max 4 parts).
     *
     * @return list<float>
     */
    protected function splitInstallmentParts(float $amount): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return [];
        }
        $n = $amount >= 400 ? 4 : ($amount >= 200 ? 3 : ($amount >= 100 ? 2 : 1));
        $base = floor(($amount / $n) * 100) / 100;
        $parts = array_fill(0, $n, $base);
        $parts[$n - 1] = round($amount - ($base * ($n - 1)), 2);

        return $parts;
    }

    protected function scheduleCustomerInstallments(array $scan, float $amount): void
    {
        $parts = $this->splitInstallmentParts($amount);
        if ($parts === []) {
            return;
        }
        $db = Database::connect();
        if (! $db->tableExists('dukandar_installments')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        foreach ($parts as $i => $amt) {
            if ($amt <= 0) {
                continue;
            }
            $db->table('dukandar_installments')->insert([
                'scan_id'          => (int) $scan['id'],
                'dukandar_id'      => (int) ($scan['dukandar_id'] ?? 0),
                'customer_user_id' => (int) ($scan['customer_user_id'] ?? 0),
                'amount'           => $amt,
                'due_at'           => date('Y-m-d', strtotime('+' . ($i + 1) . ' week')),
                'status'           => 'pending',
                'created_at'       => $now,
            ]);
        }
    }

    /** Cron/spark: release all installment rows that are due (or overdue). */
    public function releaseDueInstallments(?string $asOfDate = null, int $adminId = 0): int
    {
        SchemaHeal::ensureCardNetwork();
        $db = Database::connect();
        if (! $db->tableExists('dukandar_installments')) {
            return 0;
        }
        $asOf = $asOfDate ?: date('Y-m-d');
        $rows = $db->table('dukandar_installments')
            ->where('status', 'pending')
            ->where('due_at <=', $asOf)
            ->orderBy('due_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $n = 0;
        foreach ($rows as $row) {
            try {
                // settleCustomerInstallment also FIFO-marks matching schedule rows released
                $this->settleCustomerInstallment((int) $row['scan_id'], $adminId, (float) $row['amount']);
                $fresh = $db->table('dukandar_installments')->where('id', (int) $row['id'])->get()->getRowArray();
                if (($fresh['status'] ?? '') === 'pending') {
                    $db->table('dukandar_installments')->where('id', (int) $row['id'])->update([
                        'status'      => 'released',
                        'released_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                $n++;
            } catch (\Throwable $e) {
                // held may already be cleared — mark skipped
                try {
                    $db->table('dukandar_installments')->where('id', (int) $row['id'])->update([
                        'status' => 'skipped',
                    ]);
                } catch (\Throwable $e2) {
                }
            }
        }

        return $n;
    }

    /** @return list<array<string,mixed>> */
    public function customerInstallmentSchedule(int $customerUserId): array
    {
        $db = Database::connect();
        if (! $db->tableExists('dukandar_installments') || $customerUserId < 1) {
            return [];
        }

        return $db->table('dukandar_installments i')
            ->select('i.*, dukandar_profiles.shop_name')
            ->join('dukandar_profiles', 'dukandar_profiles.id = i.dukandar_id', 'left')
            ->where('i.customer_user_id', $customerUserId)
            ->orderBy('i.due_at', 'ASC')
            ->get()->getResultArray();
    }

    public function spendMarketingCredits(int $dukandarUserId, string $packageCode): array
    {
        SchemaHeal::ensureCardNetwork();
        $shop = $this->requireApprovedShop($dukandarUserId);
        $code = strtolower(trim($packageCode));
        $pkg  = MerchantProgram::MARKETING_PACKAGES[$code] ?? null;
        if (! $pkg) {
            throw new RuntimeException('Unknown marketing package.');
        }
        $need = round((float) $pkg['credits'], 2);
        $bal  = round((float) ($shop['marketing_balance'] ?? 0), 2);
        if ($bal + 0.001 < $need) {
            throw new RuntimeException('Not enough marketing credits. Need Rs. ' . number_format($need, 0) . ', have Rs. ' . number_format($bal, 0) . '.');
        }
        $phones = [];
        if ($code === 'campaign_sms') {
            $phones = $this->shopCampaignPhones((int) $shop['id']);
            if ($phones === []) {
                throw new RuntimeException('No customers with a phone on your scan history yet. SMS pack stays unspent.');
            }
        }
        $db = Database::connect();
        $this->shops->update((int) $shop['id'], [
            'marketing_balance' => round($bal - $need, 2),
        ]);
        $starts = date('Y-m-d H:i:s');
        $ends   = date('Y-m-d H:i:s', strtotime('+' . (int) $pkg['days'] . ' days'));
        $until  = date('d M Y', strtotime($ends));
        $note   = match ($code) {
            'boost_nearby' => 'Higher on the nearby and city shop list until ' . $until . '.',
            'spotlight'    => 'Featured card at the top of the partner directory until ' . $until . '.',
            'campaign_sms' => 'Promo SMS queued for ' . count($phones) . ' customer(s) who already shopped here.',
            default        => 'Package active until ' . $until . '.',
        };
        $db->table('dukandar_marketing_orders')->insert([
            'dukandar_id'   => (int) $shop['id'],
            'package_code'  => $code,
            'package_label' => (string) $pkg['label'],
            'credits_spent' => $need,
            'status'        => 'active',
            'starts_at'     => $starts,
            'ends_at'       => $ends,
            'sms_sent'      => 0,
            'result_note'   => $note,
            'created_at'    => $starts,
        ]);
        $orderId = (int) $db->insertID();
        $smsSent = 0;
        if ($code === 'campaign_sms') {
            $shopName = trim((string) ($shop['shop_name'] ?? 'A Solqam shop'));
            $city     = trim((string) ($shop['city'] ?? ''));
            $pct      = (int) MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? 5);
            $where    = $city !== '' ? $shopName . ', ' . $city : $shopName;
            $msg      = 'Solqam: ' . $where . ' is on Solqam Card. Visit again and earn ' . $pct . '% benefit on your bill.';
            foreach ($phones as $phone) {
                SmsNotifier::send($phone, $msg, 'merchant_campaign_sms');
                $smsSent++;
            }
            $note = 'Promo SMS sent to ' . $smsSent . ' customer(s) who already shopped here.';
            if ($orderId > 0) {
                $db->table('dukandar_marketing_orders')->where('id', $orderId)->update([
                    'sms_sent'    => $smsSent,
                    'result_note' => $note,
                ]);
            }
        }

        return [
            'package'  => $pkg,
            'spent'    => $need,
            'balance'  => round($bal - $need, 2),
            'ends_at'  => $ends,
            'sms_sent' => $smsSent,
            'effect'   => $note,
        ];
    }

    /**
     * Distinct customer phones from this shop's scan history.
     *
     * @return list<string>
     */
    public function shopCampaignPhones(int $dukandarId, int $limit = 200): array
    {
        $phones = [];
        foreach ($this->shopCustomerLedger($dukandarId) as $row) {
            $phone = trim((string) ($row['customer_phone'] ?? ''));
            if ($phone === '' || isset($phones[$phone])) {
                continue;
            }
            $phones[$phone] = true;
            if (count($phones) >= $limit) {
                break;
            }
        }

        return array_keys($phones);
    }

    /** @return list<array<string,mixed>> */
    public function marketingOrdersForShop(int $dukandarId): array
    {
        $this->activePlacementMap();
        $db = Database::connect();
        if (! $db->tableExists('dukandar_marketing_orders') || $dukandarId < 1) {
            return [];
        }

        return $db->table('dukandar_marketing_orders')
            ->where('dukandar_id', $dukandarId)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
    }

    public function requestTierUpgrade(int $dukandarUserId, string $toTier, string $note = ''): int
    {
        SchemaHeal::ensureCardNetwork();
        $shop = $this->requireApprovedShop($dukandarUserId);
        $to   = MerchantProgram::normalizeTier($toTier);
        $from = MerchantProgram::normalizeTier($shop['program_tier'] ?? 'solqam');
        if ($to === $from) {
            throw new RuntimeException('You are already on this category.');
        }
        $db = Database::connect();
        $open = $db->table('dukandar_tier_requests')
            ->where('dukandar_id', (int) $shop['id'])
            ->where('status', 'pending')
            ->countAllResults();
        if ($open > 0) {
            throw new RuntimeException('You already have a pending category upgrade request.');
        }
        $db->table('dukandar_tier_requests')->insert([
            'dukandar_id' => (int) $shop['id'],
            'from_tier'   => $from,
            'to_tier'     => $to,
            'note'        => $note !== '' ? $note : null,
            'status'      => 'pending',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return (int) $db->insertID();
    }

    /** @return list<array<string,mixed>> */
    public function pendingTierRequests(): array
    {
        $db = Database::connect();
        if (! $db->tableExists('dukandar_tier_requests')) {
            return [];
        }

        return $db->table('dukandar_tier_requests r')
            ->select('r.*, dukandar_profiles.shop_name, dukandar_profiles.city, dukandar_profiles.merchant_code, dukandar_profiles.benefit_percent, dukandar_profiles.whatsapp, dukandar_profiles.phone')
            ->join('dukandar_profiles', 'dukandar_profiles.id = r.dukandar_id', 'left')
            ->where('r.status', 'pending')
            ->orderBy('r.id', 'ASC')
            ->get()->getResultArray();
    }

    public function decideTierRequest(int $requestId, string $status, int $adminId, string $adminNote = '', ?string $programTier = null, $benefitPercent = null): void
    {
        $status = strtolower(trim($status));
        if (! in_array($status, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Invalid decision.');
        }
        $db  = Database::connect();
        $row = $db->table('dukandar_tier_requests')->where('id', $requestId)->get()->getRowArray();
        if (! $row || ($row['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Request not found or already decided.');
        }
        if ($status === 'approved') {
            $tier = MerchantProgram::normalizeTier($programTier !== null && $programTier !== '' ? $programTier : ($row['to_tier'] ?? 'solqam'));
            $pct  = $benefitPercent === null || $benefitPercent === ''
                ? 5
                : MerchantProgram::normalizeBenefitPercent($benefitPercent);
            $this->shops->update((int) $row['dukandar_id'], [
                'program_tier'    => $tier,
                'benefit_percent' => $pct,
            ]);
        }
        $db->table('dukandar_tier_requests')->where('id', $requestId)->update([
            'status'     => $status,
            'admin_note' => $adminNote !== '' ? $adminNote : null,
            'decided_by' => $adminId,
            'decided_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Advanced merchant analytics for hub. */
    public function merchantAnalytics(int $dukandarUserId): array
    {
        SchemaHeal::ensureCardNetwork();
        $shop = $this->profileForUser($dukandarUserId);
        if (! $shop) {
            throw new RuntimeException('Merchant profile not found.');
        }
        $id = (int) $shop['id'];
        $db = Database::connect();
        $monthStart = date('Y-m-01 00:00:00');
        $agg = $db->query(
            'SELECT
                COUNT(*) AS scans,
                COALESCE(SUM(bill_amount),0) AS sales,
                COALESCE(SUM(credit_amount),0) AS benefits,
                COALESCE(SUM(CASE WHEN status = "released" THEN credit_amount ELSE 0 END),0) AS released,
                COALESCE(SUM(mbf_amount),0) AS mbf_total,
                COALESCE(SUM(marketing_credits),0) AS mkt_total,
                COALESCE(SUM(reward_base),0) AS reward_total
             FROM dukandar_scans WHERE dukandar_id = ? AND status <> "rejected"',
            [$id]
        )->getRowArray() ?: [];
        $month = $db->query(
            'SELECT
                COUNT(*) AS scans,
                COALESCE(SUM(bill_amount),0) AS sales,
                COALESCE(SUM(credit_amount),0) AS benefits
             FROM dukandar_scans WHERE dukandar_id = ? AND status <> "rejected" AND created_at >= ?',
            [$id, $monthStart]
        )->getRowArray() ?: [];
        $daily = $db->query(
            'SELECT DATE(created_at) AS d,
                    COUNT(*) AS scans,
                    COALESCE(SUM(bill_amount),0) AS sales,
                    COALESCE(SUM(credit_amount),0) AS benefits
             FROM dukandar_scans
             WHERE dukandar_id = ? AND status <> "rejected" AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC',
            [$id]
        )->getResultArray();
        $top = $db->query(
            'SELECT s.customer_user_id, u.name AS customer_name,
                    COUNT(*) AS visits,
                    COALESCE(SUM(s.bill_amount),0) AS sales,
                    COALESCE(SUM(s.credit_amount),0) AS benefits
             FROM dukandar_scans s
             LEFT JOIN users u ON u.id = s.customer_user_id
             WHERE s.dukandar_id = ? AND s.status <> "rejected"
             GROUP BY s.customer_user_id, u.name
             ORDER BY sales DESC
             LIMIT 8',
            [$id]
        )->getResultArray();
        $installments = [];
        if ($db->tableExists('dukandar_installments')) {
            $installments = $db->table('dukandar_installments')
                ->select('status, COUNT(*) AS n, COALESCE(SUM(amount),0) AS amount')
                ->where('dukandar_id', $id)
                ->groupBy('status')
                ->get()->getResultArray();
        }
        $overview = $this->dukandarOverview($dukandarUserId);

        return [
            'shop'          => $shop,
            'lifetime'      => [
                'scans'     => (int) ($agg['scans'] ?? 0),
                'sales'     => (float) ($agg['sales'] ?? 0),
                'benefits'  => (float) ($agg['benefits'] ?? 0),
                'released'  => (float) ($agg['released'] ?? 0),
                'mbf_total' => (float) ($agg['mbf_total'] ?? 0),
                'mkt_total' => (float) ($agg['mkt_total'] ?? 0),
                'reward'    => (float) ($agg['reward_total'] ?? 0),
            ],
            'month'         => [
                'scans'    => (int) ($month['scans'] ?? 0),
                'sales'    => (float) ($month['sales'] ?? 0),
                'benefits' => (float) ($month['benefits'] ?? 0),
            ],
            'daily'         => $daily,
            'top_customers' => $top,
            'installments'  => $installments,
            'summary'       => $overview['summary'] ?? [],
            'marketing'     => $this->marketingOrdersForShop($id),
            'tier_requests' => $db->tableExists('dukandar_tier_requests')
                ? $db->table('dukandar_tier_requests')->where('dukandar_id', $id)->orderBy('id', 'DESC')->get()->getResultArray()
                : [],
        ];
    }

    protected function requireApprovedShop(int $userId, bool $allowWhenPaymentBlocked = false): array
    {
        $shop = $this->profileForUser($userId);
        if (! $shop) {
            throw new RuntimeException('Open a merchant profile first.');
        }
        if (($shop['approval_status'] ?? '') !== 'approved') {
            throw new RuntimeException('Solqam must approve your shop before you can scan cards.');
        }
        if (! $allowWhenPaymentBlocked && (int) ($shop['payment_blocked'] ?? 0) === 1) {
            throw new RuntimeException('This shop app is suspended. Benefit has been unpaid for a full week. Pay Solqam, then scanning opens again.');
        }

        return $shop;
    }

    /**
     * Daily benefit should be sent at day end. A missed day can be paid the next day,
     * or together with the next day's benefit. Benefit still unpaid after 7 days
     * suspends the merchant app until that overdue amount is paid or queued.
     */
    public function syncMonthlyPaymentBlocks(): void
    {
        try {
            $db = Database::connect();
            if (! $db->tableExists('dukandar_profiles') || ! $db->fieldExists('payment_blocked', 'dukandar_profiles') || ! $db->tableExists('dukandar_scans')) {
                return;
            }
            $cut = date('Y-m-d H:i:s', time() - (7 * 24 * 60 * 60));
            $overdueSql = 'SELECT dukandar_id
                FROM dukandar_scans
                WHERE created_at <= ' . $db->escape($cut) . '
                  AND status NOT IN ("rejected", "released")
                  AND GREATEST(credit_amount - COALESCE(paid_amount, 0) - COALESCE(queued_amount, 0), 0) > 0.009
                GROUP BY dukandar_id';
            $db->query(
                'UPDATE dukandar_profiles
                 SET payment_blocked = 1,
                     payment_blocked_at = IF(payment_blocked = 1, payment_blocked_at, ' . $db->escape(date('Y-m-d H:i:s')) . '),
                     payment_block_reason = "Benefit unpaid for a full week."
                 WHERE approval_status = "approved"
                   AND id IN (' . $overdueSql . ')'
            );
            $db->query(
                'UPDATE dukandar_profiles
                 SET payment_blocked = 0, payment_blocked_at = NULL, payment_block_reason = NULL
                 WHERE payment_blocked = 1
                   AND id NOT IN (' . $overdueSql . ')'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Monthly payment block: ' . $e->getMessage());
        }
    }

    /** @return list<array{city:string,pending:int,approved:int}> */
    public function merchantAreas(): array
    {
        $rows = Database::connect()->query(
            'SELECT COALESCE(NULLIF(TRIM(city), ""), "Unknown") AS city,
                    SUM(CASE WHEN approval_status = "pending" THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN approval_status = "approved" THEN 1 ELSE 0 END) AS approved
             FROM dukandar_profiles
             GROUP BY COALESCE(NULLIF(TRIM(city), ""), "Unknown")
             ORDER BY pending DESC, city ASC'
        )->getResultArray();

        return $rows;
    }

    /** Pending shops in one city, best category and highest % first. */
    public function merchantsInArea(string $city): array
    {
        $city = trim($city);
        $builder = $this->shops->builder();
        $builder->select('dukandar_profiles.*, users.email as owner_email, users.phone as owner_phone')
            ->join('users', 'users.id = dukandar_profiles.user_id', 'left')
            ->where('dukandar_profiles.approval_status', 'pending');
        if ($city === '' || strcasecmp($city, 'Unknown') === 0) {
            $builder->groupStart()->where('dukandar_profiles.city', '')->orWhere('dukandar_profiles.city', null)->groupEnd();
        } else {
            $builder->where('dukandar_profiles.city', $city);
        }
        $rows = $builder->get()->getResultArray();
        usort($rows, static function (array $a, array $b): int {
            $ra = MerchantProgram::tierRank($a['program_tier'] ?? 'solqam');
            $rb = MerchantProgram::tierRank($b['program_tier'] ?? 'solqam');
            if ($ra !== $rb) {
                return $rb <=> $ra;
            }
            $pa = (int) ($a['benefit_percent'] ?? 0);
            $pb = (int) ($b['benefit_percent'] ?? 0);
            if ($pa !== $pb) {
                return $pb <=> $pa;
            }

            return strcmp((string) ($a['shop_name'] ?? ''), (string) ($b['shop_name'] ?? ''));
        });

        return $rows;
    }
}
