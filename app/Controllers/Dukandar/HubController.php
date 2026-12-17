<?php

namespace App\Controllers\Dukandar;

use App\Controllers\BaseController;
use App\Services\Card\CardNetworkService;
use App\Services\Platform\SettingService;
use App\Models\SellerProfileModel;

class HubController extends BaseController
{
    protected CardNetworkService $net;

    public function __construct()
    {
        $this->net = new CardNetworkService();
    }

    public function dashboard()
    {
        $uid  = (int) session()->get('user.id');
        $pack = $this->net->dukandarOverview($uid);

        $merchantCard = null;
        try {
            $merchantCard = $this->net->issueCard($uid);
        } catch (\Throwable $e) {
        }

        return view('dukandar/dashboard', [
            'title'         => 'Merchant Hub — Solqam',
            'shop'          => $pack['shop'],
            'scans'         => $pack['scans'],
            'summary'       => $pack['summary'],
            'today'         => $pack['today'] ?? [],
            'customers'     => \App\Services\Order\CustomerOrderSignal::attachVisits($pack['customers'] ?? []),
            'fifo'          => $pack['fifo'] ?? [],
            'isSeller'      => (bool) (new SellerProfileModel())->getByUserId($uid),
            'merchantCard'  => $merchantCard,
            'placement'     => $this->net->shopPlacement((int) ($pack['shop']['id'] ?? 0)),
            'accounts'      => SettingService::collectionAccounts(),
            'hasPayTo'      => SettingService::hasCollectionAccounts(),
            'desk'          => $this->net->merchantDesk($uid),
        ]);
    }

    public function desk()
    {
        $uid  = (int) session()->get('user.id');
        $desk = $this->net->merchantDesk($uid);
        $shop = $desk['shop'] ?? [];
        if (! $shop || ($shop['approval_status'] ?? '') !== 'approved') {
            return redirect()->to(merchant_url('dashboard'))->with('error', 'Bill desk opens after Solqam approves the shop.');
        }

        return view('dukandar/desk', [
            'title' => 'Bill desk — Merchant Hub',
            'desk'  => $desk,
            'shop'  => $shop,
        ]);
    }

