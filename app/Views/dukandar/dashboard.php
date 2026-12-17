<?= $this->extend('layouts/dukandar') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210c">
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-card.css') ?>?v=20261210c">
<?php
$s = $summary ?? [];
$t = $today ?? [];
$shop = $shop ?? [];
$approved = ($shop['approval_status'] ?? '') === 'approved';
$fifo = $fifo ?? [];
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$visits = (int) ($s['visits'] ?? 0);
$avgBill = $visits > 0 ? ((float) ($s['sales'] ?? 0) / $visits) : 0;
$pending = (float) ($s['pending'] ?? 0);
$processing = (float) ($s['processing'] ?? 0);
$released = (float) ($s['released'] ?? 0);
$credits = (float) ($s['credits'] ?? 0);
$placement = $placement ?? [];
?>
<div class="ops-hero merchant mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="d-flex gap-3 align-items-start min-w-0">
            <?= view('partials/merchant_shop_photos', ['shop' => $shop, 'photoSize' => 'dash']) ?>
            <div class="min-w-0">
                <div class="ops-kicker">Solqam Card POS · <?= esc($shop['category'] ?? 'Shop') ?></div>
                <h2 class="fw-black mb-1 text-white text-truncate"><?= $greet ?></h2>
                <h4 class="text-white fw-bold mb-1 text-truncate"><?= esc($shop['shop_name'] ?? 'Merchant Hub') ?></h4>
                <div class="mb-2"><?= merchant_program_badge($shop['program_tier'] ?? 'solqam', (int) ($shop['benefit_percent'] ?? 5)) ?></div>
                <p class="mb-0 text-white-50 small">
                    <?= esc($shop['city'] ?? '') ?><?= ! empty($shop['area']) ? ' · ' . esc($shop['area']) : '' ?>
                    <?php if (! empty($shop['merchant_code'])): ?> · <span class="font-monospace"><?= esc($shop['merchant_code']) ?></span><?php endif; ?>
                    <?php if (! empty($shop['opening_hours'])): ?> · <?= esc($shop['opening_hours']) ?><?php endif; ?>
                </p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <?= merchant_status_badge((string) ($shop['approval_status'] ?? 'pending')) ?>
            <?php if ($approved): ?>
                <div class="ops-live-chip"><span class="ops-dot"></span> Accepting cards</div>
                <a href="<?= merchant_url('scan') ?>" class="btn rounded-pill px-3 text-white" style="background:linear-gradient(135deg,#F0142F,#cc0e24);"><i class="bi bi-qr-code-scan me-1"></i> Scan card</a>
                <a href="<?= merchant_url('credits') ?>" class="btn rounded-pill px-3 fw-bold" style="background:#F59E0B;color:#0F172A;">Benefit pool<?= $pending > 0 ? ' · Rs. ' . number_format($pending, 0) : '' ?></a>
                <a href="<?= merchant_url('desk') ?>" class="btn btn-light rounded-pill px-3 fw-bold">Bill desk</a>
            <?php endif; ?>
        </div>
    </div>
    <?php
    $mpTier = \App\Services\Card\MerchantProgram::tierMeta($shop['program_tier'] ?? 'solqam');
    $mpPct  = (int) \App\Services\Card\MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? 5);
    ?>
    <div class="row g-3 mt-3 hub-phone-hide">
        <div class="col-lg-7">
            <div class="mp-merchant-id-card is-<?= esc($mpTier['tone'] ?? 'navy') ?>">
                <div class="mp-id-label"><?= esc(strtoupper($mpTier['short'])) ?> merchant identity</div>
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mt-1">
                    <div>
                        <div class="fs-4 fw-black"><?= esc($shop['shop_name'] ?? 'Shop') ?></div>
                        <div class="small opacity-75"><?= esc($mpTier['label']) ?> · offers <?= $mpPct ?>% customer benefit</div>
                        <div class="small mt-2 font-monospace"><?= esc($shop['merchant_code'] ?? '') ?></div>
                    </div>
                    <div class="text-end">
                        <div class="small opacity-75">Solqam Card MBF</div>
                        <div class="fs-4 fw-black">Rs. <?= number_format((float) ($shop['mbf_balance'] ?? 0), 0) ?></div>
                        <div class="small opacity-75">Pending MBF Rs. <?= number_format((float) ($shop['mbf_pending'] ?? 0), 0) ?></div>
                        <div class="small opacity-75">Marketing Rs. <?= number_format((float) ($shop['marketing_balance'] ?? 0), 0) ?><?php if ((float) ($shop['marketing_pending'] ?? 0) > 0): ?> · pend Rs. <?= number_format((float) $shop['marketing_pending'], 0) ?><?php endif; ?></div>
                        <?php if (! empty($placement['spotlight'])): ?>
                            <div class="small mt-1">Spotlight live until <?= esc(date('d M', strtotime((string) $placement['spotlight_until']))) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($placement['boost'])): ?>
                            <div class="small">Nearby Boost until <?= esc(date('d M', strtotime((string) $placement['boost_until']))) ?></div>
                        <?php endif; ?>
                        <div class="small opacity-75 mt-1">Net turnover carry Rs. <?= number_format((float) ($shop['net_turnover_balance'] ?? 0), 0) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="ops-stat h-100">
                <span>On each sale</span>
                <strong><?= $mpPct ?>% benefit → Admin</strong>
                <em>Reward = 10% of your benefit pool · Card MBF <?= (int) $mpTier['mbf_share'] ?>% / Marketing <?= (int) $mpTier['marketing_share'] ?>% · <?= esc($mpTier['short']) ?></em>
            </div>
        </div>
    </div>
    <div class="row g-3 mt-4">
        <div class="col-6 col-lg-3">
            <div class="ops-stat"><span>Today sales</span><strong>Rs. <?= number_format((float) ($t['sales'] ?? 0), 0) ?></strong><em><?= (int) ($t['scans'] ?? 0) ?> <?= (int) ($t['scans'] ?? 0) === 1 ? 'scan' : 'scans' ?> today</em></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ops-stat"><span>Unpaid benefit pool</span><strong>Rs. <?= number_format(merchant_unpaid_with_pending($pending, $processing), 0) ?></strong><em>Send once at day end. Unpaid for a full week suspends the app.</em><?= merchant_pending_approval_note($processing, $pending) ?></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ops-stat"><span><span class="d-lg-none">Waiting approval</span><span class="d-none d-lg-inline">Pending · Admin approve karega</span></span><strong>Rs. <?= number_format($processing, 0) ?></strong><em>Screenshot bhej diya, approval baqi</em></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ops-stat"><span>Released</span><strong>Rs. <?= number_format($released, 0) ?></strong><em>In customer wallets</em></div>
        </div>
    </div>
