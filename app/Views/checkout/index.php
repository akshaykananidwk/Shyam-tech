<?php
/**
 * Checkout page.
 * @var array $cart
 * @var array $totals
 * @var array|null $user
 * @var array $addresses
 * @var bool $razorpayEnabled
 * @var bool $codEnabled
 */
$lines = $cart['lines'] ?? [];
$totals = $totals ?? [];
$user = $user ?? null;
$addresses = $addresses ?? [];
$codEnabled = !empty($codEnabled);
$razorpayEnabled = !empty($razorpayEnabled);

$variantLabel = function (?array $variant): string {
    if (!$variant) { return ''; }
    $parts = [];
    foreach (['size', 'color', 'material', 'design'] as $k) {
        if (!empty($variant[$k])) { $parts[] = $variant[$k]; }
    }
    return implode(' / ', $parts);
};
$pf = function (string $key, string $userKey = '') use ($user) {
    $userKey = $userKey ?: $key;
    return old($key, $user[$userKey] ?? '');
};
?>
<section class="container my-4">
    <h1 class="section-title">Checkout</h1>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="post" action="<?= e(base_url('/checkout/place')) ?>">
                <?= csrf_field() ?>

                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Contact Details</h5>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small">Full Name</label>
                                <input type="text" class="form-control" name="customer_name" value="<?= e($pf('customer_name', 'name')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Email</label>
                                <input type="email" class="form-control" name="customer_email" value="<?= e($pf('customer_email', 'email')) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Phone</label>
                                <input type="tel" class="form-control" name="customer_phone" value="<?= e($pf('customer_phone', 'phone')) ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Shipping Address</h5>
                        <?php if (!empty($addresses)): ?>
                            <div class="mb-3">
                                <label class="form-label small">Use a saved address</label>
                                <select class="form-select" id="savedAddress">
                                    <option value="">— New address —</option>
                                    <?php foreach ($addresses as $i => $addr): ?>
                                        <option value="<?= (int) $i ?>" data-address='<?= e(json_encode($addr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>'>
                                            <?= e(trim(($addr['line1'] ?? '') . ', ' . ($addr['city'] ?? ''))) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small">Address Line 1</label>
                                <input type="text" class="form-control" name="line1" id="addr_line1" value="<?= e(old('line1')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Address Line 2</label>
                                <input type="text" class="form-control" name="line2" id="addr_line2" value="<?= e(old('line2')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">City</label>
                                <input type="text" class="form-control" name="city" id="addr_city" value="<?= e(old('city')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">State</label>
                                <input type="text" class="form-control" name="state" id="addr_state" value="<?= e(old('state')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Pincode</label>
                                <input type="text" class="form-control" name="pincode" id="addr_pincode" value="<?= e(old('pincode')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Country</label>
                                <input type="text" class="form-control" name="country" id="addr_country" value="<?= e(old('country', 'India')) ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Order Notes</h5>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Any special instructions?"><?= e(old('notes')) ?></textarea>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Payment Method</h5>
                        <?php if (!$codEnabled && !$razorpayEnabled): ?>
                            <div class="alert alert-warning mb-0">No payment methods are currently available. Please contact us to place your order.</div>
                        <?php else: ?>
                            <?php if ($codEnabled): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="pmCod" value="cod" checked>
                                    <label class="form-check-label" for="pmCod">Cash on Delivery</label>
                                </div>
                            <?php endif; ?>
                            <?php if ($razorpayEnabled): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="pmRzp" value="razorpay"<?= $codEnabled ? '' : ' checked' ?>>
                                    <label class="form-check-label" for="pmRzp">Pay Online (Razorpay)</label>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($codEnabled || $razorpayEnabled): ?>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Place Order</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Order Summary</h5>
                    <ul class="list-unstyled small">
                        <?php foreach ($lines as $line): $vlabel = $variantLabel($line['variant'] ?? null); ?>
                            <li class="d-flex justify-content-between py-1">
                                <span><?= e($line['product']['name'] ?? ($line['product'] ?? '')) ?><?= $vlabel !== '' ? ' (' . e($vlabel) . ')' : '' ?> &times; <?= (int) ($line['qty'] ?? 1) ?></span>
                                <span><?= e(money($line['line_total'] ?? 0)) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <hr>

                    <div class="coupon-box mb-3">
                        <label class="form-label small">Coupon Code</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="couponCode" value="<?= e($totals['coupon_code'] ?? '') ?>" placeholder="Enter code">
                            <button type="button" class="btn btn-outline-secondary" id="applyCoupon">Apply</button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between"><span>Subtotal</span><span id="sumSubtotal"><?= e(money($totals['subtotal'] ?? 0)) ?></span></div>
                    <div class="d-flex justify-content-between<?= empty($totals['discount']) ? ' d-none' : '' ?>" id="rowDiscount"><span>Discount</span><span id="sumDiscount">-<?= e(money($totals['discount'] ?? 0)) ?></span></div>
                    <div class="d-flex justify-content-between"><span>Tax (GST)</span><span id="sumTax"><?= e(money($totals['tax'] ?? 0)) ?></span></div>
                    <div class="d-flex justify-content-between"><span>Shipping</span><span id="sumShipping"><?= e(money($totals['shipping'] ?? 0)) ?></span></div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold h5"><span>Total</span><span id="sumGrandTotal"><?= e(money($totals['grand_total'] ?? 0)) ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        <?php if (!empty($addresses)): ?>
        var savedSel = document.getElementById('savedAddress');
        if (savedSel) {
            savedSel.addEventListener('change', function () {
                var opt = this.options[this.selectedIndex];
                var raw = opt.getAttribute('data-address');
                if (!raw) {
                    ['line1', 'line2', 'city', 'state', 'pincode', 'country'].forEach(function (k) {
                        var el = document.getElementById('addr_' + k);
                        if (el && k !== 'country') { el.value = ''; }
                    });
                    return;
                }
                var a = JSON.parse(raw);
                ['line1', 'line2', 'city', 'state', 'pincode', 'country'].forEach(function (k) {
                    var el = document.getElementById('addr_' + k);
                    if (el) { el.value = a[k] || (k === 'country' ? 'India' : ''); }
                });
            });
        }
        <?php endif; ?>

        function fmtMoney(v) {
            if (v === null || v === undefined) { return null; }
            if (typeof v === 'string') { return v; }
            return <?= json_encode((string) setting('currency_symbol', '₹')) ?> + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        var applyBtn = document.getElementById('applyCoupon');
        if (applyBtn) {
            applyBtn.addEventListener('click', function () {
                var fd = new FormData();
                fd.append('code', document.getElementById('couponCode').value);
                SM.api(<?= json_encode(base_url('/checkout/coupon')) ?>, fd).then(function (res) {
                    if (res && res.totals) {
                        var t = res.totals;
                        var set = function (id, val) { var el = document.getElementById(id); if (el && val !== undefined) { el.textContent = fmtMoney(val); } };
                        set('sumSubtotal', t.subtotal);
                        set('sumTax', t.tax);
                        set('sumShipping', t.shipping);
                        set('sumGrandTotal', t.grand_total);
                        var dRow = document.getElementById('rowDiscount');
                        var dEl = document.getElementById('sumDiscount');
                        if (t.discount && Number(t.discount) > 0) {
                            if (dRow) { dRow.classList.remove('d-none'); }
                            if (dEl) { dEl.textContent = '-' + fmtMoney(t.discount); }
                        } else if (dRow) {
                            dRow.classList.add('d-none');
                        }
                    }
                    if (res && res.message) { smToast(res.message, res.ok !== false); }
                }).catch(function () { smToast('Could not apply coupon.', false); });
            });
        }
    })();
    </script>
</section>
