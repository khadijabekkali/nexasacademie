<?php
/**
 * Nexas Académie — CSRF protection.
 * Requires config.php to be loaded first (session already started).
 *
 * Every state-changing request (classic <form method=post> submits and
 * fetch() calls from api/*.php) must carry a valid token:
 *   - Classic forms: csrf_field() prints a hidden input.
 *   - fetch() calls: js/main.js reads <meta name="csrf-token"> and attaches
 *     it as the X-CSRF-Token header to every non-GET request automatically.
 */

/** Returns the current session's CSRF token, generating one on first use. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Prints a hidden <input> carrying the CSRF token, for classic HTML forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/** Constant-time comparison of a submitted token against the session's. */
function csrf_valid(?string $submitted): bool
{
    if (!$submitted || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Extracts the submitted token from either a form field or the
 * X-CSRF-Token header (used by fetch-based JSON API calls).
 */
function csrf_submitted_token(): ?string
{
    if (!empty($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $name => $value) {
        if (strcasecmp($name, 'X-CSRF-Token') === 0) {
            return $value;
        }
    }
    return $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
}

/**
 * API guard: call at the top of every POST branch in api/*.php.
 * Responds 403 JSON and stops execution if the token is missing/invalid.
 */
function require_csrf(): void
{
    if (!csrf_valid(csrf_submitted_token())) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Jeton de sécurité invalide ou expiré. Rechargez la page et réessayez.']);
        exit;
    }
}

/**
 * Classic-form guard: call at the top of a POST handler in a page like
 * login.php/register.php. Returns true/false instead of exiting, so the
 * caller can re-render the form with a friendly error message.
 */
function csrf_check_form(): bool
{
    return csrf_valid($_POST['csrf_token'] ?? null);
}
