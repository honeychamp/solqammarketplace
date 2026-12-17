<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\DukandarProfileModel;
use App\Services\Card\CardNetworkService;

class DukandarController extends BaseController
{
    public function index()
    {
        \App\Services\Platform\SchemaHeal::ensureCardNetwork();
        $status = (string) $this->request->getGet('status');
        $model  = new DukandarProfileModel();
        $builder = $model->select('dukandar_profiles.*, users.email as owner_email, users.phone as owner_phone, users.name as user_name')
            ->join('users', 'users.id = dukandar_profiles.user_id', 'left')
            ->orderBy('dukandar_profiles.id', 'DESC');
        if (in_array($status, ['pending', 'approved', 'rejected', 'suspended'], true)) {
            $builder->where('dukandar_profiles.approval_status', $status);
        }
        $city = trim((string) $this->request->getGet('city'));
        $category = trim((string) $this->request->getGet('category'));
        $tier = trim((string) $this->request->getGet('program_tier'));
        if ($city !== '') {
            $builder->where('dukandar_profiles.city', $city);
        }
        if ($category !== '') {
            $builder->groupStart()
                ->where('dukandar_profiles.category', $category)
                ->orWhere('dukandar_profiles.category_code', $category)
                ->groupEnd();
        }
        if ($tier !== '') {
            $builder->where('dukandar_profiles.program_tier', \App\Services\Card\MerchantProgram::normalizeTier($tier));
        }
        hub_apply_search($builder, [
            'dukandar_profiles.shop_name',
            'dukandar_profiles.owner_name',
            'dukandar_profiles.city',
            'dukandar_profiles.area',
            'dukandar_profiles.address',
            'dukandar_profiles.province',
            'dukandar_profiles.phone',
            'dukandar_profiles.whatsapp',
            'dukandar_profiles.merchant_code',
            'dukandar_profiles.category',
            'users.phone',
            'users.email',
            'users.name',
        ], 'dukandar_profiles.id');
        $rows = $builder->paginate(40);
        $ids  = array_map(static fn ($r) => (int) ($r['id'] ?? 0), $rows ?: []);
        $byId = [];
        if ($ids !== []) {
            $agg = \Config\Database::connect()->query(
                'SELECT dukandar_id,
                        COALESCE(SUM(CASE WHEN status <> "rejected" THEN GREATEST(credit_amount - COALESCE(paid_amount, 0) - COALESCE(queued_amount, 0), 0) ELSE 0 END), 0) AS pending,
                        COALESCE(SUM(CASE WHEN status <> "rejected" THEN COALESCE(queued_amount, 0) ELSE 0 END), 0) AS processing,
                        COALESCE(SUM(CASE WHEN status <> "rejected" THEN credit_amount ELSE 0 END), 0) AS credits
                 FROM dukandar_scans
                 WHERE dukandar_id IN (' . implode(',', $ids) . ')
                 GROUP BY dukandar_id'
            )->getResultArray();
            foreach ($agg as $a) {
                $byId[(int) $a['dukandar_id']] = $a;
            }
        }
        foreach ($rows as &$row) {
            $t = $byId[(int) $row['id']] ?? [];
            $row['credits_pending']    = (float) ($t['pending'] ?? 0);
            $row['credits_processing'] = (float) ($t['processing'] ?? 0);
            $row['credits_total']      = (float) ($t['credits'] ?? 0);
        }
        unset($row);

        $net = new CardNetworkService();

        return view('admin/dukandar/index', [
            'title'         => 'Merchants — Solqam Admin',
            'shops'         => $rows,
            'pager'         => $model->pager,
            'currentStatus' => $status,
            'filters'       => [
                'city'         => $city,
                'category'     => $category,
                'program_tier' => $tier,
            ],
            'cities'        => array_values(array_filter(array_map(
                static fn ($row) => (string) ($row['city'] ?? ''),
                \Config\Database::connect()->table('dukandar_profiles')->select('city')->distinct()->orderBy('city', 'ASC')->get()->getResultArray()
            ))),
            'categories'    => \App\Services\Card\SolqamGeoCatalog::merchantCategories() ?: CardNetworkService::CATEGORIES,
            'tierRequests'  => $net->pendingTierRequests(),
        ]);
    }

    public function areas()
    {
        $net = new CardNetworkService();

        return view('admin/dukandar/areas', [
            'title' => 'Review merchants by area — Solqam Admin',
            'areas' => $net->merchantAreas(),
        ]);
    }

