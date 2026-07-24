<?php
/** Discount coupons — percentage or fixed, with validity and usage limits. */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Coupon extends Model
{
    protected string $table = 'coupons';
    protected array $fillable = [
        'code', 'type', 'value', 'min_order', 'max_discount',
        'usage_limit', 'used_count', 'starts_at', 'expires_at', 'is_active',
    ];

    /**
     * Validate a coupon against an order subtotal.
     * @return array{ok:bool,message:string,discount:float,coupon:?array}
     */
    public function validateForSubtotal(string $code, float $subtotal): array
    {
        $coupon = $this->db()->first('SELECT * FROM coupons WHERE code = ? LIMIT 1', [strtoupper(trim($code))]);
        if (!$coupon || (int) $coupon['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'Invalid coupon code.', 'discount' => 0.0, 'coupon' => null];
        }
        $now = time();
        if (!empty($coupon['starts_at']) && strtotime($coupon['starts_at']) > $now) {
            return ['ok' => false, 'message' => 'This coupon is not active yet.', 'discount' => 0.0, 'coupon' => null];
        }
        if (!empty($coupon['expires_at']) && strtotime($coupon['expires_at']) < $now) {
            return ['ok' => false, 'message' => 'This coupon has expired.', 'discount' => 0.0, 'coupon' => null];
        }
        if ((int) $coupon['usage_limit'] > 0 && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return ['ok' => false, 'message' => 'This coupon has reached its usage limit.', 'discount' => 0.0, 'coupon' => null];
        }
        if ($subtotal < (float) $coupon['min_order']) {
            return ['ok' => false, 'message' => 'Minimum order of ' . money($coupon['min_order']) . ' required.', 'discount' => 0.0, 'coupon' => null];
        }

        if ($coupon['type'] === 'percent') {
            $discount = round($subtotal * (float) $coupon['value'] / 100, 2);
            if (!empty($coupon['max_discount'])) {
                $discount = min($discount, (float) $coupon['max_discount']);
            }
        } else {
            $discount = (float) $coupon['value'];
        }
        $discount = min($discount, $subtotal);

        return ['ok' => true, 'message' => 'Coupon applied.', 'discount' => $discount, 'coupon' => $coupon];
    }

    public function incrementUsage(int $id): void
    {
        $this->db()->execute('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [$id]);
    }
}
