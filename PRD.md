# Product Requirements Document (PRD)
# Sistem Web Multi-SMTP Email & Multi-Gateway WhatsApp Blaster (cPanel Ready)

| Metadata Dokumen | Deskripsi |
| :--- | :--- |
| **Nama Projek** | Multi-SMTP Email & WhatsApp Blaster Web Application (Omnichannel Edition) |
| **Versi Dokumen** | 2.5.0 (Production-Ready Omnichannel Spec) |
| **Target Lingkungan** | cPanel Shared Hosting (PHP 8.0–8.3+, MySQL/MariaDB) |
| **Dependensi Eksternal** | Zero Node.js / Zero npm / Zero Composer (Standalone PHP + cURL + CDN Assets) |
| **Penulis / Arsitek** | System Architect & Senior Fullstack Engineer |

---

## 1. Executive Summary & Ringkasan Projek

Aplikasi **Multi-SMTP Email & WhatsApp Blaster** adalah perangkat lunak pemasaran omnichannel berbasis web mandiri (*self-hosted*) yang dirancang khusus untuk berjalan optimal di lingkungan **cPanel Shared Hosting**. Aplikasi ini mengatasi limitasi umum pada shared hosting (batasan *max execution time*, batas memori rendah, serta ketiadaan akses daemon Node.js/npm) dengan menghadirkan mesin pengiriman massal berkinerja tinggi untuk dua saluran utama: **Email** dan **WhatsApp**.

Keunggulan utama aplikasi ini adalah:
1. **Multi-SMTP Email Engine:** Mengelola dan merotasi beberapa akun server SMTP secara *True Round-Robin* (`last_used_at`), kuota harian independen (`daily_limit`), dan *auto-failover* tanpa menggagalkan antrean.
2. **Multi-Gateway WhatsApp Engine:** Mengelola dan merotasi beberapa nomor/device WhatsApp melalui integrasi REST API berbasis `cURL` (**Fonnte**, **Wablas**, **Self-Hosted WAHA**, **Self-Hosted Go-WA**, **Official Meta Cloud API**, dan **Custom HTTP JSON API**) dengan kuota harian per nomor dan *auto-failover*.
3. **Anti-Banned WhatsApp Protection:** Dilengkapi *Spintax Engine* (`{Halo|Hai|Selamat Pagi}`), pengaturan *Random Delay* (jeda acak antar pengiriman), dukungan pengiriman gambar/dokumen via URL, serta pratinjau *Bubble Chat WhatsApp* secara langsung.
4. **Dual-Dispatch Engine:** Eksekusi pengiriman fleksibel melalui **AJAX Chunking** (antarmuka konsol telemetri browser real-time) dan **cPanel Cron Job CLI** (`cron.php` di latar belakang server dengan proteksi `flock`).
5. **Manajemen Kontak Omnichannel:** Mendukung penyimpanan alamat Email dan Nomor WhatsApp (dengan normalisasi nomor otomatis `08xx` $\rightarrow$ `628xx`), import ribuan kontak anti-duplikasi dalam transaksi batch 500 baris, dan ekspor CSV berbasis *memory-efficient stream*.
6. **UI/UX Pro Max:** Antarmuka berstandar SaaS modern menggunakan Bootstrap 5.3 CDN + Custom CSS Tokens, dukungan *Dark Mode* & *Light Mode*, *collapsible sidebar*, dan terminal log real-time.

---

## 2. Batasan Teknis & Lingkungan Hosting (Environment Constraints)

| Parameter | Spesifikasi Wajib |
| :--- | :--- |
| **Web Server** | Apache / LiteSpeed (Standar cPanel) dengan Document Root diarahkan ke `public/` |
| **PHP Version** | PHP 8.0 – 8.3+ (`declare(strict_types=1);`, PDO MySQL, cURL, OpenSSL, mbstring) |
| **Database** | MySQL 5.7+ / MariaDB 10.3+ (InnoDB, `utf8mb4_unicode_ci`) |
| **Node.js / Composer** | **TIDAK DIGUNAKAN (Zero Node.js / Zero npm / Zero Composer)** |
| **Frontend Libraries** | Dimuat murni via CDN resmi (Bootstrap 5.3.3, Bootstrap Icons 1.11.3, FontAwesome 6.5.1, SweetAlert2 v11) |
| **Mailing & WA Engine** | **PHPMailer v6.x Standalone** (`core/lib/PHPMailer/`) & **Native PHP cURL Multi-Adapter** (`core/WhatsappMailer.php`) |
| **Eksekusi Background** | Script CLI `cron.php` (memproses antrean Email & WhatsApp) atau AJAX worker loop pada browser |