    public function areaSheet()
    {
        $city = trim((string) $this->request->getGet('city'));
        $net  = new CardNetworkService();

        return view('admin/dukandar/area_sheet', [
            'title' => 'Area review — ' . ($city !== '' ? $city : 'Unknown'),
            'city'  => $city !== '' ? $city : 'Unknown',
            'shops' => $net->merchantsInArea($city !== '' ? $city : 'Unknown'),
        ]);
    }

    public function credits()
    {
        $net    = new CardNetworkService();
        $status = (string) ($this->request->getGet('status') ?: 'processing');

        $rows = $net->adminQueue($status);
        foreach ($rows as &$row) {
            $row['approved_waiting'] = $net->approvedWaitingForScan((int) ($row['id'] ?? 0));
        }
        unset($row);

        return view('admin/dukandar/credits', [
            'title'           => 'Solqam Card credits — Admin',
            'rows'            => $rows,
            'settlements'     => $net->adminShopSettlements(),
            'payouts'         => $net->pendingPayouts(),
            'approvedPayouts' => $net->approvedPayouts(),
            'status'          => $status,
            'tierRequests'    => $net->pendingTierRequests(),
        ]);
    }

    public function show($id)
    {
        \App\Services\Platform\SchemaHeal::ensureCardNetwork();
        $shop = (new DukandarProfileModel())
            ->select('dukandar_profiles.*, users.email as owner_email, users.phone as owner_phone, users.name as user_name, users.city as user_city, users.province as user_province')
            ->join('users', 'users.id = dukandar_profiles.user_id', 'left')
            ->find((int) $id);
        if (! $shop) {
            return redirect()->to(merchant_admin_url())->with('error', 'Merchant not found.');
        }
        $net = new CardNetworkService();
        $scans = (new \App\Models\DukandarScanModel())
            ->select('dukandar_scans.*, users.name as customer_name, users.phone as customer_phone')
            ->join('users', 'users.id = dukandar_scans.customer_user_id', 'left')
            ->where('dukandar_scans.dukandar_id', (int) $id)
            ->orderBy('dukandar_scans.id', 'DESC')
            ->findAll(200);

        $card = null;
        try {
            $card = (new \App\Models\SolqamCardModel())->forUser((int) ($shop['user_id'] ?? 0));
        } catch (\Throwable $e) {
        }

        $db = \Config\Database::connect();
        $tierRequests = [];
        if ($db->tableExists('dukandar_tier_requests')) {
            $tierRequests = $db->table('dukandar_tier_requests')
                ->where('dukandar_id', (int) $id)
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
        }

        return view('admin/dukandar/show', [
            'title'         => ($shop['shop_name'] ?? 'Merchant') . ' — Solqam Admin',
            'shop'          => $shop,
            'scans'         => $scans,
            'card'          => $card,
            'customers'     => $net->shopCustomerLedger((int) $id),
            'totals'        => $net->shopCreditTotals((int) $id),
            'approvedWaiting' => $net->approvedWaitingForShop((int) $id),
            'tierRequests'  => $tierRequests,
        ]);
    }

