<?php
/**
 * Static CMS page.
 * @var array $page
 */
?>
<section class="container my-4">
    <h1 class="section-title"><?= e($page['title'] ?? '') ?></h1>
    <div class="static-page-body">
        <?= $page['body'] ?? '' ?>
    </div>
</section>
