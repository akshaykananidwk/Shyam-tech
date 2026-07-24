<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Models\Product;
use App\Models\Category;
use App\Models\Review;

final class ProductController extends Controller
{
    public function show(array $params): string
    {
        $slug = (string) ($params['slug'] ?? '');
        $productModel = new Product();
        $product = $productModel->bySlug($slug);
        if (!$product) {
            Response::abort(404, 'Product not found.');
        }

        $reviewModel = new Review();
        $customization = null;
        if (!empty($product['customization_config'])) {
            $customization = json_decode((string) $product['customization_config'], true);
        }

        return $this->view('product/show', [
            'title'         => $product['name'],
            'product'       => $product,
            'images'        => $productModel->images((int) $product['id']),
            'variants'      => $productModel->variants((int) $product['id']),
            'category'      => (new Category())->find((int) $product['category_id']),
            'related'       => $productModel->related((int) $product['id'], (int) $product['category_id']),
            'reviews'       => $reviewModel->approvedForProduct((int) $product['id']),
            'reviewSummary' => $reviewModel->summary((int) $product['id']),
            'customization' => $customization,
        ]);
    }

    public function review(array $params): string
    {
        $slug = (string) ($params['slug'] ?? '');
        $product = (new Product())->bySlug($slug);
        if (!$product) {
            Response::abort(404);
        }

        $errors = $this->validate($this->request->all(), [
            'author_name' => 'required|max:120',
            'rating'      => 'required|numeric',
            'body'        => 'required|max:2000',
        ]);
        if ($errors) {
            Session::flash('error', reset($errors));
            $this->back();
        }

        (new Review())->create([
            'product_id'  => (int) $product['id'],
            'user_id'     => \App\Core\Auth::id(),
            'author_name' => $this->request->str('author_name'),
            'rating'      => max(1, min(5, $this->request->int('rating', 5))),
            'title'       => $this->request->str('title'),
            'body'        => $this->request->str('body'),
            'is_approved' => 0, // pending moderation
        ]);
        Session::flash('success', 'Thank you! Your review will appear after approval.');
        $this->back();
    }
}
