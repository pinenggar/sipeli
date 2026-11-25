<?php
/**
 * Session, CSRF protection, and admin authentication.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCKOUT_SECONDS = 300;

/**
 * Start the app session with hardened cookie flags.
 */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent()) {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        return;
    }

    if (PHP_SAPI !== 'cli') {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_start();
}

/**
 * Is an admin currently logged in?
 */
function is_logged_in(): bool
{
    start_app_session();
    return isset($_SESSION['admin']['id']);
}

/**
 * Guard for every internal page. Redirects to login when unauthenticated.
 */
function require_login(): void
{
    start_app_session();

    if (is_logged_in()) {
        return;
    }

    $next = $_SERVER['REQUEST_URI'] ?? '';
    $target = url('pages/login.php');
    if ($next !== '') {
        $target .= '?next=' . urlencode($next);
    }
    redirect($target);
}

/**
 * Current CSRF token for this session.
 */
function csrf_token(): string
{
    start_app_session();

    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

/**
 * Validate a submitted CSRF token in constant time.
 */
function verify_csrf(?string $token): bool
{
    start_app_session();

    if (empty($_SESSION['_csrf']) || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['_csrf'], $token);
}

/**
 * Hidden CSRF input for forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Abort the request when the CSRF token is missing or wrong.
 */
function require_csrf(): void
{
    if (verify_csrf($_POST['_csrf'] ?? null)) {
        return;
    }

    http_response_code(419);
    echo '<!doctype html><meta charset="utf-8"><title>Sesi kedaluwarsa</title>'
        . '<div style="font-family:system-ui;padding:3rem;text-align:center">'
        . '<h1>Sesi kedaluwarsa</h1><p>Token keamanan tidak valid. Silakan muat ulang halaman.</p>'
        . '<a href="' . e(url('pages/dashboard.php')) . '">Kembali ke dashboard</a></div>';
    exit;
}

/**
 * How many failed attempts remain before lockout.
 */
function login_attempts_left(): int
{
    start_app_session();
    $used = (int) ($_SESSION['_login_attempts'] ?? 0);
    return max(0, LOGIN_MAX_ATTEMPTS - $used);
}

/**
 * Is this session currently locked out?
 */
function login_is_locked_out(): bool
{
    start_app_session();

    $lockedUntil = (int) ($_SESSION['_login_locked_until'] ?? 0);
    if ($lockedUntil === 0) {
        return false;
    }

    if (time() >= $lockedUntil) {
        unset($_SESSION['_login_locked_until'], $_SESSION['_login_attempts']);
        return false;
    }

    return true;
}

/**
 * Verify credentials and open the admin session.
 */
function attempt_login(string $username, string $password): bool
{
    start_app_session();

    if (login_is_locked_out()) {
        return false;
    }

    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare('SELECT id, username, password FROM admin WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $username]);
    $admin = $stmt->fetch();

    $valid = $admin !== false && password_verify($password, $admin['password']);

    if (!$valid) {
        $_SESSION['_login_attempts'] = (int) ($_SESSION['_login_attempts'] ?? 0) + 1;
        if ($_SESSION['_login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
            $_SESSION['_login_locked_until'] = time() + LOGIN_LOCKOUT_SECONDS;
        }
        return false;
    }

    unset($_SESSION['_login_attempts'], $_SESSION['_login_locked_until']);
    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['admin'] = [
        'id'       => (int) $admin['id'],
        'username' => $admin['username'],
        'login_at' => date('Y-m-d H:i:s'),
    ];

    return true;
}

/**
 * Destroy the admin session.
 */
function logout_user(): void
{
    start_app_session();

    unset($_SESSION['admin']);
    $_SESSION = [];

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
