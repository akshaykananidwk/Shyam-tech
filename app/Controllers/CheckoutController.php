<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Response;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Services\PaymentRazorpay;
use App\Services\InvoicePdf;

final class CheckoutController extends Controller
{
    public function index(): string
    {
        $cart = Cart::detailed();
        if (empty($cart['lines'])) {
            Session::flash('info', 'Your cart is empty.');
            $this->redirect('/cart');
        }
        $totals = $this->totals($cart);
        return $this->view('checkout/index', [
            'title'    => 'Checkout',
            'cart'     => $cart,
            'totals'   => $totals,
            'user'     => Auth::user(),
            'addresses'=> Auth::check() ? (new \App\Models\User())->addresses((int) Auth::id()) : [],
            'razorpayEnabled' => PaymentRazorpay::enabled(),
            'codEnabled'      => (string) setting('cod_enabled', '1') === '1',
        ]);
    }

    /** Apply a coupon via AJAX and return recalculated totals. */
    public function applyCoupon(): string
    {
        $cart = Cart::detailed();
        $code = $this->request->str('code');
        $result = (new Coupon())->validateForSubtotal($code, $cart['subtotal']);
        if ($result['ok']) {
            Session::set('coupon', ['code' => $result['coupon']['code'], 'discount' => $result['discount']]);
        } else {
            Session::forget('coupon');
        }
        $totals = $this->totals($cart);
        $this->json([
            'ok'       => $result['ok'],
            'message'  => $result['message'],
            'totals'   => $totals,
        ]);
    }

    public function place(): string
    {
        $cart = Cart::detailed();
        if (empty($cart['lines'])) {
            $this->redirect('/cart');
        }

        $errors = $this->validate($this->request->all(), [
            'customer_name'  => 'required|max:120',
            'customer_phone' => 'required|max:20',
            'line1'          => 'required|max:200',
            'city'           => 'required|max:100',
            'state'          => 'required|max:100',
            'pincode'        => 'required|max:12',
            'payment_method' => 'required',
        ]);
        if ($errors) {
            Session::flash('error', reset($errors));
            Session::set('_old', $this->request->all());
            $this->redirect('/checkout');
        }

        $paymentMethod = $this->request->str('payment_method') === 'razorpay' ? 'razorpay' : 'cod';
        if ($paymentMethod === 'cod' && (string) setting('cod_enabled', '1') !== '1') {
            Session::flash('error', 'Cash on delivery is currently unavailable.');
            $this->redirect('/checkout');
        }

        $totals = $this->totals($cart);
        $shippingAddress = $this->formatAddress();

        $orderData = [
            'order_number'    => Order::generateNumber(),
            'user_id'         => Auth::id(),
            'customer_name'   => $this->request->str('customer_name'),
            'customer_email'  => $this->request->str('customer_email'),
            'customer_phone'  => $this->request->str('customer_phone'),
            'shipping_address'=> $shippingAddress,
            'billing_address' => $shippingAddress,
            'subtotal'        => $totals['subtotal'],
            'discount'        => $totals['discount'],
            'coupon_code'     => $totals['coupon_code'],
            'tax_total'       => $totals['tax'],
            'shipping_charge' => $totals['shipping'],
            'grand_total'     => $totals['grand_total'],
            'payment_method'  => $paymentMethod,
            'payment_status'  => 'pending',
            'status'          => 'pending',
            'notes'           => $this->request->str('notes'),
            'created_at'      => date('Y-m-d H:i:s'),
        ];

        $items = $this->buildOrderItems($cart);

        // For Razorpay: create the gateway order first, then persist locally as
        // pending and hand the client the details to open Checkout.
        if ($paymentMethod === 'razorpay') {
            if (!PaymentRazorpay::enabled()) {
                Session::flash('error', 'Online payment is not available right now.');
                $this->redirect('/checkout');
            }
            $rp = PaymentRazorpay::createOrder($totals['grand_total'], $orderData['order_number']);
            if (!$rp['ok']) {
                Session::flash('error', 'Payment init failed: ' . $rp['message']);
                $this->redirect('/checkout');
            }
            $orderData['razorpay_order_id'] = $rp['order_id'];
        }

        try {
            $orderId = (new Order())->place($orderData, $items);
        } catch (\Throwable $e) {
            Session::flash('error', 'Could not place order: ' . $e->getMessage());
            $this->redirect('/checkout');
        }

        if (!empty($orderData['coupon_code'])) {
            $coupon = (new Coupon())->findBy('code', $orderData['coupon_code']);
            if ($coupon) {
                (new Coupon())->incrementUsage((int) $coupon['id']);
            }
        }

        if ($paymentMethod === 'razorpay') {
            // Render a page that opens Razorpay Checkout for this order.
            return $this->view('checkout/razorpay', [
                'title'        => 'Complete payment',
                'order'        => (new Order())->find($orderId),
                'razorpayKey'  => PaymentRazorpay::keyId(),
                'razorpayOrderId' => $orderData['razorpay_order_id'],
                'amount'       => (int) round($totals['grand_total'] * 100),
            ], 'layouts/app');
        }

        // COD: finalise now.
        Cart::clear();
        Session::forget('coupon');
        Session::flash('success', 'Order placed successfully!');
        $this->redirect('/order/success/' . $orderData['order_number']);
    }

