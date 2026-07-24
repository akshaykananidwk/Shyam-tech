<?php
/**
 * Admin — Customers.
 * @var array  $customers Rows: id,name,email,phone,is_active,created_at
 * @var int    $total
 * @var int    $page
 * @var int    $perPage
 * @var string $search
 */
$perPage = max(1, (int) ($perPage ?? 20));
$page = max(1, (int) ($page ?? 1));
$total = (int) ($total ?? 0);
$search = (string) ($search ?? '');
$totalPages = (int) ceil($total / $perPage);
?>
<div class="card-box p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
        <h2 class="h6 mb-0"><i class="bi bi-people"></i> Customers <span class="text-muted small">(<?= e((string) $total) ?>)</span></h2>
        <form method="get" action="<?= e(base_url('/admin/customers')) ?>" class="d-flex gap-2">
            <input type="search" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Search name, email, phone">
            <button type="submit" class="btn btn-sm btn-primary" style="background:#4361ee;border-color:#4361ee;"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Joined</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No customers found.</td></tr>
                <?php else: foreach ($customers as $cust): ?>
                    <tr>
                        <td><strong><?= e($cust['name']) ?></strong></td>
                        <td><?= e($cust['email']) ?></td>
                        <td><?= e($cust['phone'] ?? '—') ?></td>
                        <td class="small text-muted"><?= e($cust['created_at'] ? substr((string) $cust['created_at'], 0, 10) : '—') ?></td>
                        <td>
                            <?php if (!empty($cust['is_active'])): ?>
                                <span class="badge-status badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge-status badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('/admin/customers?q=' . urlencode($search) . '&page=' . $p)) ?>"><?= e((string) $p) ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
