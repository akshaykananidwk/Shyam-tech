<?php /** @var array $order @var array $items @var array $history */ ?>
<?php
$status = strtolower((string) ($order['status'] ?? ''));
$statusClass = in_array($status, ['delivered', 'completed'], true) ? 'success'
    : ($status === 'cancelled' ? 'danger'
    : (in_array($status, ['shipped', 'processing'], true) ? 'info' : 'secondary'));
$pay = strtolower((string) ($order['payment_status'] ?? ''));
$payClass = $pay === 'paid' ? 'success' : ($pay === 'failed' ? 'danger' : 'warning');
?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
            <div>
                <a href="<?= e(base_url('/account/orders')) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to orders</a>
                <h1 class="h4 fw-bold mb-0 mt-1">Order #<?= e($order['order_number'] ?? '') ?></h1>
            </div>
            <a href="<?= e(base_url('/order/' . ($order['order_number'] ?? '') . '/invoice')) ?>" class="btn btn-outline-primary">
                <i class="bi bi-download me-1"></i>Download Invoice
            </a>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="small text-muted">Order date</div>
                                <div class="fw-semibold"><?= e(date('d M Y, h:i A', strtotime((string) ($order['created_at'] ?? 'now')))) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="small text-muted">Status</div>
                                <span class="badge bg-<?= e($statusClass) ?>"><?= e(ucfirst($status ?: 'pending')) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <div class="small text-muted">Payment method</div>
                                <div class="fw-semibold"><?= e($order['payment_method'] ?? 'N/A') ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="small text-muted">Payment status</div>
                                <span class="badge bg-<?= e($payClass) ?>"><?= e(ucfirst($pay ?: 'pending')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Items</h2>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Unit price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <?php
                                        $custom = [];
                                        if (!empty($item['customization'])) {
                                            $decoded = json_decode((string) $item['customization'], true);
                                            if (is_array($decoded)) {
                                                $custom = $decoded;
                                            }
                                        }
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold"><?= e($item['product_name'] ?? '') ?></div>
                                                <?php if (!empty($item['variant_label'])): ?>
                                                    <div class="small text-muted"><?= e($item['variant_label']) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($custom)): ?>
                                                    <ul class="list-unstyled small text-muted mt-2 mb-0">
                                                        <?php foreach ($custom as $key => $value): ?>
                                                            <?php if (is_array($value)) { $value = implode(', ', array_map('strval', $value)); } ?>
                                                            <?php $value = (string) $value; ?>
                                                            <li class="mb-1">
                                                                <span class="fw-semibold"><?= e(ucfirst((string) $key)) ?>:</span>
                                                                <?php if (str_starts_with($value, 'customization/')): ?>
                                                                    <a href="<?= e(upload_url($value)) ?>" target="_blank" rel="noopener">
                                                                        <img src="<?= e(upload_url($value)) ?>" alt="<?= e((string) $key) ?>" class="img-thumbnail ms-1" style="height:48px;width:48px;object-fit:cover;">
                                                                    </a>
                                                                <?php else: ?>
                                                                    <?= e($value) ?>
                                                                <?php endif; ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center"><?= (int) ($item['qty'] ?? 0) ?></td>
                                            <td class="text-end"><?= e(money($item['unit_price'] ?? 0)) ?></td>
                                            <td class="text-end fw-semibold"><?= e(money($item['line_total'] ?? 0)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php if (!empty($history)): ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h6 fw-bold mb-3">Order timeline</h2>
                            <ul class="list-unstyled mb-0 order-timeline">
                                <?php foreach ($history as $h): ?>
                                    <li class="d-flex mb-3">
                                        <div class="me-3 text-primary"><i class="bi bi-record-circle"></i></div>
                                        <div>
                                            <div class="fw-semibold"><?= e(ucfirst((string) ($h['status'] ?? ''))) ?></div>
                                            <?php if (!empty($h['note'])): ?>
                                                <div class="small text-muted"><?= e($h['note']) ?></div>
                                            <?php endif; ?>
                                            <div class="small text-muted"><?= e(date('d M Y, h:i A', strtotime((string) ($h['created_at'] ?? 'now')))) ?></div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Shipping address</h2>
                        <address class="mb-0 text-muted">
                            <?= nl2br(e($order['shipping_address'] ?? '')) ?>
                        </address>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Order summary</h2>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span><?= e(money($order['subtotal'] ?? 0)) ?></span>
                        </div>
                        <?php if (!empty($order['discount']) && (float) $order['discount'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Discount</span>
                                <span>-<?= e(money($order['discount'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tax</span>
                            <span><?= e(money($order['tax_total'] ?? 0)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Shipping</span>
                            <span><?= e(money($order['shipping_charge'] ?? 0)) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total</span>
                            <span><?= e(money($order['grand_total'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
