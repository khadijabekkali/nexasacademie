<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$isAdmin = is_admin_role($currentUser['role']);
$pdo = db();

$profileError = '';
$profileSuccess = false;
$passwordError = '';
$passwordSuccess = false;
$prefsSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $profileError = 'Session expirée. Merci de réessayer.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'profile') {
            $name = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            if ($name === '' || mb_strlen($name) > 150) {
                $profileError = 'Nom invalide.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $profileError = 'Adresse e-mail invalide.';
            } else {
                $dupe = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
                $dupe->execute([$email, $currentUser['id']]);
                if ($dupe->fetch()) {
                    $profileError = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
                } else {
                    // Only name/email are writable here — role and status
                    // are never read from this form, so there is no path
                    // for a student to touch either.
                    $emailChanged = $email !== strtolower($currentUser['email']);
                    $pdo->prepare('UPDATE users SET name = ?, email = ?' . ($emailChanged ? ', email_verified = 0' : '') . ' WHERE id = ?')
                        ->execute([$name, $email, $currentUser['id']]);
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $currentUser['name'] = $name;
                    $currentUser['email'] = $email;
                    $currentInitials = user_initials($name);
                    $profileSuccess = true;
                }
            }
        } elseif ($formAction === 'password') {
            $current = $_POST['current_password'] ?? '';
            $pw1 = $_POST['password'] ?? '';
            $pw2 = $_POST['password_confirm'] ?? '';
            $hashStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $hashStmt->execute([$currentUser['id']]);
            $hash = $hashStmt->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) {
                $passwordError = 'Mot de passe actuel incorrect.';
            } elseif ($pw1 !== $pw2) {
                $passwordError = 'Les mots de passe ne correspondent pas.';
            } elseif ($strengthError = password_strength_error($pw1)) {
                $passwordError = $strengthError;
            } else {
                change_own_password((int) $currentUser['id'], $pw1);
                $passwordSuccess = true;
            }
        } elseif ($formAction === 'preferences') {
            $lang = $_POST['preferred_language'] ?? 'fr';
            $lang = in_array($lang, ['fr', 'en', 'ar'], true) ? $lang : 'fr';
            $notifyEmail = !empty($_POST['notify_email']) ? 1 : 0;
            $pdo->prepare('UPDATE users SET preferred_language = ?, notify_email = ? WHERE id = ?')
                ->execute([$lang, $notifyEmail, $currentUser['id']]);
            $prefsSuccess = true;
        }
    }
}

$stmt = $pdo->prepare('SELECT name, email, preferred_language, notify_email FROM users WHERE id = ?');
$stmt->execute([$currentUser['id']]);
$profile = $stmt->fetch();

$activeNav = 'settings';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Paramètres — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <?php if ($isAdmin): ?>
    <aside class="sidebar">
      <a href="index.php" class="brand nexas-brand">
        <span class="nexas-mark"><svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/><path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/><path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/><circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/><path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/><path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/></svg></span>
        <span class="nexas-word"><span class="nexas-name">NEXAS</span><span class="nexas-sub">ACADÉMIE</span><span class="admin-badge">Admin</span></span>
      </a>
      <nav class="side-links">
        <a href="admin.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg><span>Tableau de bord</span></a>
        <a href="community.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span>Communauté</span></a>
        <a href="settings.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/></svg><span>Paramètres</span></a>
      </nav>
      <div style="margin-top:auto;">
        <a href="logout.php" style="display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:9px; font-size:14px; color:var(--text-mid);"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg><span>Déconnexion</span></a>
      </div>
    </aside>
  <?php else: ?>
    <?php include __DIR__ . '/includes/student-nav.php'; ?>
  <?php endif; ?>

  <div class="app-main">
    <div class="app-topbar">
      <div><h3 style="font-size:19px;">Paramètres</h3></div>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body" style="max-width:560px;">

      <div class="card card-pad mb-24">
        <span class="eyebrow">Profil</span>
        <?php if ($profileSuccess): ?>
          <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin:14px 0;">Profil mis à jour ✓</div>
        <?php elseif ($profileError): ?>
          <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin:14px 0;"><?= htmlspecialchars($profileError) ?></div>
        <?php endif; ?>
        <form method="post" action="settings.php" class="mt-16">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="profile">
          <div class="field"><label>Nom complet</label><input type="text" name="name" value="<?= htmlspecialchars($profile['name']) ?>" required></div>
          <div class="field"><label>E-mail</label><input type="email" name="email" value="<?= htmlspecialchars($profile['email']) ?>" required></div>
          <button type="submit" class="btn btn-gold btn-sm">Enregistrer</button>
        </form>
      </div>

      <div class="card card-pad mb-24">
        <span class="eyebrow">Mot de passe</span>
        <?php if ($passwordSuccess): ?>
          <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin:14px 0;">Mot de passe mis à jour ✓</div>
        <?php elseif ($passwordError): ?>
          <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin:14px 0;"><?= htmlspecialchars($passwordError) ?></div>
        <?php endif; ?>
        <form method="post" action="settings.php" class="mt-16">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="password">
          <div class="field"><label>Mot de passe actuel</label><input type="password" name="current_password" required></div>
          <div class="field"><label>Nouveau mot de passe</label><input type="password" name="password" minlength="10" required></div>
          <div class="field"><label>Confirmer le nouveau mot de passe</label><input type="password" name="password_confirm" minlength="10" required></div>
          <div class="field-hint">Au moins 10 caractères, avec majuscule, minuscule, chiffre et caractère spécial.</div>
          <button type="submit" class="btn btn-gold btn-sm mt-8">Changer le mot de passe</button>
        </form>
      </div>

      <div class="card card-pad">
        <span class="eyebrow">Préférences</span>
        <?php if ($prefsSuccess): ?>
          <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin:14px 0;">Préférences enregistrées ✓</div>
        <?php endif; ?>
        <form method="post" action="settings.php" class="mt-16">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="preferences">
          <div class="field">
            <label>Langue préférée</label>
            <select name="preferred_language">
              <option value="fr" <?= $profile['preferred_language'] === 'fr' ? 'selected' : '' ?>>Français</option>
              <option value="en" <?= $profile['preferred_language'] === 'en' ? 'selected' : '' ?>>English</option>
              <option value="ar" <?= $profile['preferred_language'] === 'ar' ? 'selected' : '' ?>>العربية</option>
            </select>
          </div>
          <div class="checkbox-row">
            <label><input type="checkbox" name="notify_email" value="1" <?= $profile['notify_email'] ? 'checked' : '' ?>> Recevoir les notifications importantes par e-mail</label>
          </div>
          <button type="submit" class="btn btn-gold btn-sm mt-16">Enregistrer les préférences</button>
        </form>
      </div>

    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<script>
// Preferred language chosen here becomes the default UI language on
// next load — the existing client-side FR/EN/AR switcher already reads
// this key (see js/i18n.js / js/translations.js).
<?php if ($profile['preferred_language']): ?>
try { localStorage.setItem('lf_lang', <?= json_encode($profile['preferred_language']) ?>); } catch (e) {}
<?php endif; ?>
</script>
</body>
</html>
