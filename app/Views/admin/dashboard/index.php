<?php
/**
 * Admin dashboard.
 * @var float $todayRevenue @var float $monthRevenue @var float $totalRevenue
 * @var int $todayOrders @var int $totalOrders @var int $pendingOrders
 * @var int $totalProducts @var int $totalCustomers
 * @var array $lowStock @var array $topProducts @var array $recentOrders @var array $salesSeries
 */
$statusColor = static function (string $s): string {
    return [
        'pending' => 'warning', 'confirmed' => 'info', 'processing' => 'primary',
        'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger',
        'refunded' => 'secondary',
    ][$s] ?? 'secondary';
};
?>
<section class="dashboard">
    <div class="row g-3 mb-3">
        <?php
        $cards = [
            ['label' => "Today's Revenue", 'value' => money($todayRevenue), 'icon' => 'bi-cash-coin', 'bg' => 'rgba(67,97,238,.12)', 'color' => '#4361ee'],
            ['label' => 'This Month', 'value' => money($monthRevenue), 'icon' => 'bi-graph-up-arrow', 'bg' => 'rgba(46,196,182,.14)', 'color' => '#2ec4b6'],
            ['label' => 'Total Orders', 'value' => number_format((int) $totalOrders), 'icon' => 'bi-receipt', 'bg' => 'rgba(255,159,28,.14)', 'color' => '#ff9f1c'],
            ['label' => 'Pending Orders', 'value' => number_format((int) $pendingOrders), 'icon' => 'bi-hourglass-split', 'bg' => 'rgba(230,57,70,.12)', 'color' => '#e63946'],
            ['label' => 'Products', 'value' => number_format((int) $totalProducts), 'icon' => 'bi-box-seam', 'bg' => 'rgba(114,9,183,.12)', 'color' => '#7209b7'],
            ['label' => 'Customers', 'value' => number_format((int) $totalCustomers), 'icon' => 'bi-people', 'bg' => 'rgba(58,134,255,.12)', 'color' => '#3a86ff'],
        ];
        foreach ($cards as $c): ?>
            <div class="col-6 col-lg-4 col-xl-2">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background:<?= e($c['bg']) ?>;color:<?= e($c['color']) ?>;">
                        <i class="bi <?= e($c['icon']) ?>"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= e($c['value']) ?></div>
                        <div class="stat-label"><?= e($c['label']) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card-box p-3 h-100">
                <h2 class="h6 mb-3">Sales — last 14 days</h2>
                <div style="position:relative;height:240px;">
                    <canvas id="salesChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-box p-3 h-100">
                <h2 class="h6 mb-3">Top Products</h2>
                <?php if (empty($topProducts)): ?>
                    <p class="text-muted small mb-0">No sales yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($topProducts as $tp): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <div class="fw-semibold small"><?= e($tp['product_name']) ?></div>
                                    <div class="text-muted small"><?= e((string) $tp['qty']) ?> sold</div>
                                </div>
                                <span class="fw-semibold"><?= e(money($tp['revenue'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card-box p-3 h-100">
                <h2 class="h6 mb-3">Recent Orders</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="5" class="text-muted text-center">No orders yet.</td></tr>
                        <?php else: foreach ($recentOrders as $o): ?>
                            <tr>
                                <td><span class="fw-semibold"><?= e($o['order_number']) ?></span></td>
                                <td><?= e($o['customer_name']) ?></td>
                                <td><?= e(money($o['grand_total'])) ?></td>
                                <td><span class="badge badge-status bg-<?= e($statusColor((string) $o['status'])) ?>"><?= e($o['status']) ?></span></td>
                                <td class="text-muted small"><?= e(date('d M Y', strtotime((string) $o['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card-box p-3 h-100">
                <h2 class="h6 mb-3">Low Stock Alert</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Product</th><th>SKU</th><th class="text-end">Stock</th></tr>
                        </thead>
                        <tbody>
                        <?php if (empty($lowStock)): ?>
                            <tr><td colspan="3" class="text-muted text-center">All good.</td></tr>
                        <?php else: foreach ($lowStock as $ls): ?>
                            <tr class="<?= ((int) $ls['stock'] <= 5) ? 'table-danger' : '' ?>">
                                <td><?= e($ls['name']) ?></td>
                                <td class="text-muted small"><?= e($ls['sku']) ?></td>
                                <td class="text-end fw-semibold <?= ((int) $ls['stock'] <= 5) ? 'text-danger' : '' ?>"><?= e((string) $ls['stock']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
