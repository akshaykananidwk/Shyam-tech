<?php
/** Admin panel users with roles: super_admin, manager, staff. */

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class AdminUser extends Model
{
    protected string $table = 'admin_users';
    protected array $fillable = [
        'name', 'email', 'password', 'role', 'is_active', 'last_login_at',
    ];

    public const ROLES = ['super_admin' => 'Super Admin', 'manager' => 'Manager', 'staff' => 'Staff'];
}
