<?php
/** Product categories with unlimited sub-category nesting via parent_id. */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Category extends Model
{
    protected string $table = 'categories';
    protected array $fillable = [
        'parent_id', 'name', 'slug', 'description', 'image', 'icon',
        'sort_order', 'is_active', 'show_in_menu',
    ];

    /** Top-level categories (parent_id IS NULL). */
    public function roots(bool $activeOnly = true): array
    {
        $where = $activeOnly ? 'AND is_active = 1' : '';
        return $this->db()->select(
            "SELECT * FROM categories WHERE parent_id IS NULL {$where} ORDER BY sort_order, name"
        );
    }

    public function children(int $parentId, bool $activeOnly = true): array
    {
        $where = $activeOnly ? 'AND is_active = 1' : '';
        return $this->db()->select(
            "SELECT * FROM categories WHERE parent_id = ? {$where} ORDER BY sort_order, name",
            [$parentId]
        );
    }

    public function bySlug(string $slug): ?array
    {
        return $this->findBy('slug', $slug);
    }

    /** Return the category and all descendant ids (for filtering products). */
    public function descendantIds(int $categoryId): array
    {
        $ids = [$categoryId];
        $queue = [$categoryId];
        while ($queue) {
            $current = array_shift($queue);
            $rows = $this->db()->select('SELECT id FROM categories WHERE parent_id = ?', [$current]);
            foreach ($rows as $row) {
                $ids[] = (int) $row['id'];
                $queue[] = (int) $row['id'];
            }
        }
        return array_values(array_unique($ids));
    }

    /** Build a nested tree for the admin UI. */
    public function tree(): array
    {
        $all = $this->all('sort_order, name');
        $byParent = [];
        foreach ($all as $cat) {
            $byParent[$cat['parent_id'] ?? 0][] = $cat;
        }
        $build = function ($parentId) use (&$build, $byParent) {
            $branch = [];
            foreach ($byParent[$parentId] ?? [] as $cat) {
                $cat['children'] = $build($cat['id']);
                $branch[] = $cat;
            }
            return $branch;
        };
        return $build(0);
    }
}
