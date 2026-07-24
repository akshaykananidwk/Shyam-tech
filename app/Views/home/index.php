<?php
/**
 * Home / landing page.
 * @var array $sliders
 * @var array $categories
 * @var array $featured
 * @var array $newArrivals
 * @var array $bestSellers
 * @var array $deals
 */
$renderCard = function (array $p): void { ?>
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
<?php };
?>
<section class="home-hero">
    <?php if (!empty($sliders)): ?>
        <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <?php foreach ($sliders as $i => $s): ?>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= (int) $i ?>"<?= $i === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Slide <?= (int) $i + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($sliders as $i => $s): ?>
                    <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
                        <div class="hero-slide"<?= !empty($s['image']) ? ' style="background-image:url(' . e(upload_url($s['image'])) . ')"' : '' ?>>
                            <div class="container hero-slide-content">
                                <?php if (!empty($s['title'])): ?><h2 class="hero-title"><?= e($s['title']) ?></h2><?php endif; ?>
                                <?php if (!empty($s['subtitle'])): ?><p class="hero-subtitle"><?= e($s['subtitle']) ?></p><?php endif; ?>
                                <?php if (!empty($s['link'])): ?><a class="btn btn-primary btn-lg" href="<?= e($s['link']) ?>">Shop Now</a><?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($sliders) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($categories)): ?>
<section class="container my-5">
    <h2 class="section-title">Shop by Category</h2>
    <div class="cat-grid row row-cols-3 row-cols-md-6 g-3">
        <?php foreach ($categories as $c): ?>
            <div class="col">
                <a class="cat-grid-item text-center d-block text-decoration-none" href="<?= e(base_url('/category/' . ($c['slug'] ?? ''))) ?>">
                    <span class="icon-wrap">
                        <?php if (!empty($c['image'])): ?>
                            <img src="<?= e(upload_url($c['image'])) ?>" alt="<?= e($c['name'] ?? '') ?>">
                        <?php else: ?>
                            <i class="<?= e($c['icon'] ?: 'bi bi-grid') ?>"></i>
                        <?php endif; ?>
                    </span>
                    <span class="cat-label d-block"><?= e($c['name'] ?? '') ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($deals)): ?>
<section class="container my-5">
    <h2 class="section-title">Deal of the Day</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($deals as $p): ?>
            <?php $renderCard($p); ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($featured)): ?>
<section class="container my-5">
    <h2 class="section-title">Featured</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($featured as $p): $renderCard($p); endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($newArrivals)): ?>
<section class="container my-5">
    <h2 class="section-title">New Arrivals</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($newArrivals as $p): $renderCard($p); endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($bestSellers)): ?>
<section class="container my-5">
    <h2 class="section-title">Best Sellers</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($bestSellers as $p): $renderCard($p); endforeach; ?>
    </div>
</section>
<?php endif; ?>
