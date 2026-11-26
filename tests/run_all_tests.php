<?php
/**
 * Master Test Runner for SIPELI.
 * Executes all automated unit, integration, and feature test suites sequentially.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/run_all_tests.php
 */

$root = dirname(__DIR__);
$php = '/Applications/XAMPP/xamppfiles/bin/php';

$suites = [
    'Database connection & tables'     => $root . '/tests/test_db.php',
    'Auth, session, CSRF & throttling' => $root . '/tests/test_auth.php',
    'Shell layout, CSS & components'   => $root . '/tests/test_shell.php',
    'Secure storage & streaming'       => $root . '/tests/test_storage.php',
    'CRUD lifecycle & transactions'    => $root . '/tests/test_crud.php',
    'Dashboard & folder aggregation'   => $root . '/tests/test_dashboard.php',
    'Unified search & filters'         => $root . '/tests/test_search.php',
    'Rekapitulasi & statistics'        => $root . '/tests/test_rekap.php',
    'DomPDF integration & exports'     => $root . '/tests/test_pdf.php',
];

echo "==================================================================\n";
echo "  SIPELI — Master Test Suite Runner\n";
echo "  Sistem Pendataan Perizinan Kaderisasi Informatika\n";
echo "==================================================================\n\n";

// --- Isolate test state ------------------------------------------------
// Suites assert on exact aggregate counts, so the database must start empty.
// Demo data is restored automatically after the run.
echo "Preparing isolated test database...\n";
require_once $root . '/config/config.php';
require_once $root . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $storedFiles = $pdo->query('SELECT path_file FROM bukti_dokumen')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($storedFiles as $stored) {
        $path = UPLOAD_DIR . '/' . basename((string) $stored);
        if (is_file($path)) {
            @unlink($path);
        }
    }
    $pdo->exec('DELETE FROM bukti_dokumen');
    $pdo->exec('DELETE FROM perizinan');
    $pdo->exec('ALTER TABLE perizinan AUTO_INCREMENT = 1');
    $pdo->exec('ALTER TABLE bukti_dokumen AUTO_INCREMENT = 1');
    echo "Test database cleared.\n\n";
} catch (Throwable $e) {
    echo "FATAL: unable to prepare the test database: " . $e->getMessage() . "\n";
    exit(1);
}

$startTotal = microtime(true);
$passedSuites = 0;
$failedSuites = 0;
$suiteReports = [];

foreach ($suites as $name => $file) {
    if (!file_exists($file)) {
        echo "FAIL - {$name}: File not found ({$file})\n";
        $failedSuites++;
        $suiteReports[] = ['name' => $name, 'ok' => false, 'time' => 0];
        continue;
    }

    $t0 = microtime(true);
    $cmd = escapeshellcmd($php) . ' ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $output, $exitCode);
    $elapsed = round((microtime(true) - $t0) * 1000, 1);

    if ($exitCode === 0) {
        $passedSuites++;
        echo " PASS  {$name} ({$elapsed}ms)\n";
        $suiteReports[] = ['name' => $name, 'ok' => true, 'time' => $elapsed];
    } else {
        $failedSuites++;
        echo " FAIL  {$name} ({$elapsed}ms)\n";
        echo "--- Error output ---\n";
        echo implode("\n", array_slice($output, -15)) . "\n";
        echo "--------------------\n";
        $suiteReports[] = ['name' => $name, 'ok' => false, 'time' => $elapsed];
    }
}

// Re-run dummy seeder so tests leave the database populated with rich demo data
echo "\nRepopulating realistic demo data with seeder...\n";
exec(escapeshellcmd($php) . ' ' . escapeshellarg($root . '/database/dummy_seed.php'), $seedOut, $seedCode);
if ($seedCode === 0) {
    echo " Demo data restored successfully.\n";
} else {
    echo " Seeder warning: " . implode(' ', $seedOut) . "\n";
}

$totalTime = round((microtime(true) - $startTotal), 2);

echo "\n==================================================================\n";
echo "  Summary: {$passedSuites} passed, {$failedSuites} failed (Total: " . count($suites) . " suites in {$totalTime}s)\n";
echo "==================================================================\n";

if ($failedSuites > 0) {
    exit(1);
}

echo "ALL SUITES PASSED.\n";
exit(0);
