<?php
/**
 * Nexas Académie — Authentication helpers.
 * Requires config.php to be loaded first (for db() and the session).
 */

require_once __DIR__ . '/mailer.php';

/**
 * Attempts to register a new student account.
 * Returns ['ok' => true, 'user_id' => int] or ['ok' => false, 'error' => string].
 */
function register_user(string $name, string $email, string $password): array
{
    $name  = trim($name);
    $email = trim(strtolower($email));

    if ($name === '' || $email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Tous les champs sont obligatoires.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Adresse e-mail invalide.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Le mot de passe doit contenir au moins 8 caractères.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['ok' => false, 'error' => 'Un compte existe déjà avec cet e-mail.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $seed = preg_replace('/[^a-z0-9\-]/', '-', strtolower($name));

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, status, email_verified, avatar_seed)
         VALUES (?, ?, ?, "student", "active", 0, ?)'
    );
    $stmt->execute([$name, $email, $hash, $seed]);
    $userId = (int) $pdo->lastInsertId();

    // Secondary manual-approval step for the admin team's oversight queue
    // (kept alongside real email verification below, not instead of it).
    $stmt = $pdo->prepare(
        'INSERT INTO verifications (type, title, detail, user_id, status)
         VALUES ("account", "Nouveau compte étudiant", ?, ?, "pending")'
    );
    $stmt->execute(["Vérification d'e-mail pour {$name} ({$email}).", $userId]);

    send_verification_email($userId, $name, $email);

    return ['ok' => true, 'user_id' => $userId];
}

/** Login rate-limiting: at most this many failed attempts per email/IP within the window. */
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

/**
 * Checks whether the given email/IP pair is currently locked out from
 * logging in due to too many recent failed attempts.
 * Returns ['locked' => bool, 'wait_minutes' => int].
 */
function login_lockout_status(string $email, string $ip): array
{
    $window = (int) LOGIN_WINDOW_MINUTES;
    $stmt = db()->prepare(
        "SELECT COUNT(*), MAX(attempted_at) FROM login_attempts
         WHERE (email = ? OR ip_address = ?) AND attempted_at > (NOW() - INTERVAL {$window} MINUTE)"
    );
    $stmt->execute([$email, $ip]);
    [$count, $lastAttempt] = $stmt->fetch(PDO::FETCH_NUM);

    if ((int) $count < LOGIN_MAX_ATTEMPTS) {
        return ['locked' => false, 'wait_minutes' => 0];
    }

    $unlockAt = strtotime((string) $lastAttempt) + $window * 60;
    $waitMinutes = max(1, (int) ceil(($unlockAt - time()) / 60));
    return ['locked' => true, 'wait_minutes' => $waitMinutes];
}

function record_failed_login(string $email, string $ip): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')->execute([$email, $ip]);
}

function clear_login_attempts(string $email, string $ip): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ? OR ip_address = ?')->execute([$email, $ip]);
}

// =====================================================================
// Generic rate limiting (register, forgot-password, ...)
// Same shape as the login_attempts throttle above, backed by the shared
// action_attempts table so every rate-limited action goes through one
// mechanism instead of a one-off table per endpoint.
// =====================================================================

/** action => [max attempts, window in minutes]. */
const RATE_LIMIT_RULES = [
    'register'        => ['max' => 6, 'window_minutes' => 60],
    'forgot_password' => ['max' => 4, 'window_minutes' => 30],
    'contact'         => ['max' => 8, 'window_minutes' => 60],
];

/**
 * Checks whether the given action is currently rate-limited for this
 * email/IP pair. Returns ['limited' => bool, 'wait_minutes' => int].
 */