    public function decideTier($id)
    {
        try {
            (new CardNetworkService())->decideTierRequest(
                (int) $id,
                (string) $this->request->getPost('status'),
                (int) session()->get('user.id'),
                trim((string) $this->request->getPost('admin_note')),
                (string) $this->request->getPost('program_tier'),
                $this->request->getPost('benefit_percent')
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        $status = strtolower(trim((string) $this->request->getPost('status')));

        return redirect()->back()->with(
            'success',
            $status === 'approved' ? 'Category upgrade approved.' : 'Category upgrade rejected.'
        );
    }

    public function approve($id)
    {
        (new CardNetworkService())->setApproval((int) $id, 'approved');
        $back = trim((string) $this->request->getPost('return_area'));
        if ($back !== '') {
            return redirect()->to(merchant_admin_url('areas/sheet') . '?city=' . rawurlencode($back))
                ->with('success', 'Merchant approved. They can scan Solqam Cards.');
        }

        return redirect()->to(merchant_admin_url())->with('success', 'Merchant approved. They can scan Solqam Cards.');
    }

    public function updateProgram($id)
    {
        \App\Services\Platform\SchemaHeal::ensureCardNetwork();
        $shop = (new DukandarProfileModel())->find((int) $id);
        if (! $shop) {
            return redirect()->to(merchant_admin_url())->with('error', 'Merchant not found.');
        }
        $tier = \App\Services\Card\MerchantProgram::normalizeTier($this->request->getPost('program_tier'));
        $pct  = \App\Services\Card\MerchantProgram::normalizeBenefitPercent($this->request->getPost('benefit_percent'));
        (new DukandarProfileModel())->update((int) $id, [
            'program_tier'    => $tier,
            'benefit_percent' => $pct,
        ]);

        return redirect()->to(merchant_admin_url((string) (int) $id))->with('success', 'Program category and benefit % saved.');
    }

    public function updateDetails($id)
    {
        \App\Services\Platform\SchemaHeal::ensureCardNetwork();
        $shop = (new DukandarProfileModel())->find((int) $id);
        if (! $shop) {
            return redirect()->to(merchant_admin_url())->with('error', 'Merchant not found.');
        }
        $location = merchant_location_for_shop(
            $this->request->getPost('lat'),
            $this->request->getPost('lng'),
            $this->request->getPost('location_url'),
            (string) $this->request->getPost('address'),
            (string) $this->request->getPost('area'),
            (string) $this->request->getPost('city'),
            (string) $this->request->getPost('province'),
            true
        );
        if ($location['error']) {
            return redirect()->back()->withInput()->with('error', $location['error']);
        }
        $whatsapp = preg_replace('/[^0-9]/', '', (string) $this->request->getPost('whatsapp'));
        if ($whatsapp !== '' && strlen($whatsapp) !== 11) {
            return redirect()->back()->withInput()->with('error', 'WhatsApp must be exactly 11 digits (numbers only).');
        }
        $address = trim((string) $this->request->getPost('address'));
        if (strlen($address) < 8) {
            return redirect()->back()->withInput()->with('error', 'Complete shop address is required.');
        }
        $cat = \App\Services\Card\SolqamGeoCatalog::resolveMerchantCategory((string) $this->request->getPost('category'));
        try {
            $gallery = merchant_save_shop_gallery($this->request, $shop);
            (new CardNetworkService())->upsertProfile((int) $shop['user_id'], [
                'owner_name'     => $this->request->getPost('owner_name'),
                'shop_name'      => $this->request->getPost('shop_name'),
                'phone'          => $this->request->getPost('phone'),
                'email'          => $this->request->getPost('email'),
                'city'           => $this->request->getPost('city'),
                'province'       => $this->request->getPost('province'),
                'whatsapp'       => $whatsapp,
                'opening_hours'  => $this->request->getPost('opening_hours'),
                'area'           => $this->request->getPost('area'),
                'address'        => $address,
                'category'       => $cat['name'],
                'category_code'  => $cat['code'],
                'occupancy_type' => $this->request->getPost('occupancy_type'),
                'business_year'  => $this->request->getPost('business_year'),
                'shop_image'     => $gallery['shop_image'],
                'shop_image_in'  => $gallery['shop_image_in'],
                'shop_gallery'   => $gallery['shop_gallery'],
                'lat'            => $location['lat'],
                'lng'            => $location['lng'],
                'location_url'   => $location['location_url'],
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url((string) (int) $id))->with('success', 'Merchant details saved.');
    }

    public function suspend($id)
    {
        $shop = (new DukandarProfileModel())->find((int) $id);
        if (! $shop) {
            return redirect()->to(merchant_admin_url())->with('error', 'Merchant not found.');
        }
        $status = (string) ($shop['approval_status'] ?? '');
        if ($status === 'suspended') {
            (new CardNetworkService())->setApproval((int) $id, 'approved');

            return redirect()->to(merchant_admin_url((string) (int) $id))->with('success', 'Merchant opened again. They can scan when the shop is approved.');
        }
        $reason = trim((string) $this->request->getPost('reason'));
        (new CardNetworkService())->setApproval((int) $id, 'suspended', $reason !== '' ? $reason : 'Suspended by Admin');

        return redirect()->to(merchant_admin_url((string) (int) $id))->with('success', 'Merchant suspended. Scanning stays closed.');
    }

    public function reject($id)
    {
        $reason = trim((string) $this->request->getPost('reason'));
        (new CardNetworkService())->setApproval((int) $id, 'rejected', $reason !== '' ? $reason : 'Not approved');

        return redirect()->to(merchant_admin_url())->with('success', 'Merchant rejected.');
    }

    public function release($id)
    {
        try {
            (new CardNetworkService())->release((int) $id, (int) session()->get('user.id'), (string) $this->request->getPost('admin_note'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Credits released to the customer wallet.');
    }

    public function cards()
    {
        \App\Services\Platform\SchemaHeal::ensureCardNetwork();
        $model = new \App\Models\SolqamCardModel();
        $builder = $model->select('solqam_cards.*, users.name as holder, users.phone, users.email')
            ->join('users', 'users.id = solqam_cards.user_id', 'left')
            ->orderBy('solqam_cards.id', 'DESC');
        hub_apply_search($builder, [
            'solqam_cards.card_code',
            'solqam_cards.pan',
            'solqam_cards.last4',
            'solqam_cards.holder_name',
            'users.name',
            'users.phone',
            'users.email',
        ], 'solqam_cards.id');
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $compact = \App\Services\Card\SolqamCardNumber::normalize($q);
        if ($compact !== '') {
            $builder->orWhere('solqam_cards.pan', $compact);
        }

        return view('admin/dukandar/cards', [
            'title' => 'Solqam Cards — Admin',
            'cards' => $builder->paginate(40),
            'pager' => $model->pager,
        ]);
    }

    public function freezeCard($id)
    {
        $model = new \App\Models\SolqamCardModel();
        $card  = $model->find((int) $id);
        if (! $card) {
            return redirect()->back()->with('error', 'Card not found.');
        }
        $frozen = empty($card['frozen_at']);
        $model->update((int) $id, [
            'frozen_at' => $frozen ? date('Y-m-d H:i:s') : null,
            'status'    => $frozen ? 'frozen' : 'active',
        ]);

        return redirect()->to('/admin/cards')->with('success', $frozen ? 'Card frozen.' : 'Card unfrozen.');
    }

    public function approvePayout($id)
    {
        try {
            $n = (new CardNetworkService())->approvePayout(
                (int) $id,
                (int) session()->get('user.id'),
                (string) $this->request->getPost('admin_note')
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Payment approved. Customer wallets stay unchanged until you release it.');
    }

    public function releasePayout($id)
    {
        try {
            $amount = $this->postedReleaseAmount();
            $released = (new CardNetworkService())->releasePayout(
                (int) $id,
                (int) session()->get('user.id'),
                (string) $this->request->getPost('admin_note'),
                $amount
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Released Rs. ' . number_format($released, 0) . ' to customers, earliest first. Category split: immediate to wallet, rest held as installments. Any remaining approved benefit stays until you release it.');
    }

    protected function postedReleaseAmount(): ?float
    {
        $raw = trim((string) $this->request->getPost('release_amount'));
        if ($raw === '') {
            return null;
        }

        return round((float) str_replace(',', '', $raw), 2);
    }

    public function rejectPayout($id)
    {
        try {
            (new CardNetworkService())->rejectPayout((int) $id, trim((string) $this->request->getPost('reason')) ?: 'Proof not accepted');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Payment rejected. Those credits went back to unpaid.');
    }

    public function releaseShop($id)
    {
        try {
            $n = (new CardNetworkService())->releaseShopProcessing(
                (int) $id,
                (int) session()->get('user.id'),
                (string) $this->request->getPost('admin_note'),
                $this->postedReleaseAmount()
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Released Rs. ' . number_format((float) $n, 0) . ' from this approved merchant payment, earliest customer first.');
    }

    public function rejectCredit($id)
    {
        try {
            (new CardNetworkService())->reject((int) $id, trim((string) $this->request->getPost('reason')) ?: 'Proof not accepted');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Credit request rejected. Customer pending amount is cleared.');
    }

    public function settleMbf($id)
    {
        try {
            (new CardNetworkService())->settleInstallmentMbf((int) $id, (int) session()->get('user.id'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Merchant MBF installment settled to shop balance.');
    }

    public function settleCustomerInstallment($id)
    {
        try {
            $amt = (new CardNetworkService())->settleCustomerInstallment(
                (int) $id,
                (int) session()->get('user.id')
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_admin_url('credits'))->with('success', 'Customer installment Rs. ' . number_format($amt, 0) . ' released to wallet.');
    }

    private function storeMerchantPhoto(string $field): ?string
    {
        $img = $this->request->getFile($field);
        if (! $img || ! $img->isValid() || $img->hasMoved()) {
            return null;
        }
        if ($img->getSize() > 4 * 1024 * 1024) {
            throw new \RuntimeException('Shop photo must be under 4 MB.');
        }
        $ext = strtolower((string) $img->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new \RuntimeException('Shop photo must be JPG, PNG or WEBP.');
        }
        $dir = FCPATH . 'uploads/dukandar';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = 'shop_' . $img->getRandomName();
        $img->move($dir, $name);

        return 'uploads/dukandar/' . $name;
    }
}
