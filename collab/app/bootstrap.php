<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Manila');

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

ini_set('log_errors', '1');
if (!is_dir(ROOT_PATH . '/storage/logs')) {
    @mkdir(ROOT_PATH . '/storage/logs', 0775, true);
}
ini_set('error_log', ROOT_PATH . '/storage/logs/php-error.log');

/* -------------------------------------------------------------------------
 | Base path + origin detection (works at localhost root or /subfolder)
 * ---------------------------------------------------------------------- */
if (APP_URL !== '') {
    $origin = rtrim(APP_URL, '/');
    $base   = (string) (parse_url($origin, PHP_URL_PATH) ?: '');
    $base   = rtrim($base, '/');
} else {
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $origin = $scheme . '://' . $host;
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $base   = ($script === '.' || $script === '/' || $script === '') ? '' : rtrim($script, '/');
}

define('BASE_PATH', $base);
define('APP_ORIGIN', $origin);

/* -------------------------------------------------------------------------
 | Session
 * ---------------------------------------------------------------------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = str_starts_with(APP_ORIGIN, 'https://');
    session_name('talabalita_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_PATH === '' ? '/' : BASE_PATH . '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* -------------------------------------------------------------------------
 | Security headers
 * ---------------------------------------------------------------------- */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

require ROOT_PATH . '/app/helpers.php';
require ROOT_PATH . '/app/mailer.php';
require ROOT_PATH . '/app/auth.php';
