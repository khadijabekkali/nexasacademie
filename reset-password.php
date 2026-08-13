<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$reset = $token !== '' ? find_valid_password_reset($token) : null;
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $error = 'Session expirée. Merci de réessayer.';
    } elseif (!$reset) {
        $error = 'Ce lien de réinitialisation est invalide ou a expiré.';
    } else {
        $pw1 = $_POST['password'] ?? '';
        $pw2 = $_POST['password_confirm'] ?? '';
        if (strlen($pw1) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($pw1 !== $pw2) {
            $error = 'Les mots de passe ne correspondent pas.';
        } else {
            complete_password_reset((int) $reset['id'], (int) $reset['user_id'], $pw1);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>Réinitialiser le mot de passe — Nexas Académie</title>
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

      <h2>Nouveau mot de passe</h2>

      <?php if ($success): ?>
        <p class="sub">Votre mot de passe a été mis à jour.</p>
        <a href="login.php" class="btn btn-gold btn-block mt-16">Se connecter</a>
      <?php elseif (!$reset): ?>
        <p class="sub">Ce lien de réinitialisation est invalide ou a expiré.</p>
        <a href="forgot-password.php" class="btn btn-gold btn-block mt-16">Demander un nouveau lien</a>
      <?php else: ?>
        <p class="sub">Choisissez un nouveau mot de passe pour votre compte.</p>
        <?php if ($error): ?>
          <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>
        <form method="post" action="reset-password.php">
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
          <div class="field">
            <label>Nouveau mot de passe</label>
            <input type="password" name="password" placeholder="••••••••" required minlength="8">
          </div>
          <div class="field">
            <label>Confirmer le mot de passe</label>
            <input type="password" name="password_confirm" placeholder="••••••••" required minlength="8">
          </div>
          <button type="submit" class="btn btn-gold btn-block">Réinitialiser le mot de passe</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
</body>
</html>
