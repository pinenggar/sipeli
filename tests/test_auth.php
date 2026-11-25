<?php
/**
 * Task 2 test — helpers, CSRF, session, and admin authentication.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_auth.php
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

// Minimal session stub so helpers can be exercised from CLI.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once $root . '/config/config.php';
require_once $root . '/includes/helpers.php';
require_once $root . '/includes/auth.php';

echo "== Task 2: helpers & auth ==\n";

check('e() escapes XSS payloads', function () {
    $out = e('<script>alert("x")</script>');
    assert_true($out === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', 'e() output was: ' . $out);
    assert_true(e(null) === '', 'e(null) must be empty string');
});

check('e() escapes single quotes for attribute contexts', function () {
    $out = e("O'Brien & Co");
    assert_true($out === 'O&#039;Brien &amp; Co', 'e() output was: ' . $out);
});

check('format_tanggal_id() renders Indonesian long date', function () {
    assert_true(format_tanggal_id('2026-11-25') === 'Rabu, 25 November 2026', 'got: ' . format_tanggal_id('2026-11-25'));
    assert_true(format_tanggal_id('2026-01-01') === 'Kamis, 1 Januari 2026', 'got: ' . format_tanggal_id('2026-01-01'));
    assert_true(format_tanggal_id('2026-08-17', false) === '17 Agustus 2026', 'got: ' . format_tanggal_id('2026-08-17', false));
    assert_true(format_tanggal_id('') === '-', 'empty date must render as -');
});

check('format_ukuran() renders human readable byte sizes', function () {
    assert_true(format_ukuran(512) === '512 B', 'got: ' . format_ukuran(512));
    assert_true(format_ukuran(2048) === '2 KB', 'got: ' . format_ukuran(2048));
    assert_true(format_ukuran(5 * 1024 * 1024) === '5 MB', 'got: ' . format_ukuran(5 * 1024 * 1024));
});

check('flash() stores once and then clears', function () {
    flash('success', 'Data tersimpan');
    assert_true(flash('success') === 'Data tersimpan', 'flash must return stored value');
    assert_true(flash('success') === null, 'flash must clear after read');
});

check('csrf_token() is stable within a session and 64 chars', function () {
    $a = csrf_token();
    $b = csrf_token();
    assert_true($a === $b, 'token must be stable within the session');
    assert_true(strlen($a) === 64, 'token must be 64 hex chars, got ' . strlen($a));
});

check('verify_csrf() rejects wrong/missing tokens', function () {
    $good = csrf_token();
    assert_true(verify_csrf($good) === true, 'valid token must verify');
    assert_true(verify_csrf('deadbeef') === false, 'wrong token must not verify');
    assert_true(verify_csrf(null) === false, 'missing token must not verify');
});

check('attempt_login() accepts seeded admin credentials', function () {
    $_SESSION = [];
    assert_true(attempt_login('admin', 'admin123') === true, 'admin/admin123 must authenticate');
    assert_true(is_logged_in() === true, 'session must be logged in after success');
    assert_true(isset($_SESSION['admin']['username']) && $_SESSION['admin']['username'] === 'admin', 'session must store username');
});

check('attempt_login() rejects wrong password and unknown user', function () {
    $_SESSION = [];
    assert_true(attempt_login('admin', 'salah') === false, 'wrong password must be rejected');
    assert_true(is_logged_in() === false, 'session must stay logged out');
    assert_true(attempt_login('tidakada', 'admin123') === false, 'unknown user must be rejected');
});

check('attempt_login() blocks repeated failures (rate limit)', function () {
    $_SESSION = [];
    for ($i = 0; $i < 5; $i++) {
        attempt_login('admin', 'salah');
    }
    assert_true(login_is_locked_out() === true, 'must lock out after 5 failed attempts');
    assert_true(attempt_login('admin', 'admin123') === false, 'locked out session must not authenticate even with correct password');
});

check('logout_user() clears the admin session', function () {
    $_SESSION = [];
    attempt_login('admin', 'admin123');
    assert_true(is_logged_in() === true, 'precondition: logged in');
    logout_user();
    assert_true(is_logged_in() === false, 'must be logged out');
    assert_true(!isset($_SESSION['admin']), 'admin key must be removed');
});

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: helpers, CSRF, session and authentication verified.\n";
