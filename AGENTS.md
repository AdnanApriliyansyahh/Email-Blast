# AGENTS.md

## Project Overview
Multi-SMTP Email & Multi-Gateway WhatsApp Blaster Web Application (Omnichannel Edition) for cPanel Shared Hosting (PHP 8.0–8.3+ + MySQL/MariaDB, Apache/LiteSpeed). Single-admin bulk marketing application with dual dispatch (browser AJAX batch worker and background CLI cron) for both Email and WhatsApp channels. Product specification is in `PRD.md`.

## Hard Constraints
- **Zero Node.js / Zero npm / Zero Composer**: Do not add `package.json`, `composer.json`, bundlers, or build steps. Frontend assets load strictly via CDN (Bootstrap 5.3.3, Bootstrap Icons 1.11.3, FontAwesome 6.5.1, SweetAlert2 v11) plus vanilla CSS/JS in `public/assets/`.
- **Standalone PHPMailer & Native cURL WhatsApp Adapter**: PHPMailer is bundled directly in `core/lib/PHPMailer/` (`PHPMailer.php`, `SMTP.php`, `Exception.php`) and loaded with explicit `require_once`. Do not modify or delete files under `core/lib/`. WhatsApp HTTP requests use native PHP `cURL` in `core/WhatsappMailer.php`.
- **Web Root Boundary**: `public/` is the document root. `config/`, `core/`, `storage/`, `cron.php`, and `import_subscribers.php` must remain outside `public/`.
- **Strict Types & Bilingual UI**: All PHP files start with `declare(strict_types=1);`. All user-facing UI strings, alerts, and logs are in Indonesian.
- **Shared Hosting Limits**: Keep memory and execution bounded. CSV import commits in 500-row PDO transactions (`INSERT IGNORE`); CSV export streams directly to `php://output`.

## Common Commands
- **Syntax check all application PHP files (Bash)**:
  `find . -name "*.php" -not -path "./core/lib/*" -exec php -l {} +`
- **Syntax check all application PHP files (PowerShell)**:
  `Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch 'core[\\/]lib' } | ForEach-Object { php -l $_.FullName }`
- **Syntax check a single file**:
  `php -l public/subscribers.php`
- **Run local dev server (with 64MB upload limits for CSV imports)**:
  `php -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:8000 -t public/`
- **Run background cron dispatcher (CLI only — dispatches both Email & WhatsApp queues)**:
  `php -q cron.php`
- **Run fast CLI CSV subscriber importer (CLI only)**:
  `php import_subscribers.php [path/to/file.csv]` (defaults to `mailist.csv` if omitted)

