<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $error = 'Session expirée. Merci de réessayer.';
    } elseif (honeypot_triggered()) {
        // Same generic success as a real request — never reveal to an
        // automated submitter which anti-spam mechanism caught it.
        $sent = true;
    } else {
        $email = trim(strtolower($_POST['email'] ?? ''));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse e-mail invalide.';
        } else {
            $limit = rate_limit_check('forgot_password', $ip, $email);
            if ($limit['limited']) {
                // Same generic wording either way — a rate-limit-specific
                // message here would still leak "this email/IP is active"
                // information, so keep the wait time only.
                $error = "Trop de demandes. Réessayez dans {$limit['wait_minutes']} minute(s).";
            } else {
                rate_limit_record('forgot_password', $ip, $email);
                // Always succeeds from the visitor's point of view — never
                // reveal whether an account exists for this address.
                start_password_reset($email);
                $sent = true;
            }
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
<title>Mot de passe oublié — Nexas Académie</title>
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

      <h2>Mot de passe oublié</h2>
      <p class="sub">Indiquez votre e-mail, nous vous enverrons un lien pour réinitialiser votre mot de passe.</p>

      <?php if ($sent): ?>
        <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
          Si un compte existe pour cette adresse, un e-mail de réinitialisation vient d'être envoyé.
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="post" action="forgot-password.php">
        <?= csrf_field() ?>
        <?= honeypot_field() ?>
        <div class="field">
          <label>Votre e-mail</label>
          <input type="email" name="email" placeholder="vous@exemple.com" required>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Envoyer le lien de réinitialisation</button>
      </form>

      <p class="auth-switch">Vous vous souvenez de votre mot de passe ? <a href="login.php">Se connecter</a></p>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
</body>
</html>
