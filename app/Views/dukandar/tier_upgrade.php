<?= $this->extend('layouts/dukandar') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<?php
$shop = $shop ?? [];
$tiers = $tiers ?? [];
$requests = $requests ?? [];
$current = \App\Services\Card\MerchantProgram::normalizeTier($shop['program_tier'] ?? 'solqam');
$pct = (int) \App\Services\Card\MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? 5);
$pendingOpen = false;
foreach ($requests as $r) {
    if (($r['status'] ?? '') === 'pending') {
        $pendingOpen = true;
        break;
    }
}
$details = [
    'solqam' => [
        'customer' => 'Customer gets 0% of the benefit now and 100% in installments after Admin approves your payment.',
        'merchant' => 'Your reward is 10% of the benefit pool. All of it starts on your Solqam Card for solqam.com shopping. You may move that shopping reward into digital marketing. Marketing cannot move back.',
    ],
    'silver' => [
        'customer' => 'Customer gets 25% of the benefit in the wallet after Admin approves, and 75% in installments.',
        'merchant' => 'Your reward is 10% of the benefit pool: 75% shopping on the Solqam Card, 25% digital marketing. Shopping can move into marketing. Marketing cannot move back.',
    ],
    'gold' => [
        'customer' => 'Customer gets 50% of the benefit now and 50% in installments, after Admin approves your payment.',
        'merchant' => 'Your reward is 10% of the benefit pool, split 50% shopping and 50% digital marketing. Shopping can move into marketing. Marketing cannot move back.',
    ],
    'diamond' => [
        'customer' => 'Customer gets 75% of the benefit now and 25% in installments, after Admin approves your payment.',
        'merchant' => 'Your reward is 10% of the benefit pool: 25% shopping and 75% digital marketing. Shopping can move into marketing. Marketing cannot move back.',
    ],
    'platinum' => [
        'customer' => 'Customer gets 100% of the benefit in the wallet after Admin approves. There is no installment hold.',
        'merchant' => 'Your reward is 10% of the benefit pool, and the whole reward goes to digital marketing. There is no shopping balance to move.',
    ],
];
?>
<div class="mb-4">
    <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:.08em;">Program</div>
    <h3 class="fw-black mb-1">Change category</h3>
    <p class="text-muted small mb-2">You are on <?= esc(\App\Services\Card\MerchantProgram::tierMeta($current)['label']) ?> and the customer benefit is fixed at <?= $pct ?>%. Apply for another category. Solqam Admin will call or message your WhatsApp, ask which benefit you want from 2% to 5%, then approve the category.</p>
    <div><?= merchant_program_badge($current, $pct) ?></div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($tiers as $code => $meta): ?>
        <?php $info = $details[$code] ?? ['customer' => '', 'merchant' => '']; ?>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 <?= $code === $current ? 'border border-2 border-primary' : '' ?>">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h5 class="fw-bold mb-1"><?= esc($meta['label']) ?></h5>
                    <?php if ($code === $current): ?><span class="badge text-bg-primary">You are here</span><?php endif; ?>
                </div>
                <ul class="small mb-3 ps-3">
                    <li><strong>Customer:</strong> <?= esc($info['customer']) ?></li>
                    <li><strong>Merchant:</strong> <?= esc($info['merchant']) ?></li>
                    <li>Benefit pool is the bill × your percent. You pay that full pool to Admin. Reward is 10% of the pool, not 10% of the bill.</li>
                </ul>
                <?php if ($code === $current): ?>
                    <span class="small text-muted">This is your current category. Benefit stays <?= $pct ?>% until Admin changes it.</span>
                <?php elseif ($pendingOpen): ?>
                    <span class="small text-warning">A category request is already with Admin.</span>
                <?php else: ?>
                    <form method="post" action="<?= merchant_url('tier-upgrade') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="to_tier" value="<?= esc($code) ?>">
                        <textarea name="note" class="form-control form-control-sm mb-2" rows="2" placeholder="Optional note for Admin"></textarea>
                        <button class="btn btn-sm rounded-pill px-3 text-white" style="background:linear-gradient(135deg,#0B30E6,#F59E0B);" type="submit">Apply for <?= esc($meta['short']) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4">
    <h6 class="fw-bold mb-3">Your requests</h6>
    <?php if ($requests === []): ?>
        <p class="text-muted small mb-0">No category requests yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>From</th><th>Applied for</th><th>Status</th><th>Note</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><?= esc(\App\Services\Card\MerchantProgram::tierMeta($r['from_tier'] ?? 'solqam')['label']) ?></td>
                        <td><?= esc(\App\Services\Card\MerchantProgram::tierMeta($r['to_tier'] ?? '')['label']) ?></td>
                        <td class="text-capitalize"><?= esc($r['status'] ?? '') ?></td>
                        <td class="small"><?= esc($r['admin_note'] ?? $r['note'] ?? '—') ?></td>
                        <td class="small"><?= esc(substr((string) ($r['created_at'] ?? ''), 0, 16)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
