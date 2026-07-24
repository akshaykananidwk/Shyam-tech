# Security Checklist — S.M. E-Commerce

A summary of the security controls built into the platform and the checks to run
before going live.

## Built-in controls

| Area | Control | Where |
|------|---------|-------|
| **SQL injection** | Every query uses **PDO prepared statements** with bound parameters. No string-concatenated user input in SQL. | `app/Core/Database.php`, all models |
| **XSS** | All output escaped via `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8). Raw HTML only for admin-authored page/description content. | `app/Core/Security.php`, all views |
| **CSRF** | Per-session token required on every `POST/PUT/PATCH/DELETE`; verified globally before routing. Token in a `<meta>` tag for AJAX. | `app/Core/Csrf.php`, `App::run()` |
| **Password storage** | **bcrypt** (`PASSWORD_BCRYPT`, cost 12) for customers and admins. | `Security::hashPassword()` |
| **Secret storage** | Razorpay secret, GitHub token and SMTP password stored **AES-256-GCM encrypted** with a key derived from `APP_KEY`. | `Security::encrypt()`, `Models/Setting` |
| **File uploads** | Extension **allow-list** + real MIME sniffing (`finfo`) + size limit + randomised safe filenames. PHP execution blocked in `/uploads` via `.htaccess`. | `Security::validateUpload()`, `public/.htaccess` |
| **Sessions** | `HttpOnly`, `SameSite=Lax`, `Secure` (on HTTPS) cookies; id regeneration on login and periodically. | `app/Core/Session.php` |
| **AuthZ (RBAC)** | Admin roles Super Admin / Manager / Staff enforced by route middleware and in controllers (e.g. only Super Admin runs updates / manages admins). | `app/Core/Middleware.php`, `Auth` |
| **Brute force** | Per-session admin login attempt throttle. | `Admin/AuthController` |
| **Account enumeration** | Forgot-password always returns the same message regardless of whether the email exists. | `AuthController::sendReset()` |
| **Security headers** | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-XSS-Protection`. | `public/.htaccess` |
| **Code outside web root** | Only `public/` is web-served; app code, config and `.env` sit above it (or are denied by `.htaccess`). | folder layout, root `.htaccess` |
| **Update safety** | Backups before update, protected-file allow-list, automatic rollback, CSRF + Super-Admin gating, encrypted token. | `Services/GitHubUpdater` |
| **Payment integrity** | Razorpay payment **signature verified** (HMAC-SHA256) server-side before an order is marked paid. | `Services/PaymentRazorpay` |
| **Stock integrity** | Orders placed in a DB transaction; variant stock decremented atomically (`stock >= qty` guard). | `Models/Order::place()` |

## Go-live checklist

- [ ] `APP_DEBUG=0` in `.env` (never expose stack traces in production).
- [ ] Site served over **HTTPS** (so `Secure` cookies and Razorpay work).
- [ ] `APP_KEY` is set and **kept secret** (it decrypts stored secrets). Back it up.
- [ ] `config/config.php` and `.env` are **not** web-accessible (verify:
      opening `/config/config.php` or `/.env` returns 403/404).
- [ ] `public/install/` deleted (or `installed.lock` present) after setup.
- [ ] `/uploads` cannot execute PHP (upload a `test.php` and confirm it does not run).
- [ ] Database user has only the privileges it needs on the store database.
- [ ] Strong admin passwords; create Manager/Staff accounts instead of sharing the Super Admin.
- [ ] File/folder permissions: writable dirs `0775`, files `0644`, no `0777`.
- [ ] Regular off-server copies of `/backups` and the database.

## Reporting

Found a vulnerability? Contact the store owner privately rather than filing a
public issue.
