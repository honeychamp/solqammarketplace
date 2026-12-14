<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Services\Card\CardNetworkService;

class CardController extends BaseController
{
    public function index()
    {
        $userId = (int) session()->get('user.id');
        if ($userId < 1) {
            return view('customer/card/landing', [
                'title' => 'Solqam Marketplace Card — Credit for shopping',
            ]);
        }
        $net  = new CardNetworkService();
        $pack = $net->customerDashboard($userId);
        $shop = $net->profileForUser($userId);
        if ($shop) {
            $pack['card']['program_mark'] = merchant_program_mark($shop['program_tier'] ?? 'solqam');
            $pack['card']['holder_name']  = (string) ($shop['shop_name'] ?? session()->get('user.name'));
        }

        $nearFilters = ['near' => 'all'];
        try {
            $user = (new \App\Models\UserModel())->find($userId) ?: [];
            $dashCity = trim((string) ($user['city'] ?? ''));
            if ($dashCity === '') {
                $addr = \Config\Database::connect()->table('addresses')
                    ->where('user_id', $userId)
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
                $dashCity = trim((string) ($addr['city'] ?? ''));
            }
            if ($dashCity !== '') {
                $nearFilters['near_city'] = $dashCity;
            }
        } catch (\Throwable $e) {
        }

        return view('customer/card/dashboard', array_merge($pack, [
            'title'   => 'Solqam Marketplace Card — Solqam',
            'filters' => ['q' => '', 'city' => '', 'category' => ''],
            'shops'   => $net->shops($nearFilters),
            'cities'  => $net->cities(),
            'holder'  => (string) session()->get('user.name'),
        ]));
    }

    public function freeze()
    {
        $userId = (int) session()->get('user.id');
        if ($userId < 1) {
            return redirect()->to('/login');
        }
        $on = (string) $this->request->getPost('frozen') === '1';
        try {
            (new CardNetworkService())->freeze($userId, $on);
        } catch (\Throwable $e) {
            return redirect()->to('/card')->with('error', $e->getMessage());
        }

        return redirect()->to('/card')->with('success', $on ? 'Card frozen. Shops cannot add credits until you unfreeze.' : 'Card is active again.');
    }

    public function pin()
    {
        $userId = (int) session()->get('user.id');
        if ($userId < 1) {
            return redirect()->to('/login');
        }
        try {
            (new CardNetworkService())->setPin($userId, (string) $this->request->getPost('pin'));
        } catch (\Throwable $e) {
            return redirect()->to('/card')->with('error', $e->getMessage());
        }

        return redirect()->to('/card')->with('success', 'Shop PIN saved. Merchants must enter it when they scan your card.');
    }

    public function rotateCvv()
    {
        $userId = (int) session()->get('user.id');
        if ($userId < 1) {
            return redirect()->to('/login');
        }
        try {
            (new CardNetworkService())->rotateCvv($userId);
        } catch (\Throwable $e) {
            return redirect()->to('/card')->with('error', $e->getMessage());
        }

        return redirect()->to('/card')->with('success', 'New CVV issued. The old code no longer works.');
    }

    public function shops()
    {
        $net     = new CardNetworkService();
        $userId  = (int) session()->get('user.id');
        $filters = [
            'q'            => trim((string) $this->request->getGet('q')),
            'city'         => trim((string) $this->request->getGet('city')),
            'category'     => trim((string) $this->request->getGet('category')),
            'program_tier' => trim((string) $this->request->getGet('program_tier')),
            'lat'          => $this->request->getGet('lat'),
            'lng'          => $this->request->getGet('lng'),
            'near'         => trim((string) $this->request->getGet('near')) === 'nearby' ? 'nearby' : 'all',
        ];
        $customerCity = '';
        if ($userId > 0) {
            try {
                $user = (new \App\Models\UserModel())->find($userId) ?: [];
                $customerCity = trim((string) ($user['city'] ?? ''));
                if ($customerCity === '') {
                    $addr = \Config\Database::connect()->table('addresses')
                        ->where('user_id', $userId)
                        ->orderBy('is_default', 'DESC')
                        ->orderBy('id', 'DESC')
                        ->get()->getRowArray();
                    $customerCity = trim((string) ($addr['city'] ?? ''));
                }
                if ($customerCity !== '' && $filters['city'] === '') {
                    $filters['near_city'] = $customerCity;
                }
            } catch (\Throwable $e) {
            }
        }

        return view('customer/card/shops', [
            'title'         => 'Shops that accept Solqam Card — Solqam Marketplace',
            'shops'         => $net->shops($filters),
            'filters'       => $filters,
            'cities'        => $net->cities(),
            'categories'    => \App\Services\Card\SolqamGeoCatalog::merchantCategories() ?: CardNetworkService::CATEGORIES,
            'customerCity'  => $customerCity,
        ]);
    }

    public function cardLink($code = '')
    {
        $net  = new CardNetworkService();
        $code = $net->extractCardCode((string) $code);
        $role = (string) session()->get('user.role');
        if (session()->get('user.isLoggedIn') && $role !== 'admin') {
            try {
                if ((new \App\Models\DukandarProfileModel())->getByUserId((int) session()->get('user.id'))) {
                    return redirect()->to(merchant_url('scan') . '?code=' . urlencode($code));
                }
            } catch (\Throwable $e) {
            }
        }

        return redirect()->to('/card')->with('info', 'Show this QR in a Solqam partner shop to earn 5% credits.');
    }
}