---

## 3. Struktur Direktori & File Projek

```text
email-blaster/
│
├── config/
│   ├── database.php             # Inisialisasi PDO MySQL singleton
│   ├── database.php.remote      # Template konfigurasi database remote/cPanel (dengan DB_PORT)
│   └── app.php                  # Konfigurasi global (timezone Asia/Jakarta, session, getSetting, getBaseUrl)
│
├── core/
│   ├── Auth.php                 # Manajemen sesi admin, verifikasi password, deteksi password default
│   ├── SmtpManager.php          # CRUD SMTP, auto-migration, reset kuota harian, round-robin selection
│   ├── QueueManager.php         # Manajemen kampanye & antrean Email (pending/processing/sent/failed/exhausted)
│   ├── Mailer.php               # Wrapper PHPMailer dengan merge tags & per-item SMTP failover
│   ├── WaGatewayManager.php     # CRUD Gateway WhatsApp, auto-migration, reset kuota & round-robin nomor
│   ├── WaQueueManager.php       # Manajemen kampanye & antrean WhatsApp
│   ├── WhatsappMailer.php       # Adapter cURL Multi-Provider WA, Spintax parser & failover gateway
│   ├── SubscriberManager.php    # CRUD kontak omnichannel, normalisasi nomor WA, import/export CSV
│   └── lib/
│       └── PHPMailer/           # Library PHPMailer Standalone (PHPMailer.php, SMTP.php, Exception.php)
│
├── public/                      # Document Root publik
│   ├── .user.ini                # Override limit upload PHP (64M)
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css        # UI/UX Pro Max custom styling (Dark/Light theme tokens)
│   │   └── js/
│   │       ├── app.js           # Utilitas UI, theme switcher, sidebar pin, konfirmasi hapus
│   │       └── blast-runner.js  # Engine AJAX chunking loop (mendukung Email & WA, random delay, ETA)
│   │
│   ├── includes/
│   │   ├── header.php           # Header & Sidebar navigasi (Operasional Email, Operasional WA, Data)
│   │   └── footer.php           # Footer layout & script loader
│   │
│   ├── index.php                # Dashboard utama omnichannel (statistik Email & WhatsApp)
│   ├── login.php                # Halaman login autentikasi
│   ├── logout.php               # Hancurkan sesi & redirect
│   ├── campaigns.php            # CRUD Kampanye Email & Live HTML Preview (Desktop/Mobile)
│   ├── queue.php                # Monitor antrean & Live Email Blast Console
│   ├── wa_campaigns.php         # CRUD Kampanye WhatsApp, Spintax, Media URL & Live Bubble Chat Preview
│   ├── wa_queue.php             # Monitor antrean & Live WhatsApp Blast Console (Random Delay)
│   ├── subscribers.php          # Manajemen kontak (Email & WA), filter channel, modal import CSV
│   ├── template_subscribers.php # Endpoint download contoh CSV (email,phone,name)
│   ├── export_subscribers.php   # Endpoint streaming export CSV (email,phone,name,status,created_at)
│   ├── smtp.php                 # CRUD Server SMTP & Tombol Test Connection
│   ├── wa_gateways.php          # CRUD Gateway WhatsApp Multi-Provider & Tombol Test Kirim WA
│   ├── settings.php             # Ganti password admin & pengaturan throttling Email + WhatsApp
│   ├── unsubscribe.php          # Endpoint publik konfirmasi berhenti berlangganan
│   │
│   └── ajax/
│       ├── send_batch.php       # API worker AJAX pengirim batch Email
│       ├── send_wa_batch.php    # API worker AJAX pengirim batch WhatsApp
│       ├── test_smtp.php        # API penguji handshake socket SMTP
│       ├── test_wa_gateway.php  # API penguji kirim pesan WhatsApp ke nomor tujuan
│       └── get_stats.php        # API pembaruan statistik antrean
│
├── storage/
│   └── cron.lock                # Lock file untuk mencegah tumpang tindih eksekusi cron
├── cron.php                     # Runner CLI untuk cPanel Cron Job (Email & WhatsApp)
├── import_subscribers.php       # Runner CLI untuk import CSV kontak jumlah besar
├── schema.sql                   # Skema DDL Database MySQL lengkap
├── template_subscribers.csv     # File template CSV default (email,phone,name)
├── README.md                    # Panduan instalasi dan operasional
└── AGENTS.md                    # Dokumentasi arsitektur teknis untuk AI Agent & Developer
```

