<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Security;
use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;

final class CartController extends Controller
{
    public function index(): string
    {
        return $this->view('cart/index', [
            'title' => 'Your Cart',
            'cart'  => Cart::detailed(),
        ]);
    }

    public function add(): string
    {
        $productId = $this->request->int('product_id');
        $variantId = $this->request->int('variant_id');
        $qty = max(1, $this->request->int('qty', 1));

        $product = (new Product())->find($productId);
        if (!$product) {
            $this->json(['ok' => false, 'message' => 'Product not found.'], 404);
        }

        // Collect + validate customization for customizable products.
        $customization = [];
        if ((int) $product['is_customizable'] === 1 && !empty($product['customization_config'])) {
            $config = json_decode((string) $product['customization_config'], true) ?: [];
            $customization = $this->collectCustomization($config);
            if (isset($customization['__error'])) {
                $this->json(['ok' => false, 'message' => $customization['__error']], 422);
            }
        }

        // Stock check against the variant if one was chosen.
        if ($variantId) {
            $variant = (new ProductVariant())->find($variantId);
            if (!$variant || (int) $variant['stock'] < $qty) {
                $this->json(['ok' => false, 'message' => 'Selected option is out of stock.'], 422);
            }
        }

        Cart::add($productId, $variantId, $qty, $customization);
        $this->json([
            'ok'      => true,
            'message' => 'Added to cart.',
            'count'   => Cart::count(),
        ]);
    }

    public function update(): string
    {
        $key = $this->request->str('key');
        $qty = $this->request->int('qty', 1);
        Cart::updateQty($key, $qty);
        $cart = Cart::detailed();
        $this->json(['ok' => true, 'count' => Cart::count(), 'subtotal' => $cart['subtotal'], 'tax' => $cart['tax']]);
    }

    public function remove(): string
    {
        Cart::remove($this->request->str('key'));
        $cart = Cart::detailed();
        $this->json(['ok' => true, 'count' => Cart::count(), 'subtotal' => $cart['subtotal']]);
    }

    public function count(): string
    {
        $this->json(['count' => Cart::count()]);
    }

    /**
     * Validate + store the customization inputs. Text is sanitised; uploaded
     * images are validated (type + size) and moved to /uploads/customization.
     * @param array $config
     * @return array<string,mixed>
     */
    private function collectCustomization(array $config): array
    {
        $out = [];
        foreach ($config['fields'] ?? [] as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $required = !empty($field['required']);
            $type = $field['type'] ?? 'text';

            if ($type === 'image') {
                $file = $this->request->file('custom_' . $key);
                if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    if ($required) {
                        return ['__error' => ($field['label'] ?? $key) . ' image is required.'];
                    }
                    continue;
                }
                [$ok, $err] = Security::validateUpload($file, ['jpg', 'jpeg', 'png', 'webp'], 4 * 1024 * 1024);
                if (!$ok) {
                    return ['__error' => $err];
                }
                $name = Security::safeFilename($file['name']);
                $destDir = BASE_PATH . '/public/uploads/customization';
                if (!is_dir($destDir)) {
                    @mkdir($destDir, 0775, true);
                }
                if (move_uploaded_file($file['tmp_name'], $destDir . '/' . $name)) {
                    $out[$key] = 'customization/' . $name;
                }
            } else {
                $value = Security::clean((string) $this->request->input('custom_' . $key, ''));
                $max = (int) ($field['max'] ?? 255);
                if ($max > 0) {
                    $value = mb_substr($value, 0, $max);
                }
                if ($required && $value === '') {
                    return ['__error' => ($field['label'] ?? $key) . ' is required.'];
                }
                if ($value !== '') {
                    $out[$key] = $value;
                }
            }
        }
        return $out;
    }
}
