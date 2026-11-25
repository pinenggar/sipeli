<?php
/**
 * Create / Edit perizinan form.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';
require_once __DIR__ . '/../includes/icons.php';

require_login();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isEdit = $id !== null && $id > 0;

$record = null;
if ($isEdit) {
    $record = perizinan_find($id);
    if ($record === null) {
        flash('error', 'Data perizinan tidak ditemukan.');
        redirect(url('pages/dashboard.php'));
    }
}

// Prefill form from session if validation failed on previous submit, or from record, or defaults
$formData = $_SESSION['_old_input'] ?? [
    'nama'          => $record['nama'] ?? '',
    'nim'           => $record['nim'] ?? '',
    'tanggal_izin'  => $record['tanggal_izin'] ?? date('Y-m-d'),
    'tanggal_acara' => $record['tanggal_acara'] ?? ($_GET['tanggal_acara'] ?? date('Y-m-d')),
    'alasan'        => $record['alasan'] ?? '',
];
$errors = $_SESSION['_form_errors'] ?? [];
unset($_SESSION['_old_input'], $_SESSION['_form_errors']);

$pageTitle = $isEdit ? 'Edit Perizinan' : 'Tambah Perizinan';
$activeNav = $isEdit ? 'dashboard' : 'tambah';

$crumbs = [
    'Dashboard' => url('pages/dashboard.php'),
];
if ($isEdit && !empty($record['tanggal_acara'])) {
    $crumbs[format_tanggal_short($record['tanggal_acara'])] = url('pages/folder.php?tanggal=' . urlencode($record['tanggal_acara']));
    $crumbs['Edit'] = null;
} elseif (!empty($formData['tanggal_acara']) && isset($_GET['tanggal_acara'])) {
    $crumbs[format_tanggal_short($formData['tanggal_acara'])] = url('pages/folder.php?tanggal=' . urlencode($formData['tanggal_acara']));
    $crumbs['Tambah'] = null;
} else {
    $crumbs['Tambah Perizinan'] = null;
}

$backUrl = url('pages/dashboard.php');
if (!empty($formData['tanggal_acara'])) {
    $backUrl = url('pages/folder.php?tanggal=' . urlencode($formData['tanggal_acara']));
}

$existingBukti = $record['bukti'] ?? [];

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-main">
        <h1><?= e($pageTitle) ?></h1>
        <p class="lede">
            <?= $isEdit
                ? 'Perbarui data perizinan dan kelola lampiran bukti dokumen.'
                : 'Catat izin ketidakhadiran mahasiswa pada kegiatan kaderisasi beserta dokumen pendukung.' ?>
        </p>
    </div>
    <div class="page-head-actions">
        <a href="<?= e($backUrl) ?>" class="btn btn-secondary">
            <?= icon('arrow-left') ?>
            <span>Kembali</span>
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <span class="alert-icon" aria-hidden="true">!</span>
        <div>
            <strong>Periksa kembali isian formulir:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('pages/perizinan_simpan.php')) ?>"
      enctype="multipart/form-data" class="card" data-require-file novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= e($record['id']) ?>">
    <?php endif; ?>

    <div class="card-body">
        <div class="form-grid">

            <!-- Left column: student & event info -->
            <div>
                <h3 class="section-title">Informasi Mahasiswa &amp; Acara</h3>

                <div class="field <?= isset($errors['nama']) ? 'is-invalid' : '' ?>">
                    <label for="nama">Nama Lengkap Mahasiswa <span class="req">*</span></label>
                    <input type="text" id="nama" name="nama"
                           value="<?= e($formData['nama']) ?>"
                           placeholder="Contoh: Muhammad Farhan"
                           maxlength="100" required autofocus>
                    <?php if (isset($errors['nama'])): ?>
                        <div class="field-error"><?= e($errors['nama']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['nim']) ? 'is-invalid' : '' ?>">
                    <label for="nim">NIM (Nomor Induk Mahasiswa) <span class="req">*</span></label>
                    <input type="text" id="nim" name="nim"
                           value="<?= e($formData['nim']) ?>"
                           placeholder="Contoh: 2210512045"
                           maxlength="20" required>
                    <div class="hint">NIM digunakan sebagai identitas unik mahasiswa pada setiap tanggal acara.</div>
                    <?php if (isset($errors['nim'])): ?>
                        <div class="field-error"><?= e($errors['nim']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="field-row">
                    <div class="field <?= isset($errors['tanggal_izin']) ? 'is-invalid' : '' ?>">
                        <label for="tanggal_izin">Tanggal Pengajuan Izin <span class="req">*</span></label>
                        <input type="date" id="tanggal_izin" name="tanggal_izin"
                               value="<?= e($formData['tanggal_izin']) ?>" required>
                        <?php if (isset($errors['tanggal_izin'])): ?>
                            <div class="field-error"><?= e($errors['tanggal_izin']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="field <?= isset($errors['tanggal_acara']) ? 'is-invalid' : '' ?>">
                        <label for="tanggal_acara">Tanggal Acara / Kegiatan <span class="req">*</span></label>
                        <input type="date" id="tanggal_acara" name="tanggal_acara"
                               value="<?= e($formData['tanggal_acara']) ?>" required>
                        <div class="hint">Data dikelompokkan ke folder berdasarkan tanggal ini.</div>
                        <?php if (isset($errors['tanggal_acara'])): ?>
                            <div class="field-error"><?= e($errors['tanggal_acara']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right column: reason & evidence files -->
            <div>
                <h3 class="section-title">Alasan &amp; Lampiran Bukti</h3>

                <div class="field <?= isset($errors['alasan']) ? 'is-invalid' : '' ?>">
                    <label for="alasan">Alasan Izin <span class="req">*</span></label>
                    <textarea id="alasan" name="alasan" rows="4"
                              placeholder="Tuliskan alasan ketidakhadiran secara jelas dan lengkap..."
                              required><?= e($formData['alasan']) ?></textarea>
                    <?php if (isset($errors['alasan'])): ?>
                        <div class="field-error"><?= e($errors['alasan']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="field <?= isset($errors['bukti']) ? 'is-invalid' : '' ?>">
                    <label>Bukti Dokumen <span class="req">*</span></label>

                    <?php if ($isEdit && !empty($existingBukti)): ?>
                        <div style="margin-bottom: .85rem;">
                            <span class="field-label" style="font-size: .75rem; color: var(--ink-500); text-transform: uppercase;">
                                File Bukti Tersimpan (<?= count($existingBukti) ?>)
                            </span>
                            <ul class="file-list" style="margin-top: .4rem;">
                                <?php foreach ($existingBukti as $b): ?>
                                    <li class="file-row">
                                        <span class="f-ic"><?= e(strtoupper(pathinfo($b['nama_file'], PATHINFO_EXTENSION))) ?></span>
                                        <span class="f-meta">
                                            <a href="<?= e(url('pages/bukti.php?id=' . $b['id'] . '&preview=1')) ?>"
                                               target="_blank" class="f-name" title="Buka file">
                                                <?= e($b['nama_file']) ?>
                                            </a>
                                            <span class="f-size"><?= e(format_ukuran((int) $b['ukuran'])) ?></span>
                                        </span>
                                        <label class="check-inline" title="Tandai untuk dihapus saat simpan">
                                            <input type="checkbox" name="hapus_file[]" value="<?= e($b['id']) ?>"
                                                   data-remove-file data-existing-file>
                                            <span>Hapus</span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="dropzone" data-dropzone data-max-size="<?= e(MAX_FILE_SIZE) ?>"
                         data-allowed="<?= e(implode(',', ALLOWED_EXTENSIONS)) ?>">
                        <input type="file" id="buktiInput" name="bukti[]" multiple
                               accept=".jpg,.jpeg,.png,.doc,.docx,.pdf">
                        <div class="dropzone-icon">
                            <?= icon('upload') ?>
                        </div>
                        <strong><?= $isEdit ? 'Tambah file bukti dokumen baru' : 'Tarik & lepas berkas ke sini' ?></strong>
                        <p class="dz-sub">atau klik untuk memilih dari perangkat Anda</p>
                        <p class="dz-meta">Format yang didukung: <strong>JPG, PNG, DOC, DOCX, PDF</strong> — Maks. 5 MB per file</p>
                        <span class="badge badge-brand" data-dz-count style="margin-top: .5rem; display: inline-block;"></span>
                    </div>

                    <ul class="file-list" data-file-preview></ul>

                    <?php if (isset($errors['bukti'])): ?>
                        <div class="field-error"><?= e($errors['bukti']) ?></div>
                    <?php endif; ?>
                </div>

            </div>

        </div>
    </div>

    <div class="form-actions">
        <a href="<?= e($backUrl) ?>" class="btn btn-secondary">Batal</a>
        <div class="spacer"></div>
        <button type="submit" class="btn btn-primary btn-lg">
            <?= icon('check') ?>
            <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data Perizinan' ?></span>
        </button>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
