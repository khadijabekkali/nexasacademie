<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Allow access even while a forced password change is pending — this is
// the one page that must stay reachable, or the account is locked out.
$user = require_login(true);

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $error = 'Session expirée. Merci de réessayer.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $pw1 = $_POST['password'] ?? '';
        $pw2 = $_POST['password_confirm'] ?? '';

        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            $error = 'Mot de passe actuel incorrect.';
        } elseif ($pw1 !== $pw2) {
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif ($strengthError = password_strength_error($pw1)) {
            $error = $strengthError;
        } else {
            change_own_password((int) $user['id'], $pw1);
            $success = true;
        }
    }
}

$dest = is_admin_role($user['role']) ? 'admin.php' : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>Changer le mot de passe — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="auth-shell" style="grid-template-columns:1fr;">
  <div class="auth-form-side" style="margin:0 auto;">
    <div class="auth-card">
      <a href="index.php" class="nexas-brand">
        <span class="nexas-mark">
          <svg viewBox="0 0 48 48">
            <circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/>
            <path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/>
            <path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/>
            <circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/>
            <path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/>
          </svg>
        </span>
        <span class="nexas-word"><span class="nexas-name">NEXAS</span><span class="nexas-sub">ACADÉMIE</span></span>
      </a>

      <h2>Changer le mot de passe</h2>

      <?php if ($success): ?>
        <p class="sub">Votre mot de passe a été mis à jour.</p>
        <a href="<?= htmlspecialchars($dest) ?>" class="btn btn-gold btn-block mt-16">Continuer</a>
      <?php else: ?>
        <?php if ($user['must_change_password']): ?>
          <p class="sub">Pour la sécurité de votre compte, vous devez choisir un nouveau mot de passe avant de continuer.</p>
        <?php else: ?>
          <p class="sub">Choisissez un nouveau mot de passe pour votre compte.</p>
        <?php endif; ?>
        <?php if ($error): ?>
          <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>
        <form method="post" action="change-password.php">
          <?= csrf_field() ?>
          <div class="field">
            <label>Mot de passe actuel</label>
            <input type="password" name="current_password" placeholder="••••••••" required>
          </div>
          <div class="field">
            <label>Nouveau mot de passe</label>
            <input type="password" name="password" placeholder="••••••••" required minlength="10">
          </div>
          <div class="field">
            <label>Confirmer le nouveau mot de passe</label>
            <input type="password" name="password_confirm" placeholder="••••••••" required minlength="10">
          </div>
          <div class="field-hint">Au moins 10 caractères, avec majuscule, minuscule, chiffre et caractère spécial.</div>
          <button type="submit" class="btn btn-gold btn-block mt-16">Mettre à jour le mot de passe</button>
        </form>
        <?php if (!$user['must_change_password']): ?>
          <p class="auth-switch"><a href="<?= htmlspecialchars($dest) ?>">Annuler</a></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
</body>
</html>
