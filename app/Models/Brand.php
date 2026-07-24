<?php
/** Product brands (used for filtering, e.g. car-logo keychains by brand). */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Brand extends Model
{
    protected string $table = 'brands';
    protected array $fillable = ['name', 'slug', 'logo', 'is_active'];

    public function active(): array
    {
        return $this->db()->select('SELECT * FROM brands WHERE is_active = 1 ORDER BY name');
    }
}
