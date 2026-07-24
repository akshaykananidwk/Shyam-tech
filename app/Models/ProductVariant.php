<?php
/**
 * Product variants — each combination of size / color / material / design has
 * its own price, stock and image. This is the row a cart item actually points
 * at, so stock is decremented here on checkout.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ProductVariant extends Model
{
    protected string $table = 'product_variants';
    protected array $fillable = [
        'product_id', 'sku', 'size', 'color', 'material', 'design',
        'price', 'stock', 'image', 'is_active',
    ];

    public function forProduct(int $productId): array
    {
        return $this->db()->select(
            'SELECT * FROM product_variants WHERE product_id = ? ORDER BY id',
            [$productId]
        );
    }

    /** Atomically decrement stock; returns true if enough stock was available. */
    public function decrementStock(int $variantId, int $qty): bool
    {
        $affected = $this->db()->execute(
            'UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?',
            [$qty, $variantId, $qty]
        );
        return $affected === 1;
    }

    public function incrementStock(int $variantId, int $qty): void
    {
        $this->db()->execute(
            'UPDATE product_variants SET stock = stock + ? WHERE id = ?',
            [$qty, $variantId]
        );
    }

    /** Distinct attribute values for building filter facets. */
    public function distinctAttributes(): array
    {
        $out = [];
        foreach (['size', 'color', 'material'] as $attr) {
            $rows = $this->db()->select(
                "SELECT DISTINCT {$attr} AS v FROM product_variants WHERE {$attr} IS NOT NULL AND {$attr} <> '' ORDER BY {$attr}"
            );
            $out[$attr] = array_map(static fn($r) => $r['v'], $rows);
        }
        return $out;
    }
}
