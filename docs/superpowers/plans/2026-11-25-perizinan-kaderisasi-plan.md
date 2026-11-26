# Aplikasi Pendataan Perizinan Kaderisasi (SIPELI) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun aplikasi web PHP Native + MariaDB/MySQL (XAMPP) bernama SIPELI untuk mencatat perizinan kaderisasi Informatika berbasis folder per tanggal acara, multi-upload bukti (≤5MB), pencarian/filter, rekap statistik, dan export PDF, dengan antarmuka kustom yang rapi, bersih, dan modern.

**Architecture:** PHP 8.2 native dengan arsitektur modular (`config/`, `includes/`, `pages/`, `assets/`, `uploads/`). Sesi dilindungi CSRF token di setiap POST, file bukti tersimpan di direktori lokal berproteksi `.htaccess` dan disajikan lewat streaming script terlindungi auth. Tampilan menggunakan CSS custom tanpa framework frontend agar ringan dan berdesain modern (navy sidebar, kartu folder, micro-interactions, responsive). PDF digenerate menggunakan DomPDF via autoload Composer lokal.

**Tech Stack:** PHP 8.2.4 (CLI & Apache), MariaDB 10.4, PDO MySQL, DomPDF, HTML5/CSS3/Vanilla JS, Git.

**Spec:** `docs/superpowers/specs/2026-11-25-perizinan-kaderisasi-design.md`

## Global Constraints

- Platform: macOS / XAMPP lokal (`/Applications/XAMPP/xamppfiles/htdocs/projekPeli`), URL `http://localhost/projekPeli/`.
- PHP Native terstruktur tanpa framework, PDO prepared statements untuk semua SQL queries.
- Database: `db_perizinan_kaderisasi`, charset `utf8mb4`.
- Autentikasi: Single admin login dengan session dan `password_hash()` bcrypt, default user `admin` / `admin123`.
- Keamanan: Proteksi CSRF di seluruh form POST, sanitasi output dengan `htmlspecialchars` via `e()`, proteksi direct file access pada `uploads/`.
- File Upload: Validasi ekstensi whitelist (`jpg`, `jpeg`, `png`, `doc`, `docx`, `pdf`), validasi `finfo` MIME type, limit 5MB per file, rename dengan `random_bytes`.
- Validasi data: Minimal 1 file bukti harus tetap ada (saat create wajib upload min 1; saat edit tidak boleh menghapus semua bukti tanpa upload pengganti).
- NIM dan tanggal acara tidak dikunci unik (mahasiswa yang sama bisa izin di tanggal berbeda; namun dicegah duplikasi nama+nim di tanggal acara yang sama).
- PDF: DomPDF menggunakan template CSS inline khusus PDF (bukan CSS web), format tabel rapi dengan kop dokumen.

## Review Focus

- Multi-file upload dengan total ukuran melebihi `post_max_size`: tangani gracefully dan berikan pesan error informatif ketimbang halaman blank.
- Penghapusan bukti fisik saat edit & hapus perizinan: pastikan file fisik terhapus dari `uploads/` tanpa crash bila file hilang dari disk.
- Akses langsung file upload via URL: pastikan `.htaccess` menolak akses langsung dan file hanya bisa diakses via `pages/bukti.php` dengan sesi login aktif.
- Matching tanggal pada pencarian: query LIKE mendukung format ISO `YYYY-MM-DD` maupun nama bulan Indonesia.
- Sesi kedaluwarsa saat submit form: redirect ke login dengan aman tanpa unhandled warning.

---

### Task 1: Database Setup, Connection Singleton & Schema Migration

**Files:**
- Create: `config/config.php`
- Create: `config/database.php`
- Create: `database/schema.sql`
- Create: `tests/test_db.php`

**Interfaces:**
- Produces: `Database::getInstance()->getConnection(): PDO`
- Produces: Konfigurasi konstanta `APP_NAME`, `BASE_URL`, `DB_*`, `UPLOAD_DIR`, `MAX_FILE_SIZE`, `ALLOWED_EXTENSIONS`

- [ ] **Step 1: Write database schema and seed script**
Buat `database/schema.sql` berisi tabel `admin`, `perizinan`, `bukti_dokumen` beserta indeks dan foreign key `ON DELETE CASCADE`. Tambahkan seed admin `admin` dengan password hash bcrypt `admin123`.

