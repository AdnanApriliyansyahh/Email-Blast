# Multi-SMTP Email & WhatsApp Blaster Web Application (cPanel Ready)

Aplikasi web mandiri (*self-hosted*) untuk pengiriman **Email Marketing** dan **WhatsApp Marketing (Omnichannel)** massal berkinerja tinggi yang dioptimalkan khusus untuk lingkungan **cPanel Shared Hosting** dan **Local Development** (PHP 8.0–8.3 + MySQL/MariaDB, tanpa Node.js/Composer).

---

## Daftar Isi
1. [Fitur Utama](#fitur-utama)
2. [Persyaratan Sistem](#persyaratan-sistem)
3. [Struktur Direktori](#struktur-direktori)
4. [Panduan Instalasi Lengkap](#panduan-instalasi-lengkap)
   - [A. Setup di cPanel Shared Hosting](#a-setup-di-cpanel-shared-hosting)
   - [B. Setup di Lingkungan Lokal (Localhost)](#b-setup-di-lingkungan-lokal-localhost)
5. [Konfigurasi & Penggunaan](#konfigurasi--penggunaan)
   - [1. Login & Keamanan Awal](#1-login--keamanan-awal)
   - [2. Konfigurasi Server SMTP (Email)](#2-konfigurasi-server-smtp-email)
   - [3. Konfigurasi Gateway WhatsApp (Multi-Provider)](#3-konfigurasi-gateway-whatsapp-multi-provider)
   - [4. Manajemen Kontak Omnichannel (Subscribers)](#4-manajemen-kontak-omnichannel-subscribers)
   - [5. Import CSV (Web & CLI)](#5-import-csv-web--cli)
   - [6. Kampanye Email & Kampanye WhatsApp](#6-kampanye-email--kampanye-whatsapp)
   - [7. Pengiriman Blast (Dual-Dispatch Engine)](#7-pengiriman-blast-dual-dispatch-engine)
6. [Pemecahan Masalah (Troubleshooting)](#pemecahan-masalah-troubleshooting)
7. [Perintah Perawatan & Verifikasi](#perintah-perawatan--verifikasi)

---

## Fitur Utama
- **Multi-SMTP Email Engine:** Rotasi akun SMTP otomatis (*True Round-Robin* berdasarkan `last_used_at`), kuota harian independen per server, dan *auto-failover* instan ke SMTP cadangan jika terjadi kendala koneksi.
- **Multi-Gateway WhatsApp Engine:**
  - Mendukung berbagai provider WhatsApp REST API berbasis `cURL`: **Fonnte API**, **Wablas API**, **Self-Hosted WAHA (WhatsApp HTTP API)**, **Self-Hosted Go-WA Multi-Device**, **Official Meta WhatsApp Cloud API**, serta **Custom HTTP JSON API**.
  - Rotasi nomor/device WhatsApp secara *Round-Robin* dengan batas kuota aman harian per nomor (`daily_limit`) dan *auto-failover*.
  - Fitur **Test WA** langsung dari panel untuk menguji pengiriman pesan ke nomor tujuan.
- **Anti-Banned WhatsApp Protection:**
  - **Spintax Engine:** Mendukung variasi kata acak bertingkat seperti `{Halo|Hai|Selamat Pagi} Kak *{{nama}}*` agar setiap pesan memiliki sidik jari teks yang unik.
  - **Random Delay (Jeda Acak):** Jeda waktu acak antar pengiriman (misal `4–9 detik`) untuk meniru perilaku manusia.
  - **Dukungan Media:** Kirim pesan teks saja, gambar/brosur (`image` + caption), atau dokumen/katalog (`document` / PDF).
- **Dual-Dispatch Engine (Email & WhatsApp):**
  - **Live Web Console:** Pengiriman real-time via AJAX chunking di browser dengan progress bar animasi, estimasi waktu selesai (ETA), kecepatan kirim, kontrol *Pause/Resume/Stop*, dan terminal log real-time.
  - **cPanel Cron CLI:** Eksekusi otomatis di latar belakang (`cron.php`) untuk antrean Email dan WhatsApp dengan proteksi *overlapping* (`storage/cron.lock`).
- **Manajemen Kontak Omnichannel:**
  - Mendukung kontak dengan **Email saja**, **Nomor WhatsApp saja**, atau **Keduanya**.
  - **Normalisasi Nomor WA Otomatis:** Mengubah format lokal `0812-3456-789` atau `+62 812...` menjadi format internasional bersih `628123456789`.
  - Import CSV cepat (500 baris per transaksi PDO) dan ekspor CSV *streaming* hemat memori (`php://output`).
- **Auto-Migration Database:** Skema tabel baru (`wa_gateways`, `wa_campaigns`, `wa_queue`, dan kolom `phone` pada `subscribers`) otomatis dibuat/diperbarui tanpa merusak data lama.

---

## Persyaratan Sistem
- **PHP**: Versi 8.0–8.3+ (ekstensi wajib: `pdo_mysql`, `curl`, `filter`, `mbstring`, `openssl`).
- **Database**: MySQL 5.7+ atau MariaDB 10.3+.
- **Web Server**: Apache, LiteSpeed (standar cPanel), Nginx, atau PHP Built-in Server.
- **Dependensi**: **Zero Node.js / Zero Composer**. Standalone PHPMailer sudah dibundel di `core/lib/PHPMailer/` dan seluruh aset UI dimuat via CDN resmi.

---

## Struktur Direktori
```text
email-blaster/
├── config/
│   ├── database.php             # Konfigurasi aktif database PDO singleton
│   ├── database.php.remote      # Template konfigurasi database remote/cPanel (dengan DB_PORT)
│   └── app.php                  # Helper aplikasi, sesi, timezone Asia/Jakarta, getSetting()
├── core/
│   ├── Auth.php                 # Autentikasi sesi admin & deteksi password default
│   ├── Mailer.php               # Wrapper PHPMailer, merge tags & rotasi/failover SMTP
│   ├── QueueManager.php         # Manajemen kampanye & antrean pengiriman Email
│   ├── SmtpManager.php          # CRUD SMTP, reset kuota harian & round-robin selection
│   ├── SubscriberManager.php    # CRUD kontak omnichannel, normalisasi nomor WA, import/export CSV
│   ├── WaGatewayManager.php     # CRUD Gateway WhatsApp, kuota harian & round-robin device
│   ├── WaQueueManager.php       # Manajemen kampanye & antrean pengiriman WhatsApp
│   ├── WhatsappMailer.php       # Adapter cURL Multi-Provider WA, Spintax parser & failover
│   └── lib/PHPMailer/           # Library PHPMailer v6 standalone (tanpa Composer)
├── public/                      # Web Root / Document Root
│   ├── .user.ini                # Konfigurasi limit upload PHP (64M)
│   ├── assets/
│   │   ├── css/style.css        # Custom UI/UX Pro Max styling (Dark & Light mode)
│   │   └── js/
│   │       ├── app.js           # Helper UI umum, toggle tema, konfirmasi SweetAlert2
│   │       └── blast-runner.js  # Engine AJAX worker untuk Live Email Blast & Live WA Blast
│   ├── ajax/
│   │   ├── get_stats.php        # Polling statistik antrean real-time
│   │   ├── send_batch.php       # Worker AJAX pengirim batch Email
│   │   ├── send_wa_batch.php    # Worker AJAX pengirim batch WhatsApp
│   │   ├── test_smtp.php        # Pengujian handshake socket & autentikasi SMTP
│   │   └── test_wa_gateway.php  # Pengujian kirim pesan WhatsApp via Gateway terpilih
│   ├── includes/
│   │   ├── header.php           # Layout navigasi sidebar (Email, WA, Data) & aset CDN
│   │   └── footer.php           # Footer layout & script CDN
│   ├── campaigns.php            # Manajemen kampanye Email & Live HTML Preview
│   ├── queue.php                # Monitor antrean & Live Email Blast Console
│   ├── wa_campaigns.php         # Manajemen kampanye WhatsApp, Spintax & Live Chat Preview
│   ├── wa_queue.php             # Monitor antrean & Live WhatsApp Blast Console
│   ├── wa_gateways.php          # Manajemen Gateway WhatsApp Multi-Provider
│   ├── smtp.php                 # Manajemen akun Server SMTP
│   ├── subscribers.php          # Manajemen kontak penerima (Email & Nomor WA)
│   ├── export_subscribers.php   # Endpoint streaming ekspor CSV kontak
│   ├── template_subscribers.php # Endpoint unduh contoh template CSV (email,phone,name)
│   ├── index.php                # Dashboard utama analitik Email & WhatsApp
│   ├── settings.php             # Pengaturan kata sandi admin & parameter throttling Email/WA
│   ├── login.php, logout.php    # Halaman autentikasi sesi administrator
│   └── unsubscribe.php          # Endpoint publik konfirmasi berhenti berlangganan
├── storage/
│   └── cron.lock                # File lock pencegah eksekusi cron tumpang tindih
├── cron.php                     # Script CLI background dispatcher (Email & WhatsApp)
├── import_subscribers.php       # Script CLI fast importer CSV kontak skala besar
├── schema.sql                   # Skema lengkap database MySQL/MariaDB & data awal
├── template_subscribers.csv     # Contoh file CSV standar (email,phone,name)
├── PRD.md                       # Dokumen Spesifikasi Produk (Product Requirements Document)
└── AGENTS.md                    # Panduan arsitektur & konteks untuk developer/AI Agent
```

---

## Panduan Instalasi Lengkap

### A. Setup di cPanel Shared Hosting

#### Langkah 1: Upload Berkas
1. Kompres seluruh proyek ke dalam arsip `.zip`.
2. Buka **File Manager** di cPanel.
3. Buat folder aplikasi di luar `public_html` (misal: `/home/USERNAME/email-blaster/`) atau di dalam folder domain Anda.
4. Unggah dan ekstrak file `.zip` ke folder tersebut.
5. Arahkan **Document Root** domain/subdomain Anda ke direktori `public/`:
   ```text
   /home/USERNAME/email-blaster/public/
   ```
6. Pastikan direktori `storage/` memiliki izin tulis (*writable*) agar file lock cron dapat dibuat:
   ```bash
   chmod 775 storage/
   ```

#### Langkah 2: Setup Database MySQL
1. Buka menu **MySQL Databases** di cPanel.
2. Buat database baru (contoh: `usercpanel_dbblast`) beserta user database baru (contoh: `usercpanel_userblast`).
3. Tambahkan user ke database dengan hak akses penuh (**ALL PRIVILEGES**).
4. Buka **phpMyAdmin**, pilih database tersebut, buka tab **Import**, lalu unggah file `schema.sql`.
   *(Catatan: Jika Anda melakukan upgrade dari versi lama, Anda tidak perlu mengimpor ulang `schema.sql` karena aplikasi memiliki fitur Auto-Migration yang otomatis membuat tabel WhatsApp saat halaman dibuka).*

#### Langkah 3: Konfigurasi Koneksi Database
Sesuaikan kredensial database pada file `config/database.php` (atau salin dari `config/database.php.remote` jika memerlukan konfigurasi `DB_PORT`):
```php
$host = getenv('DB_HOST') ?: '127.0.0.1';
$dbname = getenv('DB_NAME') ?: 'usercpanel_dbblast';
$username = getenv('DB_USER') ?: 'usercpanel_userblast';
$password = getenv('DB_PASS') ?: 'PasswordDatabaseAnda';
```

#### Langkah 4: Setup Background Cron Job
Untuk menjalankan pengiriman Email dan WhatsApp secara otomatis di latar belakang:
1. Buka menu **Cron Jobs** di cPanel.
2. Pilih interval setiap menit (`* * * * *`).
3. Masukkan perintah berikut:
   ```bash
   * * * * * /usr/local/bin/php -q /home/USERNAME/email-blaster/cron.php >/dev/null 2>&1
   ```

---

### B. Setup di Lingkungan Lokal (Localhost)

1. **Buat Database Lokal:**
   ```sql
   CREATE DATABASE db_blast CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Lalu impor skema:
   ```bash
   mysql -u root -p db_blast < schema.sql
   ```
2. **Sesuaikan `config/database.php`** dengan user & password MySQL lokal Anda (misal di XAMPP: user `root`, password kosong `""`).
3. **Jalankan Built-in PHP Web Server:**
   ```bash
   php -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:8000 -t public/
   ```
4. Buka browser dan akses `http://127.0.0.1:8000`.

---

## Konfigurasi & Penggunaan

### 1. Login & Keamanan Awal
- Masuk dengan akun default:
  - **Username:** `admin`
  - **Password:** `admin`
- Selama masih menggunakan password bawaan, banner peringatan keamanan akan tampil di bagian atas halaman. Segera perbarui kata sandi Anda di menu **Pengaturan** (`settings.php`).

### 2. Konfigurasi Server SMTP (Email)
1. Buka menu **Server SMTP** (`smtp.php`) -> klik **Tambah Server**.
2. Isi Label Server, Host SMTP, Port (`587` untuk TLS atau `465` untuk SSL), Username, Password, Nama & Email Pengirim, serta **Batas Kuota Harian** (misal `500` email/hari).
3. Klik tombol **Test** pada daftar server untuk menguji koneksi socket & autentikasi SMTP secara langsung.

### 3. Konfigurasi Gateway WhatsApp (Multi-Provider)
1. Buka menu **Gateway WA** (`wa_gateways.php`) -> klik **Tambah Gateway WA**.
2. Pilih **Tipe Provider Gateway**:
   - **Fonnte API:** Endpoint otomatis terisi `https://api.fonnte.com/send`. Cukup masukkan **Token Device Fonnte** Anda pada kolom API Token.
   - **Self-Hosted WAHA (WhatsApp HTTP API):** Masukkan Base URL server WAHA Anda (contoh: `http://IP_VPS:3000`), API Key (jika ada), dan nama session di kolom Nomor/Session (default: `default`).
   - **Self-Hosted Go-WA Multi-Device:** Masukkan Base URL server Go-WA Anda (contoh: `http://IP_VPS:3000`) dan Basic Auth (`user:pass`) atau Bearer Token jika diaktifkan.
   - **Wablas API:** Masukkan endpoint domain Wablas Anda (contoh: `https://pati.wablas.com/api/send-message`), Token di kolom API Token, dan Secret Key di kolom konfigurasi tambahan.
   - **Official Meta WhatsApp Cloud API:** Masukkan Permanent Access Token di kolom API Token dan `Phone Number ID` di kolom Nomor/ID Pengirim.
   - **Custom HTTP JSON API:** Masukkan URL endpoint HTTP POST kustom Anda. Anda dapat menentukan struktur JSON sendiri menggunakan variabel `{{phone}}`, `{{message}}`, `{{media_url}}`, `{{media_type}}`, `{{sender}}`.
3. Atur **Batas Aman Harian** (misal `300` pesan/hari per nomor).
4. Klik tombol **Test WA** pada tabel gateway, masukkan nomor WhatsApp Anda, dan pastikan pesan uji diterima.

### 4. Manajemen Kontak Omnichannel (Subscribers)
- Buka menu **Subscribers** (`subscribers.php`).
- Setiap kontak dapat memiliki **Alamat Email**, **Nomor WhatsApp**, atau keduanya.
- Nomor telepon dengan awalan lokal (`0812...`) maupun tanda baca (`+62 812-3456...`) otomatis dinormalisasi ke format internasional standar (`628123456...`).
- Gunakan filter pill **Semua Channel / Email / WA** untuk memfilter kontak yang memiliki alamat email atau nomor WhatsApp.

### 5. Import CSV (Web & CLI)

#### Format File CSV
Unduh contoh file melalui tombol **Template CSV** (`template_subscribers.php`). Header mendukung kolom `email`, `phone` (atau `whatsapp`, `no_hp`, `telepon`), dan `name` (atau `nama`):
```csv
email,phone,name
john.doe@example.com,6281234567890,John Doe
jane.smith@example.com,081398765432,Jane Smith
,085711223344,Kontak Khusus WA
khusus.email@example.com,,Kontak Khusus Email
```

#### Import via Web atau CLI
- **Via Web:** Klik **Import CSV** di halaman `subscribers.php`. Diproses per 500 baris dalam transaksi PDO.
- **Via CLI (Untuk puluhan ribu baris):**
  ```bash
  php import_subscribers.php mailist.csv
  ```

### 6. Kampanye Email & Kampanye WhatsApp
- **Kampanye Email (`campaigns.php`):**
  - Buat pesan berformat HTML dengan pratinjau langsung (*Desktop & Mobile view*).
  - Merge tags: `{{nama}}`, `{{email}}`, `{{unsubscribe_url}}`.
  - Klik tombol **Antrean** untuk memasukkan seluruh kontak aktif yang memiliki alamat email ke dalam antrean email.
- **Kampanye WhatsApp (`wa_campaigns.php`):**
  - Buat pesan teks WhatsApp dengan format `*tebal*`, `_miring_`, `~coret~`.
  - Merge tags: `{{nama}}`, `{{phone}}`, `{{email}}`, `{{unsubscribe_url}}`.
  - **Spintax Anti-Banned:** Gunakan kurung kurawal `{Halo|Hai|Selamat Pagi}` untuk mengacak variasi kata pada setiap penerima. Klik tombol **Acak Spintax** pada panel pratinjau bubble chat WhatsApp untuk melihat simulasi variasi pesan.
  - **Lampiran Media:** Pilih tipe lampiran **Gambar / Brosur** atau **Dokumen / PDF** lalu masukkan URL publik file media tersebut.
  - Klik tombol **Antrean** untuk memasukkan seluruh kontak aktif yang memiliki nomor WhatsApp ke dalam antrean WA.

### 7. Pengiriman Blast (Dual-Dispatch Engine)
1. **Live Email Blast (`queue.php`)** & **Live WA Blast (`wa_queue.php`):**
   - Buka konsol masing-masing, pilih filter kampanye (atau seluruh kampanye), lalu klik **Mulai Blast**.
   - Untuk WhatsApp, worker otomatis menerapkan **Jeda Acak (Random Delay)** sesuai pengaturan di `settings.php` (default `4–9 detik` antar batch + jeda mikro antar pesan) agar nomor pengirim aman dari deteksi spam.
2. **Background Cron (`cron.php`):**
   - Memproses batch antrean Email terlebih dahulu, kemudian memproses batch antrean WhatsApp dengan jeda acak.
   - Jika seluruh SMTP atau seluruh Gateway WA mencapai batas kuota harian (`daily_limit`), sisa antrean otomatis ditandai `exhausted` (kampanye menjadi `paused`) dan akan **diaktifkan kembali secara otomatis keesokan harinya** saat kuota harian direset.

---

## Pemecahan Masalah (Troubleshooting)

| Gejala | Penyebab Umum | Solusi |
|---|---|---|
| Upload CSV besar gagal di web | Melebihi `upload_max_filesize` hosting | Sesuaikan `public/.user.ini` atau gunakan perintah CLI `php import_subscribers.php file.csv`. |
| Pengiriman WhatsApp gagal (`HTTP 401` / `Fonnte menolak`) | Token API salah atau device belum terhubung (QR belum di-scan) | Pastikan device di dashboard provider (Fonnte/WAHA/Go-WA) berstatus *Connected* dan uji lewat tombol **Test WA**. |
| Pengiriman Email timeout | Port SMTP (`465`/`587`) diblokir firewall hosting | Coba ganti port antara `587` (TLS) dan `465` (SSL), atau hubungi support hosting untuk membuka akses outbound SMTP. |
| Status antrean `Dijeda` / `Exhausted` | Seluruh server SMTP atau Gateway WA aktif telah mencapai `daily_limit` hari ini | Menaikkan nilai `daily_limit`, menambah server/gateway baru, atau menunggu reset kuota otomatis pada hari berikutnya. |

---

## Perintah Perawatan & Verifikasi

- **Cek Sintaks Seluruh File PHP (Bash/Linux):**
  ```bash
  find . -name "*.php" -not -path "./core/lib/*" -exec php -l {} +
  ```
- **Cek Sintaks Seluruh File PHP (PowerShell/Windows):**
  ```powershell
  Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch 'core[\\/]lib' } | ForEach-Object { php -l $_.FullName }
  ```
- **Eksekusi Manual Cron Dispatcher (CLI):**
  ```bash
  php -q cron.php
  ```
