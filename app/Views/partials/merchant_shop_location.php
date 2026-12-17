<?php
$idPrefix     = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($idPrefix ?? 'shop')) ?: 'shop';
$required     = (bool) ($required ?? true);
$latValue     = old('lat', $lat ?? '');
$lngValue     = old('lng', $lng ?? '');
$urlValue     = old('location_url', $locationUrl ?? '');
$addressField = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($addressField ?? ''));
$areaField    = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($areaField ?? ''));
$cityField    = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($cityField ?? ''));
$statusText   = ($latValue !== '' && $latValue !== null && $lngValue !== '' && $lngValue !== null)
    ? 'Location pinned'
    : ($urlValue !== '' ? 'Map link ready' : '');
?>
<div class="mb-3" id="<?= esc($idPrefix, 'attr') ?>LocationBox">
    <label class="form-label fw-semibold small text-muted" for="<?= esc($idPrefix, 'attr') ?>LocationUrl">Shop location<?php if ($required): ?> <span class="text-danger">*</span><?php endif; ?></label>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="<?= esc($idPrefix, 'attr') ?>UseLocation">Use my current location</button>
        <span class="small text-success" id="<?= esc($idPrefix, 'attr') ?>LocationStatus"><?= esc($statusText) ?></span>
    </div>
    <input type="hidden" name="lat" id="<?= esc($idPrefix, 'attr') ?>Lat" value="<?= esc($latValue) ?>">
    <input type="hidden" name="lng" id="<?= esc($idPrefix, 'attr') ?>Lng" value="<?= esc($lngValue) ?>">
    <input type="url" name="location_url" id="<?= esc($idPrefix, 'attr') ?>LocationUrl" class="form-control" placeholder="Map link fills in from your address" value="<?= esc($urlValue) ?>" maxlength="500" inputmode="url">
    <div class="form-text">Write the complete shop address above. The pin and Google Maps link fill in here. You can still use your current location if you are at the shop.</div>
    <a class="small<?= $urlValue === '' ? ' d-none' : '' ?>" id="<?= esc($idPrefix, 'attr') ?>LocationOpen" href="<?= esc($urlValue) ?>" target="_blank" rel="noopener">Open this location</a>
</div>
<script>
(function () {
    var prefix = <?= json_encode($idPrefix) ?>;
    var addressId = <?= json_encode($addressField) ?>;
    var areaId = <?= json_encode($areaField) ?>;
    var cityId = <?= json_encode($cityField) ?>;
    var btn = document.getElementById(prefix + 'UseLocation');
    var latEl = document.getElementById(prefix + 'Lat');
    var lngEl = document.getElementById(prefix + 'Lng');
    var urlEl = document.getElementById(prefix + 'LocationUrl');
    var status = document.getElementById(prefix + 'LocationStatus');
    var openEl = document.getElementById(prefix + 'LocationOpen');
    if (!latEl || !lngEl || !urlEl || (btn && btn.dataset.bound === '1')) return;
    if (btn) btn.dataset.bound = '1';
    var timer = 0;
    var lastQuery = '';
    var manual = false;

    function setStatus(text) {
        if (status) status.textContent = text;
    }
    function showLink(url) {
        urlEl.value = url;
        urlEl.classList.remove('is-invalid');
        if (openEl) {
            openEl.href = url;
            openEl.classList.toggle('d-none', url === '');
        }
    }
    function cityLabel() {
        var city = cityId ? document.getElementById(cityId) : null;
        if (!city || !city.value || !city.selectedOptions || !city.selectedOptions[0]) return '';
        return city.selectedOptions[0].textContent.replace(/\s*\([^)]*\)\s*$/, '').trim();
    }
    function addressQuery() {
        var parts = [];
        var address = addressId ? document.getElementById(addressId) : null;
        var area = areaId ? document.getElementById(areaId) : null;
        if (address && address.value.trim()) parts.push(address.value.trim());
        if (area && area.value.trim()) parts.push(area.value.trim());
        var city = cityLabel();
        if (city && city.toLowerCase().indexOf('select') !== 0) parts.push(city);
        parts.push('Pakistan');
        return parts.join(', ');
    }
    function searchUrl(query) {
        return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(query);
    }
    function pinUrl(lat, lng) {
        return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(lat + ',' + lng);
    }
    function fillFromAddress() {
        var query = addressQuery();
        var address = addressId ? document.getElementById(addressId) : null;
        var text = address ? address.value.trim() : '';
        if (text.length < 8) return;
        if (manual) return;
        showLink(searchUrl(query));
        setStatus('Map link ready');
        if (query === lastQuery) return;
        lastQuery = query;
        var asked = query;
        var area = areaId ? document.getElementById(areaId) : null;
        var pinEndpoint = <?= json_encode(site_url('geo/pin')) ?>;
        var pinQuery = '?address=' + encodeURIComponent(address ? address.value.trim() : '')
            + '&area=' + encodeURIComponent(area ? area.value.trim() : '')
            + '&city=' + encodeURIComponent(cityLabel());
        fetch(pinEndpoint + pinQuery, { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (row) {
                if (asked !== lastQuery || manual) return;
                if (!row || row.lat == null || row.lng == null) {
                    setStatus('Map link ready from your address');
                    return;
                }
                var lat = Number(row.lat).toFixed(6);
                var lng = Number(row.lng).toFixed(6);
                latEl.value = lat;
                lngEl.value = lng;
                showLink(row.location_url || pinUrl(lat, lng));
                setStatus('Location pinned from your address');
            }).catch(function () {
                if (asked === lastQuery && !manual) setStatus('Map link ready from your address');
            });
    }
    function schedule() {
        manual = false;
        window.clearTimeout(timer);
        timer = window.setTimeout(fillFromAddress, 700);
    }
    if (addressId) {
        var addressEl = document.getElementById(addressId);
        if (addressEl) addressEl.addEventListener('input', schedule);
    }
    if (areaId) {
        var areaEl = document.getElementById(areaId);
        if (areaEl) areaEl.addEventListener('input', schedule);
    }
    if (cityId) {
        var cityEl = document.getElementById(cityId);
        if (cityEl) cityEl.addEventListener('change', schedule);
    }
    urlEl.addEventListener('input', function () {
        manual = true;
        if (openEl) {
            openEl.href = urlEl.value.trim();
            openEl.classList.toggle('d-none', urlEl.value.trim() === '');
        }
    });
    if (btn) {
        btn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                setStatus('This browser cannot read location. The address still makes the map link.');
                return;
            }
            setStatus('Reading location…');
            navigator.geolocation.getCurrentPosition(function (pos) {
                var lat = pos.coords.latitude.toFixed(6);
                var lng = pos.coords.longitude.toFixed(6);
                manual = true;
                latEl.value = lat;
                lngEl.value = lng;
                showLink(pinUrl(lat, lng));
                setStatus('Current location pinned');
            }, function () {
                setStatus('Location was blocked. The address map link is still used.');
                fillFromAddress();
            }, { enableHighAccuracy: true, timeout: 12000 });
        });
    }
    var form = urlEl.closest('form');
    if (form && form.dataset.locBound !== '1') {
        form.dataset.locBound = '1';
        form.addEventListener('submit', function () {
            if (!urlEl.value.trim()) fillFromAddress();
        });
    }
})();
</script>
