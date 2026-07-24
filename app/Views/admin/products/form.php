<?php
/**
 * Product create / edit form.
 * @var array|null $product @var array $categories @var array $brands
 * @var array $variants @var array $images
 */
$product = $product ?? null;
$val = static fn(string $key, $default = '') => $product[$key] ?? $default;
$checked = static fn(string $key) => (!empty($product) && !empty($product[$key])) ? 'checked' : '';

/* Recursive flatten of category tree into indented <option>s. */
$renderOptions = static function (array $nodes, int $depth) use (&$renderOptions, $product): string {
    $html = '';
    $selected = (int) ($product['category_id'] ?? 0);
    foreach ($nodes as $node) {
        $indent = str_repeat('— ', $depth);
        $sel = ((int) $node['id'] === $selected) ? ' selected' : '';
        $html .= '<option value="' . e((string) $node['id']) . '"' . $sel . '>'
            . e($indent) . e($node['name']) . '</option>';
        if (!empty($node['children'])) {
            $html .= $renderOptions($node['children'], $depth + 1);
        }
    }
    return $html;
};

$action = $product
    ? base_url('/admin/products/' . $product['id'] . '/update')
    : base_url('/admin/products/store');
?>
<section class="product-form">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h5 mb-0"><?= $product ? 'Edit Product' : 'Add Product' ?></h2>
        <a href="<?= e(base_url('/admin/products')) ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <form method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">Basic Details</h3>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" value="<?= e($val('name')) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SKU</label>
                            <input type="text" name="sku" class="form-control" value="<?= e($val('sku')) ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Slug <span class="text-muted small">(optional)</span></label>
                            <input type="text" name="slug" class="form-control" value="<?= e($val('slug')) ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Short Description</label>
                            <input type="text" name="short_description" class="form-control" value="<?= e($val('short_description')) ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Description <span class="text-muted small">(HTML allowed)</span></label>
                            <textarea name="description" class="form-control" rows="6"><?= e($val('description')) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">Pricing</h3>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Base Price</label>
                            <input type="number" step="0.01" name="base_price" class="form-control" value="<?= e($val('base_price')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sale Price</label>
                            <input type="number" step="0.01" name="sale_price" class="form-control" value="<?= e($val('sale_price')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tax %</label>
                            <input type="number" step="0.01" name="tax_percent" class="form-control" value="<?= e($val('tax_percent')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">HSN Code</label>
                            <input type="text" name="hsn_code" class="form-control" value="<?= e($val('hsn_code')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Stock</label>
                            <input type="number" name="stock" class="form-control" value="<?= e($val('stock', '0')) ?>">
                        </div>
                    </div>
                </div>

                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">Deal &amp; Wholesale</h3>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Deal Price</label>
                            <input type="number" step="0.01" name="deal_price" class="form-control" value="<?= e($val('deal_price')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Deal Ends At</label>
                            <input type="datetime-local" name="deal_ends_at" class="form-control"
                                   value="<?= e($val('deal_ends_at') ? date('Y-m-d\TH:i', strtotime((string) $val('deal_ends_at'))) : '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">WS Min Qty</label>
                            <input type="number" name="wholesale_min_qty" class="form-control" value="<?= e($val('wholesale_min_qty')) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">WS Price</label>
                            <input type="number" step="0.01" name="wholesale_price" class="form-control" value="<?= e($val('wholesale_price')) ?>">
                        </div>
                    </div>
                </div>

                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">Customization</h3>
                    <label class="form-label">Customization Config <span class="text-muted small">(JSON)</span></label>
                    <textarea name="customization_config" class="form-control" rows="5"
                              placeholder='{"fields":[{"key":"name","label":"Name","type":"text","max":18,"required":false}]}'><?= e($val('customization_config')) ?></textarea>
                </div>

                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">SEO</h3>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Meta Title</label>
                            <input type="text" name="meta_title" class="form-control" value="<?= e($val('meta_title')) ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Meta Description</label>
                            <textarea name="meta_description" class="form-control" rows="2"><?= e($val('meta_description')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">Organization</h3>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">— none —</option>
                            <?= $renderOptions($categories, 0) ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Brand <span class="text-muted small">(optional)</span></label>
                        <select name="brand_id" class="form-select">
                            <option value="">— none —</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= e((string) $b['id']) ?>" <?= ((int) ($product['brand_id'] ?? 0) === (int) $b['id']) ? 'selected' : '' ?>>
                                    <?= e($b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (['draft' => 'Draft', 'published' => 'Published'] as $sv => $sl): ?>
                                <option value="<?= e($sv) ?>" <?= ((string) $val('status', 'draft') === $sv) ? 'selected' : '' ?>><?= e($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="card-box p-3 mb-3">
                    <h3 class="h6 mb-3">Flags</h3>
                    <?php
                    $flags = [
                        'is_customizable' => 'Customizable',
                        'is_featured' => 'Featured',
                        'is_new' => 'New Arrival',
                        'is_best_seller' => 'Best Seller',
                        'is_deal' => 'Deal',
                        'wholesale_enabled' => 'Wholesale Enabled',
                    ];
                    foreach ($flags as $fk => $fl): ?>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="<?= e($fk) ?>" value="1" id="flag_<?= e($fk) ?>" <?= $checked($fk) ?>>
                            <label class="form-check-label" for="flag_<?= e($fk) ?>"><?= e($fl) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="btn btn-primary w-100" style="background:#4361ee;border-color:#4361ee;">
                    <i class="bi bi-save"></i> Save Product
                </button>
            </div>
        </div>
    </form>

    <?php if ($product): ?>
        <div class="row g-3 mt-1">
            <div class="col-lg-6">
                <div class="card-box p-3">
                    <h3 class="h6 mb-3">Images</h3>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <?php if (empty($images)): ?>
                            <p class="text-muted small mb-0">No images yet.</p>
                        <?php else: foreach ($images as $img): ?>
                            <div class="text-center">
                                <img src="<?= e(upload_url((string) $img['path'])) ?>" alt="<?= e((string) ($img['alt'] ?? '')) ?>"
                                     style="width:90px;height:90px;object-fit:cover;border-radius:10px;border:1px solid #e8ecf3;">
                                <form method="post" action="<?= e(base_url('/admin/products/images/' . $img['id'] . '/delete')) ?>" class="mt-1"
                                      onsubmit="return confirm('Delete this image?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <form method="post" enctype="multipart/form-data" action="<?= e(base_url('/admin/products/' . $product['id'] . '/images')) ?>" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <input type="file" name="image" accept="image/*" class="form-control" required>
                        <button type="submit" class="btn btn-outline-primary text-nowrap"><i class="bi bi-upload"></i> Upload</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card-box p-3">
                    <h3 class="h6 mb-3">Variants</h3>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>SKU</th><th>Size</th><th>Color</th><th>Price</th><th>Stock</th><th>Active</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php if (empty($variants)): ?>
                                <tr><td colspan="7" class="text-muted text-center">No variants.</td></tr>
                            <?php else: foreach ($variants as $v): ?>
                                <tr>
                                    <td><?= e((string) ($v['sku'] ?? '')) ?></td>
                                    <td><?= e((string) ($v['size'] ?? '')) ?></td>
                                    <td><?= e((string) ($v['color'] ?? '')) ?></td>
                                    <td><?= e(money($v['price'] ?? 0)) ?></td>
                                    <td><?= e((string) ($v['stock'] ?? 0)) ?></td>
                                    <td>
                                        <?php if (!empty($v['is_active'])): ?>
                                            <span class="badge bg-success">Yes</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= e(base_url('/admin/products/variants/' . $v['id'] . '/delete')) ?>"
                                              onsubmit="return confirm('Delete this variant?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <form method="post" action="<?= e(base_url('/admin/products/' . $product['id'] . '/variants')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="variant_id" value="">
                        <div class="row g-2">
                            <div class="col-6"><input type="text" name="sku" class="form-control form-control-sm" placeholder="SKU"></div>
                            <div class="col-6"><input type="text" name="size" class="form-control form-control-sm" placeholder="Size"></div>
                            <div class="col-6"><input type="text" name="color" class="form-control form-control-sm" placeholder="Color"></div>
                            <div class="col-6"><input type="text" name="material" class="form-control form-control-sm" placeholder="Material"></div>
                            <div class="col-6"><input type="text" name="design" class="form-control form-control-sm" placeholder="Design"></div>
                            <div class="col-6"><input type="number" step="0.01" name="price" class="form-control form-control-sm" placeholder="Price"></div>
                            <div class="col-6"><input type="number" name="stock" class="form-control form-control-sm" placeholder="Stock"></div>
                            <div class="col-6 d-flex align-items-center">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input" name="is_active" value="1" id="variant_active" checked>
                                    <label class="form-check-label" for="variant_active">Active</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-plus-lg"></i> Add variant</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
