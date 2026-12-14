<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Services\Card\MerchantProgram;

class MerchantProgramController extends BaseController
{
    public function index()
    {
        return view('customer/merchant_program/index', [
            'title' => 'Merchant Program — Solqam',
            'tiers' => MerchantProgram::TIERS,
        ]);
    }

    public function categories()
    {
        return view('customer/merchant_program/categories', [
            'title' => 'Merchant Categories — Solqam',
            'tiers' => MerchantProgram::TIERS,
        ]);
    }

    public function howItWorks()
    {
        return view('customer/merchant_program/how', [
            'title' => 'How the Merchant Program Works — Solqam',
        ]);
    }

    public function faqs()
    {
        return view('customer/merchant_program/faqs', [
            'title' => 'Merchant Program FAQs — Solqam',
        ]);
    }
}
