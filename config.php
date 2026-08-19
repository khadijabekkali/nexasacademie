<?php
/**
 * Nexas Académie — Database configuration.
 *
 * Secrets come from real environment variables first (set these on your
 * host / in your process manager for production). A `.env` file in the
 * project root is loaded as a convenience for local development only —
 * copy `.env.example` to `.env` and fill it in. Never commit `.env`
 * (it's in .gitignore). If neither is present, the constants below are
 * used as a last-resort fallback so the app still runs out of the box
 * against the demo database created by db/schema.sql.
 */

$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'nexabown_nexas_academie');
define('DB_USER', getenv('DB_USER') ?: 'nexabown_nexas_user');
define('DB_PASS', getenv('DB_PASS') ?: 'ayyoub1nexas');
define('DB_CHARSET', 'utf8mb4');

// Used by includes/mailer.php (verification / password-reset emails).
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'no-reply@nexasacademie.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'Nexas Académie');
define('APP_BASE_URL', getenv('APP_BASE_URL') ?: '');

// 'production' (default) hides PHP errors from visitors and only logs
// them; 'development' shows them inline. Never leave this as
// 'development' on a real deployment — stack traces can leak file paths
// and, in some cases, query fragments.
define('APP_ENV', getenv('APP_ENV') ?: 'production');

error_reporting(E_ALL);
ini_set('log_errors', '1');
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
}

// Route PHP's own error log to a file under our control (blocked from the
// browser by logs/.htaccess) when the directory is writable, instead of
// relying on the host's default SAPI log location.
$logDir = __DIR__ . '/logs';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php-error.log');
}

require_once __DIR__ . '/includes/errors.php';

/**
 * Returns a shared PDO connection (created once per request).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        log_exception($e, 'db-connect');
        http_response_code(500);
        die('Une erreur est survenue. Veuillez réessayer plus tard.');
    }

    return $pdo;
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