- [ ] **Step 2: Create config & PDO connection class**
Buat `config/config.php` (konstanta path & DB credentials) dan `config/database.php` (class singleton `Database` yang mengembalikan `PDO` dengan mode `ERRMODE_EXCEPTION` dan `FETCH_ASSOC`).

- [ ] **Step 3: Write test script to verify DB creation and connection**
Buat `tests/test_db.php` yang mengeksekusi pembuatan database `db_perizinan_kaderisasi`, mengimpor `schema.sql`, dan melakukan query `SELECT username FROM admin`.

- [ ] **Step 4: Run test to verify DB setup**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_db.php`
Expected: Output `PASS: Database connected, admin table verified.`

- [ ] **Step 5: Commit**
```bash
git add config/ database/ tests/test_db.php
git commit -m "feat: setup database schema, config, and PDO connection singleton"
```

---

### Task 2: Core Helpers & Authentication System (Login/Logout/CSRF/Auth Guard)

**Files:**
- Create: `includes/helpers.php`
- Create: `includes/auth.php`
- Create: `pages/login.php`
- Create: `pages/logout.php`
- Create: `index.php`
- Create: `tests/test_auth.php`

**Interfaces:**
- Consumes: `Database::getInstance()->getConnection()`
- Produces: `e(string $str): string`
- Produces: `redirect(string $url): void`
- Produces: `flash(string $key, ?string $msg = null): ?string`
- Produces: `format_tanggal_id(string $date, bool $with_day = true): string`
- Produces: `format_ukuran(int $bytes): string`
- Produces: `start_app_session(): void`
- Produces: `require_login(): void`
- Produces: `is_logged_in(): bool`
- Produces: `csrf_token(): string`
- Produces: `verify_csrf(?string $token): bool`

- [ ] **Step 1: Implement helpers and auth functions**
Buat `includes/helpers.php` (escaping, flash message, redirect, formatting tanggal Indonesia tanpa dependensi `intl`, format byte). Buat `includes/auth.php` (session handler aman, `csrf_token`, `verify_csrf`, `require_login`, `attempt_login`, `logout_user`).

- [ ] **Step 2: Create login, logout, and entry index.php**
Buat `pages/login.php` dengan form login terproteksi CSRF dan penanganan rate-limiting sederhana. Buat `pages/logout.php` yang membersihkan sesi dan redirect ke login. Buat `index.php` yang me-redirect pengguna ke `pages/dashboard.php` (atau `pages/login.php`).

- [ ] **Step 3: Write unit test for helpers and auth**
Buat `tests/test_auth.php` untuk menguji escaping XSS, formatting tanggal (misal `2026-11-25` menjadi `Rabu, 25 November 2026`), validasi token CSRF, dan autentikasi admin (`admin` / `admin123` valid vs password salah).

- [ ] **Step 4: Run test to verify helpers and auth**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_auth.php`
Expected: PASS untuk semua assert helper dan auth.

- [ ] **Step 5: Commit**
```bash
git add includes/ pages/login.php pages/logout.php index.php tests/test_auth.php
git commit -m "feat: add helpers, auth guard, csrf protection, and login/logout handlers"
```

---

### Task 3: Design System (CSS + JS) & Application Shell (Header/Sidebar/Footer)

**Files:**
- Create: `assets/css/app.css`
- Create: `assets/js/app.js`
- Create: `includes/header.php`
- Create: `includes/footer.php`
- Create: `tests/test_shell.php`

**Interfaces:**
- Consumes: `includes/auth.php`, `includes/helpers.php`
- Produces: Layout standar aplikasi (`header.php` dan `footer.php`) dengan sidebar interaktif, avatar profil, breadcrumb/page title, flash alert container, dan modal konfirmasi reusable.

- [ ] **Step 1: Write CSS design system in `assets/css/app.css`**
Tulis CSS murni yang modern dan rapi:
- CSS variables untuk warna (Navy slate `#0f172a`, primary indigo `#4f46e5`, background neutral `#f8fafc`, surface `#ffffff`, border `#e2e8f0`).
- Sidebar navigasi dengan ikon SVG dan link aktif.
- Grid kartu folder responsif dengan aksen warna dinamis, hover lift effect, counter badge.
- Styling tabel bersih dengan zebra stripe lembut, action buttons, dan file badges.
- Toast container di kanan atas untuk pesan flash.
- Reusable modal backdrop & dialog untuk konfirmasi hapus dan preview file.
- Layout responsif untuk mobile drawer.

