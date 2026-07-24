<?php /** @var int $demoProducts @var int $totalProducts @var bool $gdAvailable */ ?>
<div class="row g-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">Demo products loaded</div>
            <div class="stat-value"><?= (int) $demoProducts ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">Total products</div>
            <div class="stat-value"><?= (int) $totalProducts ?></div>
        </div>
    </div>
</div>

<div class="card-box p-4 mt-3">
    <h5 class="fw-bold mb-2"><i class="bi bi-magic"></i> One-Click Demo Catalogue</h5>
    <p class="text-muted mb-3">
        This loads <strong>130 ready-made products</strong> across every category
        (Keychains, T-Shirts, Shoes) — each with variants (size / colour / material),
        prices, sale &amp; wholesale pricing, stock, deals, and customer reviews. A
        clean product <strong>image is generated on the server for every product</strong>,
        so nothing external is needed and it works fully offline. Use it to showcase
        the whole store, then clear it whenever you like.
    </p>

    <ul class="small text-muted">
        <li>Re-running <em>Load Demo Catalogue</em> first removes the previous demo set (SKUs starting <code>DEMO-</code>) so counts never double up.</li>
        <li>Your own (non-demo) products are never touched.</li>
        <li>Images are saved under <code>public/uploads/products/demo/</code>.</li>
    </ul>

    <?php if (!$gdAvailable): ?>
        <div class="alert alert-info small mb-3"><i class="bi bi-info-circle"></i>
            Images use lightweight SVG (no GD/photo library required), so this works on any host.</div>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 mt-2">
        <form method="post" action="<?= e(base_url('/admin/demo/seed')) ?>"
              onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='<span class=\'spinner-border spinner-border-sm\'></span> Loading… please wait';">
            <?= csrf_field() ?>
            <button class="btn btn-primary"><i class="bi bi-database-fill-add"></i> Load Demo Catalogue (130 products)</button>
        </form>

        <?php if ($demoProducts > 0): ?>
            <form method="post" action="<?= e(base_url('/admin/demo/clear')) ?>"
                  onsubmit="return confirm('Remove all demo products and their generated images?');">
                <?= csrf_field() ?>
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Clear Demo Data</button>
            </form>
        <?php endif; ?>

        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(base_url('/')) ?>"><i class="bi bi-shop"></i> View Store</a>
    </div>

    <p class="text-muted small mt-3 mb-0">Tip: loading may take 10–30 seconds as images are generated. Please don't close the tab until it finishes.</p>
</div>
