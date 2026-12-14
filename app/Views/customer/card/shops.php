<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261212a">
<div class="mp-page">
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <div class="mp-kicker mb-1">Solqam Card network</div>
            <h3 class="fw-black mb-1">Partner merchants</h3>
            <p class="text-secondary small mb-0">See category, benefit %, address and directions. Near-you sorting uses your GPS or account city.</p>
        </div>
        <?php if (! empty($customerCity)): ?>
            <div class="small text-muted">Sorted near <strong><?= esc($customerCity) ?></strong></div>
        <?php endif; ?>
    </div>
    <form class="row g-2 mb-4 mp-panel p-3" method="get" id="shopFilterForm">
        <input type="hidden" name="lat" id="nearLat" value="<?= esc($filters['lat'] ?? '') ?>">
        <input type="hidden" name="lng" id="nearLng" value="<?= esc($filters['lng'] ?? '') ?>">
        <div class="col-md-3"><input class="form-control" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Shop, area, address, phone"></div>
        <div class="col-md-2">
            <select class="form-select" name="city">
                <option value="">All cities</option>
                <?php foreach (($cities ?? []) as $city): ?>
                    <option value="<?= esc($city) ?>" <?= ($filters['city'] ?? '') === $city ? 'selected' : '' ?>><?= esc($city) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="program_tier">
                <option value="">All program tiers</option>
                <?php foreach (\App\Services\Card\MerchantProgram::tierOptions() as $tier): ?>
                    <option value="<?= esc($tier['code']) ?>" <?= ($filters['program_tier'] ?? '') === $tier['code'] ? 'selected' : '' ?>><?= esc($tier['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="category">
                <option value="">All shop types</option>
                <?php foreach (($categories ?? []) as $cat): ?>
                    <?php
                    $catName = is_array($cat) ? (string) ($cat['name'] ?? '') : (string) $cat;
                    $catCode = is_array($cat) ? (string) ($cat['code'] ?? '') : '';
                    ?>
                    <option value="<?= esc($catName) ?>" <?= ($filters['category'] ?? '') === $catName ? 'selected' : '' ?>><?= esc($catCode !== '' ? $catCode . ' — ' . $catName : $catName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="near">
                <option value="all" <?= ($filters['near'] ?? 'all') !== 'nearby' ? 'selected' : '' ?>>All locations</option>
                <option value="nearby" <?= ($filters['near'] ?? '') === 'nearby' ? 'selected' : '' ?>>Nearby</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-solqam flex-grow-1" type="submit">Filter</button>
            <button class="btn btn-outline-dark" type="button" id="nearMeBtn" title="Shops nearest to me"><i class="bi bi-geo-alt"></i></button>
        </div>
    </form>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-sm <?= ($filters['near'] ?? 'all') !== 'nearby' ? 'btn-solqam' : 'btn-outline-secondary' ?> rounded-pill" href="<?= site_url('card/shops') . '?' . http_build_query(array_filter(['q' => $filters['q'] ?? '', 'city' => $filters['city'] ?? '', 'category' => $filters['category'] ?? '', 'program_tier' => $filters['program_tier'] ?? '', 'near' => 'all', 'lat' => $filters['lat'] ?? '', 'lng' => $filters['lng'] ?? ''], static fn ($v) => $v !== '' && $v !== null)) ?>">All locations</a>
        <a class="btn btn-sm <?= ($filters['near'] ?? '') === 'nearby' ? 'btn-solqam' : 'btn-outline-secondary' ?> rounded-pill" href="<?= site_url('card/shops') . '?' . http_build_query(array_filter(['q' => $filters['q'] ?? '', 'city' => $filters['city'] ?? '', 'category' => $filters['category'] ?? '', 'program_tier' => $filters['program_tier'] ?? '', 'near' => 'nearby', 'lat' => $filters['lat'] ?? '', 'lng' => $filters['lng'] ?? ''], static fn ($v) => $v !== '' && $v !== null)) ?>">Nearby</a>
    </div>
    <?php
    $hasSpotlight = false;
    foreach (($shops ?? []) as $spot) {
        if (! empty($spot['spotlight_active'])) {
            $hasSpotlight = true;
            break;
        }
    }
    ?>
    <?php if ($hasSpotlight): ?>
        <div class="mp-kicker mb-2">Featured</div>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach (($shops ?? []) as $shop): ?>
            <?php
            $pct = (int) \App\Services\Card\MerchantProgram::normalizeBenefitPercent($shop['benefit_percent'] ?? 5);
            $maps = merchant_maps_url($shop);
            $featured = ! empty($shop['spotlight_active']);
            $boosted = ! empty($shop['boost_active']);
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="mp-shop-card<?= $featured ? ' mp-shop-featured' : '' ?><?= $boosted && ! $featured ? ' mp-shop-boost' : '' ?>">
                    <?= view('partials/merchant_shop_photos', ['shop' => $shop, 'photoSize' => 'card']) ?>
                    <div class="mp-shop-body">
                        <?php $mark = merchant_program_mark($shop['program_tier'] ?? 'solqam'); ?>
                        <div class="mp-accept-tier mp-tone-<?= esc($mark['tone']) ?>">
                            <i class="bi <?= esc($mark['icon']) ?>"></i>
                            <div>
                                <div class="mp-accept-name"><?= esc(strtoupper($mark['short'])) ?> MERCHANT</div>
                                <div class="mp-accept-benefit"><?= $pct ?>% customer benefit</div>
                            </div>
                        </div>
                        <div class="fw-bold mb-1"><?= esc($shop['shop_name']) ?></div>
                        <div class="mp-badge-strip mb-2">
                            <?php if ($featured): ?><span class="badge rounded-pill mp-feature-badge">Featured</span><?php endif; ?>
                            <?php if ($boosted): ?><span class="badge rounded-pill mp-boost-badge">Nearby Boost</span><?php endif; ?>
                            <span class="badge rounded-pill text-bg-light border"><?= esc(trim(($shop['category_code'] ?? '') . ' ' . ($shop['category'] ?? ''))) ?></span>
                        </div>
                        <div class="small text-muted">
                            <?= esc($shop['city']) ?><?= ! empty($shop['area']) ? ' · ' . esc($shop['area']) : '' ?>
                            <?php if (isset($shop['distance_km']) && $shop['distance_km'] !== null): ?> · <?= esc((string) $shop['distance_km']) ?> km<?php endif; ?>
                            <?php if (! empty($shop['near_city'])): ?> · same city<?php endif; ?>
                        </div>
                        <div class="small mt-1"><?= esc($shop['address'] ?? '') ?></div>
                        <?php if (! empty($shop['opening_hours'])): ?><div class="small text-muted mt-1"><?= esc($shop['opening_hours']) ?></div><?php endif; ?>
                        <?php if (! empty($shop['whatsapp'])): ?><div class="small mt-1">WhatsApp <?= esc($shop['whatsapp']) ?></div><?php endif; ?>
                        <div class="mp-shop-actions">
                            <a class="btn btn-sm btn-solqam rounded-pill" href="<?= esc($maps) ?>" target="_blank" rel="noopener">Open location</a>
                            <?php if (! empty($shop['whatsapp'])): ?>
                                <a class="btn btn-sm btn-outline-success rounded-pill" href="https://wa.me/92<?= esc(ltrim(preg_replace('/\D/', '', (string) $shop['whatsapp']), '0')) ?>" target="_blank" rel="noopener">WhatsApp</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($shops)): ?>
            <p class="text-muted"><?= ($filters['near'] ?? '') === 'nearby' ? 'No nearby shops for this address yet. Open All locations to see every partner shop.' : 'No matching shops yet.' ?><?= session()->get('user.isLoggedIn') ? '' : ' <a href="' . site_url('register/customer') . '">Create an account</a> with your address to see nearby merchants.' ?></p>
        <?php endif; ?>
    </div>
</div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('nearMeBtn')?.addEventListener('click', function () {
  if (!navigator.geolocation) return;
  navigator.geolocation.getCurrentPosition(function (pos) {
    document.getElementById('nearLat').value = pos.coords.latitude.toFixed(6);
    document.getElementById('nearLng').value = pos.coords.longitude.toFixed(6);
    document.getElementById('shopFilterForm').submit();
  });
});
</script>
<?= $this->endSection() ?>
