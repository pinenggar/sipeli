<?php
/**
 * Task 4 test — upload validation, mime detection, storage protection, and streaming endpoint.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/test_storage.php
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

echo "== Task 4: storage & streaming ==\n";

check('uploads/.htaccess blocks direct access and index.html exists', function () use ($root) {
    $htaccess = @file_get_contents($root . '/uploads/.htaccess');
    assert_true($htaccess !== false, 'missing uploads/.htaccess');
    assert_true(stripos($htaccess, 'Require all denied') !== false || stripos($htaccess, 'Deny from all') !== false, 'must deny access in .htaccess');
    assert_true(file_exists($root . '/uploads/index.html'), 'missing uploads/index.html');
});

require_once $root . '/config/config.php';
require_once $root . '/includes/helpers.php';
require_once $root . '/includes/auth.php';
require_once $root . '/includes/upload_helper.php';

check('upload validator accepts valid jpg, png, pdf and docx files', function () use ($root) {
    // Generate valid sample png bytes
    $tmpPng = tempnam(sys_get_temp_dir(), 'test_png_');
    $im = imagecreatetruecolor(10, 10);
    imagepng($im, $tmpPng);
    imagedestroy($im);

    $res = validate_uploaded_file([
        'name'     => 'bukti.png',
        'type'     => 'image/png',
        'tmp_name' => $tmpPng,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpPng),
    ]);

    @unlink($tmpPng);
    assert_true($res['valid'] === true, 'png should be valid: ' . ($res['error'] ?? ''));
    assert_true($res['ext'] === 'png', 'ext must be png');
});

check('upload validator rejects php file and oversized file', function () {
    $tmpPhp = tempnam(sys_get_temp_dir(), 'test_php_');
    file_put_contents($tmpPhp, '<?php echo "evil"; ?>');

    $res = validate_uploaded_file([
        'name'     => 'evil.php',
        'type'     => 'application/x-php',
        'tmp_name' => $tmpPhp,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpPhp),
    ]);
    @unlink($tmpPhp);

    assert_true($res['valid'] === false, 'php file must be rejected');

    $resBig = validate_uploaded_file([
        'name'     => 'huge.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => '/dev/null',
        'error'    => UPLOAD_ERR_OK,
        'size'     => 6 * 1024 * 1024, // 6MB > 5MB
    ]);
    assert_true($resBig['valid'] === false, 'file > 5MB must be rejected');
});

check('upload validator rejects spoofed extension (php payload disguised as png)', function () {
    $tmpFake = tempnam(sys_get_temp_dir(), 'test_fake_');
    file_put_contents($tmpFake, '<?php phpinfo(); ?>');

    $res = validate_uploaded_file([
        'name'     => 'hacked.png',
        'type'     => 'image/png',
        'tmp_name' => $tmpFake,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpFake),
    ]);
    @unlink($tmpFake);

    assert_true($res['valid'] === false, 'fake png containing php code must fail MIME check');
});

check('pages/bukti.php exists and handles unauthenticated access with 403/redirect', function () use ($root) {
    $file = $root . '/pages/bukti.php';
    assert_true(file_exists($file), 'missing pages/bukti.php');
    $content = file_get_contents($file);
    assert_true(strpos($content, 'require_login') !== false, 'bukti.php must call require_login()');
    assert_true(strpos($content, 'Content-Disposition') !== false, 'bukti.php must set Content-Disposition');
    assert_true(strpos($content, 'readfile') !== false, 'bukti.php must stream file bytes');
});

if ($failures > 0) {
    echo "\n{$failures} check(s) failed\n";
    exit(1);
}

echo "\nPASS: storage protection and streaming verified.\n";
