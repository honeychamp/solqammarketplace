<?php
$idPrefix    = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($idPrefix ?? 'shop')) ?: 'shop';
$required    = (bool) ($required ?? true);
$latValue    = old('lat', $lat ?? '');
$lngValue    = old('lng', $lng ?? '');
$urlValue    = old('location_url', $locationUrl ?? '');
$statusText  = ($latValue !== '' && $latValue !== null && $lngValue !== '' && $lngValue !== null)
    ? 'Location saved'
    : '';
?>
<div class="mb-3" id="<?= esc($idPrefix, 'attr') ?>LocationBox">
    <label class="form-label fw-semibold small text-muted" for="<?= esc($idPrefix, 'attr') ?>LocationUrl">Shop location<?php if ($required): ?> <span class="text-danger">*</span><?php endif; ?></label>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="<?= esc($idPrefix, 'attr') ?>UseLocation">Use my current location</button>
        <span class="small text-success" id="<?= esc($idPrefix, 'attr') ?>LocationStatus"><?= esc($statusText) ?></span>
    </div>
    <input type="hidden" name="lat" id="<?= esc($idPrefix, 'attr') ?>Lat" value="<?= esc($latValue) ?>">
    <input type="hidden" name="lng" id="<?= esc($idPrefix, 'attr') ?>Lng" value="<?= esc($lngValue) ?>">
    <input type="url" name="location_url" id="<?= esc($idPrefix, 'attr') ?>LocationUrl" class="form-control" placeholder="Or paste a Google Maps link" value="<?= esc($urlValue) ?>" maxlength="500" inputmode="url">
    <div class="form-text">Admin and customers can open this pin directly. Use the button at the shop, or paste the Google Maps link.</div>
</div>
<script>
(function () {
    var btn = document.getElementById(<?= json_encode($idPrefix . 'UseLocation') ?>);
    if (!btn || btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', function () {
        var status = document.getElementById(<?= json_encode($idPrefix . 'LocationStatus') ?>);
        if (!navigator.geolocation) {
            if (status) status.textContent = 'This browser cannot read location. Paste a Google Maps link.';
            return;
        }
        if (status) status.textContent = 'Reading location…';
        navigator.geolocation.getCurrentPosition(function (pos) {
            document.getElementById(<?= json_encode($idPrefix . 'Lat') ?>).value = pos.coords.latitude.toFixed(6);
            document.getElementById(<?= json_encode($idPrefix . 'Lng') ?>).value = pos.coords.longitude.toFixed(6);
            if (status) status.textContent = 'Location saved';
        }, function () {
            if (status) status.textContent = 'Location was blocked. Paste a Google Maps link.';
        }, { enableHighAccuracy: true, timeout: 12000 });
    });
})();
</script>
