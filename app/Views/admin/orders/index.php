<?php
/**
 * Orders list.
 * @var array $orders @var int $total @var int $page @var int $perPage
 * @var string $status @var string $search @var array $statuses
 */
$perPage = max(1, (int) $perPage);
$page = max(1, (int) $page);
$totalPages = (int) ceil(((int) $total) / $perPage);
$statusColor = static function (string $s): string {
    return [
        'pending' => 'warning', 'confirmed' => 'info', 'processing' => 'primary',
        'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger',
        'refunded' => 'secondary',
    ][$s] ?? 'secondary';
};
$payColor = static function (string $s): string {
    return ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'refunded' => 'secondary'][$s] ?? 'secondary';
};
?>
<section class="orders-index">
    <h2 class="h5 mb-3">Orders <span class="text-muted fs-6">(<?= e((string) $total) ?>)</span></h2>

    <div class="card-box p-3 mb-3">
        <form method="get" action="<?= e(base_url('/admin/orders')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($statuses as $sk => $sl): ?>
                        <option value="<?= e((string) $sk) ?>" <?= ((string) $status === (string) $sk) ? 'selected' : '' ?>><?= e($sl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Order number, customer, phone…" value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-funnel"></i> Filter</button>
            </div>
        </form>
    </div>

    <div class="card-box p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order</th><th>Customer</th><th>Total</th><th>Payment</th>
                        <th>Status</th><th>Date</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No orders found.</td></tr>
                <?php else: foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <a href="<?= e(base_url('/admin/orders/' . $o['id'])) ?>" class="fw-semibold text-decoration-none">
                                <?= e($o['order_number']) ?>
                            </a>
                        </td>
                        <td>
                            <div><?= e($o['customer_name']) ?></div>
                            <div class="text-muted small"><?= e((string) ($o['customer_phone'] ?? '')) ?></div>
                        </td>
                        <td><?= e(money($o['grand_total'])) ?></td>
                        <td>
                            <div class="small"><?= e((string) ($o['payment_method'] ?? '')) ?></div>
                            <span class="badge badge-status bg-<?= e($payColor((string) $o['payment_status'])) ?>"><?= e($o['payment_status']) ?></span>
                        </td>
                        <td><span class="badge badge-status bg-<?= e($statusColor((string) $o['status'])) ?>"><?= e($o['status']) ?></span></td>
                        <td class="text-muted small"><?= e(date('d M Y, H:i', strtotime((string) $o['created_at']))) ?></td>
                        <td class="text-end">
                            <a href="<?= e(base_url('/admin/orders/' . $o['id'])) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++):
                    $qs = http_build_query(array_filter([
                        'status' => $status, 'q' => $search, 'page' => $i,
                    ], static fn($v) => $v !== '' && $v !== null));
                ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('/admin/orders?' . $qs)) ?>"><?= e((string) $i) ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</section>