function rate_limit_check(string $action, string $ip, ?string $email = null): array
{
    $rule = RATE_LIMIT_RULES[$action] ?? ['max' => 10, 'window_minutes' => 60];
    $window = (int) $rule['window_minutes'];

    $sql = "SELECT COUNT(*), MAX(attempted_at) FROM action_attempts
            WHERE action = ? AND (ip_address = ?" . ($email !== null && $email !== '' ? ' OR email = ?' : '') . ")
            AND attempted_at > (NOW() - INTERVAL {$window} MINUTE)";
    $params = [$action, $ip];
    if ($email !== null && $email !== '') {
        $params[] = $email;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    [$count, $lastAttempt] = $stmt->fetch(PDO::FETCH_NUM);

    if ((int) $count < $rule['max']) {
        return ['limited' => false, 'wait_minutes' => 0];
    }

    $unlockAt = strtotime((string) $lastAttempt) + $window * 60;
    $waitMinutes = max(1, (int) ceil(($unlockAt - time()) / 60));
    return ['limited' => true, 'wait_minutes' => $waitMinutes];
}

/** Records one attempt at a rate-limited action for this email/IP pair. */
function rate_limit_record(string $action, string $ip, ?string $email = null): void
{
    db()->prepare('INSERT INTO action_attempts (action, email, ip_address) VALUES (?, ?, ?)')
        ->execute([$action, $email !== '' ? $email : null, $ip]);
}

/**
 * Attempts to log a user in. On success, populates $_SESSION and returns
 * ['ok' => true, 'user' => array]. On failure, returns ['ok' => false, 'error' => string].
 */
function attempt_login(string $email, string $password): array
{
    $email = trim(strtolower($email));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    $lock = login_lockout_status($email, $ip);
    if ($lock['locked']) {
        return ['ok' => false, 'error' => "Trop de tentatives échouées. Réessayez dans {$lock['wait_minutes']} minute(s)."];
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        record_failed_login($email, $ip);
        return ['ok' => false, 'error' => 'E-mail ou mot de passe incorrect.'];
    }
    if ($user['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Ce compte est désactivé. Contactez un administrateur.'];
    }

    clear_login_attempts($email, $ip);

    // Self-healing: any account still using a previously-published demo
    // password gets flagged to change it immediately, regardless of when
    // this install was set up or which migrations it has run.
    if (in_array($password, LEGACY_DEMO_PASSWORDS, true) && empty($user['must_change_password'])) {
        $pdo->prepare('UPDATE users SET must_change_password = 1 WHERE id = ?')->execute([$user['id']]);
        $user['must_change_password'] = 1;
    }

    // Issue a fresh session ID at the moment of privilege change
    // (anonymous -> authenticated) so a session ID an attacker may have
    // fixed/observed before login can never be reused post-login.
    session_regenerate_id(true);

    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['avatar_seed'] = $user['avatar_seed'];
    $_SESSION['must_change_password'] = !empty($user['must_change_password']);

    $pdo->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);

    return ['ok' => true, 'user' => $user];
}

/** Plaintext passwords that must never remain valid once seen at login. */
const LEGACY_DEMO_PASSWORDS = ['Admin@2026'];

// =====================================================================
// Google OAuth login (see includes/oauth.php for the HTTP/token side).
// =====================================================================

/**
 * Completes a Google OAuth login given an already-verified identity
 * (the caller — google-callback.php — must only pass values it fetched
 * directly from Google's userinfo endpoint, never anything read from
 * the browser's redirect).
 *
 * Matches an existing account by google_id first, then by verified
 * email (linking the Google identity to it — safe, since the email is
 * Google-verified), or creates a new student account. Populates
 * $_SESSION exactly like attempt_login() on success — same session
 * shape, same downstream require_login()/require_admin() guards.
 *
 * Returns ['ok' => true, 'role' => .., 'must_change_password' => bool]
 * or ['ok' => false, 'error' => string].
 */
