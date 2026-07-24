<?php
/**
 * Order tracking.
 * @var array|null $order
 * @var array $items
 * @var array $history
 */
$order = $order ?? null;
$items = $items ?? [];
$history = $history ?? [];
?>
<section class="container my-4">
    <h1 class="section-title">Track Your Order</h1>

    <div class="row">
        <div class="col-lg-6">
            <form method="post" action="<?= e(base_url('/track')) ?>" class="card p-3 mb-4">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small">Order Number</label>
                    <input type="text" class="form-control" name="order_number" value="<?= e(old('order_number', $order['order_number'] ?? '')) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Phone Number</label>
                    <input type="tel" class="form-control" name="phone" value="<?= e(old('phone')) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Track</button>
            </form>
        </div>
    </div>

    <?php if ($order): ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Status</h5>
                        <p class="mb-1"><strong>Order:</strong> <?= e($order['order_number'] ?? '') ?></p>
                        <p class="mb-3"><strong>Current Status:</strong> <span class="badge bg-primary"><?= e($order['status'] ?? '') ?></span></p>

                        <?php if (!empty($history)): ?>
                            <ul class="timeline list-unstyled">
                                <?php foreach ($history as $h): ?>
                                    <li class="timeline-item mb-3">
                                        <span class="timeline-dot"><i class="bi bi-circle-fill text-primary"></i></span>
                                        <div class="ms-2 d-inline-block">
                                            <div class="fw-bold"><?= e($h['status'] ?? '') ?></div>
                                            <?php if (!empty($h['note'])): ?><div class="small text-muted"><?= e($h['note']) ?></div><?php endif; ?>
                                            <?php if (!empty($h['created_at'])): ?><div class="small text-muted"><?= e(date('M j, Y g:i A', strtotime((string) $h['created_at']))) ?></div><?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted small">No status updates yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Items</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Total</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td>
                                                <?= e($it['product_name'] ?? '') ?>
                                                <?php if (!empty($it['variant_label'])): ?><div class="small text-muted"><?= e($it['variant_label']) ?></div><?php endif; ?>
                                            </td>
                                            <td class="text-center"><?= (int) ($it['qty'] ?? 0) ?></td>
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
            </div>
        </div>
    <?php endif; ?>
</section>
