<?php
/**
 * Upload validation and storage helpers.
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Normalize the PHP $_FILES array for a multi-file input into a flat list.
 *
 * @return array<int, array{name:string,type:string,tmp_name:string,error:int,size:int}>
 */
function normalize_files_array(array $files): array
{
    if (!isset($files['name'])) {
        return [];
    }

    if (!is_array($files['name'])) {
        return [$files];
    }

    $normalized = [];
    $count = count($files['name']);

    for ($i = 0; $i < $count; $i++) {
        if (($files['name'][$i] ?? '') === '' && (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $normalized[] = [
            'name'     => (string) ($files['name'][$i] ?? ''),
            'type'     => (string) ($files['type'][$i] ?? ''),
            'tmp_name' => (string) ($files['tmp_name'][$i] ?? ''),
            'error'    => (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE),
            'size'     => (int) ($files['size'][$i] ?? 0),
        ];
    }

    return $normalized;
}

/**
 * Validate a single uploaded file.
 *
 * @return array{valid:bool, error:?string, ext:?string}
 */
function validate_uploaded_file(array $file): array
{
    $name = (string) ($file['name'] ?? '');
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    $size = (int) ($file['size'] ?? 0);
    $tmp = (string) ($file['tmp_name'] ?? '');

    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['valid' => false, 'error' => 'Tidak ada file yang diunggah.', 'ext' => null];
    }

    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return ['valid' => false, 'error' => 'Ukuran file melebihi batas server.', 'ext' => null];
    }

    if ($error !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'error' => 'Gagal mengunggah file (kode ' . $error . ').', 'ext' => null];
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    if ($ext === '' || !in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return [
            'valid' => false,
            'error' => 'Format file "' . $name . '" tidak didukung. Gunakan: ' . implode(', ', ALLOWED_EXTENSIONS) . '.',
            'ext'   => null,
        ];
    }

    if ($size <= 0) {
        return ['valid' => false, 'error' => 'File "' . $name . '" kosong.', 'ext' => null];
    }

    if ($size > MAX_FILE_SIZE) {
        return [
            'valid' => false,
            'error' => 'File "' . $name . '" berukuran ' . format_bytes_short($size) . ', melebihi batas 5 MB.',
            'ext'   => null,
        ];
    }

    if (!is_file($tmp) || !is_readable($tmp)) {
        return ['valid' => false, 'error' => 'File "' . $name . '" tidak dapat dibaca.', 'ext' => null];
    }

    $mime = detect_mime($tmp);
    $mimeOk = false;
    foreach (ALLOWED_MIME_TYPES as $allowedMime => $exts) {
        if ($mime === $allowedMime && in_array($ext, $exts, true)) {
            $mimeOk = true;
            break;
        }
    }

    // Some DOC/DOCX files are detected as generic zip or octet-stream; accept those for doc/docx.
    if (!$mimeOk && in_array($ext, ['doc', 'docx'], true)) {
        $mimeOk = in_array($mime, [
            'application/zip',
            'application/octet-stream',
            'application/x-zip',
            'application/vnd.ms-office',
            'application/CDFV2',
            'application/x-ole-storage',
        ], true);
    }

    if (!$mimeOk) {
        return [
            'valid' => false,
            'error' => 'Isi file "' . $name . '" tidak sesuai dengan formatnya (' . $mime . ').',
            'ext'   => null,
        ];
    }

    return ['valid' => true, 'error' => null, 'ext' => $ext];
}

/**
 * Detect the real MIME type of a file.
 */
function detect_mime(string $path): string
{
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $path);
            finfo_close($finfo);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
    }

    return 'application/octet-stream';
}

/**
 * Short byte formatting used inside validation messages.
 */
function format_bytes_short(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024) . ' KB';
    }
    return round($bytes / (1024 * 1024), 1) . ' MB';
}

/**
 * Move an uploaded file into UPLOAD_DIR under a random name.
 *
 * @return array{path:string, stored_name:string, ukuran:int, tipe:string}
 */
function store_uploaded_file(array $file, ?string $ext = null): array
{
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Folder uploads tidak dapat dibuat.');
    }

    $ext = $ext ?? strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $storedName = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target = UPLOAD_DIR . '/' . $storedName;

    $moved = false;
    if (is_uploaded_file((string) $file['tmp_name'])) {
        $moved = move_uploaded_file((string) $file['tmp_name'], $target);
    } elseif (PHP_SAPI === 'cli' && file_exists((string) $file['tmp_name'])) {
        $moved = rename((string) $file['tmp_name'], $target);
    }

    if (!$moved) {
        throw new RuntimeException('Gagal menyimpan file "' . $file['name'] . '" ke server.');
    }

    return [
        'path'        => $storedName,
        'stored_name' => $storedName,
        'ukuran'      => (int) filesize($target),
        'tipe'        => detect_mime($target),
    ];
}

/**
 * Delete a stored file from disk, ignoring missing files.
 */
function delete_stored_file(?string $storedName): bool
{
    if ($storedName === null || $storedName === '') {
        return false;
    }

    $safe = basename($storedName);
    $path = UPLOAD_DIR . '/' . $safe;

    if (is_file($path)) {
        return @unlink($path);
    }

    return false;
}

/**
 * Resolve the absolute path for a stored file, guarding against traversal.
 */
function resolve_stored_path(?string $storedName): ?string
{
    if ($storedName === null || $storedName === '') {
        return null;
    }

    $safe = basename($storedName);
    $path = realpath(UPLOAD_DIR . '/' . $safe);

    if ($path === false || !is_file($path)) {
        return null;
    }

    $base = realpath(UPLOAD_DIR);
    if ($base === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $path;
}

/**
 * MIME type used for serving a stored file to the browser.
 */
function serve_mime_type(string $storedName, string $storedTipe = ''): string
{
    $ext = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));

    return match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png'         => 'image/png',
        'pdf'         => 'application/pdf',
        'doc'         => 'application/msword',
        'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        default       => $storedTipe !== '' ? $storedTipe : 'application/octet-stream',
    };
}

/**
 * Can this extension be previewed inline in a browser?
 */
function is_previewable(string $storedName): bool
{
    $ext = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true);
}
