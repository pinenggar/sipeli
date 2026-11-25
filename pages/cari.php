<?php
/**
 * Unified search & filter page.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';
require_once __DIR__ . '/../includes/icons.php';

require_login();

$filters = [
    'q'             => trim((string) ($_GET['q'] ?? '')),
    'tanggal_acara' => trim((string) ($_GET['tanggal_acara'] ?? '')),
    'dari'          => trim((string) ($_GET['dari'] ?? '')),
    'sampai'        => trim((string) ($_GET['sampai'] ?? '')),
];

$hasFilter = false;
foreach ($filters as $v) {
    if ($v !== '') {
        $hasFilter = true;
        break;
    }
}

$results = $hasFilter ? perizinan_search($filters) : [];
$eventDates = perizinan_event_dates();

$pageTitle = 'Cari Data';
$activeNav = 'cari';
$crumbs = ['Cari Data' => null];

$resetUrl = url('pages/cari.php');

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-main">
        <h1>Cari Data Perizinan</h1>
        <p class="lede">
            Telusuri data izin berdasarkan nama, NIM, alasan, maupun tanggal. Kombinasikan dengan
            filter tanggal acara dan rentang tanggal pengajuan.
        </p>
    </div>
    <?php if ($hasFilter): ?>
        <div class="page-head-actions">
            <a class="btn btn-secondary" href="<?= e($resetUrl) ?>">
                <?= icon('close') ?>
                <span>Reset</span>
            </a>
        </div>
    <?php endif; ?>
</div>

<form method="get" action="<?= e(url('pages/cari.php')) ?>" class="card" style="margin-bottom: 1.15rem;">
    <div class="card-body">
        <div class="field">
            <label for="q" class="sr-only">Kata kunci</label>
            <div class="searchbar">
                <?= icon('search') ?>
                <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>"
                       placeholder="Cari nama, NIM, alasan, atau tanggal (mis. 8 Desember 2026)…">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </div>
        </div>

        <div class="filter-panel">
            <div class="field" style="margin-bottom: 0;">
                <label for="tanggal_acara">Tanggal Acara</label>
                <select id="tanggal_acara" name="tanggal_acara">
                    <option value="">Semua tanggal acara</option>
                    <?php foreach ($eventDates as $d): ?>
                        <option value="<?= e($d) ?>" <?= $filters['tanggal_acara'] === $d ? 'selected' : '' ?>>
                            <?= e(format_tanggal_id($d, false)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field" style="margin-bottom: 0;">
                <label for="dari">Tanggal Izin — Dari</label>
                <input type="date" id="dari" name="dari" value="<?= e($filters['dari']) ?>">
            </div>

            <div class="field" style="margin-bottom: 0;">
                <label for="sampai">Tanggal Izin — Sampai</label>
                <input type="date" id="sampai" name="sampai" value="<?= e($filters['sampai']) ?>">
            </div>

            <div class="field" style="margin-bottom: 0;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <?= icon('filter') ?>
                    <span>Terapkan Filter</span>
                </button>
            </div>
        </div>
    </div>
</form>

<?php if (!$hasFilter): ?>
    <div class="card">
        <div class="empty">
            <div class="empty-art"><?= icon('search') ?></div>
            <h3>Mulai pencarian</h3>
            <p>
                Masukkan kata kunci atau pilih filter di atas. Anda bisa mencari potongan nama,
                NIM, isi alasan, hingga menyebut nama bulan seperti &ldquo;November&rdquo;.
            </p>
        </div>
    </div>
<?php elseif (empty($results)): ?>
    <div class="card">
        <div class="empty">
            <div class="empty-art"><?= icon('alert') ?></div>
            <h3>Tidak ada hasil</h3>
            <p>
                Tidak ditemukan data perizinan yang cocok dengan kriteria pencarian Anda.
                Coba gunakan kata kunci lain atau longgarkan filter.
            </p>
            <a class="btn btn-secondary" href="<?= e($resetUrl) ?>">
                <?= icon('close') ?>
                <span>Reset Pencarian</span>
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Hasil Pencarian</h2>
                <p>Ditemukan <strong><?= e(count($results)) ?></strong> data perizinan</p>
            </div>
            <div class="card-head-actions">
                <span class="badge badge-brand"><?= e(count($results)) ?> baris</span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama &amp; NIM</th>
                        <th>Tanggal Acara</th>
                        <th>Tanggal Izin</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $i => $row): ?>
                        <?php
                        $bukti = $row['bukti'] ?? [];
                        $buktiJson = e(json_encode(array_map(static function ($b) {
                            return [
                                'id'     => (int) $b['id'],
                                'nama'   => (string) $b['nama_file'],
                                'ukuran' => format_ukuran((int) $b['ukuran']),
                                'url'    => url('pages/bukti.php?id=' . (int) $b['id']),
                                'preview' => url('pages/bukti.php?id=' . (int) $b['id'] . '&preview=1'),
                            ];
                        }, $bukti), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                        ?>
                        <tr>
                            <td class="num"><?= e((string) ($i + 1)) ?></td>
                            <td>
                                <span class="cell-name"><?= e($row['nama']) ?></span><br>
                                <span class="cell-nim"><?= e($row['nim']) ?></span>
                            </td>
                            <td class="tight">
                                <span class="badge badge-date"><?= e(format_tanggal_short($row['tanggal_acara'])) ?></span>
                            </td>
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
                                            data-delete-meta="<?= e($row['nim']) ?> · <?= e(format_tanggal_short($row['tanggal_acara'])) ?>">
                                        <?= icon('trash') ?>
                                    </button>
                                    <form method="post" action="<?= e(url('pages/perizinan_hapus.php')) ?>" style="display:none;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                                        <input type="hidden" name="tanggal_acara" value="<?= e($row['tanggal_acara']) ?>">
                                    </form>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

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
