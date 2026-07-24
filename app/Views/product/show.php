<?php
/**
 * Product detail page.
 * @var array $product
 * @var array $images
 * @var array $variants
 * @var array $category
 * @var array $related
 * @var array $reviews
 * @var array $reviewSummary
 * @var array|null $customization
 */
$images = $images ?? [];
$variants = $variants ?? [];
$related = $related ?? [];
$reviews = $reviews ?? [];
$reviewSummary = $reviewSummary ?? ['avg' => 0, 'count' => 0];
$avg = (float) ($reviewSummary['avg'] ?? 0);
$avgRounded = (int) round($avg);
$mainSrc = upload_url($images[0]['path'] ?? ($product['thumbnail'] ?? ''));

// Distinct non-empty attribute values across variants.
$attrDefs = ['size' => 'Size', 'color' => 'Color', 'material' => 'Material', 'design' => 'Design'];
$attrValues = [];
foreach ($attrDefs as $ak => $al) {
    $vals = [];
    foreach ($variants as $v) {
        $val = trim((string) ($v[$ak] ?? ''));
        if ($val !== '' && !in_array($val, $vals, true)) { $vals[] = $val; }
    }
    if (!empty($vals)) { $attrValues[$ak] = $vals; }
}
$productName = (string) ($product['name'] ?? '');
$productUrl = base_url('/product/' . ($product['slug'] ?? ''));
$waNumber = (string) setting('whatsapp_number', '');
$waText = rawurlencode("I'd like to order: " . $productName . ' - ' . $productUrl);
?>
<section class="container my-4 product-detail">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(base_url('/')) ?>">Home</a></li>
            <?php if (!empty($category)): ?>
                <li class="breadcrumb-item"><a href="<?= e(base_url('/category/' . ($category['slug'] ?? ''))) ?>"><?= e($category['name'] ?? '') ?></a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?= e($productName) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="gallery-main">
                <img src="<?= e($mainSrc) ?>" alt="<?= e($productName) ?>">
            </div>
            <?php if (!empty($images)): ?>
                <div class="gallery-thumbs d-flex flex-wrap gap-2 mt-2">
                    <?php foreach ($images as $idx => $img): ?>
                        <img class="<?= $idx === 0 ? 'active' : '' ?>" src="<?= e(upload_url($img['path'] ?? '')) ?>" data-full="<?= e(upload_url($img['path'] ?? '')) ?>" alt="<?= e($img['alt'] ?? $productName) ?>">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-6">
            <h1 class="product-detail-title"><?= e($productName) ?></h1>

            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="text-warning">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi bi-star<?= $i <= $avgRounded ? '-fill' : '' ?>"></i>
                    <?php endfor; ?>
                </span>
                <span class="text-muted small"><?= number_format($avg, 1) ?> (<?= (int) ($reviewSummary['count'] ?? 0) ?> reviews)</span>
            </div>

            <div class="product-detail-price mb-2">
                <?php if (!empty($product['sale_price'])): ?>
                    <span class="price-sale h4" id="priceDisplay"><?= e(money($product['sale_price'])) ?></span>
                    <span class="price-base text-muted text-decoration-line-through"><?= e(money($product['base_price'] ?? 0)) ?></span>
                <?php else: ?>
                    <span class="price-sale h4" id="priceDisplay"><?= e(money($product['base_price'] ?? 0)) ?></span>
                <?php endif; ?>
            </div>

            <?php if (!empty($product['wholesale_enabled'])): ?>
                <div class="alert alert-info py-2 small">
                    <i class="bi bi-tags"></i> Buy <?= (int) ($product['wholesale_min_qty'] ?? 0) ?>+ at <?= e(money($product['wholesale_price'] ?? 0)) ?> each
                </div>
            <?php endif; ?>

            <p class="stock-status small" id="stockStatus">
                <?php $stock = (int) ($product['stock'] ?? 0); ?>
                <?php if ($stock > 0): ?>
                    <span class="text-success"><i class="bi bi-check-circle"></i> In stock</span>
                <?php else: ?>
                    <span class="text-danger"><i class="bi bi-x-circle"></i> Out of stock</span>
                <?php endif; ?>
            </p>

            <?php if (!empty($product['short_description'])): ?>
                <p class="text-muted"><?= e($product['short_description']) ?></p>
            <?php endif; ?>

            <form data-add-to-cart method="post" action="<?= e(base_url('/cart/add')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) ($product['id'] ?? 0) ?>">
                <input type="hidden" name="variant_id" id="variantId" value="">

                <?php foreach ($attrValues as $ak => $vals): ?>
                    <div class="variant-group mb-3" data-attr="<?= e($ak) ?>">
                        <label class="form-label fw-bold mb-1"><?= e($attrDefs[$ak]) ?></label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($vals as $val): ?>
                                <span class="variant-option" data-attr="<?= e($ak) ?>" data-value="<?= e($val) ?>"><?= e($val) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($product['is_customizable']) && !empty($customization['fields'])): ?>
                    <div class="customization-fields border rounded p-3 mb-3">
                        <h6 class="fw-bold"><i class="bi bi-pencil-square"></i> Personalize</h6>
                        <?php foreach ($customization['fields'] as $field): ?>
                            <?php $fkey = (string) ($field['key'] ?? ''); $req = !empty($field['required']); ?>
                            <div class="mb-2">
                                <label class="form-label small mb-1"><?= e($field['label'] ?? $fkey) ?><?= $req ? ' *' : '' ?></label>
                                <?php if (($field['type'] ?? 'text') === 'image'): ?>
                                    <input type="file" class="form-control form-control-sm" name="custom_<?= e($fkey) ?>" accept="image/*"<?= $req ? ' required' : '' ?>>
                                <?php else: ?>
                                    <input type="text" class="form-control form-control-sm" name="custom_<?= e($fkey) ?>"<?= isset($field['max']) ? ' maxlength="' . (int) $field['max'] . '"' : '' ?><?= $req ? ' required' : '' ?>>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex align-items-end gap-2 mb-3">
                    <div>
                        <label class="form-label small mb-1">Qty</label>
                        <input type="number" class="form-control" name="qty" value="1" min="1" style="width:90px">
                    </div>
                    <button type="submit" class="btn btn-primary flex-grow-1" id="addToCartBtn"<?= $stock > 0 ? '' : ' disabled' ?>>
                        <i class="bi bi-cart-plus"></i> Add to Cart
                    </button>
                    <button type="button" class="btn btn-outline-danger" data-wishlist="<?= (int) ($product['id'] ?? 0) ?>" title="Add to wishlist"><i class="bi bi-heart"></i></button>
                </div>
            </form>

            <?php if ($waNumber !== ''): ?>
                <a class="btn btn-success w-100" target="_blank" rel="noopener" href="https://wa.me/<?= e($waNumber) ?>?text=<?= e($waText) ?>">
                    <i class="bi bi-whatsapp"></i> Order on WhatsApp
                </a>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function () {
        var variants = <?= json_encode(array_values($variants), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var attrs = <?= json_encode(array_keys($attrValues), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var currency = <?= json_encode((string) setting('currency_symbol', '₹')) ?>;
        var selected = {};
        var root = document.currentScript.closest('.product-detail') || document;
        var priceEl = document.getElementById('priceDisplay');
        var stockEl = document.getElementById('stockStatus');
        var btnEl = document.getElementById('addToCartBtn');
        var variantIdEl = document.getElementById('variantId');

        function fmt(n) {
            return currency + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function match() {
            if (attrs.some(function (a) { return !selected[a]; })) { return; }
            var found = variants.find(function (v) {
                return attrs.every(function (a) { return String(v[a] || '') === String(selected[a]); });
            });
            if (found) {
                variantIdEl.value = found.id;
                if (priceEl && found.price) { priceEl.textContent = fmt(found.price); }
                var stock = parseInt(found.stock, 10) || 0;
                if (stockEl) {
                    stockEl.innerHTML = stock > 0
                        ? '<span class="text-success"><i class="bi bi-check-circle"></i> In stock</span>'
                        : '<span class="text-danger"><i class="bi bi-x-circle"></i> Out of stock</span>';
                }
                if (btnEl) { btnEl.disabled = stock <= 0 || found.is_active === 0 || found.is_active === '0'; }
            } else {
                variantIdEl.value = '';
                if (btnEl) { btnEl.disabled = true; }
                if (stockEl) { stockEl.innerHTML = '<span class="text-danger">This combination is unavailable</span>'; }
            }
        }

        root.querySelectorAll('.variant-option').forEach(function (opt) {
            opt.addEventListener('click', function () {
                var attr = this.dataset.attr;
                root.querySelectorAll('.variant-option[data-attr="' + attr + '"]').forEach(function (o) { o.classList.remove('active'); });
                this.classList.add('active');
                selected[attr] = this.dataset.value;
                match();
            });
        });
    })();
    </script>

    <div class="product-description mt-5">
        <h2 class="section-title">Description</h2>
        <div class="description-body"><?= $product['description'] ?? '' ?></div>
    </div>

    <div class="product-reviews mt-5">
        <h2 class="section-title">Reviews</h2>
        <?php if (empty($reviews)): ?>
            <p class="text-muted">No reviews yet. Be the first to review this product.</p>
        <?php else: ?>
            <div class="review-list">
                <?php foreach ($reviews as $rev): ?>
                    <div class="review-item border-bottom py-3">
                        <div class="d-flex justify-content-between">
                            <strong><?= e($rev['author_name'] ?? 'Anonymous') ?></strong>
                            <span class="text-warning">
                                <?php $rr = (int) ($rev['rating'] ?? 0); for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= $i <= $rr ? '-fill' : '' ?>"></i>
                                <?php endfor; ?>
                            </span>
                        </div>
                        <?php if (!empty($rev['title'])): ?><div class="fw-bold small mt-1"><?= e($rev['title']) ?></div><?php endif; ?>
                        <?php if (!empty($rev['body'])): ?><p class="mb-1 small"><?= e($rev['body']) ?></p><?php endif; ?>
                        <?php if (!empty($rev['created_at'])): ?><span class="text-muted small"><?= e(date('M j, Y', strtotime((string) $rev['created_at']))) ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="review-form mt-4 col-lg-6">
            <h5>Write a Review</h5>
            <form method="post" action="<?= e(base_url('/product/' . ($product['slug'] ?? '') . '/review')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small">Your Name</label>
                    <input type="text" class="form-control" name="author_name" value="<?= e(old('author_name')) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Rating</label>
                    <select name="rating" class="form-select" required>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>"<?= (string) old('rating') === (string) $i ? ' selected' : '' ?>><?= $i ?> star<?= $i === 1 ? '' : 's' ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Title</label>
                    <input type="text" class="form-control" name="title" value="<?= e(old('title')) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Review</label>
                    <textarea class="form-control" name="body" rows="3"><?= e(old('body')) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </form>
        </div>
    </div>

    <?php if (!empty($related)): ?>
        <div class="related-products mt-5">
            <h2 class="section-title">Related Products</h2>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
                <?php foreach ($related as $p): ?>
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
                                <button type="button" class="btn btn-sm btn-primary w-100 mt-2" data-quick-add="<?= (int) ($p['id'] ?? 0) ?>"><i class="bi bi-cart-plus"></i> Add</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
