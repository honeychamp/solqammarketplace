<?php
$bannerShop = $shop ?? null;
$tier = \App\Services\Card\MerchantProgram::tierMeta((string) (($bannerShop['program_tier'] ?? null) ?: (session()->get('user.program_tier') ?? 'solqam')));
$pct  = (int) \App\Services\Card\MerchantProgram::normalizeBenefitPercent(($bannerShop['benefit_percent'] ?? null) ?: (session()->get('user.benefit_percent') ?? 5));
$tone = (string) ($tier['tone'] ?? 'navy');
$icons = [
    'navy'     => 'bi-shop',
    'silver'   => 'bi-award-fill',
    'gold'     => 'bi-star-fill',
    'diamond'  => 'bi-gem',
    'platinum' => 'bi-patch-check-fill',
];
$icon = $icons[$tone] ?? 'bi-shop';
?>
<div class="mp-tier-banner mp-tone-<?= esc($tone) ?>">
    <div class="mp-tier-medal" aria-hidden="true"><i class="bi <?= esc($icon) ?>"></i></div>
    <div class="mp-tier-copy">
        <div class="mp-tier-kicker">This shop is</div>
        <div class="mp-tier-name"><?= esc(strtoupper((string) ($tier['short'] ?? 'SOLQAM'))) ?> MERCHANT</div>
        <div class="mp-tier-line">Customers get <strong><?= $pct ?>%</strong> of the bill · <?= (int) $tier['immediate'] ?>% now · <?= (int) $tier['installment'] ?>% installments</div>
        <?php $use = \App\Services\Card\MerchantProgram::rewardUseRule($tier['code'] ?? 'solqam'); ?>
        <div class="mp-tier-line">Merchant reward is 10% of that benefit · Shopping <?= (int) $use['shopping_cap'] ?>% · Digital marketing <?= (int) $use['marketing_min'] ?>%</div>
        <div class="mp-tier-line"><?= esc($use['summary']) ?></div>
    </div>
</div>
