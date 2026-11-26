<?php
/**
 * Perizinan save handler (create & update).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('pages/dashboard.php'));
}

require_csrf();

$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
$isEdit = $id !== null && $id > 0;

$payload = [
    'nama'          => (string) ($_POST['nama'] ?? ''),
    'nim'           => (string) ($_POST['nim'] ?? ''),
    'tanggal_izin'  => (string) ($_POST['tanggal_izin'] ?? ''),
    'tanggal_acara' => (string) ($_POST['tanggal_acara'] ?? ''),
    'alasan'        => (string) ($_POST['alasan'] ?? ''),
];

$removeFileIds = [];
if (isset($_POST['hapus_file']) && is_array($_POST['hapus_file'])) {
    foreach ($_POST['hapus_file'] as $fid) {
        $fid = (int) $fid;
        if ($fid > 0) {
            $removeFileIds[] = $fid;
        }
    }
}

$files = normalize_files_array($_FILES['bukti'] ?? []);

try {
    $result = perizinan_save($payload, $files, $removeFileIds, $isEdit ? $id : null);
} catch (Throwable $e) {
    error_log('[SIPELI] perizinan_save failed: ' . $e->getMessage());
    flash('error', 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.');
    $_SESSION['_old_input'] = $payload;
    $redirect = url('pages/perizinan_form.php');
    if ($isEdit) {
        $redirect .= '?id=' . $id;
    }
    redirect($redirect);
}

if ($result['ok'] !== true) {
    $_SESSION['_form_errors'] = $result['errors'];
    $_SESSION['_old_input'] = $payload;
    $redirect = url('pages/perizinan_form.php');
    if ($isEdit) {
        $redirect .= '?id=' . $id;
    }
    redirect($redirect);
}

$savedId = (int) $result['id'];
$tanggalAcara = trim($payload['tanggal_acara']);

flash(
    'success',
    $isEdit
        ? 'Perubahan data perizinan berhasil disimpan.'
        : 'Data perizinan berhasil ditambahkan.'
);

$target = $tanggalAcara !== ''
    ? url('pages/folder.php?tanggal=' . urlencode($tanggalAcara))
    : url('pages/dashboard.php');

redirect($target);
