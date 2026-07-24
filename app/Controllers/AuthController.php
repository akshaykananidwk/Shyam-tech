<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Security;
use App\Core\Mailer;
use App\Models\User;

final class AuthController extends Controller
{
    public function showLogin(): string
    {
        return $this->view('auth/login', ['title' => 'Login']);
    }

    public function login(): string
    {
        $email = Security::cleanEmail($this->request->str('email'));
        $password = (string) $this->request->input('password', '');
        if (Auth::attempt($email, $password)) {
            $intended = Session::get('_intended', '/account');
            Session::forget('_intended');
            $this->redirect($intended);
        }
        Session::flash('error', 'Invalid email or password.');
        Session::set('_old', ['email' => $email]);
        $this->redirect('/login');
    }

    public function showRegister(): string
    {
        return $this->view('auth/register', ['title' => 'Create account']);
    }

    public function register(): string
    {
        $data = $this->request->all();
        $errors = $this->validate($data, [
            'name'     => 'required|max:120',
            'email'    => 'required|email',
            'phone'    => 'required|min:8|max:20',
            'password' => 'required|min:6|max:100',
        ]);

        $userModel = new User();
        $email = Security::cleanEmail((string) $this->request->str('email'));
        if (!$errors && $userModel->findBy('email', $email)) {
            $errors['email'] = 'This email is already registered.';
        }
        if ($errors) {
            Session::flash('error', reset($errors));
            Session::set('_old', ['name' => $this->request->str('name'), 'email' => $email, 'phone' => $this->request->str('phone')]);
            $this->redirect('/register');
        }

        $otp = (string) random_int(100000, 999999);
        $userId = $userModel->create([
            'name'           => $this->request->str('name'),
            'email'          => $email,
            'phone'          => $this->request->str('phone'),
            'password'       => Security::hashPassword((string) $this->request->input('password')),
            'is_active'      => 1,
            'otp_code'       => $otp,
            'otp_expires_at' => date('Y-m-d H:i:s', time() + 600),
        ]);

        // Send OTP (email). SMS gateway can be wired similarly from settings.
        Mailer::send($email, $this->request->str('name'), 'Your S.M. verification code',
            '<p>Your one-time verification code is <strong>' . $otp . '</strong>. It expires in 10 minutes.</p>');

        Auth::loginById($userId);
        Session::set('pending_otp_user', $userId);
        Session::flash('info', 'We sent a verification code to your email. Enter it to verify your account.');
        $this->redirect('/account');
    }

    public function verifyOtp(): string
    {
        $userId = (int) Session::get('pending_otp_user', 0);
        if (!$userId) {
            $this->json(['ok' => false, 'message' => 'No pending verification.'], 422);
        }
        $user = (new User())->find($userId);
        $code = $this->request->str('otp');
        if ($user && $user['otp_code'] === $code && strtotime((string) $user['otp_expires_at']) >= time()) {
            (new User())->update($userId, ['email_verified_at' => date('Y-m-d H:i:s'), 'otp_code' => null]);
            Session::forget('pending_otp_user');
            $this->json(['ok' => true, 'message' => 'Account verified.']);
        }
        $this->json(['ok' => false, 'message' => 'Invalid or expired code.'], 422);
    }

    public function showForgot(): string
    {
        return $this->view('auth/forgot', ['title' => 'Forgot password']);
    }

    public function sendReset(): string
    {
        $email = Security::cleanEmail($this->request->str('email'));
        $user = (new User())->findBy('email', $email);
        // Always show the same message to avoid leaking which emails exist.
        if ($user) {
            $token = Security::randomToken(24);
            (new User())->update((int) $user['id'], [
                'reset_token'      => $token,
                'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $link = base_url('/reset-password?token=' . $token . '&email=' . urlencode($email));
            Mailer::send($email, $user['name'], 'Reset your S.M. password',
                '<p>Click to reset your password (valid 1 hour):</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>');
        }
        Session::flash('info', 'If that email exists, a reset link has been sent.');
        $this->redirect('/forgot-password');
    }

    public function showReset(): string
    {
        return $this->view('auth/reset', [
            'title' => 'Reset password',
            'token' => $this->request->str('token'),
            'email' => Security::cleanEmail($this->request->str('email')),
        ]);
    }

    public function reset(): string
    {
        $email = Security::cleanEmail($this->request->str('email'));
        $token = $this->request->str('token');
        $password = (string) $this->request->input('password', '');
        $user = (new User())->findBy('email', $email);

        if (!$user || !$user['reset_token'] || !hash_equals((string) $user['reset_token'], $token)
            || strtotime((string) $user['reset_expires_at']) < time()) {
            Session::flash('error', 'This reset link is invalid or has expired.');
            $this->redirect('/forgot-password');
        }
        if (strlen($password) < 6) {
            Session::flash('error', 'Password must be at least 6 characters.');
            $this->back();
        }
        (new User())->update((int) $user['id'], [
            'password'         => Security::hashPassword($password),
            'reset_token'      => null,
            'reset_expires_at' => null,
        ]);
        Session::flash('success', 'Password updated. Please log in.');
        $this->redirect('/login');
    }

    public function logout(): string
    {
        Auth::logout();
        Session::flash('info', 'You have been logged out.');
        $this->redirect('/');
    }
}
