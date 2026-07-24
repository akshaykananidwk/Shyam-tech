<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Coupon;

final class CouponController extends Controller
{
    public function index(): string
    {
        return $this->adminView('admin/coupons/index', [
            'title'   => 'Coupons',
            'coupons' => (new Coupon())->all('id DESC'),
        ]);
    }

    public function store(): string
    {
        $code = strtoupper($this->request->str('code'));
        if ($code === '') {
            Session::flash('error', 'Coupon code is required.');
            $this->back();
        }
        (new Coupon())->create([
            'code'         => $code,
            'type'         => $this->request->str('type') === 'fixed' ? 'fixed' : 'percent',
            'value'        => $this->request->float('value'),
            'min_order'    => $this->request->float('min_order'),
            'max_discount' => $this->request->input('max_discount') !== '' ? $this->request->float('max_discount') : null,
            'usage_limit'  => $this->request->int('usage_limit'),
            'starts_at'    => $this->request->str('starts_at') ?: null,
            'expires_at'   => $this->request->str('expires_at') ?: null,
            'is_active'    => $this->request->int('is_active', 1) ? 1 : 0,
        ]);
        Session::flash('success', 'Coupon saved.');
        $this->back();
    }

    public function destroy(array $params): string
    {
        (new Coupon())->delete((int) $params['id']);
        Session::flash('success', 'Coupon deleted.');
        $this->back();
    }
}
