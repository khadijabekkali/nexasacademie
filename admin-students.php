<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$admin = require_admin();
$adminInitials = user_initials($admin['name']);
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Étudiants — Administration — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <aside class="sidebar">
    <a href="index.php" class="brand nexas-brand">
      <span class="nexas-mark"><svg viewBox="0 0 48 48">
            <circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/>
            <path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/>
            <path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/>
            <circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/>
            <path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/>
          </svg></span>
      <span class="nexas-word"><span class="nexas-name">NEXAS</span><span class="nexas-sub">ACADÉMIE</span><span class="admin-badge">Admin</span></span>
    </a>
    <nav class="side-links">
      <a href="admin.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg><span>Tableau de bord</span></a>
      <a href="admin-students.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/></svg><span>Étudiants</span></a>
      <a href="admin.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span>Cours</span></a>
      <a href="admin-messages.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><span>Messages</span></a>
    </nav>
    <div style="margin-top:auto; display:flex; flex-direction:column; gap:10px;">
      <div class="sidebar-profile">
        <div class="avatar"><?= htmlspecialchars($adminInitials) ?></div>
        <div class="info"><h6><?= htmlspecialchars($admin['name']) ?></h6><span>Administrateur</span></div>
      </div>
      <a href="logout.php" style="display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:9px; font-size:14px; color:var(--text-mid); font-weight:500;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg><span>Déconnexion</span></a>
    </div>
  </aside>

  <div class="app-main">
    <div class="app-topbar">
      <div class="search-box" style="width:320px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input id="studentSearch" placeholder="Rechercher un(e) étudiant(e)..." style="background:none; border:none; padding:0; color:var(--text-hi);"></div>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($adminInitials) ?></div></div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:6px;">Gestion des étudiants</h2>
      <p style="font-size:13.5px; margin-bottom:24px;">Recherchez, filtrez, consultez la progression et activez/désactivez les comptes.</p>

      <div class="verify-tabs" style="margin-bottom:18px;">
        <button class="verify-tab active" onclick="StudentsAdmin.setFilter('', this)">Tous</button>
        <button class="verify-tab" onclick="StudentsAdmin.setFilter('active', this)">Actifs</button>
        <button class="verify-tab" onclick="StudentsAdmin.setFilter('inactive', this)">Inactifs</button>
      </div>

      <div class="admin-table-card">
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Étudiant</th><th>Inscrit le</th><th>Cours</th><th>Messages</th><th>Dernière activité</th><th>Statut</th><th></th></tr></thead>
            <tbody id="studentsTbody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ===== Student profile modal ===== -->
<div class="modal-overlay" id="profileModal">
  <div class="modal-box" style="max-width:640px;">
    <div class="modal-head">
      <h3 id="profileModalTitle">Profil de l'étudiant(e)</h3>
      <button class="modal-close" onclick="StudentsAdmin.closeProfile()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <div id="profileBody"></div>

    <div style="margin-top:18px; padding-top:16px; border-top:1px solid var(--line);">
      <span class="eyebrow">Modifier les informations</span>
      <form id="editStudentForm" style="margin-top:10px;">
        <input type="hidden" id="editStudentId">
        <div class="field"><label>Nom complet</label><input type="text" id="editStudentName" required></div>
        <div class="field"><label>E-mail</label><input type="email" id="editStudentEmail" required></div>
        <button type="submit" class="btn btn-gold btn-sm">Enregistrer</button>
      </form>
    </div>
  </div>
</div>

<div class="toast" id="adminToast">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
  <span>Enregistré ✓</span>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/admin-students.js"></script>
</body>
</html>
