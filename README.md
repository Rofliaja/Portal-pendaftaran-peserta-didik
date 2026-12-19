# Sistem Portal Pendaftaran Online Berbasis Web

Aplikasi **Portal Pendaftaran Online** yang dibangun menggunakan **PHP 8.2+ Native**, **MySQL/MariaDB**, **HTML5**, **CSS3**, **JavaScript**, **Bootstrap 5**, dan **Bootstrap Icons**. Dirancang untuk berjalan mulus secara lokal di **Laragon (Windows)** serta siap di-deploy ke **Linux / Azure** di belakang reverse proxy maupun **Azure Web Application Firewall (WAF)**.

---

## Fitur Utama

### Modul Peserta
- **Beranda Publik (`index.php`)**: Informasi portal, periode pendaftaran, persyaratan, tata cara pendaftaran, tombol daftar/login, dan pengumuman terbaru.
- **Registrasi & Autentikasi (`auth/register.php`, `auth/login.php`, `auth/logout.php`)**: Validasi email unik, hashing password (`password_hash` / `password_verify`), regenerasi session ID, proteksi brute-force sesi, dan logout aman via `POST` + CSRF token.
- **Dashboard Peserta (`peserta/dashboard.php`)**: Nama peserta, nomor pendaftaran otomatis, badge status, progres kelengkapan formulir, pengumuman terbaru, dan riwayat perubahan status.
- **Formulir Pendaftaran Multi-Step (`peserta/formulir.php`)**: 4 tahap (Data Pribadi, Data Pendidikan, Data Orang Tua, Dokumen & Kirim Final), dukungan simpan *draft* sebelum dikirim, validasi server-side, dan penguncian otomatis setelah dikirim.
- **Manajemen & Streaming Dokumen (`peserta/dokumen.php`, `peserta/dokumen_view.php`)**: Unggah pas foto, kartu identitas, ijazah/SKL, dan dokumen pendukung dengan validasi MIME real (`finfo`), ukuran maks. 2 MB, nama file acak, serta endpoint streaming yang memverifikasi kepemilikan data.
- **Status Pendaftaran (`peserta/status.php`)**: Detail status (`Draft`, `Menunggu Verifikasi`, `Diverifikasi`, `Ditolak`, `Diterima`), catatan admin, dan timeline riwayat perubahan status.

### Modul Admin
- **Dashboard Statistik (`admin/dashboard.php`)**: Total pendaftar, rekap jumlah per status, proporsi pendaftar, antrean menunggu verifikasi, dan registrasi terbaru.
- **Manajemen Peserta (`admin/peserta.php`)**: Pencarian multi-kolom, filter status, pagination, serta **Ekspor CSV (`admin/export_csv.php`)** dengan perlindungan CSV Injection.
- **Detail & Pemeriksaan Dokumen (`admin/detail_peserta.php`, `admin/dokumen_view.php`)**: Peninjauan seluruh biodata, pratinjau/unduh dokumen, dan histori perubahan status.
- **Verifikasi & Kelulusan (`admin/verifikasi.php`)**: Antrean verifikasi per status, pembaruan status + catatan peserta, serta pencatatan audit trail ke `riwayat_status`.
- **Manajemen Pengumuman (`admin/pengumuman.php`)**: Tambah, ubah, publikasikan/sembunyikan, dan hapus pengumuman.

---

## Struktur Proyek

```text
Portal_pendaftaran/
├── admin/
│   ├── dashboard.php
│   ├── detail_peserta.php
│   ├── dokumen_view.php
│   ├── export_csv.php
│   ├── pengumuman.php
│   ├── peserta.php
│   └── verifikasi.php
├── assets/
│   ├── css/style.css
│   ├── img/logo-portal.svg
│   └── js/app.js
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── register.php
├── config/
│   ├── app.php
│   └── database.php
├── database/
│   └── portal_pendaftaran.sql
├── deploy/
│   ├── .env.example
│   ├── apache-vhost.conf
│   └── nginx-proxy.conf
├── includes/
│   ├── alerts.php
│   ├── auth_check.php
│   ├── footer.php
│   ├── header.php
│   ├── helpers.php
│   ├── navbar.php
│   ├── peserta_data.php
│   └── sidebar.php
├── logs/
├── peserta/
│   ├── dashboard.php
│   ├── dokumen.php
│   ├── dokumen_view.php
│   ├── formulir.php
│   └── status.php
├── scripts/
│   └── create_admin.php
├── uploads/
│   ├── .htaccess
│   ├── dokumen/
│   └── index.php
├── health.php
├── index.php
└── README.md
```

---

## Instalasi & Konfigurasi di Laragon (Windows)

### 1. Menjalankan Apache dan MySQL
1. Buka **Laragon**.
2. Pastikan versi PHP aktif minimal **PHP 8.2** (teruji pada **PHP 8.4.11**) dan MySQL/MariaDB aktif.
3. Klik tombol **Start All** untuk menjalankan Apache dan MySQL.

### 2. Membuat Database & Mengimpor File SQL
Buka terminal Laragon (atau phpMyAdmin / HeidiSQL), lalu impor file `database/portal_pendaftaran.sql`:

```powershell
# Menggunakan CLI MySQL Laragon (sesuaikan path jika versi berbeda)
Get-Content database/portal_pendaftaran.sql -Raw | mysql -u root
```

Atau via phpMyAdmin / HeidiSQL:
1. Buat database bernama `portal_pendaftaran` (`utf8mb4_unicode_ci`) jika belum ada.
2. Impor file `database/portal_pendaftaran.sql`.

