<?php
/**
 * Perizinan delete handler.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/perizinan_repo.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('pages/dashboard.php'));
}

require_csrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$tanggal = trim((string) ($_POST['tanggal_acara'] ?? ''));

if ($id <= 0) {
    flash('error', 'Data perizinan tidak valid.');
    redirect(url('pages/dashboard.php'));
}

$record = perizinan_find($id);
if ($record === null) {
    flash('error', 'Data perizinan tidak ditemukan atau sudah dihapus.');
    redirect(url('pages/dashboard.php'));
}

$deleted = perizinan_delete($id);

if ($deleted) {
    flash('success', 'Data perizinan beserta seluruh bukti dokumen berhasil dihapus.');
} else {
    flash('error', 'Data perizinan gagal dihapus.');
}

$target = $tanggal !== ''
    ? url('pages/folder.php?tanggal=' . urlencode($tanggal))
    : url('pages/dashboard.php');

redirect($target);
