<?php
/** @var array $order */
$kind = (string) ($order['prepaid_kind'] ?? '');
if ($kind !== 'delivery' && $kind !== 'full') {
    $kind = 'none';
}
$ship = (float) ($order['shipping_amount'] ?? 0);
$gift = (float) ($order['advance_gift_amount'] ?? 0);
$disc = (float) ($order['prepaid_discount_amount'] ?? 0);
?>
<div class="border rounded-3 p-3 mb-3" style="background:#F8FAFC;">
    <h6 class="fw-bold mb-1">Call offer — after the customer agrees</h6>
    <p class="small text-muted mb-3">These are not on checkout. On the confirmation call, ask if they will pay delivery now (surprise gift) or the full order now (20% off products), then Save before Confirm.</p>
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="call_offer" id="call_offer_none" value="none" <?= $kind === 'none' ? 'checked' : '' ?>>
        <label class="form-check-label" for="call_offer_none">
            <strong>No advance offer</strong>
            <span class="d-block small text-muted">Keep Cash on Delivery / current payment. No gift, no 20% off.</span>
        </label>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="call_offer" id="call_offer_delivery" value="delivery" <?= $kind === 'delivery' ? 'checked' : '' ?> <?= $ship <= 0.009 && $kind !== 'delivery' ? 'disabled' : '' ?>>
        <label class="form-check-label" for="call_offer_delivery">
            <strong>Pay delivery now — surprise gift Rs. 300–500</strong>
            <span class="d-block small text-muted">
                Customer pays only delivery now. Products stay COD.
                <?php if ($gift > 0 && $kind === 'delivery'): ?>
                    Gift already assigned: <strong>Rs. <?= number_format($gift, 0) ?></strong> (pack with the parcel).
                <?php elseif ($ship <= 0.009): ?>
                    Delivery is free on this order, so this offer does not apply.
                <?php else: ?>
                    A random gift of Rs. 300–500 is assigned when you Save.
                <?php endif; ?>
            </span>
        </label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="call_offer" id="call_offer_full" value="full" <?= $kind === 'full' ? 'checked' : '' ?>>
        <label class="form-check-label" for="call_offer_full">
            <strong>Pay full order now — 20% off products</strong>
            <span class="d-block small text-muted">
                Recalculates totals with 20% off goods. Collect that discounted total on this call before Confirm.
                <?php if ($disc > 0 && $kind === 'full'): ?>
                    Current discount: <strong>− Rs. <?= number_format($disc, 0) ?></strong>.
                <?php endif; ?>
            </span>
        </label>
    </div>
</div>
