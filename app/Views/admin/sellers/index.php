<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Marketplace Sellers</h4>
        <p class="text-secondary small mb-0">New sellers stay pending until you approve them. The customers column is unique buyers who ordered from that store.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php $st = $currentStatus ?? ''; ?>
    <a href="<?= site_url('admin/sellers') ?>" class="btn btn-sm rounded-pill <?= $st === '' ? 'btn-solqam' : 'btn-light border' ?>">All</a>
    <a href="<?= site_url('admin/sellers?status=pending') ?>" class="btn btn-sm rounded-pill <?= $st === 'pending' ? 'btn-solqam' : 'btn-light border' ?>">Pending</a>
    <a href="<?= site_url('admin/sellers?status=approved') ?>" class="btn btn-sm rounded-pill <?= $st === 'approved' ? 'btn-solqam' : 'btn-light border' ?>">Approved</a>
    <a href="<?= site_url('admin/sellers?status=rejected') ?>" class="btn btn-sm rounded-pill <?= $st === 'rejected' ? 'btn-solqam' : 'btn-light border' ?>">Rejected</a>
    <a href="<?= site_url('admin/sellers?status=suspended') ?>" class="btn btn-sm rounded-pill <?= $st === 'suspended' ? 'btn-solqam' : 'btn-light border' ?>">Suspended</a>
    <a href="<?= site_url('admin/dues') ?>" class="btn btn-sm rounded-pill btn-outline-danger">COD dues</a>
</div>

<div class="card-custom p-4">
    <?php if (empty($sellers)): ?>
        <p class="text-secondary text-center py-5 mb-0">No sellers found under this filter.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light small">
                    <tr>
                        <th>Store / Business</th>
                        <th>Owner</th>
                        <th>City</th>
                        <th>Customers</th>
                        <th>CNIC / NTN</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sellers as $s): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($s['store_name']) ?></div>
                                <small class="text-muted"><?= esc($s['business_name'] ?: 'Proprietorship') ?></small>
                            </td>
                            <td>
                                <div><?= esc($s['owner_name']) ?></div>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i> <?= esc(account_phone_label($s['owner_phone'] ?? '')) ?></small>
                                <div class="small text-muted"><?= esc(account_email_label($s['owner_email'] ?? '')) ?></div>
                            </td>
                            <td><?= esc($s['city'] ?: 'Pakistan') ?></td>
                            <td>
                                <a href="<?= site_url('admin/sellers/' . $s['id']) ?>#seller-buyers" class="fw-bold text-decoration-none">
                                    <?= (int) ($s['customer_count'] ?? 0) ?>
                                </a>
                                <div class="small text-muted">unique buyers</div>
                            </td>
                            <td><code><?= esc($s['cnic_or_ntn'] ?: 'Not Provided') ?></code></td>
                            <td>
                                <span class="badge bg-<?= match($s['approval_status']) { 'approved' => 'success', 'pending' => 'warning text-dark', default => 'danger' } ?>">
                                    <?= ucfirst($s['approval_status']) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= site_url('admin/sellers/' . $s['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    Details
                                </a>
                                <?php if (($s['approval_status'] ?? '') === 'approved'): ?>
                                    <form class="d-inline" method="post" action="<?= site_url('admin/sellers/' . (int) $s['id'] . '/suspend') ?>" onsubmit="var r=prompt('Suspend reason'); if(!r) return false; this.querySelector('[name=reason]').value=r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="reason" value="Suspended by Admin">
                                        <button class="btn btn-sm btn-outline-danger rounded-pill">Suspend</button>
                                    </form>
                                <?php elseif (($s['approval_status'] ?? '') === 'suspended'): ?>
                                    <form class="d-inline" method="post" action="<?= site_url('admin/sellers/' . (int) $s['id'] . '/suspend') ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-success rounded-pill">Open again</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('shared/_pager', ['pager' => isset($pager) ? $pager->only(['status']) : null]) ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
