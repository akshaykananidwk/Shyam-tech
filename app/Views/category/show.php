<?php
/**
 * Category / search results listing.
 * @var array $category
 * @var array $children
 * @var array $products
 * @var int $total
 * @var int $page
 * @var int $perPage
 * @var array $filters
 * @var array $facets
 * @var array $brands
 * @var bool $searchMode
 */
$searchMode = $searchMode ?? false;
$filters = $filters ?? [];
$facets = $facets ?? [];
$brands = $brands ?? [];
$children = $children ?? [];
$products = $products ?? [];
$perPage = max(1, (int) ($perPage ?? 12));
$page = max(1, (int) ($page ?? 1));
$total = (int) ($total ?? 0);
$pages = (int) ceil($total / $perPage);
$formAction = $searchMode ? base_url('/search') : base_url('/category/' . ($category['slug'] ?? ''));

// Build a query string (excluding page) to preserve filters in pagination links.
$qs = [];
if ($searchMode && !empty($filters['search'])) { $qs['q'] = $filters['search']; }
foreach (['brand_id', 'min_price', 'max_price', 'size', 'color', 'material', 'min_rating', 'sort'] as $fk) {
    if (isset($filters[$fk]) && $filters[$fk] !== '' && $filters[$fk] !== null) { $qs[$fk] = $filters[$fk]; }
}
$fv = function (string $key, $default = '') use ($filters) {
    return isset($filters[$key]) && $filters[$key] !== null ? $filters[$key] : $default;
};
?>
<section class="container my-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(base_url('/')) ?>">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($category['name'] ?? 'Products') ?></li>
        </ol>
    </nav>

    <h1 class="section-title"><?= e($category['name'] ?? 'Products') ?></h1>
    <?php if (!empty($category['description'])): ?>
        <p class="text-muted"><?= e($category['description']) ?></p>
    <?php endif; ?>

    <?php if (!empty($children)): ?>
        <div class="mb-3 d-flex flex-wrap gap-2">
            <?php foreach ($children as $ch): ?>
                <a class="btn btn-sm btn-outline-secondary rounded-pill" href="<?= e(base_url('/category/' . ($ch['slug'] ?? ''))) ?>"><?= e($ch['name'] ?? '') ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <aside class="col-lg-3">
            <form method="get" action="<?= e($formAction) ?>" class="filter-form card p-3">
                <?php if ($searchMode): ?>
                    <input type="hidden" name="q" value="<?= e($fv('search')) ?>">
                <?php endif; ?>

                <h6 class="fw-bold">Price</h6>
                <div class="row g-2 mb-3">
                    <div class="col-6"><input type="number" min="0" step="1" class="form-control form-control-sm" name="min_price" placeholder="Min" value="<?= e($fv('min_price')) ?>"></div>
                    <div class="col-6"><input type="number" min="0" step="1" class="form-control form-control-sm" name="max_price" placeholder="Max" value="<?= e($fv('max_price')) ?>"></div>
                </div>

                <?php foreach (['size' => 'Size', 'color' => 'Color', 'material' => 'Material'] as $fkey => $flabel): ?>
                    <?php if (!empty($facets[$fkey])): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold mb-1"><?= e($flabel) ?></label>
                            <select name="<?= e($fkey) ?>" class="form-select form-select-sm">
                                <option value="">Any <?= e($flabel) ?></option>
                                <?php foreach ($facets[$fkey] as $opt): ?>
                                    <option value="<?= e($opt) ?>"<?= (string) $fv($fkey) === (string) $opt ? ' selected' : '' ?>><?= e($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if (!empty($brands)): ?>
                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1">Brand</label>
                        <select name="brand_id" class="form-select form-select-sm">
                            <option value="">All Brands</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int) ($b['id'] ?? 0) ?>"<?= (string) $fv('brand_id') === (string) ($b['id'] ?? '') ? ' selected' : '' ?>><?= e($b['name'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label fw-bold mb-1">Rating</label>
                    <select name="min_rating" class="form-select form-select-sm">
                        <option value="">Any Rating</option>
                        <?php foreach ([4 => '4 stars & up', 3 => '3 stars & up', 2 => '2 stars & up'] as $rv => $rl): ?>
                            <option value="<?= (int) $rv ?>"<?= (string) $fv('min_rating') === (string) $rv ? ' selected' : '' ?>><?= e($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold mb-1">Sort by</label>
                    <select name="sort" class="form-select form-select-sm">
                        <?php
                        $sortOpts = ['' => 'Relevance', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low', 'name_asc' => 'Name: A to Z', 'popular' => 'Most Popular'];
                        foreach ($sortOpts as $sv => $sl): ?>
                            <option value="<?= e($sv) ?>"<?= (string) $fv('sort') === (string) $sv ? ' selected' : '' ?>><?= e($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-sm w-100">Apply Filters</button>
                <a href="<?= e($formAction) ?>" class="btn btn-link btn-sm w-100">Clear</a>
            </form>
        </aside>

        <div class="col-lg-9">
            <p class="text-muted small mb-3"><?= (int) $total ?> product<?= $total === 1 ? '' : 's' ?> found</p>
            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-search display-4 text-muted"></i>
                    <p class="mt-3 text-muted">No products found. Try adjusting your filters.</p>
                    <a href="<?= e(base_url('/')) ?>" class="btn btn-outline-primary btn-sm">Continue shopping</a>
                </div>
            <?php else: ?>
                <div class="row row-cols-2 row-cols-md-3 g-3">
                    <?php foreach ($products as $p): ?>
                        <div class="col">
                            <div class="product-card h-100">
                                <a href="<?= e(base_url('/product/' . ($p['slug'] ?? ''))) ?>" class="product-thumb-link">
                                    <img class="product-thumb" src="<?= e(upload_url($p['thumbnail'] ?? '')) ?>" alt="<?= e($p['name'] ?? '') ?>" loading="lazy">
                                </a>
                                <button type="button" class="btn btn-sm btn-light wishlist-btn" data-wishlist="<?= (int) ($p['id'] ?? 0) ?>" title="Add to wishlist"><i class="bi bi-heart"></i></button>
                                <div class="product-card-body">
                                    <h3 class="product-title"><a href="<?= e(base_url('/product/' . ($p['slug'] ?? ''))) ?>"><?= e($p['name'] ?? '') ?></a></h3>
                                    <div class="product-price">
                                        <?php if (!empty($p['sale_price'])): ?>
                                            <span class="price-sale"><?= e(money($p['sale_price'])) ?></span>
                                            <span class="price-base text-muted text-decoration-line-through"><?= e(money($p['base_price'] ?? 0)) ?></span>
                                        <?php else: ?>
                                            <span class="price-sale"><?= e(money($p['base_price'] ?? 0)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (isset($p['avg_rating']) && $p['avg_rating']): ?>
                                        <div class="product-rating small text-warning">
                                            <?php $r = (int) round((float) $p['avg_rating']); for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="bi bi-star<?= $i <= $r ? '-fill' : '' ?>"></i>
                                            <?php endfor; ?>
                                            <span class="text-muted">(<?= (int) ($p['review_count'] ?? 0) ?>)</span>
                                        </div>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-primary w-100 mt-2" data-quick-add="<?= (int) ($p['id'] ?? 0) ?>"><i class="bi bi-cart-plus"></i> Add</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="mt-4" aria-label="Product pages">
                        <ul class="pagination justify-content-center">
                            <?php
                            $mk = function (int $pg) use ($qs, $formAction) {
                                $q = $qs; $q['page'] = $pg;
                                return $formAction . '?' . http_build_query($q);
                            };
                            ?>
                            <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= e($mk(max(1, $page - 1))) ?>">Prev</a></li>
                            <?php for ($pg = 1; $pg <= $pages; $pg++): ?>
                                <li class="page-item<?= $pg === $page ? ' active' : '' ?>"><a class="page-link" href="<?= e($mk($pg)) ?>"><?= (int) $pg ?></a></li>
                            <?php endfor; ?>
                            <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>"><a class="page-link" href="<?= e($mk(min($pages, $page + 1))) ?>">Next</a></li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
