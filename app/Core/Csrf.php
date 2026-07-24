<?php
/**
 * CSRF token generation and verification. A per-session token is embedded in
 * every state-changing form and validated on POST/PUT/DELETE requests.
 */

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = Security::randomToken(32);
        }
        return $_SESSION[self::KEY];
    }

    /** Hidden input HTML for forms. */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . Security::e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        $stored = $_SESSION[self::KEY] ?? '';
        return is_string($token) && $stored !== '' && hash_equals($stored, $token);
    }

    /** Verify the current request or abort with 419. */
    public static function check(Request $request): void
    {
        $method = $request->method();
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->input('csrf_token') ?? $request->header('X-CSRF-Token');
            if (!self::verify($token)) {
                http_response_code(419);
                if ($request->wantsJson()) {
                    header('Content-Type: application/json');
                    echo json_encode(['error' => 'CSRF token mismatch or expired. Please refresh and try again.']);
                } else {
                    echo 'CSRF token mismatch or expired. Please go back, refresh the page and try again.';
                }
                exit;
            }
        }
    }
}
