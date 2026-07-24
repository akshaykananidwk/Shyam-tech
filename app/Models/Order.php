<?php
/**
 * Orders and order items. An order captures a snapshot of prices, the shipping
 * address, applied coupon, tax, and per-item customization data (so the admin
 * can see exactly what a customer asked to be engraved / printed).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Order extends Model
{
    protected string $table = 'orders';

    public const STATUSES = [
        'pending'    => 'Pending',
        'confirmed'  => 'Confirmed',
        'processing' => 'Processing',
        'shipped'    => 'Shipped',
        'delivered'  => 'Delivered',
        'cancelled'  => 'Cancelled',
        'refunded'   => 'Refunded',
    ];

    public static function generateNumber(): string
    {
        return 'SM' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    /**
     * Create an order with its items in a single transaction and decrement
     * variant stock atomically. Returns the new order id.
     *
     * @param array<string,mixed> $order  order header fields
     * @param array<int,array<string,mixed>> $items order_items rows (with customization)
     */
    public function place(array $order, array $items): int
    {
        $db = $this->db();
        $db->beginTransaction();
        try {
            $columns = array_keys($order);
            $placeholders = array_map(static fn($c) => ':' . $c, $columns);
            $sql = 'INSERT INTO orders (' . implode(',', $columns) . ') VALUES (' . implode(',', $placeholders) . ')';
            $params = [];
            foreach ($order as $k => $v) {
                $params[':' . $k] = $v;
            }
            $orderId = $db->insert($sql, $params);

            $variantModel = new ProductVariant();
            foreach ($items as $item) {
                // Decrement stock if a variant is tracked.
                if (!empty($item['variant_id'])) {
                    $ok = $variantModel->decrementStock((int) $item['variant_id'], (int) $item['qty']);
                    if (!$ok) {
                        throw new \RuntimeException('Insufficient stock for ' . ($item['product_name'] ?? 'an item') . '.');
                    }
                }
                // Also reduce the aggregate product stock counter and bump sold_count.
                $db->execute(
                    'UPDATE products SET stock = GREATEST(stock - ?, 0), sold_count = sold_count + ? WHERE id = ?',
                    [(int) $item['qty'], (int) $item['qty'], (int) $item['product_id']]
                );

                $db->execute(
                    'INSERT INTO order_items
                        (order_id, product_id, variant_id, product_name, variant_label, sku, qty, unit_price, line_total, tax_amount, customization)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    [
                        $orderId,
                        (int) $item['product_id'],
                        $item['variant_id'] ?? null,
                        $item['product_name'],
                        $item['variant_label'] ?? '',
                        $item['sku'] ?? '',
                        (int) $item['qty'],
                        (float) $item['unit_price'],
                        (float) $item['line_total'],
                        (float) ($item['tax_amount'] ?? 0),
                        !empty($item['customization']) ? json_encode($item['customization'], JSON_UNESCAPED_UNICODE) : null,
                    ]
                );
            }

            $db->execute(
                'INSERT INTO order_status_history (order_id, status, note, created_at) VALUES (?,?,?,?)',
                [$orderId, $order['status'] ?? 'pending', 'Order placed', date('Y-m-d H:i:s')]
            );

            $db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function items(int $orderId): array
    {
        return $this->db()->select('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
    }

    public function statusHistory(int $orderId): array
    {
        return $this->db()->select('SELECT * FROM order_status_history WHERE order_id = ? ORDER BY id', [$orderId]);
    }

    public function byNumber(string $number): ?array
    {
        return $this->findBy('order_number', $number);
    }

    public function updateStatus(int $orderId, string $status, string $note = ''): void
    {
        $this->db()->execute('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?', [$status, date('Y-m-d H:i:s'), $orderId]);
        $this->db()->execute(
            'INSERT INTO order_status_history (order_id, status, note, created_at) VALUES (?,?,?,?)',
            [$orderId, $status, $note ?: ('Status changed to ' . $status), date('Y-m-d H:i:s')]
        );
    }

    public function forUser(int $userId): array
    {
        return $this->db()->select('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$userId]);
    }

    public function paginateAdmin(int $page, int $perPage, string $status = '', string $search = ''): array
    {
        $where = ['1=1'];
        $params = [];
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where[] = '(order_number LIKE ? OR customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db()->scalar("SELECT COUNT(*) FROM orders WHERE {$whereSql}", $params);
        $offset = ($page - 1) * $perPage;
        $rowsParams = array_merge($params, [$perPage, $offset]);
        $items = $this->db()->select("SELECT * FROM orders WHERE {$whereSql} ORDER BY id DESC LIMIT ? OFFSET ?", $rowsParams);
        return ['items' => $items, 'total' => $total];
    }

    // ---- Dashboard aggregates ----

    public function revenueBetween(string $from, string $to): float
    {
        return (float) $this->db()->scalar(
            "SELECT COALESCE(SUM(grand_total),0) FROM orders WHERE status NOT IN ('cancelled','refunded') AND created_at BETWEEN ? AND ?",
            [$from, $to]
        );
    }

    public function countBetween(string $from, string $to): int
    {
        return (int) $this->db()->scalar('SELECT COUNT(*) FROM orders WHERE created_at BETWEEN ? AND ?', [$from, $to]);
    }

    public function salesByDay(int $days = 14): array
    {
        return $this->db()->select(
            "SELECT DATE(created_at) AS d, COALESCE(SUM(grand_total),0) AS total, COUNT(*) AS orders
             FROM orders
             WHERE status NOT IN ('cancelled','refunded') AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(created_at) ORDER BY d",
            [$days]
        );
    }

    public function topProducts(int $limit = 5): array
    {
        return $this->db()->select(
            'SELECT product_name, SUM(qty) AS qty, SUM(line_total) AS revenue
             FROM order_items GROUP BY product_id, product_name ORDER BY qty DESC LIMIT ' . (int) $limit
        );
    }
}
