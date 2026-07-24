<?php
/**
 * Demo catalogue seeder. Generates 100+ realistic products across every
 * sub-category (keychains, t-shirts, shoes) — with variants, prices, stock,
 * flags, reviews — and creates a clean placeholder IMAGE per product on the
 * server (self-contained SVG, no external photo dependency, works offline).
 *
 * Triggered one-click from Admin → Demo Data. Idempotent: re-running clears the
 * previous demo set (products with a DEMO- SKU) and its generated images first,
 * so counts never double up. Real (non-demo) products are never touched.
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class DemoSeeder
{
    private string $imageDir;           // absolute path to uploads/products/demo
    private string $imageRel = 'products/demo'; // relative path stored in DB

    /** Sub-categories to fill: slug => [display name, products to create]. */
    private const KEYCHAIN_SUBCATS = [
        'metal-keychain' => 'Metal Keychain',
        'leather-keychain' => 'Leather Keychain',
        'acrylic-keychain' => 'Acrylic Keychain',
        'car-logo-keychain' => 'Car Logo Keychain',
        'bike-keychain' => 'Bike Keychain',
        'smart-bluetooth-keychain' => 'Smart / Anti-Lost Bluetooth Keychain',
        'led-light-keychain' => 'LED Light Keychain',
        'bottle-opener-keychain' => 'Bottle Opener Keychain',
        'multi-tool-keychain' => 'Multi-Tool Keychain',
        'custom-photo-keychain' => 'Custom Photo Keychain',
        'name-number-keychain' => 'Name / Number Plate Keychain',
        'character-keychain' => 'Cartoon / Anime / Movie Character Keychain',
        'wooden-keychain' => 'Wooden Keychain',
        'resin-keychain' => 'Resin Keychain',
        'rubber-pvc-keychain' => 'Rubber / PVC Keychain',
        'beaded-keychain' => 'Beaded Keychain',
        'couple-keychain' => 'Couple Keychain',
        'gift-set-keychain' => 'Gift Set Keychain',
        'corporate-bulk-keychain' => 'Corporate / Bulk Promotional Keychain',
        'keyring-accessories' => 'Keyring / Hook / Carabiner / Lanyard',
    ];
    private const TSHIRT_SUBCATS = [
        'men-t-shirts' => 'Men T-Shirts',
        'women-t-shirts' => 'Women T-Shirts',
        'kids-t-shirts' => 'Kids T-Shirts',
    ];
    private const SHOE_SUBCATS = [
        'sports-shoes' => 'Sports Shoes',
        'running-shoes' => 'Running Shoes',
        'formal-shoes' => 'Formal Shoes',
        'casual-shoes' => 'Casual Shoes',
        'sneakers' => 'Sneakers',
        'sandals' => 'Sandals',
        'slippers' => 'Slippers',
        'kids-shoes' => 'Kids Shoes',
    ];

    private const BRANDS = [
        'honda' => 'Honda', 'hyundai' => 'Hyundai', 'tata' => 'Tata',
        'mahindra' => 'Mahindra', 'maruti-suzuki' => 'Maruti Suzuki',
        'sm-originals' => 'S.M. Originals', 'generic' => 'Generic',
    ];

    public function __construct(string $basePath)
    {
        $this->imageDir = rtrim($basePath, '/') . '/public/uploads/' . $this->imageRel;
    }

    /**
     * Run the seeder.
     * @return array{products:int,variants:int,images:int,cleared:int}
     */
    public function run(): array
    {
        $db = Database::instance();
        $cleared = $this->clearExisting();

        $catMap = $this->ensureTaxonomy();
        $brandMap = $this->ensureBrands();

        if (!is_dir($this->imageDir)) {
            @mkdir($this->imageDir, 0775, true);
        }

        $counts = ['products' => 0, 'variants' => 0, 'images' => 0, 'cleared' => $cleared];
        $i = 0;

        // --- Keychains: 4 each × 20 = 80 ---
        foreach (self::KEYCHAIN_SUBCATS as $slug => $label) {
            for ($n = 1; $n <= 4; $n++) {
                $this->createProduct('keychain', $slug, $label, $catMap, $brandMap, ++$i, $counts);
            }
        }
        // --- T-shirts: 6 each × 3 = 18 ---
        foreach (self::TSHIRT_SUBCATS as $slug => $label) {
            for ($n = 1; $n <= 6; $n++) {
                $this->createProduct('tshirt', $slug, $label, $catMap, $brandMap, ++$i, $counts);
            }
        }
        // --- Shoes: 4 each × 8 = 32 ---
        foreach (self::SHOE_SUBCATS as $slug => $label) {
            for ($n = 1; $n <= 4; $n++) {
                $this->createProduct('shoe', $slug, $label, $catMap, $brandMap, ++$i, $counts);
            }
        }
        // Total = 80 + 18 + 32 = 130 products.

        return $counts;
    }

    /** Delete previously seeded demo products + their generated images. */
    public function clearExisting(): int
    {
        $db = Database::instance();
        $count = (int) $db->scalar("SELECT COUNT(*) FROM products WHERE sku LIKE 'DEMO-%'");
        // FK cascade removes variants/images/reviews rows.
        $db->execute("DELETE FROM products WHERE sku LIKE 'DEMO-%'");
        // Remove generated image files.
        if (is_dir($this->imageDir)) {
            foreach (glob($this->imageDir . '/*') ?: [] as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
        return $count;
    }

    // ------------------------------------------------------------------ core

    private function createProduct(string $type, string $catSlug, string $catLabel, array $catMap, array $brandMap, int $i, array &$counts): void
    {
        $db = Database::instance();
        [$name, $desc, $short] = $this->buildName($type, $catLabel, $i);
        $slug = $this->slugify($name) . '-d' . $i;
        $sku = 'DEMO-' . strtoupper(substr(md5($slug), 0, 8));

        $categoryId = $catMap[$catSlug] ?? null;
        if (!$categoryId) {
            return;
        }
        $brandId = $this->pickBrand($type, $catSlug, $brandMap);

        [$base, $sale] = $this->buildPrice($type, $i);
        $isCustom = ($type === 'keychain' && in_array($catSlug, ['custom-photo-keychain', 'name-number-keychain', 'metal-keychain', 'acrylic-keychain', 'car-logo-keychain'], true)) ? 1 : 0;
        $customConfig = $isCustom ? json_encode([
            'fields' => [
                ['key' => 'name', 'label' => 'Name to print', 'type' => 'text', 'max' => 18, 'required' => false],
                ['key' => 'photo', 'label' => 'Upload Photo (optional)', 'type' => 'image', 'required' => false],
            ],
        ], JSON_UNESCAPED_UNICODE) : null;

        $isFeatured = $i % 5 === 0 ? 1 : 0;
        $isNew = $i % 3 === 0 ? 1 : 0;
        $isBest = $i % 6 === 0 ? 1 : 0;
        $isDeal = $i % 7 === 0 ? 1 : 0;
        $dealPrice = $isDeal ? round(($sale ?: $base) * 0.85, 0) : null;
        $wholesale = $type === 'keychain' ? 1 : ($i % 4 === 0 ? 1 : 0);
        $wholesalePrice = $wholesale ? round(($sale ?: $base) * 0.7, 0) : null;
        $taxPercent = $type === 'keychain' ? 5.0 : ($type === 'tshirt' ? 5.0 : 12.0);

        // Generate two images (front + alt) for the gallery.
        $img1 = $this->makeImage($name, $catLabel, $type, $i, 'a');
        $img2 = $this->makeImage($name, $catLabel, $type, $i, 'b');

        $productId = $db->insert(
            'INSERT INTO products
                (category_id, brand_id, name, slug, sku, short_description, description,
                 base_price, sale_price, tax_percent, hsn_code, is_customizable, customization_config,
                 is_featured, is_new, is_best_seller, is_deal, deal_price, deal_ends_at,
                 wholesale_enabled, wholesale_min_qty, wholesale_price, stock, sold_count, status, thumbnail, created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $categoryId, $brandId, $name, $slug, $sku, $short, $desc,
                $base, $sale, $taxPercent, $type === 'keychain' ? '8308' : ($type === 'tshirt' ? '6109' : '6404'),
                $isCustom, $customConfig,
                $isFeatured, $isNew, $isBest, $isDeal, $dealPrice,
                $isDeal ? date('Y-m-d H:i:s', time() + 5 * 86400) : null,
                $wholesale, 10, $wholesalePrice,
                random_int(25, 400), random_int(0, 250), 'published', $img1,
                date('Y-m-d H:i:s'),
            ]
        );
        $counts['products']++;

        // Images.
        $db->execute('INSERT INTO product_images (product_id, path, alt, sort_order) VALUES (?,?,?,0)', [$productId, $img1, $name]);
        $db->execute('INSERT INTO product_images (product_id, path, alt, sort_order) VALUES (?,?,?,1)', [$productId, $img2, $name]);
        $counts['images'] += 2;

        // Variants.
        foreach ($this->buildVariants($type, $base, $sale) as $v) {
            $db->execute(
                'INSERT INTO product_variants (product_id, sku, size, color, material, design, price, stock, is_active)
                 VALUES (?,?,?,?,?,?,?,?,1)',
                [$productId, $sku . '-' . $v['code'], $v['size'], $v['color'], $v['material'], $v['design'], $v['price'], random_int(5, 60)]
            );
            $counts['variants']++;
        }

        // A couple of approved reviews for rating display.
        $reviewers = ['Raj', 'Priya', 'Amit', 'Sneha', 'Karan', 'Neha', 'Vijay', 'Pooja'];
        $rc = random_int(1, 3);
        for ($r = 0; $r < $rc; $r++) {
            $db->execute(
                'INSERT INTO reviews (product_id, user_id, author_name, rating, title, body, is_approved, created_at)
                 VALUES (?,?,?,?,?,?,1,?)',
                [
                    $productId, null, $reviewers[array_rand($reviewers)], random_int(4, 5),
                    'Great product', 'Good quality and fast delivery. Recommended!',
                    date('Y-m-d H:i:s', time() - random_int(0, 60) * 86400),
                ]
            );
        }
    }

    /** @return array{0:string,1:string,2:string} [name, description, short] */
    private function buildName(string $type, string $catLabel, int $i): array
    {
        if ($type === 'keychain') {
            $adj = ['Premium', 'Classic', 'Designer', 'Heavy-Duty', 'Elegant', 'Trendy', 'Vintage', 'Personalised'];
            $finish = ['3D', 'Engraved', 'Chrome', 'Matte', 'Glossy', 'Antique'];
            $base = trim(str_replace(['Keychain', '/'], ['', ' '], $catLabel));
            $name = $adj[$i % count($adj)] . ' ' . trim($base) . ' ' . $finish[$i % count($finish)] . ' Keychain';
            $short = 'A ' . strtolower($adj[$i % count($adj)]) . ' ' . strtolower(trim($base)) . ' keychain with a durable finish.';
            $desc = '<p>' . $short . ' Perfect as a gift or for everyday use. Rust-resistant, long-lasting and lightweight. Add a custom name or photo where available.</p><ul><li>High-quality build</li><li>Strong keyring</li><li>Gift-ready packaging</li></ul>';
        } elseif ($type === 'tshirt') {
            $adj = ['Oversized', 'Classic Fit', 'Slim Fit', 'Printed', 'Plain', 'Graphic', 'Acid Wash', 'Henley'];
            $neck = ['Round Neck', 'V-Neck', 'Polo', 'Full Sleeve'];
            $seg = str_replace(' T-Shirts', '', $catLabel);
            $name = 'S.M. ' . $adj[$i % count($adj)] . ' ' . $neck[$i % count($neck)] . ' T-Shirt (' . $seg . ')';
            $short = '100% combed cotton ' . strtolower($adj[$i % count($adj)]) . ' t-shirt, bio-washed and pre-shrunk.';
            $desc = '<p>' . $short . ' Breathable, soft and colour-fast. Available in multiple sizes and colours.</p><ul><li>Premium combed cotton</li><li>Pre-shrunk fabric</li><li>Durable print</li></ul>';
        } else {
            $adj = ['Ultra', 'Pro', 'Comfort', 'Flex', 'Air', 'Street', 'Trail', 'Glide'];
            $seg = str_replace(' Shoes', '', $catLabel);
            $name = 'S.M. ' . $adj[$i % count($adj)] . ' ' . $seg . ($seg === $catLabel ? '' : ' Shoes');
            $short = 'Lightweight ' . strtolower($catLabel) . ' with cushioned insole and anti-skid sole.';
            $desc = '<p>' . $short . ' Engineered for all-day comfort and grip.</p><ul><li>Cushioned memory-foam insole</li><li>Breathable upper</li><li>Anti-skid outsole</li></ul>';
        }
        return [$name, $desc, $short];
    }

    /** @return array{0:float,1:?float} [base, sale] */
    private function buildPrice(string $type, int $i): array
    {
        if ($type === 'keychain') {
            $base = (float) (99 + ($i % 8) * 40); // 99..379
        } elseif ($type === 'tshirt') {
            $base = (float) (349 + ($i % 6) * 110); // 349..899
        } else {
            $base = (float) (799 + ($i % 8) * 300); // 799..2899
        }
        $sale = $i % 2 === 0 ? round($base * 0.75, 0) : null;
        return [$base, $sale];
    }

    /** @return array<int,array<string,?string>> variant rows */
    private function buildVariants(string $type, float $base, ?float $sale): array
    {
        $p = $sale ?: $base;
        $out = [];
        if ($type === 'keychain') {
            $combos = [['Silver', 'Metal'], ['Black', 'Metal'], ['Gold', 'Brass']];
            foreach ($combos as $k => [$color, $mat]) {
                $out[] = ['code' => 'V' . $k, 'size' => null, 'color' => $color, 'material' => $mat, 'design' => '3D', 'price' => round($p + $k * 20, 0)];
            }
        } elseif ($type === 'tshirt') {
            foreach (['M', 'L', 'XL'] as $size) {
                foreach (['Black', 'White'] as $color) {
                    $out[] = ['code' => $size . substr($color, 0, 1), 'size' => $size, 'color' => $color, 'material' => 'Cotton', 'design' => null, 'price' => round($p + ($size === 'XL' ? 30 : 0), 0)];
                }
            }
        } else {
            foreach (['7', '8', '9', '10'] as $size) {
                foreach (['Black', 'Blue'] as $color) {
                    $out[] = ['code' => $size . substr($color, 0, 2), 'size' => $size, 'color' => $color, 'material' => 'Mesh', 'design' => null, 'price' => round($p + ($color === 'Blue' ? 50 : 0), 0)];
                }
            }
        }
        return $out;
    }

    private function pickBrand(string $type, string $catSlug, array $brandMap): ?int
    {
        if ($catSlug === 'car-logo-keychain') {
            $carBrands = ['honda', 'hyundai', 'tata', 'mahindra', 'maruti-suzuki'];
            $pick = $carBrands[array_rand($carBrands)];
            return $brandMap[$pick] ?? ($brandMap['generic'] ?? null);
        }
        return $brandMap['sm-originals'] ?? ($brandMap['generic'] ?? null);
    }

    // ------------------------------------------------------------ taxonomy

    /** Ensure all root + sub categories exist (by slug). @return array<string,int> slug=>id */
    private function ensureTaxonomy(): array
    {
        $db = Database::instance();
        $map = [];
        $roots = [
            'keychains' => ['Keychains', 'bi bi-key'],
            't-shirts' => ['T-Shirts', 'bi bi-person'],
            'shoes' => ['Shoes', 'bi bi-bag'],
        ];
        $rootId = [];
        $sort = 1;
        foreach ($roots as $slug => [$name, $icon]) {
            $rootId[$slug] = $this->ensureCategory($db, null, $name, $slug, $icon, $sort++);
        }
        $order = 1;
        foreach (self::KEYCHAIN_SUBCATS as $slug => $name) {
            $map[$slug] = $this->ensureCategory($db, $rootId['keychains'], $name, $slug, '', $order++);
        }
        $order = 1;
        foreach (self::TSHIRT_SUBCATS as $slug => $name) {
            $map[$slug] = $this->ensureCategory($db, $rootId['t-shirts'], $name, $slug, '', $order++);
        }
        $order = 1;
        foreach (self::SHOE_SUBCATS as $slug => $name) {
            $map[$slug] = $this->ensureCategory($db, $rootId['shoes'], $name, $slug, '', $order++);
        }
        return $map;
    }

    private function ensureCategory($db, ?int $parentId, string $name, string $slug, string $icon, int $sort): int
    {
        $existing = $db->scalar('SELECT id FROM categories WHERE slug = ?', [$slug]);
        if ($existing) {
            return (int) $existing;
        }
        return $db->insert(
            'INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active, show_in_menu) VALUES (?,?,?,?,?,1,1)',
            [$parentId, $name, $slug, $icon, $sort]
        );
    }

    /** @return array<string,int> slug=>id */
    private function ensureBrands(): array
    {
        $db = Database::instance();
        $map = [];
        foreach (self::BRANDS as $slug => $name) {
            $existing = $db->scalar('SELECT id FROM brands WHERE slug = ?', [$slug]);
            $map[$slug] = $existing ? (int) $existing
                : $db->insert('INSERT INTO brands (name, slug, is_active) VALUES (?,?,1)', [$name, $slug]);
        }
        return $map;
    }

    // -------------------------------------------------------------- images

    /** Palette per product type (bg gradient start/end + accent). */
    private function palette(string $type, int $i): array
    {
        $sets = [
            'keychain' => [['#1d3557', '#457b9d'], ['#2a9d8f', '#264653'], ['#6d597a', '#355070'], ['#e63946', '#1d3557']],
            'tshirt'   => [['#ef476f', '#ffd166'], ['#118ab2', '#073b4c'], ['#06d6a0', '#118ab2'], ['#8338ec', '#3a86ff']],
            'shoe'     => [['#fb8500', '#ffb703'], ['#023047', '#219ebc'], ['#d62828', '#003049'], ['#3a0ca3', '#4361ee']],
        ];
        $arr = $sets[$type] ?? $sets['keychain'];
        return $arr[$i % count($arr)];
    }

    /** Generate a clean SVG placeholder image, save it, return the relative path. */
    private function makeImage(string $name, string $catLabel, string $type, int $i, string $suffix): string
    {
        [$c1, $c2] = $this->palette($type, $i);
        $icon = $type === 'keychain' ? '🔑' : ($type === 'tshirt' ? '👕' : '👟');
        $lines = $this->wrapText($name, 18, 3);
        $gid = 'g' . $i . $suffix;

        $textSpans = '';
        $y = 430;
        foreach ($lines as $line) {
            $textSpans .= '<text x="300" y="' . $y . '" font-family="Segoe UI,Arial,sans-serif" font-size="30" font-weight="700" fill="#ffffff" text-anchor="middle">' . htmlspecialchars($line, ENT_QUOTES) . '</text>';
            $y += 40;
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">'
            . '<defs><linearGradient id="' . $gid . '" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs>'
            . '<rect width="600" height="600" fill="url(#' . $gid . ')"/>'
            . '<circle cx="300" cy="235" r="120" fill="rgba(255,255,255,0.12)"/>'
            . '<circle cx="300" cy="235" r="90" fill="rgba(255,255,255,0.10)"/>'
            . '<text x="300" y="285" font-size="130" text-anchor="middle">' . $icon . '</text>'
            . $textSpans
            . '<text x="300" y="545" font-family="Segoe UI,Arial,sans-serif" font-size="22" fill="rgba(255,255,255,0.85)" text-anchor="middle">' . htmlspecialchars($catLabel, ENT_QUOTES) . '</text>'
            . '<text x="30" y="50" font-family="Segoe UI,Arial,sans-serif" font-size="26" font-weight="800" fill="#ffffff">S.M.</text>'
            . '</svg>';

        $file = 'demo_' . $i . $suffix . '_' . substr(md5($name), 0, 6) . '.svg';
        @file_put_contents($this->imageDir . '/' . $file, $svg);
        return $this->imageRel . '/' . $file;
    }

    /** @return array<int,string> */
    private function wrapText(string $text, int $width, int $maxLines): array
    {
        $words = explode(' ', $text);
        $lines = [];
        $cur = '';
        foreach ($words as $w) {
            if (mb_strlen($cur . ' ' . $w) > $width && $cur !== '') {
                $lines[] = $cur;
                $cur = $w;
            } else {
                $cur = $cur === '' ? $w : $cur . ' ' . $w;
            }
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] .= '…';
        }
        return $lines;
    }

    private function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'item';
    }
}