    /** Verify a Razorpay payment signature (called by the checkout JS). */
    public function verifyRazorpay(): string
    {
        $orderNumber = $this->request->str('order_number');
        $order = (new Order())->byNumber($orderNumber);
        if (!$order) {
            $this->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }
        $ok = PaymentRazorpay::verifySignature(
            $this->request->str('razorpay_order_id'),
            $this->request->str('razorpay_payment_id'),
            $this->request->str('razorpay_signature')
        );
        if ($ok) {
            (new Order())->update((int) $order['id'], [
                'payment_status'      => 'paid',
                'razorpay_payment_id' => $this->request->str('razorpay_payment_id'),
                'status'              => 'confirmed',
            ]);
            Cart::clear();
            Session::forget('coupon');
            $this->json(['ok' => true, 'redirect' => base_url('/order/success/' . $orderNumber)]);
        }
        $this->json(['ok' => false, 'message' => 'Payment verification failed.'], 422);
    }

    public function success(array $params): string
    {
        $order = (new Order())->byNumber((string) ($params['number'] ?? ''));
        if (!$order) {
            Response::abort(404);
        }
        return $this->view('checkout/success', [
            'title' => 'Order confirmed',
            'order' => $order,
            'items' => (new Order())->items((int) $order['id']),
            'whatsapp' => (string) setting('whatsapp_number', ''),
        ]);
    }

    public function trackForm(): string
    {
        return $this->view('checkout/track', ['title' => 'Track order', 'order' => null]);
    }

    public function track(): string
    {
        $orderModel = new Order();
        $order = $orderModel->byNumber($this->request->str('order_number'));
        $phone = $this->request->str('phone');
        if (!$order || $order['customer_phone'] !== $phone) {
            Session::flash('error', 'No matching order found. Check the order number and phone.');
            $this->redirect('/track');
        }
        return $this->view('checkout/track', [
            'title'   => 'Track order',
            'order'   => $order,
            'items'   => $orderModel->items((int) $order['id']),
            'history' => $orderModel->statusHistory((int) $order['id']),
        ]);
    }

    public function invoice(array $params): string
    {
        $orderModel = new Order();
        $order = $orderModel->byNumber((string) ($params['number'] ?? ''));
        if (!$order) {
            Response::abort(404);
        }
        // A guest may download only with the matching phone as a light check.
        if (!Auth::check() || (int) $order['user_id'] !== (int) Auth::id()) {
            $phone = $this->request->str('phone');
            if ($order['customer_phone'] !== $phone) {
                Response::abort(403, 'Provide the order phone number to download this invoice.');
            }
        }
        $pdf = InvoicePdf::forOrder($order, $orderModel->items((int) $order['id']));
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="invoice-' . $order['order_number'] . '.pdf"');
        echo $pdf;
        exit;
    }

    // ------------------------------------------------------------- helpers

    /** @return array<string,mixed> */
    private function totals(array $cart): array
    {
        $subtotal = (float) $cart['subtotal'];
        $tax = (float) $cart['tax'];

        $coupon = Session::get('coupon');
        $discount = 0.0;
        $couponCode = null;
        if ($coupon) {
            // Re-validate to keep the discount honest if the cart changed.
            $check = (new Coupon())->validateForSubtotal($coupon['code'], $subtotal);
            if ($check['ok']) {
                $discount = $check['discount'];
                $couponCode = $coupon['code'];
            }
        }

        $freeMin = (float) setting('free_shipping_min', 0);
        $flat = (float) setting('shipping_flat_rate', 0);
        $shipping = ($freeMin > 0 && $subtotal >= $freeMin) ? 0.0 : $flat;

        $grand = round($subtotal - $discount + $tax + $shipping, 2);

        return [
            'subtotal'    => round($subtotal, 2),
            'discount'    => round($discount, 2),
            'coupon_code' => $couponCode,
            'tax'         => round($tax, 2),
            'shipping'    => round($shipping, 2),
            'grand_total' => max(0, $grand),
        ];
    }

    private function formatAddress(): string
    {
        $parts = [
            $this->request->str('line1'),
            $this->request->str('line2'),
            $this->request->str('city') . ', ' . $this->request->str('state') . ' - ' . $this->request->str('pincode'),
            $this->request->str('country') ?: 'India',
        ];
        return implode("\n", array_filter(array_map('trim', $parts)));
    }

    /** @return array<int,array<string,mixed>> */
    private function buildOrderItems(array $cart): array
    {
        $items = [];
        foreach ($cart['lines'] as $line) {
            $variant = $line['variant'];
            $label = '';
            if ($variant) {
                $label = trim(implode(' / ', array_filter([
                    $variant['size'] ?? '', $variant['color'] ?? '',
                    $variant['material'] ?? '', $variant['design'] ?? '',
                ])));
            }
            $items[] = [
                'product_id'    => (int) $line['product']['id'],
                'variant_id'    => $variant['id'] ?? null,
                'product_name'  => $line['product']['name'],
                'variant_label' => $label,
                'sku'           => $variant['sku'] ?? ($line['product']['sku'] ?? ''),
                'qty'           => (int) $line['qty'],
                'unit_price'    => (float) $line['unit_price'],
                'line_total'    => (float) $line['line_total'],
                'tax_amount'    => (float) $line['line_tax'],
                'customization' => $line['customization'] ?? [],
            ];
        }
        return $items;
    }
}
