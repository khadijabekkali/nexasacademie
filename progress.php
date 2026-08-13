<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);

$stmt = db()->prepare(
    'SELECT c.title, e.progress_percent
     FROM enrollments e JOIN courses c ON c.id = e.course_id
     WHERE e.user_id = ? ORDER BY e.progress_percent DESC LIMIT 1'
);
$stmt->execute([$currentUser['id']]);
$enrollment = $stmt->fetch();
$progressPct = $enrollment ? (int) $enrollment['progress_percent'] : 0;
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Ma progression — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .prog-shell{display:grid; grid-template-columns:2fr 1fr; gap:22px; align-items:start;}
  .stat-list{display:flex; flex-direction:column; gap:10px;}
  .stat-list .row{display:flex; justify-content:space-between; font-size:13.5px; padding:8px 0; border-bottom:1px solid var(--line-soft);}
  .stat-list .row:last-child{border:none;}
  .course-hero-mini{display:flex; gap:14px; align-items:center; margin-bottom:22px;}
  .course-hero-mini .thumb{width:64px; height:52px; border-radius:9px; background:linear-gradient(135deg, rgba(242,169,59,.25), var(--ink-700)); flex:none;}
  @media (max-width: 980px){ .prog-shell{grid-template-columns:1fr;} }
</style>
</head>
<body>

<div class="app-shell">
  <aside class="sidebar">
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
    <nav class="side-links">
      <a href="dashboard.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span data-i18n="side_dashboard">Tableau de bord</span></a>
      <a href="courses.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span data-i18n="side_mycourses">Mes cours</span></a>
      <a href="task.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg><span data-i18n="side_tasks">Tâches</span></a>
      <a href="progress.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg><span data-i18n="side_progress">Progression</span></a>
      <a href="messages.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><span data-i18n="side_messages">Messages</span></a>
    </nav>
    <div style="margin-top:auto;"><div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div><?= htmlspecialchars($currentUser['name']) ?></div></div>
  </aside>

  <div class="app-main">
    <div class="app-topbar">
      <div><h3 style="font-size:18px;" data-i18n="progress_page_title">Ma progression</h3></div>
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
        <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
      </div>
    </div>

    <div class="app-body">
      <div class="flex gap-16 mb-24" style="border-bottom:1px solid var(--line); padding-bottom:0;">
        <span class="tab active" style="padding:0 0 12px; border-bottom:2px solid var(--gold); color:var(--text-hi); font-weight:600; font-size:14px;" data-i18n="tab_course_progress">Progression du cours</span>
        <span class="tab" style="padding:0 0 12px; color:var(--text-low); font-size:14px;" data-i18n="tab_overall_stats">Statistiques globales</span>
      </div>

      <div class="prog-shell">
        <div class="card card-pad">
          <div class="course-hero-mini">
            <img class="thumb ph-cover" src="https://picsum.photos/seed/prisma-research-library/160/120" alt="Masterclass PRISMA 2020" loading="lazy">
            <div>
              <h4 style="font-size:16px;" data-i18n="c1_title">Masterclass PRISMA 2020</h4>
              <p style="font-size:12.5px;" data-i18n="course_started">Débuté le 10 mai 2024 · Fin estimée le 20 août 2024</p>
            </div>
          </div>
          <div class="flex justify-between items-center mb-24">
            <span style="font-size:13px; color:var(--text-mid);"><?= $progressPct ?> % terminé</span>
            <span style="font-size:13px; color:var(--text-low);" data-i18n="tasks_count_label">8 / 32 tâches</span>
          </div>
          <div class="pbar mb-24"><span style="width:<?= $progressPct ?>%;"></span></div>

          <div class="timeline">
            <div class="tl-module">
              <div class="tl-dot done"><svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#06331f" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></div>
              <div class="flex justify-between items-center">
                <h4 style="font-size:14.5px;" data-i18n="tl_mod1">Module 1 — Fondamentaux</h4>
                <span class="text-low" style="font-size:12px;">4 / 4</span>
              </div>
              <div class="mt-8">
                <div class="tl-lesson done"><span data-i18n="tl_l1">Leçon 1 · Introduction à la recherche fondée sur les preuves</span><span class="badge badge-green">✓</span></div>
                <div class="tl-lesson done"><span data-i18n="tl_l2">Leçon 2 · Comprendre les revues systématiques</span><span class="badge badge-green">✓</span></div>
                <div class="tl-lesson done"><span data-i18n="tl_l3">Leçon 3 · Les directives PRISMA 2020</span><span class="badge badge-green">✓</span></div>
                <div class="tl-lesson done"><span data-i18n="tl_task1">Tâche · Définir la question de recherche</span><span class="badge badge-gold" data-i18n="badge_revision">Révision demandée</span></div>
              </div>
            </div>

            <div class="tl-module">
              <div class="tl-dot current"></div>
              <div class="flex justify-between items-center">
                <h4 style="font-size:14.5px;" data-i18n="tl_mod2">Module 2 — Protocole &amp; recherche documentaire</h4>
                <span class="text-low" style="font-size:12px;">0 / 4</span>
              </div>
            </div>
            <div class="tl-module">
              <div class="tl-dot"></div>
              <div class="flex justify-between items-center">
                <h4 style="font-size:14.5px; color:var(--text-mid);" data-i18n="tl_mod3">Module 3 — Sélection &amp; extraction</h4>
                <span class="text-low" style="font-size:12px;">0 / 5</span>
              </div>
            </div>
            <div class="tl-module">
              <div class="tl-dot"></div>
              <div class="flex justify-between items-center">
                <h4 style="font-size:14.5px; color:var(--text-mid);" data-i18n="tl_mod4">Module 4 — Synthèse &amp; rédaction</h4>
                <span class="text-low" style="font-size:12px;">0 / 4</span>
              </div>
            </div>
            <div class="tl-module" style="margin-bottom:0;">
              <div class="tl-dot"></div>
              <div class="flex justify-between items-center">
                <h4 style="font-size:14.5px; color:var(--text-mid);" data-i18n="tl_mod5">Module 5 — Publication</h4>
                <span class="text-low" style="font-size:12px;">0 / 3</span>
              </div>
            </div>
          </div>
        </div>

        <div>
          <div class="card card-pad mb-24">
            <span class="eyebrow" data-i18n="stats_eyebrow">Statistiques</span>
            <div class="stat-list">
              <div class="row"><span class="text-low" data-i18n="stat_lessons">Leçons terminées</span><strong>3 / 20</strong></div>
              <div class="row"><span class="text-low" data-i18n="stat_tasks">Tâches terminées</span><strong>1 / 12</strong></div>
              <div class="row"><span class="text-low" data-i18n="stat_inreview">En révision</span><strong>1</strong></div>
              <div class="row"><span class="text-low" data-i18n="stat_approved">Approuvées</span><strong>0</strong></div>
              <div class="row"><span class="text-low" data-i18n="stat_certificates">Certificats</span><strong>0</strong></div>
            </div>
          </div>

          <div class="card card-pad" style="text-align:center; background:linear-gradient(135deg, rgba(242,169,59,.1), var(--ink-900));">
            <div style="width:44px; height:44px; border-radius:11px; background:rgba(242,169,59,.15); color:var(--gold); display:grid; place-items:center; margin:0 auto 12px;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg>
            </div>
            <h4 style="font-size:14.5px; margin-bottom:6px;" data-i18n="consistency_title">Restez régulière !</h4>
            <p style="font-size:12.5px;" data-i18n="consistency_desc">De petits progrès chaque jour mènent à de grands résultats.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
</body>
</html>
