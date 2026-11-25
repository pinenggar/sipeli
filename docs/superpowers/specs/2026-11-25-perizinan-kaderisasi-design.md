# Design — Aplikasi Pendataan Perizinan Kaderisasi Informatika

**Tanggal:** 25 November 2026
**Status:** Disetujui (menunggu implementasi)
**Sumber:** `prd_aplikasi_pendataan_perizinan_kaderisasi_informatika.md`

---

## 1. Intent & Kenapa

Admin (satu orang, pemakaian mingguan) perlu menjawab satu pertanyaan dengan cepat: *"siapa saja yang izin di tanggal acara X, dan buktinya di mana?"* Sekarang pencatatan terpencar, sehingga rekap dan pencarian riwayat izin seorang mahasiswa lambat.

Aplikasi ini adalah satu tempat untuk mencatat izin, mengelompokkannya per tanggal acara, dan mencetak laporan PDF. Prioritas: **input cepat, tampilan rapi, UI tanpa kerumitan.**

## 2. Goals

- Input izin dengan multi-upload bukti, validasi server-side (ekstensi, MIME, 5MB/file).
- Dashboard berupa kartu/folder per tanggal acara, bisa diurutkan ASC/DESC (default terbaru).
- Detail folder: tabel lengkap + aksi edit/hapus + export PDF.
- Edit data termasuk tambah/hapus file bukti; hapus data ikut menghapus file fisik.
- Pencarian global (nama, NIM, alasan, tanggal izin, tanggal acara) dan filter tanggal acara.
- Halaman rekap statistik + export PDF.
- Antarmuka rapi dan menarik, minim klik, tanpa elemen UI yang tidak perlu.

## 3. Non-Goals

- Multi-user/multi-role, approval workflow, notifikasi, cloud storage, aplikasi mobile.
- Registrasi akun lewat web (admin dibuat via seeder SQL).
- Melampirkan isi file bukti ke dalam PDF laporan.

## 4. Anti-Goals (dianggap gagal walau teknis jalan)

- UI penuh menu/opsi yang membuat input satu izin butuh banyak klik.
- Tampilan generik tanpa hierarki visual (semua serba sama besar/warna).
- Data tidak bisa ditemukan kembali setelah beberapa minggu.

## 5. Constraints

- PHP 8.2 native (tanpa framework), MySQL/MariaDB, XAMPP, Apache `AllowOverride All` (`.htaccess` aktif).
- DomPDF via Composer (composer.phar lokal di proyek; Composer belum terpasang di mesin).
- DomPDF tidak mendukung CSS modern → template PDF pakai CSS sendiri, bukan Bootstrap.
- Jalan di `http://localhost/projekPeli/`.

## 6. Approaches (yang dipertimbangkan)

| Pendekatan | Trade-off | Keputusan |
|---|---|---|
| A. Bootstrap 5 polos, semua halaman terpisah | Cepat, tapi terasa generik; PRD default | Ditolak — bertentangan dengan permintaan "rapi & menarik" |
| B. **PHP native + design system custom (CSS sendiri, sidebar, kartu, modal), partial `includes/`** | Lebih banyak CSS ditulis sendiri, tapi kontrol penuh atas tampilan dan tetap ringan | **DIPILIH** |
| C. Framework (Laravel/CodeIgniter) | Fitur siap pakai, tapi berat, butuh Composer penuh, bertentangan dengan NFR "PHP native ringan" | Ditolak |

**Alasan B:** permintaan utama user adalah tampilan yang rapi dan menarik; dengan CSS custom kita bisa membuat UI yang konsisten dan tidak "template Bootstrap", sambil tetap memenuhi NFR PHP native ringan. Tetap memakai satu file CSS eksternal + vanilla JS kecil (tanpa dependency frontend).

## 7. Keputusan yang Diambil

### 7.1 Stack & Struktur
- PHP 8.2 native, PDO prepared statements, sesi PHP standar.
- DomPDF (`dompdf/dompdf`) untuk PDF.
- Bootstrap **tidak** dipakai; diganti CSS custom (`assets/css/app.css`).
- Font: system font stack (tanpa CDN, tetap jalan offline di XAMPP).
- Ikon: inline SVG (tanpa CDN).
- Struktur folder:

```
projekPeli/
├── index.php               # entry: redirect ke dashboard/login
├── config/
│   ├── config.php          # konstanta app, path, batas upload
│   └── database.php        # koneksi PDO (singleton)
├── includes/
│   ├── auth.php            # require_login(), csrf_token(), verify_csrf()
│   ├── helpers.php         # e(), redirect(), flash(), format_tanggal(), format_ukuran()
│   ├── header.php          # <head> + sidebar + topbar
│   └── footer.php
├── pages/
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php       # kartu folder per tanggal acara
│   ├── folder.php          # detail per tanggal acara (?tanggal=YYYY-MM-DD)
│   ├── perizinan_form.php  # tambah & edit (mode via ?id=)
│   ├── perizinan_simpan.php# proses POST create/update
│   ├── perizinan_hapus.php # POST hapus
│   ├── file_hapus.php      # POST hapus 1 file bukti (dari form edit)
│   ├── bukti.php           # stream file (inline/attachment), dilindungi sesi
│   ├── cari.php            # pencarian & filter
│   ├── rekap.php
│   ├── pdf_folder.php
│   └── pdf_rekap.php
├── assets/css/app.css
├── assets/js/app.js        # modal konfirmasi, drag&drop zone, preview file terpilih, sidebar mobile
├── uploads/.htaccess       # Deny from all
├── vendor/                 # DomPDF (composer)
├── database/schema.sql     # tabel + seeder admin
└── docs/superpowers/specs/…
```

