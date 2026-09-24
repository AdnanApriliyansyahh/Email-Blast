# AGENTS.md

## Project Overview
Multi-SMTP Email Blaster Web Application for cPanel Shared Hosting (PHP 8.x + MySQL/MariaDB, Apache/LiteSpeed). Single-admin bulk mailing tool with dual dispatch: AJAX web runner and background CLI cron. Specs in `PRD.md`.

## Hard Constraints
- **Zero Node.js / Zero npm**: No JS bundlers, package managers, or build steps. UI loads exclusively via CDN (Bootstrap 5.3, Bootstrap Icons, SweetAlert2).
- **Standalone PHPMailer**: Located in `core/lib/PHPMailer/` (PHPMailer.php, SMTP.php, Exception.php). Do not add Composer or autoloader.
- **Web Root Boundary**: `public/` is document root. Application code (`config/`, `core/`, `storage/`) stays outside web root.
- **Shared Hosting Limits**: Low memory (`ini_set('memory_limit', '256M')`), strict timeouts. CSV import uses 500-row PDO transactions; CSV export streams directly via `php://output`.

## Common Commands
- **Lint / Syntax Check (all application code)**:
  `find . -name "*.php" -not -path "./core/lib/*" -exec php -l {} +`
- **Lint single file**:
  `php -l <file.php>`
- **Run local dev server**:
  `php -S 127.0.0.1:8000 -t public/`
- **Run CLI cron job**:
  `php -q cron.php`

## Architecture & Code Map
- `config/database.php`: Singleton PDO connection (`Database::getConnection()`). Reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` env vars or falls back to defaults.
- `config/app.php`: Timezone (`Asia/Jakarta`), session init, `getSetting()`, `updateSetting()`, `getBaseUrl()`.
- `core/Auth.php`: Session-based admin auth. Enforces `is_default_password` flag check; blocks access until password changed in `settings.php`.
- `core/SmtpManager.php`: SMTP account CRUD, daily quota tracking (`quota_limit`, `used_today`, `last_reset_date`), least-utilized rotation, failure counter (`fail_count`).
- `core/QueueManager.php`: Queue lifecycle (`pending` -> `processing` -> `sent` / `failed` / `exhausted`), batch processing, auto-reactivate exhausted items on quota reset.
- `core/Mailer.php`: PHPMailer wrapper, merge tag replacements (`{{nama}}`, `{{email}}`, `{{unsubscribe_url}}`), failover handling.
- `cron.php`: Non-interactive CLI background sender with file lock (`storage/cron.lock`).
- `public/ajax/send_batch.php`: Interactive web console dispatcher endpoint.

## Key Rules & Edge Cases
- **Default Credentials**: Default login `admin` / `admin`. Force-redirected to `settings.php` until default password updated.
- **SMTP Quota Reset**: Compare `last_reset_date < CURRENT_DATE()`. When reset occurs, call `QueueManager::reactivateExhaustedItems()` to flip `exhausted` records back to `pending`.
- **SMTP Connection Failover**: On connection failure, increment `fail_count`, record `last_error_message`, and switch to next available active SMTP. Do not mark queue item failed unless all SMTPs exhausted.
- **Cron Lock**: `cron.php` must acquire non-blocking flock on `storage/cron.lock`. Exit cleanly if locked.
