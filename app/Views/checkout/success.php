<?php
/**
 * Order success / confirmation.
 * @var array $order
 * @var array $items
 * @var string $whatsapp
 */
$items = $items ?? [];
$orderNumber = (string) ($order['order_number'] ?? '');
$phone = (string) ($order['customer_phone'] ?? '');
?>
<section class="container my-4">
    <div class="text-center mb-4">
        <i class="bi bi-check-circle-fill display-1 text-success"></i>
        <h1 class="mt-3">Thank you for your order!</h1>
        <p class="text-muted">Your order <strong><?= e($orderNumber) ?></strong> has been placed successfully.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Order Items</h5>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $it): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= e($it['product_name'] ?? '') ?></div>
                                            <?php if (!empty($it['variant_label'])): ?><div class="small text-muted"><?= e($it['variant_label']) ?></div><?php endif; ?>
                                            <?php
                                            $custom = [];
                                            if (!empty($it['customization'])) {
                                                $decoded = json_decode((string) $it['customization'], true);
                                                if (is_array($decoded)) { $custom = $decoded; }
                                            }
                                            ?>
                                            <?php if (!empty($custom)): ?>
                                                <div class="small text-muted">
                                                    <?php foreach ($custom as $ck => $cv): ?>
                                                        <div><span class="fw-semibold"><?= e($ck) ?>:</span>
                                                            <?php if (is_string($cv) && strpos($cv, 'customization/') === 0): ?>
                                                                <img src="<?= e(upload_url($cv)) ?>" alt="<?= e($ck) ?>" style="width:32px;height:32px;object-fit:cover;border-radius:4px;">
                                                            <?php else: ?>
                                                                <?= e(is_scalar($cv) ? (string) $cv : json_encode($cv)) ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= (int) ($it['qty'] ?? 0) ?></td>
                                        <td class="text-end"><?= e(money($it['unit_price'] ?? 0)) ?></td>
                                        <td class="text-end"><?= e(money($it['line_total'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="row">
                        <div class="col-md-6 ms-auto">
                            <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e(money($order['subtotal'] ?? 0)) ?></span></div>
                            <?php if (!empty($order['discount'])): ?>
                                <div class="d-flex justify-content-between"><span>Discount</span><span>-<?= e(money($order['discount'])) ?></span></div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between"><span>Tax (GST)</span><span><?= e(money($order['tax_total'] ?? 0)) ?></span></div>
                            <div class="d-flex justify-content-between"><span>Shipping</span><span><?= e(money($order['shipping_charge'] ?? 0)) ?></span></div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold h5"><span>Total</span><span><?= e(money($order['grand_total'] ?? 0)) ?></span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span>Payment Method</span>
                        <span class="fw-bold"><?= e($order['payment_method'] ?? '') ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Payment Status</span>
                        <span class="fw-bold"><?= e($order['payment_status'] ?? '') ?></span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="<?= e(base_url('/order/' . rawurlencode($orderNumber) . '/invoice') . '?phone=' . urlencode($phone)) ?>"><i class="bi bi-download"></i> Download Invoice</a>
                <a class="btn btn-outline-secondary" href="<?= e(base_url('/track')) ?>"><i class="bi bi-truck"></i> Track Order</a>
                <?php if (!empty($whatsapp)): ?>
                    <a class="btn btn-success" target="_blank" rel="noopener" href="<?= e($whatsapp) ?>"><i class="bi bi-whatsapp"></i> Confirm on WhatsApp</a>
                <?php endif; ?>
                <a class="btn btn-link ms-auto" href="<?= e(base_url('/')) ?>">Continue shopping</a>
            </div>
        </div>
    </div>
</section>
