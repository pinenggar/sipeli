<?php
/**
 * Folder detail — all perizinan for one event date.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';
require_once __DIR__ . '/../includes/icons.php';

require_login();

$tanggal = trim((string) ($_GET['tanggal'] ?? ''));

if ($tanggal === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    flash('error', 'Tanggal acara tidak valid.');
    redirect(url('pages/dashboard.php'));
}

$rows = perizinan_by_tanggal_acara($tanggal);

$totalBukti = 0;
foreach ($rows as $r) {
    $totalBukti += count($r['bukti'] ?? []);
}

$pageTitle = format_tanggal_id($tanggal, false);
$activeNav = 'dashboard';

$crumbs = [
    'Dashboard' => url('pages/dashboard.php'),
    format_tanggal_short($tanggal) => null,
];

$topbarActions = '<a class="btn btn-primary" href="'
    . e(url('pages/perizinan_form.php?tanggal_acara=' . urlencode($tanggal))) . '">'
    . icon('plus') . '<span>Tambah Izin</span></a>';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-main">
        <h1><?= e(format_tanggal_id($tanggal)) ?></h1>
        <p class="lede">
            Folder izin untuk acara kaderisasi pada tanggal ini.
            <?= e(count($rows)) ?> mahasiswa tercatat dengan <?= e($totalBukti) ?> bukti dokumen.
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-secondary" href="<?= e(url('pages/dashboard.php')) ?>">
            <?= icon('arrow-left') ?>
            <span>Dashboard</span>
        </a>
        <a class="btn btn-secondary" href="<?= e(url('pages/export_pdf.php?tanggal=' . urlencode($tanggal))) ?>">
            <?= icon('download') ?>
            <span>Export PDF</span>
        </a>
        <a class="btn btn-primary" href="<?= e(url('pages/perizinan_form.php?tanggal_acara=' . urlencode($tanggal))) ?>">
            <?= icon('plus') ?>
            <span>Tambah Izin</span>
        </a>
    </div>
</div>

<?php if (empty($rows)): ?>
    <div class="card">
        <div class="empty">
            <div class="empty-art"><?= icon('users') ?></div>
            <h3>Folder ini masih kosong</h3>
            <p>Belum ada mahasiswa yang mengajukan izin untuk tanggal acara ini.</p>
            <a class="btn btn-primary" href="<?= e(url('pages/perizinan_form.php?tanggal_acara=' . urlencode($tanggal))) ?>">
                <?= icon('plus') ?>
                <span>Tambah Izin Sekarang</span>
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Perizinan</h2>
                <p><?= e(format_tanggal_id($tanggal)) ?></p>
            </div>
            <div class="card-head-actions">
                <span class="badge badge-brand"><?= e(count($rows)) ?> izin</span>
                <span class="badge badge-neutral"><?= e($totalBukti) ?> berkas</span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap</th>
                        <th>NIM</th>
                        <th>Tanggal Izin</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $row): ?>
                        <?php
                        $bukti = $row['bukti'] ?? [];
                        $buktiJson = e(json_encode(array_map(static function ($b) {
                            return [
                                'id'    => (int) $b['id'],
                                'nama'  => (string) $b['nama_file'],
                                'path'  => (string) $b['path_file'],
                                'ukuran' => format_ukuran((int) $b['ukuran']),
                                'url'   => url('pages/bukti.php?id=' . (int) $b['id']),
                                'preview' => url('pages/bukti.php?id=' . (int) $b['id'] . '&preview=1'),
                            ];
                        }, $bukti), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                        ?>
                        <tr>
                            <td class="num"><?= e((string) ($i + 1)) ?></td>
                            <td>
                                <span class="cell-name"><?= e($row['nama']) ?></span>
                            </td>
                            <td class="tight"><span class="cell-nim"><?= e($row['nim']) ?></span></td>
                            <td class="tight"><?= e(format_tanggal_short($row['tanggal_izin'])) ?></td>
                            <td><div class="cell-alasan"><?= e($row['alasan']) ?></div></td>
                            <td class="tight">
                                <?php if (count($bukti) > 0): ?>
                                    <button type="button" class="file-chip" data-modal-open="modal-bukti"
                                            data-bukti="<?= $buktiJson ?>"
                                            data-title="<?= e($row['nama']) ?>">
                                        <?= icon('files') ?>
                                        <span class="n"><?= e((string) count($bukti)) ?> file</span>
                                    </button>
                                <?php else: ?>
                                    <span class="file-chip is-empty">
                                        <?= icon('file') ?>
                                        <span class="n">Tidak ada</span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <span class="actions-inline">
                                    <a class="btn-icon" href="<?= e(url('pages/perizinan_form.php?id=' . $row['id'])) ?>"
                                       title="Edit data" aria-label="Edit data">
                                        <?= icon('edit') ?>
                                    </a>
                                    <button type="button" class="btn-icon is-danger"
                                            title="Hapus data" aria-label="Hapus data"
                                            data-delete-form="<?= e(url('pages/perizinan_hapus.php')) ?>"
                                            data-delete-name="<?= e($row['nama']) ?>"
                                            data-delete-meta="<?= e($row['nim']) ?> · <?= e(format_tanggal_short($tanggal)) ?>">
                                        <?= icon('trash') ?>
                                    </button>
                                    <form method="post" action="<?= e(url('pages/perizinan_hapus.php')) ?>" style="display:none;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                                        <input type="hidden" name="tanggal_acara" value="<?= e($tanggal) ?>">
                                    </form>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Evidence file list / preview modal -->
    <div class="modal-backdrop" id="modal-bukti" aria-hidden="true" role="dialog" aria-modal="true"
         aria-labelledby="modalBuktiTitle">
        <div class="modal">
            <div class="modal-head">
                <div class="modal-icon-wrap" style="background: var(--brand-50); color: var(--brand-600);">
                    <?= icon('files') ?>
                </div>
                <div>
                    <h3 id="modalBuktiTitle">Bukti Dokumen</h3>
                    <p data-bukti-subject>—</p>
                </div>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                    <?= icon('close') ?>
                </button>
            </div>
            <div class="modal-body">
                <ul class="file-modal-list" data-bukti-list></ul>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-modal-close>Tutup</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
