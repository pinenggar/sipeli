<?php
/**
 * Realistic dummy data seeder for SIPELI.
 * Populates 3 event dates with 11 distinct student permits and realistic dummy evidence files.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php database/dummy_seed.php
 */

$root = dirname(__DIR__);

require_once $root . '/config/config.php';
require_once $root . '/config/database.php';
require_once $root . '/includes/helpers.php';
require_once $root . '/includes/upload_helper.php';

$pdo = Database::getInstance()->getConnection();

echo "== SIPELI Dummy Data Seeder ==\n";

// Ensure uploads folder and dummy helper files exist
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0777, true);
}

// 1x1 96-byte PNG
$pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

// Minimal valid PDF binary
$pdfContent = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000101 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n178\n%%EOF\n";

function make_dummy_file(string $ext, string $content): string
{
    $hash = bin2hex(random_bytes(8));
    $stored = date('Ymd') . '_' . $hash . '.' . $ext;
    $target = UPLOAD_DIR . '/' . $stored;
    file_put_contents($target, $content);
    @chmod($target, 0666);
    return $stored;
}

// Reset existing data
echo "Clearing existing perizinan & bukti_dokumen...\n";
$oldFiles = $pdo->query('SELECT path_file FROM bukti_dokumen')->fetchAll(PDO::FETCH_COLUMN);
foreach ($oldFiles as $f) {
    delete_stored_file($f);
}
$pdo->exec('DELETE FROM bukti_dokumen');
$pdo->exec('DELETE FROM perizinan');
$pdo->exec('ALTER TABLE perizinan AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE bukti_dokumen AUTO_INCREMENT = 1');

