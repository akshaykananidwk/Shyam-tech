<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Banner;

final class HomeController extends Controller
{
    public function index(): string
    {
        $product = new Product();
        $data = [
            'title'       => (string) setting('site_name', 'S.M.') . ' — ' . setting('site_tagline', 'Store'),
            'sliders'     => (new Banner())->byPosition('home_slider'),
            'categories'  => (new Category())->roots(),
            'featured'    => $product->collection('is_featured', 8),
            'newArrivals' => $product->collection('is_new', 8),
            'bestSellers' => $product->collection('is_best_seller', 8),
            'deals'       => $product->collection('is_deal', 4),
        ];
        return $this->view('home/index', $data);
    }
}
