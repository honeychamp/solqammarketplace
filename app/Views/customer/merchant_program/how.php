<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<div class="mp-page">
    <div class="container py-4 py-lg-5">
        <div class="mp-kicker mb-2">How it works</div>
        <h1 class="fw-black mb-4">From registration to customer benefit</h1>
        <div class="row g-3">
            <?php
            $steps = [
                ['Register', 'Create your Solqam account and submit shop details. A new shop starts as Solqam Merchant with a 5% customer benefit. Category and benefit stay fixed until Solqam Admin changes them.'],
                ['Get approved', 'Solqam verifies the shop. Your dashboard and merchant card show Solqam Merchant. After approval you can apply for Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant, or Platinum Solqam Merchant. Admin confirms on WhatsApp, then sets the category and a benefit from 2% to 5%.'],
                ['Customer shops', 'Customer opens Solqam Card and shops at your store.'],
                ['Scan & pending', 'Scan card, enter bill. Customer benefit % shows PENDING on their account immediately. Unpaid pool accumulates — you do not pay on every sale.'],
                ['Day-end pay & divide', 'Collect the day’s benefit and send it once at night, with a screenshot. A busy day can be paid the next day, or together with the next day’s benefit. A screenshot already waiting for Admin does not count as unpaid. If benefit stays unpaid for a full week, the merchant app is suspended until that amount is paid. Admin approves, then customers are paid oldest first by category. Your reward is 10% of the benefit pool, split to Solqam Card MBF and marketing.'],
                ['Grow', 'Customers find you in the shop directory with your category, %, address and map directions.'],
            ];
            foreach ($steps as $i => $s): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="mp-panel h-100 p-4">
                        <div class="fw-black mb-1">Step <?= $i + 1 ?></div>
                        <h5 class="fw-bold"><?= esc($s[0]) ?></h5>
                        <p class="small text-secondary mb-0"><?= esc($s[1]) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-4">
            <a class="btn btn-solqam rounded-pill px-4" href="<?= site_url(session()->get('user.isLoggedIn') ? 'merchant/join' : 'register/merchant') ?>">Start registration</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
