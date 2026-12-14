<?php
$signal = (string) ($signal ?? '');
$flag = (string) ($flag ?? '');
$count = (int) ($count ?? 0);
$phone = (string) ($phone ?? '');
$canFlag = ! empty($canFlag);
$visit = ! empty($visit);
$back = (string) ($back ?? '');
if ($signal === '' && $flag === '') {
    return;
}
$label = match ($signal) {
    'new' => $visit ? 'New customer' : 'New',
    'repeat' => $visit ? 'Repeat customer' : 'Repeat',
    'duplicate' => 'Duplicate',
    default => '',
};
$tone = match ($signal) {
    'new' => 'bg-warning text-dark',
    'repeat' => 'bg-primary',
    'duplicate' => 'bg-danger',
    default => 'bg-light text-dark',
};
?>
<div class="d-flex flex-wrap align-items-center gap-1 mt-1">
    <?php if ($label !== ''): ?>
        <span class="badge <?= $tone ?>"><?= esc($label) ?></span>
    <?php endif; ?>
    <?php if (! $visit && $count > 1): ?>
        <span class="small text-muted"><?= $count ?> orders</span>
    <?php endif; ?>
    <?php if ($flag === 'red'): ?>
        <span class="badge bg-danger"><i class="bi bi-flag-fill me-1"></i>Red flag</span>
    <?php elseif ($flag === 'green'): ?>
        <span class="badge bg-success"><i class="bi bi-flag-fill me-1"></i>Green flag</span>
    <?php endif; ?>
    <?php if ($canFlag && $phone !== ''): ?>
        <form method="post" action="<?= site_url('admin/orders/flag') ?>" class="d-inline-flex gap-1 mb-0">
            <?= csrf_field() ?>
            <input type="hidden" name="phone" value="<?= esc($phone) ?>">
            <input type="hidden" name="back" value="<?= esc($back) ?>">
            <button type="submit" name="flag" value="red" class="btn btn-sm <?= $flag === 'red' ? 'btn-danger' : 'btn-outline-danger' ?> rounded-pill px-2" title="Red flag" onclick="return confirm('Red flag this number? Open orders from this number will be cancelled, and this number cannot place another order.');"><i class="bi bi-flag-fill"></i></button>
            <button type="submit" name="flag" value="green" class="btn btn-sm <?= $flag === 'green' ? 'btn-success' : 'btn-outline-success' ?> rounded-pill px-2" title="Green flag"><i class="bi bi-flag-fill"></i></button>
        </form>
    <?php endif; ?>
</div>
