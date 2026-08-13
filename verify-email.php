<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';

$token = $_GET['token'] ?? '';
$success = $token !== '' && verify_email_token($token);
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>Vérification de l'e-mail — Nexas Académie</title>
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

      <?php if ($success): ?>
        <h2>E-mail confirmé ✓</h2>
        <p class="sub">Votre adresse e-mail est vérifiée. Votre compte est maintenant pleinement actif.</p>
      <?php else: ?>
        <h2>Lien invalide ou expiré</h2>
        <p class="sub">Ce lien de vérification n'est plus valable. Connectez-vous pour en demander un nouveau, ou contactez l'équipe si le problème persiste.</p>
      <?php endif; ?>

      <a href="<?= current_user() ? 'dashboard.php' : 'login.php' ?>" class="btn btn-gold btn-block mt-16">
        <?= current_user() ? 'Aller au tableau de bord' : 'Se connecter' ?>
      </a>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
</body>
</html>
