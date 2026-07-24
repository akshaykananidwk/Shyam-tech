<?php
/** Standalone maintenance page (503 already set by caller). */
$siteName = (string) setting('site_name', 'S.M.');
$message = (string) setting('maintenance_message', "We're performing scheduled maintenance and will be back shortly.");
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>We'll be back soon &middot; <?= e($siteName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{--sm-primary:#e63946;--sm-dark:#1d3557;}.brand{font-size:2rem;font-weight:800;color:#1d3557;}</style>
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background:#f8f9fa;">
    <div class="text-center p-4" style="max-width:520px;">
        <div style="font-size:4rem;color:#e63946;"><i class="bi bi-tools"></i>🛠️</div>
        <div class="brand mt-2"><?= e($siteName) ?></div>
        <h1 class="h3 mt-3" style="color:#1d3557;">We'll be back soon</h1>
        <p class="text-muted"><?= e($message) ?></p>
    </div>
</body>
</html>
