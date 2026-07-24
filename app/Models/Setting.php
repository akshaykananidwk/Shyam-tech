<?php
/**
 * Key/value settings store. All site configuration (logo, currency, SMTP,
 * payment keys, WhatsApp number, GitHub token, etc.) lives in the DB so the
 * admin never has to edit files. Sensitive values are stored encrypted.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use App\Core\Security;
use App\Core\Env;

final class Setting extends Model
{
    protected string $table = 'settings';

    /** @var array<string,mixed>|null request-level cache */
    private static ?array $cache = null;

    /** Keys whose values are encrypted at rest (AES-256). */
    private const ENCRYPTED = [
        'razorpay_key_secret',
        'github_token',
        'smtp_pass',
    ];

    private static function load(): void
    {
        if (self::$cache !== null) {
            return;
        }
        self::$cache = [];
        try {
            $rows = Database::instance()->select('SELECT setting_key, setting_value FROM settings');
        } catch (\Throwable $e) {
            self::$cache = [];
            return;
        }
        $appKey = (string) Env::get('APP_KEY', '');
        foreach ($rows as $row) {
            $key = $row['setting_key'];
            $val = $row['setting_value'];
            if (in_array($key, self::ENCRYPTED, true) && $val !== null && $val !== '') {
                $decrypted = Security::decrypt($val, $appKey);
                $val = $decrypted ?? '';
            }
            self::$cache[$key] = $val;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::load();
        return self::$cache[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $appKey = (string) Env::get('APP_KEY', '');
        $stored = (string) $value;
        if (in_array($key, self::ENCRYPTED, true) && $stored !== '') {
            $stored = Security::encrypt($stored, $appKey);
        }

        $db = Database::instance();
        $exists = $db->scalar('SELECT COUNT(*) FROM settings WHERE setting_key = ?', [$key]);
        if ($exists) {
            $db->execute('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [$stored, $key]);
        } else {
            $db->execute('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)', [$key, $stored]);
        }
        // Invalidate cache.
        self::$cache = null;
    }

    /** @param array<string,mixed> $pairs */
    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $k => $v) {
            self::set($k, $v);
        }
    }

    /** Return all settings as an associative array (decrypted). */
    public static function allPairs(): array
    {
        self::load();
        return self::$cache ?? [];
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
