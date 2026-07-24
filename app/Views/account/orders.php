<?php /** @var array $orders */ ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h1 class="h4 fw-bold mb-0">My Orders</h1>
            <a href="<?= e(base_url('/account')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Account</a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <?php if (empty($orders)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-bag fs-1 d-block mb-3"></i>
                        <p class="mb-3">You haven't placed any orders yet.</p>
                        <a href="<?= e(base_url('/')) ?>" class="btn btn-primary">Start shopping</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $o): ?>
                                    <?php
                                    $status = strtolower((string) ($o['status'] ?? ''));
                                    $statusClass = in_array($status, ['delivered', 'completed'], true) ? 'success'
                                        : ($status === 'cancelled' ? 'danger'
                                        : (in_array($status, ['shipped', 'processing'], true) ? 'info' : 'secondary'));
                                    $pay = strtolower((string) ($o['payment_status'] ?? ''));
                                    $payClass = $pay === 'paid' ? 'success' : ($pay === 'failed' ? 'danger' : 'warning');
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e(base_url('/account/orders/' . $o['order_number'])) ?>" class="text-decoration-none fw-semibold">
                                                #<?= e($o['order_number']) ?>
                                            </a>
                                        </td>
                                        <td class="small text-muted"><?= e(date('d M Y', strtotime((string) ($o['created_at'] ?? 'now')))) ?></td>
                                        <td><span class="badge bg-<?= e($statusClass) ?>"><?= e(ucfirst($status ?: 'pending')) ?></span></td>
                                        <td><span class="badge bg-<?= e($payClass) ?>"><?= e(ucfirst($pay ?: 'pending')) ?></span></td>
                                        <td class="text-end fw-semibold"><?= e(money($o['grand_total'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
