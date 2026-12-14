<?php
$idPrefix = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($idPrefix ?? 'shop')) ?: 'shop';
$photos   = merchant_shop_photos($shop ?? null);
$canRemove = ! empty($allowRemove) && $photos !== [];
?>
<div class="mb-3" id="<?= esc($idPrefix, 'attr') ?>Gallery">
    <label class="form-label fw-semibold small text-muted" for="<?= esc($idPrefix, 'attr') ?>GalleryInput">Shop photos</label>
    <?php if ($photos !== []): ?>
        <div class="shop-gallery-board mb-2">
            <?php foreach ($photos as $photo): ?>
                <div class="shop-gallery-tile">
                    <a href="<?= base_url($photo) ?>" target="_blank" rel="noopener">
                        <img src="<?= base_url($photo) ?>" alt="Shop photo">
                    </a>
                    <?php if ($canRemove): ?>
                        <label class="shop-gallery-remove"><input type="checkbox" name="remove_shop_photo[]" value="<?= esc($photo, 'attr') ?>"> Remove</label>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <input type="file" name="shop_gallery[]" id="<?= esc($idPrefix, 'attr') ?>GalleryInput" class="form-control" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" multiple>
    <div class="shop-gallery-board shop-gallery-new mt-2"></div>
    <div class="form-text">Add up to 8 photos of the shop inside and outside. JPG, PNG or WEBP, max 4 MB each.</div>
    <div class="small text-danger shop-gallery-note"></div>
</div>
<script>
(function () {
    var root = document.getElementById(<?= json_encode($idPrefix . 'Gallery') ?>);
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';
    var input = root.querySelector('input[type=file]');
    var board = root.querySelector('.shop-gallery-new');
    var note = root.querySelector('.shop-gallery-note');
    var max = 8;
    var kept = root.querySelectorAll('input[name="remove_shop_photo[]"]').length;
    var bag = [];
    function keptNow() {
        var removing = root.querySelectorAll('input[name="remove_shop_photo[]"]:checked').length;
        return Math.max(0, kept - removing);
    }
    function sync() {
        var dt = new DataTransfer();
        bag.forEach(function (file) { dt.items.add(file); });
        try { input.files = dt.files; } catch (e) {}
        board.innerHTML = '';
        bag.forEach(function (file, index) {
            var tile = document.createElement('div');
            tile.className = 'shop-gallery-tile';
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Shop photo';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-link p-0 d-block w-100';
            btn.textContent = 'Remove';
            btn.addEventListener('click', function () {
                bag.splice(index, 1);
                if (note) note.textContent = '';
                sync();
            });
            tile.appendChild(img);
            tile.appendChild(btn);
            board.appendChild(tile);
        });
    }
    input.addEventListener('change', function () {
        var files = Array.prototype.slice.call(input.files || []);
        var room = Math.max(0, max - keptNow() - bag.length);
        files.forEach(function (file) {
            if (room < 1) {
                if (note) note.textContent = 'You can add up to 8 shop photos.';
                return;
            }
            var okType = /^(image\/jpeg|image\/png|image\/webp)$/.test(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
            if (!okType) {
                if (note) note.textContent = 'Use JPG, PNG or WEBP.';
                return;
            }
            if (file.size > 4 * 1024 * 1024) {
                if (note) note.textContent = 'Each photo must be under 4 MB.';
                return;
            }
            var dup = bag.some(function (item) {
                return item.name === file.name && item.size === file.size && item.lastModified === file.lastModified;
            });
            if (dup) return;
            bag.push(file);
            room--;
        });
        sync();
    });
    var form = root.closest('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (keptNow() + bag.length > max) {
                e.preventDefault();
                if (note) note.textContent = 'You can add up to 8 shop photos.';
            }
        });
    }
})();
</script>
