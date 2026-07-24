# Smart GitHub Auto-Update System — Setup & Guide

The admin panel can pull new versions of the application straight from a GitHub
repository — no FTP, no manual file uploads. Find it under
**Admin → System Update** (`/admin/system-update`). Only a **Super Admin** can
run updates or restores.

---

## 1. One-time setup

In **Admin → System Update → Repository Configuration**:

| Field | Example | Notes |
|-------|---------|-------|
| **Repository** | `your-org/sm-store` or `https://github.com/your-org/sm-store` | A full URL is auto-normalised to `owner/repo`. |
| **Branch** | `main` | The branch updates are pulled from. |
| **Personal Access Token** | `github_pat_...` | Needed for **private** repos (and to avoid API rate limits on public ones). Stored **AES-256 encrypted** using your `APP_KEY`. Leave blank on a later save to keep the existing token. |
| **Extra protected files** | one path per line | Anything here is never overwritten by an update (added to the built-in list). |

**Creating a GitHub token:** GitHub → *Settings → Developer settings →
Personal access tokens*. A **fine-grained** token with **Contents: Read-only**
on the target repo is enough. Paste it once and save.

### Protected files (never overwritten)

The following are always preserved across updates:

```
config/config.php
.env
public/uploads/          (all customer & product uploads)
backups/                 (all backups)
storage/                 (cache, logs, sessions)
public/install/installed.lock
```

…plus any **Extra protected files** you add. These are shown read-only on the
page so you always know what is safe.

---

## 2. Check for updates

Click **Check for Update**. The system calls the GitHub API and shows:

- **Current version** and the installed commit,
- the **new commit** SHA, **message**, **author** and **date**,
- the **changelog** (every commit between installed and latest),
- the **list of changed files**.

If nothing is newer, it shows **“You are up to date ✓”**.

---

## 3. Update Now (one click)

Pressing **Update Now** runs this pipeline, with a **live progress bar** and
per-step log:

1. **Maintenance mode ON** — visitors see a friendly "be back soon" page; the
   admin panel stays usable.
2. **Auto backup** — a ZIP of all application files **and** a full database SQL
   dump are written to `/backups/backup_<datetime>_pre-update/`.
3. **Download** — the branch ZIP is downloaded from GitHub (using your token).
4. **Extract & apply** — new/changed files are copied in; **protected files are
   skipped**.
5. **Migrate** — any new SQL files in `/migrations` are applied in order and
   recorded in the `migrations` table so they never run twice.
6. **Clear cache/temp**.
7. **Bump version** — read from the repo's `VERSION` file (or auto-incremented)
   and saved to the DB; the installed commit SHA is recorded.
8. **Log** — who updated, when, from→to version, and the result.
9. **Maintenance mode OFF**.

### Automatic rollback

If **any** step fails, the system automatically:
- restores files from the backup ZIP (respecting protected files),
- restores the database from the SQL dump,
- clears cache, records a `rolled_back` log entry,
- and turns maintenance mode off.

Your site is returned to exactly the previous working version.

### Manual restore

The **Backups** card lists every backup with a **Restore** button, so you can
roll back to any earlier snapshot at any time.

---

## 4. Publishing an update (repo side)

1. Commit your changes to the configured branch.
2. Bump the `VERSION` file (e.g. `1.0.1`).
3. For schema changes, add a new file to `migrations/` using a sortable,
   descriptive name, e.g. `2025_02_15_101500_add_gift_wrap_column.sql`.
   Only migrations **newer than** those already recorded will run.
4. In the admin panel, click **Check for Update → Update Now**.

> **Migration tip:** write idempotent, additive SQL where possible
> (`ADD COLUMN IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS`). Never rename or
> drop columns that older running code still reads in the same release.

---

## 5. How secrets are protected

- The GitHub token is encrypted with **AES-256-GCM** before being stored, using a
  key derived from your `.env` `APP_KEY`. It is only decrypted in memory when a
  GitHub request is made, and is never rendered back into the page.
- All update actions require an authenticated **Super Admin** session and pass
  CSRF verification.
