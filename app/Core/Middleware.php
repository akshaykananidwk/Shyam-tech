<?php
/**
 * Route middleware: authentication guards for customer and admin areas,
 * plus role checks for the admin panel.
 */

declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function run(string $name, Request $request): void
    {
        [$name, $param] = array_pad(explode(':', $name, 2), 2, null);

        switch ($name) {
            case 'auth':
                if (!Auth::check()) {
                    Session::flash('info', 'Please log in to continue.');
                    Session::set('_intended', $request->uri());
                    Response::redirect(base_url('/login'));
                }
                break;

            case 'guest':
                if (Auth::check()) {
                    Response::redirect(base_url('/account'));
                }
                break;

            case 'admin':
                if (!Auth::adminCheck()) {
                    Session::set('_admin_intended', $request->uri());
                    Response::redirect(base_url('/admin/login'));
                }
                break;

            case 'role':
                // param is a comma-separated list of allowed roles.
                if (!Auth::adminCheck()) {
                    Response::redirect(base_url('/admin/login'));
                }
                $allowed = array_map('trim', explode(',', (string) $param));
                if (!in_array(Auth::adminRole(), $allowed, true) && Auth::adminRole() !== 'super_admin') {
                    Response::abort(403, 'You do not have permission to access this section.');
                }
                break;
        }
    }
}
