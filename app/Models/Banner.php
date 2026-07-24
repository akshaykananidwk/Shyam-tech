<?php
/** Home page sliders and promotional banners. */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Banner extends Model
{
    protected string $table = 'banners';
    protected array $fillable = [
        'title', 'subtitle', 'image', 'link', 'position', 'sort_order', 'is_active',
    ];

    public function byPosition(string $position): array
    {
        return $this->db()->select(
            'SELECT * FROM banners WHERE position = ? AND is_active = 1 ORDER BY sort_order, id',
            [$position]
        );
    }
}
