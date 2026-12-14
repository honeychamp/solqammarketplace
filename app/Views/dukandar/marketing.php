<?= $this->extend('layouts/dukandar') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<?php
$shop = $shop ?? [];
$packages = $packages ?? [];
$orders = $orders ?? [];
$bal = (float) ($shop['marketing_balance'] ?? 0);
$pend = (float) ($shop['marketing_pending'] ?? 0);
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:.08em;">Growth</div>
        <h3 class="fw-black mb-1">Spend marketing credits</h3>
        <p class="text-muted mb-0 small">Credits unlock when Admin approves your benefit payments (by category share).</p>
    </div>
    <div class="text-end">
        <div class="small text-muted">Available</div>
        <div class="fs-3 fw-black">Rs. <?= number_format($bal, 0) ?></div>
        <?php if ($pend > 0): ?>
            <div class="small text-warning">Pending unlock Rs. <?= number_format($pend, 0) ?></div>
        <?php endif; ?>
    </div>
</div>

<?= view('partials/merchant_card_uses', ['shop' => $shop]) ?>

<div class="row g-3 mb-4">
    <?php foreach ($packages as $code => $pkg): ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="small text-muted text-uppercase fw-semibold"><?= esc($pkg['days']) ?> days</div>
                <h5 class="fw-bold mb-2"><?= esc($pkg['label']) ?></h5>
                <p class="small text-muted"><?= esc($pkg['blurb']) ?></p>
                <div class="fs-4 fw-black mb-3">Rs. <?= number_format((float) $pkg['credits'], 0) ?></div>
                <form method="post" action="<?= merchant_url('marketing') ?>" onsubmit="return confirm('Spend Rs. <?= (int) $pkg['credits'] ?> marketing credits on <?= esc($pkg['label'], 'js') ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="package" value="<?= esc($code) ?>">
                    <button type="submit" class="btn rounded-pill px-3 text-white w-100" style="background:linear-gradient(135deg,#0B30E6,#10B981);" <?= $bal + 0.001 < (float) $pkg['credits'] ? 'disabled' : '' ?>>
                        <?= $bal + 0.001 < (float) $pkg['credits'] ? 'Need more credits' : 'Activate' ?>
                    </button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4">
    <h6 class="fw-bold mb-3">Your campaigns</h6>
    <?php if ($orders === []): ?>
        <p class="text-muted small mb-0">No packages activated yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Package</th><th>Credits</th><th>Status</th><th>Window</th><th>Effect</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= esc($o['package_label'] ?? $o['package_code'] ?? '') ?></td>
                        <td>Rs. <?= number_format((float) ($o['credits_spent'] ?? 0), 0) ?></td>
                        <td class="text-capitalize"><?= esc($o['status'] ?? '') ?></td>
                        <td class="small"><?= esc(substr((string) ($o['starts_at'] ?? ''), 0, 10)) ?> → <?= esc(substr((string) ($o['ends_at'] ?? ''), 0, 10)) ?></td>
                        <td class="small"><?= esc($o['result_note'] ?? '') ?><?php if ((int) ($o['sms_sent'] ?? 0) > 0): ?> · <?= (int) $o['sms_sent'] ?> SMS<?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