    public function profile()
    {
        $uid  = (int) session()->get('user.id');
        if ($this->request->is('post')) {
            try {
                $gallery = merchant_save_shop_gallery($this->request, $this->net->profileForUser($uid));
                $geo = \App\Services\Card\SolqamGeoCatalog::cityByCodes(
                    (string) $this->request->getPost('division_code'),
                    (string) $this->request->getPost('city_code')
                );
                $cat = \App\Services\Card\SolqamGeoCatalog::resolveMerchantCategory((string) $this->request->getPost('category'));
                $whatsapp = preg_replace('/[^0-9]/', '', (string) $this->request->getPost('whatsapp'));
                if ($whatsapp !== '' && strlen($whatsapp) !== 11) {
                    return redirect()->back()->withInput()->with('error', 'WhatsApp must be exactly 11 digits (numbers only).');
                }
                $occupancy = \App\Services\Card\CardNetworkService::normalizeOccupancy($this->request->getPost('occupancy_type'));
                $bizYear   = \App\Services\Card\CardNetworkService::normalizeBusinessYear($this->request->getPost('business_year'));
                if ($occupancy === null) {
                    return redirect()->back()->withInput()->with('error', 'Select shop owner type (Owner or Rent).');
                }
                if ($bizYear === null) {
                    return redirect()->back()->withInput()->with('error', 'Select the year this business started.');
                }
                $location = merchant_location_for_shop(
                    $this->request->getPost('lat'),
                    $this->request->getPost('lng'),
                    $this->request->getPost('location_url'),
                    (string) $this->request->getPost('address'),
                    (string) $this->request->getPost('area'),
                    (string) ($geo['city_name'] ?? $this->request->getPost('city')),
                    (string) ($geo['province_name'] ?? $this->request->getPost('province')),
                    true
                );
                if ($location['error']) {
                    return redirect()->back()->withInput()->with('error', $location['error']);
                }
                $this->net->upsertProfile($uid, [
                    'owner_name' => $this->request->getPost('owner_name'),
                    'shop_name'  => $this->request->getPost('shop_name'),
                    'phone'      => $this->request->getPost('phone'),
                    'email'      => $this->request->getPost('email'),
                    'city'           => $geo['city_name'] ?? $this->request->getPost('city'),
                    'province'       => $geo['province_name'] ?? $this->request->getPost('province'),
                    'whatsapp'       => $whatsapp,
                    'opening_hours'  => $this->request->getPost('opening_hours'),
                    'area'           => $this->request->getPost('area'),
                    'address'    => $this->request->getPost('address'),
                    'category'       => $cat['name'],
                    'category_code'  => $cat['code'],
                    'shop_image'     => $gallery['shop_image'],
                    'shop_image_in'  => $gallery['shop_image_in'],
                    'shop_gallery'   => $gallery['shop_gallery'],
                    'occupancy_type' => $occupancy,
                    'business_year'  => $bizYear,
                    'lat'            => $location['lat'],
                    'lng'            => $location['lng'],
                    'location_url'   => $location['location_url'],
                ], true);
                if ($geo) {
                    try {
                        (new \App\Models\UserModel())->skipValidation()->update($uid, [
                            'city'           => $geo['city_name'],
                            'province'       => $geo['province_name'],
                            'division_code'  => $geo['division_code'],
                            'city_code'      => $geo['city_code'],
                        ]);
                    } catch (\Throwable $e) {
                    }
                }
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }

            return redirect()->to(merchant_url('profile'))->with('success', 'Shop profile saved.');
        }

        $user = (new \App\Models\UserModel())->find($uid) ?: [];

        return view('dukandar/profile', [
            'title'      => 'Shop profile — Merchant Hub',
            'shop'       => $this->net->profileForUser($uid),
            'userGeo'    => $user,
            'categories' => \App\Services\Card\SolqamGeoCatalog::merchantCategories(),
            'divisions'  => \App\Services\Card\SolqamGeoCatalog::divisions(),
            'geoCities'  => \App\Services\Card\SolqamGeoCatalog::citiesGrouped(),
        ]);
    }

    public function scan()
    {
        $uid     = (int) session()->get('user.id');
        $pos     = $this->net->posContext($uid);
        $preview = null;
        $code    = trim((string) ($this->request->getGet('code') ?? $this->request->getPost('card_code') ?? ''));
        if ($code !== '' && $this->request->getMethod() !== 'post') {
            try {
                $preview = $this->net->lookupCard($code);
                $preview['card'] = $this->net->redactForPos($preview['card'] ?? []);
                $preview['shop_history'] = $this->net->shopHistoryForCustomer($uid, (int) ($preview['customer']['id'] ?? 0));
            } catch (\Throwable $e) {
                return redirect()->to(merchant_url('scan'))->with('error', $e->getMessage());
            }
        }

        return view('dukandar/scan', [
            'title'   => 'Scan Solqam Card — Merchant Hub',
            'preview' => $preview,
            'code'    => $code,
            'percent' => (float) ($pos['percent'] ?? CardNetworkService::CASHBACK_PERCENT),
            'pos'     => $pos,
        ]);
    }

    public function lookup()
    {
        $code = trim((string) $this->request->getPost('card_code'));
        try {
            $this->net->lookupCard($code);
        } catch (\Throwable $e) {
            return redirect()->to(merchant_url('scan'))->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_url('scan') . '?code=' . urlencode($this->net->extractCardCode($code)));
    }

    public function sale()
    {
        $code = (string) $this->request->getPost('card_code');
        $bill = (float) str_replace(',', '', (string) $this->request->getPost('bill_amount'));
        try {
            $row = $this->net->recordSale(
                (int) session()->get('user.id'),
                $code,
                $bill,
                '',
                (string) $this->request->getPost('pin')
            );
        } catch (\Throwable $e) {
            return redirect()->to(merchant_url('scan') . '?code=' . urlencode($code))->with('error', $e->getMessage());
        }

        session()->setFlashdata('scan_success_sale', [
            'id'             => (int) ($row['id'] ?? 0),
            'bill_amount'    => (float) ($row['bill_amount'] ?? 0),
            'credit_amount'  => (float) ($row['credit_amount'] ?? 0),
            'credit_percent' => (int) ($row['credit_percent'] ?? 0),
            'pan'            => (string) ($row['pan'] ?? $code),
        ]);

        return redirect()->to(merchant_url('scan/success'));
    }

