<?php
/**
 * Products list.
 * @var array $products @var int $total @var int $page @var int $perPage @var string $search
 */
$perPage = max(1, (int) $perPage);
$page = max(1, (int) $page);
$totalPages = (int) ceil(((int) $total) / $perPage);
$statusColor = static fn(string $s): string => $s === 'published' ? 'success' : 'secondary';
?>
<section class="products-index">
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <h2 class="h5 mb-0">Products <span class="text-muted fs-6">(<?= e((string) $total) ?>)</span></h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(base_url('/admin/products/create')) ?>" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;">
                <i class="bi bi-plus-lg"></i> Add Product
            </a>
            <a href="<?= e(base_url('/admin/products/export')) ?>" class="btn btn-outline-secondary">
                <i class="bi bi-download"></i> Export CSV
            </a>
        </div>
    </div>

    <div class="card-box p-3 mb-3">
        <div class="row g-3">
            <div class="col-md-6">
                <form method="get" action="<?= e(base_url('/admin/products')) ?>" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control" placeholder="Search name or SKU…" value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
                </form>
            </div>
            <div class="col-md-6">
                <form method="post" enctype="multipart/form-data" action="<?= e(base_url('/admin/products/import')) ?>" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <input type="file" name="csv" accept=".csv" class="form-control" required>
                    <button type="submit" class="btn btn-outline-secondary text-nowrap"><i class="bi bi-upload"></i> Import CSV</button>
                </form>
            </div>
        </div>
    </div>

    <div class="card-box p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:64px;">Image</th>
                        <th>Name / SKU</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No products found.</td></tr>
                <?php else: foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <img src="<?= e(upload_url((string) ($p['thumbnail'] ?? ''))) ?>" alt="<?= e($p['name']) ?>"
                                 style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($p['name']) ?></div>
                            <div class="text-muted small"><?= e($p['sku']) ?></div>
                        </td>
                        <td>
                            <?php if (!empty($p['sale_price']) && (float) $p['sale_price'] > 0): ?>
                                <span class="fw-semibold text-danger"><?= e(money($p['sale_price'])) ?></span>
                                <del class="text-muted small d-block"><?= e(money($p['base_price'])) ?></del>
                            <?php else: ?>
                                <span class="fw-semibold"><?= e(money($p['base_price'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= ((int) $p['stock'] <= 5) ? 'text-danger fw-semibold' : '' ?>"><?= e((string) $p['stock']) ?></td>
                        <td><span class="badge badge-status bg-<?= e($statusColor((string) $p['status'])) ?>"><?= e($p['status']) ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(base_url('/admin/products/' . $p['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(base_url('/admin/products/' . $p['id'] . '/delete')) ?>" class="d-inline"
                                  onsubmit="return confirm('Delete this product?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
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
                    $qs = http_build_query(array_filter(['q' => $search, 'page' => $i], static fn($v) => $v !== '' && $v !== null));
                ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('/admin/products?' . $qs)) ?>"><?= e((string) $i) ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</section>