function complete_google_login(string $googleId, string $email, string $name): array
{
    $pdo = db();
    $email = trim(strtolower($email));
    $name = trim($name) !== '' ? trim($name) : $email;

    $stmt = $pdo->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch();

    if (!$user) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Prevent hijacking an account that's already linked to a
            // *different* Google identity via a stale/reused email match.
            if ($existing['google_id'] && $existing['google_id'] !== $googleId) {
                return ['ok' => false, 'error' => 'Ce compte est déjà associé à un autre compte Google.'];
            }
            $pdo->prepare('UPDATE users SET google_id = ?, oauth_provider = "google" WHERE id = ?')
                ->execute([$googleId, $existing['id']]);
            $user = $existing;
            $user['google_id'] = $googleId;
        } else {
            $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $seed = preg_replace('/[^a-z0-9\-]/', '-', strtolower($name)) ?: 'user';
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, status, email_verified, avatar_seed, google_id, oauth_provider)
                 VALUES (?,?,?,"student","active",1,?,?,"google")'
            );
            $stmt->execute([$name, $email, $hash, $seed, $googleId]);
            $userId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
        }
    }

    if ($user['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Ce compte est désactivé. Contactez un administrateur.'];
    }

    // Same session-fixation protection as attempt_login() — a fresh
    // session ID at the point of authentication.
    session_regenerate_id(true);

    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['avatar_seed'] = $user['avatar_seed'];
    $_SESSION['must_change_password'] = !empty($user['must_change_password']);

    $pdo->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);

    return ['ok' => true, 'role' => $user['role'], 'must_change_password' => !empty($user['must_change_password'])];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role'  => $_SESSION['user_role'],
        'avatar_seed' => $_SESSION['avatar_seed'] ?? 'user',
        'must_change_password' => !empty($_SESSION['must_change_password']),
    ];
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $letter = function_exists('mb_substr') ? mb_substr($p, 0, 1) : substr($p, 0, 1);
        $initials .= function_exists('mb_strtoupper') ? mb_strtoupper($letter) : strtoupper($letter);
    }
    return $initials !== '' ? $initials : '??';
}

/**
 * Redirects to login.php if no user is logged in, or to
 * change-password.php if the account has a forced password change
 * pending (pass $allowPendingPasswordChange = true from
 * change-password.php itself and logout.php to avoid a redirect loop).
 */
function require_login(bool $allowPendingPasswordChange = false): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ($user['must_change_password'] && !$allowPendingPasswordChange) {
        header('Location: change-password.php');
        exit;
    }
    touch_last_active($user['id']);
    return $user;
}

/**
 * Throttled "last active" touch — at most once every 5 minutes per
 * session, so we don't hit the DB on every single request.
 */
function touch_last_active(int $userId): void
{
    $now = time();
    if (!empty($_SESSION['_last_active_touch']) && ($now - $_SESSION['_last_active_touch']) < 300) {
        return;
    }
    $_SESSION['_last_active_touch'] = $now;
    db()->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$userId]);
}

/**
 * The platform has a single staff role: 'admin'. The Admin is the only
 * Mentor — there is no separate mentor role or mentor management system.
 */
function is_admin_role(string $role): bool
{
    return $role === 'admin';
}

/** Redirects to dashboard.php if the current user is not the Admin/Mentor. */
function require_admin(bool $allowPendingPasswordChange = false): array
{
    $user = require_login($allowPendingPasswordChange);
    if (!is_admin_role($user['role'])) {
        header('Location: dashboard.php');
        exit;
    }
    return $user;
}

/**
 * API-friendly guard: returns a JSON 401/403 response and stops execution
 * instead of redirecting (used by files under /api/). Every admin-only
 * API endpoint MUST call this — the frontend hiding a button is never
 * sufficient authorization on its own.
 */
function require_admin_api(): array
{
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Non authentifié.']);
        exit;
    }
    if (!is_admin_role($user['role'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Accès réservé à l\'administrateur/mentor.']);
        exit;
    }
    touch_last_active($user['id']);
    return $user;
}

/** Same as require_login() but for JSON API endpoints (401 instead of redirect). */
function require_login_api(): array
{
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Non authentifié.']);
        exit;
    }
    touch_last_active($user['id']);
    return $user;
}

/** Returns the id of the platform's Admin/Mentor (the one every student messages). */
function admin_user_id(): ?int
{
    static $id = null;
    if ($id !== null) {
        return $id;
    }
    $stmt = db()->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
    $row = $stmt->fetch();
    $id = $row ? (int) $row['id'] : 0;
    return $id ?: null;
}

