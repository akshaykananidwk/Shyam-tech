<?php
/**
 * Product model. Handles listing, filtering, search, related products and the
 * assembly of a full product (images + variants + reviews summary).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Product extends Model
{
    protected string $table = 'products';
    protected array $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'sku', 'short_description',
        'description', 'base_price', 'sale_price', 'tax_percent', 'hsn_code',
        'is_customizable', 'customization_config', 'is_featured', 'is_new',
        'is_best_seller', 'is_deal', 'deal_price', 'deal_ends_at',
        'wholesale_enabled', 'wholesale_min_qty', 'wholesale_price',
        'stock', 'status', 'meta_title', 'meta_description', 'thumbnail',
        'weight_grams', 'sort_order',
    ];

    public function bySlug(string $slug): ?array
    {
        return $this->db()->first(
            'SELECT * FROM products WHERE slug = ? AND status = ? LIMIT 1',
            [$slug, 'published']
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function images(int $productId): array
    {
        return $this->db()->select(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id',
            [$productId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function variants(int $productId, bool $activeOnly = true): array
    {
        $where = $activeOnly ? 'AND is_active = 1' : '';
        return $this->db()->select(
            "SELECT * FROM product_variants WHERE product_id = ? {$where} ORDER BY id",
            [$productId]
        );
    }

    /**
     * Storefront listing with filters and pagination.
     * @param array<string,mixed> $filters
     * @return array{items:array<int,array<string,mixed>>,total:int}
     */
    public function browse(array $filters, int $page = 1, int $perPage = 12): array
    {
        $where = ['p.status = :status'];
        $params = [':status' => 'published'];

        if (!empty($filters['category_ids'])) {
            $in = [];
            foreach (array_values($filters['category_ids']) as $i => $cid) {
                $key = ":cat{$i}";
                $in[] = $key;
                $params[$key] = (int) $cid;
            }
            $where[] = 'p.category_id IN (' . implode(',', $in) . ')';
        }
        if (!empty($filters['brand_id'])) {
            $where[] = 'p.brand_id = :brand';
            $params[':brand'] = (int) $filters['brand_id'];
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $where[] = 'COALESCE(p.sale_price, p.base_price) >= :minp';
            $params[':minp'] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $where[] = 'COALESCE(p.sale_price, p.base_price) <= :maxp';
            $params[':maxp'] = (float) $filters['max_price'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE :q OR p.short_description LIKE :q OR p.sku LIKE :q)';
            $params[':q'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['flag'])) {
            $flagColumn = match ($filters['flag']) {
                'featured'    => 'is_featured',
                'new'         => 'is_new',
                'best_seller' => 'is_best_seller',
                'deal'        => 'is_deal',
                default       => null,
            };
            if ($flagColumn) {
                $where[] = "p.{$flagColumn} = 1";
            }
        }

        // Variant attribute filters (size, color, material) via EXISTS sub-query.
        foreach (['size', 'color', 'material'] as $attr) {
            if (!empty($filters[$attr])) {
                $where[] = "EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.{$attr} = :{$attr})";
                $params[":{$attr}"] = $filters[$attr];
            }
        }

        if (!empty($filters['min_rating'])) {
            $where[] = '(SELECT COALESCE(AVG(rating),0) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) >= :minr';
            $params[':minr'] = (float) $filters['min_rating'];
        }

        $whereSql = implode(' AND ', $where);

        $orderBy = match ($filters['sort'] ?? '') {
            'price_asc'  => 'COALESCE(p.sale_price, p.base_price) ASC',
            'price_desc' => 'COALESCE(p.sale_price, p.base_price) DESC',
            'name_asc'   => 'p.name ASC',
            'popular'    => 'p.sold_count DESC',
            default      => 'p.id DESC',
        };

        $total = (int) $this->db()->scalar(
            "SELECT COUNT(*) FROM products p WHERE {$whereSql}",
            $params
        );

        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->db()->select(
            "SELECT p.*, (SELECT COALESCE(AVG(rating),0) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
             FROM products p
             WHERE {$whereSql}
             ORDER BY {$orderBy}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total];
    }

    /** Related products from the same category. */
    public function related(int $productId, int $categoryId, int $limit = 4): array
    {
        return $this->db()->select(
            'SELECT * FROM products WHERE category_id = ? AND id <> ? AND status = ? ORDER BY sold_count DESC, id DESC LIMIT ' . (int) $limit,
            [$categoryId, $productId, 'published']
        );
    }

    /** Featured / new / best seller / deal collections for the home page. */
    public function collection(string $flagColumn, int $limit = 8): array
    {
        return $this->db()->select(
            "SELECT p.*, (SELECT COALESCE(AVG(rating),0) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS avg_rating
             FROM products p WHERE p.{$flagColumn} = 1 AND p.status = 'published' ORDER BY p.id DESC LIMIT " . (int) $limit
        );
    }

    /** Search suggestions for the auto-complete box. */
    public function suggest(string $term, int $limit = 8): array
    {
        return $this->db()->select(
            "SELECT id, name, slug, thumbnail FROM products WHERE status = 'published' AND name LIKE ? ORDER BY sold_count DESC LIMIT " . (int) $limit,
            ['%' . $term . '%']
        );
    }

    public function lowStock(int $threshold = 5): array
    {
        return $this->db()->select(
            'SELECT * FROM products WHERE stock <= ? AND status = ? ORDER BY stock ASC',
            [$threshold, 'published']
        );
    }

    public function paginateAdmin(int $page, int $perPage, string $search = ''): array
    {
        $offset = ($page - 1) * $perPage;
        if ($search !== '') {
            $like = '%' . $search . '%';
            $items = $this->db()->select(
                'SELECT * FROM products WHERE name LIKE ? OR sku LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?',
                [$like, $like, $perPage, $offset]
            );
            $total = (int) $this->db()->scalar('SELECT COUNT(*) FROM products WHERE name LIKE ? OR sku LIKE ?', [$like, $like]);
        } else {
            $items = $this->db()->select('SELECT * FROM products ORDER BY id DESC LIMIT ? OFFSET ?', [$perPage, $offset]);
            $total = (int) $this->db()->scalar('SELECT COUNT(*) FROM products');
        }
        return ['items' => $items, 'total' => $total];
    }
}
