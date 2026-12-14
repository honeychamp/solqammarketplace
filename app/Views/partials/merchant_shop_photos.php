<?php
$photos = merchant_shop_photos($shop ?? null);
$size   = (string) ($photoSize ?? 'card');
if ($photos === []) {
    return;
}
?>
<?php if ($size === 'thumbs'): ?>
    <div class="d-flex gap-1 mt-1 flex-wrap">
        <?php foreach (array_slice($photos, 0, 4) as $photo): ?>
            <img src="<?= base_url($photo) ?>" alt="Shop photo" class="rounded" style="height:40px;width:40px;object-fit:cover;">
        <?php endforeach; ?>
        <?php if (count($photos) > 4): ?><span class="small text-muted align-self-center">+<?= count($photos) - 4 ?></span><?php endif; ?>
    </div>
<?php elseif ($size === 'dash'): ?>
    <div class="d-none d-sm-flex gap-2 flex-wrap">
        <?php foreach (array_slice($photos, 0, 4) as $photo): ?>
            <img src="<?= base_url($photo) ?>" alt="Shop photo" class="mhub-photo">
        <?php endforeach; ?>
    </div>
<?php elseif ($size === 'sheet'): ?>
    <div class="d-flex gap-2 mt-2 flex-wrap">
        <?php foreach ($photos as $photo): ?>
            <img src="<?= base_url($photo) ?>" alt="Shop photo" class="rounded" style="height:88px;width:88px;object-fit:cover;">
        <?php endforeach; ?>
    </div>
<?php elseif ($size === 'admin'): ?>
    <div class="small text-muted mb-2">Shop photos</div>
    <div class="row g-2">
        <?php foreach ($photos as $photo): ?>
            <div class="col-6">
                <a href="<?= base_url($photo) ?>" target="_blank" rel="noopener">
                    <img src="<?= base_url($photo) ?>" alt="Shop photo" class="rounded-4 shadow-sm w-100" style="max-height:160px;object-fit:cover;">
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="mp-shop-gallery">
        <?php foreach ($photos as $photo): ?>
            <a href="<?= base_url($photo) ?>" target="_blank" rel="noopener">
                <img src="<?= base_url($photo) ?>" alt="Shop photo">
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