</div>

<?php if ($approved && ! empty($desk)): ?>
    <?php $deskMonth = $desk['month'] ?? []; $deskOpen = $desk['open'] ?? []; $deskDays = (int) ($desk['days_left'] ?? 0); ?>
    <div class="command-panel p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3 hub-phone-hide">
        <div>
            <div class="small text-uppercase fw-bold text-muted" style="letter-spacing:.12em;"><?= esc($desk['month_label'] ?? '') ?></div>
            <h5 class="fw-bold mb-1">Send today’s benefit once at day end</h5>
            <div class="small text-muted">Sales Rs. <?= number_format((float) ($deskMonth['sales'] ?? 0), 0) ?> · benefit Rs. <?= number_format((float) ($deskMonth['credits'] ?? 0), 0) ?> · still to send Rs. <?= number_format((float) ($deskOpen['pending'] ?? 0), 0) ?> · <?= (int) ($deskMonth['returning'] ?? 0) ?> customers came back</div>
        </div>
        <a class="btn btn-outline-dark rounded-pill" href="<?= merchant_url('desk') ?>">Open bill desk</a>
    </div>
    <div class="row g-3 mb-4 hub-phone-hide">
        <div class="col-6 col-lg-3"><div class="kpi-tile gold h-100"><span>New customers</span><strong><?= (int) ($deskMonth['fresh'] ?? 0) ?></strong><em>First visit this month</em></div></div>
        <div class="col-6 col-lg-3"><div class="kpi-tile h-100"><span>Came back</span><strong><?= (int) ($deskMonth['returning'] ?? 0) ?></strong><em>More than one visit</em></div></div>
    </div>
