# 📄 PRD — Aplikasi Pendataan Perizinan Kaderisasi Informatika

**Versi:** 1.0  
**Tanggal:** 25 November 2026  
**Status:** Draft Final  

---

## 1. Ringkasan Produk

Aplikasi web sederhana berbasis **PHP + MySQL (XAMPP)** untuk mencatat perizinan mahasiswa yang tidak dapat mengikuti acara kaderisasi Informatika. Aplikasi digunakan oleh **satu admin** (*single user*), dijalankan di server lokal, dan dipakai secara berkala (sekitar sekali seminggu).

Fokus aplikasi: **pencatatan cepat, pengelompokan per tanggal acara, edit data, rekap, pencarian, dan export PDF.**

---

## 2. Tujuan

- Menyediakan satu tempat terpusat untuk mencatat semua perizinan mahasiswa beserta bukti dokumennya.
- Memudahkan admin melihat daftar mahasiswa yang izin **untuk tanggal acara tertentu**.
- Memudahkan admin mengedit data bila terjadi kesalahan input.
- Menyediakan fitur rekap & pencarian cepat berdasarkan nama, NIM, tanggal, dan alasan.
- Menyediakan fitur export PDF per kelompok tanggal acara (dan/atau rekap keseluruhan).

---

## 3. Ruang Lingkup

### In Scope
- Login admin (*single user*).
- CRUD (Create, Read, Update, Delete) data perizinan.
- Upload *multiple* bukti dokumen (`jpg`, `jpeg`, `png`, `doc`, `docx`, `pdf`), maksimal 5MB per file.
- Dashboard berbasis folder/kartu per tanggal acara kaderisasi (dilengkapi fitur sortir & edit).
- Pencarian & filter data.
- Rekapitulasi data.
- Export laporan ke format PDF.

### Out of Scope
- Multi-user / multi-role.
- Approval / alur kerja persetujuan.
- Notifikasi otomatis (Email / WhatsApp).
- Integrasi *cloud storage* (Google Drive, AWS S3, dll.).
- Aplikasi mobile native (Android/iOS).

---

## 4. Pengguna

| Peran | Deskripsi | Hak Akses |
|-------|-----------|-----------|
| **Admin** | Satu-satunya pengguna sistem | Login, input data, edit, hapus, lihat dashboard, cari/filter, lihat rekap, dan export PDF |

---

## 5. Fitur Fungsional

### 5.1 Autentikasi Admin
- Halaman login menggunakan `username` dan `password`.
- Password disimpan dalam bentuk ter-hash (`bcrypt`).
- Manajemen sesi (*session*) untuk login dan logout.
- **Asumsi default:** Hanya terdapat 1 akun admin yang dibuat melalui *seeder* atau input manual di database (tidak ada halaman registrasi).

### 5.2 Input Perizinan
Form input data perizinan dengan spesifikasi field berikut:

| Field | Tipe | Wajib | Catatan |
|-------|------|-------|---------|
| Nama Mahasiswa | Text | Ya | Nama lengkap mahasiswa |
| NIM | Text / Numeric | Ya | Nomor Induk Mahasiswa (lihat bagian Asumsi) |
| Tanggal Melakukan Izin | Date | Ya | Tanggal saat admin menginput / tanggal pengajuan |
| Perizinan untuk Tanggal Berapa | Date | Ya | **Tanggal acara kaderisasi** $\rightarrow$ menjadi kunci pengelompokan folder |
| Alasan Izin | Textarea | Ya | Keterangan detail alasan tidak hadir |
| Bukti Dokumen | File (Multiple) | Ya (min. 1) | Format: `jpg`, `jpeg`, `png`, `doc`, `docx`, `pdf`; **maksimal 5MB per file** |

- Mendukung unggah **lebih dari 1 file** dalam satu kali pengajuan.
- File disimpan di direktori **server lokal** (misal: folder `uploads/`), sedangkan *path* file dicatat di database.
- Setelah data berhasil disimpan $\rightarrow$ sistem mengarahkan (*redirect*) ke dashboard dan menampilkan pesan sukses.

### 5.3 Dashboard — Folder per Tanggal Acara
- Data dikelompokkan ke dalam **folder/kartu per tanggal acara kaderisasi** (`tanggal_acara`).
- Setiap folder menampilkan informasi ringkas:
  - Tanggal acara
  - Jumlah total mahasiswa yang izin pada tanggal tersebut
  - Daftar ringkas nama + NIM mahasiswa
- Folder dapat **diurutkan** berdasarkan tanggal acara (`ASC` / `DESC`, default menampilkan tanggal terbaru di atas).
- Klik folder $\rightarrow$ membuka halaman detail berisi tabel lengkap: No, Nama, NIM, Tanggal Izin, Alasan, Bukti Dokumen (tautan unduh/pratinjau), dan Aksi (Edit/Hapus).
- Tombol **Edit** pada setiap baris $\rightarrow$ membuka form edit (field sama dengan form input; admin dapat menambah atau menghapus file bukti).
- Tombol **Export PDF** pada level folder (untuk mencetak daftar izin pada tanggal acara tersebut).