- [ ] **Step 2: Write JS interactivity in `assets/js/app.js`**
Tulis vanilla JS:
- Auto dismiss toast flash message setelah 4 detik.
- Inisialisasi modal konfirmasi hapus kustom (menampilkan nama mahasiswa sebelum submit form hapus).
- File upload dropzone preview: menampilkan daftar nama file terpilih beserta ukurannya dan opsi hapus sebelum upload.
- Toggle sidebar untuk tampilan layar kecil.

- [ ] **Step 3: Create `includes/header.php` and `includes/footer.php`**
Bangun header dan footer yang memuat SVG inline, navigasi menu (Dashboard, Tambah Perizinan, Cari, Rekap), topbar status user login, dan flash notification reader.

- [ ] **Step 4: Verify layout rendering with CLI test**
Buat `tests/test_shell.php` yang menguji output render header/footer dengan sesi mock.
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_shell.php`
Expected: PASS, header dan footer menghasilkan struktur HTML valid dengan link navigasi.

- [ ] **Step 5: Commit**
```bash
git add assets/ includes/header.php includes/footer.php tests/test_shell.php
git commit -m "feat: implement custom design system, interactive UI shell, and modals"
```

---

### Task 4: Secure File Storage & Streaming Endpoint (`uploads/` & `pages/bukti.php`)

**Files:**
- Create: `uploads/.htaccess`
- Create: `uploads/index.html`
- Create: `pages/bukti.php`
- Create: `tests/test_storage.php`

**Interfaces:**
- Consumes: `Database`, `require_login()`
- Produces: `uploads/` folder terlindungi direct access.
- Produces: `pages/bukti.php?id={bukti_id}&preview=1` (stream inline gambar/pdf atau download docx dengan otorisasi login dan MIME headers yang benar).

- [ ] **Step 1: Configure upload directory protection**
Buat `uploads/.htaccess` berisi `Require all denied` (dan fallback Apache 2.2 `Deny from all`). Buat `uploads/index.html` kosong untuk mencegah directory listing jika override mati.

- [ ] **Step 2: Create `pages/bukti.php` streaming endpoint**
Implementasikan streaming file yang:
1. Memvalidasi sesi login admin via `require_login()`.
2. Mengambil detail file dari database berdasarkan `id`.
3. Memastikan file fisik ada di `UPLOAD_DIR`.
4. Mengirim header MIME type yang tepat (`Content-Type`, `Content-Length`, `Content-Disposition: inline` jika preview atau `attachment` jika download).
5. Membaca file dengan aman tanpa mengekspos direktori server.

- [ ] **Step 3: Write test for upload validation & streaming security**
Buat `tests/test_storage.php` untuk menguji: validasi file extension whitelist (`.php` ditolak, `.png`/`.pdf` diterima), pemeriksaan fileinfo MIME type, serta verifikasi bahwa file di `uploads/` tidak dapat diakses tanpa login.

- [ ] **Step 4: Run test to verify storage security**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_storage.php`
Expected: PASS untuk validasi upload dan otentikasi streaming.

- [ ] **Step 5: Commit**
```bash
git add uploads/ pages/bukti.php tests/test_storage.php
git commit -m "feat: add secure file storage, .htaccess protection, and streaming endpoint"
```

---

### Task 5: Perizinan CRUD (Create, Edit with Deferred File Deletion, Delete)

**Files:**
- Create: `pages/perizinan_form.php`
- Create: `pages/perizinan_simpan.php`
- Create: `pages/perizinan_hapus.php`
- Create: `tests/test_crud.php`

**Interfaces:**
- Consumes: `Database`, `auth.php`, `helpers.php`, `config.php`
- Produces: Form tambah/edit perizinan dengan upload multi-file dan hapus file individual saat edit.
- Produces: Simpan data (INSERT/UPDATE), upload file ke disk, dan hapus file fisik saat row/bukti dihapus.

- [ ] **Step 1: Build `pages/perizinan_form.php`**
Implementasikan antarmuka form responsif (dua kolom):
- Kolom kiri: Nama Mahasiswa, NIM, Tanggal Izin, Tanggal Acara.
- Kolom kanan: Alasan Izin (textarea), Dropzone Upload Bukti Dokumen (multiple, max 5MB/file, format `jpg,jpeg,png,doc,docx,pdf`).
- Mode edit: Tampilkan daftar file bukti yang sudah tersimpan dengan tombol centang "Hapus file ini", serta dropzone untuk menambah file baru.

