<?php
/**
 * Task 3 test — application shell, layout, header/footer rendering.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_shell.php
 */

// Minimal session stub so helpers can be exercised from CLI.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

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

echo "== Task 3: shell, header & footer ==\n";

check('assets/css/app.css exists and contains theme variables', function () use ($root) {
    $css = @file_get_contents($root . '/assets/css/app.css');
    assert_true($css !== false, 'missing assets/css/app.css');
    assert_true(strpos($css, '--navy-950') !== false, 'missing --navy-950');
    assert_true(strpos($css, '.folder-grid') !== false, 'missing .folder-grid');
    assert_true(strpos($css, '.modal-backdrop') !== false, 'missing .modal-backdrop');
});

check('assets/js/app.js exists and exports helper routines', function () use ($root) {
    $js = @file_get_contents($root . '/assets/js/app.js');
    assert_true($js !== false, 'missing assets/js/app.js');
    assert_true(strpos($js, 'openModal') !== false || strpos($js, 'modal') !== false, 'missing modal routine in js');
    assert_true(strpos($js, 'dropzone') !== false, 'missing dropzone handling in js');
});

check('header.php and footer.php render valid HTML with navigation links', function () use ($root) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    $_SESSION['admin'] = ['id' => 1, 'username' => 'admin_test'];

    $pageTitle = 'Testing Shell';
    $activeNav = 'dashboard';

    ob_start();
    require $root . '/includes/header.php';
    echo '<p id="content-probe">Hello Shell</p>';
    require $root . '/includes/footer.php';
    $html = ob_get_clean();

    assert_true(strpos($html, '<!doctype html>') !== false, 'missing doctype');
    assert_true(strpos($html, 'Testing Shell') !== false, 'missing page title in output');
    assert_true(strpos($html, 'Hello Shell') !== false, 'missing content probe');
    assert_true(strpos($html, '<main class="content"') !== false, 'missing main content wrapper');
    assert_true(substr_count($html, '<main') === 1, 'main wrapper must be opened exactly once');
    assert_true(strpos($html, 'Dashboard') !== false, 'missing Dashboard nav');
    assert_true(strpos($html, 'Tambah Perizinan') !== false, 'missing Tambah Perizinan nav');
    assert_true(strpos($html, 'Cari') !== false, 'missing Cari nav');
    assert_true(strpos($html, 'Rekap') !== false, 'missing Rekap nav');
    assert_true(strpos($html, 'admin_test') !== false, 'missing current user in shell');
    assert_true(strpos($html, 'modal-confirm-delete') !== false, 'missing confirm delete modal in shell');
    assert_true(strpos($html, 'assets/js/app.js') !== false, 'missing js bundle reference');
});

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: shell, layout, and assets verified.\n";
