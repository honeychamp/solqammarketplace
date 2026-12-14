<?php
$shop = $shop ?? [];
$rule = \App\Services\Card\MerchantProgram::rewardUseRule($shop['program_tier'] ?? 'solqam');
$shopping = round((float) ($shop['mbf_balance'] ?? 0), 2);
$pending  = round((float) ($shop['mbf_pending'] ?? 0), 2);
$market   = round((float) ($shop['marketing_balance'] ?? 0), 2);
?>
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:.08em;">Your Solqam Card</div>
            <h5 class="fw-black mb-1">Shopping and digital marketing</h5>
            <p class="small text-muted mb-0"><?= esc($rule['summary']) ?></p>
        </div>
        <a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= site_url('card') ?>">Open card</a>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="border rounded-4 p-3 h-100">
                <div class="small text-muted">Shopping on solqam.com</div>
                <div class="fs-4 fw-black">Rs. <?= number_format($shopping, 0) ?></div>
                <p class="small text-muted mb-2">This is the card reward you can spend in the marketplace checkout. Pending Rs. <?= number_format($pending, 0) ?> unlocks after Admin approves your payment.</p>
                <a class="btn btn-sm rounded-pill text-white" style="background:#0B30E6;" href="<?= site_url('/') ?>">Shop on solqam.com</a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="border rounded-4 p-3 h-100">
                <div class="small text-muted">Digital marketing</div>
                <div class="fs-4 fw-black">Rs. <?= number_format($market, 0) ?></div>
                <p class="small text-muted mb-2">Nearby Boost, Shop Spotlight, and SMS use this balance. Gym, hospital, and school partners are not open yet.</p>
                <a class="btn btn-sm rounded-pill text-white" style="background:#10B981;" href="<?= merchant_url('marketing') ?>">Use marketing</a>
            </div>
        </div>
    </div>
    <?php if ($rule['can_move_to_marketing']): ?>
        <form method="post" action="<?= merchant_url('card/move-to-marketing') ?>" class="border rounded-4 p-3">
            <?= csrf_field() ?>
            <div class="fw-bold mb-1">Move shopping reward to digital marketing</div>
            <p class="small text-muted">One way only. Digital marketing cannot move back onto the card. Shopping cap for this category is <?= (int) $rule['shopping_cap'] ?>%.</p>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <input class="form-control" style="max-width:180px;" type="number" name="amount" min="1" step="0.01" max="<?= esc((string) $shopping) ?>" placeholder="Rs." required>
                <button class="btn rounded-pill text-white" style="background:#0F172A;" type="submit" <?= $shopping < 1 ? 'disabled' : '' ?>>Move to marketing</button>
            </div>
        </form>
    <?php else: ?>
        <div class="alert alert-light border rounded-4 mb-0 small">This category has no shopping balance to move. The reward stays in digital marketing.</div>
    <?php endif; ?>
</div>
