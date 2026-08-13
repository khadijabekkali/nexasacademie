<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/oauth.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

if (!google_oauth_configured()) {
    header('Location: login.php?oauth_error=not_configured');
    exit;
}

// The user denied consent, or Google reported some other error.
if (!empty($_GET['error'])) {
    app_log('oauth_google_denied', ['error' => (string) $_GET['error']]);
    header('Location: login.php?oauth_error=denied');
    exit;
}

$code = $_GET['code'] ?? '';
$returnedState = $_GET['state'] ?? '';

// The state check is this flow's CSRF protection — it must happen
// before the code is used for anything.
if (!$code || !google_oauth_validate_state($returnedState)) {
    app_log('oauth_google_state_mismatch', []);
    header('Location: login.php?oauth_error=state');
    exit;
}

$tokens = google_oauth_exchange_code($code);
if (!$tokens || empty($tokens['access_token'])) {
    app_log('oauth_google_exchange_failed', []);
    header('Location: login.php?oauth_error=exchange');
    exit;
}

// Identity comes only from Google's own userinfo endpoint for the
// access token just issued — never from anything in this request that
// the browser could have supplied directly.
$profile = google_oauth_fetch_userinfo($tokens['access_token']);
if (!$profile) {
    app_log('oauth_google_userinfo_failed', []);
    header('Location: login.php?oauth_error=profile');
    exit;
}
if (empty($profile['email_verified'])) {
    app_log('oauth_google_unverified_email', []);
    header('Location: login.php?oauth_error=unverified');
    exit;
}

$result = complete_google_login((string) $profile['sub'], (string) $profile['email'], (string) ($profile['name'] ?? ''));
if (!$result['ok']) {
    app_log('oauth_google_login_failed', ['reason' => $result['error']]);
    header('Location: login.php?oauth_error=account');
    exit;
}

app_log('oauth_google_login_success', ['role' => $result['role']]);

if ($result['must_change_password']) {
    header('Location: change-password.php');
    exit;
}
header('Location: ' . ($result['role'] === 'admin' ? 'admin.php' : 'dashboard.php'));
exit;