- Setiap halaman di `pages/` memanggil `includes/header.php` & `footer.php`; akses langsung ke `pages/` aman karena header memanggil `require_login()`.
- Routing sederhana tanpa framework: link langsung ke file (`pages/dashboard.php`).

### 7.2 Database
Sesuai PRD §7, dengan tambahan kecil:
- `admin` (id, username UNIQUE, password bcrypt, created_at).
- `perizinan` (id, nama, nim INDEX, tanggal_izin, tanggal_acara INDEX, alasan, created_at, updated_at).
- `bukti_dokumen` (id, perizinan_id FK ON DELETE CASCADE, nama_file, path_file, ukuran, tipe, uploaded_at).
- Nama database: `db_perizinan_kaderisasi`. Charset `utf8mb4`.
- Seeder: `admin` / `admin123` (hash bcrypt di-generate saat setup).

### 7.3 Keamanan
- Semua halaman internal: `require_login()`; redirect ke login dengan `?next=`.
- CSRF token per sesi untuk **semua** POST (form tambah/edit/hapus/hapus file/login).
- Password `password_hash()` / `password_verify()`.
- Upload: whitelist ekstensi + `finfo` MIME check, batas 5MB/file, nama file di-rename `bin2hex(random_bytes(8)) + ext`, disimpan di `uploads/`.
- `uploads/` diproteksi `.htaccess` (`Require all denied`); file diakses lewat `pages/bukti.php` yang cek sesi → bisa `?preview=1` untuk inline.
- Semua output di-escape `htmlspecialchars` via helper `e()`.
- Login: `session_regenerate_id(true)` saat sukses, rate-limit sederhana (delay + counter di session) untuk mencegah brute force.

### 7.4 Desain UI (arah visual)
- **Layout:** sidebar kiri gelap (navy `#0f172a`-ish) dengan logo + 4 menu: Dashboard, Tambah Perizinan, Cari Data, Rekap. Topbar tipis berisi judul halaman, tombol aksi utama, dan avatar admin + logout.
- **Dashboard:** grid kartu folder. Setiap kartu = tanggal acara (format "Senin, 25 Nov 2026"), badge jumlah mahasiswa, 3 nama pertama + "…dan N orang lainnya", tombol "Buka folder" + ikon export PDF. Kartu punya aksen warna berbeda per tanggal (palet deterministik dari tanggal), hover terangkat.
- **Toolbar dashboard:** toggle urutan (Terbaru/Terlama) sebagai segmented control, plus kotak pencarian cepat.
- **Detail folder:** header folder (tanggal besar + jumlah), tabel zebra lembut, kolom bukti menampilkan chip "3 file" yang membuka modal preview/unduh, aksi Edit/Hapus sebagai ikon tombol.
- **Form:** dua kolom di layar lebar (kiri: data mahasiswa, kanan: alasan + dropzone upload). Dropzone drag & drop dengan preview nama file + ukuran, bisa hapus file sebelum simpan. Di mode edit, file lama tampil dengan tombol hapus per file.
- **Cari:** satu search bar besar + filter tanggal acara + rentang tanggal izin, hasil tabel dengan highlight kata kunci.
- **Rekap:** kartu statistik (total izin, jumlah tanggal acara, rata-rata per acara, mahasiswa paling sering izin), bar chart sederhana CSS per tanggal acara, tabel top 10 mahasiswa.
- **Konfirmasi hapus:** modal custom (bukan `confirm()`), menyebut nama mahasiswa.
- **Flash message:** toast di kanan atas, auto-dismiss.
- **Responsif:** sidebar jadi drawer di < 992px; tabel scroll horizontal.
- **Aksesibilitas:** kontras cukup, focus ring terlihat, semua ikon punya label.

### 7.5 Perilaku Detail
- `tanggal_acara` menjadi kunci folder. Tanggal tanpa data tidak muncul sebagai folder.
- Sort dashboard: `?sort=desc|asc` pada query tanggal acara (default `desc`).
- Form: validasi server-side + pesan error per field; isi form tidak hilang saat error (kecuali file).
- Edit: file lama dipertahankan; file baru ditambahkan; hapus file dilakukan via tombol (submit form dengan `hapus_file[]`), dieksekusi setelah validasi lolos.
- Hapus perizinan: hapus row + semua file fisik; jika file hilang di disk, tetap lanjut tanpa error.
- Export PDF folder: parameter tanggal; judul "Daftar Perizinan — <tanggal acara>"; kolom No, Nama, NIM, Tanggal Izin, Alasan, Status Bukti.
- Export PDF rekap: ringkasan statistik + tabel semua data + tabel per tanggal acara.
- PDF memakai header kop sederhana (judul aplikasi + garis), footer nomor halaman.

### 7.6 Default yang Dipilih Builder
- Admin default: `admin` / `admin123` (ditampilkan di README; disarankan ganti).
- Nama aplikasi: **SIPERI** — Sistem Pendataan Perizinan Kaderisasi (dengan subtitle "Informatika").
- Tidak ada pagination; data mingguan diasumsikan < 500 baris. Pencarian memakai `LIKE`.
- Preview bukti: gambar & PDF tampil inline; doc/docx hanya unduh.
- Audit log, backup 1-klik, filter angkatan: tidak dibuat sekarang (future improvements).

## 8. Yang Diserahkan ke Builder
- Detail microcopy, warna aksen tiap tanggal, dan tata letak persis mengikuti arah §7.4.
- Nama helper/fungsi internal dan cara memecah CSS.
- Isi teks kop PDF.
