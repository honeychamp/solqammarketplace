<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $s = $shop ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <a href="<?= merchant_admin_url() ?>" class="small">← Merchants</a>
        <h4 class="fw-bold mb-1"><?= esc($s['shop_name'] ?? 'Merchant') ?></h4>
        <link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261212a">
        <?= view('partials/merchant_tier_banner', ['shop' => $s]) ?>
        <div class="small text-muted font-monospace"><?= esc($s['merchant_code'] ?? '') ?> · <?= merchant_status_badge((string) ($s['approval_status'] ?? '')) ?></div>
    </div>
    <div class="text-nowrap">
        <?php if (($s['approval_status'] ?? '') !== 'approved'): ?>
            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/approve') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success">Approve</button></form>
        <?php endif; ?>
        <?php if (($s['approval_status'] ?? '') === 'pending'): ?>
            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/reject') ?>" onsubmit="var r=prompt('Reject reason'); if(!r) return false; this.querySelector('[name=reason]').value=r;">
                <?= csrf_field() ?><input type="hidden" name="reason" value="Not approved"><button class="btn btn-sm btn-outline-danger">Reject</button>
            </form>
        <?php endif; ?>
        <?php if (($s['approval_status'] ?? '') === 'suspended'): ?>
            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/suspend') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success">Open again</button></form>
        <?php else: ?>
            <form class="d-inline" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/suspend') ?>" onsubmit="var r=prompt('Suspend reason'); if(!r) return false; this.querySelector('[name=reason]').value=r;">
                <?= csrf_field() ?><input type="hidden" name="reason" value="Suspended by Admin"><button class="btn btn-sm btn-outline-danger">Suspend</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <h6 class="fw-bold mb-2">Program settings</h6>
    <form method="post" action="<?= merchant_admin_url((int) $s['id'] . '/program') ?>" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-4">
            <label class="form-label small mb-1">Category</label>
            <select class="form-select form-select-sm" name="program_tier">
                <?php foreach (\App\Services\Card\MerchantProgram::tierOptions() as $tier): ?>
                    <option value="<?= esc($tier['code']) ?>" <?= \App\Services\Card\MerchantProgram::normalizeTier($s['program_tier'] ?? '') === $tier['code'] ? 'selected' : '' ?>><?= esc($tier['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Benefit %</label>
            <select class="form-select form-select-sm" name="benefit_percent">
                <?php foreach (\App\Services\Card\MerchantProgram::BENEFIT_OPTIONS as $pct): ?>
                    <option value="<?= (int) $pct ?>" <?= (int) ($s['benefit_percent'] ?? 5) === (int) $pct ? 'selected' : '' ?>><?= (int) $pct ?>%</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-sm btn-outline-dark rounded-pill" type="submit">Save program</button>
        </div>
    </form>
</div>
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="row g-3">
                <div class="col-md-6"><div class="small text-muted">Owner</div><div class="fw-semibold"><?= esc($s['owner_name'] ?? $s['user_name'] ?? '') ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Phone</div><div><?= esc(account_phone_label($s['phone'] ?? '', $s['owner_phone'] ?? '')) ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Email</div><div><?= esc(account_email_label($s['email'] ?? '', $s['owner_email'] ?? '')) ?></div></div>
                <div class="col-md-6"><div class="small text-muted">WhatsApp</div><div><?= esc($s['whatsapp'] ?? '—') ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Shop type</div><div><?= esc($s['category_code'] ?? '') ?> <?= esc($s['category'] ?? '') ?></div></div>
                <div class="col-md-6">
                    <div class="small text-muted">Program category</div>
                    <div><?= merchant_program_badge($s['program_tier'] ?? 'solqam', (int) ($s['benefit_percent'] ?? 5)) ?></div>
                    <div class="small text-muted mt-1">MBF on card: Rs. <?= number_format((float) ($s['mbf_balance'] ?? 0), 0) ?> · pending: Rs. <?= number_format((float) ($s['mbf_pending'] ?? 0), 0) ?></div>
                    <div class="small text-muted">Marketing: Rs. <?= number_format((float) ($s['marketing_balance'] ?? 0), 0) ?> · pend: Rs. <?= number_format((float) ($s['marketing_pending'] ?? 0), 0) ?></div>
                    <div class="small text-muted">Net turnover carry: Rs. <?= number_format((float) ($s['net_turnover_balance'] ?? 0), 0) ?></div>
                </div>
                <?php if (! empty($card['pan'])): ?>
                <div class="col-12">
                    <div class="small text-muted">Merchant Solqam Card</div>
                    <div class="font-monospace fw-bold"><?= esc(\App\Services\Card\SolqamCardNumber::display((string) $card['pan'])) ?></div>
                </div>
                <?php endif; ?>
                <div class="col-md-6"><div class="small text-muted">Hours</div><div><?= esc($s['opening_hours'] ?? '—') ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Shop owner type</div><div><?= esc(merchant_occupancy_label($s['occupancy_type'] ?? '')) ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Business year</div><div><?= esc($s['business_year'] ?? '—') ?></div></div>
                <div class="col-12"><div class="small text-muted">Address</div><div><?= esc($s['address'] ?? '') ?><?= ! empty($s['area']) ? ', ' . esc($s['area']) : '' ?>, <?= esc($s['city'] ?? '') ?><?= ! empty($s['province']) ? ', ' . esc($s['province']) : '' ?></div></div>
                <div class="col-12">
                    <div class="small text-muted">Shop location</div>
                    <?php if (trim((string) ($s['address'] ?? '')) !== '' || (string) ($s['lat'] ?? '') !== '' || (string) ($s['location_url'] ?? '') !== ''): ?>
                        <a class="btn btn-sm btn-solqam rounded-pill" href="<?= esc(merchant_maps_url($s)) ?>" target="_blank" rel="noopener">Open location</a>
                        <?php if ((string) ($s['lat'] ?? '') !== ''): ?><span class="small text-muted ms-2"><?= esc($s['lat']) ?>, <?= esc($s['lng']) ?></span><?php endif; ?>
                        <?php if ((string) ($s['lat'] ?? '') === '' && (string) ($s['location_url'] ?? '') === ''): ?><span class="small text-muted ms-2">Opens the shop address on the map.</span><?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted">No pin saved yet.</span>
                    <?php endif; ?>
                </div>
                <?php if (! empty($s['rejection_reason'])): ?>
                    <div class="col-12 text-danger small"><?= ($s['approval_status'] ?? '') === 'suspended' ? 'Suspended' : 'Rejected' ?>: <?= esc($s['rejection_reason']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div>
            <?= view('partials/merchant_shop_photos', ['shop' => $s, 'photoSize' => 'admin']) ?>
        </div>
    </div>
</div>
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <h6 class="fw-bold mb-3">Edit merchant details</h6>
    <form method="post" enctype="multipart/form-data" action="<?= merchant_admin_url((int) $s['id'] . '/details') ?>" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-6"><label class="form-label small">Owner name</label><input class="form-control" name="owner_name" value="<?= esc(old('owner_name', $s['owner_name'] ?? '')) ?>" required></div>
        <div class="col-md-6"><label class="form-label small">Shop name</label><input class="form-control" name="shop_name" value="<?= esc(old('shop_name', $s['shop_name'] ?? '')) ?>" required></div>
        <div class="col-md-4"><label class="form-label small">Phone</label><input class="form-control" name="phone" value="<?= esc(old('phone', account_phone_input($s['phone'] ?? ''))) ?>"></div>
        <div class="col-md-4"><label class="form-label small">Email</label><input class="form-control" type="email" name="email" value="<?= esc(old('email', $s['email'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label small">WhatsApp</label><input class="form-control" name="whatsapp" value="<?= esc(old('whatsapp', $s['whatsapp'] ?? '')) ?>" maxlength="11"></div>
        <div class="col-md-4"><label class="form-label small">City</label><input class="form-control" name="city" value="<?= esc(old('city', $s['city'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label small">Province</label><input class="form-control" name="province" value="<?= esc(old('province', $s['province'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label small">Area</label><input class="form-control" name="area" value="<?= esc(old('area', $s['area'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label small">Opening hours</label><input class="form-control" name="opening_hours" value="<?= esc(old('opening_hours', $s['opening_hours'] ?? '')) ?>"></div>
        <div class="col-md-4">
            <label class="form-label small">Shop type</label>
            <select class="form-select" name="category">
                <?php foreach (\App\Services\Card\SolqamGeoCatalog::merchantCategories() as $cat): ?>
                    <?php $code = (string) ($cat['code'] ?? ''); $name = (string) ($cat['name'] ?? ''); ?>
                    <option value="<?= esc($code) ?>" <?= ($s['category_code'] ?? '') === $code || ($s['category'] ?? '') === $name ? 'selected' : '' ?>><?= esc($code . ' — ' . $name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small">Owner type</label>
            <select class="form-select" name="occupancy_type">
                <option value="owner" <?= ($s['occupancy_type'] ?? '') === 'owner' ? 'selected' : '' ?>>Owner</option>
                <option value="rent" <?= ($s['occupancy_type'] ?? '') === 'rent' ? 'selected' : '' ?>>Rent</option>
            </select>
        </div>
        <div class="col-md-4"><label class="form-label small">Business year</label><input class="form-control" name="business_year" value="<?= esc(old('business_year', (string) ($s['business_year'] ?? ''))) ?>"></div>
        <div class="col-12"><label class="form-label small">Complete address</label><textarea class="form-control" name="address" rows="2" required><?= esc(old('address', $s['address'] ?? '')) ?></textarea></div>
        <div class="col-12">
            <?= view('partials/merchant_shop_location', [
                'idPrefix'    => 'adminShop',
                'required'    => true,
                'lat'         => $s['lat'] ?? '',
                'lng'         => $s['lng'] ?? '',
                'locationUrl' => $s['location_url'] ?? '',
            ]) ?>
        </div>
        <div class="col-12"><?= view('partials/merchant_shop_gallery', ['idPrefix' => 'adminShop', 'shop' => $s, 'allowRemove' => true]) ?></div>
        <div class="col-12"><button class="btn btn-solqam rounded-pill px-4" type="submit">Save details</button></div>
    </form>
</div>
<?php $tot = $totals ?? []; ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-muted">Credits created</div><div class="fs-4 fw-bold">Rs. <?= number_format((float) ($tot['credits'] ?? 0), 0) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-muted">Unpaid by shop</div><div class="fs-4 fw-bold text-danger">Rs. <?= number_format(merchant_unpaid_with_pending((float) ($tot['pending'] ?? 0), (float) ($tot['processing'] ?? 0)), 0) ?></div><?= merchant_pending_approval_note((float) ($tot['processing'] ?? 0), (float) ($tot['pending'] ?? 0)) ?></div></div>
    <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-muted">Pending · Admin approve karega</div><div class="fs-4 fw-bold text-warning">Rs. <?= number_format((float) ($tot['processing'] ?? 0), 0) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-muted">Released</div><div class="fs-4 fw-bold text-success">Rs. <?= number_format((float) ($tot['released'] ?? 0), 0) ?></div></div></div>
</div>
<?php $tierRequests = $tierRequests ?? []; ?>
<?php if ($tierRequests !== []): ?>
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <h6 class="fw-bold mb-3">Category upgrade requests</h6>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>From</th><th>To</th><th>Note</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tierRequests as $tr): ?>
                <tr>
                    <td><?= esc(\App\Services\Card\MerchantProgram::tierMeta($tr['from_tier'] ?? 'solqam')['label']) ?></td>
                    <td class="fw-semibold"><?= esc(\App\Services\Card\MerchantProgram::tierMeta($tr['to_tier'] ?? '')['label']) ?></td>
                    <td class="small"><?= esc($tr['note'] ?? '—') ?></td>
                    <td class="text-capitalize"><?= esc($tr['status'] ?? '') ?></td>
                    <td>
                        <?php if (($tr['status'] ?? '') === 'pending'): ?>
                            <form class="d-flex flex-wrap gap-1 align-items-center" method="post" action="<?= site_url('admin/merchants/tier-requests/' . (int) $tr['id'] . '/decide') ?>">
                                <?= csrf_field() ?>
                                <select class="form-select form-select-sm" name="program_tier" style="width:auto;">
                                    <?php foreach (\App\Services\Card\MerchantProgram::tierOptions() as $tier): ?>
                                        <option value="<?= esc($tier['code']) ?>" <?= \App\Services\Card\MerchantProgram::normalizeTier($tr['to_tier'] ?? '') === $tier['code'] ? 'selected' : '' ?>><?= esc($tier['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select class="form-select form-select-sm" name="benefit_percent" style="width:auto;">
                                    <?php foreach (\App\Services\Card\MerchantProgram::BENEFIT_OPTIONS as $pct): ?>
                                        <option value="<?= (int) $pct ?>" <?= (int) ($s['benefit_percent'] ?? 5) === (int) $pct ? 'selected' : '' ?>><?= (int) $pct ?>%</option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-success" name="status" value="approved">Approve</button>
                                <button class="btn btn-sm btn-outline-danger" name="status" value="rejected">Reject</button>
                            </form>
                            <div class="small text-muted mt-1">WhatsApp <?= esc(($s['whatsapp'] ?? '') !== '' ? $s['whatsapp'] : account_phone_label($s['phone'] ?? '', $s['owner_phone'] ?? '')) ?> · confirm benefit 2–5% before approve</div>
                        <?php else: ?>
                            <span class="small text-muted"><?= esc(substr((string) ($tr['decided_at'] ?? ''), 0, 16)) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h6 class="fw-bold mb-0">Customer credits from this shop</h6>
        <?php if ((float) ($approvedWaiting ?? 0) > 0): ?>
            <form class="d-flex flex-wrap align-items-center gap-2" method="post" action="<?= merchant_admin_url((int) $s['id'] . '/release-credits') ?>" onsubmit="return confirm('Release this amount to customers now? Earlier customers are paid first.');">
                <?= csrf_field() ?>
                <input class="form-control form-control-sm" style="width:120px" type="number" name="release_amount" min="1" step="0.01" max="<?= esc((string) $approvedWaiting, 'attr') ?>" value="<?= esc((string) $approvedWaiting, 'attr') ?>" required>
                <button class="btn btn-sm btn-success rounded-pill">Release approved · waiting Rs. <?= number_format((float) $approvedWaiting, 0) ?></button>
            </form>
        <?php endif; ?>
    </div>
    <?= view('partials/merchant_customer_credits', ['customers' => $customers ?? [], 'compact' => true]) ?>
</div>
<div class="card border-0 shadow-sm rounded-4 p-3">
    <h6 class="fw-bold">Recent card sales</h6>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Receipt</th><th>Customer</th><th>Card</th><th>Bill</th><th>Benefit</th><th>MBF</th><th>Status</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach (($scans ?? []) as $row): ?>
                <tr>
                    <td class="font-monospace"><?= esc(merchant_receipt($row['id'])) ?></td>
                    <td><?= esc($row['customer_name'] ?? 'Customer') ?><?php if (! empty($row['customer_phone'])): ?><div class="small text-muted"><?= esc(account_phone_label($row['customer_phone'])) ?></div><?php endif; ?></td>
                    <td class="font-monospace"><?= esc(merchant_scan_pan($row)) ?></td>
                    <td>Rs. <?= number_format((float) $row['bill_amount'], 0) ?></td>
                    <td>Rs. <?= number_format((float) $row['credit_amount'], 0) ?> <span class="small text-muted">(<?= (int) ($row['credit_percent'] ?? 0) ?>%)</span></td>
                    <td>Rs. <?= number_format((float) ($row['mbf_amount'] ?? 0), 0) ?></td>
                    <td><?= merchant_status_badge((string) $row['status']) ?></td>
                    <td class="small text-muted"><?= esc($row['created_at'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($scans)): ?>
                <tr><td colspan="8" class="text-muted">No sales yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
