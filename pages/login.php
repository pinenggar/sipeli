<?php
/**
 * Admin login page.
 */

require_once __DIR__ . '/../includes/auth.php';

start_app_session();

if (is_logged_in()) {
    redirect(url('pages/dashboard.php'));
}

$error = null;
$username = '';
$next = $_GET['next'] ?? $_POST['next'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (login_is_locked_out()) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam beberapa menit.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (attempt_login($username, $password)) {
        $target = url('pages/dashboard.php');
        if ($next !== '' && str_starts_with($next, '/')) {
            $target = $next;
        }
        flash('success', 'Selamat datang, ' . $username . '.');
        redirect($target);
    } else {
        $left = login_attempts_left();
        $error = 'Username atau password salah.';
        if ($left > 0 && $left <= 3) {
            $error .= " Sisa percobaan: {$left}.";
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📋</text></svg>">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <div class="auth-brand">
            <div class="auth-brand-mark">S</div>
            <h1><?= e(APP_NAME) ?></h1>
            <p>Sistem Pendataan Perizinan<br><?= e(APP_SUBTITLE) ?></p>
            <ul class="auth-points">
                <li><span class="dot"></span> Catat izin beserta bukti dokumen</li>
                <li><span class="dot"></span> Kelompokkan otomatis per tanggal acara</li>
                <li><span class="dot"></span> Rekap &amp; cetak laporan PDF</li>
            </ul>
        </div>

        <div class="auth-card">
            <div class="auth-card-head">
                <h2>Masuk ke akun admin</h2>
                <p>Gunakan kredensial yang diberikan pengelola.</p>
            </div>

            <?php if ($error !== null): ?>
                <div class="alert alert-danger" role="alert">
                    <span class="alert-icon" aria-hidden="true">!</span>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('pages/login.php')) ?>" autocomplete="on" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>"
                           placeholder="admin" required autofocus autocomplete="username">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="field-password">
                        <input type="password" id="password" name="password" placeholder="••••••••"
                               required autocomplete="current-password">
                        <button type="button" class="btn-eye" data-toggle-password="#password"
                                aria-label="Tampilkan password">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p class="auth-hint">Default: <code>admin</code> / <code>admin123</code> — segera ganti setelah dipakai.</p>
        </div>
    </div>
    <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
