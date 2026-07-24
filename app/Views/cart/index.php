<?php
/**
 * Shopping cart.
 * @var array $cart
 */
$lines = $cart['lines'] ?? [];
$subtotal = $cart['subtotal'] ?? 0;
$tax = $cart['tax'] ?? 0;

$variantLabel = function (?array $variant): string {
    if (!$variant) { return ''; }
    $parts = [];
    foreach (['size', 'color', 'material', 'design'] as $k) {
        if (!empty($variant[$k])) { $parts[] = $variant[$k]; }
    }
    return implode(' / ', $parts);
};
?>
<section class="container my-4">
    <h1 class="section-title">Your Cart</h1>

    <?php if (empty($lines)): ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x display-4 text-muted"></i>
            <p class="mt-3 text-muted">Your cart is empty.</p>
            <a href="<?= e(base_url('/')) ?>" class="btn btn-primary">Continue shopping</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table align-middle cart-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lines as $line): ?>
                                <?php $vlabel = $variantLabel($line['variant'] ?? null); ?>
                                <tr data-key="<?= e($line['key'] ?? '') ?>">
                                    <td>
                                        <div class="d-flex gap-2">
                                            <img src="<?= e(upload_url($line['image'] ?? '')) ?>" alt="" class="cart-thumb" style="width:64px;height:64px;object-fit:cover;border-radius:8px;">
                                            <div>
                                                <div class="fw-bold"><?= e($line['product']['name'] ?? ($line['product'] ?? '')) ?></div>
                                                <?php if ($vlabel !== ''): ?><div class="small text-muted"><?= e($vlabel) ?></div><?php endif; ?>
                                                <?php if (!empty($line['customization']) && is_array($line['customization'])): ?>
                                                    <div class="small text-muted cart-custom">
                                                        <?php foreach ($line['customization'] as $ck => $cv): ?>
                                                            <div>
                                                                <span class="fw-semibold"><?= e($ck) ?>:</span>
                                                                <?php if (is_string($cv) && strpos($cv, 'customization/') === 0): ?>
                                                                    <img src="<?= e(upload_url($cv)) ?>" alt="<?= e($ck) ?>" style="width:32px;height:32px;object-fit:cover;border-radius:4px;">
                                                                <?php else: ?>
                                                                    <?= e(is_scalar($cv) ? (string) $cv : json_encode($cv)) ?>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end"><?= e(money($line['unit_price'] ?? 0)) ?></td>
                                    <td class="text-center">
                                        <input type="number" class="form-control form-control-sm cart-qty mx-auto" style="width:80px" min="1" value="<?= (int) ($line['qty'] ?? 1) ?>" data-key="<?= e($line['key'] ?? '') ?>">
                                    </td>
                                    <td class="text-end"><?= e(money($line['line_total'] ?? 0)) ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger cart-remove" data-key="<?= e($line['key'] ?? '') ?>" title="Remove"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="<?= e(base_url('/')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Continue shopping</a>
            </div>

            <div class="col-lg-4">
                <div class="card cart-summary">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e(money($subtotal)) ?></span></div>
                        <div class="d-flex justify-content-between"><span>Tax (GST)</span><span><?= e(money($tax)) ?></span></div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold h5"><span>Total</span><span><?= e(money((float) $subtotal + (float) $tax)) ?></span></div>
                        <a href="<?= e(base_url('/checkout')) ?>" class="btn btn-primary w-100 mt-3">Proceed to Checkout</a>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function () {
            var updateUrl = <?= json_encode(base_url('/cart/update')) ?>;
            var removeUrl = <?= json_encode(base_url('/cart/remove')) ?>;

            document.querySelectorAll('.cart-qty').forEach(function (input) {
                input.addEventListener('change', function () {
                    var qty = Math.max(1, parseInt(this.value, 10) || 1);
                    this.value = qty;
                    var fd = new FormData();
                    fd.append('key', this.dataset.key);
                    fd.append('qty', qty);
                    SM.api(updateUrl, fd).then(function (res) {
                        if (res && res.ok) { window.location.reload(); }
                        else { smToast((res && res.message) || 'Could not update cart.', false); }
                    }).catch(function () { smToast('Network error.', false); });
                });
            });

            document.querySelectorAll('.cart-remove').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var fd = new FormData();
                    fd.append('key', this.dataset.key);
                    SM.api(removeUrl, fd).then(function (res) {
                        if (res && res.ok) { window.location.reload(); }
                        else { smToast((res && res.message) || 'Could not remove item.', false); }
                    }).catch(function () { smToast('Network error.', false); });
                });
            });
        })();
        </script>
    <?php endif; ?>
</section>
