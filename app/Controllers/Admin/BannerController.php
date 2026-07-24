<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Security;
use App\Models\Banner;

final class BannerController extends Controller
{
    public function index(): string
    {
        return $this->adminView('admin/banners/index', [
            'title'   => 'Banners & Sliders',
            'banners' => (new Banner())->all('position, sort_order'),
        ]);
    }

    public function store(): string
    {
        $imagePath = '';
        $file = $this->request->file('image');
        if ($file && ($file['error'] ?? 4) === 0) {
            [$ok, $err] = Security::validateUpload($file, ['jpg', 'jpeg', 'png', 'webp'], 5 * 1024 * 1024);
            if (!$ok) {
                Session::flash('error', $err);
                $this->back();
            }
            $name = Security::safeFilename($file['name']);
            $dir = BASE_PATH . '/public/uploads/settings';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                $imagePath = 'settings/' . $name;
            }
        }
        if ($imagePath === '') {
            Session::flash('error', 'A banner image is required.');
            $this->back();
        }
        (new Banner())->create([
            'title'      => $this->request->str('title'),
            'subtitle'   => $this->request->str('subtitle'),
            'image'      => $imagePath,
            'link'       => $this->request->str('link'),
            'position'   => $this->request->str('position') ?: 'home_slider',
            'sort_order' => $this->request->int('sort_order'),
            'is_active'  => $this->request->int('is_active', 1) ? 1 : 0,
        ]);
        Session::flash('success', 'Banner added.');
        $this->back();
    }

    public function destroy(array $params): string
    {
        (new Banner())->delete((int) $params['id']);
        Session::flash('success', 'Banner deleted.');
        $this->back();
    }
}
