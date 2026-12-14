<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<div class="mp-page">
    <div class="container py-4 py-lg-5">
        <div class="mp-kicker mb-2">Categories</div>
        <h1 class="fw-black mb-2">Solqam merchant categories</h1>
        <p class="text-secondary mb-4">Every new shop starts as Solqam Merchant with 5% customer benefit, pending on scan. After approval, a category change goes through Solqam Admin, who can set the benefit from 2% to 5%. You pay that pool to Admin once at day end. A missed day can be paid the next day, or with the next day’s benefit. Unpaid benefit for a full week suspends the shop app until it is paid. Your reward = <strong>10% of that benefit pool only</strong>. Each category splits it into Solqam Card MBF and digital marketing, and sets customer immediate versus installment.</p>
        <div class="mp-panel p-3 p-md-4 mp-cat-table">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Customer now</th>
                        <th>Customer installments</th>
                        <th>Of your 10% reward</th>
                        <th>MBF timing</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (($tiers ?? []) as $code => $tier): ?>
                    <tr>
                        <td><?= merchant_program_badge($code) ?></td>
                        <td><?= (int) $tier['immediate'] ?>%</td>
                        <td><?= (int) $tier['installment'] ?>%</td>
                        <td class="small">MBF <?= (int) $tier['mbf_share'] ?>% · Marketing <?= (int) $tier['marketing_share'] ?>%</td>
                        <td class="small"><?php
                            $t = (string) ($tier['mbf_timing'] ?? 'on_approve');
                            echo $t === 'installment' ? 'Admin installments' : ($t === 'marketing_only' ? 'Marketing only' : 'After Admin approve');
                        ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            <a class="btn btn-solqam rounded-pill px-4" href="<?= site_url(session()->get('user.isLoggedIn') ? 'merchant/join' : 'register/merchant') ?>">Register as a Merchant</a>
            <a class="btn btn-outline-dark rounded-pill px-4" href="<?= site_url('merchant') ?>">Back</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
