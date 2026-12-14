<?= $this->extend('layouts/dukandar') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-benefit-success.css') ?>?v=20261210b">
<?php
$sale = $sale ?? [];
$benefit = (float) ($sale['credit_amount'] ?? 0);
$bill = (float) ($sale['bill_amount'] ?? 0);
$pct = (int) ($sale['credit_percent'] ?? 0);
$receipt = merchant_receipt($sale['id'] ?? 0);
?>
<div class="sq-benefit-stage" id="sqBenefitStage" role="status" aria-live="polite">
    <div class="sq-coin-field" id="sqCoinField" aria-hidden="true"></div>
    <div class="sq-benefit-inner">
        <div class="sq-tick-wrap">
            <div class="sq-tick-ring is-pulse">
                <div class="sq-tick"></div>
            </div>
        </div>
        <div class="sq-benefit-kicker">Benefit accepted</div>
        <div class="sq-benefit-amount">Rs. <?= number_format($benefit, 0) ?></div>
        <h2 class="sq-benefit-title">Customer card pe pending</h2>
        <p class="sq-benefit-sub">
            Bill Rs. <?= number_format($bill, 0) ?> · <?= $pct ?>% benefit<br>
            Paisa customer ke Solqam Card mein <strong>Pending</strong> show ho raha hai.
            Spend Admin approve ke baad hoga.
        </p>
        <div class="sq-pending-chip">
            <i class="bi bi-hourglass-split"></i>
            Pending on customer card · Receipt <?= esc($receipt) ?>
        </div>
        <div class="sq-benefit-actions">
            <a class="btn btn-warning rounded-pill px-4 fw-bold" href="<?= merchant_url('scan') ?>">Next customer</a>
            <a class="btn btn-outline-light rounded-pill px-4" href="<?= merchant_url('credits') ?>">Benefit pool</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var field = document.getElementById('sqCoinField');
  if (!field) return;
  var count = 18;
  for (var i = 0; i < count; i++) {
    var coin = document.createElement('span');
    coin.className = 'sq-coin';
    var startX = 18 + Math.random() * 64;
    var startY = 55 + Math.random() * 30;
    coin.style.left = startX + '%';
    coin.style.top = startY + '%';
    var dx = (Math.random() * 160 - 80).toFixed(1) + 'px';
    var dy = (-180 - Math.random() * 220).toFixed(1) + 'px';
    coin.style.setProperty('--dx', dx);
    coin.style.setProperty('--dy', dy);
    coin.style.animationDelay = (0.05 + Math.random() * 0.7).toFixed(2) + 's';
    coin.style.width = (22 + Math.random() * 14).toFixed(0) + 'px';
    coin.style.height = coin.style.width;
    field.appendChild(coin);
  }
})();
</script>
<?= $this->endSection() ?>
