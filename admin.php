<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$admin = require_admin();
$adminInitials = user_initials($admin['name']);
// The Admin is always the platform's only Mentor — a single merged role.
$adminRoleLabel = 'Administrateur / Mentor';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Administration — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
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
        <span class="admin-badge">Admin</span>
      </span>
    </a>
    <nav class="side-links">
      <a href="#" data-section="dashboard" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg><span>Tableau de bord</span></a>
      <a href="admin-students.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/><circle cx="18" cy="9" r="2.6"/><path d="M15.5 14.2c2.6.3 4.5 2.3 4.5 5.3"/></svg><span>Étudiants</span></a>
      <a href="#" data-section="users"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 2.5"/></svg><span>Comptes</span></a>
      <a href="#" data-section="courses"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span>Cours</span></a>
      <a href="admin-messages.php" style="justify-content:space-between;">
        <span style="display:flex; align-items:center; gap:11px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><span>Messages</span></span>
        <span id="sideMsgBadge" style="display:none; align-items:center; justify-content:center; min-width:19px; height:19px; padding:0 5px; border-radius:99px; background:var(--red); color:#fff; font-size:10.5px; font-weight:700;">0</span>
      </a>
      <a href="#" data-section="payments" style="justify-content:space-between;">
        <span style="display:flex; align-items:center; gap:11px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg><span>Paiements</span></span>
        <span id="sidePaymentsBadge" style="display:none; align-items:center; justify-content:center; min-width:19px; height:19px; padding:0 5px; border-radius:99px; background:var(--red); color:#fff; font-size:10.5px; font-weight:700;">0</span>
      </a>
      <a href="community.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span>Communauté</span></a>
      <a href="#" data-section="verification" style="justify-content:space-between;">
        <span style="display:flex; align-items:center; gap:11px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span>Vérification</span></span>
        <span id="sideVerifBadge" style="display:inline-flex; align-items:center; justify-content:center; min-width:19px; height:19px; padding:0 5px; border-radius:99px; background:var(--red); color:#fff; font-size:10.5px; font-weight:700;">0</span>
      </a>
      <a href="#" data-section="announcements"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 5H4a1 1 0 0 0-1 1v13l4-3h13a1 1 0 0 0 1-1V9"/><path d="M14 2h7v7M21 2l-9 9"/></svg><span>Annonces</span></a>
      <a href="#" data-section="settings"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/></svg><span>Paramètres</span></a>
    </nav>
    <div style="margin-top:auto; display:flex; flex-direction:column; gap:10px;">
      <div class="sidebar-profile">
        <div class="avatar"><?= htmlspecialchars($adminInitials) ?></div>
        <div class="info"><h6><?= htmlspecialchars($admin['name']) ?></h6><span><?= htmlspecialchars($adminRoleLabel) ?></span></div>
        <svg class="chev-down" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
      </div>
      <a href="logout.php" style="display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:9px; font-size:14px; color:var(--text-mid); font-weight:500;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg><span>Déconnexion</span></a>
    </div>
  </aside>

  <div class="app-main">
    <div class="app-topbar">
      <div class="search-box" style="width:320px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><span>Rechercher...</span></div>
      <div class="flex items-center gap-16">
        <button class="theme-toggle" type="button" aria-label="Toggle theme">
          <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8Z"/></svg>
        </button>
        <?php include __DIR__ . '/includes/notif-bell.php'; ?>
        <div class="user-chip"><div class="avatar"><?= htmlspecialchars($adminInitials) ?></div></div>
      </div>
    </div>

    <div class="app-body">

      <!-- ===== DASHBOARD ===== -->
      <section class="admin-section active" id="section-dashboard">
        <h2 style="font-size:22px; margin-bottom:6px;">Tableau de bord administrateur</h2>
        <p style="font-size:13.5px; margin-bottom:24px;">Vue d'ensemble de la plateforme Nexas Académie.</p>

        <div class="admin-stat-grid">
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(242,169,59,.14); color:var(--gold);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/><circle cx="18" cy="9" r="2.6"/><path d="M15.5 14.2c2.6.3 4.5 2.3 4.5 5.3"/></svg></div>
            <div><div class="num" id="statStudents">0</div><div class="lbl">Étudiants</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(91,155,240,.14); color:var(--blue);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></div>
            <div><div class="num" id="statCourses">0</div><div class="lbl">Cours</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(62,207,142,.14); color:var(--green);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></div>
            <div><div class="num" id="statPublished">0</div><div class="lbl">Cours publiés</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(168,109,240,.14); color:#c199f5;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg></div>
            <div><div class="num" id="statDraft">0</div><div class="lbl">Brouillons</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(91,155,240,.14); color:var(--blue);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/></svg></div>
            <div><div class="num" id="statLessons">0</div><div class="lbl">Leçons</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(242,169,59,.14); color:var(--gold);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4M12 4 7 9M12 4l5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg></div>
            <div><div class="num" id="statResources">0</div><div class="lbl">Ressources</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(239,106,106,.14); color:var(--red);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m23 7-7 5 7 5V7Z"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg></div>
            <div><div class="num" id="statVideos">0</div><div class="lbl">Vidéos</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(62,207,142,.14); color:var(--green);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg></div>
            <div><div class="num" id="statMessages">0</div><div class="lbl">Messages</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(91,155,240,.14); color:var(--blue);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
            <div><div class="num" id="statActiveStudents">0</div><div class="lbl">Étudiants actifs</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(242,169,59,.14); color:var(--gold);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg></div>
            <div><div class="num" id="statCompletion">0%</div><div class="lbl">Taux de complétion</div></div>
          </div>
          <div class="admin-stat-card">
            <div class="icon-box" style="background:rgba(239,106,106,.14); color:var(--red);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></div>
            <div><div class="num" id="statPending">0</div><div class="lbl">En attente de vérification</div></div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:22px; align-items:start;">
          <div class="admin-table-card">
            <div class="table-toolbar">
              <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/></svg>Étudiants récents</h3>
              <a href="admin-students.php" class="text-gold" style="font-size:12.5px; font-weight:600;">Tout voir →</a>
            </div>
            <div style="padding:8px 20px 20px;" id="dashRecentStudents"></div>
          </div>
          <div class="admin-table-card">
            <div class="table-toolbar">
              <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>Cours récents</h3>
              <a href="#" onclick="AdminPanel.showSection('courses'); return false;" class="text-gold" style="font-size:12.5px; font-weight:600;">Tout voir →</a>
            </div>
            <div style="padding:8px 20px 20px;" id="dashRecentCourses"></div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:22px; align-items:start; margin-top:22px;">
          <div class="admin-table-card">
            <div class="table-toolbar">
              <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>Messages récents</h3>
              <a href="admin-messages.php" class="text-gold" style="font-size:12.5px; font-weight:600;">Tout voir →</a>
            </div>
            <div style="padding:8px 20px 20px;" id="dashRecentMessages"></div>
          </div>
          <div class="admin-table-card">
            <div class="table-toolbar">
              <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>Dernières demandes de vérification</h3>
              <a href="#" onclick="AdminPanel.showSection('verification'); return false;" class="text-gold" style="font-size:12.5px; font-weight:600;">Tout voir →</a>
            </div>
            <div style="padding:8px 20px 20px;" id="dashRecentVerifs"></div>
          </div>
        </div>
      </section>

      <!-- ===== USERS ===== -->
      <section class="admin-section" id="section-users">
        <h2 style="font-size:22px; margin-bottom:6px;">Gestion des utilisateurs</h2>
        <p style="font-size:13.5px; margin-bottom:24px;">Ajoutez, modifiez ou supprimez des comptes étudiants et mentors.</p>

        <div class="admin-table-card">
          <div class="table-toolbar">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/></svg>Tous les utilisateurs</h3>
            <div class="table-toolbar-actions">
              <div class="search-box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input id="userSearch" placeholder="Rechercher..." style="background:none; border:none; padding:0; color:var(--text-hi);"></div>
              <button class="btn btn-gold btn-sm" onclick="AdminPanel.openUserModal()">+ Ajouter</button>
            </div>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Inscrit le</th><th>Statut</th><th></th></tr></thead>
              <tbody id="usersTbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ===== COURSES ===== -->
      <section class="admin-section" id="section-courses">
        <div class="flex justify-between items-center" style="margin-bottom:6px;">
          <h2 style="font-size:22px;">Gestion des cours</h2>
          <button class="btn btn-ghost btn-sm" onclick="AdminPanel.openCategoryModal()">Gérer les catégories</button>
        </div>
        <p style="font-size:13.5px; margin-bottom:24px;">L'administrateur/mentor est le seul instructeur de la plateforme. Créez un cours puis cliquez sur « Gérer le contenu » pour ajouter modules, leçons, vidéos, sous-titres et ressources.</p>

        <div class="admin-table-card">
          <div class="table-toolbar">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>Tous les cours</h3>
            <div class="table-toolbar-actions">
              <div class="search-box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input id="courseSearch" placeholder="Rechercher..." style="background:none; border:none; padding:0; color:var(--text-hi);"></div>
              <button class="btn btn-gold btn-sm" onclick="AdminPanel.openCourseModal()">+ Ajouter</button>
            </div>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Cours</th><th>Catégorie</th><th>Niveau</th><th>Modules</th><th>Leçons</th><th>Étudiants</th><th>Prix</th><th>Statut</th><th></th></tr></thead>
              <tbody id="coursesTbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ===== ANNOUNCEMENTS ===== -->
      <section class="admin-section" id="section-announcements">
        <h2 style="font-size:22px; margin-bottom:6px;">Annonces</h2>
        <p style="font-size:13.5px; margin-bottom:24px;">Publiez une annonce globale ou pour un cours précis. Les étudiants la voient sur leur tableau de bord.</p>

        <div class="card card-pad" style="max-width:600px; margin-bottom:22px;">
          <form id="announcementForm">
            <div class="field"><label>Titre</label><input type="text" id="annTitle" required></div>
            <div class="field"><label>Cours (optionnel — laisser vide pour une annonce globale)</label>
              <select id="annCourse"><option value="">— Toute la plateforme —</option></select>
            </div>
            <div class="field"><label>Message</label><textarea id="annBody" rows="3" required></textarea></div>
            <button type="submit" class="btn btn-gold">Publier l'annonce</button>
          </form>
        </div>

        <div id="announcementList"></div>
      </section>

      <!-- ===== PAYMENTS ===== -->
      <section class="admin-section" id="section-payments">
        <h2 style="font-size:22px; margin-bottom:6px;">Paiements par virement bancaire</h2>
        <p style="font-size:13.5px; margin-bottom:20px;">Vérifiez les preuves de virement et activez l'inscription une fois le paiement confirmé.</p>

        <div class="verify-tabs">
          <button class="verify-tab active" onclick="AdminPanel.setPaymentFilter('pending', this)">En attente</button>
          <button class="verify-tab" onclick="AdminPanel.setPaymentFilter('approved', this)">Approuvés</button>
          <button class="verify-tab" onclick="AdminPanel.setPaymentFilter('rejected', this)">Refusés</button>
          <button class="verify-tab" onclick="AdminPanel.setPaymentFilter('all', this)">Tous</button>
        </div>

        <div id="paymentsList"></div>

        <div class="card card-pad mt-24" style="max-width:560px;">
          <span class="eyebrow">Coordonnées bancaires (affichées aux étudiants)</span>
          <form id="paymentSettingsForm" class="mt-16">
            <div class="field"><label>Nom de la banque</label><input type="text" id="psBankName"></div>
            <div class="field"><label>Titulaire du compte</label><input type="text" id="psAccountHolder"></div>
            <div class="field"><label>IBAN / RIB</label><input type="text" id="psIban"></div>
            <div class="field"><label>N° de compte (optionnel)</label><input type="text" id="psAccountNumber"></div>
            <div class="field"><label>Instructions pour l'étudiant</label><textarea id="psInstructions" rows="3"></textarea></div>
            <div class="field"><label>Note sur la référence à indiquer</label><input type="text" id="psReferenceNote" placeholder="Ex. Indiquez votre nom complet en référence du virement"></div>
            <div class="field"><label>E-mail de contact</label><input type="email" id="psContactEmail"></div>
            <button type="submit" class="btn btn-gold">Enregistrer les coordonnées</button>
          </form>
        </div>
      </section>

      <!-- ===== VERIFICATION ===== -->
      <section class="admin-section" id="section-verification">
        <h2 style="font-size:22px; margin-bottom:6px;">File de vérification</h2>
        <p style="font-size:13.5px; margin-bottom:20px;">Approuvez ou rejetez les soumissions, certificats, comptes et cours en attente.</p>

        <div class="verify-tabs">
          <button class="verify-tab active" onclick="AdminPanel.setVerifFilter('pending', this)">En attente</button>
          <button class="verify-tab" onclick="AdminPanel.setVerifFilter('verified', this)">Approuvés</button>
          <button class="verify-tab" onclick="AdminPanel.setVerifFilter('rejected', this)">Rejetés</button>
          <button class="verify-tab" onclick="AdminPanel.setVerifFilter('all', this)">Tous</button>
        </div>

        <div id="verifList"></div>
      </section>

      <!-- ===== SETTINGS ===== -->
      <section class="admin-section" id="section-settings">
        <h2 style="font-size:22px; margin-bottom:6px;">Paramètres de la plateforme</h2>
        <p style="font-size:13.5px; margin-bottom:24px;">Configuration générale de Nexas Académie.</p>

        <div class="card card-pad" style="max-width:520px;">
          <div class="field">
            <label>Nom de la plateforme</label>
            <input type="text" value="Nexas Académie">
          </div>
          <div class="field">
            <label>E-mail de contact</label>
            <input type="email" value="hello@nexasacademie.com">
          </div>
          <div class="field">
            <label>Fuseau horaire</label>
            <select>
              <option>Africa/Casablanca (GMT+1)</option>
              <option>Europe/Paris (GMT+1)</option>
              <option>UTC</option>
            </select>
          </div>
          <div class="checkbox-row" style="margin-top:6px;">
            <label><input type="checkbox" checked> Autoriser les nouvelles inscriptions</label>
          </div>
          <div class="checkbox-row">
            <label><input type="checkbox" checked> Exiger la vérification d'e-mail</label>
          </div>
          <button class="btn btn-gold mt-16" onclick="document.getElementById('adminToast').querySelector('span').textContent='Paramètres enregistrés ✓'; document.getElementById('adminToast').classList.add('show'); setTimeout(()=>document.getElementById('adminToast').classList.remove('show'),2600);">Enregistrer les modifications</button>
        </div>
      </section>

    </div>
  </div>
