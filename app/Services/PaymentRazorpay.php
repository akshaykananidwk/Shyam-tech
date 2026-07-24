<?php
/**
 * Razorpay integration (server side). Creates an order via the Razorpay Orders
 * API and verifies the payment signature after checkout. Keys are read from the
 * settings table (key secret is stored AES-256 encrypted).
 *
 * No SDK required — plain cURL + HMAC, so no paid/extra library is pulled in.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

final class PaymentRazorpay
{
    public static function enabled(): bool
    {
        return (string) Setting::get('razorpay_enabled', '0') === '1'
            && (string) Setting::get('razorpay_key_id', '') !== '';
    }

    public static function keyId(): string
    {
        return (string) Setting::get('razorpay_key_id', '');
    }

    /**
     * Create a Razorpay order. Amount is in the store currency's major unit
     * (e.g. rupees); Razorpay expects the minor unit (paise).
     * @return array{ok:bool,order_id:?string,message:string}
     */
    public static function createOrder(float $amount, string $receipt): array
    {
        $keyId = (string) Setting::get('razorpay_key_id', '');
        $keySecret = (string) Setting::get('razorpay_key_secret', '');
        if ($keyId === '' || $keySecret === '') {
            return ['ok' => false, 'order_id' => null, 'message' => 'Razorpay keys are not configured.'];
        }

        $payload = json_encode([
            'amount'   => (int) round($amount * 100),
            'currency' => (string) Setting::get('currency_code', 'INR'),
            'receipt'  => $receipt,
            'payment_capture' => 1,
        ]);

        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($res === false) {
            return ['ok' => false, 'order_id' => null, 'message' => 'Network error: ' . $err];
        }
        $data = json_decode((string) $res, true);
        if ($status === 200 && !empty($data['id'])) {
            return ['ok' => true, 'order_id' => $data['id'], 'message' => 'Order created.'];
        }
        return ['ok' => false, 'order_id' => null, 'message' => $data['error']['description'] ?? 'Razorpay error.'];
    }

    /** Verify the payment signature returned by Razorpay Checkout. */
    public static function verifySignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $keySecret = (string) Setting::get('razorpay_key_secret', '');
        if ($keySecret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $keySecret);
        return hash_equals($expected, $signature);
    }
}
