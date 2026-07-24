<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Order;
use App\Models\Product;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $orderModel = new Order();
        $db = Database::instance();
        $todayStart = date('Y-m-d 00:00:00');
        $monthStart = date('Y-m-01 00:00:00');
        $now = date('Y-m-d 23:59:59');

        return $this->adminView('admin/dashboard/index', [
            'title'          => 'Dashboard',
            'todayRevenue'   => $orderModel->revenueBetween($todayStart, $now),
            'monthRevenue'   => $orderModel->revenueBetween($monthStart, $now),
            'totalRevenue'   => $orderModel->revenueBetween('2000-01-01', $now),
            'todayOrders'    => $orderModel->countBetween($todayStart, $now),
            'totalOrders'    => (int) $db->scalar('SELECT COUNT(*) FROM orders'),
            'pendingOrders'  => (int) $db->scalar("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
            'totalProducts'  => (int) $db->scalar('SELECT COUNT(*) FROM products'),
            'totalCustomers' => (int) $db->scalar('SELECT COUNT(*) FROM users'),
            'lowStock'       => (new Product())->lowStock(5),
            'topProducts'    => $orderModel->topProducts(5),
            'recentOrders'   => $db->select('SELECT * FROM orders ORDER BY id DESC LIMIT 8'),
            'salesSeries'    => $orderModel->salesByDay(14),
        ]);
    }

    /** JSON data for the dashboard charts. */
    public function chartData(): string
    {
        $series = (new Order())->salesByDay(14);
        $this->json([
            'labels'  => array_map(static fn($r) => date('d M', strtotime($r['d'])), $series),
            'revenue' => array_map(static fn($r) => (float) $r['total'], $series),
            'orders'  => array_map(static fn($r) => (int) $r['orders'], $series),
        ]);
    }
}
