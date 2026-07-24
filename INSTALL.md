# Installation Guide — S.M. E-Commerce

Two ways to install: the **One-Click Installer** (recommended) or a **manual**
setup. Either way you never have to edit PHP files by hand.

---

## A. One-Click Installer (recommended)

### 1. Upload the files
- **Best:** set your hosting **DocumentRoot** to the project's `public/` folder.
- **Shared cPanel (no DocumentRoot control):** upload the whole project into
  `public_html/`. The included root `.htaccess` forwards all requests into
  `public/`, keeping application code outside the web root.

### 2. Create a database
In cPanel → *MySQL Databases* (or your host panel), create:
- an **empty database** (e.g. `sm_ecommerce`),
- a **user** with a strong password,
- and **grant that user all privileges** on the database.

### 3. Run the wizard
Open **`https://your-domain/install`** in a browser and follow the six steps:

| Step | What happens |
|------|--------------|
| 1. Requirements | Checks PHP ≥ 8.1, required extensions (`pdo`, `pdo_mysql`, `curl`, `zip`, `gd`, `mbstring`, `openssl`) and folder permissions. Fix anything shown in red, then re-check. |
| 2. Database | Enter host, port, name, user, password. Use **Test Connection** to confirm before continuing. |
| 3. Tables & Data | Creates every table automatically. Tick **Install demo data** to load categories (keychains / t-shirts / shoes), sample products with variants, coupons and pages. |
| 4. Admin Account | Create your **Super Admin** (name, email, password). |
| 5. Configuration | Generates `config/config.php` and `.env` automatically, including a secure random **APP_KEY** (used to AES-256-encrypt sensitive settings). |
| 6. Finish | Writes `public/install/installed.lock`. The installer now refuses to run again and redirects here. |

### 4. Post-install
- Log in at **`/admin/login`**.
- (Optional, extra safety) delete the `public/install/` folder.
- In **Admin → Settings**, set your logo, currency, WhatsApp number, GST number,
  shipping rates, SMTP email, and Razorpay keys (all stored in the database).

> **Folder permissions:** `config/`, the project root (for `.env`), `storage/`,
> `backups/`, and `public/uploads/` must be **writable** (typically `0755`/`0775`).
> The installer checks these for you in Step 1.

---

## B. Manual installation (advanced)

1. Copy `config/config.sample.php` → `config/config.php` and fill in your DB
   credentials and `app.url`.
2. Create `.env` from `.env.example` and generate an APP key:
   ```bash
   php -r "echo 'APP_KEY=base64:'.base64_encode(random_bytes(32)).PHP_EOL;" >> .env
   ```
   Set `APP_URL=https://your-domain` and `APP_DEBUG=0`.
3. Import the schema and (optionally) demo data:
   ```bash
   mysql -u USER -p sm_ecommerce < database/schema.sql
   mysql -u USER -p sm_ecommerce < database/demo_data.sql
   ```
4. Create a Super Admin (hash a password with bcrypt):
   ```bash
   php -r "echo password_hash('YourPassword', PASSWORD_BCRYPT, ['cost'=>12]),PHP_EOL;"
   ```
   ```sql
   INSERT INTO admin_users (name,email,password,role,is_active,created_at)
   VALUES ('Admin','admin@example.com','<hash>','super_admin',1,NOW());
   ```
5. Mark existing migrations as applied so the update system won't re-run them:
   ```sql
   INSERT IGNORE INTO migrations (filename, applied_at)
   SELECT '2025_01_01_000000_baseline.sql', NOW();
   ```
6. Create the lock file so the installer stays disabled:
   ```bash
   echo "manual install" > public/install/installed.lock
   ```

---

## Nginx rewrite (equivalent of `public/.htaccess`)

```nginx
server {
    root /var/www/sm/public;
    index index.php;

    location /install { try_files $uri $uri/ /install/index.php?$query_string; }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Never execute PHP inside uploads.
    location ~* ^/uploads/.*\.php$ { deny all; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

## Troubleshooting

| Symptom | Fix |
|---|---|
| Blank page / 500 | Temporarily set `APP_DEBUG=1` in `.env`, reload, read the message, then set it back to `0`. Check `storage/logs/`. |
| Installer redirects to home | `installed.lock` already exists — delete `public/install/installed.lock` to re-run (only on a fresh DB). |
| "Could not write config/.env" | Make `config/` and the project root writable by the web user. |
| CSS/JS 404 | DocumentRoot isn't the `public/` folder, or `mod_rewrite` is off. |
| Images not showing | Ensure `public/uploads/` is writable; product uploads land there. |
