<?php
/** Product reviews and ratings (admin-moderated). */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Review extends Model
{
    protected string $table = 'reviews';
    protected array $fillable = [
        'product_id', 'user_id', 'author_name', 'rating', 'title', 'body', 'is_approved',
    ];

    public function approvedForProduct(int $productId): array
    {
        return $this->db()->select(
            'SELECT * FROM reviews WHERE product_id = ? AND is_approved = 1 ORDER BY id DESC',
            [$productId]
        );
    }

    public function summary(int $productId): array
    {
        $row = $this->db()->first(
            'SELECT COALESCE(AVG(rating),0) AS avg, COUNT(*) AS cnt FROM reviews WHERE product_id = ? AND is_approved = 1',
            [$productId]
        );
        return ['avg' => round((float) ($row['avg'] ?? 0), 1), 'count' => (int) ($row['cnt'] ?? 0)];
    }

    public function pending(): array
    {
        return $this->db()->select(
            'SELECT r.*, p.name AS product_name FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.is_approved = 0 ORDER BY r.id DESC'
        );
    }
}