/** Whether the given user is enrolled in the given course. */
function is_enrolled(int $userId, int $courseId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ? LIMIT 1');
    $stmt->execute([$userId, $courseId]);
    return (bool) $stmt->fetchColumn();
}

// =====================================================================
// Email verification
// =====================================================================

/** Creates a fresh verification token for the user and returns the raw (unhashed) token. */
function create_email_verification_token(int $userId): string
{
    $pdo = db();
    $pdo->prepare('DELETE FROM email_verifications WHERE user_id = ?')->execute([$userId]);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO email_verifications (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
    )->execute([$userId, hash('sha256', $token)]);

    return $token;
}

/** Sends the "verify your email" message for a freshly registered user. */
function send_verification_email(int $userId, string $name, string $email): void
{
    $token = create_email_verification_token($userId);
    $link = app_base_url() . '/verify-email.php?token=' . $token;
    $body = "Bonjour {$name},\n\n"
        . "Merci de confirmer votre adresse e-mail pour activer votre compte Nexas Académie :\n{$link}\n\n"
        . "Ce lien expire dans 24 heures. Si vous n'êtes pas à l'origine de cette inscription, ignorez cet e-mail.\n";
    send_mail($email, 'Confirmez votre e-mail — Nexas Académie', $body);
}

/**
 * Validates a raw verification token, marks the matching account as
 * verified, and consumes the token. Returns true on success.
 */
function verify_email_token(string $token): bool
{
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT id, user_id FROM email_verifications WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }

    $pdo->prepare('UPDATE users SET email_verified = 1 WHERE id = ?')->execute([$row['user_id']]);
    $pdo->prepare('DELETE FROM email_verifications WHERE id = ?')->execute([$row['id']]);
    return true;
}

// =====================================================================
// Password reset
// =====================================================================

/**
 * Starts a password-reset flow for the given email if an account exists
 * for it. Always safe to call even if the address is unknown — the
 * caller should show the same generic message either way, to avoid
 * leaking which emails have accounts.
 */
function start_password_reset(string $email): void
{
    $email = trim(strtolower($email));
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) {
        return;
    }

    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
    )->execute([$user['id'], hash('sha256', $token)]);

    $link = app_base_url() . '/reset-password.php?token=' . $token;
    $body = "Bonjour {$user['name']},\n\n"
        . "Une demande de réinitialisation de mot de passe a été effectuée pour votre compte Nexas Académie.\n"
        . "Cliquez sur ce lien pour choisir un nouveau mot de passe (valable 1 heure) :\n{$link}\n\n"
        . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail — votre mot de passe reste inchangé.\n";
    send_mail($email, 'Réinitialisation de votre mot de passe — Nexas Académie', $body);
}

/** Returns the password_resets row for a valid, unexpired token, or null. */
function find_valid_password_reset(string $token): ?array
{
    $stmt = db()->prepare(
        'SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Sets a new password for the user tied to a valid reset token and consumes it. */
function complete_password_reset(int $resetId, int $userId, string $newPassword): void
{
    $pdo = db();
    $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
        ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    $pdo->prepare('DELETE FROM password_resets WHERE id = ?')->execute([$resetId]);
}

// =====================================================================
// Password strength + self-service change (used by change-password.php,
// the forced first-login flow for the Admin and for accounts created by
// the Admin via the Users API).
// =====================================================================

/** Returns null if the password is acceptable, or a French error message. */
function password_strength_error(string $password): ?string
{
    if (strlen($password) < 10) {
        return 'Le mot de passe doit contenir au moins 10 caractères.';
    }
    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password)) {
        return 'Le mot de passe doit contenir des majuscules et des minuscules.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Le mot de passe doit contenir au moins un chiffre.';
    }
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        return 'Le mot de passe doit contenir au moins un caractère spécial.';
    }
    return null;
}

/** Sets a new password for a logged-in user and clears any forced-change flag. */
function change_own_password(int $userId, string $newPassword): void
{
    db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
        ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    $_SESSION['must_change_password'] = false;
}