    /** EasyPaisa-style coins + tick — customer sees benefit went pending on card. */
    public function scanSuccess()
    {
        $sale = session()->getFlashdata('scan_success_sale');
        if (! is_array($sale) || empty($sale['id'])) {
            return redirect()->to(merchant_url('scan'));
        }

        return view('dukandar/scan_success', [
            'title' => 'Benefit accepted — Merchant Hub',
            'sale'  => $sale,
        ]);
    }

    public function credits()
    {
        $uid  = (int) session()->get('user.id');
        $pack = $this->net->dukandarOverview($uid);

        return view('dukandar/credits', [
            'title'     => 'Credits & Pay Solqam — Merchant Hub',
            'shop'      => $pack['shop'],
            'scans'     => $pack['scans'],
            'summary'   => $pack['summary'],
            'customers' => \App\Services\Order\CustomerOrderSignal::attachVisits($pack['customers'] ?? []),
            'fifo'      => $pack['fifo'] ?? [],
            'accounts'  => SettingService::collectionAccounts(),
            'hasPayTo'  => SettingService::hasCollectionAccounts(),
        ]);
    }

    public function customers()
    {
        $pack = $this->net->dukandarOverview((int) session()->get('user.id'));

        return view('dukandar/customers', [
            'title'     => 'Customer history — Merchant Hub',
            'customers' => \App\Services\Order\CustomerOrderSignal::attachVisits($pack['customers'] ?? []),
            'summary'   => $pack['summary'] ?? [],
            'approved'  => (($pack['shop']['approval_status'] ?? '') === 'approved'),
        ]);
    }

    public function analytics()
    {
        try {
            $pack = $this->net->merchantAnalytics((int) session()->get('user.id'));
        } catch (\Throwable $e) {
            return redirect()->to(merchant_url('dashboard'))->with('error', $e->getMessage());
        }

        return view('dukandar/analytics', [
            'title' => 'Analytics — Merchant Hub',
            'pack'  => $pack,
        ]);
    }

