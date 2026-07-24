<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;

final class ReportController extends Controller
{
    public function index(): string
    {
        [$from, $to] = $this->range();
        $db = Database::instance();

        $sales = $db->select(
            "SELECT DATE(created_at) AS d, COUNT(*) AS orders, COALESCE(SUM(grand_total),0) AS revenue,
                    COALESCE(SUM(tax_total),0) AS tax, COALESCE(SUM(discount),0) AS discount
             FROM orders WHERE status NOT IN ('cancelled','refunded') AND created_at BETWEEN ? AND ?
             GROUP BY DATE(created_at) ORDER BY d DESC",
            [$from, $to]
        );
        $products = $db->select(
            "SELECT oi.product_name, SUM(oi.qty) AS qty, SUM(oi.line_total) AS revenue
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.status NOT IN ('cancelled','refunded') AND o.created_at BETWEEN ? AND ?
             GROUP BY oi.product_id, oi.product_name ORDER BY qty DESC LIMIT 50",
            [$from, $to]
        );
        $stock = $db->select('SELECT name, sku, stock FROM products ORDER BY stock ASC LIMIT 50');

        return $this->adminView('admin/reports/index', [
            'title'    => 'Reports',
            'from'     => $from,
            'to'       => $to,
            'sales'    => $sales,
            'products' => $products,
            'stock'    => $stock,
            'totals'   => [
                'revenue'  => array_sum(array_map(static fn($r) => (float) $r['revenue'], $sales)),
                'orders'   => array_sum(array_map(static fn($r) => (int) $r['orders'], $sales)),
                'tax'      => array_sum(array_map(static fn($r) => (float) $r['tax'], $sales)),
                'discount' => array_sum(array_map(static fn($r) => (float) $r['discount'], $sales)),
            ],
        ]);
    }

    /** Export the selected report as a CSV (opens in Excel). */
    public function export(): string
    {
        [$from, $to] = $this->range();
        $type = $this->request->str('type') ?: 'sales';
        $db = Database::instance();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report_' . $type . '_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');

        if ($type === 'product') {
            fputcsv($out, ['Product', 'Qty Sold', 'Revenue']);
            $rows = $db->select(
                "SELECT oi.product_name, SUM(oi.qty) qty, SUM(oi.line_total) revenue
                 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE o.status NOT IN ('cancelled','refunded') AND o.created_at BETWEEN ? AND ?
                 GROUP BY oi.product_id, oi.product_name ORDER BY qty DESC",
                [$from, $to]
            );
            foreach ($rows as $r) {
                fputcsv($out, [$r['product_name'], $r['qty'], $r['revenue']]);
            }
        } elseif ($type === 'stock') {
            fputcsv($out, ['Product', 'SKU', 'Stock']);
            foreach ($db->select('SELECT name, sku, stock FROM products ORDER BY stock ASC') as $r) {
                fputcsv($out, [$r['name'], $r['sku'], $r['stock']]);
            }
        } elseif ($type === 'tax') {
            fputcsv($out, ['Date', 'Orders', 'Taxable Revenue', 'Tax Collected']);
            $rows = $db->select(
                "SELECT DATE(created_at) d, COUNT(*) orders, COALESCE(SUM(subtotal-discount),0) taxable, COALESCE(SUM(tax_total),0) tax
                 FROM orders WHERE status NOT IN ('cancelled','refunded') AND created_at BETWEEN ? AND ?
                 GROUP BY DATE(created_at) ORDER BY d",
                [$from, $to]
            );
            foreach ($rows as $r) {
                fputcsv($out, [$r['d'], $r['orders'], $r['taxable'], $r['tax']]);
            }
        } else {
            fputcsv($out, ['Date', 'Orders', 'Revenue', 'Tax', 'Discount']);
            $rows = $db->select(
                "SELECT DATE(created_at) d, COUNT(*) orders, COALESCE(SUM(grand_total),0) revenue, COALESCE(SUM(tax_total),0) tax, COALESCE(SUM(discount),0) discount
                 FROM orders WHERE status NOT IN ('cancelled','refunded') AND created_at BETWEEN ? AND ?
                 GROUP BY DATE(created_at) ORDER BY d",
                [$from, $to]
            );
            foreach ($rows as $r) {
                fputcsv($out, [$r['d'], $r['orders'], $r['revenue'], $r['tax'], $r['discount']]);
            }
        }
        fclose($out);
        exit;
    }

    /** @return array{0:string,1:string} */
    private function range(): array
    {
        $from = $this->request->str('from') ?: date('Y-m-01');
        $to = $this->request->str('to') ?: date('Y-m-d');
        return [$from . ' 00:00:00', $to . ' 23:59:59'];
    }
}
