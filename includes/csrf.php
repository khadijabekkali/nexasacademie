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

/**
 * Honeypot anti-spam: a field real users never see or fill in, so any
 * submission with it non-empty is automated. Paired with the existing
 * rate limiting on register/contact/forgot-password — this alone isn't
 * meant to stop a targeted attacker, just cheap bulk spam bots.
 *
 * Deliberately named to look like a normal optional field (bots often
 * autofill anything resembling "website"/"url") and hidden off-screen
 * rather than via display:none, which some bots skip past.
 */
function honeypot_field(): string
{
    return '<div aria-hidden="true" style="position:absolute; left:-9999px; top:-9999px; height:0; width:0; overflow:hidden;">'
        . '<label for="hp_website">Laissez ce champ vide</label>'
        . '<input type="text" id="hp_website" name="hp_website" tabindex="-1" autocomplete="off">'
        . '</div>';
}

/**
 * Returns true if the honeypot field was filled in — the caller should
 * silently treat the submission as if it succeeded (same response as a
 * real success) rather than surfacing any error, so an automated
 * submitter can't tell which anti-spam mechanism caught it.
 */
function honeypot_triggered(): bool
{
    return trim($_POST['hp_website'] ?? '') !== '';
}
