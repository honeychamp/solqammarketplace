<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Merchants</h4>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm rounded-pill" href="<?= merchant_admin_url('areas') ?>">Review by area</a>
        <a class="btn btn-outline-primary btn-sm rounded-pill" href="<?= merchant_admin_url('credits') ?>">Card credit queue</a>
    </div>
</div>
<?php if (! empty($tierRequests)): ?>
<div class="alert alert-warning rounded-4 mb-3">
    <div class="fw-bold mb-2"><?= count($tierRequests) ?> category upgrade request(s) pending</div>
    <?php foreach ($tierRequests as $tr): ?>
        <div class="py-2 border-bottom border-warning-subtle">
            <div class="small mb-2">
                <a href="<?= merchant_admin_url((int) ($tr['dukandar_id'] ?? 0)) ?>" class="fw-semibold"><?= esc($tr['shop_name'] ?? 'Shop') ?></a>
                · <?= esc(\App\Services\Card\MerchantProgram::tierMeta($tr['from_tier'] ?? 'solqam')['label']) ?> → <strong><?= esc(\App\Services\Card\MerchantProgram::tierMeta($tr['to_tier'] ?? '')['label']) ?></strong>
                · WhatsApp <?= esc(($tr['whatsapp'] ?? '') !== '' ? $tr['whatsapp'] : account_phone_label($tr['phone'] ?? '')) ?>
            </div>
            <form class="d-flex flex-wrap gap-2 align-items-end" method="post" action="<?= site_url('admin/merchants/tier-requests/' . (int) $tr['id'] . '/decide') ?>">
                <?= csrf_field() ?>
                <div>
                    <label class="form-label small mb-1">Category after WhatsApp</label>
                    <select class="form-select form-select-sm" name="program_tier">
                        <?php foreach (\App\Services\Card\MerchantProgram::tierOptions() as $tier): ?>
                            <option value="<?= esc($tier['code']) ?>" <?= \App\Services\Card\MerchantProgram::normalizeTier($tr['to_tier'] ?? '') === $tier['code'] ? 'selected' : '' ?>><?= esc($tier['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label small mb-1">Benefit they will give</label>
                    <select class="form-select form-select-sm" name="benefit_percent">
                        <?php foreach (\App\Services\Card\MerchantProgram::BENEFIT_OPTIONS as $pct): ?>
                            <option value="<?= (int) $pct ?>" <?= (int) ($tr['benefit_percent'] ?? 5) === (int) $pct ? 'selected' : '' ?>><?= (int) $pct ?>%</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-sm btn-success" name="status" value="approved">Approve</button>
                <button class="btn btn-sm btn-outline-danger" name="status" value="rejected">Reject</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
$merchantFilters = $filters ?? [];
$merchantQuery = static function (array $extra) use ($merchantFilters): string {
    $q = array_filter([
        'status'       => $extra['status'] ?? '',
        'city'         => $merchantFilters['city'] ?? '',
        'category'     => $merchantFilters['category'] ?? '',
        'program_tier' => $merchantFilters['program_tier'] ?? '',
        'q'            => trim((string) ($_GET['q'] ?? '')),
    ], static fn ($v) => $v !== '');

    return $q === [] ? merchant_admin_url() : merchant_admin_url() . '?' . http_build_query($q);
};
?>
<div class="mb-3 d-flex gap-2 flex-wrap">
    <a class="btn btn-sm <?= ($currentStatus ?? '') === '' ? 'btn-solqam' : 'btn-outline-secondary' ?>" href="<?= $merchantQuery(['status' => '']) ?>">All</a>
    <a class="btn btn-sm <?= ($currentStatus ?? '') === 'pending' ? 'btn-solqam' : 'btn-outline-secondary' ?>" href="<?= $merchantQuery(['status' => 'pending']) ?>">Pending</a>
    <a class="btn btn-sm <?= ($currentStatus ?? '') === 'approved' ? 'btn-solqam' : 'btn-outline-secondary' ?>" href="<?= $merchantQuery(['status' => 'approved']) ?>">Approved</a>
    <a class="btn btn-sm <?= ($currentStatus ?? '') === 'rejected' ? 'btn-solqam' : 'btn-outline-secondary' ?>" href="<?= $merchantQuery(['status' => 'rejected']) ?>">Rejected</a>
    <a class="btn btn-sm <?= ($currentStatus ?? '') === 'suspended' ? 'btn-solqam' : 'btn-outline-secondary' ?>" href="<?= $merchantQuery(['status' => 'suspended']) ?>">Suspended</a>
</div>
<form class="row g-2 mb-3" method="get">
    <?php if (($currentStatus ?? '') !== ''): ?><input type="hidden" name="status" value="<?= esc($currentStatus) ?>"><?php endif; ?>
    <?php if (trim((string) ($_GET['q'] ?? '')) !== ''): ?><input type="hidden" name="q" value="<?= esc((string) $_GET['q']) ?>"><?php endif; ?>
    <div class="col-md-3">
        <select class="form-select form-select-sm" name="city">
            <option value="">All cities</option>
            <?php foreach (($cities ?? []) as $cityName): ?>
                <option value="<?= esc($cityName) ?>" <?= ($merchantFilters['city'] ?? '') === $cityName ? 'selected' : '' ?>><?= esc($cityName) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select form-select-sm" name="category">
            <option value="">All shop types</option>
            <?php foreach (($categories ?? []) as $cat): ?>
                <?php $catName = is_array($cat) ? (string) ($cat['name'] ?? '') : (string) $cat; $catCode = is_array($cat) ? (string) ($cat['code'] ?? '') : ''; ?>
                <option value="<?= esc($catName) ?>" <?= ($merchantFilters['category'] ?? '') === $catName ? 'selected' : '' ?>><?= esc($catCode !== '' ? $catCode . ' — ' . $catName : $catName) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select form-select-sm" name="program_tier">
            <option value="">All program tiers</option>
            <?php foreach (\App\Services\Card\MerchantProgram::tierOptions() as $tier): ?>
                <option value="<?= esc($tier['code']) ?>" <?= ($merchantFilters['program_tier'] ?? '') === $tier['code'] ? 'selected' : '' ?>><?= esc($tier['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3"><button class="btn btn-sm btn-solqam w-100" type="submit">Filter</button></div>
</form>
<div class="card border-0 shadow-sm rounded-4 p-3">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Shop</th><th>Owner</th><th>City</th><th>Program</th><th>Unpaid benefit</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach (($shops ?? []) as $s): ?>
                <tr>
                    <td class="fw-bold">
                        <a href="<?= merchant_admin_url((int) $s['id']) ?>" class="text-decoration-none"><?= esc($s['shop_name']) ?></a>
                        <?php if (! empty($s['merchant_code'])): ?>
                            <div class="small font-monospace text-muted"><?= esc($s['merchant_code']) ?></div>
                        <?php endif; ?>
                        <?= view('partials/merchant_shop_photos', ['shop' => $s, 'photoSize' => 'thumbs']) ?>
                    </td>
                    <td><?= esc($s['owner_name']) ?><div class="small text-muted"><?= esc(account_phone_label($s['owner_phone'] ?? '', $s['phone'] ?? '')) ?></div></td>
                    <td><?= esc($s['city']) ?><div class="small text-muted"><?= esc($s['address'] ?? '') ?></div><?php if (trim((string) ($s['address'] ?? '')) !== '' || (string) ($s['lat'] ?? '') !== '' || (string) ($s['location_url'] ?? '') !== ''): ?><a class="small" href="<?= esc(merchant_maps_url($s)) ?>" target="_blank" rel="noopener">Open location</a><?php endif; ?></td>
                    <td>
                        <?= merchant_program_badge($s['program_tier'] ?? 'solqam', (int) ($s['benefit_percent'] ?? 5)) ?>
                        <div class="small text-muted mt-1">Shop type: <?= esc($s['category'] ?? '') ?></div>
                    </td>
                    <td>
                        <?php $adminUnpaid = merchant_unpaid_with_pending((float) ($s['credits_pending'] ?? 0), (float) ($s['credits_processing'] ?? 0)); ?>
                        <div class="fw-bold <?= $adminUnpaid > 0 ? 'text-danger' : '' ?>">Rs. <?= number_format($adminUnpaid, 0) ?></div>
                        <?= merchant_pending_approval_note((float) ($s['credits_processing'] ?? 0), (float) ($s['credits_pending'] ?? 0)) ?>
                    </td>
                    <td>
                        <?= merchant_status_badge((string) ($s['approval_status'] ?? '')) ?>
                        <?php if ((int) ($s['payment_blocked'] ?? 0) === 1): ?>
                            <div class="small text-danger mt-1">Suspended · unpaid for a full week</div>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary rounded-pill" href="<?= merchant_admin_url((int) $s['id']) ?>">Details</a>
                        <?php if (($s['approval_status'] ?? '') !== 'approved'): ?>
                            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/approve') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success">Approve</button></form>
                        <?php endif; ?>
                        <?php if (($s['approval_status'] ?? '') === 'pending'): ?>
                            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/reject') ?>" onsubmit="var r=prompt('Reject reason'); if(!r) return false; this.querySelector('[name=reason]').value=r;">
                                <?= csrf_field() ?><input type="hidden" name="reason" value="Not approved"><button class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        <?php elseif (($s['approval_status'] ?? '') === 'approved'): ?>
                            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/suspend') ?>" onsubmit="var r=prompt('Suspend reason'); if(!r) return false; this.querySelector('[name=reason]').value=r;">
                                <?= csrf_field() ?><input type="hidden" name="reason" value="Suspended by Admin"><button class="btn btn-sm btn-outline-danger">Suspend</button>
                            </form>
                        <?php elseif (($s['approval_status'] ?? '') === 'suspended'): ?>
                            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/suspend') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success">Open again</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($shops)): ?>
                <tr><td colspan="7" class="text-muted">No merchants yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pager ? $pager->links() : '' ?>
</div>
<?= $this->endSection() ?>