    public function marketing()
    {
        $uid  = (int) session()->get('user.id');
        $shop = $this->net->profileForUser($uid);
        if (! $shop || ($shop['approval_status'] ?? '') !== 'approved') {
            return redirect()->to(merchant_url('dashboard'))->with('error', 'Approved shop required for marketing packages.');
        }
        if ($this->request->is('post')) {
            try {
                $res = $this->net->spendMarketingCredits($uid, (string) $this->request->getPost('package'));
            } catch (\Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->to(merchant_url('marketing'))->with(
                'success',
                $res['package']['label'] . ' activated · Rs. ' . number_format((float) $res['spent'], 0)
                . ' spent. ' . (string) ($res['effect'] ?? '')
            );
        }

        return view('dukandar/marketing', [
            'title'    => 'Marketing credits — Merchant Hub',
            'shop'     => $shop,
            'packages' => \App\Services\Card\MerchantProgram::MARKETING_PACKAGES,
            'orders'   => $this->net->marketingOrdersForShop((int) $shop['id']),
        ]);
    }

    public function moveShoppingToMarketing()
    {
        $uid = (int) session()->get('user.id');
        try {
            $res = $this->net->moveShoppingRewardToMarketing($uid, (float) $this->request->getPost('amount'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_url('marketing'))->with(
            'success',
            'Rs. ' . number_format((float) $res['moved'], 2) . ' moved from your Solqam Card to digital marketing. Marketing cannot move back to the card.'
        );
    }

    public function tierUpgrade()
    {
        $uid  = (int) session()->get('user.id');
        $shop = $this->net->profileForUser($uid);
        if (! $shop || ($shop['approval_status'] ?? '') !== 'approved') {
            return redirect()->to(merchant_url('dashboard'))->with('error', 'Approved shop required.');
        }
        if ($this->request->is('post')) {
            try {
                $this->net->requestTierUpgrade(
                    $uid,
                    (string) $this->request->getPost('to_tier'),
                    trim((string) $this->request->getPost('note'))
                );
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }

            return redirect()->to(merchant_url('tier-upgrade'))->with('success', 'Category request sent. Solqam Admin will confirm on WhatsApp, then set the category and benefit.');
        }
        $db = \Config\Database::connect();
        $requests = [];
        if ($db->tableExists('dukandar_tier_requests')) {
            $requests = $db->table('dukandar_tier_requests')
                ->where('dukandar_id', (int) $shop['id'])
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
        }

        return view('dukandar/tier_upgrade', [
            'title'    => 'Change category — Merchant Hub',
            'shop'     => $shop,
            'tiers'    => \App\Services\Card\MerchantProgram::TIERS,
            'requests' => $requests,
        ]);
    }

    public function proof($id)
    {
        try {
            $path = $this->storeProof('scan' . (int) $id . '_');
            $this->net->submitProof((int) session()->get('user.id'), (int) $id, $path, (string) $this->request->getPost('proof_note'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_url('credits'))->with('success', 'Screenshot received. Credits stay pending until Solqam admin approves this payment.');
    }

    public function proofAll()
    {
        try {
            $path = $this->storeProof('scanall' . (int) session()->get('user.id') . '_');
            $amt  = (float) str_replace(',', '', (string) $this->request->getPost('pay_amount'));
            $res  = $this->net->applyMerchantPayout(
                (int) session()->get('user.id'),
                $amt,
                $path,
                (string) $this->request->getPost('proof_note')
            );
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(merchant_url('credits'))->with('success', 'Rs. ' . number_format((float) $res['allocated'], 0) . ' queued for ' . (int) $res['customers'] . ' customer(s) (oldest first). After Admin approves the screenshot, benefits release by your category (immediate + installments).');
    }

    public function becomeSeller()
    {
        if (! $this->request->is('post')) {
            return view('dukandar/become_seller', [
                'title' => 'Also sell on Marketplace — Merchant Hub',
                'shop'  => $this->net->profileForUser((int) session()->get('user.id')),
            ]);
        }
        $uid  = (int) session()->get('user.id');
        $shop = $this->net->profileForUser($uid);
        $seller = new SellerProfileModel();
        if ($seller->getByUserId($uid)) {
            return redirect()->to('/seller/dashboard')->with('success', 'Your marketplace seller store is already attached.');
        }
        $seller->insert([
            'user_id'          => $uid,
            'store_name'       => (string) ($shop['shop_name'] ?? session()->get('user.name') ?? 'Store'),
            'business_address' => (string) ($shop['address'] ?? ''),
            'city'             => (string) ($shop['city'] ?? ''),
            'approval_status'  => 'pending',
        ]);
        try {
            (new \App\Models\UserModel())->skipValidation()->update($uid, ['role' => 'seller']);
            $user = (new \App\Models\UserModel())->find($uid);
            if ($user) {
                (new \App\Services\Auth\AuthService())->setSession($user);
            }
        } catch (\Throwable $e) {
        }

        return redirect()->to('/seller/dashboard')->with('success', 'Marketplace seller profile created. List products after Solqam approves the store. Merchant Hub stays available.');
    }

    protected function storeShopImage(string $field = 'shop_image'): ?string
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
            throw new \RuntimeException('Use JPG, PNG or WEBP.');
        }
        $dir = FCPATH . 'uploads/dukandar';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = 'shop_' . $img->getRandomName();
        $img->move($dir, $name);

        return 'uploads/dukandar/' . $name;
    }

    protected function storeProof(string $prefix): string
    {
        $img = $this->request->getFile('proof_image');
        if (! $img || ! $img->isValid() || $img->hasMoved()) {
            throw new \RuntimeException('Payment screenshot is required.');
        }
        if ($img->getSize() > 4 * 1024 * 1024) {
            throw new \RuntimeException('Screenshot must be under 4 MB.');
        }
        $ext = strtolower((string) $img->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new \RuntimeException('Use JPG, PNG or WEBP.');
        }
        $dir = FCPATH . 'uploads/dukandar/proofs';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $prefix . $img->getRandomName();
        $img->move($dir, $name);

        return 'uploads/dukandar/proofs/' . $name;
    }
}
