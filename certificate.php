<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);

$stmt = db()->prepare(
    'SELECT c.title AS course_title, cert.issued_at
     FROM certificates cert
     JOIN courses c ON c.id = cert.course_id
     WHERE cert.user_id = ? AND cert.status = "issued"
     ORDER BY cert.issued_at DESC LIMIT 1'
);
$stmt->execute([$currentUser['id']]);
$cert = $stmt->fetch();
$activeNav = 'certificates';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Certificat de réussite — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <a href="dashboard.php" class="back-link"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span data-i18n="back_to_dashboard">Retour au tableau de bord</span></a>
      <div class="flex items-center gap-16">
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
        <?php include __DIR__ . '/includes/notif-bell.php'; ?>
        <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
      </div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:22px;" data-i18n="cert_page_title">Certificat de réussite</h2>

      <?php if (!$cert): ?>
        <div class="card card-pad" style="text-align:center; padding:60px 20px; max-width:600px; margin:0 auto;">
          <h3 style="font-size:17px; margin-bottom:8px;">Aucun certificat pour le moment</h3>
          <p style="font-size:13.5px; margin-bottom:20px;">Terminez un cours à 100% pour débloquer votre certificat de réussite.</p>
          <a href="course-overview.php" class="btn btn-gold">Continuer mon cours →</a>
        </div>
      <?php else: ?>
      <div class="cert-shell">
        <div class="cert-card">
          <svg class="cert-corner tl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 2v10M2 2h10"/></svg>
          <svg class="cert-corner tr" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 2v10M2 2h10"/></svg>
          <svg class="cert-corner bl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 2v10M2 2h10"/></svg>
          <svg class="cert-corner br" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 2v10M2 2h10"/></svg>

          <div class="cert-brand">
            <span class="nexas-mark" style="width:24px; height:24px;">
              <svg viewBox="0 0 48 48">
            <circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/>
            <path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/>
            <path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/>
            <circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/>
            <path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/>
          </svg>
            </span>
            NEXAS ACADÉMIE
          </div>
          <h3 class="cert-title" data-i18n="cert_title">Certificat de réussite</h3>
          <p class="text-low" style="font-size:13px;" data-i18n="cert_certify">Nous certifions que</p>
          <div class="cert-name"><?= htmlspecialchars($currentUser['name']) ?></div>
          <p class="text-low" style="font-size:13px;" data-i18n="cert_completed_text">a suivi avec succès le cours</p>
          <div class="cert-course"><?= htmlspecialchars($cert['course_title']) ?></div>
          <p class="text-low" style="font-size:12.5px;" data-i18n="cert_subtitle">Revue systématique de la littérature</p>

          <div class="seal">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#241805" stroke-width="2"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
          </div>

          <div class="cert-footer">
            <div>
              <div class="sig"><?= htmlspecialchars(date('d F Y', strtotime($cert['issued_at']))) ?></div>
              <div class="lbl" data-i18n="cert_date_label">Date</div>
            </div>
            <div>
              <div class="sig">Dr. Sarah Johnson</div>
              <div class="lbl" data-i18n="cert_instructor_label">Dr. Sarah Johnson · Formatrice</div>
            </div>
          </div>
        </div>

        <div class="flex gap-12 mt-24" style="justify-content:center;">
          <button class="btn btn-gold" data-i18n="cert_btn_download">Télécharger le certificat</button>
          <button class="btn btn-ghost" data-i18n="cert_btn_share">Partager</button>
          <button class="btn btn-ghost" data-i18n="cert_btn_print">Imprimer</button>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
</body>
</html>