---

## 4. Spesifikasi Database (`schema.sql`)

Database mencakup 8 tabel utama dengan dukungan relasi `FOREIGN KEY` dan indeks komposit untuk performa rotasi antrean:

1. **`users`**: Menyimpan kredensial admin (`username`, `password` BCRYPT, `is_default_password`).
2. **`smtp_servers`**: Menyimpan node SMTP (`title`, `host`, `port`, `encryption`, `username`, `password`, `from_name`, `from_email`, `reply_to`, `daily_limit`, `sent_today`, `last_reset_date`, `is_active`, `fail_count`, `last_error_message`, `last_used_at DATETIME(6)`).
3. **`subscribers`**: Menyimpan kontak omnichannel (`id`, `email VARCHAR(150) NULL UNIQUE`, `phone VARCHAR(30) NULL`, `name`, `status ENUM('active','unsubscribed','bounced')`, `unsubscribe_token`).
4. **`campaigns`**: Menyimpan kampanye Email (`title`, `subject`, `body_html`, `total_recipients`, `sent_count`, `failed_count`, `status`).
5. **`email_queue`**: Menyimpan antrean pengiriman Email (`campaign_id`, `subscriber_id`, `smtp_id`, `status ENUM('pending','processing','sent','failed','exhausted')`, `attempts`, `error_message`, `sent_at`).
6. **`wa_gateways`**: Menyimpan node Gateway WhatsApp (`title`, `provider ENUM('fonnte','wablas','waha','gowa','meta','custom')`, `api_url`, `api_token`, `sender_number`, `extra_config`, `daily_limit`, `sent_today`, `last_reset_date`, `is_active`, `fail_count`, `last_error_message`, `last_used_at DATETIME(6)`).
7. **`wa_campaigns`**: Menyimpan kampanye WhatsApp (`title`, `message_text`, `media_type ENUM('none','image','document')`, `media_url`, `media_caption`, `total_recipients`, `sent_count`, `failed_count`, `status`).
8. **`wa_queue`**: Menyimpan antrean pengiriman WhatsApp (`wa_campaign_id`, `subscriber_id`, `wa_gateway_id`, `status ENUM('pending','processing','sent','failed','exhausted')`, `attempts`, `error_message`, `sent_at`).
9. **`app_settings`**: Menyimpan konfigurasi global (`app_title`, `global_batch_size`, `batch_delay_seconds`, `wa_batch_size`, `wa_min_delay_seconds`, `wa_max_delay_seconds`, `track_unsubscribes`).

---

## 5. Rincian Fungsional Modul Utama

### 5.1. Modul 1: Autentikasi & Keamanan Pengguna
- Login default (`admin` / `admin`) diverifikasi menggunakan `password_verify()` dan regenerasi sesi `session_regenerate_id(true)`.
- Jika `is_default_password === 1`, header menampilkan banner peringatan keamanan permanen yang mengarahkan admin ke `settings.php`.

### 5.2. Modul 2: Multi-SMTP Email Engine, Rotasi & Auto-Failover
- **Reset Kuota Harian Otomatis:** Mereset `sent_today = 0` jika `last_reset_date < CURRENT_DATE()`.
- **True Round-Robin:** Memilih server SMTP aktif (`is_active = 1 AND sent_today < daily_limit`) dengan urutan `ORDER BY (last_used_at IS NOT NULL), last_used_at ASC, id ASC`.
- **Auto-Failover & Exhaustion:** Jika pengiriman gagal pada satu SMTP, sistem mencatat error pada SMTP tersebut dan langsung mencoba SMTP aktif berikutnya untuk item yang sama. Jika seluruh SMTP habis kuotanya, sisa antrean ditandai `exhausted` dan otomatis diaktifkan kembali keesokan harinya.

