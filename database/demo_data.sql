-- =============================================================================
--  S.M. E-Commerce — Demo / Seed Data
--  Inserted by the installer (Step 3) when "Install demo data" is ticked.
--  Safe to skip on a production install that will import a real catalogue.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---- Default store settings ----------------------------------------------
INSERT INTO settings (setting_key, setting_value) VALUES
    ('site_name', 'S.M.'),
    ('site_tagline', 'Keychains • T-Shirts • Shoes'),
    ('currency_symbol', '₹'),
    ('currency_code', 'INR'),
    ('logo', ''),
    ('favicon', ''),
    ('contact_email', 'support@sm-store.example'),
    ('contact_phone', '+91 90000 00000'),
    ('whatsapp_number', '919000000000'),
    ('address', 'Surat, Gujarat, India'),
    ('gst_number', ''),
    ('default_tax_percent', '5'),
    ('shipping_flat_rate', '49'),
    ('free_shipping_min', '999'),
    ('cod_enabled', '1'),
    ('razorpay_enabled', '0'),
    ('razorpay_key_id', ''),
    ('razorpay_key_secret', ''),
    ('smtp_host', ''),
    ('smtp_port', '587'),
    ('smtp_user', ''),
    ('smtp_pass', ''),
    ('smtp_secure', 'tls'),
    ('mail_from_email', 'no-reply@sm-store.example'),
    ('mail_from_name', 'S.M. Store'),
    ('app_version', '1.0.0'),
    ('github_repo', ''),
    ('github_branch', 'main'),
    ('github_token', ''),
    ('facebook_url', ''),
    ('instagram_url', ''),
    ('maintenance_message', 'We are upgrading the store. Please check back in a few minutes.')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ---- Top-level categories -------------------------------------------------
INSERT INTO categories (id, parent_id, name, slug, description, icon, sort_order) VALUES
    (1, NULL, 'Keychains', 'keychains', 'A-to-Z keychains & keyring accessories', 'bi-key', 1),
    (2, NULL, 'T-Shirts', 't-shirts', 'Men, Women & Kids t-shirts in every style', 'bi-person', 2),
    (3, NULL, 'Shoes', 'shoes', 'Sports, casual, formal footwear & more', 'bi-bag', 3);

-- ---- Keychain sub-categories ---------------------------------------------
INSERT INTO categories (parent_id, name, slug, sort_order) VALUES
    (1, 'Metal Keychain', 'metal-keychain', 1),
    (1, 'Leather Keychain', 'leather-keychain', 2),
    (1, 'Acrylic Keychain', 'acrylic-keychain', 3),
    (1, 'Car Logo Keychain', 'car-logo-keychain', 4),
    (1, 'Bike Keychain', 'bike-keychain', 5),
    (1, 'Smart / Anti-Lost Bluetooth Keychain', 'smart-bluetooth-keychain', 6),
    (1, 'LED Light Keychain', 'led-light-keychain', 7),
    (1, 'Bottle Opener Keychain', 'bottle-opener-keychain', 8),
    (1, 'Multi-Tool Keychain', 'multi-tool-keychain', 9),
    (1, 'Custom Photo Keychain', 'custom-photo-keychain', 10),
    (1, 'Name / Number Plate Keychain', 'name-number-keychain', 11),
    (1, 'Cartoon / Anime / Movie Character Keychain', 'character-keychain', 12),
    (1, 'Wooden Keychain', 'wooden-keychain', 13),
    (1, 'Resin Keychain', 'resin-keychain', 14),
    (1, 'Rubber / PVC Keychain', 'rubber-pvc-keychain', 15),
    (1, 'Beaded Keychain', 'beaded-keychain', 16),
    (1, 'Couple Keychain', 'couple-keychain', 17),
    (1, 'Gift Set Keychain', 'gift-set-keychain', 18),
    (1, 'Corporate / Bulk Promotional Keychain', 'corporate-bulk-keychain', 19),
    (1, 'Keyring / Hook / Carabiner / Lanyard', 'keyring-accessories', 20);

-- ---- T-Shirt sub-categories ----------------------------------------------
INSERT INTO categories (parent_id, name, slug, sort_order) VALUES
    (2, 'Men T-Shirts', 'men-t-shirts', 1),
    (2, 'Women T-Shirts', 'women-t-shirts', 2),
    (2, 'Kids T-Shirts', 'kids-t-shirts', 3);

