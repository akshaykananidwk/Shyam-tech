<?php
/**
 * Shipping label — standalone printable full HTML page.
 * @var array $order
 */
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Label — <?= e((string) $order['order_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6fb; padding: 24px; }
        .label-sheet { max-width: 520px; margin: 0 auto; background: #fff; border: 2px solid #131a2b; border-radius: 8px; padding: 24px; }
        .label-code { font-size: 1.9rem; font-weight: 800; letter-spacing: .04em; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .label-sheet { border: 2px solid #000; margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="label-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-3">
        <div class="h4 fw-bold mb-0"><?= e(setting('site_name', 'S.M.')) ?></div>
        <div class="text-end small text-muted">Shipping Label</div>
    </div>

    <div class="mb-3">
        <div class="text-muted small text-uppercase">To:</div>
        <div class="h5 fw-bold mb-1"><?= e((string) ($order['customer_name'] ?? '')) ?></div>
        <div class="mb-1">Phone: <?= e((string) ($order['customer_phone'] ?? '')) ?></div>
        <div><?= nl2br(e((string) ($order['shipping_address'] ?? ''))) ?></div>
    </div>

    <div class="border-top pt-3">
        <div class="text-muted small text-uppercase">Order Number</div>
        <div class="label-code"><?= e((string) ($order['order_number'] ?? '')) ?></div>
    </div>

    <div class="text-center mt-4 no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">
            Print Label
        </button>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
