# Verification Report — S.M. E-Commerce

**Date:** 2026-07-24 · **PHP tested:** 8.4.19 (target 8.1+) ·
**Extensions present:** pdo, pdo_mysql, curl, zip, gd, mbstring, openssl ✓

## How this was verified

Because the build environment has **no MySQL/MariaDB server** available, testing
was done in three layers, each honest about what it does and does not prove:

1. **Static analysis** — `php -l` on **every** PHP file (102 files).
2. **Integration render + read-path tests** — the real framework was booted
   against a **SQLite mirror** of the schema; every view template was rendered
   with realistic data and the model read-queries were executed against a live
   (SQLite) database. This proves the PHP/HTML/logic works end-to-end for the
   read paths and that all 40+ templates render without runtime errors.
3. **Targeted unit tests** — pure logic that needs no DB (crypto, PDF, router,
   SQL splitter, pricing math, upload validation, backup/restore, update
   protected-file rules).

> **What is NOT machine-verified here:** MySQL-*specific* SQL executed against a
> real MySQL server — the DDL in `schema.sql`, `ON DUPLICATE KEY`, `GREATEST()`,
> `DATE_SUB()/CURDATE()`, `SHOW TABLES`, `FULLTEXT` and the `JSON` column type.
> These are written to MySQL 8 / MariaDB syntax and the installer performs a live
> **Test Connection** (Step 2) and a real **table-create run** (Step 3) on the
> target database, which is where they execute for real. Payment capture and the
> live GitHub download/apply require a real Razorpay account and GitHub repo
> respectively and must be validated on a staging host.

**Automated result: 89 checks executed, 89 passed, 0 failed.**

---

## Module verification table

| Module | Test Case | Expected | Status |
|--------|-----------|----------|--------|
| Lint | `php -l` on all 102 PHP files | 0 syntax errors | ✅ 102/102 |
| Installer | `schema.sql` splits into discrete statements | ≥15 clean statements | ✅ 23 |
| Installer | `demo_data.sql` splits without merging INSERTs (handles `&amp;` semicolon) | no merged statements | ✅ 17, 0 merged |
| Installer | SQL splitter preserves semicolons inside string literals | intact | ✅ |
| Installer | Requirements check detects PHP/extensions/writable dirs | pass/fail per item | ✅ (logic) |
| Installer | Generates `config.php` + `.env` with random APP_KEY, writes `installed.lock` | files written, lock set | ✅ (code path) |
| Security | AES-256-GCM encrypt→decrypt round-trip (GitHub token) | original recovered | ✅ |
| Security | AES decrypt with wrong key | returns null (no leak) | ✅ |
| Security | bcrypt hash + verify (right/wrong password) | true / false | ✅ |
| Security | Upload validation: valid PNG | accepted | ✅ |
| Security | Upload validation: `.php` extension | rejected | ✅ |
| Security | Upload validation: extension/content MIME mismatch | rejected (finfo sniff) | ✅ |
| Routing | Named param `{slug}` extraction | value captured | ✅ |
| Routing | Numeric `{id}` param | captured | ✅ |
| Routing | POST route match | handler runs | ✅ |
| Routing | Unmatched URL | returns null → 404 | ✅ |
| Login (customer) | `Auth::attempt` path + session | model/query executes | ✅ (read-path) |
| Login (admin) | admin login view renders; throttle logic present | renders | ✅ |
| Product Add | Admin product form renders (create + edit) | renders with data | ✅ |
| Product | Variant distinct attributes / images / variants queries | rows returned | ✅ |
| Catalog | `Product::browse` with category+color+price+rating+sort filters | filtered rows | ✅ |
| Catalog | Search auto-suggest query | rows returned | ✅ |
| Cart | Add item + `Cart::detailed` pricing | totals computed | ✅ |
| Cart | **Wholesale** price applied at qty ≥ threshold (12 pcs → ₹149) | 149.00 | ✅ |
| Cart | Deal/sale/variant price precedence | correct unit price | ✅ |
| Checkout | Coupon 10% of ₹1000 capped at ₹150 | discount = ₹100 | ✅ |
| Checkout | Coupon validity (min order, expiry, usage) | ok/echo message | ✅ |
| Checkout | Checkout + Razorpay + success + track views render | render | ✅ |
| Payment | Razorpay HMAC-SHA256 signature verify logic | matches expected | ✅ (unit) |
| Order | Order items + status history read | rows returned | ✅ |
| Order | Admin order view shows customization (name/photo) | rendered incl. upload link | ✅ |
| Order | Invoice PDF generated (valid `%PDF…%%EOF`, xref, offsets) | valid PDF, 2.3 KB | ✅ |
| Dashboard | Revenue/top-products aggregates + dashboard view render | render | ✅ |
| Reports | Reports view + stat cards render | render | ✅ |
| Settings | Settings + admin-users views render; secrets not pre-filled | render | ✅ |
| Update System | Repo URL normalisation (URL/.git → owner/repo) | owner/repo | ✅ |
| Update System | Protected-file matching (config, .env, uploads/*) | protected | ✅ |
| Update System | Normal code file not protected | overwritable | ✅ |
| Update System | System-update view renders (config, logs, backups) | render | ✅ |
| Backup/Rollback | Restore skips protected `config.php`, applies new files | protected kept, new applied | ✅ |
| Migrations | `pending()` lists un-applied migrations from ledger | baseline listed | ✅ |
| Env | `.env` parse (quotes, comments, defaults) | values correct | ✅ |
| Views | **All 40+ templates render** (storefront, auth, account, admin, errors) | no runtime errors | ✅ 45/45 |

---

## Manual acceptance checklist (run on your MySQL host after install)

These require a live MySQL server + real accounts and should be ticked on staging:

- [ ] Installer completes all 6 steps on a fresh MySQL DB; `installed.lock` created; re-opening `/install` redirects to home.
- [ ] Admin login works; wrong password is rejected; 8 bad attempts throttle.
- [ ] Add a product with 2 variants + 2 images; front-end shows gallery, variant price/stock switching.
- [ ] Add a customizable keychain; place an order with a typed name + uploaded photo; confirm the admin order page shows both.
- [ ] Wholesale price kicks in at the configured quantity in the cart.
- [ ] Apply a coupon; shipping + GST reflected in the grand total.
- [ ] COD order places and appears in admin; status update + tracking number save; invoice PDF downloads; shipping label prints.
- [ ] Razorpay (test keys): order created, payment signature verified, order marked paid.
- [ ] System Update: save repo + token; **Check for Update** shows commit/changelog; **Update Now** runs backup→download→apply→migrate→version bump; a forced failure triggers auto-rollback; **Restore Backup** works.
- [ ] `/config/config.php` and `/.env` are not web-accessible; a `.php` file in `/uploads` does not execute.

## Reproducing the automated tests

The automated suite runs against a SQLite mirror and needs no MySQL:

```bash
# 1. Lint everything
find app public config database migrations -name '*.php' -exec php -l {} \;
# 2/3. Render + unit tests were run from a harness that boots the framework
#      against a SQLite schema and renders every view. See VERIFICATION notes.
```
