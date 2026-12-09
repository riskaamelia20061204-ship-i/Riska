# KasKita — Aplikasi Penerimaan Kas dan Pengeluaran Kas Kecil

> **KasKita** adalah aplikasi web full-stack modern berbasis **PHP Native, MySQL, HTML5, CSS3 kustom, dan Vanilla JavaScript** yang dirancang khusus untuk mengelola pembukuan penerimaan kas operasional dan pencatatan kas kecil (*petty cash*) secara rapi, transparan, akurat, dan mudah digunakan.

Aplikasi ini dibangun tanpa menggunakan framework berat (tanpa Laravel, tanpa CodeIgniter, tanpa React/Vue) untuk memenuhi standar tugas kuliah pemrograman web yang bersih, modular, aman, dan mudah dipahami oleh mahasiswa maupun staf administrasi.

---

## Daftar Isi
1. [Fitur Utama Aplikasi](#fitur-utama-aplikasi)
2. [Persyaratan Sistem (Prerequisites)](#persyaratan-sistem-prerequisites)
3. [Panduan Instalasi & Menjalankan Aplikasi](#panduan-instalasi--menjalankan-aplikasi)
   - [Opsi A: Menggunakan PHP Built-in Server di Visual Studio Code](#opsi-a-menggunakan-php-built-in-server-di-visual-studio-code-direkomendasikan)
   - [Opsi B: Menggunakan XAMPP atau Laragon](#opsi-b-menggunakan-xampp-atau-laragon)
4. [Konfigurasi Database MySQL](#konfigurasi-database-mysql)
   - [Cara 1: Inisialisasi Otomatis via Web Setup (1-Klik)](#cara-1-inisialisasi-otomatis-via-web-setup-paling-mudah)
   - [Cara 2: Import Manual via phpMyAdmin atau Terminal](#cara-2-import-manual-via-phpmyadmin-atau-terminal)
5. [Pengaturan Koneksi (config.php)](#pengaturan-koneksi-configphp)
6. [Instalasi Dependensi Tambahan (Composer)](#instalasi-dependensi-tambahan-composer)
7. [Akun Demo & Hak Akses](#akun-demo--hak-akses)
8. [Panduan Penggunaan Fitur](#panduan-penggunaan-fitur)
   - [Dashboard Ringkasan](#1-dashboard-ringkasan)
   - [Modul Penerimaan Kas](#2-modul-penerimaan-kas-kas-masuk)
   - [Modul Pengeluaran Kas Kecil](#3-modul-pengeluaran-kas-kecil-kas-keluar)
   - [Riwayat & Filter Mutasi Kas](#4-riwayat--filter-mutasi-kas)
   - [Import Transaksi (CSV & Excel)](#5-import-transaksi-csv--excel)
   - [Ekspor Laporan (Excel, CSV, & PDF)](#6-ekspor-laporan-excel-csv--pdf)
   - [Mode Gelap & Terang (Dark / Light Mode)](#7-mode-gelap--terang-dark--light-mode)
9. [Struktur Berkas & Direktori](#struktur-berkas--direktori)
10. [Aspek Keamanan Sistem](#aspek-keamanan-sistem)
11. [Troubleshooting & Solusi Error Umum](#troubleshooting--solusi-error-umum)

---

## Fitur Utama Aplikasi

* **Desain Modern & Responsif**:
  - Palet warna putih elegan dengan gradasi biru royal dan abu-abu slate netral.
  - Sidebar di sebelah kiri dengan ikon SVG clean dan indikator halaman aktif.
  - Kartu statistik dengan sudut membulat (*rounded corners*) dan bayangan lembut (*soft shadows*).
  - Tampilan responsif untuk desktop, tablet, dan smartphone (dengan menu toggle overlay).
  - Mikro-animasi saat tombol ditekan atau kartu diarahkan kursor.
  - **Dark Mode & Light Mode**: Tombol toggle tema yang tersimpan otomatis di `localStorage`.
* **Autentikasi & Keamanan Sesi**:
  - Hashing password dengan algoritma `password_hash()` (Bcrypt) dan verifikasi aman via `password_verify()`.
  - Regenerasi session ID untuk mencegah *Session Fixation*.
  - Perlindungan terhadap serangan **Cross-Site Request Forgery (CSRF)** menggunakan token unik pada setiap formulir mutasi.
  - Pencegahan **Cross-Site Scripting (XSS)** menggunakan pembersihan output `htmlspecialchars()`.
  - Pencegahan **SQL Injection** menggunakan *Prepared Statements* PDO secara menyeluruh.
  - **Isolasi Data Pengguna Multi-Tenant**: Setiap transaksi tertaut ke `user_id`, sehingga data akun pengguna yang satu tidak dapat dilihat atau dimanipulasi oleh pengguna lain.
* **Dashboard Finansial Real-time**:
  - 4 Kartu Statistik otomatis dari database:
    1. **Total Penerimaan Kas**
    2. **Total Pengeluaran Kas Kecil**
    3. **Jumlah Transaksi Tercatat**
    4. **Saldo Bersih Kas** (*Rumus: Saldo Bersih = Total Penerimaan - Total Pengeluaran*)
  - Tabel 7 riwayat transaksi terbaru beserta badge status masuk/keluar.
  - Widget bar pos kategori beban kas kecil terbesar.
* **Modul Penerimaan Kas & Pengeluaran Kas Kecil**:
  - Formulir pencatatan lengkap: Tanggal, Nomor Bukti (auto-generate berurutan), Kategori, Keterangan, dan Nominal Rupiah.
  - Pemformatan mata uang otomatis secara realtime pada kolom input (*input masking*).
  - Operasi CRUD lengkap: Tambah, Lihat Detail, Edit Transaksi, dan Hapus Transaksi (dilengkapi dialog konfirmasi).
* **Riwayat, Filter, & Pencarian Fleksibel**:
  - Pencarian multi-kolom berdasarkan nomor bukti, uraian keterangan, dan kategori.
  - Filter rentang tanggal awal dan tanggal akhir.
  - Filter jenis transaksi (Semua, Kas Masuk, Kas Keluar).
  - Pengurutan transaksi terbaru (*Newest first*).
  - Sistem Paginasi dinamis.
* **Fitur Import Data Massal**:
  - Mendukung file berkas `.csv` (native tanpa dependensi) dan `.xlsx` (menggunakan PhpSpreadsheet).
  - Tersedia template contoh yang dapat diunduh langsung (`template.csv`).
  - Validasi ketat terhadap nama kolom header, format tanggal, jenis transaksi, kategori, dan nominal uang.
  - Laporan ringkasan hasil impor: jumlah data berhasil, gagal, dan rincian baris yang bermasalah.
* **Fitur Ekspor Multi-Format**:
  - **Ekspor Excel (.xlsx)** resmi dengan gaya tabel, warna header, dan format nominal mata uang.
  - **Ekspor CSV (.csv)** berstandar UTF-8 BOM yang dapat langsung dibuka rapi di Microsoft Excel.
  - **Ekspor Dokumen PDF** resmi yang memuat judul, periode laporan, ringkasan saldo, tabel mutasi lengkap, dan kolom tanda tangan pengesahan (didukung Dompdf & Print-Ready Dialog).

---

## Persyaratan Sistem (Prerequisites)

Sebelum menjalankan aplikasi, pastikan komputer Anda telah terpasang:
1. **PHP**: Versi 7.4 atau lebih baru (PHP 7.4 / 8.0 / 8.1 / 8.2 didukung penuh).
   - Ekstensi PHP yang dibutuhkan: `pdo`, `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `xml`.
2. **Database MySQL / MariaDB**: Versi 5.7 / 8.0 / 10.4+.
3. **Web Server**: Dapat menggunakan **PHP Built-in Server** bawaan atau web server lokal seperti **XAMPP / Laragon / WampServer**.
4. **Visual Studio Code**: Editor teks yang direkomendasikan.
5. **Composer (Opsional)**: Untuk mengunduh library `phpoffice/phpspreadsheet` dan `dompdf/dompdf`. *(Catatan: Vendor dependensi sudah terpasang di proyek ini, sehingga Anda tidak perlu memasang ulang jika folder vendor sudah ada).*

---

## Panduan Instalasi & Menjalankan Aplikasi

### Opsi A: Menggunakan PHP Built-in Server di Visual Studio Code (Direkomendasikan)

1. Buka folder proyek `d:\APLIKASI KAS` di **Visual Studio Code**.
2. Pastikan layanan MySQL Anda sedang aktif (misalnya melalui XAMPP Control Panel klik tombol **Start** pada MySQL, atau melalui Laragon).
3. Buka Terminal di VS Code (`Ctrl + ~` atau menu `Terminal -> New Terminal`).
4. Jalankan perintah server lokal berikut:
   ```bash
   php -S localhost:8000
   ```
5. Buka web browser (Google Chrome, Microsoft Edge, atau Mozilla Firefox) dan kunjungi:
   ```
   http://localhost:8000
   ```

---

### Opsi B: Menggunakan XAMPP atau Laragon

#### Jika Menggunakan XAMPP:
1. Pindahkan atau salin folder proyek ini ke dalam folder `htdocs` XAMPP Anda:
   - Contoh path: `C:\xampp\htdocs\kaskita`
2. Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** dan **MySQL**.
3. Buka browser dan buka tautan:
   ```
   http://localhost/kaskita
   ```

#### Jika Menggunakan Laragon:
1. Pindahkan folder proyek ke direktori `www` Laragon:
   - Contoh path: `C:\laragon\www\kaskita`
2. Buka Laragon dan klik **Start All**.
3. Buka browser dan kunjungi `http://localhost/kaskita` atau `http://kaskita.test`.

---

## Konfigurasi Database MySQL

### Cara 1: Inisialisasi Otomatis via Web Setup (Paling Mudah)
KasKita menyediakan alat setup otomatis agar Anda tidak perlu membuka terminal atau phpMyAdmin secara manual:
1. Buka browser dan arahkan ke tautan:
   ```
   http://localhost:8000/setup.php
   ```
2. Halaman akan menampilkan status koneksi MySQL.
3. Klik tombol hijau/biru: **"Buat Database & Muat Data Awal Sekarang"**.
4. Sistem akan membuat database `kaskita_db`, menyusun tabel `users` dan `transactions`, serta mengisi akun demo dan data transaksi awal.
5. Klik **"Lanjut ke Halaman Login"** untuk mulai menggunakan aplikasi!

---

### Cara 2: Import Manual via phpMyAdmin atau Terminal

Jika Anda ingin mengimpor skema secara manual:

#### Melalui phpMyAdmin:
1. Buka `http://localhost/phpmyadmin` di browser.
2. Buat database baru bernama `kaskita_db` dengan collation `utf8mb4_unicode_ci`.
3. Klik database `kaskita_db`, pilih tab **Import**.
4. Klik **Choose File** dan pilih berkas `database.sql` yang ada di root folder aplikasi ini.
5. Klik tombol **Go / Kirim** di bagian bawah.

#### Melalui Terminal / Command Prompt:
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS kaskita_db;"
mysql -u root -p kaskita_db < database.sql
```

---

## Pengaturan Koneksi (config.php)

Konfigurasi database berada pada berkas `config.php`:

```php
// Konfigurasi Database MySQL
define('DB_HOST', '127.0.0.1');  // Host database
define('DB_PORT', '3306');       // Port MySQL (default 3306)
define('DB_NAME', 'kaskita_db');  // Nama database
define('DB_USER', 'root');       // Username MySQL
define('DB_PASS', '');           // Password MySQL (kosong jika default XAMPP/Laragon)
```

> **Catatan:** Jika MySQL Anda menggunakan password atau nomor port khusus (misal port `3307`), cukup ubah nilai `DB_PASS` atau `DB_PORT` pada berkas `config.php` sesuai dengan konfigurasi server lokal Anda.

---

## Instalasi Dependensi Tambahan (Composer)

Proyek ini telah dikonfigurasi dengan berkas `composer.json` yang memuat dua library PHP standar industri:
1. `phpoffice/phpspreadsheet`: Untuk membaca dan menghasilkan berkas spreadsheet Microsoft Excel (`.xlsx`) secara native.
2. `dompdf/dompdf`: Untuk mengonversi dokumen HTML menjadi berkas dokumen PDF (`.pdf`).

Jika Anda mengunduh proyek ini di komputer baru yang belum memiliki folder `vendor/`, cukup jalankan satu baris perintah berikut pada terminal:
```bash
composer install
```

> **Keunggulan Fallback KasKita:** Jika komputer Anda belum terpasang Composer, aplikasi **tetap dapat berjalan 100% normal**:
> - Ekspor & Impor tetap berjalan mulus menggunakan modul **CSV (Excel-Ready dengan UTF-8 BOM)**.
> - Ekspor PDF tetap berjalan mulus menggunakan dokumen **Cetak Otomatis (Print-Ready)** berstandar cetak A4.

---

## Akun Demo & Hak Akses

Aplikasi KasKita telah dilengkapi dengan 2 akun pengujian awal:

| Peran (Role) | Username | Password | Deskripsi Akun |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` | Akun pengelola utama dengan sampel data transaksi lengkap |
| **Staff Bendahara** | `bendahara` | `bendahara123` | Akun staf keuangan terisolasi dengan pembukuan mandiri |

> **Tips Kemudahan Pengujian:** Pada halaman login (`login.php`), terdapat tombol kartu instan di bagian bawah. Cukup klik pada kartu akun Administrator atau Bendahara, maka username dan password akan terisi secara otomatis tanpa perlu diketik!

---

## Panduan Penggunaan Fitur

### 1. Dashboard Ringkasan
- Menampilkan 4 kartu statistik keuangan: Total Penerimaan, Total Pengeluaran Kas Kecil, Jumlah Transaksi, dan Saldo Bersih Kas.
- Terdapat pintasan tombol aksi cepat: **+ Penerimaan Kas**, **- Kas Kecil Keluar**, dan **Unduh Laporan**.
- Terdapat tabel 7 transaksi terkini dan grafik persentase kategori beban pengeluaran tertinggi.

### 2. Modul Penerimaan Kas (Kas Masuk)
- Klik menu **Penerimaan Kas** di sidebar.
- Klik tombol **+ Tambah Penerimaan Kas** untuk membuka formulir modal.
- Isi tanggal transaksi, nomor bukti (format default `KM-YYYYMMDD-XXXX`), pilih kategori penerimaan (misal: *Penjualan, Modal, Pengembalian Dana, Pendapatan Jasa, dll*), ketik uraian keterangan, dan masukkan nominal uang.
- Nilai nominal uang akan otomatis diformat dengan tanda pemisah ribuan Rupiah saat diketik.
- Tersedia fitur cari, filter kategori, filter tanggal, paginasi, edit, dan hapus transaksi.

### 3. Modul Pengeluaran Kas Kecil (Kas Keluar)
- Klik menu **Kas Kecil Keluar** di sidebar.
- Klik tombol **+ Catat Pengeluaran Kas**.
- Pilih kategori beban pengeluaran kas kecil (misal: *ATK, Transportasi, Konsumsi, Biaya Telepon & Internet, Listrik & Air, Fotokopi, dll*).
- Masukkan rincian transaksi dan klik simpan.
- Seluruh pengeluaran akan otomatis memotong saldo kas pada dashboard utama.

### 4. Riwayat & Filter Mutasi Kas
- Buka menu **Riwayat & Laporan**.
- Menampilkan seluruh daftar mutasi kas (baik penerimaan maupun pengeluaran) dalam format tabel akuntansi yang rapi.
- Gunakan bilah filter untuk menyaring berdasarkan kata kunci, jenis transaksi (masuk/keluar), dan rentang tanggal awal s/d akhir.
- Kotak ringkasan di atas tabel akan secara dinamis menjumlahkan total masuk, total keluar, dan saldo mutasi dari data yang sedang terfilter.

### 5. Import Transaksi (CSV & Excel)
- Buka menu **Import Excel / CSV**.
- Unduh terlebih dahulu file template contoh dengan mengklik tombol **Unduh Template CSV**.
- Buka file `template.csv` menggunakan Microsoft Excel, isi baris data transaksi Anda sesuai kolom:
  `tanggal, jenis, kategori, no_bukti, nominal, keterangan`.
- Simpan file, lalu unggah kembali melalui form yang tersedia.
- Sistem akan memvalidasi setiap baris dan memberikan laporan detail berapa transaksi yang berhasil maupun yang gagal diimpor.

### 6. Ekspor Laporan (Excel, CSV, & PDF)
- Buka menu **Ekspor Excel & PDF** (atau melalui tombol cepat di halaman Riwayat).
- Pilih rentang tanggal dan jenis transaksi yang ingin diekspor.
- Pilih salah satu dari 3 opsi format unduhan:
  1. **Unduh File Excel (.xlsx)**: Menghasilkan berkas spreadsheet modern berformat XLSX dengan border, pewarnaan header, dan pemformatan sel akuntansi.
  2. **Unduh File CSV (.csv)**: Menghasilkan berkas teks CSV ringan dengan encoding UTF-8 BOM yang langsung terbaca rapi dalam kolom-kolom Excel.
  3. **Cetak / Ekspor PDF**: Membuka dokumen laporan resmi dengan kop, tabel, ringkasan saldo, dan kolom tanda tangan pengesahan pimpinan/bendahara.

### 7. Mode Gelap & Terang (Dark / Light Mode)
- Klik ikon Bulan/Matahari pada pojok kanan atas bilah navigasi (*navbar*).
- Tampilan akan bertransisi mulus antara tema terang (*Clean White & Blue Slate*) dan tema gelap (*Deep Navy & Neon Blue*).
- Pilihan tema Anda akan otomatis tersimpan di memori browser (`localStorage`), sehingga tema tetap bertahan saat halaman dimuat ulang.

---

## Struktur Berkas & Direktori

Proyek ini dibangun dengan struktur berkas yang modular dan teratur:

```
APLIKASI KAS/
│
├── config.php            # Konfigurasi database PDO, session, helper rupiah, & keamanan CSRF
├── database.sql          # Skema database MySQL lengkap, tabel, indeks, & data seeding
├── setup.php             # Halaman wizard instalasi dan reset database otomatis (1-klik)
├── index.php             # Titik masuk utama (redirect ke dashboard / login)
├── login.php             # Halaman login dengan verifikasi password_hash & kartu akun demo
├── register.php          # Halaman pendaftaran akun pengguna baru
├── logout.php            # Proses penghancuran sesi dan pembersihan cookie aman
├── dashboard.php         # Dashboard finansial (4 kartu statistik, grafik beban, & transaksi terkini)
├── transaksi_masuk.php   # Modul CRUD lengkap Penerimaan Kas
├── transaksi_keluar.php  # Modul CRUD lengkap Pengeluaran Kas Kecil (Petty Cash)
├── riwayat.php           # Laporan mutasi kas komprehensif, multi-filter, & paginasi
├── import.php            # Modul import massal dari file CSV & Excel dengan validasi baris
├── export.php            # Modul ekspor laporan ke format Excel (.xlsx) dan CSV
├── export_pdf.php        # Modul ekspor laporan resmi ke format PDF dan cetak A4
├── template.csv          # File contoh template data untuk proses import
├── style.css             # Desain antarmuka modern, variabel warna, animasi, & Dark/Light mode
├── script.js             # Skrip interaktivitas: Dark mode, Rupiah input mask, & modal controller
├── composer.json         # Definisi dependensi PhpSpreadsheet & Dompdf
├── .gitignore            # Pengabaian berkas sementara & cache
├── README.md             # Dokumentasi lengkap panduan aplikasi
│
└── includes/             # Komponen tata letak (Layout Partials)
    ├── header.php        # Header HTML, meta tags, font, & script pencegah flicker tema
    ├── sidebar.php       # Navigasi samping dengan ikon SVG & profil pengguna aktif
    ├── navbar.php        # Navigasi atas, penampil tanggal Indonesia, & toggle tema
    ├── alerts.php        # Komponen pesan notifikasi dinamis (Success / Danger / Info)
    └── footer.php        # Footer penutup halaman & pemanggil skrip utama
```

---

## Aspek Keamanan Sistem

1. **Prepared Statements PDO**:
   Semua komunikasi query ke database (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) menggunakan parameter binding PDO untuk mengeliminasi risiko injeksi SQL (*SQL Injection*).
2. **Proteksi CSRF (Cross-Site Request Forgery)**:
   Setiap formulir mutasi data dilengkapi dengan token CSRF acak berbasis kriptografi `bin2hex(random_bytes(32))` yang divalidasi dengan `hash_equals()`.
3. **Penyimpanan Password yang Aman**:
   Password pengguna tidak pernah disimpan dalam bentuk teks biasa (*plain text*), melainkan di-hash menggunakan fungsi standar industri `password_hash($password, PASSWORD_DEFAULT)` dengan algoritma Bcrypt yang memiliki *cost factor* dinamis.
4. **Pencegahan XSS (Cross-Site Scripting)**:
   Seluruh input teks dari pengguna dibersihkan sebelum ditampilkan ke layar menggunakan fungsi helper `e()` yang membungkus `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
5. **Session Security & Privilege Isolation**:
   - Cookie sesi dikonfigurasi dengan flag `httponly` dan `use_only_cookies`.
   - Dilakukan `session_regenerate_id(true)` saat proses autentikasi berhasil.
   - Semua query data transaksi secara ketat menyertakan klausa `WHERE user_id = :user_id`, sehingga pengguna yang berbeda tidak dapat melihat maupun mengubah catatan kas pengguna lain.

---

## Troubleshooting & Solusi Error Umum

### 1. Error: "Can't connect to MySQL server on 'localhost' (10061)"
- **Penyebab:** Server MySQL belum dijalankan.
- **Solusi:** Buka XAMPP Control Panel atau Laragon, lalu pastikan Anda sudah mengklik tombol **Start** pada layanan **MySQL**.

### 2. Error: "Database belum terhubung" atau tabel tidak ditemukan
- **Penyebab:** Database `kaskita_db` belum dibuat atau belum diimpor.
- **Solusi:** Cukup buka browser dan akses alamat `http://localhost:8000/setup.php`, lalu klik tombol **"Buat Database & Muat Data Awal Sekarang"**.

### 3. File Excel (.xlsx) gagal diekspor atau diimpor
- **Penyebab:** Folder `vendor/` atau library PhpSpreadsheet belum dimuat.
- **Solusi:** 
  1. Pastikan Anda sudah menjalankan perintah `composer install` di terminal proyek.
  2. Sebagai alternatif cepat, Anda dapat menggunakan tombol **Ekspor CSV** atau mengunggah file dalam format **.csv** yang didukung secara native tanpa membutuhkan composer.

### 4. Nominal transaksi tersimpan 0
- **Penyebab:** Format nominal memiliki tanda titik atau karakter selain angka.
- **Solusi:** Sistem KasKita telah dilengkapi fungsi pembersih `cleanNominal()`. Namun saat menginput manual, cukup ketikkan nominal uang seperti biasa (misal ketik `150000`), maka skrip otomatis akan memformatnya menjadi `150.000`.

---

**KasKita** — *Sistem Pembukuan Kas & Kas Kecil Modern, Akurat, dan Transparan.*  
Dibuat dengan sepenuh hati untuk memenuhi tugas kuliah pemrograman web.

