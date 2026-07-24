<?php
/**
 * Admin — Reviews.
 * @var array $pending  Rows: id,product_name,author_name,rating,title,body,created_at
 * @var array $approved Rows: id,product_name,author_name,rating,title,body,created_at
 */
$stars = static function (int $rating): string {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $i <= $rating
            ? '<i class="bi bi-star-fill text-warning"></i>'
            : '<i class="bi bi-star text-muted"></i>';
    }
    return $out;
};
?>
<div class="card-box p-3 mb-3">
    <h2 class="h6 mb-3"><i class="bi bi-hourglass-split"></i> Pending approval <span class="text-muted small">(<?= e((string) count($pending)) ?>)</span></h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Author</th>
                    <th>Rating</th>
                    <th>Review</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No pending reviews.</td></tr>
                <?php else: foreach ($pending as $r): ?>
                    <tr>
                        <td><?= e($r['product_name']) ?></td>
                        <td><?= e($r['author_name']) ?></td>
                        <td><?= $stars((int) $r['rating']) ?></td>
                        <td>
                            <?php if (!empty($r['title'])): ?><strong><?= e($r['title']) ?></strong><br><?php endif; ?>
                            <span class="small text-muted"><?= e($r['body']) ?></span>
                        </td>
                        <td class="small text-muted"><?= e($r['created_at'] ? substr((string) $r['created_at'], 0, 10) : '—') ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <form method="post" action="<?= e(base_url('/admin/reviews/' . $r['id'] . '/approve')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-check-lg"></i> Approve</button>
                                </form>
                                <form method="post" action="<?= e(base_url('/admin/reviews/' . $r['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this review?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-box p-3">
    <h2 class="h6 mb-3"><i class="bi bi-star-fill"></i> Approved reviews <span class="text-muted small">(<?= e((string) count($approved)) ?>)</span></h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Author</th>
                    <th>Rating</th>
                    <th>Review</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($approved)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No approved reviews.</td></tr>
                <?php else: foreach ($approved as $r): ?>
                    <tr>
                        <td><?= e($r['product_name']) ?></td>
                        <td><?= e($r['author_name']) ?></td>
                        <td><?= $stars((int) $r['rating']) ?></td>
                        <td>
                            <?php if (!empty($r['title'])): ?><strong><?= e($r['title']) ?></strong><br><?php endif; ?>
                            <span class="small text-muted"><?= e($r['body']) ?></span>
                        </td>
                        <td class="small text-muted"><?= e($r['created_at'] ? substr((string) $r['created_at'], 0, 10) : '—') ?></td>
                        <td class="text-end">
                            <form method="post" action="<?= e(base_url('/admin/reviews/' . $r['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this review?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
