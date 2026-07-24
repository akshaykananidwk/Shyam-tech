-- =============================================================================
--  S.M. E-Commerce Platform — Database Schema (MySQL 8 / MariaDB 10.4+)
--  Engine: InnoDB, Charset: utf8mb4 (full Unicode incl. emoji & Gujarati)
--  This file is executed automatically by the installer (Step 3).
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SESSION sql_mode = 'STRICT_ALL_TABLES';

-- -----------------------------------------------------------------------------
--  Admin users (RBAC: super_admin / manager / staff)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password      VARCHAR(255) NOT NULL,
    role          ENUM('super_admin','manager','staff') NOT NULL DEFAULT 'staff',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Customers
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name              VARCHAR(120) NOT NULL,
    email             VARCHAR(190) NOT NULL,
    phone             VARCHAR(20) NULL,
    password          VARCHAR(255) NOT NULL,
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    otp_code          VARCHAR(10) NULL,
    otp_expires_at    DATETIME NULL,
    email_verified_at DATETIME NULL,
    reset_token       VARCHAR(64) NULL,
    reset_expires_at  DATETIME NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_email (email),
    KEY idx_user_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Customer address book
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS addresses (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    label        VARCHAR(40) NOT NULL DEFAULT 'Home',
    full_name    VARCHAR(120) NOT NULL,
    phone        VARCHAR(20) NOT NULL,
    line1        VARCHAR(200) NOT NULL,
    line2        VARCHAR(200) NULL,
    city         VARCHAR(100) NOT NULL,
    state        VARCHAR(100) NOT NULL,
    pincode      VARCHAR(12) NOT NULL,
    country      VARCHAR(80) NOT NULL DEFAULT 'India',
    is_default   TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_addr_user (user_id),
    CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Categories (self-referencing for sub-categories)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id    INT UNSIGNED NULL,
    name         VARCHAR(150) NOT NULL,
    slug         VARCHAR(170) NOT NULL,
    description  TEXT NULL,
    image        VARCHAR(255) NULL,
    icon         VARCHAR(80) NULL,
    sort_order   INT NOT NULL DEFAULT 0,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    show_in_menu TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cat_slug (slug),
    KEY idx_cat_parent (parent_id),
    CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Brands
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS brands (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(150) NOT NULL,
    slug       VARCHAR(170) NOT NULL,
    logo       VARCHAR(255) NULL,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_brand_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Products
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id          INT UNSIGNED NOT NULL,
    brand_id             INT UNSIGNED NULL,
    name                 VARCHAR(200) NOT NULL,
    slug                 VARCHAR(220) NOT NULL,
    sku                  VARCHAR(80) NULL,
    short_description    VARCHAR(500) NULL,
    description          MEDIUMTEXT NULL,
    base_price           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sale_price           DECIMAL(10,2) NULL,
    tax_percent          DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    hsn_code             VARCHAR(20) NULL,
    is_customizable      TINYINT(1) NOT NULL DEFAULT 0,
    customization_config JSON NULL,
    is_featured          TINYINT(1) NOT NULL DEFAULT 0,
    is_new               TINYINT(1) NOT NULL DEFAULT 0,
    is_best_seller       TINYINT(1) NOT NULL DEFAULT 0,
    is_deal              TINYINT(1) NOT NULL DEFAULT 0,
    deal_price           DECIMAL(10,2) NULL,
    deal_ends_at         DATETIME NULL,
    wholesale_enabled    TINYINT(1) NOT NULL DEFAULT 0,
    wholesale_min_qty    INT NOT NULL DEFAULT 10,
    wholesale_price      DECIMAL(10,2) NULL,
    stock                INT NOT NULL DEFAULT 0,
    sold_count           INT NOT NULL DEFAULT 0,
    weight_grams         INT NOT NULL DEFAULT 0,
    status               ENUM('draft','published') NOT NULL DEFAULT 'published',
    meta_title           VARCHAR(200) NULL,
    meta_description     VARCHAR(300) NULL,
    thumbnail            VARCHAR(255) NULL,
    sort_order           INT NOT NULL DEFAULT 0,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_prod_slug (slug),
    KEY idx_prod_category (category_id),
    KEY idx_prod_brand (brand_id),
    KEY idx_prod_status (status),
    KEY idx_prod_flags (is_featured, is_new, is_best_seller, is_deal),
    FULLTEXT KEY ft_prod_search (name, short_description, description),
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    CONSTRAINT fk_prod_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Product images (gallery)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS product_images (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    path       VARCHAR(255) NOT NULL,
    alt        VARCHAR(200) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_img_product (product_id),
    CONSTRAINT fk_img_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Product variants (size / color / material / design, each with own price/stock)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS product_variants (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    sku        VARCHAR(80) NULL,
    size       VARCHAR(60) NULL,
    color      VARCHAR(60) NULL,
    material   VARCHAR(60) NULL,
    design     VARCHAR(100) NULL,
    price      DECIMAL(10,2) NULL,
    stock      INT NOT NULL DEFAULT 0,
    image      VARCHAR(255) NULL,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_var_product (product_id),
    KEY idx_var_attrs (size, color, material),
    CONSTRAINT fk_var_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Coupons
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS coupons (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(50) NOT NULL,
    type         ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    value        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_order    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    max_discount DECIMAL(10,2) NULL,
    usage_limit  INT NOT NULL DEFAULT 0,
    used_count   INT NOT NULL DEFAULT 0,
    starts_at    DATETIME NULL,
    expires_at   DATETIME NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_coupon_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Orders
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_number      VARCHAR(30) NOT NULL,
    user_id           INT UNSIGNED NULL,
    customer_name     VARCHAR(120) NOT NULL,
    customer_email    VARCHAR(190) NULL,
    customer_phone    VARCHAR(20) NOT NULL,
    shipping_address  TEXT NOT NULL,
    billing_address   TEXT NULL,
    subtotal          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    coupon_code       VARCHAR(50) NULL,
    tax_total         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_charge   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    grand_total       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method    ENUM('cod','razorpay') NOT NULL DEFAULT 'cod',
    payment_status    ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    razorpay_order_id VARCHAR(80) NULL,
    razorpay_payment_id VARCHAR(80) NULL,
    status            ENUM('pending','confirmed','processing','shipped','delivered','cancelled','refunded') NOT NULL DEFAULT 'pending',
    tracking_number   VARCHAR(80) NULL,
    notes             TEXT NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_number (order_number),
    KEY idx_order_user (user_id),
    KEY idx_order_status (status),
    KEY idx_order_created (created_at),
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Order items (with per-item customization JSON snapshot)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id      INT UNSIGNED NOT NULL,
    product_id    INT UNSIGNED NULL,
    variant_id    INT UNSIGNED NULL,
    product_name  VARCHAR(200) NOT NULL,
    variant_label VARCHAR(200) NULL,
    sku           VARCHAR(80) NULL,
    qty           INT NOT NULL DEFAULT 1,
    unit_price    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    line_total    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tax_amount    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    customization JSON NULL,
    PRIMARY KEY (id),
    KEY idx_oi_order (order_id),
    KEY idx_oi_product (product_id),
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Order status history
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_status_history (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id   INT UNSIGNED NOT NULL,
    status     VARCHAR(30) NOT NULL,
    note       VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_osh_order (order_id),
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Reviews
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL,
    author_name VARCHAR(120) NOT NULL,
    rating      TINYINT NOT NULL DEFAULT 5,
    title       VARCHAR(150) NULL,
    body        TEXT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_rev_product (product_id),
    CONSTRAINT fk_rev_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Wishlist
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wishlists (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wish (user_id, product_id),
    CONSTRAINT fk_wish_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wish_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Banners / sliders
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS banners (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(150) NULL,
    subtitle   VARCHAR(200) NULL,
    image      VARCHAR(255) NOT NULL,
    link       VARCHAR(255) NULL,
    position   VARCHAR(40) NOT NULL DEFAULT 'home_slider',
    sort_order INT NOT NULL DEFAULT 0,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_banner_pos (position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Static pages (About, Contact, Policy...)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(150) NOT NULL,
    slug       VARCHAR(170) NOT NULL,
    body       MEDIUMTEXT NULL,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_page_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Settings (key/value; sensitive values AES-256 encrypted at rest)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key   VARCHAR(100) NOT NULL,
    setting_value LONGTEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Schema migrations ledger (used by the auto-update system)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS migrations (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    filename   VARCHAR(191) NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_migration (filename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
--  Update log (who updated, when, from/to version)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS update_logs (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    from_version VARCHAR(40) NULL,
    to_version   VARCHAR(40) NULL,
    commit_sha   VARCHAR(60) NULL,
    admin_id     INT UNSIGNED NULL,
    admin_name   VARCHAR(120) NULL,
    status       ENUM('success','failed','rolled_back') NOT NULL DEFAULT 'success',
    message      TEXT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
