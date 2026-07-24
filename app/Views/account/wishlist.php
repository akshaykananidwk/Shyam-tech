<?php /** @var array $products */ ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h1 class="h4 fw-bold mb-0">My Wishlist</h1>
            <a href="<?= e(base_url('/account')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Account</a>
        </div>

        <?php if (empty($products)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center text-muted py-5">
                    <i class="bi bi-heart fs-1 d-block mb-3"></i>
                    <p class="mb-3">Your wishlist is empty.</p>
                    <a href="<?= e(base_url('/')) ?>" class="btn btn-primary">Explore products</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row row-cols-2 row-cols-md-4 g-3">
                <?php foreach ($products as $p): ?>
                    <div class="col">
                        <div class="card border-0 shadow-sm h-100 product-card">
                            <div class="position-relative">
                                <a href="<?= e(base_url('/product/' . ($p['slug'] ?? ''))) ?>">
                                    <img src="<?= e(upload_url($p['thumbnail'] ?? '')) ?>" alt="<?= e($p['name'] ?? '') ?>" class="card-img-top" style="aspect-ratio:1/1;object-fit:cover;">
                                </a>
                                <button type="button" class="btn btn-light btn-sm rounded-circle position-absolute top-0 end-0 m-2 text-danger" data-wishlist="<?= e($p['id'] ?? '') ?>" aria-label="Remove from wishlist" title="Remove from wishlist">
                                    <i class="bi bi-heart-fill"></i>
                                </button>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <a href="<?= e(base_url('/product/' . ($p['slug'] ?? ''))) ?>" class="text-decoration-none text-body">
                                    <h2 class="h6 mb-1 text-truncate" title="<?= e($p['name'] ?? '') ?>"><?= e($p['name'] ?? '') ?></h2>
                                </a>
                                <div class="fw-bold text-danger mb-2"><?= e(money($p['price'] ?? 0)) ?></div>
                                <button type="button" class="btn btn-primary btn-sm mt-auto" data-quick-add="<?= e($p['id'] ?? '') ?>">
                                    <i class="bi bi-cart-plus me-1"></i>Add to cart
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
