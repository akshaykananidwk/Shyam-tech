<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Security;
use App\Core\Auth;
use App\Models\Setting;
use App\Models\AdminUser;

final class SettingController extends Controller
{
    /** Setting keys the admin form is allowed to write. */
    private const ALLOWED = [
        'site_name', 'site_tagline', 'currency_symbol', 'currency_code',
        'contact_email', 'contact_phone', 'whatsapp_number', 'address', 'gst_number',
        'default_tax_percent', 'shipping_flat_rate', 'free_shipping_min',
        'cod_enabled', 'razorpay_enabled', 'razorpay_key_id', 'razorpay_key_secret',
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_secure',
        'mail_from_email', 'mail_from_name',
        'facebook_url', 'instagram_url', 'maintenance_message',
    ];

    public function index(): string
    {
        return $this->adminView('admin/settings/index', [
            'title'    => 'Settings',
            'settings' => Setting::allPairs(),
        ]);
    }

    public function save(): string
    {
        foreach (self::ALLOWED as $key) {
            if (!array_key_exists($key, $this->request->all()) && !in_array($key, ['cod_enabled', 'razorpay_enabled'], true)) {
                continue;
            }
            // Never overwrite a stored secret with an empty submission.
            $value = (string) $this->request->input($key, '');
            if (in_array($key, ['razorpay_key_secret', 'smtp_pass'], true) && $value === '') {
                continue;
            }
            if (in_array($key, ['cod_enabled', 'razorpay_enabled'], true)) {
                $value = $this->request->int($key) ? '1' : '0';
            }
            Setting::set($key, Security::clean($value));
        }

        // Logo / favicon uploads.
        foreach (['logo', 'favicon'] as $imgKey) {
            $file = $this->request->file($imgKey);
            if ($file && ($file['error'] ?? 4) === 0) {
                [$ok, $err] = Security::validateUpload($file, ['jpg', 'jpeg', 'png', 'webp', 'gif'], 2 * 1024 * 1024);
                if ($ok) {
                    $name = Security::safeFilename($file['name']);
                    $dir = BASE_PATH . '/public/uploads/settings';
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                        Setting::set($imgKey, 'settings/' . $name);
                    }
                } else {
                    Session::flash('error', $err);
                }
            }
        }

        Setting::flushCache();
        Session::flash('success', 'Settings saved.');
        $this->back();
    }

    // ---- Admin user management (RBAC) ----

    public function admins(): string
    {
        return $this->adminView('admin/settings/admins', [
            'title'  => 'Admin Users',
            'admins' => (new AdminUser())->all('id'),
            'roles'  => AdminUser::ROLES,
        ]);
    }

    public function storeAdmin(): string
    {
        // Only super_admin may create other admins.
        if (Auth::adminRole() !== 'super_admin') {
            Session::flash('error', 'Only a Super Admin can manage admin users.');
            $this->back();
        }
        $email = Security::cleanEmail($this->request->str('email'));
        $model = new AdminUser();
        if ($model->findBy('email', $email)) {
            Session::flash('error', 'An admin with this email already exists.');
            $this->back();
        }
        $password = (string) $this->request->input('password', '');
        if (strlen($password) < 6) {
            Session::flash('error', 'Password must be at least 6 characters.');
            $this->back();
        }
        $role = $this->request->str('role');
        $model->create([
            'name'      => $this->request->str('name'),
            'email'     => $email,
            'password'  => Security::hashPassword($password),
            'role'      => array_key_exists($role, AdminUser::ROLES) ? $role : 'staff',
            'is_active' => 1,
        ]);
        Session::flash('success', 'Admin user created.');
        $this->back();
    }

    public function deleteAdmin(array $params): string
    {
        if (Auth::adminRole() !== 'super_admin') {
            Session::flash('error', 'Only a Super Admin can remove admin users.');
            $this->back();
        }
        $id = (int) $params['id'];
        if ($id === Auth::adminId()) {
            Session::flash('error', 'You cannot delete your own account.');
            $this->back();
        }
        (new AdminUser())->delete($id);
        Session::flash('success', 'Admin user removed.');
        $this->back();
    }
}
