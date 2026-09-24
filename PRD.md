# Product Requirements Document (PRD)
# Sistem Web Multi-SMTP Email Blaster (cPanel Ready)

| Metadata Dokumen | Deskripsi |
| :--- | :--- |
| **Nama Projek** | Multi-SMTP Email Blaster Web Application |
| **Versi Dokumen** | 1.0.0 (Production-Ready Spec) |
| **Target Lingkungan** | cPanel Shared Hosting (PHP 8.x, MySQL/MariaDB) |
| **Dependensi Eksternal** | Zero Node.js / Zero npm (Standalone PHP + CDN Assets) |
| **Penulis / Arsitek** | System Architect & Senior Fullstack Engineer |
| **Target Implementasi** | OpenCode AI Coding Agent |

---

## 1. Executive Summary & Ringkasan Projek

Aplikasi **Multi-SMTP Email Blaster** adalah perangkat lunak berbasis web mandiri (*self-hosted*) yang dirancang khusus untuk berjalan secara optimal di lingkungan **cPanel Shared Hosting**. Aplikasi ini mengatasi limitasi umum pada shared hosting (seperti batasan *max execution time*, batas memori rendah, serta ketiadaan akses shell Node.js/npm) dengan menghadirkan mesin pengiriman email massal berkinerja tinggi.

Keunggulan utama aplikasi ini adalah:
1. **Multi-SMTP Engine:** Kemampuan mengelola dan merotasi beberapa akun/layanan SMTP sekaligus dengan batasan kuota harian independen (*daily limit*), auto-failover, dan pengacakan/round-robin.
2. **Dual-Dispatch Engine:** Eksekusi pengiriman fleksibel melalui **AJAX Chunking** (antarmuka browser dengan progress bar real-time) dan **cPanel Cron Job CLI** (berjalan otomatis di latar belakang server).
3. **Manajemen Kontak Lengkap:** Mendukung download template CSV resmi, import ribuan kontak anti-duplikasi secara cepat (PDO Transactions), dan ekspor data berbasis *memory-efficient stream*.
4. **UI/UX Pro Max:** Antarmuka visual tingkat lanjut berstandar SaaS enterprise menggunakan Bootstrap 5 CDN + Custom CSS Variables, tata letak responsif, micro-interactions, dashboard analitik interaktif, dan penanganan feedback real-time.

---

## 2. Batasan Teknis & Lingkungan Hosting (Environment Constraints)

| Parameter | Spesifikasi Wajib |
| :--- | :--- |
| **Web Server** | Apache / LiteSpeed (Standar cPanel) |
| **PHP Version** | PHP 8.0 - 8.3 (Native OOP, PDO MySQL, cURL, OpenSSL, mbstring) |
| **Database** | MySQL 5.7+ / MariaDB 10.3+ |
| **Node.js / npm** | **TIDAK TERSEDIA (DILARANG MENGGUNAKAN BUILD STEP NPM)** |
| **Frontend Libraries** | Dimuat murni via CDN resmi (Bootstrap 5.3, Bootstrap Icons, FontAwesome 6, SweetAlert2) |
| **Mailing Engine** | **PHPMailer v6.x Standalone** (diletakkan langsung pada direktori `core/lib/PHPMailer` tanpa Composer) |
| **Eksekusi Background** | Script CLI `cron.php` yang dipicu cPanel Cron Jobs atau AJAX worker loop pada browser |

---

## 3. Struktur Direktori & File Projek

Projek harus disusun secara modular, terpisah antara core logic, aset publik, dan konfigurasi:

```text
email-blaster/
│
├── config/
│   ├── database.php             # Inisialisasi PDO MySQL singleton & helper DB
│   └── app.php                  # Konfigurasi global (timezone, app_name, secret_key)
│
├── core/
│   ├── Auth.php                 # Manajemen sesi, enkripsi password, audit login
│   ├── SmtpManager.php          # Algoritma rotasi SMTP, hitung kuota, failover logic
│   ├── SubscriberManager.php   # Parser CSV, validator email, generator template & export
│   ├── QueueManager.php         # Manajemen status antrean email (pending/processing/sent/failed)
│   ├── Mailer.php               # Wrapper PHPMailer dengan penanganan error & timeout
│   └── lib/
│       └── PHPMailer/           # Library PHPMailer (PHPMailer.php, SMTP.php, Exception.php)
│
├── public/                      # Document Root publik
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css        # UI/UX Pro Max custom styling, token warna, cards, badge
│   │   └── js/
│   │       ├── app.js           # Utilitas umum UI, alert, modal handler
│   │       └── blast-runner.js  # Mesin AJAX chunking loop, delay timer, progress meter
│   │
│   ├── index.php                # Dashboard utama (ringkasan statistik, kuota SMTP harian)
│   ├── login.php                # Halaman login otentikasi
│   ├── logout.php               # Hancurkan sesi & redirect
│   ├── smtp.php                 # CRUD Server SMTP & Tombol Test Connection
│   ├── subscribers.php          # Manajemen kontak, filter status, form modal
│   ├── template_subscribers.php # Endpoint download file contoh CSV
│   ├── export_subscribers.php   # Endpoint streaming export CSV
│   ├── campaigns.php            # CRUD Kampanye email, preview template variabel
│   ├── queue.php                # Monitor antrean & Panel Eksekusi Blast AJAX
│   ├── settings.php             # Konfigurasi akun admin, ganti password, limit global
│   ├── unsubscribe.php          # Endpoint publik konfirmasi berhenti berlangganan
│   │
│   └── ajax/
│       ├── send_batch.php       # API worker AJAX pengirim 10-20 email per batch
│       ├── test_smtp.php        # API penguji handshake socket SMTP
│       └── get_stats.php        # API pembaruan statistik dashboard secara real-time
│
├── cron.php                     # Runner CLI untuk cPanel Cron Job
├── schema.sql                   # Skema DDL Database MySQL lengkap
├── template_subscribers.csv     # File template CSV default
└── README.md                    # Panduan instalasi dan setup cron cPanel
```

---

## 4. Spesifikasi Database (schema.sql)

Database dirancang dengan integritas data tinggi, indeks pada kolom pencarian antrean, dan foreign keys dengan cascade:

```sql
-- Nonaktifkan foreign key checks sementara untuk instalasi bersih
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tabel Users (Autentikasi Admin)
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `email` VARCHAR(150) NULL,
    `is_default_password` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Server SMTP
DROP TABLE IF EXISTS `smtp_servers`;
CREATE TABLE `smtp_servers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(100) NOT NULL COMMENT 'Label pengenal (misal: SES Utama, Brevo Cadangan)',
    `host` VARCHAR(150) NOT NULL,
    `port` INT NOT NULL DEFAULT 587,
    `encryption` ENUM('tls', 'ssl', 'none') DEFAULT 'tls',
    `username` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `from_name` VARCHAR(100) NOT NULL,
    `from_email` VARCHAR(150) NOT NULL,
    `reply_to` VARCHAR(150) NULL,
    `daily_limit` INT NOT NULL DEFAULT 500 COMMENT 'Batas maksimal pengiriman per hari',
    `sent_today` INT NOT NULL DEFAULT 0 COMMENT 'Jumlah email yang berhasil dikirim hari ini',
    `last_reset_date` DATE NOT NULL DEFAULT (CURRENT_DATE),
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `fail_count` INT NOT NULL DEFAULT 0 COMMENT 'Akumulasi error koneksi',
    `last_error_message` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_smtp_active_limit` (`is_active`, `sent_today`, `daily_limit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Kontak (Subscribers)
DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE `subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `name` VARCHAR(100) NULL,
    `status` ENUM('active', 'unsubscribed', 'bounced') NOT NULL DEFAULT 'active',
    `unsubscribe_token` VARCHAR(64) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_subscriber_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Kampanye Email
DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE `campaigns` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body_html` LONGTEXT NOT NULL,
    `total_recipients` INT DEFAULT 0,
    `sent_count` INT DEFAULT 0,
    `failed_count` INT DEFAULT 0,
    `status` ENUM('draft', 'queued', 'processing', 'completed', 'paused') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Antrean Pengiriman (Email Queue)
