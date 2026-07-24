<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

final class SearchController extends Controller
{
    public function index(): string
    {
        $q = $this->request->str('q');
        $page = max(1, $this->request->int('page', 1));
        $result = (new Product())->browse(['search' => $q, 'sort' => $this->request->str('sort')], $page, 12);

        return $this->view('category/show', [
            'title'    => 'Search: ' . $q,
            'category' => ['name' => 'Search results for “' . $q . '”', 'id' => 0, 'description' => ''],
            'children' => [],
            'products' => $result['items'],
            'total'    => $result['total'],
            'page'     => $page,
            'perPage'  => 12,
            'filters'  => ['search' => $q],
            'facets'   => ['size' => [], 'color' => [], 'material' => []],
            'brands'   => [],
            'searchMode' => true,
        ]);
    }

    /** JSON auto-suggestions for the header search box. */
    public function suggest(): string
    {
        $term = $this->request->str('q');
        if (mb_strlen($term) < 2) {
            $this->json(['items' => []]);
        }
        $items = (new Product())->suggest($term, 8);
        $out = array_map(static fn($p) => [
            'name'  => $p['name'],
            'slug'  => $p['slug'],
            'url'   => base_url('product/' . $p['slug']),
            'thumb' => upload_url((string) ($p['thumbnail'] ?? '')),
        ], $items);
        $this->json(['items' => $out]);
    }
}
