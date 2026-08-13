<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/notifications.php';

$currentUser = current_user();
$contactSent = false;
$contactError = '';
$formValues = [
    'name' => $currentUser['name'] ?? '',
    'email' => $currentUser['email'] ?? '',
    'phone' => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formValues['name'] = trim($_POST['name'] ?? '');
    $formValues['email'] = trim($_POST['email'] ?? '');
    $formValues['phone'] = trim($_POST['phone'] ?? '');
    $formValues['subject'] = trim($_POST['subject'] ?? '');
    $formValues['message'] = trim($_POST['message'] ?? '');

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if (!csrf_check_form()) {
        $contactError = 'Session expirée. Merci de recharger la page et réessayer.';
    } elseif (honeypot_triggered()) {
        // Silently behave as if the message was sent — never reveal to an
        // automated submitter which anti-spam mechanism caught it.
        $contactSent = true;
        $formValues = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
    } elseif ($formValues['name'] === '' || $formValues['email'] === '' || $formValues['subject'] === '' || $formValues['message'] === '') {
        $contactError = 'Merci de remplir tous les champs obligatoires (nom, e-mail, sujet, message).';
    } elseif (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)) {
        $contactError = 'Adresse e-mail invalide.';
    } elseif (rate_limit_check('contact', $ip, strtolower($formValues['email']))['limited']) {
        $contactError = 'Trop de messages envoyés récemment. Merci de réessayer plus tard.';
    } else {
        rate_limit_record('contact', $ip, strtolower($formValues['email']));
        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, phone, subject, message, user_id) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $formValues['name'],
            strtolower($formValues['email']),
            $formValues['phone'] !== '' ? $formValues['phone'] : null,
            $formValues['subject'],
            $formValues['message'],
            $currentUser['id'] ?? null,
        ]);

        // Also drop it in the Admin/Mentor's regular inbox so it shows up
        // alongside student conversations, with a notification.
        $adminId = admin_user_id();
        if ($adminId) {
            $body = "[Formulaire de contact] {$formValues['subject']}\n\n{$formValues['message']}\n\n— {$formValues['name']} ({$formValues['email']}"
                . ($formValues['phone'] !== '' ? ", {$formValues['phone']}" : '') . ')';
            if ($currentUser) {
                $pdo->prepare('INSERT INTO messages (sender_id, recipient_id, body) VALUES (?, ?, ?)')
                    ->execute([$currentUser['id'], $adminId, $body]);
            }
            create_notification($adminId, 'contact_message', "Nouveau message de contact de {$formValues['name']}.", 'admin-messages.php');
        }

        $contactSent = true;
        $formValues = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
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
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Contact — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .contact-shell{display:grid; grid-template-columns:1fr 1.3fr; gap:26px; align-items:start; padding:56px 0 70px;}
  .contact-info-item{display:flex; gap:12px; align-items:flex-start; padding:14px 0; border-bottom:1px solid var(--line-soft);}
  .contact-info-item:last-child{border:none;}
  .contact-info-item .ic{width:38px; height:38px; border-radius:10px; background:rgba(242,169,59,.12); color:var(--gold); display:grid; place-items:center; flex:none;}
  .contact-info-item h5{font-size:13.5px; color:var(--text-hi); margin-bottom:3px;}
  .contact-info-item p{font-size:12.5px;}
  .form-grid{display:grid; grid-template-columns:1fr 1fr; gap:16px;}
  @media (max-width: 900px){ .contact-shell{grid-template-columns:1fr;} .form-grid{grid-template-columns:1fr;} }
</style>
</head>
<body>

<header class="topnav">
  <div class="topnav-inner">
    <a href="index.php" class="brand nexas-brand">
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
    <nav class="nav-links">
      <a href="index.php" data-i18n="nav_home">Accueil</a>
      <a href="index.php#courses" data-i18n="nav_courses">Cours</a>
      <a href="index.php#accompaniment" data-i18n="nav_accompaniment">Accompagnement</a>
      <a href="pricing.php" data-i18n="nav_pricing">Tarifs</a>
      <a href="about.php" data-i18n="nav_about">À propos</a>
      <a href="#" data-i18n="nav_blog">Blog</a>
      <a href="contact.php" class="active" data-i18n="nav_contact">Contact</a>
    </nav>
    <div class="nav-actions">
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
      <a href="login.php" class="btn btn-ghost btn-sm" data-i18n="nav_login">Connexion</a>
      <a href="register.php" class="btn btn-gold btn-sm" data-i18n="nav_getstarted">Commencer</a>
      <button class="menu-toggle" aria-label="Menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
    </div>
  </div>