<?php endif; ?>

<?php if (! $approved): ?>
    <div class="alert alert-warning rounded-4 border-0 mb-4">
        <strong>Shop under review.</strong> You can update the profile. Scanning cards starts after Solqam approves this merchant.
        <?= ! empty($shop['rejection_reason']) ? ' Reason: ' . esc($shop['rejection_reason']) : '' ?>
        <a class="alert-link ms-1" href="<?= merchant_url('profile') ?>">Edit shop profile</a>
    </div>
<?php endif; ?>

<div class="hub-phone-hide">
<?= view('partials/merchant_card_uses', ['shop' => $shop]) ?>
</div>

<div class="row g-3 mb-4 hub-phone-hide">
    <div class="col-6 col-xl">
        <div class="kpi-tile h-100"><span>All sales</span><strong>Rs. <?= number_format((float) ($s['sales'] ?? 0), 0) ?></strong><em><?= $visits ?> visits</em></div>
    </div>
    <div class="col-6 col-xl">
        <div class="kpi-tile gold h-100"><span>Average bill</span><strong>Rs. <?= number_format($avgBill, 0) ?></strong><em>Lifetime POS</em></div>
    </div>
    <div class="col-6 col-xl">
        <div class="kpi-tile accent h-100"><span>Credits created</span><strong>Rs. <?= number_format($credits, 0) ?></strong><em>Your shop benefit %</em></div>
    </div>
    <div class="col-6 col-xl">
        <div class="kpi-tile emerald h-100"><span>Released</span><strong>Rs. <?= number_format($released, 0) ?></strong><em>After admin approval</em></div>
    </div>
    <div class="col-6 col-xl">
        <div class="kpi-tile h-100"><span>Customers</span><strong><?= count($customers ?? []) ?></strong><em>Credit history</em></div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-7 hub-phone-hide">
        <div class="command-panel p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0">How POS works</h5>
                    <small class="text-muted">Scan → day’s benefit accumulates → pay once at day end with screenshot → Admin splits by category</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (empty($isSeller)): ?>
                        <a class="btn btn-sm btn-outline-primary rounded-pill" href="<?= merchant_url('become-seller') ?>">Also sell online</a>
                    <?php else: ?>
                        <a class="btn btn-sm btn-outline-primary rounded-pill" href="<?= site_url('seller/dashboard') ?>">Seller Hub</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mhub-step">
                <span class="n">1</span>
                <div><strong>Scan the customer card</strong><div class="small text-muted">QR or number. PIN when the card has one. Own card cannot be scanned.</div></div>
            </div>
            <div class="mhub-step">
                <span class="n">2</span>
                <div><strong>Benefit % adds to unpaid pool</strong><div class="small text-muted">Foran pay zaroori nahi. Customer wallet tab tak wait karta hai jab tak aap Solqam ko bhejo aur Admin approve kare.</div></div>
            </div>
            <div class="mhub-step">
                <span class="n">3</span>
                <div><strong>Day-end pay + screenshot</strong><div class="small text-muted">Raat ko ek dafa sara bhejo. Masroof din agle din, ya agle din ke sath. Poora hafta na bhejo to app suspend. Admin category ke hisaab se customers ko divide karega.</div></div>
            </div>
            <?php if ($approved): ?>
                <?= view('partials/solqam_collection_accounts', [
                    'accounts'       => $accounts ?? [],
                    'hasPayTo'       => $hasPayTo ?? false,
                    'embed'          => true,
                    'collectionHint' => 'JazzCash / EasyPaisa / bank — same as Seller Hub. Partial payments allowed.',
                ]) ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="command-panel p-4 h-100">
            <?php if (! empty($merchantCard['pan'])): ?>
            <div class="hub-phone-hide">
                <?php
                $plastic = $merchantCard;
                $plastic['program_mark'] = merchant_program_mark($shop['program_tier'] ?? 'solqam');
                $plastic['holder_name'] = $shop['shop_name'] ?? ($plastic['holder_name'] ?? '');
                ?>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <h6 class="fw-bold mb-0">Your merchant card</h6>
                    <a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= site_url('card') ?>">Open card</a>
                </div>
                <?= view('partials/solqam_credit_card', ['card' => $plastic, 'interactive' => false, 'showBreak' => false, 'hideCvv' => true]) ?>
                <div class="small text-muted mt-2 mb-3">Use this card on solqam.com for shopping, or move the shopping reward into digital marketing. Marketing cannot move back.</div>
                <?php if (! empty($shop['category_code'])): ?>
                    <div class="small text-muted text-center mt-2 mb-3">Type <?= esc($shop['category_code']) ?> · <?= esc($shop['category'] ?? '') ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <h6 class="fw-bold mb-2">Who to pay first</h6>
            <?php if (empty($fifo)): ?>
                <p class="text-muted small mb-0">No unpaid visits. Next scan will appear here.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach (array_slice($fifo, 0, 5) as $i => $q): ?>
                        <div class="d-flex justify-content-between align-items-center border rounded-4 px-3 py-2">
                            <div>
                                <div class="small text-muted">#<?= $i + 1 ?> · <?= esc($q['customer_name'] ?? 'Customer') ?></div>
                                <div class="font-monospace small hub-phone-hide"><?= esc(merchant_scan_pan($q)) ?></div>
                            </div>
                            <div class="fw-bold text-danger">Rs. <?= number_format((float) ($q['remaining'] ?? $q['unpaid'] ?? $q['credit_amount'] ?? 0), 0) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($approved && $pending > 0): ?>
                    <a class="btn btn-solqam rounded-pill w-100 mt-3" href="<?= merchant_url('credits') ?>">Pay oldest first · Rs. <?= number_format($pending, 0) ?></a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="command-panel p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0">Credits given to customers</h5>
            <small class="text-muted hub-phone-hide">One row per customer. Unpaid is still owed. Payments go to the earliest visit first.</small>
        </div>
        <?php if ($approved && $pending > 0): ?>
            <a class="btn btn-solqam rounded-pill" href="<?= merchant_url('credits') ?>">Pay all unpaid · Rs. <?= number_format($pending, 0) ?></a>
        <?php else: ?>
            <a class="small" href="<?= merchant_url('customers') ?>">Full history</a>
        <?php endif; ?>
    </div>
    <?= view('partials/merchant_customer_credits', ['customers' => $customers ?? [], 'showPayHint' => $approved, 'compact' => true]) ?>
