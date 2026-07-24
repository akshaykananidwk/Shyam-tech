<?php
/**
 * Admin — Reports.
 * @var string $from  'Y-m-d H:i:s'
 * @var string $to    'Y-m-d H:i:s'
 * @var array  $sales    Rows: d, orders, revenue, tax, discount
 * @var array  $products Rows: product_name, qty, revenue
 * @var array  $stock    Rows: name, sku, stock
 * @var array  $totals   ['revenue','orders','tax','discount']
 */
$fromDate = substr((string) ($from ?? ''), 0, 10);
$toDate = substr((string) ($to ?? ''), 0, 10);
$totals = $totals ?? [];
$exportQuery = 'from=' . urlencode($fromDate) . '&to=' . urlencode($toDate);
?>
<div class="card-box p-3 mb-3">
    <form method="get" action="<?= e(base_url('/admin/reports')) ?>" class="row g-2 align-items-end">
        <div class="col-auto">
            <label class="form-label">From</label>
            <input type="date" name="from" class="form-control" value="<?= e($fromDate) ?>">
        </div>
        <div class="col-auto">
            <label class="form-label">To</label>
            <input type="date" name="to" class="form-control" value="<?= e($toDate) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;"><i class="bi bi-funnel"></i> Apply</button>
        </div>
        <div class="col-auto ms-auto">
            <div class="btn-group">
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('/admin/reports/export?type=sales&' . $exportQuery)) ?>"><i class="bi bi-download"></i> Sales</a>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('/admin/reports/export?type=product&' . $exportQuery)) ?>">Products</a>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('/admin/reports/export?type=stock&' . $exportQuery)) ?>">Stock</a>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('/admin/reports/export?type=tax&' . $exportQuery)) ?>">Tax</a>
            </div>
        </div>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Revenue</div>
            <div class="stat-value"><?= e(money($totals['revenue'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Orders</div>
            <div class="stat-value"><?= e((string) ($totals['orders'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Tax</div>
            <div class="stat-value"><?= e(money($totals['tax'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-label">Discount</div>
            <div class="stat-value"><?= e(money($totals['discount'] ?? 0)) ?></div>
        </div>
    </div>
</div>

<div class="card-box p-3 mb-3">
    <h2 class="h6 mb-3"><i class="bi bi-calendar3"></i> Sales by day</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Orders</th>
                    <th>Revenue</th>
                    <th>Tax</th>
                    <th>Discount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sales)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No sales in this range.</td></tr>
                <?php else: foreach ($sales as $row): ?>
                    <tr>
                        <td><?= e($row['d']) ?></td>
                        <td><?= e((string) ($row['orders'] ?? 0)) ?></td>
                        <td><?= e(money($row['revenue'] ?? 0)) ?></td>
                        <td><?= e(money($row['tax'] ?? 0)) ?></td>
                        <td><?= e(money($row['discount'] ?? 0)) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-box p-3 mb-3">
    <h2 class="h6 mb-3"><i class="bi bi-trophy"></i> Top products</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty sold</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No product sales in this range.</td></tr>
                <?php else: foreach ($products as $row): ?>
                    <tr>
                        <td><?= e($row['product_name']) ?></td>
                        <td><?= e((string) ($row['qty'] ?? 0)) ?></td>
                        <td><?= e(money($row['revenue'] ?? 0)) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-box p-3">
    <h2 class="h6 mb-3"><i class="bi bi-exclamation-triangle"></i> Low stock</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stock)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No low-stock products.</td></tr>
                <?php else: foreach ($stock as $row): ?>
                    <tr>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['sku'] ?? '—') ?></td>
                        <td><span class="badge bg-warning text-dark"><?= e((string) ($row['stock'] ?? 0)) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