- [ ] **Step 2: Build `pages/perizinan_simpan.php`**
Tangani proses simpan:
1. Verifikasi CSRF token.
2. Validasi input: Nama, NIM, Tanggal Izin, Tanggal Acara, Alasan wajib diisi.
3. Deteksi duplikasi: Tolak jika mahasiswa dengan NIM sama sudah memiliki izin di `tanggal_acara` yang sama (kecuali saat edit record miliknya sendiri).
4. Validasi file:
   - Create: Wajib melampirkan minimal 1 file bukti valid.
   - Edit: Total file lama (yang tidak ditandai hapus) + file baru harus minimal 1.
   - Periksa ukuran ≤5MB per file dan MIME type/ekstensi.
5. Transaksi DB: INSERT/UPDATE ke tabel `perizinan`, simpan file baru ke `uploads/` dan INSERT ke `bukti_dokumen`, serta hapus file yang ditandai dari disk dan dari `bukti_dokumen`.
6. Set flash message sukses dan redirect ke `pages/folder.php?tanggal={tanggal_acara}` atau `pages/dashboard.php`.

- [ ] **Step 3: Build `pages/perizinan_hapus.php`**
Tangani proses hapus via POST:
1. Verifikasi CSRF token.
2. Ambil semua file bukti terkait record dari database.
3. Hapus record dari database (foreign key cascade menghapus data di tabel `bukti_dokumen`).
4. Hapus file fisik dari `uploads/` (menggunakan `@unlink` agar tidak error jika file hilang).
5. Set flash message sukses dan redirect.

- [ ] **Step 4: Write automated integration test for CRUD lifecycle**
Buat `tests/test_crud.php`:
- Create: insert record izin + 2 dummy file upload.
- Read: verify record dan relasi bukti di database.
- Edit: update alasan, tandai 1 file untuk dihapus, tambah 1 file baru. Verifikasi file terhapus dari disk dan file baru tersimpan.
- Delete: hapus record perizinan, verifikasi record hilang dari DB dan file bukti terhapus dari disk.
- Duplicate check: coba insert NIM sama pada tanggal acara yang sama dan pastikan ditolak.

- [ ] **Step 5: Run CRUD integration test**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_crud.php`
Expected: PASS pada semua tahap siklus CRUD.

- [ ] **Step 6: Commit**
```bash
git add pages/perizinan_form.php pages/perizinan_simpan.php pages/perizinan_hapus.php tests/test_crud.php
git commit -m "feat: implement perizinan CRUD with multi-upload, deferred file delete, and disk cleanup"
```

---

### Task 6: Dashboard (Folder per Tanggal Acara) & Folder Detail View

**Files:**
- Create: `pages/dashboard.php`
- Create: `pages/folder.php`
- Create: `tests/test_dashboard.php`

**Interfaces:**
- Consumes: `Database`, `auth.php`, `helpers.php`
- Produces: Dashboard kartu folder interaktif berdasarkan `tanggal_acara` dengan opsi sortir ASC/DESC.
- Produces: Halaman detail folder per tanggal acara dengan tabel perizinan lengkap, modal pratinjau bukti dokumen, dan trigger aksi.

- [ ] **Step 1: Build `pages/dashboard.php`**
Implementasikan tampilan dashboard:
- Query agregasi: `SELECT tanggal_acara, COUNT(*) as total, GROUP_CONCAT(CONCAT(nama, ' (', nim, ')') SEPARATOR ', ') as ringkasan FROM perizinan GROUP BY tanggal_acara ORDER BY tanggal_acara DESC/ASC`.
- Header: total folder acara, total mahasiswa izin, tombol "Tambah Izin", dan segmented control sortir tanggal (Terbaru / Terlama).
- Grid kartu folder: Desain kartu seperti folder arsip modern, menampilkan tanggal acara berformat lengkap, badge total mahasiswa, ringkasan nama 3 mahasiswa pertama, tombol "Buka Folder", dan tombol pintas "Export PDF".
- State kosong yang rapi jika belum ada data.

- [ ] **Step 2: Build `pages/folder.php`**
Implementasikan halaman detail folder per tanggal acara (`?tanggal=YYYY-MM-DD`):
- Header folder: Tanggal acara besar, badge total izin, tombol kembali ke dashboard, tombol "Tambah Izin pada Tanggal Ini", dan tombol "Export PDF Tanggal Ini".
- Tabel data: No, Nama Lengkap, NIM, Tanggal Izin, Alasan, Bukti Dokumen (badge jumlah file yang membuka modal list/preview file), dan Kolom Aksi (Edit, Hapus).
- Modal Pratinjau Dokumen: Klik badge file membuka modal yang mencantumkan nama file, ukuran, tombol download, dan tombol pratinjau langsung di tab baru.

- [ ] **Step 3: Write test for dashboard aggregation**
Buat `tests/test_dashboard.php` untuk memvalidasi query agregasi, sorting ASC/DESC, serta akurasi hitungan per tanggal acara.

- [ ] **Step 4: Run test to verify dashboard queries**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_dashboard.php`
Expected: PASS, agregasi tanggal dan penghitungan total akurat.

