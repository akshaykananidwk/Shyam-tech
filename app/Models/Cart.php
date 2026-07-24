<?php
/**
 * Session-based shopping cart. Each line references a product + variant, an
 * optional customization payload (for keychains), and a quantity. Totals are
 * recomputed from the database on every read so prices/stock stay authoritative.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cart
{
    private const KEY = 'cart';

    /** @return array<string,array{product_id:int,variant_id:int,qty:int,customization:array}> */
    public static function items(): array
    {
        return $_SESSION[self::KEY] ?? [];
    }

    private static function lineKey(int $productId, int $variantId, array $customization): string
    {
        // Customized lines are always unique so two personalised keychains
        // never merge into one line.
        if ($customization !== []) {
            return 'c_' . $productId . '_' . $variantId . '_' . substr(md5(json_encode($customization) . microtime()), 0, 8);
        }
        return $productId . '_' . $variantId;
    }

    public static function add(int $productId, int $variantId, int $qty, array $customization = []): void
    {
        $qty = max(1, $qty);
        $items = self::items();
        $key = self::lineKey($productId, $variantId, $customization);

        if (isset($items[$key]) && $customization === []) {
            $items[$key]['qty'] += $qty;
        } else {
            $items[$key] = [
                'product_id'    => $productId,
                'variant_id'    => $variantId,
                'qty'           => $qty,
                'customization' => $customization,
            ];
        }
        $_SESSION[self::KEY] = $items;
    }

    public static function updateQty(string $key, int $qty): void
    {
        $items = self::items();
        if (isset($items[$key])) {
            if ($qty <= 0) {
                unset($items[$key]);
            } else {
                $items[$key]['qty'] = $qty;
            }
            $_SESSION[self::KEY] = $items;
        }
    }

    public static function remove(string $key): void
    {
        $items = self::items();
        unset($items[$key]);
        $_SESSION[self::KEY] = $items;
    }

    public static function clear(): void
    {
        unset($_SESSION[self::KEY]);
    }

    public static function count(): int
    {
        $total = 0;
        foreach (self::items() as $line) {
            $total += (int) $line['qty'];
        }
        return $total;
    }

    /**
     * Build a detailed, priced representation of the cart.
     * Applies wholesale pricing when a line's quantity crosses the threshold.
     *
     * @return array{lines:array<int,array<string,mixed>>,subtotal:float,tax:float,total_qty:int}
     */
    public static function detailed(): array
    {
        $db = Database::instance();
        $lines = [];
        $subtotal = 0.0;
        $tax = 0.0;
        $totalQty = 0;

        foreach (self::items() as $key => $line) {
            $product = $db->first('SELECT * FROM products WHERE id = ?', [$line['product_id']]);
            if (!$product) {
                continue;
            }
            $variant = null;
            if (!empty($line['variant_id'])) {
                $variant = $db->first('SELECT * FROM product_variants WHERE id = ?', [$line['variant_id']]);
            }

            $qty = (int) $line['qty'];
            $unitPrice = self::unitPrice($product, $variant, $qty);
            $lineTotal = $unitPrice * $qty;
            $taxPercent = (float) ($product['tax_percent'] ?? 0);
            $lineTax = round($lineTotal * $taxPercent / 100, 2);

            $subtotal += $lineTotal;
            $tax += $lineTax;
            $totalQty += $qty;

            $lines[] = [
                'key'           => $key,
                'product'       => $product,
                'variant'       => $variant,
                'qty'           => $qty,
                'unit_price'    => $unitPrice,
                'line_total'    => $lineTotal,
                'line_tax'      => $lineTax,
                'customization' => $line['customization'] ?? [],
                'image'         => $variant['image'] ?? $product['thumbnail'] ?? '',
            ];
        }

        return [
            'lines'     => $lines,
            'subtotal'  => round($subtotal, 2),
            'tax'       => round($tax, 2),
            'total_qty' => $totalQty,
        ];
    }

    /** Resolve the effective unit price honouring variant, sale and wholesale. */
    public static function unitPrice(array $product, ?array $variant, int $qty): float
    {
        // Base from variant if present, else product sale/base price.
        if ($variant && $variant['price'] !== null && $variant['price'] !== '') {
            $price = (float) $variant['price'];
        } elseif ($product['sale_price'] !== null && $product['sale_price'] !== '') {
            $price = (float) $product['sale_price'];
        } else {
            $price = (float) $product['base_price'];
        }

        // Deal of the day overrides if active.
        if ((int) ($product['is_deal'] ?? 0) === 1 && !empty($product['deal_price'])) {
            $endsAt = $product['deal_ends_at'] ?? null;
            if ($endsAt === null || strtotime((string) $endsAt) >= time()) {
                $price = min($price, (float) $product['deal_price']);
            }
        }

        // Wholesale pricing when quantity threshold is met.
        if ((int) ($product['wholesale_enabled'] ?? 0) === 1
            && $qty >= (int) ($product['wholesale_min_qty'] ?? 0)
            && !empty($product['wholesale_price'])) {
            $price = min($price, (float) $product['wholesale_price']);
        }

        return round($price, 2);
    }
}