// Ensure default admin exists
$adminPass = password_hash('admin123', PASSWORD_BCRYPT);
$adminStmt = $pdo->prepare('INSERT INTO admin (username, password) VALUES (:u, :p)
                            ON DUPLICATE KEY UPDATE password = VALUES(password)');
$adminStmt->execute(['u' => 'admin', 'p' => $adminPass]);

// 11 realistic permits across 3 event dates
$dataset = [
    // --- Acara 1: Sabtu, 14 November 2026 (Orientasi Awal) ---
    [
        'nama'          => 'Muhammad Rizky Pratama',
        'nim'           => '2210512001',
        'tanggal_acara' => '2026-11-14',
        'tanggal_izin'  => '2026-11-10',
        'alasan'        => 'Mengikuti delegasi Lomba Karya Tulis Ilmiah Nasional (LKTIN) di Universitas Gadjah Mada Yogyakarta.',
        'bukti'         => [
            ['nama' => 'Surat_Tugas_Delegasi_UGM.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
            ['nama' => 'Foto_Undangan_Finalis.png',   'ext' => 'png', 'tipe' => 'image/png',       'content' => $pngContent],
        ],
    ],
    [
        'nama'          => 'Aulia Zahra Salsabila',
        'nim'           => '2210512015',
        'tanggal_acara' => '2026-11-14',
        'tanggal_izin'  => '2026-11-12',
        'alasan'        => 'Sakit demam berdarah (DBD) dan harus menjalani rawat inap di Rumah Sakit Siloam.',
        'bukti'         => [
            ['nama' => 'Surat_Keterangan_Rawat_Inap.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],
    [
        'nama'          => 'Bagus Dimas Wicaksono',
        'nim'           => '2210512028',
        'tanggal_acara' => '2026-11-14',
        'tanggal_izin'  => '2026-11-13',
        'alasan'        => 'Menghadiri akad nikah kakak kandung di Solo sebagai perwakilan keluarga inti.',
        'bukti'         => [
            ['nama' => 'Undangan_Pernikahan_Keluarga.png', 'ext' => 'png', 'tipe' => 'image/png', 'content' => $pngContent],
        ],
    ],
    [
        'nama'          => 'Citra Amelia Putri',
        'nim'           => '2210512034',
        'tanggal_acara' => '2026-11-14',
        'tanggal_izin'  => '2026-11-11',
        'alasan'        => 'Menjalani karantina mandiri karena radang tenggorokan akut disertai demam tinggi.',
        'bukti'         => [
            ['nama' => 'Surat_Dokter_Klinik_Kampus.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],

    // --- Acara 2: Sabtu, 21 November 2026 (Materi Kepemimpinan) ---
    [
        'nama'          => 'Muhammad Rizky Pratama',
        'nim'           => '2210512001',
        'tanggal_acara' => '2026-11-21',
        'tanggal_izin'  => '2026-11-18',
        'alasan'        => 'Presentasi final kompetisi UI/UX GEMASTIK di Semarang mewakili fakultas.',
        'bukti'         => [
            ['nama' => 'Surat_Dispensasi_Dekanat.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],
    [
        'nama'          => 'Daffa Raihan Anugrah',
        'nim'           => '2210512042',
        'tanggal_acara' => '2026-11-21',
        'tanggal_izin'  => '2026-11-19',
        'alasan'        => 'Kecelakaan lalu lintas ringan, pergelangan kaki kanan terkilir dan tidak bisa berdiri lama.',
        'bukti'         => [
            ['nama' => 'Hasil_Rontgen_Kaki.png',        'ext' => 'png', 'tipe' => 'image/png',       'content' => $pngContent],
            ['nama' => 'Surat_Istirahat_Dokter.pdf',    'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],
    [
        'nama'          => 'Eka Kurniawati',
        'nim'           => '2210512055',
        'tanggal_acara' => '2026-11-21',
        'tanggal_izin'  => '2026-11-20',
        'alasan'        => 'Duka cita atas meninggalnya nenek kandung di Surabaya, perjalanan keluarga darurat.',
        'bukti'         => [
            ['nama' => 'Surat_Kematian_Kelurahan.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],
    [
        'nama'          => 'Fajar Nugroho Saputra',
        'nim'           => '2210512061',
        'tanggal_acara' => '2026-11-21',
        'tanggal_izin'  => '2026-11-17',
        'alasan'        => 'Tugas asistensi praktikum Basis Data untuk program studi luar kampus.',
        'bukti'         => [
            ['nama' => 'SK_Asisten_Praktikum.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],

    // --- Acara 3: Sabtu, 28 November 2026 (Outbound & Malam Keakraban) ---
    [
        'nama'          => 'Muhammad Rizky Pratama',
        'nim'           => '2210512001',
        'tanggal_acara' => '2026-11-28',
        'tanggal_izin'  => '2026-11-25',
        'alasan'        => 'Penyerahan penghargaan juara 1 LKTIN tingkat nasional di Kementerian Pemuda dan Olahraga.',
        'bukti'         => [
            ['nama' => 'Surat_Undangan_Kemenpora.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],
    [
        'nama'          => 'Aulia Zahra Salsabila',
        'nim'           => '2210512015',
        'tanggal_acara' => '2026-11-28',
        'tanggal_izin'  => '2026-11-26',
        'alasan'        => 'Masa pemulihan pasca rawat inap DBD atas rekomendasi dokter spesialis penyakit dalam.',
        'bukti'         => [
            ['nama' => 'Surat_Kontrol_Dokter.pdf', 'ext' => 'pdf', 'tipe' => 'application/pdf', 'content' => $pdfContent],
        ],
    ],
    [
        'nama'          => 'Gilang Maulana Ibrahim',
        'nim'           => '2210512079',
        'tanggal_acara' => '2026-11-28',
        'tanggal_izin'  => '2026-11-27',
        'alasan'        => 'Menghadiri wisuda sarjana kakak kandung di Institut Teknologi Bandung.',
        'bukti'         => [
            ['nama' => 'Undangan_Wisuda_ITB.png', 'ext' => 'png', 'tipe' => 'image/png', 'content' => $pngContent],
        ],
    ],
];

$insPerizinan = $pdo->prepare('INSERT INTO perizinan (nama, nim, tanggal_izin, tanggal_acara, alasan)
                              VALUES (:nama, :nim, :t_izin, :t_acara, :alasan)');
$insBukti = $pdo->prepare('INSERT INTO bukti_dokumen (perizinan_id, nama_file, path_file, ukuran, tipe)
                          VALUES (:pid, :nama, :path, :ukuran, :tipe)');

$totalFiles = 0;
foreach ($dataset as $row) {
    $insPerizinan->execute([
        'nama'    => $row['nama'],
        'nim'     => $row['nim'],
        't_izin'  => $row['tanggal_izin'],
        't_acara' => $row['tanggal_acara'],
        'alasan'  => $row['alasan'],
    ]);
    $pid = (int) $pdo->lastInsertId();

    foreach ($row['bukti'] as $b) {
        $stored = make_dummy_file($b['ext'], $b['content']);
        $size = strlen($b['content']);

        $insBukti->execute([
            'pid'    => $pid,
            'nama'   => $b['nama'],
            'path'   => $stored,
            'ukuran' => $size,
            'tipe'   => $b['tipe'],
        ]);
        $totalFiles++;
    }
}

echo "Seeded " . count($dataset) . " perizinan records across 3 event dates.\n";
echo "Created {$totalFiles} realistic dummy evidence files in uploads/.\n";
echo "Admin user ready: admin / admin123\n";
echo "Done.\n";
