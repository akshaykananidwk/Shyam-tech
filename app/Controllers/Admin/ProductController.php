<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Security;
use App\Core\Response;
use App\Core\Database;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Category;
use App\Models\Brand;

final class ProductController extends Controller
{
    public function index(): string
    {
        $page = max(1, $this->request->int('page', 1));
        $search = $this->request->str('q');
        $result = (new Product())->paginateAdmin($page, 20, $search);
        return $this->adminView('admin/products/index', [
            'title'    => 'Products',
            'products' => $result['items'],
            'total'    => $result['total'],
            'page'     => $page,
            'perPage'  => 20,
            'search'   => $search,
        ]);
    }

    public function create(): string
    {
        return $this->adminView('admin/products/form', [
            'title'      => 'Add Product',
            'product'    => null,
            'categories' => (new Category())->tree(),
            'brands'     => (new Brand())->all('name'),
            'variants'   => [],
            'images'     => [],
        ]);
    }

    public function edit(array $params): string
    {
        $productModel = new Product();
        $product = $productModel->find((int) $params['id']);
        if (!$product) {
            Response::abort(404);
        }
        return $this->adminView('admin/products/form', [
            'title'      => 'Edit Product',
            'product'    => $product,
            'categories' => (new Category())->tree(),
            'brands'     => (new Brand())->all('name'),
            'variants'   => $productModel->variants((int) $product['id'], false),
            'images'     => $productModel->images((int) $product['id']),
        ]);
    }

    public function store(): string
    {
        $id = (new Product())->create($this->collect());
        Session::flash('success', 'Product created. Now add variants and images.');
        $this->redirect('/admin/products/' . $id . '/edit');
    }

    public function update(array $params): string
    {
        (new Product())->update((int) $params['id'], $this->collect(true));
        Session::flash('success', 'Product updated.');
        $this->redirect('/admin/products/' . (int) $params['id'] . '/edit');
    }

    public function destroy(array $params): string
    {
        (new Product())->delete((int) $params['id']);
        Session::flash('success', 'Product deleted.');
        $this->redirect('/admin/products');
    }

    // ---- Variants ----

    public function saveVariant(array $params): string
    {
        $productId = (int) $params['id'];
        $model = new ProductVariant();
        $data = [
            'product_id' => $productId,
            'sku'        => $this->request->str('sku'),
            'size'       => $this->request->str('size'),
            'color'      => $this->request->str('color'),
            'material'   => $this->request->str('material'),
            'design'     => $this->request->str('design'),
            'price'      => $this->request->float('price'),
            'stock'      => $this->request->int('stock'),
            'is_active'  => $this->request->int('is_active', 1) ? 1 : 0,
        ];
        $vid = $this->request->int('variant_id');
        if ($vid) {
            $model->update($vid, $data);
        } else {
            $model->create($data);
        }
        Session::flash('success', 'Variant saved.');
        $this->back();
    }

    public function deleteVariant(array $params): string
    {
        (new ProductVariant())->delete((int) $params['vid']);
        Session::flash('success', 'Variant removed.');
        $this->back();
    }

    // ---- Images ----

