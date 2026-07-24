<?php
/**
 * Order detail.
 * @var array $order @var array $items @var array $history @var array $statuses
 */
$statusColor = static function (string $s): string {
    return [
        'pending' => 'warning', 'confirmed' => 'info', 'processing' => 'primary',
        'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger',
        'refunded' => 'secondary',
    ][$s] ?? 'secondary';
};
?>
<section class="order-show">
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= e(base_url('/admin/orders')) ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i></a>
            <h2 class="h5 mb-0"><?= e($order['order_number']) ?></h2>
            <span class="badge badge-status bg-<?= e($statusColor((string) $order['status'])) ?>"><?= e($order['status']) ?></span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('/admin/orders/' . $order['id'] . '/invoice')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-pdf"></i> Download Invoice</a>
            <a href="<?= e(base_url('/admin/orders/' . $order['id'] . '/label')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Shipping Label</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-box p-3 mb-3">
                <h3 class="h6 mb-3">Items</h3>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>Product</th><th>SKU</th><th class="text-end">Qty</th><th class="text-end">Unit</th><th class="text-end">Total</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e((string) ($it['product_name'] ?? '')) ?></div>
                                    <?php if (!empty($it['variant_label'])): ?>
                                        <div class="text-muted small"><?= e((string) $it['variant_label']) ?></div>
                                    <?php endif; ?>
                                    <?php
                                    $custom = [];
                                    if (!empty($it['customization'])) {
                                        $decoded = json_decode((string) $it['customization'], true);
                                        if (is_array($decoded)) {
                                            $custom = $decoded;
                                        }
                                    }
                                    ?>
                                    <?php if (!empty($custom)): ?>
                                        <div class="mt-2 p-2 bg-light rounded small">
                                            <div class="fw-semibold mb-1"><i class="bi bi-pencil-square"></i> Customization</div>
                                            <?php foreach ($custom as $ck => $cv): ?>
                                                <div class="d-flex gap-2 align-items-center mb-1">
                                                    <span class="text-muted"><?= e((string) $ck) ?>:</span>
                                                    <?php if (is_string($cv) && str_starts_with($cv, 'customization/')): ?>
                                                        <a href="<?= e(upload_url($cv)) ?>" target="_blank" download>
                                                            <img src="<?= e(upload_url($cv)) ?>" alt="<?= e((string) $ck) ?>"
                                                                 style="height:48px;border-radius:6px;border:1px solid #e8ecf3;vertical-align:middle;">
                                                            <span class="ms-1"><i class="bi bi-download"></i></span>
                                                        </a>
                                                    <?php elseif (is_array($cv)): ?>
                                                        <span><?= e(json_encode($cv)) ?></span>
                                                    <?php else: ?>
                                                        <span class="fw-semibold"><?= e((string) $cv) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= e((string) ($it['sku'] ?? '')) ?></td>
                                <td class="text-end"><?= e((string) ($it['qty'] ?? 0)) ?></td>
                                <td class="text-end"><?= e(money($it['unit_price'] ?? 0)) ?></td>
                                <td class="text-end"><?= e(money($it['line_total'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-box p-3">
                <h3 class="h6 mb-3">Update Status</h3>
                <form method="post" action="<?= e(base_url('/admin/orders/' . $order['id'] . '/status')) ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach ($statuses as $sk => $sl): ?>
                                    <option value="<?= e((string) $sk) ?>" <?= ((string) $order['status'] === (string) $sk) ? 'selected' : '' ?>><?= e($sl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Status</label>
                            <select name="payment_status" class="form-select">
                                <?php foreach (['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $pk => $pl): ?>
                                    <option value="<?= e($pk) ?>" <?= ((string) ($order['payment_status'] ?? '') === $pk) ? 'selected' : '' ?>><?= e($pl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tracking Number</label>
                            <input type="text" name="tracking_number" class="form-control" value="<?= e((string) ($order['tracking_number'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Note</label>
                            <input type="text" name="note" class="form-control">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;">Update</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-box p-3 mb-3">
                <h3 class="h6 mb-3">Customer</h3>
                <div class="fw-semibold"><?= e((string) ($order['customer_name'] ?? '')) ?></div>
                <div class="text-muted small"><?= e((string) ($order['customer_phone'] ?? '')) ?></div>
                <div class="text-muted small"><?= e((string) ($order['customer_email'] ?? '')) ?></div>
                <hr>
                <h3 class="h6 mb-2">Shipping Address</h3>
                <div class="small"><?= nl2br(e((string) ($order['shipping_address'] ?? ''))) ?></div>
            </div>

            <div class="card-box p-3 mb-3">
                <h3 class="h6 mb-3">Totals</h3>
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td>Subtotal</td><td class="text-end"><?= e(money($order['subtotal'] ?? 0)) ?></td></tr>
                        <tr><td>Discount</td><td class="text-end">- <?= e(money($order['discount'] ?? 0)) ?></td></tr>
                        <?php if (!empty($order['coupon_code'])): ?>
                            <tr><td>Coupon</td><td class="text-end"><code><?= e((string) $order['coupon_code']) ?></code></td></tr>
                        <?php endif; ?>
                        <tr><td>Tax</td><td class="text-end"><?= e(money($order['tax_total'] ?? 0)) ?></td></tr>
                        <tr><td>Shipping</td><td class="text-end"><?= e(money($order['shipping_charge'] ?? 0)) ?></td></tr>
                        <tr class="fw-bold border-top"><td>Grand Total</td><td class="text-end"><?= e(money($order['grand_total'] ?? 0)) ?></td></tr>
                    </tbody>
                </table>
            </div>

            <div class="card-box p-3">
                <h3 class="h6 mb-3">Timeline</h3>
                <?php if (empty($history)): ?>
                    <p class="text-muted small mb-0">No history yet.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($history as $h): ?>
                            <li class="mb-3 ps-3 border-start border-2">
                                <div class="fw-semibold text-capitalize"><?= e((string) $h['status']) ?></div>
                                <?php if (!empty($h['note'])): ?>
                                    <div class="small text-muted"><?= e((string) $h['note']) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted"><?= e(date('d M Y, H:i', strtotime((string) $h['created_at']))) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