-- ---- Shoes sub-categories -------------------------------------------------
INSERT INTO categories (parent_id, name, slug, sort_order) VALUES
    (3, 'Sports Shoes', 'sports-shoes', 1),
    (3, 'Running Shoes', 'running-shoes', 2),
    (3, 'Formal Shoes', 'formal-shoes', 3),
    (3, 'Casual Shoes', 'casual-shoes', 4),
    (3, 'Sneakers', 'sneakers', 5),
    (3, 'Sandals', 'sandals', 6),
    (3, 'Slippers', 'slippers', 7),
    (3, 'Kids Shoes', 'kids-shoes', 8);

-- ---- Brands ---------------------------------------------------------------
INSERT INTO brands (name, slug) VALUES
    ('Honda', 'honda'), ('Hyundai', 'hyundai'), ('Tata', 'tata'),
    ('Mahindra', 'mahindra'), ('Maruti Suzuki', 'maruti-suzuki'),
    ('S.M. Originals', 'sm-originals'), ('Generic', 'generic');

-- ---- Sample products ------------------------------------------------------
-- Car Logo Keychain (customizable, wholesale enabled)
INSERT INTO products
    (id, category_id, brand_id, name, slug, sku, short_description, description,
     base_price, sale_price, tax_percent, hsn_code, is_customizable, customization_config,
     is_featured, is_new, is_best_seller, is_deal, deal_price, deal_ends_at,
     wholesale_enabled, wholesale_min_qty, wholesale_price, stock, status, thumbnail)
VALUES
    (1, 7, 1, 'Honda Metal Car Logo Keychain', 'honda-metal-car-logo-keychain', 'KC-HON-001',
     'Premium stainless-steel Honda logo keychain with gift box.',
     'Heavy 3D stainless-steel Honda logo keychain. Rust-proof, laser finish. Perfect gift for car owners. Add a custom name or car number on the back.',
     299.00, 199.00, 5.00, '8308', 1,
     '{"fields":[{"key":"name","label":"Name to engrave","type":"text","max":18,"required":false},{"key":"car_number","label":"Car Number","type":"text","max":12,"required":false},{"key":"photo","label":"Upload Photo (optional)","type":"image","required":false}]}',
     1, 1, 1, 1, 179.00, DATE_ADD(NOW(), INTERVAL 7 DAY),
     1, 10, 149.00, 250, 'published', ''),

    (2, 5, 6, 'Personalised Photo Metal Keychain', 'personalised-photo-metal-keychain', 'KC-PHT-002',
     'Print your favourite photo on a metal keychain.',
     'High-resolution UV-printed photo keychain. Upload any picture and we print it in full colour. Great couple / family gift.',
     249.00, NULL, 5.00, '8308', 1,
     '{"fields":[{"key":"name","label":"Name / Text","type":"text","max":20,"required":false},{"key":"photo","label":"Upload Photo","type":"image","required":true}]}',
     1, 1, 0, 0, NULL, NULL,
     1, 10, 179.00, 500, 'published', ''),

    (3, 8, 7, 'Anti-Lost Smart Bluetooth Keychain', 'anti-lost-smart-bluetooth-keychain', 'KC-BT-003',
     'Find your keys from your phone. Two-way finder.',
     'Bluetooth 5.0 anti-lost tracker keychain. Ring your keys from the app, or ring your phone from the keychain. Replaceable battery.',
     699.00, 549.00, 18.00, '8517', 0, NULL,
     1, 1, 1, 0, NULL, NULL,
     0, 10, NULL, 120, 'published', ''),

    (4, 25, 6, 'S.M. Oversized Cotton T-Shirt', 'sm-oversized-cotton-t-shirt', 'TS-OVR-004',
     '240 GSM heavy oversized drop-shoulder tee.',
     'Premium 240 GSM combed cotton oversized t-shirt with a relaxed drop-shoulder fit. Pre-shrunk, bio-washed.',
     799.00, 499.00, 5.00, '6109', 0, NULL,
     1, 1, 1, 0, NULL, NULL,
     1, 10, 399.00, 300, 'published', ''),

    (5, 30, 6, 'S.M. Everyday Running Shoes', 'sm-everyday-running-shoes', 'SH-RUN-005',
     'Lightweight breathable running shoes with memory foam.',
     'Engineered mesh upper, memory-foam insole and anti-skid EVA sole. Ideal for gym, running and daily wear.',
     1799.00, 1299.00, 12.00, '6404', 1,
     '{"fields":[{"key":"name","label":"Name on shoe (optional)","type":"text","max":10,"required":false}]}',
     1, 1, 1, 1, 1199.00, DATE_ADD(NOW(), INTERVAL 3 DAY),
     0, 10, NULL, 180, 'published', '');

