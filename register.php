<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$registerError = '';
if (!empty($_GET['oauth_error'])) {
    $registerError = $_GET['oauth_error'] === 'not_configured'
        ? 'La connexion avec Google n\'est pas encore configurée sur cette plateforme.'
        : 'La connexion avec Google a échoué. Merci de réessayer ou de créer votre compte par e-mail.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $registerError = 'Session expirée. Merci de réessayer.';
    } elseif (honeypot_triggered()) {
        // Silently behave as if registration succeeded — never reveal to
        // an automated submitter which anti-spam mechanism caught it.
        header('Location: login.php');
        exit;
    } else {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $emailAttempt = trim(strtolower($_POST['email'] ?? ''));
    $limit = rate_limit_check('register', $ip, $emailAttempt);
    if ($limit['limited']) {
        $registerError = "Trop de tentatives d'inscription. Réessayez dans {$limit['wait_minutes']} minute(s).";
    } else {
    rate_limit_record('register', $ip, $emailAttempt);
    $pw1 = $_POST['password'] ?? '';
    $pw2 = $_POST['password_confirm'] ?? '';
    if ($pw1 !== $pw2) {
        $registerError = 'Les mots de passe ne correspondent pas.';
    } else {
        $result = register_user($_POST['name'] ?? '', $_POST['email'] ?? '', $pw1);
        if ($result['ok']) {
            // Auto-login right away; account is usable immediately, while
            // a real verification e-mail + the admin oversight queue both
            // track email confirmation in the background.
            attempt_login($_POST['email'], $pw1);
            header('Location: dashboard.php');
            exit;
        }
        $registerError = $result['error'];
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
<title>Créer un compte — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="auth-shell">
  <div class="auth-visual">
    <img src="https://picsum.photos/seed/mentor-desk-laptop-books/900/1200" alt="Nexas Académie">
    <div class="auth-visual-content">
      <a href="index.php" class="nexas-brand" style="color:#fff;">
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
        <span class="nexas-word">
          <span class="nexas-name" style="color:#fff;">NEXAS</span>
          <span class="nexas-sub">ACADÉMIE</span>
        </span>
      </a>

      <div>
        <div class="auth-quote">
          <p data-i18n="auth_quote2">« Enfin livré un vrai projet au lieu d'un énième tutoriel. C'est toute la différence. »</p>
          <div class="who">
            <img src="https://picsum.photos/seed/amine-portrait/80/80" alt="Amine M.">
            <div><h5>Amine M.</h5><span data-i18n="course3_title">Développement Web Complet</span></div>
          </div>
        </div>
        <div class="auth-stats-mini mt-24">
          <div><div class="num">100+</div><div class="lbl" data-i18n="hero_stat3">Ressources</div></div>
          <div><div class="num">50+</div><div class="lbl" data-i18n="hero_stat2">Leçons vidéo</div></div>
          <div><div class="num">4.9/5</div><div class="lbl" data-i18n="hero_stat5">Note</div></div>
        </div>
      </div>
    </div>
  </div>

  <div class="auth-form-side">
    <div class="auth-topbar">
      <button class="theme-toggle" type="button" aria-label="Toggle theme">
        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8Z"/></svg>
      </button>
      <div class="lang-switch">
        <button class="lang-btn" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18Z"/></svg>
          <span class="lang-label">FR</span>
          <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="lang-menu">
          <button data-lang="fr" class="active">Français</button>
          <button data-lang="en">English</button>
          <button data-lang="ar">العربية</button>
        </div>
      </div>
    </div>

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
        <span class="nexas-word">
          <span class="nexas-name">NEXAS</span>
          <span class="nexas-sub">ACADÉMIE</span>
        </span>
      </a>

      <h2 data-i18n="register_title">Créez votre compte</h2>
      <p class="sub" data-i18n="register_sub">Rejoignez plus de 5 000 étudiants et commencez à apprendre dès aujourd'hui.</p>

      <?php if ($registerError): ?>
        <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
          <?= htmlspecialchars($registerError) ?>
        </div>
      <?php endif; ?>

      <a href="google-login.php" class="social-btn" id="googleAuthBtn">
        <svg viewBox="0 0 24 24"><path fill="#EA4335" d="M12 10.2v3.9h5.5c-.24 1.35-1.68 3.96-5.5 3.96-3.31 0-6-2.74-6-6.12s2.69-6.12 6-6.12c1.88 0 3.14.8 3.86 1.49l2.63-2.53C16.9 3.24 14.7 2.24 12 2.24 6.9 2.24 2.76 6.4 2.76 11.5S6.9 20.76 12 20.76c6.93 0 8.96-4.86 8.96-7.4 0-.5-.05-.87-.12-1.24H12Z"/></svg>
        <span data-i18n="auth_google" id="googleAuthBtnLabel">Continuer avec Google</span>
      </a>

      <div class="auth-divider" data-i18n="auth_or">ou par e-mail</div>

      <form id="registerForm" method="post" action="register.php">
        <?= csrf_field() ?>
        <?= honeypot_field() ?>
        <div class="field">
          <label data-i18n="form_name_label">Votre nom</label>
          <input type="text" name="name" placeholder="Khadija Bekkali" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label data-i18n="form_email_label">Votre e-mail</label>
          <input type="email" name="email" placeholder="vous@exemple.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label data-i18n="login_password_label">Mot de passe</label>
          <div class="password-field">
            <input type="password" name="password" id="regPw" placeholder="••••••••" required minlength="8">
            <button type="button" class="password-toggle" data-target="regPw" aria-label="Afficher le mot de passe">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <div class="field-hint" data-i18n="register_pw_hint">8 caractères minimum.</div>
        </div>
        <div class="field">
          <label data-i18n="register_confirm_label">Confirmer le mot de passe</label>
          <div class="password-field">
            <input type="password" name="password_confirm" id="regPw2" placeholder="••••••••" required minlength="8">
            <button type="button" class="password-toggle" data-target="regPw2" aria-label="Afficher le mot de passe">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <div class="terms-row">
          <input type="checkbox" required id="termsCheck">
          <label for="termsCheck" data-i18n="register_terms">J'accepte les <a href="#">conditions d'utilisation</a> et la <a href="#">politique de confidentialité</a>.</label>
        </div>
        <button type="submit" class="btn btn-gold btn-block" id="registerBtn" data-i18n="register_submit">Créer mon compte</button>
      </form>

      <p class="auth-switch"><span data-i18n="register_switch_pre">Vous avez déjà un compte ? </span><a href="login.php" data-i18n="register_switch_link">Se connecter</a></p>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.target);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });
  const form = document.getElementById('registerForm');
  if (form) {
    form.addEventListener('submit', e => {
      const pw1 = document.getElementById('regPw');
      const pw2 = document.getElementById('regPw2');
      if (pw1.value !== pw2.value) {
        e.preventDefault();
        pw2.style.borderColor = 'var(--red)';
        pw2.focus();
        return;
      }
      const btn = document.getElementById('registerBtn');
      btn.textContent = '...';
      btn.disabled = true;
      // form submits normally to register.php (PHP creates the account server-side)
    });
  }
  const googleBtn = document.getElementById('googleAuthBtn');
  if (googleBtn) {
    googleBtn.addEventListener('click', () => {
      document.getElementById('googleAuthBtnLabel').textContent = 'Redirection vers Google...';
      googleBtn.style.pointerEvents = 'none';
      googleBtn.style.opacity = '.7';
      // navigates normally to google-login.php (PHP starts the OAuth redirect)
    });
  }
});
</script>
</body>
</html>
