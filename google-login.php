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

$state = google_oauth_new_state();
header('Location: ' . google_oauth_authorize_url($state));
exit;
