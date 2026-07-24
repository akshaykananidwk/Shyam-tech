<?php
/** Standalone 404 page. */
$siteName = (string) setting('site_name', 'S.M.');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found &middot; <?= e($siteName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{--sm-primary:#e63946;--sm-dark:#1d3557;}.err-code{font-size:6rem;font-weight:800;color:#e63946;line-height:1;}</style>
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background:#f8f9fa;">
    <div class="text-center p-4">
        <div class="err-code">404</div>
        <h1 class="h3 mt-2" style="color:#1d3557;">Page not found</h1>
        <p class="text-muted">Sorry, the page you were looking for doesn't exist or has moved.</p>
        <a href="<?= e(base_url('/')) ?>" class="btn btn-lg" style="background:#e63946;color:#fff;">Back to Home</a>
    </div>
</body>
</html>