### 5.4 Edit & Hapus Data
- Admin dapat mengubah semua field data perizinan, termasuk menambah file bukti baru atau menghapus file bukti lama.
- Admin dapat menghapus data perizinan (dengan dialog konfirmasi); file fisik yang terkait di folder `uploads/` juga ikut terhapus dari server.
- **Asumsi default:** Penghapusan bersifat permanen (*hard delete*).

### 5.5 Pencarian & Filter
- Pencarian berdasarkan kata kunci pada: **Nama, NIM, Tanggal (izin maupun acara), dan Alasan**.
- Dapat dikombinasikan (misal: filter berdasarkan tanggal acara tertentu + kata kunci nama/NIM).
- Hasil pencarian ditampilkan dalam format tabel dan memiliki tombol aksi langsung (Edit/Hapus).

### 5.6 Rekapitulasi
- Menampilkan ringkasan statistik perizinan:
  - Total keseluruhan perizinan & total per tanggal acara.
  - Jumlah izin per mahasiswa (opsional: untuk memantau mahasiswa yang paling sering izin).
  - Rekap berdasarkan kategori/kata kunci alasan (opsional).
- Data rekap dapat di-export ke format PDF.

### 5.7 Export PDF
- Export **per folder tanggal acara** (berisi daftar mahasiswa yang izin pada tanggal tersebut).
- Export **rekap keseluruhan** (opsional, namun sangat disarankan tersedia).
- Format tabel di dalam PDF: `No`, `Nama`, `NIM`, `Tanggal Izin`, `Alasan`, dan `Status Bukti` (keterangan "Ada (X file)" / "Tidak ada", tanpa melampirkan isi file bukti ke dalam PDF).
- **Asumsi default:** Menggunakan library **DomPDF** (PHP) agar ringan dan mudah dijalankan di lingkungan XAMPP.

---

## 6. Alur Pengguna (*User Flow*)

1. Admin membuka aplikasi di browser $\rightarrow$ melakukan login.
2. Sistem menampilkan Dashboard berisi kumpulan folder berdasarkan tanggal acara.
3. Admin menekan tombol **"Tambah Perizinan"** $\rightarrow$ mengisi formulir $\rightarrow$ mengunggah bukti dokumen $\rightarrow$ menekan **"Simpan"**.
4. Sistem menyimpan data dan otomatis mengelompokkannya ke dalam folder sesuai tanggal acara yang dipilih.
5. Admin membuka salah satu folder $\rightarrow$ melihat detail daftar mahasiswa $\rightarrow$ dapat melakukan edit, hapus, atau **Export PDF** khusus tanggal tersebut.
6. Admin menggunakan fitur **Pencarian/Filter** apabila ingin mencari riwayat izin mahasiswa tertentu dengan cepat.
7. Admin membuka menu **Rekap** untuk melihat statistik keseluruhan dan mengunduh laporan PDF bila diperlukan.

---

## 7. Model Data (Rancangan Database)

### Tabel `admin`
| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT PK AI` | Primary Key, Auto Increment |
| `username` | `VARCHAR(50) UNIQUE` | Username login admin |
| `password` | `VARCHAR(255)` | Password terenkripsi (`bcrypt`) |
| `created_at` | `DATETIME` | Waktu pembuatan akun |

### Tabel `perizinan`
| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT PK AI` | Primary Key, Auto Increment |
| `nama` | `VARCHAR(100)` | Nama lengkap mahasiswa |
| `nim` | `VARCHAR(20)` | NIM mahasiswa (`INDEX`) |
| `tanggal_izin` | `DATE` | Tanggal pengajuan/pencatatan izin |
| `tanggal_acara` | `DATE` | Tanggal pelaksanaan acara (kunci pengelompokan folder) |
| `alasan` | `TEXT` | Keterangan alasan izin |
| `created_at` | `DATETIME` | Waktu data dibuat |
| `updated_at` | `DATETIME` | Waktu terakhir data diubah |