</div>

<div class="command-panel p-4 hub-phone-hide">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Recent card sales</h5>
        <?php if ($approved): ?><a class="small" href="<?= merchant_url('credits') ?>">All receipts</a><?php endif; ?>
    </div>
        <?php if (empty($scans)): ?>
        <p class="text-muted small mb-0">No scans yet.<?= $approved ? ' Open Scan card to start POS.' : ' Scanning unlocks after approval.' ?></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table ops-table align-middle mb-0">
                <thead><tr><th>Receipt</th><th>Customer</th><th>Card</th><th>Bill</th><th>Credit</th><th>Status</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($scans, 0, 12) as $row): ?>
                    <tr>
                        <td class="font-monospace"><?= esc(merchant_receipt($row['id'])) ?></td>
                        <td class="fw-semibold"><?= esc($row['customer_name'] ?? 'Customer') ?></td>
                        <td class="font-monospace small"><?= esc(merchant_scan_pan($row)) ?></td>
                        <td>Rs. <?= number_format((float) $row['bill_amount'], 0) ?></td>
                        <td>Rs. <?= number_format((float) $row['credit_amount'], 0) ?></td>
                        <td><?= merchant_status_badge((string) $row['status']) ?></td>
                        <td class="small text-muted"><?= esc($row['created_at'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php if ($approved): ?>
<div class="command-panel p-4 mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <h5 class="fw-bold mb-1">Change category</h5>
        <p class="small text-muted mb-0 hub-phone-hide">You start as Solqam Merchant at 5%. Open the category page to see Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant, and Platinum Solqam Merchant, then apply. Admin confirms on WhatsApp and sets the benefit from 2% to 5%.</p>
    </div>
    <a class="btn btn-solqam rounded-pill px-4" href="<?= merchant_url('tier-upgrade') ?>">Open categories</a>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
