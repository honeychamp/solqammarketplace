<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$fieldErrors = session()->getFlashdata('errors') ?? [];
$formError   = session()->getFlashdata('error');
$keepAddr    = form_keep_raw('checkout_draft', 'address_id');
$addrErrKeys = ['recipient_name', 'phone', 'street_address', 'city', 'province', 'postal_code'];
$hasAddrErr  = array_intersect_key($fieldErrors, array_flip($addrErrKeys)) !== [];
$showNewAddr = empty($addresses) || $keepAddr === 'new' || $hasAddrErr;
$keepPay     = form_keep_raw('checkout_draft', 'payment_method');
if ($keepPay === 'delivery_prepaid' || ($keepPay === 'payfast' && empty($payfastReady))) {
    $keepPay = 'cod';
}
$invalid = static function (string $key) use ($fieldErrors): string {
    return isset($fieldErrors[$key]) ? ' is-invalid' : '';
};
?>
<div class="ck-backdrop d-md-none" onclick="history.back()"></div>
<div class="container py-4 ck-page">
    <div class="ck-hero d-none d-md-flex">
        <div>
            <div class="sf-eyebrow mb-1">Secure checkout</div>
            <h3 class="fw-bold mb-1 text-dark"><?= ! empty($isGuest) ? 'Guest checkout' : 'Delivery &amp; payment' ?></h3>
            <div class="small text-muted"><i class="bi bi-lock-fill text-success me-1"></i> 256-bit encrypted · 7-day returns</div>
            <?php if (! empty($isGuest)): ?>
                <div class="alert alert-light border rounded-4 mt-3 mb-0 small text-start">
                    Ordering as a guest. Enter name, mobile and address below. Wallet / Pay later need a signed-in account.
                    <a href="<?= site_url('login') ?>" class="fw-semibold">Sign In</a>
                    or
                    <a href="<?= site_url('register/customer') ?>" class="fw-semibold">Join Solqam</a>
                </div>
            <?php endif; ?>
        </div>
        <div class="ck-steps">
            <span class="ck-step is-done"><span class="ck-step-num">1</span> Cart</span>
            <span class="ck-step is-active"><span class="ck-step-num">2</span> Address &amp; pay</span>
            <span class="ck-step"><span class="ck-step-num">3</span> Place order</span>
        </div>
    </div>

    <form action="<?= site_url('checkout') ?>" method="POST" id="checkoutForm" class="ck-sheet" enctype="multipart/form-data" onsubmit="return validateCheckoutForm(event)" novalidate>
        <div class="ck-sheet-handle d-md-none"></div>
        <div class="ck-mhead d-md-none">
            <button type="button" class="btn-close-ck" onclick="history.back()" aria-label="Close">&times;</button>
            <strong>Checkout</strong>
            <span class="badge text-bg-light border">COD</span>
        </div>
        <?= csrf_field() ?>

        <div id="checkoutAlert" class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 <?= ($fieldErrors === [] && ! $formError) ? 'd-none' : '' ?>">
            <div class="fw-bold mb-2 d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <span>Please fix the following issues to continue:</span>
            </div>
            <ul class="mb-0 ps-3 small" id="checkoutAlertList">
                <?php foreach ($fieldErrors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
                <?php if ($formError): ?>
                    <li><?= esc($formError) ?></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="row g-4">
            <!-- Left Column: Shipping & Payment -->
            <div class="col-lg-7">
                <!-- 1. Shipping Address -->
                <div class="sf-panel p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center" style="color: #0F172A;">
                        <span class="badge rounded-circle me-2 text-white" style="width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;background: var(--sol-primary);">1</span>
                        Delivery Address
                    </h5>

                    <?php if (!empty($addresses)): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Choose from saved destinations in Pakistan:</label>
                            <?php foreach ($addresses as $index => $addr): ?>
                                <div class="form-check addr-tile mb-2">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="address_id" id="addr_<?= $addr['id'] ?>" value="<?= $addr['id'] ?>" data-city="<?= esc($addr['city']) ?>" data-province="<?= esc($addr['province'] ?? '') ?>" <?= (! $showNewAddr && ($keepAddr === (string) $addr['id'] || ($keepAddr === '' && $index === 0))) ? 'checked' : '' ?> onchange="toggleNewAddress(false); refreshShipping();">
                                    <label class="form-check-label w-100 ps-1" for="addr_<?= $addr['id'] ?>">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong class="text-dark"><?= esc($addr['recipient_name']) ?></strong>
                                            <span class="badge rounded-pill bg-light text-dark border font-monospace"><?= esc($addr['city']) ?></span>
                                        </div>
                                        <div class="small text-secondary mt-1"><?= esc($addr['street_address']) ?>, <?= esc($addr['province']) ?></div>
                                        <div class="small text-muted mt-1"><i class="bi bi-telephone me-1 text-primary"></i> <?= esc($addr['phone']) ?></div>
                                    </label>
                                </div>
                            <?php endforeach; ?>

                            <div class="form-check mt-3">
                                <input class="form-check-input" type="radio" name="address_id" id="addr_new" value="new" <?= $showNewAddr ? 'checked' : '' ?> onchange="toggleNewAddress(true); refreshShipping();">
                                <label class="form-check-label fw-bold" style="color: var(--sol-primary);" for="addr_new">
                                    <i class="bi bi-plus-circle me-1"></i> Deliver to a new address
                                </label>
                            </div>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="address_id" value="new">
                    <?php endif; ?>

                    <!-- New Address Form (Visible if no existing address or 'new' selected) -->
                    <div id="newAddressFields" class="<?= $showNewAddr ? '' : 'd-none' ?> border-top pt-3 mt-3">
                        <h6 class="fw-bold mb-3 text-secondary">New Destination Coordinates</h6>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Recipient Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="recipient_name" id="ck_recipient_name" class="form-control<?= $invalid('recipient_name') ?>" placeholder="Full name" value="<?= checkout_keep('recipient_name') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Mobile Number (Active) <span class="text-danger">*</span></label>
                                <input type="text" name="phone" id="ck_phone" class="form-control<?= $invalid('phone') ?>" placeholder="03XXXXXXXXX" value="<?= checkout_keep('phone') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">WhatsApp / Alternate phone</label>
                                <input type="text" name="alternate_phone" class="form-control" placeholder="03XXXXXXXXX" value="<?= checkout_keep('alternate_phone') ?>">
                            </div>
                            <?php if (! empty($isGuest)): ?>
                            <div class="col-12 d-none d-md-block">
                                <label class="form-label small fw-semibold text-muted">Email (optional)</label>
                                <input type="email" name="guest_email" class="form-control<?= $invalid('guest_email') ?>" placeholder="For order updates" value="<?= checkout_keep('guest_email') ?>">
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold text-muted">Street / House / Apartment / Sector <span class="text-danger">*</span></label>
                            <textarea name="street_address" id="ck_street" class="form-control<?= $invalid('street_address') ?>" rows="2" placeholder="Full residential or office address" required><?= checkout_keep('street_address') ?></textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Area / Locality</label>
                                <input type="text" name="area" class="form-control" placeholder="e.g. Gulshan-e-Iqbal" value="<?= checkout_keep('area') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Nearest landmark</label>
                                <input type="text" name="landmark" class="form-control" placeholder="e.g. Near Imtiaz" value="<?= checkout_keep('landmark') ?>">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">City <span class="text-danger">*</span></label>
                                <?php
                                $zones = $shippingZones ?? [];
                                $keepCity = form_keep_raw('checkout_draft', 'city');
                                if ($keepCity === '__other') {
                                    $keepCity = form_keep_raw('checkout_draft', 'city_other');
                                }
                                ?>
                                <input type="text" name="city" id="checkoutCity" class="form-control<?= $invalid('city') ?>" list="checkoutCityList" placeholder="Type your city" value="<?= esc($keepCity) ?>" autocomplete="address-level2" required>
                                <?php if ($zones !== []): ?>
                                <datalist id="checkoutCityList">
                                    <?php foreach ($zones as $z): ?>
                                        <?php if (strcasecmp((string) $z['city'], 'Default') === 0) continue; ?>
                                        <option value="<?= esc($z['city']) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Province <span class="text-danger">*</span></label>
                                <?php $keepProv = form_keep_raw('checkout_draft', 'province') ?: 'Punjab'; ?>
                                <select name="province" id="checkoutProvince" class="form-select<?= $invalid('province') ?>" onchange="refreshShipping()" required>
                                    <?php foreach (['Punjab', 'Sindh', 'Khyber Pakhtunkhwa', 'Balochistan', 'Islamabad Capital Territory', 'Gilgit-Baltistan', 'Azad Kashmir'] as $prov): ?>
                                        <option value="<?= esc($prov) ?>" <?= $keepProv === $prov ? 'selected' : '' ?>><?= $prov === 'Islamabad Capital Territory' ? 'Islamabad' : esc($prov) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 d-none d-md-block">
                                <label class="form-label small fw-semibold text-muted">Postal Code <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text" name="postal_code" id="ck_postal" class="form-control<?= $invalid('postal_code') ?>" placeholder="e.g. 54000" value="<?= checkout_keep('postal_code') ?>" inputmode="numeric">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Payment Method -->
                <div class="sf-panel p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center" style="color: #0F172A;">
                        <span class="badge rounded-circle me-2 text-white" style="width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;background: var(--sol-primary);">2</span>
                        Payment Method
                    </h5>

                    <div class="d-none d-md-block">
                    <div class="small fw-bold text-muted text-uppercase mb-2" style="letter-spacing:.08em;">Accepted methods</div>
                    <div class="mb-3"><?= view('customer/_payment_methods') ?></div>
                    </div>

                    <div id="walletCoversBox" class="alert alert-success d-none mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Wallet covers this order. Extra balance stays in your Solqam wallet. No other payment needed.
                    </div>

                    <div id="remainderPayBox">
                        <p class="small text-muted mb-3" id="remainderHint">Select how you want to pay.</p>
                        <div class="row g-3" id="standardPayOptions">
                            <div class="col-12">
                                <div class="form-check pay-tile">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="payment_method" id="pay_cod" value="cod" <?= ($keepPay === '' || $keepPay === 'cod') ? 'checked' : '' ?>>
                                    <label class="form-check-label w-100 ps-1" for="pay_cod">
                                        <div class="fw-bold text-dark"><i class="bi bi-cash-stack text-success fs-5"></i> Cash on Delivery</div>
                                        <small class="text-secondary d-block mt-1">Pay cash when the parcel arrives. Wallet cashback after delivery.</small>
                                    </label>
                                </div>
                            </div>
                            <?php if (! empty($payfastReady)): ?>
                            <div class="col-12">
                                <div class="form-check pay-tile">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="payment_method" id="pay_payfast" value="payfast" <?= $keepPay === 'payfast' ? 'checked' : '' ?>>
                                    <label class="form-check-label w-100 ps-1" for="pay_payfast">
                                        <div class="fw-bold text-dark"><i class="bi bi-shield-lock text-primary fs-5"></i> Pay online</div>
                                        <small class="text-secondary d-block mt-1">JazzCash, EasyPaisa, Visa, Mastercard, UnionPay and PayPak.</small>
                                    </label>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="col-12 <?= ! empty($isGuest) ? 'd-none' : '' ?>">
                                <div class="form-check pay-tile">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="payment_method" id="pay_later" value="pay_later" <?= $keepPay === 'pay_later' ? 'checked' : '' ?> <?= ! empty($isGuest) ? 'disabled' : '' ?>>
                                    <label class="form-check-label w-100 ps-1" for="pay_later">
                                        <div class="fw-bold text-dark"><i class="bi bi-calendar2-week text-warning fs-5"></i> Pay later (wallet shortfall)</div>
                                        <small class="text-secondary d-block mt-1">Any wallet shortfall shows as a minus balance until you pay it later.</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="payLaterFields" class="d-none border rounded-3 p-3 mt-3 bg-white">
                            <h6 class="fw-bold mb-2">Pay later documents</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small">Full name</label>
                                    <input type="text" name="pay_later_name" class="form-control" value="<?= checkout_keep('pay_later_name') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">CNIC</label>
                                    <input type="text" name="pay_later_cnic" class="form-control" placeholder="xxxxx-xxxxxxx-x" value="<?= checkout_keep('pay_later_cnic') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Phone</label>
                                    <input type="text" name="pay_later_phone" class="form-control" value="<?= checkout_keep('pay_later_phone') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small">Address</label>
                                    <textarea name="pay_later_address" class="form-control" rows="2"><?= checkout_keep('pay_later_address') ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">CNIC front</label>
                                    <input type="file" name="cnic_front" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">CNIC back</label>
                                    <input type="file" name="cnic_back" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">Utility bill</label>
                                    <input type="file" name="utility_bill" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="payment_method" id="pay_wallet_hidden" value="wallet" disabled>
                </div>

                <!-- 3. Delivery Notes -->
                <div class="sf-panel p-4 d-none d-md-block">
                    <h6 class="fw-bold mb-2 text-dark">Special Delivery Notes (Optional)</h6>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Nearby landmark, gate security code, preferred delivery time, etc."><?= checkout_keep('notes') ?></textarea>
                </div>
            </div>

            <!-- Right Column: Order Summary & Ledger Wallet -->
            <div class="col-lg-5">
                <div class="sf-panel ck-summary p-4 cart-sticky-summary">
                    <h5 class="fw-bold mb-3 border-bottom pb-2" style="color: #0F172A;">Order Summary</h5>
                    <p class="small text-muted mb-3">Each product is qty 1. Extra pieces of the same item are confirmed on the call. After this order you can come back and order other products too.</p>

                    <!-- Items Preview -->
                    <div class="mb-3" style="max-height: 220px; overflow-y: auto;">
                        <?php if (! empty($giftWrapEnabled)): ?>
                            <input type="hidden" name="gift_sync" value="1">
                        <?php endif; ?>
                        <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between align-items-start mb-2.5 small">
                                <div class="me-2" style="max-width: 240px;">
                                    <strong><?= $item['quantity'] ?>x</strong> <span class="text-dark"><?= esc($item['product_name']) ?></span>
                                    <?php if (! empty($item['variant_label'])): ?>
                                        <div class="text-solqam" style="font-size: 0.72rem;"><?= esc($item['variant_label']) ?></div>
                                    <?php endif; ?>
                                    <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-shop me-1 text-primary"></i> <?= esc($item['store_name'] ?? 'Vendor') ?></div>
                                    <?php if (function_exists('session_gets_cashback') && session_gets_cashback()): ?>
                                    <div class="text-success" style="font-size: 0.72rem;"><?= esc(cashback_percent_label($item)) ?> cashback</div>
                                    <?php endif; ?>
                                    <?php if (! empty($giftWrapEnabled)): ?>
                                        <div class="gift-box gift-box-compact mt-2 <?= ! empty($item['gift_wrap']) ? 'is-on' : '' ?>" data-gift-box data-qty="<?= (int) $item['quantity'] ?>">
                                            <label class="gift-box-toggle mb-0">
                                                <input type="checkbox" class="form-check-input gift-wrap-check" name="gift_item[<?= (int) $item['id'] ?>]" value="1" <?= ! empty($item['gift_wrap']) ? 'checked' : '' ?> onchange="this.closest('[data-gift-box]').classList.toggle('is-on', this.checked); if (typeof calculatePayable === 'function') calculatePayable();">
                                                <span class="gift-box-icon"><i class="bi bi-gift-fill"></i></span>
                                                <span>
                                                    <strong>Gift wrap</strong>
                                                    <span class="d-block text-muted" style="font-size:0.72rem;">Rs. <?= number_format((float) ($giftWrapFee ?? 150), 0) ?> × <?= (int) $item['quantity'] ?></span>
                                                </span>
                                            </label>
                                            <div class="gift-box-extra">
                                                <textarea name="gift_message[<?= (int) $item['id'] ?>]" class="form-control form-control-sm mt-1" rows="2" maxlength="400" placeholder="Gift message"><?= esc($item['gift_message'] ?? '') ?></textarea>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="gift_hide[<?= (int) $item['id'] ?>]" value="1" id="ckGiftHide_<?= (int) $item['id'] ?>" <?= ! empty($item['gift_hide_price']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="ckGiftHide_<?= (int) $item['id'] ?>" style="font-size:0.72rem;">Hide prices on packing slip</label>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-bold text-dark font-monospace text-nowrap">
                                    Rs. <?= number_format($item['unit_price'] * $item['quantity'], 0) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <hr>

                    <!-- Wallet Ledger Box -->
                    <div class="p-3 rounded-3 mb-3 <?= ! empty($isGuest) ? 'd-none' : '' ?>" style="background: linear-gradient(135deg, #F0F4FF 0%, #E0E7FF 100%); border: 1px solid #C7D2FE;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <i class="bi bi-wallet2 text-warning fs-5 me-1"></i>
                                <strong style="color: var(--sol-primary);">Solqam Cash Wallet</strong>
                            </div>
                            <span class="badge rounded-pill bg-white fw-bold shadow-xs <?= ($walletBalance ?? 0) < 0 ? 'text-danger' : '' ?>" style="color: var(--sol-primary);">
                                <?php if (($walletBalance ?? 0) < 0): ?>
                                    Minus: Rs. <?= number_format(abs((float) $walletBalance), 2) ?>
                                <?php else: ?>
                                    Available: Rs. <?= number_format($walletBalance, 2) ?>
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if (($walletDebt ?? 0) > 0): ?>
                            <div class="alert alert-danger py-2 px-3 small mb-2 mt-2">
                                Your wallet is in minus by <strong>Rs. <?= number_format((float) $walletDebt, 2) ?></strong> (unpaid courier fee). This remaining amount is added to this order.
                            </div>
                        <?php elseif ($walletBalance > 0): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="use_wallet" id="use_wallet" value="1" <?= form_keep_raw('checkout_draft', 'use_wallet') === '0' ? '' : 'checked' ?> onchange="calculatePayable()">
                                <label class="form-check-label small fw-bold text-dark" for="use_wallet">
                                    Use wallet first (up to Rs. <?= number_format($walletBalance, 2) ?>). Extra stays in wallet.
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1" id="walletSplitHint"></small>
                        <?php else: ?>
                            <small class="text-muted d-block">No wallet balance yet. Cashback is credited after delivery.</small>
                        <?php endif; ?>
                    </div>

                    <!-- Totals Breakdown -->
                    <?php if (empty($isGuest) && function_exists('session_gets_cashback') && session_gets_cashback()): ?>
                    <label class="form-label small fw-bold">Voucher / Promo Code</label>
                    <div class="input-group mb-3">
                        <input type="text" name="coupon_code" class="form-control" placeholder="WELCOME10" value="<?= checkout_keep('coupon_code') !== '' ? checkout_keep('coupon_code') : esc($couponCode ?? '') ?>">
                        <button class="btn btn-outline-primary" type="submit" formaction="<?= site_url('checkout/coupon') ?>">Apply</button>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Subtotal</span>
                        <span class="fw-bold text-dark font-monospace">Rs. <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <?php if (! empty($giftWrapEnabled)): ?>
                    <div class="d-flex justify-content-between mb-2" id="giftWrapRow">
                        <span class="text-secondary"><i class="bi bi-gift me-1"></i> Gift wrap</span>
                        <span class="fw-bold font-monospace">Rs. <span id="giftWrapAmount"><?= number_format((float) ($giftWrapTotal ?? 0), 2) ?></span></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($couponDiscount)): ?>
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Voucher <?= esc($couponCode) ?></span>
                        <span class="fw-bold font-monospace">- Rs. <?= number_format($couponDiscount, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php $needsCity = ! empty($shippingQuote['needs_city']); ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Shipping <span id="shipEta"><?= $needsCity ? '' : esc(shipping_eta_label($shippingQuote['eta_days'] ?? '')) ?></span></span>
                        <span class="fw-bold font-monospace" id="shipAmount">
                            <?php if ($needsCity): ?>
                                <span class="text-muted">Type city</span>
                            <?php elseif (!empty($shippingQuote['is_free'])): ?>
                                <span class="text-success">FREE</span>
                            <?php else: ?>
                                Rs. <?= number_format($shippingQuote['amount'] ?? 0, 2) ?>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div id="arrearsRow" class="d-flex justify-content-between mb-2 text-danger <?= empty($walletDebt) ? 'd-none' : '' ?>">
                        <span>Unpaid courier fee (wallet minus)</span>
                        <span class="fw-bold font-monospace">Rs. <span id="arrearsAmount"><?= number_format((float) ($walletDebt ?? 0), 2) ?></span></span>
                    </div>

                    <div id="walletDeductionRow" class="d-flex justify-content-between mb-2 text-success d-none">
                        <span>Wallet Ledger Deduction</span>
                        <span class="fw-bold font-monospace">- Rs. <span id="walletDiscountAmount">0.00</span></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Doorstep delivery</span>
                        <span class="text-muted small" id="shipNote"><?php
                            if (!empty($shippingQuote['needs_city'])) {
                                echo 'Select a city to see delivery charges and days';
                            } elseif (!empty($shippingQuote['is_free']) && (float) ($shippingQuote['free_above'] ?? 0) > 0) {
                                echo 'Free over Rs. ' . number_format($shippingQuote['free_above'], 0);
                            } elseif (!empty($shippingQuote['matched'])) {
                                echo 'Admin rate for ' . esc($shippingQuote['matched']);
                            } elseif (!empty($shippingQuote['unlisted'])) {
                                echo 'City not in admin list — highest listed delivery rate';
                            } else {
                                echo 'Select a city to see delivery charges and days';
                            }
                        ?></span>
                    </div>

                    <?php if (function_exists('session_gets_cashback') && session_gets_cashback()): ?>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-secondary">Estimated cashback</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill font-monospace">+ Rs. <?= number_format($estimatedCashback ?? cart_cashback_total($items ?? []), 0) ?></span>
                    </div>
                    <?php else: ?>
                    <div class="small text-muted mb-3">Sign in or register to get wallet cashback on this order.</div>
                    <?php endif; ?>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="fs-5 fw-bold text-dark" id="payableLabel">Final Payable</span>
                        <span class="fs-5 fw-bold text-primary font-monospace">Rs. <span id="finalPayableDisplay"><?= number_format($subtotal, 2) ?></span></span>
                    </div>
                    <p class="small text-muted mb-4" id="remainingPayNote"></p>

                    <button type="submit" class="btn btn-sol-primary btn-lg w-100 rounded-pill py-2.5 fw-bold shadow-sm ck-desktop-submit">
                        Confirm &amp; Place Order <i class="bi bi-shield-check ms-1"></i>
                    </button>

                    <div class="text-center mt-3 text-muted small d-none d-md-block" style="font-size: 0.74rem;">
                        <i class="bi bi-shield-lock me-1"></i> 7-Day Free Returns &bull; 100% Genuine Products
                    </div>
                </div>
            </div>
        </div>
        <div class="ck-buybar d-md-none">
            <div class="ck-buy-total">
                <span>To pay</span>
                <strong>Rs. <span id="finalPayableMobile"><?= number_format($subtotal, 0) ?></span></strong>
            </div>
            <button type="submit" class="btn btn-sol-primary">Place order</button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function toggleNewAddress(show) {
        const fields = document.getElementById('newAddressFields');
        if (!fields) return;
        if (show) {
            fields.classList.remove('d-none');
        } else {
            fields.classList.add('d-none');
        }
    }

    const subtotal = <?= (float) $subtotal ?>;
    const giftWrapUnit = <?= (float) ($giftWrapFee ?? 0) ?>;
    const walletBalance = <?= (float) $walletBalance ?>;
    const walletDebt = <?= (float) ($walletDebt ?? 0) ?>;
    let shipping = <?= !empty($shippingQuote['needs_city']) ? 0 : (float) ($shippingQuote['amount'] ?? 0) ?>;
    const couponDiscount = <?= (float) ($couponDiscount ?? 0) ?>;

    function currentGiftWrap() {
        let total = 0;
        document.querySelectorAll('[data-gift-box]').forEach(function (box) {
            const chk = box.querySelector('.gift-wrap-check');
            if (chk && chk.checked) {
                total += giftWrapUnit * (parseInt(box.getAttribute('data-qty') || '1', 10) || 1);
            }
        });
        return total;
    }
    const quoteUrl = <?= json_encode(site_url('checkout/shipping-quote')) ?>;

    function currentCity() {
        const selected = document.querySelector('input[name="address_id"]:checked');
        if (selected && selected.value !== 'new') {
            return { city: selected.getAttribute('data-city') || '', province: selected.getAttribute('data-province') || '', addressId: selected.value };
        }
        const sel = document.getElementById('checkoutCity');
        const city = sel ? sel.value.trim() : '';
        const prov = document.getElementById('checkoutProvince');
        return { city, province: prov ? prov.value : '', addressId: '' };
    }

    let shipTimer = null;
    function refreshShippingDebounced() {
        clearTimeout(shipTimer);
        shipTimer = setTimeout(refreshShipping, 280);
    }

    function formatEta(eta) {
        const t = String(eta || '').trim();
        if (!t) return '';
        if (/day/i.test(t)) return '(' + t + ')';
        return '(' + t + ' days)';
    }

    function applyShippingQuote(q) {
        const needs = !!q.needs_city;
        shipping = needs ? 0 : parseFloat(q.amount || 0);
        const amt = document.getElementById('shipAmount');
        const eta = document.getElementById('shipEta');
        const note = document.getElementById('shipNote');
        if (amt) {
            amt.innerHTML = needs
                                ? '<span class="text-muted">Type city</span>'
                : (q.is_free ? '<span class="text-success">FREE</span>' : ('Rs. ' + shipping.toFixed(2)));
        }
        if (eta) eta.textContent = needs ? '' : formatEta(q.eta_days);
        if (note) {
            if (needs) {
                note.textContent = 'Type your city to see delivery charges';
            } else if (q.is_free && Number(q.free_above || 0) > 0) {
                note.textContent = 'Free over Rs. ' + Number(q.free_above).toLocaleString();
            } else if (q.matched) {
                note.textContent = 'Delivery rate for ' + q.matched;
            } else if (q.unlisted) {
                note.textContent = 'City not in rate list — standard delivery rate applied';
            } else {
                note.textContent = 'Type your city to see delivery charges';
            }
        }
        calculatePayable();
    }

    function refreshShipping() {
        const ctx = currentCity();
        const city = (ctx.city || '').trim();
        if (!ctx.addressId && !city) {
            applyShippingQuote({ needs_city: true, amount: 0, eta_days: '', is_free: false });
            return;
        }
        const params = new URLSearchParams();
        if (ctx.addressId) params.set('address_id', ctx.addressId);
        if (city) params.set('city', city);
        if (ctx.province) params.set('province', ctx.province);
        fetch(quoteUrl + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(q => applyShippingQuote(q))
            .catch(() => {});
    }

    function selectedPayMethod() {
        const el = document.querySelector('input[name="payment_method"]:checked:not(:disabled)');
        return el ? el.value : 'cod';
    }

    function calculatePayable() {
        const useWalletCheckbox = document.getElementById('use_wallet');
        const deductionRow = document.getElementById('walletDeductionRow');
        const discountAmountSpan = document.getElementById('walletDiscountAmount');
        const payableDisplay = document.getElementById('finalPayableDisplay');
        const giftWrap = currentGiftWrap();
        const giftAmt = document.getElementById('giftWrapAmount');
        if (giftAmt) giftAmt.textContent = giftWrap.toFixed(2);
        const method = selectedPayMethod();
        const afterCoupon = Math.max(0, subtotal - couponDiscount);
        const remainderBox = document.getElementById('remainderPayBox');
        const coversBox = document.getElementById('walletCoversBox');
        const hint = document.getElementById('walletSplitHint');
        const remainderHint = document.getElementById('remainderHint');
        const hiddenWallet = document.getElementById('pay_wallet_hidden');
        const radios = document.querySelectorAll('#remainderPayBox input[type="radio"][name="payment_method"]');
        const remainingNote = document.getElementById('remainingPayNote');
        const payableLabel = document.getElementById('payableLabel');
        const goods = afterCoupon;
        const afterCouponShip = goods + shipping + giftWrap;

        let payable = afterCouponShip + walletDebt;
        let usedWallet = 0;
        if (useWalletCheckbox && useWalletCheckbox.checked && walletBalance > 0) {
            usedWallet = Math.min(walletBalance, payable);
            payable = Math.max(0, payable - usedWallet);
            if (deductionRow) deductionRow.classList.remove('d-none');
            if (discountAmountSpan) discountAmountSpan.textContent = usedWallet.toFixed(2);
            if (hint) {
                const leftover = Math.max(0, walletBalance - usedWallet);
                hint.textContent = payable <= 0
                    ? ('Rs. ' + usedWallet.toFixed(0) + ' will be taken from wallet. Rs. ' + leftover.toFixed(0) + ' stays in wallet.')
                    : ('Rs. ' + usedWallet.toFixed(0) + ' from wallet. Choose a method below for the remaining Rs. ' + payable.toFixed(0) + '.');
            }
        } else {
            if (deductionRow) deductionRow.classList.add('d-none');
            if (hint) hint.textContent = '';
        }

        const displayPayable = payable;
        if (payableLabel) payableLabel.textContent = 'Final Payable';

        if (payableDisplay) payableDisplay.textContent = displayPayable.toFixed(2);
        const mobilePay = document.getElementById('finalPayableMobile');
        if (mobilePay) mobilePay.textContent = Math.round(displayPayable).toLocaleString();
        if (remainingNote) {
            if (walletDebt > 0) {
                remainingNote.textContent = 'Remaining to pay: Rs. ' + displayPayable.toFixed(2) + ' (this order + unpaid courier Rs. ' + walletDebt.toFixed(2) + ').';
            } else {
                remainingNote.textContent = '';
            }
        }

        const walletCovers = useWalletCheckbox && useWalletCheckbox.checked && payable <= 0;
        const walletShort = useWalletCheckbox && useWalletCheckbox.checked && payable > 0;
        if (coversBox && remainderBox && hiddenWallet) {
            if (walletCovers) {
                coversBox.classList.remove('d-none');
                remainderBox.classList.add('d-none');
                hiddenWallet.disabled = false;
                radios.forEach(function (r) { r.disabled = true; });
            } else {
                coversBox.classList.add('d-none');
                remainderBox.classList.remove('d-none');
                hiddenWallet.disabled = true;
                radios.forEach(function (r) { r.disabled = false; });
                if (remainderHint) {
                    remainderHint.textContent = walletShort
                        ? ('Wallet covers Rs. ' + usedWallet.toFixed(0) + '. Remaining Rs. ' + payable.toFixed(0) + '.')
                        : 'Select how you want to pay.';
                }
            }
        }
    }

    function togglePayLater() {
        const box = document.getElementById('payLaterFields');
        if (!box) return;
        box.classList.toggle('d-none', selectedPayMethod() !== 'pay_later');
    }
    document.querySelectorAll('input[name="payment_method"]').forEach(function (el) {
        el.addEventListener('change', function () {
            togglePayLater();
            calculatePayable();
        });
    });

    function showCheckoutErrors(errors) {
        const box = document.getElementById('checkoutAlert');
        const list = document.getElementById('checkoutAlertList');
        if (!box || !list) return;
        list.innerHTML = '';
        errors.forEach(function (err) {
            const li = document.createElement('li');
            li.textContent = err;
            list.appendChild(li);
        });
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function validateCheckoutForm(e) {
        const submitter = e.submitter;
        if (submitter && submitter.getAttribute('formaction')) {
            return true;
        }
        const selected = document.querySelector('input[name="address_id"]:checked');
        const isNew = !selected || selected.value === 'new';
        if (!isNew) return true;

        const errors = [];
        const nameEl = document.getElementById('ck_recipient_name');
        const phoneEl = document.getElementById('ck_phone');
        const streetEl = document.getElementById('ck_street');
        const cityEl = document.getElementById('checkoutCity');
        const provEl = document.getElementById('checkoutProvince');
        const postalEl = document.getElementById('ck_postal');

        [nameEl, phoneEl, streetEl, cityEl, provEl, postalEl].forEach(function (el) {
            if (el) el.classList.remove('is-invalid');
        });

        if (!nameEl || !nameEl.value.trim() || nameEl.value.trim().length < 2) {
            errors.push('Recipient full name is required.');
            if (nameEl) nameEl.classList.add('is-invalid');
        }
        const digits = (phoneEl ? phoneEl.value : '').replace(/\D/g, '');
        if (digits.length < 10 || digits.length > 12) {
            errors.push('Enter a valid mobile number (e.g. 03XXXXXXXXX).');
            if (phoneEl) phoneEl.classList.add('is-invalid');
        }
        if (!streetEl || !streetEl.value.trim() || streetEl.value.trim().length < 8) {
            errors.push('Street / house address is required.');
            if (streetEl) streetEl.classList.add('is-invalid');
        }
        const city = cityEl ? cityEl.value.trim() : '';
        if (!city || city.length < 2) {
            errors.push('Type your city so delivery charges can be applied.');
            if (cityEl) cityEl.classList.add('is-invalid');
        }
        if (!provEl || !provEl.value.trim()) {
            errors.push('Province is required.');
            if (provEl) provEl.classList.add('is-invalid');
        }
        const postal = postalEl ? postalEl.value.trim() : '';
        if (postal !== '' && !/^[0-9]{4,6}$/.test(postal)) {
            errors.push('Postal code must be 4–6 digits, or leave it blank.');
            if (postalEl) postalEl.classList.add('is-invalid');
        }

        if (errors.length > 0) {
            e.preventDefault();
            showCheckoutErrors(errors);
            return false;
        }
        return true;
    }

    const cityInput = document.getElementById('checkoutCity');
    if (cityInput) {
        cityInput.addEventListener('input', refreshShippingDebounced);
        cityInput.addEventListener('change', refreshShipping);
    }
    if (window.matchMedia('(max-width: 575.98px)').matches) {
        document.body.classList.add('ck-mobile');
    }
    calculatePayable();
    togglePayLater();
    refreshShipping();
    const alertBox = document.getElementById('checkoutAlert');
    if (alertBox && !alertBox.classList.contains('d-none')) {
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
</script>
<?= $this->endSection() ?>