</header>

<div class="container">
  <div class="contact-shell">
    <div class="card card-pad">
      <span class="eyebrow" data-i18n="contact_eyebrow">Nous contacter</span>
      <h2 style="font-size:24px; margin-bottom:8px;" data-i18n="contact_title">Une question ou besoin d'aide ?</h2>
      <p style="font-size:13.5px; margin-bottom:6px;" data-i18n="contact_sub">Nous sommes là pour vous.</p>

      <div class="contact-info-item">
        <div class="ic"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg></div>
        <div><h5 data-i18n="contact_email_label">E-mail</h5><p>hello@learnflow.com</p></div>
      </div>
      <div class="contact-info-item">
        <div class="ic"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .3 2 .6 3a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c1 .3 2 .5 3 .6a2 2 0 0 1 1.7 2Z"/></svg></div>
        <div><h5 data-i18n="contact_whatsapp_label">WhatsApp</h5><p>+212 6 00 00 00 00</p></div>
      </div>
      <div class="contact-info-item">
        <div class="ic"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></div>
        <div><h5 data-i18n="contact_location_label">Localisation</h5><p>Rabat, Maroc</p></div>
      </div>
      <div class="contact-info-item">
        <div class="ic"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
        <div><h5 data-i18n="contact_response_label">Délai de réponse</h5><p data-i18n="contact_response_val">Nous répondons sous 24 heures</p></div>
      </div>
    </div>

    <div class="card card-pad">
      <?php if ($contactSent): ?>
        <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
          Message envoyé ! Merci, nous vous répondrons sous 24 heures<?= $currentUser ? ' — vous pouvez aussi suivre la conversation dans votre <a href="messages.php" style="color:inherit; text-decoration:underline;">messagerie</a>' : '' ?>.
        </div>
      <?php endif; ?>
      <?php if ($contactError): ?>
        <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
          <?= htmlspecialchars($contactError) ?>
        </div>
      <?php endif; ?>

      <form method="post" action="contact.php#contactForm" id="contactForm">
        <?= csrf_field() ?>
        <?= honeypot_field() ?>
        <div class="form-grid">
          <div class="field"><label data-i18n="form_name_label">Nom complet</label><input type="text" name="name" placeholder="Votre nom complet" value="<?= htmlspecialchars($formValues['name']) ?>" required></div>
          <div class="field"><label data-i18n="form_email_label">Votre e-mail</label><input type="email" name="email" placeholder="vous@exemple.com" value="<?= htmlspecialchars($formValues['email']) ?>" required></div>
        </div>
        <div class="form-grid">
          <div class="field"><label data-i18n="form_phone_label">Téléphone <span style="font-weight:400; color:var(--text-low);">(optionnel)</span></label><input type="tel" name="phone" placeholder="+212 6 00 00 00 00" value="<?= htmlspecialchars($formValues['phone']) ?>"></div>
          <div class="field"><label data-i18n="form_subject_label">Sujet</label><input type="text" name="subject" placeholder="Comment pouvons-nous vous aider ?" value="<?= htmlspecialchars($formValues['subject']) ?>" required></div>
        </div>
        <div class="field"><label data-i18n="form_message_label">Votre message</label><textarea name="message" rows="6" placeholder="Écrivez votre message ici..." required><?= htmlspecialchars($formValues['message']) ?></textarea></div>
        <button type="submit" class="btn btn-gold btn-block" data-i18n="btn_send_message">Envoyer le message</button>
      </form>
    </div>
  </div>
</div>

<footer class="site-footer">
  <div class="container">
    <div class="footer-bottom" style="border-top:none; padding-top:0;">
      <span data-i18n="footer_rights_nexas">© 2026 Nexas Académie. Tous droits réservés.</span>
      <div class="socials">
        <a href="#"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.4v7A10 10 0 0 0 22 12Z"/></svg></a>
        <a href="#"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg></a>
      </div>
    </div>
  </div>
</footer>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
</body>
</html>
