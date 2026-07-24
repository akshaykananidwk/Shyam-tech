<?php
/**
 * Categories management.
 * @var array $tree @var array $flat
 */
$renderTree = static function (array $nodes, int $depth) use (&$renderTree, $flat): string {
    $html = '';
    foreach ($nodes as $node) {
        $id = (int) $node['id'];
        $indent = $depth * 20;
        $collapseId = 'editCat' . $id;
        $html .= '<div class="cat-row d-flex align-items-center justify-content-between py-2 border-bottom" style="padding-left:' . $indent . 'px;">';
        $html .= '<div>';
        if (!empty($node['icon'])) {
            $html .= '<i class="' . e((string) $node['icon']) . ' me-1"></i>';
        }
        $html .= '<span class="fw-semibold">' . e($node['name']) . '</span>';
        $html .= '</div>';
        $html .= '<div class="d-flex gap-1">';
        // Edit toggle
        $html .= '<button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '"><i class="bi bi-pencil"></i></button>';
        // Delete
        $html .= '<form method="post" action="' . e(base_url('/admin/categories/' . $id . '/delete')) . '" onsubmit="return confirm(\'Delete this category?\');">';
        $html .= csrf_field();
        $html .= '<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>';
        $html .= '</form>';
        $html .= '</div>';
        $html .= '</div>';

        // Inline edit form (collapsed)
        $html .= '<div class="collapse" id="' . $collapseId . '"><div class="card card-body border-0 bg-light my-1" style="margin-left:' . $indent . 'px;">';
        $html .= '<form method="post" action="' . e(base_url('/admin/categories/' . $id . '/update')) . '">';
        $html .= csrf_field();
        $html .= '<div class="row g-2">';
        $html .= '<div class="col-md-6"><label class="form-label small mb-0">Parent</label><select name="parent_id" class="form-select form-select-sm">';
        $html .= '<option value="">— none —</option>';
        foreach ($flat as $c) {
            if ((int) $c['id'] === $id) { continue; }
            $sel = ((int) ($node['parent_id'] ?? 0) === (int) $c['id']) ? ' selected' : '';
            $html .= '<option value="' . e((string) $c['id']) . '"' . $sel . '>' . e($c['name']) . '</option>';
        }
        $html .= '</select></div>';
        $html .= '<div class="col-md-6"><label class="form-label small mb-0">Name</label><input type="text" name="name" class="form-control form-control-sm" value="' . e((string) $node['name']) . '"></div>';
        $html .= '<div class="col-md-6"><label class="form-label small mb-0">Slug</label><input type="text" name="slug" class="form-control form-control-sm" value="' . e((string) ($node['slug'] ?? '')) . '"></div>';
        $html .= '<div class="col-md-6"><label class="form-label small mb-0">Icon</label><input type="text" name="icon" class="form-control form-control-sm" value="' . e((string) ($node['icon'] ?? '')) . '"></div>';
        $html .= '<div class="col-md-6"><label class="form-label small mb-0">Sort Order</label><input type="number" name="sort_order" class="form-control form-control-sm" value="' . e((string) ($node['sort_order'] ?? 0)) . '"></div>';
        $html .= '<div class="col-md-6 d-flex align-items-end gap-3">';
        $html .= '<div class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1"' . (!empty($node['is_active']) ? ' checked' : '') . '><label class="form-check-label small">Active</label></div>';
        $html .= '<div class="form-check"><input type="checkbox" class="form-check-input" name="show_in_menu" value="1"' . (!empty($node['show_in_menu']) ? ' checked' : '') . '><label class="form-check-label small">In menu</label></div>';
        $html .= '</div>';
        $html .= '<div class="col-12"><button type="submit" class="btn btn-sm btn-primary" style="background:#4361ee;border-color:#4361ee;">Save</button></div>';
        $html .= '</div></form>';
        $html .= '</div></div>';

        if (!empty($node['children'])) {
            $html .= $renderTree($node['children'], $depth + 1);
        }
    }
    return $html;
};
?>
<section class="categories-index">
    <h2 class="h5 mb-3">Categories</h2>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card-box p-3">
                <h3 class="h6 mb-3">Add category</h3>
                <form method="post" action="<?= e(base_url('/admin/categories/store')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Parent</label>
                        <select name="parent_id" class="form-select">
                            <option value="">— none —</option>
                            <?php foreach ($flat as $c): ?>
                                <option value="<?= e((string) $c['id']) ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="<?= e(old('name')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug <span class="text-muted small">(optional)</span></label>
                        <input type="text" name="slug" class="form-control" value="<?= e(old('slug')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icon <span class="text-muted small">(e.g. bi bi-key)</span></label>
                        <input type="text" name="icon" class="form-control" value="<?= e(old('icon')) ?>" placeholder="bi bi-key">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="<?= e(old('sort_order', '0')) ?>">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" name="is_active" value="1" id="cat_active" checked>
                        <label class="form-check-label" for="cat_active">Active</label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="show_in_menu" value="1" id="cat_menu" checked>
                        <label class="form-check-label" for="cat_menu">Show in menu</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" style="background:#4361ee;border-color:#4361ee;">Add</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card-box p-3">
                <h3 class="h6 mb-3">Category tree</h3>
                <?php if (empty($tree)): ?>
                    <p class="text-muted small mb-0">No categories yet.</p>
                <?php else: ?>
                    <?= $renderTree($tree, 0) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
