<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<style>
@media print {
    .solqam-sidebar, .hub-topbar, .no-print { display: none !important; }
    .hub-main { margin: 0 !important; }
}
</style>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <a href="<?= merchant_admin_url('areas') ?>" class="small no-print">← Areas</a>
        <h4 class="fw-bold mb-1">Area review: <?= esc($city ?? '') ?></h4>
        <p class="small text-secondary mb-0">All pending merchants in this area, together. Platinum Solqam Merchant, then Diamond Solqam Merchant, Gold Solqam Merchant, Silver Solqam Merchant, Solqam Merchant. Within the same category, higher customer benefit % comes first. Approve the best fit after you have seen the whole area. Print this sheet to keep or send the details.</p>
    </div>
    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill no-print" onclick="window.print()">Print / save details</button>
</div>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success rounded-4 no-print"><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>
<?php if (empty($shops)): ?>
    <div class="alert alert-light border rounded-4">No pending merchants in this area.</div>
<?php endif; ?>
<div class="row g-3">
<?php foreach (($shops ?? []) as $i => $s): ?>
    <?php $meta = \App\Services\Card\MerchantProgram::tierMeta($s['program_tier'] ?? 'solqam'); ?>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="d-flex justify-content-between gap-2">
                <div>
                    <div class="small text-muted">#<?= $i + 1 ?> in this review</div>
                    <div class="fw-bold"><?= esc($s['shop_name'] ?? 'Shop') ?></div>
                    <div class="small"><?= esc($s['owner_name'] ?? '') ?> · <?= esc(account_phone_label($s['phone'] ?? '', $s['owner_phone'] ?? '')) ?></div>
                </div>
                <div><?= merchant_program_badge($s['program_tier'] ?? 'solqam', (int) ($s['benefit_percent'] ?? 5)) ?></div>
            </div>
            <div class="small mt-2">
                <div><strong>Category:</strong> <?= esc($meta['label'] ?? '') ?> · customer benefit <?= (int) ($s['benefit_percent'] ?? 0) ?>%</div>
                <div><strong>Location:</strong> <?= esc(trim(($s['address'] ?? '') . ', ' . ($s['area'] ?? '') . ', ' . ($s['city'] ?? ''), ' ,')) ?></div>
                <?php if (trim((string) ($s['address'] ?? '')) !== '' || (string) ($s['lat'] ?? '') !== '' || (string) ($s['location_url'] ?? '') !== ''): ?>
                    <div><a href="<?= esc(merchant_maps_url($s)) ?>" target="_blank" rel="noopener">Open location</a></div>
                <?php endif; ?>
                <div><strong>Shop type:</strong> <?= esc($s['category'] ?? '') ?></div>
            </div>
            <?= view('partials/merchant_shop_photos', ['shop' => $s, 'photoSize' => 'sheet']) ?>
            <div class="mt-3 no-print">
                <a class="btn btn-sm btn-outline-secondary" href="<?= merchant_admin_url((int) $s['id']) ?>">Open</a>
                <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/approve') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_area" value="<?= esc($city ?? '') ?>">
                    <button class="btn btn-sm btn-success">Approve</button>
                </form>
                <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/reject') ?>" onsubmit="var r=prompt('Reject reason'); if(!r) return false; this.querySelector('[name=reason]').value=r;">
                    <?= csrf_field() ?><input type="hidden" name="reason" value="Not approved"><button class="btn btn-sm btn-outline-danger">Reject</button>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?= $this->endSection() ?>