### Tabel `bukti_dokumen`
| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT PK AI` | Primary Key, Auto Increment |
| `perizinan_id` | `INT FK` | Foreign Key $\rightarrow$ `perizinan.id` (`ON DELETE CASCADE`) |
| `nama_file` | `VARCHAR(255)` | Nama asli file saat diunggah |
| `path_file` | `VARCHAR(255)` | Lokasi/nama file tersimpan di server lokal |
| `ukuran` | `INT` | Ukuran file dalam satuan *bytes* |
| `tipe` | `VARCHAR(50)` | Ekstensi atau MIME type file |
| `uploaded_at` | `DATETIME` | Waktu file diunggah |

**Relasi:** *One-to-Many* ($1 \text{ perizinan} \rightarrow \text{banyak bukti\_dokumen}$).

---

## 8. Non-Functional Requirements

- **Platform:** Berbasis web, berjalan secara lokal di lingkungan XAMPP (Apache + MySQL + PHP).
- **Tech Stack:** PHP Native (agar ringan dan mudah dipelihara), MySQL/MariaDB, Bootstrap 5 untuk antarmuka (UI), dan DomPDF untuk pembuatan laporan PDF.
- **Penyimpanan File:** Direktori lokal `uploads/` di dalam root proyek dengan proteksi akses langsung direktori (`.htaccess`).
- **Keamanan:**
  - Validasi ekstensi dan MIME type file di sisi server (*whitelist*: `jpg`, `jpeg`, `png`, `doc`, `docx`, `pdf`).
  - Validasi ukuran file maksimal **5MB per file** di sisi server (bukan hanya validasi HTML/JS).
  - Pengubahan nama file (*rename* menggunakan UUID atau timestamp + string acak) saat disimpan untuk mencegah bentrok nama file dan celah *path traversal*.
  - Proteksi seluruh halaman internal menggunakan pengecekan *session* login.
  - Penggunaan *Prepared Statements* (PDO atau MySQLi) untuk mencegah serangan *SQL Injection*.
  - Sanitasi output (`htmlspecialchars`) untuk mencegah *Cross-Site Scripting* (XSS).
- **Performa:** Ringan dan responsif untuk penggunaan tunggal (*single user*).
- **Backup:** Disarankan melakukan pencadangan folder `uploads/` serta *export/dump* database MySQL secara berkala setelah acara selesai (didokumentasikan dalam panduan penggunaan).

---

## 9. Asumsi Default

1. **Keunikan NIM:** NIM tidak dikunci unik di tabel `perizinan` karena satu mahasiswa dapat mengajukan izin pada beberapa tanggal acara yang berbeda.
2. **Penghapusan Data:** Menggunakan metode *hard delete* (data di database dan file di folder `uploads/` langsung dihapus permanen).
3. **Manajemen Akun:** Akun admin dibuat secara manual melalui kueri SQL atau file *seeder* awal; tidak tersedia fitur registrasi akun baru di antarmuka web.
4. **Lampiran PDF:** Fitur Export PDF hanya mencetak tabel rekapitulasi data teks tanpa menggabungkan isi file bukti dokumen ke dalam PDF.
5. **Urutan Folder:** Pengurutan default folder di dashboard adalah berdasarkan tanggal acara terbaru ke terlama (`DESC`), dengan opsi tombol untuk mengubah ke terlama ke terbaru (`ASC`).
6. **Antarmuka (UI):** Menggunakan Bootstrap 5 standar agar bersih, responsif, dan cepat dikembangkan.
7. **Arsitektur Kode:** Menggunakan PHP Native terstruktur (tanpa framework berat) agar optimal dijalankan di XAMPP lokal.

---

## 10. Kriteria Keberhasilan (*Acceptance Criteria*)

- [ ] Admin dapat melakukan login dan logout dengan aman menggunakan sesi.
- [ ] Admin dapat menambahkan data perizinan baru beserta minimal 1 file bukti (mendukung multi-file, batas 5MB/file, format `jpg`/`jpeg`/`png`/`doc`/`docx`/`pdf`).
- [ ] Dashboard berhasil mengelompokkan data ke dalam folder per tanggal acara, dapat diurutkan, dan dapat dibuka detailnya.
- [ ] Fitur edit data (termasuk tambah/hapus file bukti) dan hapus data berjalan lancar serta membersihkan file di server.
- [ ] Fitur pencarian dan filter berdasarkan nama, NIM, tanggal, dan alasan menampilkan hasil yang akurat.
- [ ] Halaman rekap menampilkan ringkasan data dengan benar dan dapat diunduh dalam format PDF.
- [ ] Fitur Export PDF pada masing-masing folder tanggal acara menghasilkan dokumen PDF yang rapi dan sesuai data.

---

## 11. Saran Pengembangan Lanjutan (*Future Improvements*)

- **Pratinjau Langsung (*In-browser Preview*):** Menampilkan gambar atau dokumen PDF secara langsung di dalam modal browser tanpa harus mengunduh file terlebih dahulu.
- **Log Aktivitas (*Audit Log*):** Mencatat riwayat kapan admin menambah, mengubah, atau menghapus data.
- **Fitur Backup Satu Klik:** Tombol di halaman pengaturan untuk mengunduh file `.sql` database dan arsip `.zip` folder `uploads/` secara bersamaan.
- **Filter Periode / Angkatan:** Pengelompokan berdasarkan tahun kepengurusan kaderisasi agar aplikasi dapat digunakan kembali pada periode berikutnya tanpa menghapus data lama.