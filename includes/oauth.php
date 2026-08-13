<?php
/**
 * Nexas Académie — Google OAuth 2.0 (authorization code flow).
 *
 * Zero-dependency by design (same philosophy as includes/mailer.php's
 * raw-socket SMTP client — no Composer/Google API client library):
 * plain HTTPS requests via file_get_contents() + a stream context
 * (requires allow_url_fopen, enabled by default on virtually every PHP
 * install). Requires config.php (app_base_url()) to be loaded first.
 *
 * Required environment variables (see .env.example) — never hardcoded:
 *   GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET
 * Optional: GOOGLE_REDIRECT_URI (defaults to APP_BASE_URL + /google-callback.php)
 *
 * Identity is never trusted from the client: google-callback.php only
 * ever uses the profile Google's own userinfo endpoint returns for the
 * access token it issued during the server-to-server code exchange —
 * nothing from the browser's redirect back is treated as identity data
 * except the opaque authorization `code` and the `state` CSRF nonce.
 */

define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');

function google_oauth_configured(): bool
{
    return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

function google_redirect_uri(): string
{
    $override = getenv('GOOGLE_REDIRECT_URI');
    return $override !== false && $override !== '' ? $override : (app_base_url() . '/google-callback.php');
}

/** Generates and stores a fresh one-time state token, returns it. */
function google_oauth_new_state(): string
{
    $state = bin2hex(random_bytes(32));
    $_SESSION['oauth_state'] = $state;
    $_SESSION['oauth_state_created'] = time();
    return $state;
}

/**
 * Validates a returned state against the one stored for this session,
 * then consumes it (single use) regardless of outcome.
 */
function google_oauth_validate_state(?string $returned): bool
{
    $expected = $_SESSION['oauth_state'] ?? null;
    $createdAt = $_SESSION['oauth_state_created'] ?? 0;
    unset($_SESSION['oauth_state'], $_SESSION['oauth_state_created']);

    if (!$expected || !$returned || !hash_equals($expected, $returned)) {
        return false;
    }
    // 10-minute window — the user is expected to complete the Google
    // consent screen promptly.
    return (time() - $createdAt) <= 600;
}

function google_oauth_authorize_url(string $state): string
{
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => google_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'prompt' => 'select_account',
        'access_type' => 'online',
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

/** POSTs form-encoded data to a URL and returns the decoded JSON body, or null on any failure. */
function oauth_http_post_json(string $url, array $fields, array $extraHeaders = []): ?array
{
    $body = http_build_query($fields);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", array_merge(
                ['Content-Type: application/x-www-form-urlencoded', 'Content-Length: ' . strlen($body)],
                $extraHeaders
            )),
            'content' => $body,
            'timeout' => 15,
            'ignore_errors' => true,
        ],
    ]);
    $response = @file_get_contents($url, false, $context);
    $status = google_oauth_last_status($http_response_header ?? []);
    if ($response === false || $status !== 200) {
        return null;
    }
    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

/** GETs a URL with extra headers and returns the decoded JSON body, or null on any failure. */
function oauth_http_get_json(string $url, array $extraHeaders = []): ?array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $extraHeaders),
            'timeout' => 15,
            'ignore_errors' => true,
        ],
    ]);
    $response = @file_get_contents($url, false, $context);
    $status = google_oauth_last_status($http_response_header ?? []);
    if ($response === false || $status !== 200) {
        return null;
    }
    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

/** Extracts the HTTP status code from PHP's $http_response_header array. */
function google_oauth_last_status(array $headers): int
{
    foreach ($headers as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) {
            return (int) $m[1];
        }
    }
    return 0;
}

/** Exchanges an authorization code for tokens. Returns the token response or null on failure. */
function google_oauth_exchange_code(string $code): ?array
{
    $data = oauth_http_post_json('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => google_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]);
    return $data && !empty($data['access_token']) ? $data : null;
}

/**
 * Fetches the verified profile for an access token directly from
 * Google — this, not anything in the browser's redirect, is the only
 * source of truth for the user's identity.
 */
function google_oauth_fetch_userinfo(string $accessToken): ?array
{
    $data = oauth_http_get_json(
        'https://www.googleapis.com/oauth2/v3/userinfo',
        ['Authorization: Bearer ' . $accessToken]
    );
    return $data && !empty($data['sub']) && !empty($data['email']) ? $data : null;
}