- [ ] **Step 5: Commit**
```bash
git add pages/dashboard.php pages/folder.php tests/test_dashboard.php
git commit -m "feat: implement event date folder dashboard and detailed folder view"
```

---

### Task 7: Search & Filter Page

**Files:**
- Create: `pages/cari.php`
- Create: `tests/test_search.php`

**Interfaces:**
- Consumes: `Database`, `auth.php`, `helpers.php`
- Produces: Halaman pencarian terintegrasi dengan filter tanggal acara, rentang tanggal izin, dan pencarian teks bebas (Nama, NIM, Alasan, Tanggal).

- [ ] **Step 1: Build `pages/cari.php`**
Implementasikan halaman pencarian:
- Filter bar: Input pencarian kata kunci, dropdown filter tanggal acara (diambil dari `DISTINCT tanggal_acara`), dan filter rentang tanggal pengajuan izin.
- Query fleksibel: Mencari teks pada kolom `nama`, `nim`, `alasan`, serta pencocokan tanggal (mendukung format `YYYY-MM-DD` dan format bulan Indonesia seperti "November").
- Tabel hasil pencarian dengan badge tanggal acara, tombol edit, dan tombol hapus langsung.
- Indikator hasil: "Ditemukan N data perizinan" atau state kosong informatif bila tidak ada hasil.

- [ ] **Step 2: Write test for search and filter logic**
Buat `tests/test_search.php` untuk menguji query pencarian dengan berbagai variasi kata kunci: nama parsial, NIM, kata dalam alasan, dan format tanggal.

- [ ] **Step 3: Run test to verify search logic**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_search.php`
Expected: PASS pada seluruh kombinasi query pencarian.

- [ ] **Step 4: Commit**
```bash
git add pages/cari.php tests/test_search.php
git commit -m "feat: implement unified search and multi-criteria filter page"
```

---

### Task 8: Rekapitulasi & Statistik

**Files:**
- Create: `pages/rekap.php`
- Create: `tests/test_rekap.php`

**Interfaces:**
- Consumes: `Database`, `auth.php`, `helpers.php`
- Produces: Halaman statistik perizinan dengan kartu metrik (total izin, total tanggal acara, rata-rata izin per acara), visualisasi bar sederhana per tanggal acara, tabel peringkat mahasiswa paling sering izin, dan tombol export rekap PDF.

- [ ] **Step 1: Build `pages/rekap.php`**
Implementasikan halaman rekap:
- Metrik ringkasan: Total Semua Perizinan, Total Tanggal Acara, Rata-rata Izin per Acara.
- Grafik batang CSS (tanpa library eksternal) untuk memvisualisasikan tren izin per tanggal acara.
- Tabel mahasiswa paling sering izin: No, Nama, NIM, Frekuensi Izin, Tanggal-tanggal Acara Terkait.
- Tabel perizinan lengkap dengan opsi filter periode.
- Tombol aksi utama "Export Rekap PDF".

- [ ] **Step 2: Write test for rekapitulasi calculations**
Buat `tests/test_rekap.php` untuk memvalidasi akurasi perhitungan rata-rata, agregasi frekuensi mahasiswa terbanyak, dan pengelompokan tanggal.

- [ ] **Step 3: Run test to verify rekap calculations**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_rekap.php`
Expected: PASS pada perhitungan metrik rekapitulasi.

- [ ] **Step 4: Commit**
```bash
git add pages/rekap.php tests/test_rekap.php
git commit -m "feat: implement statistics, frequency aggregation, and visual rekap page"
```

---

### Task 9: DomPDF Integration & PDF Export (Folder & Rekapitulasi)

**Files:**
- Create: `vendor/` (download composer.phar & install `dompdf/dompdf`)
- Create: `pages/pdf_folder.php`
- Create: `pages/pdf_rekap.php`
- Create: `tests/test_pdf.php`

