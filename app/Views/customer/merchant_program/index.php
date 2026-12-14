<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<div class="mp-page">
    <div class="container py-4 py-lg-5">
        <div class="mp-hero mb-4 mb-lg-5">
            <div class="mp-kicker text-warning mb-2">Solqam Merchant Program</div>
            <h1 class="display-5 fw-black text-white mb-3">More customers. More benefits. More growth.</h1>
            <p class="lead mb-4">A new shop starts as Solqam Merchant and offers 5% customer benefit, pending on the card at scan. Pay Admin once at day end. A missed day can be paid the next day. Unpaid benefit for a full week suspends the shop app until it is paid. Your merchant reward is <strong>10% of that benefit pool only</strong>. Category splits it into Solqam Card MBF and digital marketing.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-warning rounded-pill px-4 fw-bold" href="<?= site_url(session()->get('user.isLoggedIn') ? 'merchant/join' : 'register/merchant') ?>">Register as a Merchant</a>
                <a class="btn btn-outline-light rounded-pill px-4" href="<?= site_url('merchant/categories') ?>">Explore categories</a>
                <a class="btn btn-outline-light rounded-pill px-4" href="<?= site_url('card/shops') ?>">Find nearby shops</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <?php
            $points = [
                ['Attract more walk-in customers with a clear benefit % on your shop.'],
                ['Registration is fixed as Solqam Merchant with 5% benefit. Admin can later set 2% to 5%.'],
                ['Reward = 10% of the customer benefit pool only — MBF to Solqam Card + marketing.'],
                ['Five categories: Solqam Merchant, Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant, Platinum Solqam Merchant.'],
                ['Customers see your category, benefit %, address and map directions.'],
            ];
            foreach ($points as $i => $p): ?>
                <div class="col-md-6 col-xl">
                    <div class="mp-panel h-100 p-3">
                        <div class="fw-bold mb-1">0<?= $i + 1 ?></div>
                        <div class="small text-secondary mb-0"><?= esc($p[0]) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mp-panel p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <div class="mp-kicker mb-1">Categories</div>
                    <h3 class="fw-black mb-0">Five merchant tiers</h3>
                </div>
                <a href="<?= site_url('merchant/categories') ?>" class="small fw-semibold">Full comparison →</a>
            </div>
            <div class="row g-3">
                <?php foreach (($tiers ?? []) as $code => $tier): ?>
                    <div class="col-6 col-lg">
                        <div class="border rounded-4 p-3 h-100">
                            <div class="mb-2"><?= merchant_program_badge($code) ?></div>
                            <div class="small text-muted">Customer <?= (int) $tier['immediate'] ?>% now · <?= (int) $tier['installment'] ?>% installments</div>
                            <div class="small text-muted mt-1">Reward: MBF <?= (int) $tier['mbf_share'] ?>% · Marketing <?= (int) $tier['marketing_share'] ?>%</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4"><a class="mp-panel p-4 d-block text-decoration-none h-100" href="<?= site_url('merchant/how-it-works') ?>"><div class="fw-bold text-dark">How it works</div><div class="small text-secondary">Sale → benefit → MBF → customer credit</div></a></div>
            <div class="col-md-4"><a class="mp-panel p-4 d-block text-decoration-none h-100" href="<?= site_url('merchant/faqs') ?>"><div class="fw-bold text-dark">FAQs</div><div class="small text-secondary">Benefit %, categories, MBF</div></a></div>
            <div class="col-md-4"><a class="mp-panel p-4 d-block text-decoration-none h-100" href="<?= site_url('login?intent=merchant') ?>"><div class="fw-bold text-dark">Merchant login</div><div class="small text-secondary">Open your hub after approval</div></a></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