-- ---- Variants -------------------------------------------------------------
-- Honda keychain: finishes
INSERT INTO product_variants (product_id, sku, color, material, design, price, stock) VALUES
    (1, 'KC-HON-001-SLV', 'Silver', 'Stainless Steel', '3D Logo', 199.00, 120),
    (1, 'KC-HON-001-BLK', 'Black',  'Stainless Steel', '3D Logo', 219.00, 80),
    (1, 'KC-HON-001-GLD', 'Gold',   'Brass',           '3D Logo', 249.00, 50);

-- Oversized t-shirt: size x color
INSERT INTO product_variants (product_id, sku, size, color, material, price, stock) VALUES
    (4, 'TS-OVR-004-BLK-M', 'M',  'Black', 'Cotton', 499.00, 60),
    (4, 'TS-OVR-004-BLK-L', 'L',  'Black', 'Cotton', 499.00, 70),
    (4, 'TS-OVR-004-BLK-XL','XL', 'Black', 'Cotton', 529.00, 50),
    (4, 'TS-OVR-004-WHT-M', 'M',  'White', 'Cotton', 499.00, 40),
    (4, 'TS-OVR-004-WHT-L', 'L',  'White', 'Cotton', 499.00, 30),
    (4, 'TS-OVR-004-OLV-L', 'L',  'Olive', 'Cotton', 519.00, 25);

-- Running shoes: size x color
INSERT INTO product_variants (product_id, sku, size, color, material, price, stock) VALUES
    (5, 'SH-RUN-005-BLK-7', '7',  'Black', 'Mesh', 1299.00, 30),
    (5, 'SH-RUN-005-BLK-8', '8',  'Black', 'Mesh', 1299.00, 35),
    (5, 'SH-RUN-005-BLK-9', '9',  'Black', 'Mesh', 1299.00, 40),
    (5, 'SH-RUN-005-BLU-8', '8',  'Blue',  'Mesh', 1349.00, 20),
    (5, 'SH-RUN-005-BLU-9', '9',  'Blue',  'Mesh', 1349.00, 25),
    (5, 'SH-RUN-005-GRY-10','10', 'Grey',  'Mesh', 1349.00, 15);

-- ---- Product images (placeholders resolved to a generated SVG if missing) --
INSERT INTO product_images (product_id, path, alt, sort_order) VALUES
    (1, '', 'Honda logo keychain front', 0),
    (2, '', 'Photo keychain', 0),
    (3, '', 'Smart bluetooth keychain', 0),
    (4, '', 'Oversized t-shirt', 0),
    (5, '', 'Running shoes', 0);

-- ---- Coupons --------------------------------------------------------------
INSERT INTO coupons (code, type, value, min_order, max_discount, usage_limit, expires_at) VALUES
    ('WELCOME10', 'percent', 10.00, 499.00, 150.00, 0, DATE_ADD(NOW(), INTERVAL 60 DAY)),
    ('FLAT100',   'fixed',   100.00, 999.00, NULL,   500, DATE_ADD(NOW(), INTERVAL 30 DAY));

-- ---- Banners --------------------------------------------------------------
INSERT INTO banners (title, subtitle, image, link, position, sort_order) VALUES
    ('Custom Keychains', 'Add your name, photo or car number', '', '/category/keychains', 'home_slider', 1),
    ('Oversized Tees',   'Heavy 240 GSM cotton — flat 40% off', '', '/category/t-shirts', 'home_slider', 2),
    ('Step Up',          'Running shoes from ₹1199',           '', '/category/shoes',     'home_slider', 3);

-- ---- Static pages ---------------------------------------------------------
INSERT INTO pages (title, slug, body) VALUES
    ('About Us', 'about', '<h2>About S.M.</h2><p>S.M. is a multi-category store for keychains, t-shirts and shoes based in Gujarat, India.</p>'),
    ('Contact Us', 'contact', '<h2>Contact</h2><p>Email: support@sm-store.example</p>'),
    ('Privacy Policy', 'privacy-policy', '<h2>Privacy Policy</h2><p>We respect your privacy.</p>'),
    ('Terms & Conditions', 'terms', '<h2>Terms &amp; Conditions</h2><p>Standard terms apply.</p>'),
    ('Shipping & Returns', 'shipping-returns', '<h2>Shipping &amp; Returns</h2><p>7-day easy returns on eligible items.</p>');

SET FOREIGN_KEY_CHECKS = 1;
