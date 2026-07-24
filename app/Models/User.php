<?php
/** Customer accounts. */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name', 'email', 'phone', 'password', 'is_active',
        'otp_code', 'otp_expires_at', 'email_verified_at', 'reset_token', 'reset_expires_at',
    ];

    /** @return array<int,array<string,mixed>> */
    public function paginate(int $page, int $perPage, string $search = ''): array
    {
        $offset = ($page - 1) * $perPage;
        if ($search !== '') {
            $like = '%' . $search . '%';
            return $this->db()->select(
                'SELECT * FROM users WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?',
                [$like, $like, $like, $perPage, $offset]
            );
        }
        return $this->db()->select(
            'SELECT * FROM users ORDER BY id DESC LIMIT ? OFFSET ?',
            [$perPage, $offset]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function addresses(int $userId): array
    {
        return $this->db()->select(
            'SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC',
            [$userId]
        );
    }
}
