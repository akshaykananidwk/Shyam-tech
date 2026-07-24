<?php
/**
 * Admin — Banners.
 * @var array $banners Rows: id,title,subtitle,image,link,position,sort_order,is_active
 */
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-box p-3">
            <h2 class="h6 mb-3"><i class="bi bi-images"></i> Add banner</h2>
            <form method="post" enctype="multipart/form-data" action="<?= e(base_url('/admin/banners/store')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" value="<?= e(old('title')) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Subtitle</label>
                    <input type="text" name="subtitle" class="form-control" value="<?= e(old('subtitle')) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Link</label>
                    <input type="text" name="link" class="form-control" value="<?= e(old('link')) ?>" placeholder="/products">
                </div>
                <div class="mb-2">
                    <label class="form-label">Position</label>
                    <select name="position" class="form-select">
                        <option value="home_slider" <?= old('position') === 'promo' ? '' : 'selected' ?>>Home slider</option>
                        <option value="promo" <?= old('position') === 'promo' ? 'selected' : '' ?>>Promo</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Sort order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= e(old('sort_order', '0')) ?>">
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="bannerActive" name="is_active" value="1" checked>
                    <label class="form-check-label" for="bannerActive">Active</label>
                </div>
                <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;">Add banner</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-box p-3">
            <h2 class="h6 mb-3">Existing banners</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th style="width:120px;">Image</th>
                            <th>Title</th>
                            <th>Position</th>
                            <th>Sort</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($banners)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No banners yet.</td></tr>
                        <?php else: foreach ($banners as $b): ?>
                            <tr>
                                <td>
                                    <img src="<?= e(upload_url($b['image'] ?? '')) ?>" alt="<?= e($b['title']) ?>" style="width:100px;height:56px;object-fit:cover;border-radius:8px;">
                                </td>
                                <td>
                                    <strong><?= e($b['title']) ?></strong>
                                    <?php if (!empty($b['subtitle'])): ?>
                                        <div class="text-muted small"><?= e($b['subtitle']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-dark"><?= e($b['position']) ?></span></td>
                                <td><?= e((string) ($b['sort_order'] ?? 0)) ?></td>
                                <td>
                                    <?php if (!empty($b['is_active'])): ?>
                                        <span class="badge-status badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge-status badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="<?= e(base_url('/admin/banners/' . $b['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this banner?');">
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
    </div>
</div>