**Interfaces:**
- Consumes: `Database`, `vendor/autoload.php`, `auth.php`, `helpers.php`
- Produces: Unduhan file PDF rapi untuk per folder tanggal acara (`Daftar-Izin-{tanggal}.pdf`) dan rekapitulasi keseluruhan (`Rekap-Perizinan-{tanggal}.pdf`).

- [ ] **Step 1: Install DomPDF via local Composer**
Unduh `composer.phar` ke direktori proyek dan jalankan `/Applications/XAMPP/xamppfiles/bin/php composer.phar require dompdf/dompdf`. Pastikan `vendor/autoload.php` terbuat.

- [ ] **Step 2: Build `pages/pdf_folder.php`**
Buat template PDF khusus untuk satu tanggal acara:
- Header resmi/kop: "SISTEM PENDATAAN PERIZINAN KADERISASI INFORMATIKA", subjudul "Laporan Perizinan Tanggal Acara: [Tanggal Indonesia]".
- Tabel data rapi dengan styling cetak CSS murni: No, Nama Mahasiswa, NIM, Tanggal Izin, Alasan, Status Bukti ("Ada (X file)" / "Tidak ada").
- Footer: waktu cetak dan penomoran halaman.

- [ ] **Step 3: Build `pages/pdf_rekap.php`**
Buat template PDF untuk rekapitulasi keseluruhan:
- Header resmi dan ringkasan metrik (Total Izin, Total Tanggal Acara).
- Tabel rekapitulasi per tanggal acara dan daftar lengkap mahasiswa izin.
- Footer dan penomoran halaman otomatis.

- [ ] **Step 4: Write test script to verify PDF generation**
Buat `tests/test_pdf.php` yang menjalankan pembuatan buffer PDF untuk folder dan rekap, lalu memeriksa signature output dimulai dengan `%PDF-`.

- [ ] **Step 5: Run test to verify PDF generation**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/test_pdf.php`
Expected: PASS, buffer PDF valid dihasilkan tanpa warning.

- [ ] **Step 6: Commit**
```bash
git add vendor/ composer.json composer.lock pages/pdf_folder.php pages/pdf_rekap.php tests/test_pdf.php
git commit -m "feat: install DomPDF and implement printable PDF exports for folder and rekap"
```

---

### Task 10: Realistic Dummy Data Seeder, End-to-End Verification & User Documentation

**Files:**
- Create: `database/dummy_seed.php`
- Create: `README.md`
- Create: `tests/run_all_tests.php`

**Interfaces:**
- Consumes: Seluruh komponen sistem
- Produces: Seed data contoh untuk 3 tanggal acara kaderisasi dengan file bukti dummy.
- Produces: Dokumentasi lengkap cara menjalankan di XAMPP, akun default, dan backup panduan.

- [ ] **Step 1: Create dummy data seeder**
Buat `database/dummy_seed.php` yang mengisi data contoh realistis:
- 3 tanggal acara kaderisasi yang berbeda (misal: Sabtu 15 Nov, Sabtu 22 Nov, Sabtu 29 Nov 2026).
- 8-12 mahasiswa dengan berbagai alasan izin (sakit, tugas kampus, duka cita).
- File dummy gambar/pdf di folder `uploads/` yang terikat ke tabel `bukti_dokumen`.

- [ ] **Step 2: Create test runner `tests/run_all_tests.php`**
Jalankan seluruh rangkaian tes otomatis (`test_db`, `test_auth`, `test_shell`, `test_storage`, `test_crud`, `test_dashboard`, `test_search`, `test_rekap`, `test_pdf`) dalam satu perintah dan laporkan hasil verifikasinya.

- [ ] **Step 3: Write comprehensive `README.md`**
Dokumentasikan aplikasi:
- Deskripsi & fitur utama.
- Cara membuka di browser (`http://localhost/projekPeli`).
- Kredensial default admin (`admin` / `admin123`).
- Struktur folder dan tips pencadangan (`uploads/` + dump database).

- [ ] **Step 4: Run full test suite and verify HTTP status**
Run: `/Applications/XAMPP/xamppfiles/bin/php tests/run_all_tests.php`
Run: `curl -s -o /dev/null -w "%{http_code}\n" http://localhost/projekPeli/`
Expected: All tests PASS, curl returns `200` atau `302` (redirect ke login).

- [ ] **Step 5: Commit**
```bash
git add database/dummy_seed.php README.md tests/run_all_tests.php
git commit -m "chore: add dummy data seeder, comprehensive documentation, and master test runner"
```
