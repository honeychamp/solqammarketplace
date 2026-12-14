<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$fromMine = !empty($fromMine);
$deskSellerIds = array_map('intval', $deskSellerIds ?? []);
$deskPackages = [];
foreach ($order['shipments'] ?? [] as $pkg) {
    $sid = (int) ($pkg['seller_id'] ?? 0);
    if (in_array($sid, $deskSellerIds, true)) {
        $deskPackages[] = $pkg;
    }
}
$orderStatus = (string) ($order['status'] ?? '');
$canEdit = in_array($orderStatus, ['placed', 'confirmed', 'shipped', 'delivered'], true);
$canCancel = $canEdit;
$canConfirmCall = false;
foreach ($deskPackages as $pkg) {
    if (($pkg['status'] ?? 'placed') === 'placed') {
        $canConfirmCall = true;
        break;
    }
}
if ($deskPackages === [] && $deskSellerIds !== [] && $orderStatus === 'placed') {
    $canConfirmCall = true;
}
$storeBySeller = [];
foreach ($order['items'] ?? [] as $it) {
    $sid = (int) ($it['seller_id'] ?? 0);
    $storeBySeller[$sid] = ! empty($it['is_admin_item'])
        ? 'Solqam store'
        : (string) ($it['store_name'] ?? ('Seller #' . $sid));
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Order #<?= esc($order['order_number']) ?></h4>
        <?= view('partials/customer_order_mark', [
            'signal'  => $order['order_signal'] ?? '',
            'flag'    => $order['phone_flag'] ?? '',
            'count'   => $order['order_count'] ?? 0,
            'phone'   => $order['flag_phone'] ?? '',
            'canFlag' => true,
            'back'    => current_url(),
        ]) ?>
        <p class="text-secondary small mb-0">Received <?= esc(pk_datetime($order['created_at'])) ?> PKT. Admin can edit or cancel while the order is placed, confirmed, shipped or delivered.</p>
    </div>
    <a href="<?= site_url($fromMine ? 'admin/my-orders' : 'admin/orders') ?>" class="btn btn-light btn-sm rounded-pill border px-3">
        <i class="bi bi-arrow-left me-1"></i> Back to Orders
    </a>
</div>

<?php if ($deskSellerIds === []): ?>
<div class="alert alert-secondary rounded-4">
    Seller self-deliver: the seller ships from Seller Hub. Admin can still edit qty/address or cancel this order.
</div>
<?php else: ?>
<div class="alert alert-info rounded-4">
    <strong>Solqam delivery:</strong> Edit qty/address anytime until cancelled. Confirm after call, then mark shipped / delivered. Cancel is also available.
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <?php if (($order['status'] ?? '') === 'placed' && ! empty($siblings)): ?>
        <div class="card-custom p-4 mb-4 border-warning">
            <h5 class="fw-bold mb-2">Other placed orders from this customer</h5>
            <p class="small text-muted mb-3">If the customer only needed one order, cancel the extras here.</p>
            <?php foreach ($siblings as $sib): ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border rounded-3 p-2 mb-2">
                    <div>
                        <a href="<?= site_url('admin/orders/' . (int) $sib['id']) ?>"><strong><?= esc($sib['order_number']) ?></strong></a>
                        <span class="small text-muted ms-2"><?= esc(pk_datetime($sib['created_at'] ?? '')) ?> · Rs. <?= number_format((float) ($sib['final_payable'] ?? 0), 0) ?></span>
                    </div>
                    <form method="POST" action="<?= site_url('admin/orders/' . (int) $sib['id'] . '/cancel-placed') ?>" onsubmit="return confirm('Cancel extra order <?= esc($sib['order_number']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="back_order" value="<?= (int) $order['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger rounded-pill">Cancel extra</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?= view('partials/order_gift_call_banner', [
            'items'       => $order['items'] ?? [],
            'canEditGift' => $canEdit,
        ]) ?>

        <?php if ($canEdit): ?>
        <form method="POST" action="<?= site_url('admin/orders/' . $order['id'] . '/edit') ?>" class="card-custom p-4 mb-4">
            <?= csrf_field() ?>
            <?php if ($fromMine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
            <h5 class="fw-bold mb-3">Edit order <span class="badge text-bg-light ms-1"><?= esc(ucfirst($orderStatus)) ?></span></h5>
            <p class="small text-muted mb-3">Customer placed <strong>1 piece</strong> per product. On the confirmation call, ask if they want more, then raise Qty here (max 99) and Save before Confirm.</p>
            <div class="table-responsive mb-3">
                <table class="table align-middle">
                    <thead class="table-light small">
                        <tr><th>Product</th><th style="width:110px">Qty</th><th>Line</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= esc($item['product_name']) ?></div>
                                    <div class="small text-muted">Rs. <?= number_format((float) $item['price'], 0) ?> each · 0 = remove</div>
                                    <?= view('partials/order_edit_gift', ['item' => $item]) ?>
                                </td>
                                <td>
                                    <input type="number" class="form-control form-control-sm" name="qty[<?= (int) $item['id'] ?>]" value="<?= (int) $item['quantity'] ?>" min="0" max="99">
                                </td>
                                <td>Rs. <?= number_format((float) $item['subtotal'], 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <h6 class="fw-bold mb-2">Address (fix on the call)</h6>
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="form-label small mb-1">Name</label>
                    <input class="form-control form-control-sm" name="recipient_name" value="<?= esc($order['recipient_name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-1">Phone</label>
                    <input class="form-control form-control-sm" name="phone" value="<?= esc($order['recipient_phone'] ?? $order['customer_phone'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label small mb-1">Street</label>
                    <textarea class="form-control form-control-sm" name="street_address" rows="2"><?= esc($order['street_address'] ?? '') ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">City</label>
                    <input class="form-control form-control-sm" name="city" value="<?= esc($order['city'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Province</label>
                    <input class="form-control form-control-sm" name="province" value="<?= esc($order['province'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Postal</label>
                    <input class="form-control form-control-sm" name="postal_code" value="<?= esc($order['postal_code'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-1">WhatsApp / alt</label>
                    <input class="form-control form-control-sm" name="alternate_phone" value="<?= esc($order['alternate_phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-1">Area</label>
                    <input class="form-control form-control-sm" name="area" value="<?= esc($order['area'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label small mb-1">Landmark</label>
                    <input class="form-control form-control-sm" name="landmark" value="<?= esc($order['landmark'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label small mb-1">Customer note</label>
                    <textarea class="form-control form-control-sm" name="notes" rows="2"><?= esc($order['notes'] ?? '') ?></textarea>
                </div>
            </div>
            <?= view('partials/order_call_prepaid', ['order' => $order]) ?>
            <button type="submit" class="btn btn-outline-dark rounded-pill px-4">Save changes</button>
            <span class="small text-muted ms-2">Call: apply gift / 20% only after they agree, then Save, then Confirm.</span>
        </form>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php if ($canConfirmCall): ?>
            <form method="POST" action="<?= site_url('admin/orders/' . $order['id'] . '/confirm-call') ?>" onsubmit="return confirm('Did you speak to the customer? Commission becomes due after confirm.');">
                <?= csrf_field() ?>
                <?php if ($fromMine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
                <button type="submit" class="btn btn-success rounded-pill px-4">Confirm after call</button>
            </form>
            <?php endif; ?>
            <?php if ($canCancel): ?>
            <form method="POST" action="<?= site_url('admin/orders/' . $order['id'] . '/cancel-placed') ?>" onsubmit="return confirm('Cancel order <?= esc($order['order_number']) ?>? Stock returns and wallet is refunded.');">
                <?= csrf_field() ?>
                <?php if ($fromMine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
                <input type="hidden" name="reason" value="Cancelled by admin">
                <button type="submit" class="btn btn-outline-danger rounded-pill px-3">Cancel this order</button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($deskPackages !== [] || ($deskSellerIds !== [] && ! empty($hasAdminItems))): ?>
        <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 border-bottom pb-2">Solqam fulfillment — confirm / ship / deliver</h5>
            <?php
            $rows = $deskPackages;
            if ($rows === []) {
                foreach ($deskSellerIds as $sid) {
                    $rows[] = ['seller_id' => $sid, 'status' => 'placed', 'courier' => '', 'tracking_number' => ''];
                }
            }
            foreach ($rows as $pkg):
                $sid = (int) ($pkg['seller_id'] ?? 0);
                $st  = (string) ($pkg['status'] ?? 'placed');
            ?>
            <div class="border rounded-3 p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <strong><?= esc($storeBySeller[$sid] ?? ('Seller #' . $sid)) ?></strong>
                    <span class="badge fs-6 bg-info text-dark"><?= esc(ucfirst($st)) ?></span>
                </div>
                <?php if (! in_array($st, ['cancelled', 'undelivered'], true)): ?>
                <form action="<?= site_url('admin/orders/' . $order['id'] . '/status') ?>" method="POST" class="d-flex align-items-center gap-2 flex-wrap">
                    <?= csrf_field() ?>
                    <?php if ($fromMine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
                    <input type="hidden" name="seller_id" value="<?= $sid ?>">
                    <select name="status" class="form-select form-select-sm" style="max-width: 220px;">
                        <?php if ($st === 'placed'): ?>
                            <option value="confirmed">Confirmed (after call)</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancel order</option>
                        <?php elseif ($st === 'confirmed'): ?>
                            <option value="shipped" selected>Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancel order</option>
                        <?php elseif ($st === 'shipped'): ?>
                            <option value="delivered" selected>Delivered</option>
                            <option value="undelivered">Not received (charge courier fee)</option>
                            <option value="cancelled">Cancel order</option>
                        <?php elseif ($st === 'delivered'): ?>
                            <option value="cancelled">Cancel order</option>
                        <?php endif; ?>
                    </select>
                    <input type="text" name="courier" class="form-control form-control-sm" style="max-width:140px" placeholder="TCS / Leopard" value="<?= esc($pkg['courier'] ?? '') ?>">
                    <input type="text" name="tracking_number" class="form-control form-control-sm" style="max-width:160px" placeholder="Tracking #" value="<?= esc($pkg['tracking_number'] ?? '') ?>">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4">Update Solqam package</button>
                </form>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php elseif ($deskSellerIds === []): ?>
        <div class="alert alert-secondary">Seller self-deliver — fulfillment seller hub se. Yahan view only.</div>
        <?php endif; ?>

        <div class="card-custom p-4">
            <h5 class="fw-bold mb-3 border-bottom pb-2">Items</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small">
                        <tr>
                            <th>Product</th>
                            <th>Sold by</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                            <th>Cashback</th>
                            <th>Commission</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <?= esc($item['product_name']) ?>
                                    <?php if (! empty($item['variant_label'])): ?>
                                        <div class="small text-solqam fw-normal"><?= esc($item['variant_label']) ?></div>
                                    <?php endif; ?>
                                    <?= view('partials/order_item_gift', ['item' => $item]) ?>
                                </td>
                                <td>
                                    <?php if (!empty($item['is_admin_item'])): ?>
                                        <span class="badge bg-danger-subtle text-danger">Admin store</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border"><?= esc($item['store_name'] ?? 'Seller') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td>Rs. <?= number_format($item['subtotal'], 2) ?></td>
                                <td class="text-success">Rs. <?= number_format(item_cashback($item), 2) ?></td>
                                <td>
                                    <?php if (!empty($item['is_admin_item'])): ?>
                                        <span class="text-muted">Rs. 0.00 <small>(no commission)</small></span>
                                    <?php else: ?>
                                        Rs. <?= number_format($item['commission_amount'], 2) ?>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge text-bg-light"><?= esc(ucfirst((string) ($item['fulfillment_status'] ?? $order['status']))) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 border-bottom pb-2">Money</h5>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Gross (goods)</span><span>Rs. <?= number_format((float) $order['total_amount'], 2) ?></span></div>
            <?php if ((float) ($order['prepaid_discount_amount'] ?? 0) > 0): ?>
            <div class="d-flex justify-content-between mb-2 text-success"><span>Advance pay 20% off</span><span>− Rs. <?= number_format((float) $order['prepaid_discount_amount'], 2) ?></span></div>
            <?php endif; ?>
            <?php if ((float) ($order['advance_gift_amount'] ?? 0) > 0): ?>
            <div class="alert alert-warning py-2 small my-2">Pack surprise gift: <strong>Rs. <?= number_format((float) $order['advance_gift_amount'], 0) ?></strong> (delivery-advance offer on the call)</div>
            <?php endif; ?>
            <?php if ((float) ($order['cod_remainder'] ?? 0) > 0): ?>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Collect on delivery</span><span>Rs. <?= number_format((float) $order['cod_remainder'], 2) ?></span></div>
            <?php endif; ?>
            <?php if ((float) ($order['gift_wrap_amount'] ?? 0) > 0): ?>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Gift wrap</span><span>Rs. <?= number_format((float) $order['gift_wrap_amount'], 2) ?></span></div>
            <?php endif; ?>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Delivery</span><span>Rs. <?= number_format((float) ($order['shipping_amount'] ?? 0), 2) ?></span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Wallet used</span><span>Rs. <?= number_format((float) ($order['wallet_amount_used'] ?? 0), 2) ?></span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Buyer paid now</span><span>Rs. <?= number_format((float) $order['final_payable'], 2) ?></span></div>
            <div class="d-flex justify-content-between mb-2 text-success"><span>Buyer cashback</span><span>Rs. <?= number_format((float) ($order['cashback_amount'] ?? 0), 2) ?></span></div>
            <div class="d-flex justify-content-between mb-3 text-primary"><span>Commission (category<?= isset($order['commission_rate']) ? ', avg ' . esc($order['commission_rate']) . '%' : '' ?>)</span><span>Rs. <?= number_format((float) $order['commission_amount'], 2) ?></span></div>
            <?php if (!empty($order['shipments'])): ?>
                <hr>
                <div class="small fw-bold mb-2">Packages</div>
                <?php foreach ($order['shipments'] as $pkg): ?>
                    <div class="small border rounded-3 p-2 mb-2">
                        <div><strong><?= ((int) ($pkg['seller_id'] ?? 0) === (int) $adminId) ? 'Solqam' : 'Seller #' . (int) $pkg['seller_id'] ?></strong>
                            · <?= esc($pkg['fulfill_by'] ?? 'seller') ?> deliver
                            · <?= esc($pkg['status'] ?? '') ?></div>
                        <div>Delivery share Rs. <?= number_format((float) ($pkg['shipping_amount'] ?? 0), 0) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php foreach ($codDues ?? [] as $d): ?>
                <div class="small alert alert-warning py-2 mb-2">
                    COD self-ship <?= esc($d['store_name'] ?? 'seller') ?>:
                    collected Rs. <?= number_format((float) $d['collected_cash'], 0) ?>,
                    commission Rs. <?= number_format((float) $d['commission_amount'], 0) ?>,
                    cashback Rs. <?= number_format((float) $d['cashback_amount'], 0) ?>,
                    due <strong>Rs. <?= number_format((float) $d['due_amount'], 0) ?></strong>
                    · left Rs. <?= number_format(\App\Services\Commission\SellerDueService::remaining($d), 0) ?>
                    — <?= esc($d['status']) ?>
                    <a class="ms-1" href="<?= site_url('admin/dues/' . (int) $d['id'] . '/receipt') ?>">Receipt</a>
                    <?php if ($d['status'] === 'unpaid'): ?>
                        <form method="POST" action="<?= site_url('admin/dues/' . (int) $d['id'] . '/paid') ?>" class="mt-2 d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="number" name="amount" class="form-control form-control-sm" style="max-width:120px" value="<?= (int) \App\Services\Commission\SellerDueService::remaining($d) ?>">
                            <button class="btn btn-sm btn-success">Mark Solqam received</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="small text-muted mt-2">Seller items: commission from the product’s category. Admin SKUs: 0%. Buyer cashback is the % saved on each product. Prepaid now; COD / Pay later after delivery.</div>
        </div>
        <?= view('partials/order_party_facts', [
            'order'            => $order,
            'showPayLaterDocs' => true,
            'buyer360'         => ! empty($order['user_id'])
                ? '<a class="btn btn-sm btn-outline-primary rounded-pill mt-3" href="' . site_url('admin/customers/' . $order['user_id']) . '">Customer 360</a>'
                : '',
            'payFootnote'      => '',
        ]) ?>
    </div>
</div>
<?= $this->endSection() ?>
