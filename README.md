# Help-Desk-Sarpras

# 🛠️ HelpDeskSarpras (Sistem Helpdesk Pengaduan & Layanan Servis Fasilitas Sekolah)

Aplikasi web berbasis PHP Native dan MySQL yang dikembangkan untuk mengelola pengaduan kerusakan fasilitas sekolah serta alur penugasan servis teknisi secara digital dan terstruktur. Proyek ini dibuat sebagai bagian dari pemenuhan tugas Capstone Project Pemrograman Web (Opsi C - Helpdesk).

## 🚀 Fitur Utama

1. **Autentikasi Multi-Role & Session Guard:** Pembatasan hak akses halaman dan aksi berdasarkan sesi login untuk 4 peran pengguna (`Admin`, `Pelapor`, `Teknisi`, dan `Kepala Sarpras`).
2. **Alur Tiket Berjenjang & Anti-Race Condition:** Pengelolaan status laporan secara berurutan (`Pending` → `Review Sarpras` → `Disetujui` → `In Progress` → `Done` / `Ditolak`) menggunakan transaksi database atomik untuk mencegah pemrosesan ganda.
3. **Pelaporan & Bukti Foto Keluhan:** Pembuatan tiket pengaduan dilengkapi pratinjau gambar langsung, validasi tipe *MIME* asli file (JPG, PNG, WEBP, GIF hingga 25 MB), serta pengamanan folder unggahan dari eksekusi skrip berbahaya.
4. **Penugasan Teknisi & Jejak Audit Riwayat:** Pencatatan penunjukan teknisi oleh Kepala Sarpras beserta linimasa perubahan status tiket dan riwayat laporan tertutup (mendukung *soft delete* oleh Kepala Sarpras).
5. **Keamanan Aplikasi:** Dilengkapi *Prepared Statements* (MySQLi) untuk mencegah *SQL Injection*, sanitasi output HTML untuk mencegah *XSS*, serta hashing password *bcrypt* dan regenerasi ID sesi saat login.

## 🛠️ Stack Teknologi

- **Frontend:** HTML5, CSS3 (Custom Dark Theme & Responsive Grid/Flexbox), JavaScript Native
- **Backend:** PHP Native (MySQLi Procedural & Prepared Statements)
- **Database:** MySQL / MariaDB (phpMyAdmin)
- **Server Lokal:** Laragon / XAMPP (Apache & PHP 8.x)

## ⚙️ Cara Instalasi & Menjalankan Proyek

1. Pastikan server lokal **Laragon** atau **XAMPP** (Apache & MySQL/MariaDB) sudah terinstal dan berjalan di komputer kamu.
2. Buat folder baru di dalam direktori root web server (contoh: `C:\laragon\www\helpdesk-sarpras\` atau `C:\xampp\htdocs\helpdesk-sarpras\`).
3. Download atau clone seluruh file dari repository ini, lalu masukkan ke dalam folder `helpdesk-sarpras` tersebut.
4. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), lalu import file **`helpdesk_school.sql`** yang tersedia di dalam repository ini (database `helpdesk_school` beserta tabel dan akun awal akan dibuat secara otomatis).
5. Sesuaikan konfigurasi koneksi database di file **`koneksi.php`** jika menggunakan username/password MySQL yang berbeda (bawaan: user `root`, password kosong).
6. Buka browser dan akses aplikasi melalui URL: `http://localhost/helpdesk-sarpras/login.php` (atau `http://helpdesk-sarpras.test/login.php` jika menggunakan Virtual Host Laragon).
