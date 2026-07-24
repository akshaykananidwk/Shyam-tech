<?php
/**
 * Authentication for both storefront customers and admin panel users.
 * State is kept in the session; passwords are verified with bcrypt.
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use App\Models\AdminUser;

final class Auth
{
    // ---- Customer auth ----

    public static function attempt(string $email, string $password): bool
    {
        $user = (new User())->findBy('email', $email);
        if ($user && (int) $user['is_active'] === 1 && Security::verifyPassword($password, $user['password'])) {
            Session::regenerate();
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            return true;
        }
        return false;
    }

    public static function loginById(int $id): void
    {
        Session::regenerate();
        $_SESSION['user_id'] = $id;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return (new User())->find((int) $_SESSION['user_id']);
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
    }

    // ---- Admin auth ----

    public static function adminAttempt(string $email, string $password): bool
    {
        $admin = (new AdminUser())->findBy('email', $email);
        if ($admin && (int) $admin['is_active'] === 1 && Security::verifyPassword($password, $admin['password'])) {
            Session::regenerate();
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_role'] = $admin['role'];
            (new AdminUser())->update((int) $admin['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
            return true;
        }
        return false;
    }

    public static function adminCheck(): bool
    {
        return isset($_SESSION['admin_id']);
    }

    public static function adminId(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    }

    public static function adminRole(): string
    {
        return $_SESSION['admin_role'] ?? 'staff';
    }

    public static function adminUser(): ?array
    {
        if (!self::adminCheck()) {
            return null;
        }
        return (new AdminUser())->find((int) $_SESSION['admin_id']);
    }

    public static function adminLogout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
    }
}
