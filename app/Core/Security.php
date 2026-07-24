<?php
/**
 * Security helpers: XSS escaping, input sanitisation, password hashing,
 * AES-256 encryption for sensitive settings (e.g. GitHub token), and
 * secure file-upload validation.
 */

declare(strict_types=1);

namespace App\Core;

final class Security
{
    /** HTML-escape a value for safe output (XSS protection). */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Sanitise a plain string: trim and strip control characters. */
    public static function clean(?string $value): string
    {
        $value = trim((string) $value);
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }

    public static function cleanEmail(?string $value): string
    {
        return filter_var(trim((string) $value), FILTER_SANITIZE_EMAIL) ?: '';
    }

    public static function isEmail(?string $value): bool
    {
        return filter_var((string) $value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** bcrypt password hashing. */
    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    /**
     * AES-256-GCM encryption for at-rest secrets. The APP_KEY is a 32-byte
     * key stored in .env (base64). Returns base64(iv|tag|cipher).
     */
    public static function encrypt(string $plaintext, string $appKey): string
    {
        $key = self::deriveKey($appKey);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        return base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $payload, string $appKey): ?string
    {
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 28) {
            return null;
        }
        $key = self::deriveKey($appKey);
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    private static function deriveKey(string $appKey): string
    {
        // Accept "base64:...." format or a raw key.
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
        }
        // Otherwise derive a stable 32-byte key.
        return hash('sha256', $appKey, true);
    }

    /**
     * Validate an uploaded file against allowed MIME types and a max size.
     * Returns [ok, errorMessage].
     *
     * @param array{name:string,type:string,tmp_name:string,error:int,size:int} $file
     * @param array<int,string> $allowedExt
     * @return array{0:bool,1:string}
     */
    public static function validateUpload(array $file, array $allowedExt, int $maxBytes): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [false, 'File upload error code ' . ($file['error'] ?? 'unknown') . '.'];
        }
        if ($file['size'] > $maxBytes) {
            return [false, 'File exceeds the maximum allowed size.'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return [false, 'File type ".' . $ext . '" is not allowed.'];
        }
        // Verify the real MIME type from file content, not the client-supplied type.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        $allowedMimes = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'csv' => 'text/plain',
            'pdf' => 'application/pdf',
        ];
        if (isset($allowedMimes[$ext])) {
            $expected = $allowedMimes[$ext];
            if ($ext === 'csv') {
                // CSV can be reported as text/plain, text/csv, or application/csv.
                if (!in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'], true)) {
                    return [false, 'CSV MIME type mismatch (' . $mime . ').'];
                }
            } elseif ($mime !== $expected) {
                return [false, 'File content does not match its extension (' . $mime . ').'];
            }
        }
        return [true, ''];
    }

    /** Generate a safe, unique filename preserving the extension. */
    public static function safeFilename(string $originalName): string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?? 'dat';
        return date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . ($ext ? '.' . $ext : '');
    }
}