    public function uploadImage(array $params): string
    {
        $productId = (int) $params['id'];
        $file = $this->request->file('image');
        if (!$file) {
            Session::flash('error', 'No image selected.');
            $this->back();
        }
        [$ok, $err] = Security::validateUpload($file, ['jpg', 'jpeg', 'png', 'webp'], 5 * 1024 * 1024);
        if (!$ok) {
            Session::flash('error', $err);
            $this->back();
        }
        $name = Security::safeFilename($file['name']);
        $dir = BASE_PATH . '/public/uploads/products';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            $rel = 'products/' . $name;
            Database::instance()->execute(
                'INSERT INTO product_images (product_id, path, sort_order) VALUES (?,?,0)',
                [$productId, $rel]
            );
            // First image becomes the thumbnail if none set.
            $product = (new Product())->find($productId);
            if ($product && empty($product['thumbnail'])) {
                (new Product())->update($productId, ['thumbnail' => $rel]);
            }
            Session::flash('success', 'Image uploaded.');
        } else {
            Session::flash('error', 'Upload failed.');
        }
        $this->back();
    }

    public function deleteImage(array $params): string
    {
        $db = Database::instance();
        $img = $db->first('SELECT * FROM product_images WHERE id = ?', [(int) $params['iid']]);
        if ($img) {
            $path = BASE_PATH . '/public/uploads/' . $img['path'];
            if (is_file($path)) {
                @unlink($path);
            }
            $db->execute('DELETE FROM product_images WHERE id = ?', [(int) $params['iid']]);
        }
        Session::flash('success', 'Image removed.');
        $this->back();
    }

    // ---- CSV export / import (bulk) ----

    public function exportCsv(): string
    {
        $rows = Database::instance()->select('SELECT * FROM products ORDER BY id');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="products_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        $columns = ['id', 'category_id', 'brand_id', 'name', 'slug', 'sku', 'short_description',
            'base_price', 'sale_price', 'tax_percent', 'stock', 'is_customizable',
            'wholesale_enabled', 'wholesale_min_qty', 'wholesale_price', 'status'];
        fputcsv($out, $columns);
        foreach ($rows as $r) {
            fputcsv($out, array_map(static fn($c) => $r[$c] ?? '', $columns));
        }
        fclose($out);
        exit;
    }

    public function importCsv(): string
    {
        $file = $this->request->file('csv');
        if (!$file) {
            Session::flash('error', 'Choose a CSV file.');
            $this->back();
        }
        [$ok, $err] = Security::validateUpload($file, ['csv'], 8 * 1024 * 1024);
        if (!$ok) {
            Session::flash('error', $err);
            $this->back();
        }
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle === false) {
            Session::flash('error', 'Could not read the file.');
            $this->back();
        }
        $header = fgetcsv($handle);
        $created = 0;
        $updated = 0;
        $productModel = new Product();
        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);
            if (!$data || empty($data['name'])) {
                continue;
            }
            $payload = [
                'category_id'       => (int) ($data['category_id'] ?? 0),
                'brand_id'          => !empty($data['brand_id']) ? (int) $data['brand_id'] : null,
                'name'              => Security::clean($data['name']),
                'slug'              => !empty($data['slug']) ? slugify($data['slug']) : slugify($data['name']),
                'sku'               => Security::clean($data['sku'] ?? ''),
                'short_description' => Security::clean($data['short_description'] ?? ''),
                'base_price'        => (float) ($data['base_price'] ?? 0),
                'sale_price'        => $data['sale_price'] !== '' ? (float) $data['sale_price'] : null,
                'tax_percent'       => (float) ($data['tax_percent'] ?? 0),
                'stock'             => (int) ($data['stock'] ?? 0),
                'is_customizable'   => (int) ($data['is_customizable'] ?? 0),
                'wholesale_enabled' => (int) ($data['wholesale_enabled'] ?? 0),
                'wholesale_min_qty' => (int) ($data['wholesale_min_qty'] ?? 10),
                'wholesale_price'   => $data['wholesale_price'] !== '' ? (float) $data['wholesale_price'] : null,
                'status'            => in_array($data['status'] ?? 'published', ['draft', 'published'], true) ? $data['status'] : 'published',
            ];
            if (!empty($data['id']) && $productModel->find((int) $data['id'])) {
                $productModel->update((int) $data['id'], $payload);
                $updated++;
            } else {
                $productModel->create($payload);
                $created++;
            }
        }
        fclose($handle);
        Session::flash('success', "Import complete: {$created} created, {$updated} updated.");
        $this->redirect('/admin/products');
    }

    /** @return array<string,mixed> */
    private function collect(bool $isUpdate = false): array
    {
        $name = $this->request->str('name');
        $slug = $this->request->str('slug');
        $data = [
            'category_id'       => $this->request->int('category_id'),
            'brand_id'          => $this->request->int('brand_id') ?: null,
            'name'              => $name,
            'slug'              => $slug !== '' ? slugify($slug) : slugify($name),
            'sku'               => $this->request->str('sku'),
            'short_description' => $this->request->str('short_description'),
            'description'       => (string) $this->request->input('description', ''),
            'base_price'        => $this->request->float('base_price'),
            'sale_price'        => $this->request->input('sale_price') !== '' ? $this->request->float('sale_price') : null,
            'tax_percent'       => $this->request->float('tax_percent'),
            'hsn_code'          => $this->request->str('hsn_code'),
            'is_customizable'   => $this->request->int('is_customizable') ? 1 : 0,
            'customization_config' => $this->request->input('customization_config') ?: null,
            'is_featured'       => $this->request->int('is_featured') ? 1 : 0,
            'is_new'            => $this->request->int('is_new') ? 1 : 0,
            'is_best_seller'    => $this->request->int('is_best_seller') ? 1 : 0,
            'is_deal'           => $this->request->int('is_deal') ? 1 : 0,
            'deal_price'        => $this->request->input('deal_price') !== '' ? $this->request->float('deal_price') : null,
            'deal_ends_at'      => $this->request->str('deal_ends_at') ?: null,
            'wholesale_enabled' => $this->request->int('wholesale_enabled') ? 1 : 0,
            'wholesale_min_qty' => $this->request->int('wholesale_min_qty', 10),
            'wholesale_price'   => $this->request->input('wholesale_price') !== '' ? $this->request->float('wholesale_price') : null,
            'stock'             => $this->request->int('stock'),
            'status'            => $this->request->str('status') === 'draft' ? 'draft' : 'published',
            'meta_title'        => $this->request->str('meta_title'),
            'meta_description'  => $this->request->str('meta_description'),
        ];
        if ($isUpdate) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        // Validate customization JSON if provided.
        if ($data['customization_config']) {
            json_decode((string) $data['customization_config']);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $data['customization_config'] = null;
            }
        }
        return $data;
    }
}
