<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Database;

final class PageController extends Controller
{
    public function show(array $params): string
    {
        $slug = (string) ($params['slug'] ?? '');
        $page = Database::instance()->first('SELECT * FROM pages WHERE slug = ? AND is_active = 1', [$slug]);
        if (!$page) {
            Response::abort(404, 'Page not found.');
        }
        return $this->view('static/page', ['title' => $page['title'], 'page' => $page]);
    }
}
