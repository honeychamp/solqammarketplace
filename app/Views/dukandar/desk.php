<?= $this->extend('layouts/dukandar') ?>
<?= $this->section('content') ?>
<?php
$desk = $desk ?? [];
$shop = $shop ?? ($desk['shop'] ?? []);
$month = $desk['month'] ?? [];
$open = $desk['open'] ?? [];
$tier = \App\Services\Card\MerchantProgram::tierMeta($shop['program_tier'] ?? 'solqam');
$pct = (int) \App\Services\Card\MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? 5);
$pending = (float) ($open['pending'] ?? 0);
$processing = (float) ($open['processing'] ?? 0);
$daysLeft = (int) ($desk['days_left'] ?? 0);
$weeksLeft = (int) ($desk['weeks_left'] ?? 1);
?>
<div class="mh-desk-head mb-4">
    <div>
        <div class="mh-kicker">Merchant desk</div>
        <h2 class="fw-black mb-1">Bill desk</h2>
        <p class="text-muted mb-0">Type a bill and see the customer benefit, the part Admin releases now, and your reward. Your reward is 10% of the benefit only.</p>
    </div>
    <button type="button" class="btn btn-outline-dark rounded-pill" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print this month</button>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="command-panel p-4 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Sale calculator</h5>
                    <div class="small text-muted"><?= esc($tier['label']) ?> · <?= $pct ?>% customer benefit</div>
                </div>
                <?= merchant_program_badge($tier['code'], $pct) ?>
            </div>
            <label class="form-label fw-semibold" for="mhBill">Customer bill (Rs.)</label>
            <input id="mhBill" class="form-control form-control-lg rounded-4" inputmode="decimal" placeholder="10000" autocomplete="off">
            <div class="row g-3 mt-1" id="mhCalc">
                <div class="col-6 col-md-4"><div class="mh-figure"><span>Customer benefit</span><strong data-k="benefit">Rs. 0</strong></div></div>
                <div class="col-6 col-md-4"><div class="mh-figure"><span>Wallet now</span><strong data-k="now">Rs. 0</strong></div></div>
                <div class="col-6 col-md-4"><div class="mh-figure"><span>Installments</span><strong data-k="later">Rs. 0</strong></div></div>
                <div class="col-6 col-md-4"><div class="mh-figure gold"><span>Your reward</span><strong data-k="reward">Rs. 0</strong><em>10% of the benefit</em></div></div>
                <div class="col-6 col-md-4"><div class="mh-figure"><span>Shopping card</span><strong data-k="mbf">Rs. 0</strong><em><?= (int) $tier['mbf_share'] ?>% of the reward</em></div></div>
                <div class="col-6 col-md-4"><div class="mh-figure"><span>Digital marketing</span><strong data-k="mkt">Rs. 0</strong><em><?= (int) $tier['marketing_share'] ?>% of the reward</em></div></div>
            </div>
            <p class="small text-muted mt-3 mb-0">The customer benefit stays pending until you send it and Admin approves the screenshot. You do not deduct the reward yourself. Net turnover on a sale is the bill minus the benefit, kept as a sales ledger.</p>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="command-panel p-4 h-100 mh-clock">
            <div class="mh-kicker"><?= esc($desk['month_label'] ?? '') ?></div>
            <h5 class="fw-bold mb-1">Send today’s benefit at day end</h5>
            <p class="small text-muted">Collect the day’s benefit and send it once at night. A busy day can be paid the next day, or together with the next day’s benefit. If payment is not sent for a full week, the app is suspended until that benefit is paid. A screenshot already with Admin does not count as unpaid for that suspension.</p>
            <div class="mh-clock-row"><span>This month sales</span><strong>Rs. <?= number_format((float) ($month['sales'] ?? 0), 0) ?></strong></div>
            <div class="mh-clock-row"><span>Benefit created</span><strong>Rs. <?= number_format((float) ($month['credits'] ?? 0), 0) ?></strong></div>
            <div class="mh-clock-row"><span>Still to send</span><strong class="text-danger">Rs. <?= number_format($pending, 0) ?></strong></div>
            <div class="mh-clock-row"><span>With Admin</span><strong>Rs. <?= number_format($processing, 0) ?></strong></div>
            <?= merchant_pending_approval_note($processing, $pending) ?>
            <div class="mh-clock-row"><span>One payment</span><strong>Rs. <?= number_format($pending, 0) ?></strong></div>
            <div class="mh-clock-row"><span>Send at day end</span><strong>Rs. <?= number_format($pending, 0) ?></strong></div>
            <div class="small text-muted mt-2">A missed day can go with the next day’s payment. A full unpaid week suspends the app.</div>
            <?php if ($pending > 0): ?>
                <a class="btn btn-solqam rounded-pill w-100 mt-3" href="<?= merchant_url('credits') ?>">Open Pay Solqam</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-6 col-lg-3"><div class="kpi-tile h-100"><span>Visits this month</span><strong><?= (int) ($month['visits'] ?? 0) ?></strong><em><?= (int) ($month['customers'] ?? 0) ?> customers</em></div></div>
    <div class="col-6 col-lg-3"><div class="kpi-tile emerald h-100"><span>First visit</span><strong><?= (int) ($month['fresh'] ?? 0) ?></strong><em>New at this shop</em></div></div>
    <div class="col-6 col-lg-3"><div class="kpi-tile gold h-100"><span>Came back</span><strong><?= (int) ($month['returning'] ?? 0) ?></strong><em>More than one visit</em></div></div>
    <div class="col-6 col-lg-3"><div class="kpi-tile accent h-100"><span>Category</span><strong><?= esc($tier['short']) ?></strong><em><?= (int) $tier['immediate'] ?>% now · <?= (int) $tier['installment'] ?>% later</em></div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
    var bill = document.getElementById('mhBill');
    if (!bill) return;
    var pct = <?= $pct ?>;
    var nowShare = <?= (float) $tier['immediate'] ?>;
    var mbfShare = <?= (float) $tier['mbf_share'] ?>;
    function money(n) {
        return 'Rs. ' + Math.round(n).toLocaleString('en-PK');
    }
    function round2(n) { return Math.round(n * 100) / 100; }
    function paint() {
        var amount = parseFloat(String(bill.value).replace(/,/g, '')) || 0;
        if (amount < 0) amount = 0;
        var benefit = round2(amount * (pct / 100));
        var now = round2(benefit * (nowShare / 100));
        var later = round2(Math.max(0, benefit - now));
        var reward = round2(benefit * 0.10);
        var mbf = round2(reward * (mbfShare / 100));
        var mkt = round2(Math.max(0, reward - mbf));
        var map = { benefit: benefit, now: now, later: later, reward: reward, mbf: mbf, mkt: mkt };
        Object.keys(map).forEach(function (key) {
            var node = document.querySelector('[data-k="' + key + '"]');
            if (node) node.textContent = money(map[key]);
        });
    }
    bill.addEventListener('input', paint);
    paint();
})();
</script>
<?= $this->endSection() ?>
