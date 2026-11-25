<?php
/**
 * Dashboard — event-date folders.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';
require_once __DIR__ . '/../includes/icons.php';

require_login();

$sort = strtolower((string) ($_GET['sort'] ?? 'desc'));
if (!in_array($sort, ['asc', 'desc'], true)) {
    $sort = 'desc';
}

$folders = perizinan_folders($sort);
$totals = perizinan_totals();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

$topbarActions = '<a class="btn btn-primary" href="' . e(url('pages/perizinan_form.php')) . '">'
    . icon('plus') . '<span>Tambah Izin</span></a>';

$crumbs = ['Dashboard' => null];

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-main">
        <h1>Arsip Perizinan</h1>
        <p class="lede">
            Setiap tanggal acara kaderisasi tersimpan sebagai satu folder. Buka folder untuk melihat
            daftar mahasiswa yang mengajukan izin beserta bukti dokumennya.
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-secondary" href="<?= e(url('pages/rekap.php')) ?>">
            <?= icon('chart') ?>
            <span>Rekap Keseluruhan</span>
        </a>
        <a class="btn btn-primary" href="<?= e(url('pages/perizinan_form.php')) ?>">
            <?= icon('plus') ?>
            <span>Tambah Izin</span>
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('folder') ?></span>
            <span class="stat-label">Folder Acara</span>
        </div>
        <div class="stat-value"><?= e(number_format($totals['total_folders'], 0, ',', '.')) ?></div>
        <div class="stat-sub">Tanggal acara terdaftar</div>
    </div>

    <div class="stat is-teal">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('users') ?></span>
            <span class="stat-label">Total Izin</span>
        </div>
        <div class="stat-value"><?= e(number_format($totals['total_izin'], 0, ',', '.')) ?></div>
        <div class="stat-sub"><?= e(number_format($totals['total_mahasiswa'], 0, ',', '.')) ?> mahasiswa unik</div>
    </div>

    <div class="stat is-amber">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('files') ?></span>
            <span class="stat-label">Bukti Dokumen</span>
        </div>
        <div class="stat-value"><?= e(number_format($totals['total_bukti'], 0, ',', '.')) ?></div>
        <div class="stat-sub">Berkas terlampir</div>
    </div>

    <div class="stat is-rose">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('calendar') ?></span>
            <span class="stat-label">Urutan Tampil</span>
        </div>
        <div class="stat-value" style="font-size: 1.15rem; padding-top: .35rem;">
            <?= $sort === 'desc' ? 'Terbaru dulu' : 'Terlama dulu' ?>
        </div>
        <div class="stat-sub">Berdasarkan tanggal acara</div>
    </div>
</div>

<div class="toolbar">
    <div class="segmented" role="group" aria-label="Urutkan folder">
        <a href="<?= e(url('pages/dashboard.php?sort=desc')) ?>"
           class="<?= $sort === 'desc' ? 'is-active' : '' ?>">
            <?= icon('arrow-down') ?> Terbaru
        </a>
        <a href="<?= e(url('pages/dashboard.php?sort=asc')) ?>"
           class="<?= $sort === 'asc' ? 'is-active' : '' ?>">
            <?= icon('arrow-up') ?> Terlama
        </a>
    </div>
    <div class="toolbar-spacer"></div>
    <span class="badge badge-neutral"><?= e(count($folders)) ?> folder</span>
</div>

<?php if (empty($folders)): ?>
    <div class="card">
        <div class="empty">
            <div class="empty-art"><?= icon('folder') ?></div>
            <h3>Belum ada data perizinan</h3>
            <p>
                Mulai dengan menambahkan data izin mahasiswa. Folder akan otomatis terbentuk
                berdasarkan tanggal acara yang diisi.
            </p>
            <a class="btn btn-primary" href="<?= e(url('pages/perizinan_form.php')) ?>">
                <?= icon('plus') ?>
                <span>Tambah Perizinan Pertama</span>
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="folder-grid">
        <?php foreach ($folders as $folder): ?>
            <?php
            $tanggal = (string) $folder['tanggal_acara'];
            $accent = accent_for_date($tanggal);
            $preview = ringkas_nama($folder['names'] ?? [], 3);
            $folderUrl = url('pages/folder.php?tanggal=' . urlencode($tanggal));
            $hari = format_tanggal_id($tanggal);
            $hariLabel = strtok($hari, ',');
            ?>
            <article class="folder accent-<?= e($accent) ?>">
                <div class="folder-tab">
                    <div class="folder-date">
                        <span class="folder-day"><?= e($hariLabel) ?></span>
                        <span class="folder-count">
                            <?= icon('users') ?>
                            <?= e((string) $folder['total']) ?>
                        </span>
                        <span class="folder-full"><?= e(format_tanggal_id($tanggal, false)) ?></span>
                    </div>
                </div>

                <div class="folder-body">
                    <ul class="folder-names">
                        <?php foreach ($preview['shown'] as $nama): ?>
                            <li>
                                <span class="dot"></span>
                                <span class="nm"><?= e($nama) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($preview['remaining'] > 0): ?>
                        <p class="folder-more">+<?= e((string) $preview['remaining']) ?> mahasiswa lainnya</p>
                    <?php endif; ?>
                </div>

                <div class="folder-foot">
                    <a class="folder-open" href="<?= e($folderUrl) ?>">
                        Buka Folder
                        <?= icon('arrow-right') ?>
                    </a>
                    <a class="btn-icon" href="<?= e(url('pages/export_pdf.php?tanggal=' . urlencode($tanggal))) ?>"
                       title="Export PDF tanggal ini" aria-label="Export PDF tanggal ini">
                        <?= icon('download') ?>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
