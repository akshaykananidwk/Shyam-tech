<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Database;
use App\Services\DemoSeeder;

/**
 * One-click demo catalogue tools. Generates 100+ products with server-side
 * placeholder images so the whole store can be showcased instantly.
 */
final class DemoController extends Controller
{
    public function index(): string
    {
        $db = Database::instance();
        return $this->adminView('admin/system/demo', [
            'title'        => 'Demo Data',
            'demoProducts' => (int) $db->scalar("SELECT COUNT(*) FROM products WHERE sku LIKE 'DEMO-%'"),
            'totalProducts'=> (int) $db->scalar('SELECT COUNT(*) FROM products'),
            'gdAvailable'  => extension_loaded('gd'),
        ]);
    }

    public function seed(): string
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        try {
            $seeder = new DemoSeeder(BASE_PATH);
            $counts = $seeder->run();
            Session::flash('success', sprintf(
                'Demo catalogue loaded: %d products, %d variants, %d images created (%d old demo items replaced).',
                $counts['products'], $counts['variants'], $counts['images'], $counts['cleared']
            ));
        } catch (\Throwable $e) {
            Session::flash('error', 'Demo seeding failed: ' . $e->getMessage());
        }
        $this->redirect('/admin/demo');
    }

    public function clear(): string
    {
        try {
            $removed = (new DemoSeeder(BASE_PATH))->clearExisting();
            Session::flash('success', "Removed {$removed} demo product(s) and their images.");
        } catch (\Throwable $e) {
            Session::flash('error', 'Could not clear demo data: ' . $e->getMessage());
        }
        $this->redirect('/admin/demo');
    }
}
