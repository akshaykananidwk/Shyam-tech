<?php
/**
 * Sample configuration. The installer generates the real config/config.php
 * (and .env) automatically — you normally never edit this by hand.
 *
 * Values that change at runtime (payment keys, SMTP, etc.) live in the DB
 * `settings` table, NOT here. This file only holds bootstrap essentials.
 */

declare(strict_types=1);

return [
    'app' => [
        'name'  => 'S.M.',
        'url'   => 'https://your-domain.example',
        'debug' => false,
        'timezone' => 'Asia/Kolkata',
    ],
    'db' => [
        'driver'   => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => '3306',
        'database' => 'sm_ecommerce',
        'username' => 'db_user',
        'password' => 'db_password',
        'charset'  => 'utf8mb4',
    ],
];