### 5.3. Modul 3: Multi-Gateway WhatsApp Engine (`WaGatewayManager` & `WhatsappMailer`)
- **Multi-Provider Adapter (Native PHP cURL):**
  - `fonnte`: POST ke `https://api.fonnte.com/send` dengan header `Authorization: TOKEN`.
  - `wablas`: POST ke `/api/send-message`, `/api/send-image`, atau `/api/send-document`.
  - `waha`: POST JSON ke `/api/sendText`, `/api/sendImage`, atau `/api/sendFile` dengan format `chatId: 628xxx@c.us`.
  - `gowa`: POST JSON ke `/send/message`, `/send/image`, atau `/send/file` dengan format `phone: 628xxx@s.whatsapp.net`.
  - `meta`: POST JSON ke Graph API `https://graph.facebook.com/v20.0/{phone_number_id}/messages`.
  - `custom`: POST JSON ke endpoint kustom dengan dukungan template payload JSON (`{{phone}}`, `{{message}}`, `{{media_url}}`).
- **Round-Robin & Failover Nomor WA:** Sama seperti SMTP, pengiriman pesan WA dirotasi secara merata antar nomor/gateway yang aktif dan otomatis failover ke gateway cadangan jika salah satu nomor gagal/terputus.

### 5.4. Modul 4: Manajemen Kontak Omnichannel (`SubscriberManager`)
- **Normalisasi Nomor Telepon:** Mengubah input nomor telepon lokal (`0812-3456-7890`, `+62 812...`, `812...`) menjadi format standar `6281234567890`.
- **Fleksibilitas Data:** Kontak dapat menyimpan Email saja, Nomor WA saja, atau keduanya.
- **Import & Export CSV:** Mengenali header `email`, `phone`/`whatsapp`/`no_hp`/`telepon`, dan `name`/`nama`. Diproses per 500 baris per transaksi PDO.

### 5.5. Modul 5: Kampanye Email & Kampanye WhatsApp
- **Kampanye Email (`campaigns.php`):** Editor HTML dengan merge tags `{{nama}}`, `{{email}}`, `{{unsubscribe_url}}` dan Live Iframe Preview (Desktop/Mobile). Populate antrean mengambil kontak aktif yang memiliki alamat email valid.
- **Kampanye WhatsApp (`wa_campaigns.php`):**
  - Editor pesan WA dengan merge tags `{{nama}}`, `{{phone}}`, `{{email}}`, `{{unsubscribe_url}}`.
  - **Spintax Parser:** Mengevaluasi ekspresi `{pilihan1|pilihan2|pilihan3}` secara rekursif untuk setiap penerima.
  - **Media Attachment:** Mendukung pengiriman lampiran gambar (`image`) atau dokumen (`document`) melalui URL publik.
  - **Live Bubble Chat Preview:** Menampilkan simulasi tampilan chat WhatsApp beserta tombol pengacak Spintax.

### 5.6. Modul 6: Mesin Pengiriman Ganda (Dual-Dispatch Engine)
- **Live Web Console (`queue.php` & `wa_queue.php`):**
  - Menggunakan `public/assets/js/blast-runner.js` yang memanggil `ajax/send_batch.php` (Email) atau `ajax/send_wa_batch.php` (WhatsApp).
  - Untuk WhatsApp, mendukung **Random Delay** (`minDelayMs` s/d `maxDelayMs`) antar batch ditambah jeda mikro antar pesan untuk mencegah blokir spam WhatsApp.
- **Background Cron CLI (`cron.php`):**
  - Mengeksekusi batch antrean Email kemudian batch antrean WhatsApp dengan jeda acak di latar belakang.

---

## 6. API / Endpoint AJAX Interaktif

| Endpoint | Method | Parameter Input | Output JSON | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `ajax/test_smtp.php` | `POST` | `smtp_id` | `{"success": true, "message": "..."}` | Menguji handshake socket & auth SMTP |
| `ajax/test_wa_gateway.php` | `POST` | `gateway_id`, `test_phone` | `{"success": true, "message": "..."}` | Mengirim pesan WA uji coba ke nomor tujuan |
| `ajax/send_batch.php` | `POST` | `campaign_id`, `batch_size` | `{"success": true, "processed": 15, "sent": 15, "failed": 0, "remaining": 100}` | Mengirim batch antrean Email via multi-SMTP |
| `ajax/send_wa_batch.php` | `POST` | `campaign_id`, `batch_size` | `{"success": true, "processed": 5, "sent": 5, "failed": 0, "remaining": 80}` | Mengirim batch antrean WA via multi-gateway |
| `ajax/get_stats.php` | `GET` | `campaign_id` | `{"total": 500, "sent": 350, "failed": 5, "pending": 145}` | Polling status progress antrean |
