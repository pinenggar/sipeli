<?php
/**
 * Secure evidence file streaming endpoint.
 *
 * Usage:
 *   pages/bukti.php?id=12            → download as attachment
 *   pages/bukti.php?id=12&preview=1  → inline preview (images & PDF only)
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload_helper.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
$preview = isset($_GET['preview']) && $_GET['preview'] === '1';

if ($id <= 0) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare('SELECT id, nama_file, path_file, ukuran, tipe FROM bukti_dokumen WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if ($row === false) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$absolute = resolve_stored_path((string) $row['path_file']);

if ($absolute === null) {
    http_response_code(404);
    exit('File sudah tidak tersedia di server.');
}

$mime = serve_mime_type((string) $row['path_file'], (string) $row['tipe']);
$inline = $preview && is_previewable((string) $row['path_file']);
$downloadName = (string) $row['nama_file'];
$downloadName = preg_replace('/[\r\n"]+/', '_', $downloadName) ?: 'bukti-dokumen';

// Never let the browser sniff a different type.
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($absolute));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

while (ob_get_level() > 0) {
    ob_end_clean();
}

readfile($absolute);
exit;