### 3. Mengatur Koneksi Database
Secara default, `config/database.php` menggunakan konfigurasi lokal Laragon:
- Host: `127.0.0.1`
- Port: `3306`
- Database: `portal_pendaftaran`
- Username: `root`
- Password: *(kosong)*

Jika MySQL Laragon Anda menggunakan password atau konfigurasi khusus, salin `deploy/.env.example` menjadi `.env` di root proyek dan sesuaikan nilainya:
```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=portal_pendaftaran
DB_USER=root
DB_PASS=password_anda
```

### 4. Membuat Akun Admin Awal Secara Aman
Aplikasi **tidak** menyertakan akun admin atau password hardcode di file SQL maupun source code. Buat akun admin awal melalui CLI:

```bash
php scripts/create_admin.php
```

Skrip akan meminta nama lengkap, email, nomor telepon, serta password (minimal 8 karakter dengan huruf besar, huruf kecil, dan angka), lalu menyimpannya menggunakan `password_hash(..., PASSWORD_DEFAULT)`.

### 5. Mengakses Aplikasi di Browser
Letakkan folder proyek di `C:\laragon\www\Portal_pendaftaran` (atau `C:\laragon\www\portal-pendaftaran` jika ingin URL `http://portal-pendaftaran.test` sesuai *Auto Virtual Hosts* Laragon):
- Jika folder bernama `Portal_pendaftaran`: akses `http://Portal_pendaftaran.test` atau `http://localhost/Portal_pendaftaran`
- Jika folder bernama `portal-pendaftaran`: akses `http://portal-pendaftaran.test`

> Catatan: Apabila nama folder baru dibuat saat Laragon sudah berjalan, klik **Reload** atau **Stop & Start All** di Laragon agar VirtualHost otomatis diperbarui.

---

## Deployment Linux & Integrasi Pengujian Azure WAF

Aplikasi ini siap di-deploy ke server Linux (Apache/Nginx) di belakang **Azure Application Gateway (WAF)**:
1. **Konfigurasi Environment**: Salin `deploy/.env.example` ke `.env`, atur `APP_ENV=production`, kredensial database, `DB_SSL_CA` (jika memakai Azure Database for MySQL), serta `TRUSTED_PROXIES` sesuai IP gateway/reverse proxy.
2. **Dukungan Reverse Proxy & HTTPS**: `config/app.php` mendeteksi `X-Forwarded-Proto` dan `X-ARR-SSL` untuk menentukan atribut cookie `Secure`, serta memparsing `X-Forwarded-For` hanya dari proxy tepercaya.
3. **Health Probe Endpoint**: Gunakan `/health.php` untuk health check Azure Application Gateway (mengembalikan HTTP `200` JSON `{"status":"healthy"}` saat database terhubung).
4. **Activity & Request Logging**: Setiap request utama tercatat dalam format JSON Lines di `logs/app.log` (mencakup `timestamp`, `request_id`, `action`, `method`, `path`, `status`, `duration_ms`, `client_ip`, `user_id`, `role`) tanpa menyimpan password, token CSRF, atau NIK.
5. **Pengujian Trafik Normal Azure WAF**:
   - Beranda publik & pengumuman: `GET /index.php`
   - Registrasi peserta: `GET/POST /auth/register.php`
   - Login peserta/admin: `GET/POST /auth/login.php`
   - Pengisian formulir & upload dokumen: `GET/POST /peserta/formulir.php`, `POST /peserta/dokumen.php`
   - Pencarian & filter admin: `GET /admin/peserta.php?q=...&status=...`

---

## Dokumentasi Pengujian Keamanan

Pengujian verifikasi mekanisme keamanan yang dilakukan pada kode dan lingkungan pengujian:
1. **SQL Injection Prevention**: Seluruh query database menggunakan PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`).
2. **XSS Output Escaping & CSP**: Seluruh output dinamis HTML di-escape melalui `e()` (`htmlspecialchars` dengan `ENT_QUOTES | ENT_SUBSTITUTE`, UTF-8) dan dilengkapi header `Content-Security-Policy` yang melarang eksekusi inline script.
3. **CSRF Protection**: Seluruh form mutasi (`register`, `login`, `logout`, `formulir`, `dokumen`, `verifikasi`, `pengumuman`) memvalidasi token CSRF per-sesi menggunakan `hash_equals()`.
4. **Password & Session Security**: Password di-hash memakai `password_hash(..., PASSWORD_DEFAULT)` dan diverifikasi dengan `password_verify()`; session cookie memakai `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, idle timeout 30 menit, serta `session_regenerate_id(true)` setelah login.
5. **Access Control & Anti-IDOR**: Endpoint peserta dan admin memeriksa `require_role('peserta'|'admin')`. Akses dokumen melalui `peserta/dokumen_view.php` selalu memvalidasi kepemilikan `peserta.user_id = $_SESSION['user_id']`.
6. **File Upload Hardening & Direct Access Block**: Upload dokumen memvalidasi ukuran (maks. 2 MB), MIME type aktual via `finfo`, validasi struktur gambar (`getimagesize`) / header PDF (`%PDF-`), menyimpan dengan nama acak `bin2hex(random_bytes(16))`, dan folder `uploads/`, `logs/`, `config/`, `database/`, `scripts/` diblokir oleh `.htaccess` serta `uploads/index.php`.
7. **CSV Formula Injection Mitigation**: `admin/export_csv.php` menambahkan prefix `'` pada sel yang diawali `=`, `+`, `-`, `@`, atau tab.

> **Catatan**: Kontrol di atas memitigasi kelas kerentanan umum pada level aplikasi, namun keamanan operasional tetap bergantung pada konfigurasi server, TLS/HTTPS end-to-end, pembatasan akses jaringan database, dan pemantauan WAF/log secara berkala.