DROP TABLE IF EXISTS `email_queue`;
CREATE TABLE `email_queue` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT NOT NULL,
    `subscriber_id` INT NOT NULL,
    `smtp_id` INT NULL,
    `status` ENUM('pending', 'processing', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    `attempts` INT DEFAULT 0,
    `error_message` TEXT NULL,
    `sent_at` DATETIME NULL,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`smtp_id`) REFERENCES `smtp_servers`(`id`) ON DELETE SET NULL,
    INDEX `idx_queue_status` (`status`, `campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Pengaturan Sistem Global
DROP TABLE IF EXISTS `app_settings`;
CREATE TABLE `app_settings` (
    `key_name` VARCHAR(50) PRIMARY KEY,
    `value_content` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data Awal
-- Password default: 'admin' di-hash menggunakan BCRYPT (PASSWORD_BCRYPT)
INSERT INTO `users` (`username`, `password`, `is_default_password`) 
VALUES ('admin', '$2y$10$eA3f7k1.b6fPshXw1u3a1.Yj3oHqG6kZ7vR5d2m0Xn9L1yF4uWcWe', 1);

INSERT INTO `app_settings` (`key_name`, `value_content`) VALUES
('app_title', 'Multi-SMTP Blaster Pro'),
('global_batch_size', '15'),
('batch_delay_seconds', '2'),
('track_unsubscribes', '1');

SET FOREIGN_KEY_CHECKS = 1;
```

---

## 5. Rincian Fungsional Modul Utama

### 5.1. Modul 1: Autentikasi & Keamanan Pengguna
1. **Login Standar:**
   * Kredensial bawaan pertama kali: `username = admin`, `password = admin`.
   * Pengecekan password menggunakan fungsi aman PHP `password_verify($password, $user['password'])`.
   * Penyimpanan session PHP berbasis token aman (`session_regenerate_id(true)` saat berhasil login).
2. **Paksa Ganti Password Default (Security Guard):**
   * Setiap kali user login, sistem memeriksa field `is_default_password == 1`.
   * Jika masih aktif, tampilkan modal peringatan permanen (*dismissible alert banner* di header) dan tombol pintas ke `settings.php`.
   * Di `settings.php`, jika admin mengubah password, ubah `is_default_password = 0`.
3. **Proteksi Akses:**
   * Setiap halaman dalam direktori `public/` wajib meng-include middleware otentikasi. Jika sesi kosong, arahkan langsung (*302 redirect*) ke `login.php`.

### 5.2. Modul 2: Multi-SMTP Engine, Rotasi & Auto-Failover
1. **Koneksi Dinamis:**
   * Mendukung koneksi SSL (port 465), TLS (port 587), dan non-enkripsi (port 25).
   * Fitur *Test SMTP Connection*: Mengetes handshake socket SMTP dan autentikasi login via AJAX tanpa mengirim pesan uji ke email publik.
2. **Logika Reset Kuota Harian:**
   * Setiap kali `SmtpManager::getAvailableSmtp()` dipanggil, sistem mengeksekusi:
     ```sql
     UPDATE smtp_servers 
     SET sent_today = 0, last_reset_date = CURRENT_DATE() 
     WHERE last_reset_date < CURRENT_DATE();
     ```
3. **Algoritma Rotasi Round-Robin:**
   * Sistem memilih SMTP aktif (`is_active = 1`) yang memiliki sisa kuota (`sent_today < daily_limit`).
   * Urutan pemilihan menggunakan rotasi bergantian berbasis SMTP ID terakhir yang berhasil atau acak tertimbang (*least utilized*).
4. **Auto-Failover Mechanism:**
   * Jika SMTP terpilih melemparkan *exception* koneksi saat pengiriman (`PHPMailerException`):
     - Tingkatkan nilai `fail_count = fail_count + 1`.
     - Catat pesan error di kolom `last_error_message`.
     - Jangan gagalkan antrean email terkait!
     - Secara instan, oper email ke SMTP aktif berikutnya yang masih memiliki kuota.
     - Jika seluruh SMTP gagal atau kehabisan kuota harian, hentikan batch dan set status antrean menjadi `failed` dengan log jelas.

### 5.3. Modul 3: Manajemen Kontak (Import, Export & Template CSV)
1. **Download Template CSV (`template_subscribers.php`):**
   * Menyediakan file instan `template_subscribers.csv` dengan struktur:
     ```csv
     email,name
     john.doe@example.com,John Doe
     jane.smith@example.com,Jane Smith
     ```
2. **Import CSV Cepat & Aman (High Performance):**
   * Menggunakan `fgetcsv()` native PHP dengan pemindaian *stream*.
   * Validasi sintaks email via `filter_var($email, FILTER_VALIDATE_EMAIL)`.
   * Generate token unik per kontak (`bin2hex(random_bytes(16))`) untuk keperluan unsubscribe satu klik.
   * Eksekusi database menggunakan `INSERT IGNORE INTO subscribers (email, name, unsubscribe_token) VALUES (...)` yang dibungkus dalam blok transaksi (`beginTransaction()` dan `commit()` per 500 baris data) guna mencegah timeout di cPanel.
3. **Export CSV Memory-Efficient (`export_subscribers.php`):**
   * Menggunakan stream `php://output` dan `fputcsv()`.
   * Mendukung filter status via parameter URL: `?status=all`, `?status=active`, `?status=unsubscribed`, `?status=bounced`.
   * Pengambilan baris data via kursor unbuffered PDO sehingga mampu mengekspor ratusan ribu kontak tanpa membebani RAM hosting.
4. **Mekanisme Unsubscribe Mandiri (`unsubscribe.php`):**
   * Halaman publik minimalis: ketika penerima mengklik tautan `{{unsubscribe_url}}`, status di tabel `subscribers` diubah menjadi `unsubscribed`.
   * Email yang telah berstatus `unsubscribed` otomatis dikecualikan dari antrean kampanye baru.

### 5.4. Modul 4: Pembuat Kampanye (Campaign Builder)
1. **Komposisi Email:**
   * Input judul kampanye (internal name), subject email, dan template pesan HTML.
   * Mendukung tombol sisipkan variabel merge tag:
     - `{{nama}}` -> Diganti dengan nama kontak (atau fallback jika kosong).
     - `{{email}}` -> Diganti dengan email kontak.
     - `{{unsubscribe_url}}` -> Menghasilkan tautan berhenti langganan unik sesuai token.
2. **Pembuatan Antrean (Queue Population):**
   * Saat user menekan "Generate Queue", sistem melakukan query massal:
     ```sql
     INSERT INTO email_queue (campaign_id, subscriber_id, status)
     SELECT :campaign_id, id, 'pending' 
     FROM subscribers 
     WHERE status = 'active';
     ```
   * Total penerima diperbarui pada tabel `campaigns`.

### 5.5. Modul 5: Mesin Pengiriman Ganda (Dual Dispatch Engine)
1. **Metode A: AJAX Chunking (Web Browser Live Mode):**
   * User membuka halaman `queue.php` dan menekan "Start Blasting".
   * JavaScript (`blast-runner.js`) menjalankan panggilan rekursif ke `ajax/send_batch.php` dengan parameter batch (misal 15 email).
   * Menghitung jeda (*throttle delay*, misal 2 detik) antar batch untuk menjaga reputasi IP pengirim.
   * UI menyajikan progress bar animasi real-time, counter email terkirim, counter gagal, dan log aktivitas dinamis.
   * Fitur kontrol: Tombol **Pause / Resume** dan **Stop**.
2. **Metode B: cPanel Cron Job CLI (`cron.php`):**
   * Script dirancang untuk dijalankan via command line interface cPanel:
     ```bash
     * * * * * /usr/local/bin/php -q /home/USER/public_html/cron.php >/dev/null 2>&1
     ```
   * Mengambil batch antrean berstatus `pending` (misal 50 email per menit).
   * Proteksi *overlapping execution* menggunakan lock file (`storage/cron.lock`) sehingga tidak terjadi pengiriman ganda jika proses cron sebelumnya belum tuntas.

---

## 6. Spesifikasi Desain UI/UX Pro Max

Sistem mengadopsi standar visual **UI/UX Pro Max** yang memadukan ergonomi kerja modern, keterbacaan tinggi, serta pengalaman interaktif yang responsif:

### 6.1. Design Tokens & Color Palette
* **Primary (Brand Accent):** `#4f46e5` (Indigo modern, memberikan kesan terpercaya dan profesional).
* **Primary Hover/Dark:** `#4338ca`
* **Success (Delivered / Active):** `#10b981` (Emerald green).
* **Danger (Failed / Error / Bounce):** `#ef4444` (Rose red).
* **Warning (Limit Approaching / Paused):** `#f59e0b` (Amber).
* **Background Body:** `#f8fafc` (Slate 50, bersih dan nyaman untuk mata).
* **Surface / Card Background:** `#ffffff` (Murni putih dengan shadow halus `0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1)`).
* **Sidebar Dark Theme:** `#0f172a` (Slate 900) dengan link aktif beraksen indigo menyala.
* **Text Primary:** `#0f172a` (Tingkat kontras tinggi, ramah aksesibilitas WCAG AAA).
* **Text Muted:** `#64748b` (Slate 500 untuk subjudul dan label sekundair).

### 6.2. Tipografi & Tata Huruf
* **Font Family:** Inter / System UI Font Stack (`-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`).
* **Hierarchy:**
  - H1/Page Title: `24px (1.5rem)`, font-weight `700`, line-height `1.2`.
  - H2/Section Title: `18px (1.125rem)`, font-weight `600`.
  - Stat Cards Value: `28px (1.75rem)`, font-weight `700`, monospace tracking untuk angka.
  - Body Text: `14px (0.875rem)`, line-height `1.5`.
  - Badges & Microcopy: `12px (0.75rem)`, font-weight `600`, uppercase tracking `0.05em`.

### 6.3. Desain Komponen UI
1. **Stat Cards (Dashboard):**
   * Memiliki ikon svg modern dengan latar belakang pill berwarna lembut.
   * Menampilkan tren angka (misal: "Hari Ini: 1.250 / 5.000 Terkirim").
   * Progress ring / bar kecil di bawah setiap kartu SMTP yang menunjukkan sisa kuota hari ini secara visual.
2. **Tabel Data Interaktif:**
   * Header tabel berwarna slate lembut dengan border tipis `#e2e8f0`.
   * Efek *row hover* halus `#f1f5f9`.
   * Pagination bersih, filter pencarian instan, dan multi-select batch action.
   * Indikator status berbentuk badge pil dengan dot berkedip (misal: badge hijau untuk `active`, badge merah untuk `failed`).
3. **Live Blast Progress Console (`queue.php`):**
   * **Visual Progress Bar:** Bar bergradasi indigo-emerald dengan animasi striping saat aktif.
   * **Speedometer / Metric Grid:** Menampilkan metrik *Total Antrean*, *Berhasil*, *Gagal*, *Sisa Waktu Estimasi*, dan *SMTP yang Sedang Digunakan*.
   * **Terminal Log Box:** Kotak bergaya konsol gelap (`#0f172a`) dengan font monospace (`#38bdf8`) yang mengalirkan log secara real-time (*auto-scroll*).
4. **Feedback & Micro-Interactions:**
   * Integrasi **SweetAlert2** untuk konfirmasi hapus data dan notifikasi sukses/gagal.
   * Button loading spinner saat proses AJAX berlangsung (mencegah klik ganda).
   * Empty states yang informatif dilengkapi ilustrasi SVG minimalis dan tombol *Call-to-Action* (misal: "Belum ada kontak. Unduh template CSV dan import sekarang").

---

## 7. API / Endpoint AJAX Interaktif

| Endpoint | Method | Parameter Input | Output JSON | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `ajax/test_smtp.php` | `POST` | `smtp_id` | `{"success": true, "message": "Koneksi & Auth Berhasil!"}` | Melakukan ping handshake socket SMTP |
| `ajax/send_batch.php`| `POST` | `campaign_id`, `batch_size` | `{"success": true, "processed": 15, "sent": 14, "failed": 1, "remaining": 230}` | Mengirim batch antrean via multi-SMTP |
| `ajax/get_stats.php` | `GET`  | `campaign_id` | `{"total": 500, "sent": 350, "failed": 5, "pending": 145}` | Polling status progress blast |

---

## 8. Panduan Implementasi untuk AI Coding Agent

Saat OpenCode AI agent mengeksekusi instruksi ini:
1. Buat seluruh struktur direktori terlebih dahulu.
2. Buat file `schema.sql` sesuai spesifikasi tepat di atas.
3. Buat file koneksi PDO di `config/database.php` dengan penanganan exception yang aman.
4. Implementasikan PHPMailer standalone di `core/lib/PHPMailer/` (buat class loader sederhana jika diperlukan).
5. Buat logika rotasi dan failover di `core/SmtpManager.php`.
6. Buat modul kontak di `core/SubscriberManager.php` dengan transaksi batching dan streaming export.
7. Buat antarmuka visual UI/UX Pro Max di seluruh file `.php` dalam folder `public/`.
8. Uji coba alur autentikasi default (`admin`/`admin`) dan verifikasi fitur ganti password di pengaturan.
9. Buat file `README.md` dengan instruksi lengkap cara impor database dan konfigurasi cron cPanel.

---
Dokumen ini menjadi standar acuan tunggal dalam pengembangan sistem Multi-SMTP Email Blaster.
