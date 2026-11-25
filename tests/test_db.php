<?php
/**
 * Task 1 test — database schema, config constants, and PDO connection singleton.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_db.php
 */

$root = dirname(__DIR__);
$failures = 0;

function check(string $label, callable $fn): void
{
    global $failures;
    try {
        $fn();
        echo "ok   - {$label}\n";
    } catch (Throwable $e) {
        $failures++;
        echo "FAIL - {$label}: " . $e->getMessage() . "\n";
    }
}

function assert_true(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

echo "== Task 1: database ==\n";

check('config/config.php exists and defines required constants', function () use ($root) {
    $path = $root . '/config/config.php';
    assert_true(file_exists($path), "missing {$path}");
    require_once $path;
    foreach (['APP_NAME', 'BASE_URL', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'UPLOAD_DIR', 'MAX_FILE_SIZE', 'ALLOWED_EXTENSIONS'] as $const) {
        assert_true(defined($const), "constant {$const} not defined");
    }
    assert_true(MAX_FILE_SIZE === 5 * 1024 * 1024, 'MAX_FILE_SIZE must be 5MB');
    foreach (['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'] as $ext) {
        assert_true(in_array($ext, ALLOWED_EXTENSIONS, true), "extension {$ext} must be allowed");
    }
    assert_true(!in_array('php', ALLOWED_EXTENSIONS, true), 'php must not be allowed');
});

check('database/schema.sql exists with 3 tables, index and cascade FK', function () use ($root) {
    $sql = @file_get_contents($root . '/database/schema.sql');
    assert_true($sql !== false, 'missing database/schema.sql');
    foreach (['admin', 'perizinan', 'bukti_dokumen'] as $table) {
        assert_true(stripos($sql, "CREATE TABLE IF NOT EXISTS `{$table}`") !== false, "table {$table} not created");
    }
    assert_true(stripos($sql, 'ON DELETE CASCADE') !== false, 'bukti_dokumen FK must cascade');
    assert_true(stripos($sql, 'INDEX') !== false, 'perizinan.nim must be indexed');
    assert_true(stripos($sql, 'utf8mb4') !== false, 'charset must be utf8mb4');
});

check('schema imports into database and admin row is seeded', function () use ($root) {
    require_once $root . '/config/config.php';

    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');

    $sql = file_get_contents($root . '/database/schema.sql');
    assert_true($sql !== false, 'cannot read schema');
    $pdo->exec($sql);

    $row = $pdo->query('SELECT username, password FROM admin WHERE username = ' . $pdo->quote('admin'))->fetch(PDO::FETCH_ASSOC);
    assert_true($row !== false, 'seeded admin row not found');
    assert_true(password_verify('admin123', $row['password']), 'seeded password must verify against admin123');
    assert_true(str_starts_with($row['password'], '$2y$'), 'password must be a bcrypt hash');
});

check('Database singleton returns a working PDO with ERRMODE_EXCEPTION + FETCH_ASSOC', function () use ($root) {
    require_once $root . '/config/database.php';
    $pdo = Database::getInstance()->getConnection();
    assert_true($pdo instanceof PDO, 'getConnection must return PDO');
    assert_true($pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION, 'ERRMODE must be EXCEPTION');
    assert_true($pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE) === PDO::FETCH_ASSOC, 'default fetch mode must be ASSOC');
    assert_true(Database::getInstance()->getConnection() === $pdo, 'singleton must return the same connection');
    $count = $pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn();
    assert_true((int) $count >= 1, 'admin table must be queryable through the singleton');
});

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: Database connected, admin table verified.\n";
