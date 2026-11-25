<?php
/**
 * Rekapitulasi & Statistik Perizinan Kaderisasi.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';
require_once __DIR__ . '/../includes/icons.php';

require_login();

$filters = [
    'dari'   => trim((string) ($_GET['dari'] ?? '')),
    'sampai' => trim((string) ($_GET['sampai'] ?? '')),
];

$hasPeriod = $filters['dari'] !== '' || $filters['sampai'] !== '';

$metrics = perizinan_rekap_metrics($filters);
$chartData = perizinan_statistik_tanggal($filters);
$topStudents = perizinan_frekuensi_mahasiswa($filters, 10);
$rows = perizinan_rekap_rows($filters);

$pageTitle = 'Rekapitulasi & Statistik';
$activeNav = 'rekap';
$crumbs = ['Rekapitulasi' => null];

$pdfParams = [];
if ($filters['dari'] !== '') {
    $pdfParams['dari'] = $filters['dari'];
}
if ($filters['sampai'] !== '') {
    $pdfParams['sampai'] = $filters['sampai'];
}
$pdfUrl = url('pages/export_pdf.php' . (!empty($pdfParams) ? '?' . http_build_query($pdfParams) : ''));
$resetUrl = url('pages/rekap.php');

$topbarActions = '<a class="btn btn-primary" href="' . e($pdfUrl) . '">'
    . icon('download') . '<span>Export PDF</span></a>';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-main">
        <h1>Rekapitulasi &amp; Statistik</h1>
        <p class="lede">
            Gambaran lengkap perizinan kaderisasi: tren kehadiran per acara, peringkat mahasiswa
            paling sering berhalangan, serta rekapitulasi data yang siap diekspor ke format PDF.
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-secondary" href="<?= e(url('pages/dashboard.php')) ?>">
            <?= icon('folder') ?>
            <span>Arsip Folder</span>
        </a>
        <a class="btn btn-primary" href="<?= e($pdfUrl) ?>">
            <?= icon('download') ?>
            <span>Export Rekap PDF</span>
        </a>
    </div>
</div>

<!-- Filter Periode -->
<form method="get" action="<?= e(url('pages/rekap.php')) ?>" class="card" style="margin-bottom: 1.15rem;">
    <div class="card-body">
        <div style="display: flex; gap: .75rem; align-items: flex-end; flex-wrap: wrap;">
            <div class="field" style="margin-bottom: 0; min-width: 170px; flex: 1;">
                <label for="dari">Periode Tanggal Acara — Dari</label>
                <input type="date" id="dari" name="dari" value="<?= e($filters['dari']) ?>">
            </div>

            <div class="field" style="margin-bottom: 0; min-width: 170px; flex: 1;">
                <label for="sampai">Periode Tanggal Acara — Sampai</label>
                <input type="date" id="sampai" name="sampai" value="<?= e($filters['sampai']) ?>">
            </div>

            <div style="display: flex; gap: .45rem;">
                <button type="submit" class="btn btn-primary">
                    <?= icon('filter') ?>
                    <span>Terapkan</span>
                </button>
                <?php if ($hasPeriod): ?>
                    <a class="btn btn-secondary" href="<?= e($resetUrl) ?>">
                        <?= icon('close') ?>
                        <span>Reset</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<!-- Metrik Ringkasan -->
<div class="stat-grid">
    <div class="stat">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('users') ?></span>
            <span class="stat-label">Total Perizinan</span>
        </div>
        <div class="stat-value"><?= e(number_format($metrics['total_izin'], 0, ',', '.')) ?></div>
        <div class="stat-sub">Semua pengajuan izin</div>
    </div>

    <div class="stat is-teal">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('folder') ?></span>
            <span class="stat-label">Tanggal Acara</span>
        </div>
        <div class="stat-value"><?= e(number_format($metrics['total_acara'], 0, ',', '.')) ?></div>
        <div class="stat-sub">Rangkaian kaderisasi</div>
    </div>

    <div class="stat is-amber">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('trending') ?></span>
            <span class="stat-label">Rata-rata Izin</span>
        </div>
        <div class="stat-value"><?= e(number_format($metrics['rata_rata'], 1, ',', '.')) ?></div>
        <div class="stat-sub">Per tanggal acara</div>
    </div>

    <div class="stat is-rose">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('sparkle') ?></span>
            <span class="stat-label">Mahasiswa Unik</span>
        </div>
        <div class="stat-value"><?= e(number_format($metrics['total_mahasiswa'], 0, ',', '.')) ?></div>
        <div class="stat-sub">Pernah mengajukan izin</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.15rem; margin-bottom: 1.25rem;">
    <!-- Visualisasi Grafik Batang CSS -->
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Distribusi Izin per Tanggal Acara</h2>
                <p>Volume mahasiswa izin pada setiap agenda kaderisasi</p>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($chartData)): ?>
                <div class="empty" style="padding: 1.5rem 0;">
                    <div class="empty-art"><?= icon('chart') ?></div>
                    <h3>Belum ada data</h3>
                    <p>Data grafik akan tampil setelah ada perizinan tercatat.</p>
                </div>
            <?php else: ?>
                <div class="bars">
                    <?php foreach ($chartData as $c): ?>
                        <?php
                        $labelDate = format_tanggal_short($c['tanggal_acara']);
                        $linkFolder = url('pages/folder.php?tanggal=' . urlencode($c['tanggal_acara']));
                        ?>
                        <div class="bar-row">
                            <a class="bar-label" href="<?= e($linkFolder) ?>" title="Buka folder <?= e($c['tanggal_acara']) ?>">
                                <?= e($labelDate) ?>
                            </a>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: <?= e((string) $c['persen']) ?>%;"></div>
                            </div>
                            <span class="bar-val"><?= e((string) $c['total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mahasiswa Paling Sering Izin -->
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Frekuensi Mahasiswa Tertinggi</h2>
                <p>Top 10 mahasiswa dengan pengajuan izin terbanyak</p>
            </div>
        </div>
        <div class="card-body is-flush">
            <?php if (empty($topStudents)): ?>
                <div class="empty" style="padding: 1.5rem 0;">
                    <div class="empty-art"><?= icon('users') ?></div>
                    <h3>Belum ada data</h3>
                    <p>Belum ada mahasiswa yang mengajukan izin pada periode ini.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th style="width: 44px;">#</th>
                                <th>Mahasiswa</th>
                                <th>Frekuensi</th>
                                <th>Tanggal Acara Terkait</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topStudents as $rank => $mhs): ?>
                                <tr>
                                    <td class="num"><?= e((string) ($rank + 1)) ?></td>
                                    <td>
                                        <span class="cell-name"><?= e($mhs['nama']) ?></span><br>
                                        <span class="cell-nim"><?= e($mhs['nim']) ?></span>
                                    </td>
                                    <td class="tight">
                                        <span class="badge badge-brand"><?= e((string) $mhs['frekuensi']) ?> kali</span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: .3rem; flex-wrap: wrap;">
                                            <?php foreach ($mhs['tanggal_list'] as $t): ?>
                                                <a class="badge badge-date" href="<?= e(url('pages/folder.php?tanggal=' . urlencode($t))) ?>"
                                                   title="Buka folder <?= e($t) ?>">
                                                    <?= e(format_tanggal_short($t)) ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabel Lengkap Rekapitulasi -->
<div class="card">
    <div class="card-head">
        <div>
            <h2>Rekap Data Keseluruhan</h2>
            <p>
                <?= $hasPeriod ? 'Menampilkan data periode yang dipilih' : 'Semua arsip perizinan terdaftar' ?>
            </p>
        </div>
        <div class="card-head-actions">
            <span class="badge badge-neutral"><?= e(count($rows)) ?> data</span>
            <a class="btn btn-secondary btn-sm" href="<?= e($pdfUrl) ?>">
                <?= icon('download') ?>
                <span>Export PDF</span>
            </a>
        </div>
    </div>

    <?php if (empty($rows)): ?>
        <div class="card-body">
            <div class="empty">
                <div class="empty-art"><?= icon('files') ?></div>
                <h3>Tidak ada data perizinan</h3>
                <p>Tidak ditemukan data izin untuk filter periode yang dipilih.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal Acara</th>
                        <th>Nama &amp; NIM</th>
                        <th>Tanggal Izin</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $row): ?>
                        <tr>
                            <td class="num"><?= e((string) ($i + 1)) ?></td>
                            <td class="tight">
                                <a class="badge badge-date" href="<?= e(url('pages/folder.php?tanggal=' . urlencode($row['tanggal_acara']))) ?>">
                                    <?= e(format_tanggal_short($row['tanggal_acara'])) ?>
                                </a>
                            </td>
                            <td>
                                <span class="cell-name"><?= e($row['nama']) ?></span><br>
                                <span class="cell-nim"><?= e($row['nim']) ?></span>
                            </td>
                            <td class="tight"><?= e(format_tanggal_short($row['tanggal_izin'])) ?></td>
                            <td><div class="cell-alasan"><?= e($row['alasan']) ?></div></td>
                            <td class="tight">
                                <span class="badge badge-neutral"><?= e((string) $row['total_bukti']) ?> file</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
