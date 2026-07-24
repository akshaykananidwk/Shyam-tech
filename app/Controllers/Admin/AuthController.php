<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Security;

final class AuthController extends Controller
{
    public function showLogin(): string
    {
        if (Auth::adminCheck()) {
            $this->redirect('/admin');
        }
        return $this->view('admin/auth/login', ['title' => 'Admin Login'], null);
    }

    public function login(): string
    {
        $email = Security::cleanEmail($this->request->str('email'));
        $password = (string) $this->request->input('password', '');

        // Basic brute-force throttle per session.
        $attempts = (int) Session::get('_admin_login_attempts', 0);
        if ($attempts >= 8) {
            Session::flash('error', 'Too many attempts. Please wait a minute and try again.');
            $this->redirect('/admin/login');
        }

        if (Auth::adminAttempt($email, $password)) {
            Session::forget('_admin_login_attempts');
            $intended = Session::get('_admin_intended', '/admin');
            Session::forget('_admin_intended');
            $this->redirect($intended);
        }

        Session::set('_admin_login_attempts', $attempts + 1);
        Session::flash('error', 'Invalid credentials.');
        $this->redirect('/admin/login');
    }

    public function logout(): string
    {
        Auth::adminLogout();
        $this->redirect('/admin/login');
    }
}