## Architecture & Entrypoints
- `config/database.php`: Singleton PDO connection (`Database::getConnection()`). Reads `DB_HOST` (default `127.0.0.1`), `DB_NAME` (`db_blast`), `DB_USER` (`user_blast`), `DB_PASS` (`password_blast`). Note: `config/database.php.remote` is a template that adds `DB_PORT` (default `3306`).
- `config/app.php`: Sets timezone to `Asia/Jakarta`, starts session, and defines `getSetting()` (cached per request), `updateSetting()`, and `getBaseUrl()` (strips trailing `/ajax` when called from AJAX endpoints so unsubscribe URLs resolve to `public/`).
- `core/Auth.php`: Session auth (`Auth::requireAuth()` redirects unauthenticated requests to `login.php`). Tracks `is_default_password` in session; when `1`, `public/includes/header.php` renders a persistent security warning banner prompting password change in `settings.php` (does not hard-block navigation).
- `core/SmtpManager.php`: SMTP CRUD, auto-migration (`ensureSchema()` adds `last_used_at DATETIME(6)` and `idx_smtp_rotation` if missing), daily counter reset (`last_reset_date < CURRENT_DATE()`), and true round-robin selection (`ORDER BY (last_used_at IS NOT NULL), last_used_at ASC, id ASC`).
- `core/QueueManager.php`: Email Campaign CRUD and queue lifecycle (`pending` -> `processing` -> `sent` / `failed` / `exhausted`). `populateQueue()` deletes existing queue rows for the campaign and re-populates from `subscribers WHERE status = 'active' AND email IS NOT NULL AND email != ''`.
- `core/Mailer.php`: PHPMailer wrapper with SSL peer verification disabled for shared-hosting compatibility. Replaces merge tags (`{{nama}}`, `{{name}}`, `{{email}}`, `{{unsubscribe_url}}` — empty name defaults to `'Pelanggan'`) in both subject and body. Handles per-item SMTP failover via `sendItemWithRotation()`.
- `core/WaGatewayManager.php`: WhatsApp Gateway CRUD (`wa_gateways`), auto-migration (`ensureSchema()` creates `wa_gateways` table if missing), daily quota reset, and true round-robin selection across active WhatsApp devices/gateways.
- `core/WaQueueManager.php`: WhatsApp Campaign CRUD (`wa_campaigns`) and queue lifecycle (`wa_queue`). `populateQueue()` populates from `subscribers WHERE status = 'active' AND phone IS NOT NULL AND phone != ''`.
- `core/WhatsappMailer.php`: Multi-provider WhatsApp cURL sender (`fonnte`, `wablas`, `waha`, `gowa`, `meta`, `custom`). Handles recursive Spintax evaluation (`{Halo|Hai}`), merge tags (`{{nama}}`, `{{name}}`, `{{phone}}`, `{{whatsapp}}`, `{{email}}`, `{{unsubscribe_url}}`), media attachments (`none`, `image`, `document`), and per-item gateway failover via `sendItemWithRotation()`.
- `core/SubscriberManager.php`: Omnichannel subscriber CRUD (auto-migrates `phone VARCHAR(30) NULL` and nullable `email`), phone number normalization (`normalizePhone()` converts `08xx` to `628xx`), token-based unsubscribe, 500-row batched CSV import (accepts `email`, `phone`/`whatsapp`/`no_hp`/`telepon`, and `name`/`nama` headers), and streaming CSV export.
- `public/includes/header.php` & `footer.php`: Shared layout wrapper with separate sidebar sections for **Operasional Email** (`index.php`, `campaigns.php`, `queue.php`), **Operasional WhatsApp** (`wa_campaigns.php`, `wa_queue.php`), and **Data & Konfigurasi** (`subscribers.php`, `smtp.php`, `wa_gateways.php`, `settings.php`).
- `public/assets/js/blast-runner.js`: Shared live telemetry AJAX worker supporting configurable `endpointUrl` (`ajax/send_batch.php` or `ajax/send_wa_batch.php`), `unitLabel` (`email` or `WA`), and randomized batch delay (`minDelayMs` to `maxDelayMs`).

## Operational Quirks & Invariants
- **Auto-Migration (`ensureSchema()`)**: `SmtpManager`, `SubscriberManager`, `WaGatewayManager`, and `WaQueueManager` automatically create or alter required tables/columns on the fly so existing installations upgrade seamlessly without manual SQL re-imports.
- **Failover vs. Exhaustion (SMTP & WhatsApp Gateways)**: In `Mailer::sendItemWithRotation()` and `WhatsappMailer::sendItemWithRotation()`, if a server/gateway fails during send, `recordFailure()` increments `fail_count`, updates `last_used_at = NOW(6)` and `last_error_message`, and immediately retries with the next available active server/gateway excluding failed IDs for that item. An item is only marked `exhausted` (and remaining campaign items moved to `exhausted`, pausing the campaign) when `getAvailableSmtp()` or `getAvailableGateway()` returns `null`.
- **Daily Quota Reset & Reactivation**: Always call `resetDailyCountersIfNeeded()` followed by `reactivateExhaustedItems()` for both SMTP/Email and WhatsApp before inspecting or dispatching queue items (done in `cron.php`, `public/ajax/send_batch.php`, `public/ajax/send_wa_batch.php`, `public/queue.php`, `public/wa_queue.php`, and `public/index.php`).
- **WhatsApp Anti-Banned Throttling**: WhatsApp dispatching applies randomized delays between `wa_min_delay_seconds` and `wa_max_delay_seconds` (in both `blast-runner.js` and `cron.php`) plus a 1-second micro-sleep between items within the same AJAX batch in `public/ajax/send_wa_batch.php`.
- **Cron Concurrency Lock**: `cron.php` enforces CLI-only execution (`php_sapi_name() === 'cli'`) and acquires a non-blocking exclusive flock (`LOCK_EX | LOCK_NB`) on `storage/cron.lock`. Ensure `storage/` remains writable.
- **PHP 8.4+ CSV Escape Parameter**: `fgetcsv()` and `fputcsv()` calls explicitly pass all 5 arguments `(..., ',', '"', '\\')` to avoid PHP 8.4 deprecation warnings. Preserve this signature in new CSV code.
- **Theme Persistence**: UI defaults to dark mode (`:root` in `public/assets/css/style.css`) and switches to light mode via `data-theme="light"` on `<html>` stored in `localStorage.getItem('theme')`.
