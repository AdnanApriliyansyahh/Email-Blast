# Multi-SMTP Email Blaster Web Application (cPanel Ready)

Aplikasi web mandiri (*self-hosted*) untuk pengiriman email massal berkinerja tinggi yang dioptimalkan untuk lingkungan **cPanel Shared Hosting** dan **Local Development** (PHP 8.x + MySQL/MariaDB).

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
   - [2. Konfigurasi SMTP](#2-konfigurasi-smtp)
   - [3. Manajemen Kontak (Subscribers)](#3-manajemen-kontak-subscribers)
   - [4. Import CSV (Web & CLI)](#4-import-csv-web--cli)
   - [5. Pembuatan Kampanye & Merge Tags](#5-pembuatan-kampanye--merge-tags)
   - [6. Pengiriman Email (Dual-Dispatch)](#6-pengiriman-email-dual-dispatch)
6. [Pemecahan Masalah (Troubleshooting)](#pemecahan-masalah-troubleshooting)
7. [Perintah Perawatan & Verifikasi](#perintah-perawatan--verifikasi)

---

## Fitur Utama
- **Multi-SMTP Engine:** Rotasi akun SMTP otomatis (round-robin / least-utilized), kuota harian per akun, dan auto-failover ke SMTP cadangan jika terjadi kendala koneksi.
- **Dual-Dispatch Engine:** 
  - **Live Web Console:** Pengiriman real-time via AJAX chunking dengan indikator kemajuan animasi, kontrol pause/resume, dan terminal log streaming.
  - **cPanel Cron CLI:** Eksekusi otomatis di latar belakang dengan proteksi overlap file lock (`storage/cron.lock`).
- **Manajemen Kontak:** Import CSV batch (500 baris per transaksi), download contoh CSV, dan ekspor data unbuffered streaming (`php://output`).
- **CLI Fast Importer:** Script khusus untuk memuat puluhan ribu kontak dalam hitungan detik tanpa batas timeout web.
- **Merge Tags:** Mendukung variabel `{{nama}}`, `{{email}}`, dan `{{unsubscribe_url}}`.
- **Keamanan:** Hash BCRYPT, proteksi sesi admin, dan peringatan wajib ganti kata sandi default.

---

## Persyaratan Sistem
- **PHP**: Versi 8.0 atau lebih baru (ekstensi: `pdo_mysql`, `filter`, `mbstring`, `openssl`).
- **Database**: MySQL 5.7+ atau MariaDB 10.3+.
- **Web Server**: Apache, LiteSpeed, Nginx, atau PHP Built-in Server.
- **Library**: Standalone PHPMailer (sudah termasuk dalam paket di `core/lib/PHPMailer/`, tanpa Composer).

---

## Struktur Direktori
```text
email-blaster/
├── config/
│   ├── database.php             # Konfigurasi aktif database PDO
│   ├── database.php.local       # Template konfigurasi database lokal
│   └── app.php                  # Helper app, sesi, timezone, getSetting()
├── core/
│   ├── Auth.php                 # Autentikasi sesi admin & proteksi password default
│   ├── Mailer.php               # Wrapper PHPMailer & parser merge tags
│   ├── QueueManager.php         # Manajemen lifecycle antrean pengiriman
│   ├── SmtpManager.php          # CRUD SMTP, kuota harian & auto-failover
│   ├── SubscriberManager.php    # CRUD kontak, import batch CSV & ekspor
│   └── lib/PHPMailer/           # Library PHPMailer murni (tanpa autoloader composer)
├── public/                      # Web Root / Document Root
│   ├── .user.ini                # Konfigurasi limit upload PHP (64M)
│   ├── assets/
│   │   ├── css/style.css        # Tema dark premium custom
│   │   └── js/
│   │       ├── app.js           # Helper UI umum
│   │       └── blast-runner.js  # AJAX worker pengiriman email real-time
│   ├── ajax/
│   │   ├── get_stats.php        # Polling status antrean
│   │   ├── send_batch.php       # Eksekutor batch email web console
│   │   └── test_smtp.php        # Pengujian koneksi & pengiriman SMTP
│   ├── includes/
│   │   ├── header.php           # Navigasi & asset CDN (Bootstrap, SweetAlert2)
│   │   └── footer.php           # Footer & script bundler CDN
│   ├── campaigns.php            # Manajemen kampanye email
│   ├── export_subscribers.php   # Stream ekspor CSV kontak
│   ├── index.php                # Dashboard ringkasan analitik
│   ├── login.php, logout.php    # Autentikasi pengguna
│   ├── queue.php                # Monitor antrean email
│   ├── settings.php             # Pengaturan aplikasi & profil admin
│   ├── smtp.php                 # Manajemen akun SMTP
│   ├── subscribers.php          # Manajemen kontak penerima
│   ├── template_subscribers.php # Generator download CSV contoh
│   └── unsubscribe.php          # Halaman publik berhenti berlangganan
├── storage/
│   └── cron.lock                # File lock pencegah proses cron ganda
├── cron.php                     # Script CLI background sender untuk Cron Job
├── import_subscribers.php       # Script CLI batch import CSV kontak besar
├── schema.sql                   # Struktur skema tabel MySQL dan data awal
├── template_subscribers.csv     # Contoh template berkas CSV
└── AGENTS.md                    # Catatan instruksi pengembang & AI context
```

---

## Panduan Instalasi Lengkap

### A. Setup di cPanel Shared Hosting

#### Langkah 1: Upload Berkas
1. Kompres seluruh proyek ke format `.zip`.
2. Buka **File Manager** cPanel.
3. Buat folder di luar folder publik demi keamanan, misalnya: `/home/USERNAME/email-blaster/`.
4. Unggah dan ekstrak file zip ke folder tersebut.
5. Arahkan Document Root domain atau subdomain Anda ke:
   ```text
   /home/USERNAME/email-blaster/public/
   ```
6. Pastikan folder `storage/` memiliki hak akses tulis:
   ```bash
   chmod 775 storage/
   ```

#### Langkah 2: Setup Database MySQL
1. Buka menu **MySQL Databases** di cPanel.
2. Buat database baru (misal: `usercpanel_dbblast`).
3. Buat pengguna database baru (misal: `usercpanel_userblast`) dan atur kata sandi yang aman.
4. Hubungkan pengguna tersebut ke database dengan memberikan centang pada **ALL PRIVILEGES**.
5. Buka **phpMyAdmin**, klik nama database yang baru dibuat, lalu pilih tab **Import**.
6. Pilih berkas `schema.sql` dari komputer Anda dan klik **Go** / **Kirim**.

#### Langkah 3: Konfigurasi Koneksi Database
Buka berkas `config/database.php` menggunakan File Manager Code Editor, lalu sesuaikan kredensialnya:
```php
$host = getenv('DB_HOST') ?: 'localhost';
$port = (int)(getenv('DB_PORT') ?: 3306);
$dbname = getenv('DB_NAME') ?: 'usercpanel_dbblast';
$username = getenv('DB_USER') ?: 'usercpanel_userblast';
$password = getenv('DB_PASS') ?: 'PasswordDatabaseAnda';
```

#### Langkah 4: Setup Background Cron Job
Untuk pengiriman otomatis di latar belakang tanpa harus membuka browser:
1. Buka menu **Cron Jobs** di cPanel.
2. Atur waktu eksekusi menjadi setiap menit (`* * * * *`).
3. Masukkan perintah berikut:
   ```bash
   * * * * * /usr/local/bin/php -q /home/USERNAME/email-blaster/cron.php >/dev/null 2>&1
   ```
   *(Ganti `USERNAME` dan path sesuai lokasi akun cPanel Anda).*

---

### B. Setup di Lingkungan Lokal (Localhost)

#### Langkah 1: Buat Database Lokal
Pastikan layanan MySQL/MariaDB sudah aktif, lalu jalankan query di terminal atau GUI (phpMyAdmin / DBeaver / HeidiSQL):
```sql
CREATE DATABASE db_blast CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Impor skema:
```bash
mysql -u user_blast -p db_blast < schema.sql
```

#### Langkah 2: Aktifkan Konfigurasi Lokal
Gunakan template lokal yang sudah disediakan:
```bash
cp config/database.php.local config/database.php
```
Isi konfigurasi default `config/database.php.local`:
- Host: `127.0.0.1`
- Database: `db_blast`
- Username: `user_blast`
- Password: `password_blast`

#### Langkah 3: Jalankan Web Server Lokal
Jalankan built-in PHP server dengan flag limit upload agar dapat mengunggah file CSV berukuran besar:
```bash
php -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:8000 -t public/
```
Akses di browser melalui: `http://127.0.0.1:8000`

---

## Konfigurasi & Penggunaan

### 1. Login & Keamanan Awal
1. Buka aplikasi di peramban web.
2. Masuk menggunakan kredensial bawaan:
   - **Username:** `admin`
   - **Password:** `admin`
3. Sistem secara otomatis menampilkan peringatan keamanan dan mengarahkan Anda ke menu **Pengaturan**.
4. Segera ubah username dan password Anda demi keamanan.

### 2. Konfigurasi SMTP
1. Masuk ke menu **SMTP Accounts** (`smtp.php`).
2. Klik **Tambah Akun SMTP**.
3. Masukkan informasi server SMTP:
   - **Host:** (contoh: `smtp.gmail.com`, `mail.domainanda.com`)
   - **Port:** `465` (SSL) atau `587` (TLS)
   - **Enkripsi:** `SSL` atau `TLS`
   - **Username & Password:** Kredensial email Anda (gunakan *App Password* jika menggunakan Google / Yahoo).
   - **Nama & Email Pengirim:** Identitas yang akan dilihat penerima.
   - **Batas Kuota Harian:** Batas kirim per hari (contoh: 500). Sistem otomatis merotasi akun jika kuota tercapai.
4. Klik tombol **Uji Koneksi** untuk memverifikasi keabsahan data sebelum digunakan.

### 3. Manajemen Kontak (Subscribers)
- Kelola daftar penerima melalui menu **Kontak** (`subscribers.php`).
- Anda dapat menambah kontak manual, mencari, menyaring status (`active`, `unsubscribed`, `bounced`), serta menghapus kontak.
- Fitur **Export** menyediakan pengunduhan data kontak secara streaming unbuffered langsung ke format CSV.

### 4. Import CSV (Web & CLI)

#### Format File CSV
Baris pertama wajib berisi header kolom `email` dan opsional kolom `name` (atau `nama`):
```csv
email,name
budi@example.com,Budi Santoso
siti@example.com,Siti Aminah
```

#### Cara A: Melalui Web Console
1. Buka menu **Kontak** -> klik tombol **Import CSV**.
2. Pilih file CSV lalu klik **Mulai Import**.
3. Sistem akan memproses per 500 baris dalam satu transaksi database.

#### Cara B: Melalui Terminal CLI (Direkomendasikan untuk CSV Besar > 10.000 Baris)
Jika Anda memiliki daftar kontak berukuran megabyte dengan puluhan ribu baris (seperti `mailist.csv`), jalankan langsung via CLI untuk menghindari batas memori atau timeout peramban:
```bash
php import_subscribers.php mailist.csv
```
Script akan membaca baris secara efisien, mengabaikan duplikat, dan menampilkan laporan ringkas setelah selesai.

### 5. Pembuatan Kampanye & Merge Tags
1. Buka menu **Kampanye** (`campaigns.php`) -> **Buat Kampanye Baru**.
2. Tulis judul email dan isi konten. Konten mendukung format HTML lengkap.
3. Gunakan tag dinamis berikut pada subjek atau badan email:
   - `{{nama}}` : Diganti otomatis dengan nama penerima.
   - `{{email}}` : Diganti otomatis dengan alamat email penerima.
   - `{{unsubscribe_url}}` : Menghasilkan tautan berhenti berlangganan unik per kontak.

### 6. Pengiriman Email (Dual-Dispatch)

#### Opsi 1: Interactive Live Web Runner
1. Buka menu **Antrean / Queue** (`queue.php`).
2. Masukkan kampanye ke antrean pengiriman.
3. Jalankan runner interaktif. Anda dapat memantau grafik progres secara langsung, melihat log pengiriman per detik, serta menjeda (*pause*) atau melanjutkan (*resume*) pengiriman kapan saja.

#### Opsi 2: Automated Background Cron
1. Cukup masukkan email ke dalam antrean.
2. Script `cron.php` yang dipasang di server cPanel akan otomatis mengambil data berstatus `pending` dan mengirimkannya di latar belakang sesuai batch size yang diatur pada **Pengaturan**.
3. Jika kuota seluruh SMTP habis, status antrean beralih ke `exhausted` dan otomatis diaktifkan kembali saat pergantian hari.

---

## Pemecahan Masalah (Troubleshooting)

| Gejala | Penyebab Umum | Solusi |
|---|---|---|
| Error *"Pilih file CSV terlebih dahulu"* saat upload CSV | Ukuran berkas melebihi nilai `upload_max_filesize` di PHP bawaan | Gunakan `public/.user.ini`, naikkan limit di `cPanel -> Select PHP Version`, atau gunakan perintah CLI `php import_subscribers.php`. |
| Error *"Koneksi database gagal"* | Kredensial di `config/database.php` salah | Periksa kembali host, user, password, dan nama database di `config/database.php`. |
| Pengiriman email gagal / timeout | Port SMTP terblokir oleh hosting provider | Pastikan port 465 atau 587 diizinkan keluar (outbound). Hubungi support hosting jika port diblokir firewall. |
| Cron Job berjalan bersamaan (dobel) | Proses sebelumnya belum selesai | `cron.php` sudah dilengkapi file lock `storage/cron.lock` otomatis untuk mencegah eksekusi tumpang tindih. |
| Tidak bisa akses halaman lain setelah login | Password masih default | Masuk ke menu `settings.php` dan perbarui kata sandi admin default. |

---

## Perintah Perawatan & Verifikasi

- **Pemeriksaan Sintaks Semua File PHP:**
  ```bash
  find . -name "*.php" -not -path "./core/lib/*" -exec php -l {} +
  ```
- **Pemeriksaan Sintaks File Tunggal:**
  ```bash
  php -l public/subscribers.php
  ```
- **Uji Coba Eksekusi Cron Manual:**
  ```bash
  php -q cron.php
  ```
- **Menjalankan Server Dev:**
  ```bash
  php -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:8000 -t public/
  ```
