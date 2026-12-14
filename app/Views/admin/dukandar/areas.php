<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="<?= merchant_admin_url() ?>" class="small">← Merchants</a>
        <h4 class="fw-bold mb-0">Review by area</h4>
        <p class="small text-secondary mb-0">Open one city and see every pending merchant there together. Higher category and higher benefit % are listed first.</p>
    </div>
</div>
<div class="card border-0 shadow-sm rounded-4 p-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>City / area</th><th>Pending</th><th>Approved</th><th></th></tr></thead>
            <tbody>
            <?php foreach (($areas ?? []) as $area): ?>
                <tr>
                    <td class="fw-bold"><?= esc($area['city'] ?? 'Unknown') ?></td>
                    <td><?= (int) ($area['pending'] ?? 0) ?></td>
                    <td><?= (int) ($area['approved'] ?? 0) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-solqam rounded-pill" href="<?= merchant_admin_url('areas/sheet') . '?city=' . rawurlencode((string) ($area['city'] ?? 'Unknown')) ?>">Review together</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($areas)): ?>
                <tr><td colspan="4" class="text-muted">No merchant areas yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