</div>

<!-- ===== User Modal ===== -->
<div class="modal-overlay" id="userModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3 id="userModalTitle">Ajouter un utilisateur</h3>
      <button class="modal-close" onclick="AdminPanel.closeUserModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <form id="userForm">
      <div class="field"><label>Nom complet</label><input type="text" id="userName" required></div>
      <div class="field"><label>E-mail</label><input type="email" id="userEmail" required></div>
      <div class="field"><label>Rôle</label>
        <select id="userRole">
          <option>Étudiant</option>
          <option>Admin</option>
        </select>
      </div>
      <div class="field"><label>Statut</label>
        <select id="userStatus">
          <option value="active">Actif</option>
          <option value="inactive">Inactif</option>
        </select>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="AdminPanel.closeUserModal()">Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Course Modal ===== -->
<div class="modal-overlay" id="courseModal">
  <div class="modal-box" style="max-width:640px;">
    <div class="modal-head">
      <h3 id="courseModalTitle">Ajouter un cours</h3>
      <button class="modal-close" onclick="AdminPanel.closeCourseModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <form id="courseForm" enctype="multipart/form-data" style="max-height:70vh; overflow-y:auto; padding-right:4px;">
      <div class="field"><label>Titre du cours</label><input type="text" id="courseTitle" required></div>
      <div class="field"><label>Description courte</label><input type="text" id="courseShortDesc" maxlength="400"></div>
      <div class="field"><label>Description complète</label><textarea id="courseFullDesc" rows="3"></textarea></div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="field"><label>Catégorie</label><select id="courseCategory"></select></div>
        <div class="field"><label>Niveau</label>
          <select id="courseLevel">
            <option value="tous">Tous niveaux</option>
            <option value="debutant">Débutant</option>
            <option value="intermediaire">Intermédiaire</option>
            <option value="avance">Avancé</option>
          </select>
        </div>
        <div class="field"><label>Durée (heures)</label><input type="number" id="courseDuration" min="0" step="0.5"></div>
        <div class="field"><label>Langue</label><input type="text" id="courseLanguage" value="Français"></div>
        <div class="field"><label>Prix (MAD)</label><input type="number" id="coursePrice" min="0" step="0.01" value="0"></div>
        <div class="field"><label>Statut</label>
          <select id="courseStatus">
            <option value="draft">Brouillon</option>
            <option value="published">Publié</option>
          </select>
        </div>
      </div>
      <div class="field"><label>Instructeur / Mentor</label><input type="text" value="Admin / Mentor (vous — seul instructeur de la plateforme)" disabled></div>
      <div class="field"><label>Mots-clés (tags, séparés par des virgules)</label><input type="text" id="courseTags" placeholder="html, css, débutant"></div>
      <div class="field"><label>Objectifs pédagogiques</label><textarea id="courseObjectives" rows="2" placeholder="Un par ligne"></textarea></div>
      <div class="field"><label>Prérequis</label><textarea id="courseRequirements" rows="2" placeholder="Un par ligne"></textarea></div>
      <div class="field"><label>Ce que les étudiants vont apprendre</label><textarea id="courseLearnOutcomes" rows="2" placeholder="Un par ligne"></textarea></div>
      <div class="field"><label>Miniature du cours (image)</label><input type="file" id="courseThumbnail" accept="image/jpeg,image/png,image/webp"></div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="AdminPanel.closeCourseModal()">Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Category Modal ===== -->
<div class="modal-overlay" id="categoryModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3>Gérer les catégories</h3>
      <button class="modal-close" onclick="AdminPanel.closeCategoryModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <form id="categoryForm" style="display:flex; gap:8px; margin-bottom:14px;">
      <input type="text" id="newCategoryName" placeholder="Nouvelle catégorie" style="flex:1;">
      <button type="submit" class="btn btn-gold btn-sm">Ajouter</button>
    </form>
    <div id="categoryListModal"></div>
  </div>
</div>

<div class="toast" id="adminToast">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
  <span>Enregistré ✓</span>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<script src="js/admin.js"></script>
</body>
</html>
