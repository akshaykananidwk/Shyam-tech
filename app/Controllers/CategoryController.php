<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Brand;

final class CategoryController extends Controller
{
    public function show(array $params): string
    {
        $slug = (string) ($params['slug'] ?? '');
        $categoryModel = new Category();
        $category = $categoryModel->bySlug($slug);
        if (!$category) {
            Response::abort(404, 'Category not found.');
        }

        $categoryIds = $categoryModel->descendantIds((int) $category['id']);
        $page = max(1, $this->request->int('page', 1));

        $filters = [
            'category_ids' => $categoryIds,
            'brand_id'     => $this->request->int('brand', 0) ?: null,
            'min_price'    => $this->request->query('min_price', ''),
            'max_price'    => $this->request->query('max_price', ''),
            'size'         => $this->request->str('size'),
            'color'        => $this->request->str('color'),
            'material'     => $this->request->str('material'),
            'min_rating'   => $this->request->query('rating', ''),
            'sort'         => $this->request->str('sort'),
        ];

        $result = (new Product())->browse($filters, $page, 12);

        return $this->view('category/show', [
            'title'      => $category['name'],
            'category'   => $category,
            'children'   => $categoryModel->children((int) $category['id']),
            'products'   => $result['items'],
            'total'      => $result['total'],
            'page'       => $page,
            'perPage'    => 12,
            'filters'    => $filters,
            'facets'     => (new ProductVariant())->distinctAttributes(),
            'brands'     => (new Brand())->active(),
        ]);
    }
}
