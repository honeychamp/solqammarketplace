<?php
$signal = $buyerSignal ?? ['new' => 0, 'repeat' => 0, 'duplicate' => 0, 'red' => 0];
$ordersUrl = $ordersUrl ?? site_url('admin/orders');
?>
<div class="command-panel p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0">Buyer signals</h5>
            <p class="small text-muted mb-0">New buyers, people who ordered again, and two open orders from the same number.</p>
        </div>
        <a class="btn btn-sm btn-outline-primary rounded-pill" href="<?= esc($ordersUrl) ?>">Open orders</a>
    </div>
    <div class="row g-3">
        <div class="col-6 col-lg-3"><div class="kpi-tile gold h-100"><span>New</span><strong><?= (int) ($signal['new'] ?? 0) ?></strong><em>First order</em></div></div>
        <div class="col-6 col-lg-3"><div class="kpi-tile h-100"><span>Repeat</span><strong><?= (int) ($signal['repeat'] ?? 0) ?></strong><em>Ordered again</em></div></div>
        <div class="col-6 col-lg-3"><div class="kpi-tile accent h-100"><span>Duplicate</span><strong><?= (int) ($signal['duplicate'] ?? 0) ?></strong><em>Two orders still open</em></div></div>
        <div class="col-6 col-lg-3"><div class="kpi-tile h-100"><span>Red flags</span><strong><?= (int) ($signal['red'] ?? 0) ?></strong><em>Numbers blocked from checkout</em></div></div>
    </div>
</div>
