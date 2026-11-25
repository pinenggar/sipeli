# SIPERI — Sistem Pendataan Perizinan Kaderisasi Informatika

Aplikasi web untuk mengelola perizinan mahasiswa pada rangkaian acara kaderisasi
Himpunan Mahasiswa Informatika. Setiap tanggal acara disimpan sebagai **folder arsip**
berisi daftar mahasiswa yang berhalangan hadir beserta dokumen buktinya.

Dibangun dengan **PHP 8.2 native** (tanpa framework) dan **MySQL/MariaDB**, berjalan
di atas XAMPP. Seluruh antarmuka menggunakan CSS dan JavaScript vanilla buatan sendiri —
tanpa CDN, tanpa build step, tanpa dependensi frontend.

---

## Daftar Isi

1. [Fitur Utama](#fitur-utama)
2. [Persyaratan Sistem](#persyaratan-sistem)
3. [Instalasi](#instalasi)
4. [Menjalankan Aplikasi](#menjalankan-aplikasi)
5. [Akun Default](#akun-default)
6. [Struktur Folder](#struktur-folder)
7. [Panduan Penggunaan](#panduan-penggunaan)
8. [Pengujian Otomatis](#pengujian-otomatis)
9. [Keamanan](#keamanan)
10. [Pencadangan & Pemulihan](#pencadangan--pemulihan)
11. [Pemecahan Masalah](#pemecahan-masalah)

---

## Fitur Utama

### Arsip berbentuk folder
- Dashboard menampilkan kartu folder, satu folder per **tanggal acara**.
- Urutkan folder **Terbaru** atau **Terlama**.
- Tiap folder menampilkan jumlah mahasiswa dan cuplikan nama peserta.

### Pengelolaan perizinan (CRUD)
- Tambah, ubah, dan hapus data izin mahasiswa.
- Validasi server-side lengkap: nama, NIM, tanggal izin, tanggal acara, alasan, dan bukti.
- Pencegahan duplikasi: satu NIM tidak boleh mengajukan dua izin untuk tanggal acara yang sama.
- Hapus file bukti secara *deferred* saat mengedit — file fisik baru dihapus setelah transaksi database sukses.

### Unggah bukti dokumen
- Hingga **5 MB per file**, jumlah file tidak dibatasi.
- Format diizinkan: `jpg`, `jpeg`, `png`, `pdf`, `doc`, `docx`.
- Validasi ganda: ekstensi **dan** MIME type asli file (bukan hanya yang dikirim browser).
- Nama file disimpan acak (hash) sehingga aman dari *path traversal* dan bentrok nama.
- Drag & drop dropzone dengan pratinjau daftar file sebelum disimpan.

### Pencarian & filter multi-kriteria
- Pencarian teks bebas pada **nama, NIM, alasan, dan tanggal**.
- Mendukung penulisan tanggal Indonesia: `8 Desember 2026`, `November`, `2026-12-08`.
- Filter tanggal acara (dropdown) dan rentang tanggal pengajuan izin.
- Semua filter dikombinasikan dengan logika **AND**.

### Rekapitulasi & statistik
- Kartu metrik: Total Perizinan, Total Tanggal Acara, Rata-rata Izin per Acara, Mahasiswa Unik.
- Grafik batang CSS murni untuk distribusi izin per tanggal acara.
- Peringkat 10 mahasiswa dengan frekuensi izin terbanyak beserta tanggal acara terkait.
- Filter periode tanggal acara.

### Ekspor PDF
- **Per folder**: `Daftar-Izin-YYYY-MM-DD.pdf` — kop resmi, tabel data, kolom status bukti.
- **Rekapitulasi**: `Rekap-Perizinan-YYYYMMDD.pdf` — ringkasan metrik, top 10 mahasiswa, daftar lengkap.
- Nomor halaman otomatis (`Halaman X dari Y`) dan waktu cetak pada setiap dokumen.

### Antarmuka
- Desain sistem kustom (palet navy + indigo) di `assets/css/app.css`.
- Sidebar responsif dengan drawer mobile, breadcrumb, dan topbar aksi kontekstual.
- Toast notifikasi, modal konfirmasi hapus, modal pratinjau bukti (gambar & PDF inline).
- Ikon SVG inline — tidak ada permintaan jaringan eksternal.

---

## Persyaratan Sistem

| Komponen | Versi |
|---|---|
| PHP | 8.2 atau lebih baru |
| MySQL / MariaDB | 10.4+ (bawaan XAMPP) |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `gd`, `dom`, `fileinfo`, `zip` |
| Composer | Untuk memasang DomPDF (lihat langkah instalasi) |

Aplikasi diuji pada **XAMPP 8.2.4 / macOS** dengan Apache 2.4 dan MariaDB 10.4.

---

## Instalasi

### 1. Letakkan proyek di htdocs

```bash
cd /Applications/XAMPP/xamppfiles/htdocs
# folder proyek harus bernama "projekPeli" agar cocok dengan BASE_URL
```

Struktur akhir: `/Applications/XAMPP/xamppfiles/htdocs/projekPeli/`

> Jika ingin memakai nama folder lain, ubah konstanta `BASE_URL` pada `config/config.php`.

### 2. Nyalakan Apache & MySQL

Buka **XAMPP Control Panel**, lalu Start **Apache** dan **MySQL**.

### 3. Buat database dan tabel

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_perizinan_kaderisasi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
/Applications/XAMPP/xamppfiles/bin/mysql -u root db_perizinan_kaderisasi < database/schema.sql
```

Atau lewat phpMyAdmin: buat database `db_perizinan_kaderisasi`, lalu **Import** `database/schema.sql`.

### 4. Sesuaikan kredensial database (bila perlu)

Buka `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'db_perizinan_kaderisasi');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: kosong
```

### 5. Pasang dependensi Composer (DomPDF)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/projekPeli
/Applications/XAMPP/xamppfiles/bin/php composer.phar install
```

Perintah ini membuat folder `vendor/` dan `vendor/autoload.php`. Tanpa langkah ini,
tombol **Export PDF** akan gagal.

> `composer.phar` sudah disertakan di root proyek. Jika hilang, unduh ulang:
> `curl -sS -o composer.phar https://getcomposer.org/download/latest-stable/composer.phar`

### 6. Pastikan folder runtime dapat ditulis

Apache berjalan sebagai user berbeda (`daemon`), sehingga folder berikut harus writable:

```bash
chmod -R 777 uploads storage/tmp
```

### 7. Isi data contoh (opsional, sangat disarankan)

```bash
/Applications/XAMPP/xamppfiles/bin/php database/dummy_seed.php
```

Seeder ini mengisi **11 perizinan** pada **3 tanggal acara** (14, 21, 28 November 2026)
beserta **13 file bukti** contoh yang realistis, dan memastikan akun admin tersedia.

---

## Menjalankan Aplikasi

Buka browser:

```
http://localhost/projekPeli/
```

Halaman root akan otomatis mengarahkan ke dashboard (jika sudah login) atau
ke halaman login.

---

## Akun Default

| Username | Password |
|---|---|
| `admin` | `admin123` |

Akun dibuat otomatis saat tabel `admin` kosong, atau oleh `database/dummy_seed.php`.

> **Penting:** ganti password default sebelum dipakai di lingkungan nyata.
> Buat hash baru dengan:
> ```bash
> /Applications/XAMPP/xamppfiles/bin/php -r "echo password_hash('passwordBaru', PASSWORD_BCRYPT), PHP_EOL;"
> ```
> lalu perbarui kolom `password` pada tabel `admin`.

---

## Struktur Folder

```
projekPeli/
├── index.php                  # Pintu masuk: redirect ke dashboard / login
├── composer.json              # Dependensi PHP (dompdf/dompdf)
├── composer.lock
├── composer.phar              # Composer lokal
├── config/
│   ├── config.php             # Konstanta aplikasi, DB, upload, TMP_DIR
│   └── database.php           # Singleton koneksi PDO
├── includes/
│   ├── auth.php               # Sesi, login guard, CSRF, rate limiting
│   ├── helpers.php            # Escaping, format tanggal/ukuran, URL
│   ├── icons.php              # Set ikon SVG inline
│   ├── upload_helper.php      # Validasi & penyimpanan file bukti
│   ├── perizinan_repo.php     # Seluruh query data (CRUD, cari, rekap)
│   ├── header.php             # Shell: <head>, sidebar, topbar
│   └── footer.php             # Penutup shell, toast, modal
├── pages/
│   ├── login.php / logout.php
│   ├── dashboard.php          # Daftar folder per tanggal acara
│   ├── folder.php             # Detail isi satu folder
│   ├── perizinan_form.php     # Form tambah/edit + dropzone
│   ├── perizinan_simpan.php   # Proses validasi & simpan (POST)
│   ├── perizinan_hapus.php    # Proses hapus + pembersihan file (POST)
│   ├── cari.php               # Pencarian & filter multi-kriteria
│   ├── rekap.php              # Statistik & rekapitulasi
│   ├── bukti.php              # Streaming file terautentikasi
│   ├── export_pdf.php         # Router ekspor PDF
│   ├── pdf_folder.php         # Template HTML PDF per folder
│   └── pdf_rekap.php          # Template HTML PDF rekapitulasi
├── assets/
│   ├── css/app.css            # Design system lengkap
│   └── js/app.js              # Toast, modal, dropzone, sidebar mobile
├── database/
│   ├── schema.sql             # DDL tabel admin, perizinan, bukti_dokumen
│   └── dummy_seed.php         # Seeder data contoh
├── tests/                     # 9 suite pengujian + master runner
├── uploads/                   # File bukti (dilindungi .htaccess)
├── storage/tmp/               # Scratch DomPDF (dilindungi .htaccess)
└── docs/                      # Dokumen desain & rencana implementasi
```

### Tabel database

| Tabel | Kegunaan |
|---|---|
| `admin` | Akun pengelola (username, password ter-hash bcrypt) |
| `perizinan` | Data izin: nama, NIM, tanggal izin, tanggal acara, alasan |
| `bukti_dokumen` | Metadata file bukti, relasi ke `perizinan` (CASCADE) |

---

## Panduan Penggunaan

### Alur kerja tipikal

1. **Login** dengan akun admin.
2. **Tambah Perizinan** — isi data mahasiswa, pilih tanggal acara, lampirkan bukti.
3. **Dashboard** — folder baru otomatis muncul sesuai tanggal acara.
4. **Buka Folder** — lihat seluruh peserta izin pada acara tersebut.
5. **Cari Data** — temukan riwayat izin seorang mahasiswa lintas acara.
6. **Rekap** — pantau tren dan ekspor laporan PDF.

### Tanggal acara
Tanggal acara berfungsi sebagai **kunci pengelompokan**. Dua mahasiswa dengan tanggal
acara sama otomatis masuk ke folder yang sama. Format input selalu `YYYY-MM-DD`
lewat date picker; tampilan dikonversi ke format Indonesia (mis. *Sabtu, 14 November 2026*).

### Pratinjau bukti
Klik chip **"N file"** pada kolom Bukti untuk membuka modal berisi daftar dokumen.
Gambar dan PDF ditampilkan inline; format lain tersedia sebagai unduhan.

---

## Pengujian Otomatis

Jalankan seluruh rangkaian tes dengan satu perintah:

```bash
/Applications/XAMPP/xamppfiles/bin/php tests/run_all_tests.php
```

Runner akan **mengosongkan tabel terlebih dahulu** agar hitungan agregat akurat,
menjalankan 9 suite, lalu **mengisi ulang data demo** secara otomatis di akhir.

| Suite | Cakupan |
|---|---|
| `test_db.php` | Koneksi PDO, keberadaan tabel, charset |
| `test_auth.php` | Login, hash password, CSRF, rate limiting |
| `test_shell.php` | Markup shell, aset CSS/JS, komponen |
| `test_storage.php` | Validasi upload, `.htaccess`, streaming `bukti.php` |
| `test_crud.php` | Siklus create/update/delete, transaksi, deferred delete |
| `test_dashboard.php` | Agregasi folder, urutan sort, detail folder |
| `test_search.php` | Pencarian teks, filter tanggal, kombinasi AND |
| `test_rekap.php` | Metrik, frekuensi mahasiswa, persentase grafik |
| `test_pdf.php` | Template PDF, signature `%PDF-`, direktori scratch |

Menjalankan satu suite saja:

```bash
/Applications/XAMPP/xamppfiles/bin/php tests/test_rekap.php
```

> **Catatan:** tes berjalan langsung ke database yang sama. Jangan jalankan saat
> aplikasi sedang dipakai untuk mengisi data sungguhan — tes akan mengosongkan tabel
> `perizinan` dan `bukti_dokumen`.

---

## Keamanan

| Aspek | Implementasi |
|---|---|
| **Autentikasi** | Setiap halaman memanggil `require_login()` sebelum render |
| **Password** | `password_hash()` bcrypt, diverifikasi `password_verify()` |
| **CSRF** | Token per sesi; semua POST memverifikasi `csrf_field()` |
| **Rate limiting** | Percobaan login dibatasi per sesi dengan jeda bertingkat |
| **SQL injection** | 100% prepared statement dengan named placeholder |
| **XSS** | Seluruh output melewati `e()` (`htmlspecialchars` ENT_QUOTES) |
| **Upload** | Validasi ekstensi + MIME asli, batas 5 MB, nama file di-hash |
| **Akses file langsung** | `uploads/.htaccess` menolak akses HTTP; file hanya lewat `pages/bukti.php` |
| **Otorisasi file** | `bukti.php` memvalidasi sesi sebelum streaming |
| **Header respons** | `X-Content-Type-Options: nosniff`, `Cache-Control: private` |

---

## Pencadangan & Pemulihan

Data aplikasi terdiri dari **dua bagian** yang harus dicadangkan bersamaan.

### 1. Database

```bash
/Applications/XAMPP/xamppfiles/bin/mysqldump -u root \
  db_perizinan_kaderisasi > backup_db_$(date +%Y%m%d).sql
```

Pemulihan:

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root db_perizinan_kaderisasi < backup_db_20261125.sql
```

### 2. Folder uploads

```bash
tar -czf backup_uploads_$(date +%Y%m%d).tar.gz \
  /Applications/XAMPP/xamppfiles/htdocs/projekPeli/uploads
```

Pemulihan:

```bash
tar -xzf backup_uploads_20261125.tar.gz -C /
```

### 3. Cadangkan keduanya sekaligus

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/projekPeli
tar -czf backup_siperi_$(date +%Y%m%d).tar.gz \
  --exclude=vendor --exclude=storage/tmp \
  config includes pages assets database uploads index.php composer.json composer.lock
```

> **Penting:** kolom `path_file` pada `bukti_dokumen` merujuk ke nama file di
> `uploads/`. Jika database dipulihkan tanpa folder `uploads/` (atau sebaliknya),
> pratinjau bukti akan rusak. Selalu cadangkan keduanya dalam satu paket.

---

## Pemecahan Masalah

| Gejala | Penyebab & Solusi |
|---|---|
| Halaman putih / error 500 saat export PDF | Folder `storage/tmp` tidak writable → `chmod -R 777 storage/tmp` |
| `Koneksi database gagal` | MySQL belum jalan, atau kredensial di `config/config.php` salah |
| Upload gagal "Gagal menyimpan file ke server" | Folder `uploads/` tidak writable oleh user Apache → `chmod -R 777 uploads` |
| `Class "Dompdf\Dompdf" not found` | Dependensi belum dipasang → `php composer.phar install` |
| Bukti tidak bisa dibuka | File fisik hilang dari `uploads/` → pulihkan dari cadangan |
| Login selalu gagal | Tabel `admin` kosong atau password bukan hash bcrypt → jalankan `database/dummy_seed.php` |
| CSS/JS tidak termuat | `BASE_URL` tidak cocok dengan nama folder di `htdocs` |
| Sesi hilang terus-menerus | Folder temp PHP tidak writable (lihat log Apache) |

Log berguna saat menelusuri masalah:

```bash
tail -30 /Applications/XAMPP/xamppfiles/logs/php_error_log
tail -30 /Applications/XAMPP/xamppfiles/logs/error_log
```

---

## Lisensi & Kredit

Proyek akademik untuk mata kuliah Pemrograman Web — Program Studi Informatika.
Dibangun dengan PHP native, MySQL, dan DomPDF (LGPL-2.1).
