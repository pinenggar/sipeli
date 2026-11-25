<?php
/**
 * Application Configuration
 * SIPERI — Sistem Pendataan Perizinan Kaderisasi Informatika
 */

define('APP_NAME', 'SIPERI');
define('APP_SUBTITLE', 'Kaderisasi Informatika');
define('APP_VERSION', '1.0');

// Base URL (relative to web root or full URL)
define('BASE_URL', '/projekPeli');

// Database configuration (default XAMPP credentials)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'db_perizinan_kaderisasi');
define('DB_USER', 'root');
define('DB_PASS', '');

// File uploads
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB per file

// Scratch space for library internals (DomPDF font subsetting).
// Apache runs as a different user than the CLI, so sys_get_temp_dir() is not
// guaranteed to be writable; a project-local directory keeps both paths working.
define('TMP_DIR', dirname(__DIR__) . '/storage/tmp');
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf']);
define('ALLOWED_MIME_TYPES', [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png' => ['png'],
    'application/pdf' => ['pdf'],
    'application/msword' => ['doc'],
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
]);
