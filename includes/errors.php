<?php
/**
 * Nexas Académie — centralized exception logging and generic API error
 * responses. Requires config.php to be loaded first.
 *
 * Nothing in here ever sends $e->getMessage(), a SQL fragment, a file
 * path, or any other internal detail to the client — that only ever goes
 * to the server-side log. The client always gets a short, generic,
 * user-facing message.
 */

/** Logs full exception detail server-side (never sent to the client). */
function log_exception(Throwable $e, string $context = ''): void
{
    $user = $_SESSION['user_id'] ?? 'guest';
    $line = sprintf(
        '[%s] %s%s: %s in %s:%d | user=%s ip=%s uri=%s',
        date('Y-m-d H:i:s'),
        $context !== '' ? "$context " : '',
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $user,
        $_SERVER['REMOTE_ADDR'] ?? '-',
        $_SERVER['REQUEST_URI'] ?? '-'
    );
    error_log($line . "\n" . $e->getTraceAsString());
}

/**
 * Logs the exception server-side and sends a generic JSON error response.
 * Call this from an API endpoint's catch block instead of echoing
 * $e->getMessage() directly.
 */
function api_error_response(Throwable $e, string $context = '', int $status = 500): void
{
    log_exception($e, $context);
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => 'Une erreur est survenue. Veuillez réessayer plus tard.']);
}

/**
 * Structured application event log — for security/audit-relevant events
 * (payment approvals, moderation actions, anti-spam rejections, ...).
 * One JSON line per event in logs/app.log (blocked from the browser by
 * logs/.htaccess, same as php-error.log). Never include passwords,
 * tokens, or other secrets in $context.
 */
function app_log(string $event, array $context = []): void
{
    $line = json_encode([
        'time' => date('c'),
        'event' => $event,
        'user_id' => $_SESSION['user_id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        'context' => $context,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $logDir = __DIR__ . '/../logs';
    if (is_dir($logDir) && is_writable($logDir)) {
        @file_put_contents($logDir . '/app.log', $line . "\n", FILE_APPEND | LOCK_EX);
    } else {
        error_log('[app] ' . $line);
    }
}
