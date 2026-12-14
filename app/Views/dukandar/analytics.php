<?= $this->extend('layouts/dukandar') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<?php
$pack = $pack ?? [];
$shop = $pack['shop'] ?? [];
$life = $pack['lifetime'] ?? [];
$month = $pack['month'] ?? [];
$daily = $pack['daily'] ?? [];
$top = $pack['top_customers'] ?? [];
$inst = $pack['installments'] ?? [];
$maxSales = 1.0;
foreach ($daily as $d) {
    $maxSales = max($maxSales, (float) ($d['sales'] ?? 0));
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
    <div>
        <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:.08em;">Advanced</div>
        <h3 class="fw-black mb-1">Shop analytics</h3>
        <p class="text-muted mb-0 small"><?= esc($shop['shop_name'] ?? 'Shop') ?> · last 14 days + lifetime</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= merchant_url('marketing') ?>" class="btn btn-sm rounded-pill btn-outline-dark">Marketing</a>
        <a href="<?= merchant_url('tier-upgrade') ?>" class="btn btn-sm rounded-pill btn-outline-dark">Change category</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Lifetime sales</div>
            <div class="fs-4 fw-bold">Rs. <?= number_format((float) ($life['sales'] ?? 0), 0) ?></div>
            <div class="small text-muted"><?= (int) ($life['scans'] ?? 0) ?> scans</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">This month</div>
            <div class="fs-4 fw-bold">Rs. <?= number_format((float) ($month['sales'] ?? 0), 0) ?></div>
            <div class="small text-muted"><?= (int) ($month['scans'] ?? 0) ?> visits · benefit Rs. <?= number_format((float) ($month['benefits'] ?? 0), 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Merchant reward earned</div>
            <div class="fs-4 fw-bold">Rs. <?= number_format((float) ($life['reward'] ?? 0), 0) ?></div>
            <div class="small text-muted">MBF Rs. <?= number_format((float) ($life['mbf_total'] ?? 0), 0) ?> · Mkt Rs. <?= number_format((float) ($life['mkt_total'] ?? 0), 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Customer benefit released</div>
            <div class="fs-4 fw-bold text-success">Rs. <?= number_format((float) ($life['released'] ?? 0), 0) ?></div>
            <div class="small text-muted">Pool total Rs. <?= number_format((float) ($life['benefits'] ?? 0), 0) ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h6 class="fw-bold mb-3">Sales · last 14 days</h6>
            <?php if ($daily === []): ?>
                <p class="text-muted small mb-0">No scans in the last two weeks yet.</p>
            <?php else: ?>
                <div class="d-flex align-items-end gap-1" style="height:160px;">
                    <?php foreach ($daily as $d):
                        $h = max(8, (int) round(((float) ($d['sales'] ?? 0) / $maxSales) * 140));
                        ?>
                        <div class="flex-fill text-center" title="<?= esc($d['d'] ?? '') ?> · Rs. <?= number_format((float) ($d['sales'] ?? 0), 0) ?>">
                            <div class="mx-auto rounded-top" style="height:<?= $h ?>px;background:linear-gradient(180deg,#0B30E6,#10B981);opacity:.9;"></div>
                            <div class="small text-muted mt-1" style="font-size:.65rem;"><?= date('d', strtotime((string) ($d['d'] ?? 'now'))) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h6 class="fw-bold mb-3">Installment schedule</h6>
            <?php if ($inst === []): ?>
                <p class="text-muted small mb-0">No installment rows yet (appear after Admin approves installment-tier sales).</p>
            <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($inst as $row): ?>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-capitalize"><?= esc($row['status'] ?? '') ?> · <?= (int) ($row['n'] ?? 0) ?> parts</span>
                            <strong>Rs. <?= number_format((float) ($row['amount'] ?? 0), 0) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p class="small text-muted mt-3 mb-0">Auto-release: <code>php spark merchant:release-installments</code></p>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4">
    <h6 class="fw-bold mb-3">Top customers by sales</h6>
    <?php if ($top === []): ?>
        <p class="text-muted small mb-0">No customer history yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Customer</th><th>Visits</th><th>Sales</th><th>Benefits</th></tr></thead>
                <tbody>
                <?php foreach ($top as $c): ?>
                    <tr>
                        <td><?= esc($c['customer_name'] ?? ('#' . ($c['customer_user_id'] ?? ''))) ?></td>
                        <td><?= (int) ($c['visits'] ?? 0) ?></td>
                        <td>Rs. <?= number_format((float) ($c['sales'] ?? 0), 0) ?></td>
                        <td>Rs. <?= number_format((float) ($c['benefits'] ?? 0), 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
