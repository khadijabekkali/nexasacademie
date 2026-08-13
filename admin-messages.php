<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$admin = require_admin();
$adminInitials = user_initials($admin['name']);
$openWith = (int) ($_GET['with'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Messages — Administration — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .msg-shell{display:grid; grid-template-columns:300px 1fr; gap:0; border:1px solid var(--line); border-radius:14px; overflow:hidden; height:calc(100vh - 170px); min-height:480px;}
  .msg-convo-list{border-right:1px solid var(--line); overflow-y:auto; background:var(--ink-800);}
  .msg-convo-item{display:flex; gap:10px; padding:13px 16px; cursor:pointer; border-bottom:1px solid var(--line-soft); align-items:flex-start;}
  .msg-convo-item:hover, .msg-convo-item.active{background:var(--ink-700);}
  .msg-convo-item .name{font-size:13.5px; font-weight:600;}
  .msg-convo-item .preview{font-size:12px; color:var(--text-low); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:190px;}
  .msg-unread-dot{width:9px; height:9px; border-radius:50%; background:var(--gold); flex:none; margin-top:4px;}
  .msg-pane{display:flex; flex-direction:column; height:100%;}
  .msg-pane-head{padding:14px 20px; border-bottom:1px solid var(--line); font-weight:600; font-size:14.5px;}
  .msg-thread{flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:12px;}
  .msg-bubble{max-width:70%; padding:10px 14px; border-radius:14px; font-size:13.5px; line-height:1.5;}
  .msg-bubble.me{align-self:flex-end; background:var(--gold); color:var(--gold-ink);}
  .msg-bubble.them{align-self:flex-start; background:var(--ink-800); border:1px solid var(--line);}
  .msg-bubble .ctx{font-size:11px; opacity:.75; margin-bottom:3px;}
  .msg-bubble .time{font-size:10.5px; opacity:.65; margin-top:4px; display:block;}
  .msg-compose{border-top:1px solid var(--line); padding:14px 16px; display:flex; gap:10px;}
  .msg-compose textarea{flex:1; resize:none; border-radius:10px; border:1px solid var(--line); background:var(--ink-800); color:var(--text-hi); padding:10px 12px; font-size:13.5px;}
  .msg-tabs{display:flex; gap:8px; margin-bottom:16px;}
  .msg-tab{padding:8px 16px; border-radius:9px; border:1px solid var(--line); background:var(--ink-800); color:var(--text-mid); font-size:13px; font-weight:600; cursor:pointer;}
  .msg-tab.active{background:rgba(242,169,59,.15); color:var(--gold); border-color:rgba(242,169,59,.35);}
  .contact-msg-card{border:1px solid var(--line); border-radius:12px; padding:16px 18px; margin-bottom:12px; background:var(--ink-900);}
  .contact-msg-card .cm-head{display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:8px;}
  .contact-msg-card h5{font-size:14px; margin-bottom:2px;}
  .contact-msg-card .cm-meta{font-size:12px; color:var(--text-low);}
  .contact-msg-card .cm-body{font-size:13.5px; color:var(--text-mid); white-space:pre-wrap; margin-bottom:10px;}
  .contact-msg-card .cm-actions{display:flex; gap:8px; flex-wrap:wrap;}
  .status-pill{font-size:11px; font-weight:700; padding:3px 10px; border-radius:99px; text-transform:uppercase;}
  .status-pill.new{background:rgba(242,169,59,.15); color:var(--gold);}
  .status-pill.read{background:rgba(91,155,240,.15); color:#5b9bf0;}
  .status-pill.replied{background:rgba(62,207,142,.15); color:var(--green);}
</style>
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
      <a href="admin-students.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/></svg><span>Étudiants</span></a>
      <a href="admin.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span>Cours</span></a>
      <a href="admin-messages.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><span>Messages</span></a>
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
    <div class="app-topbar"><h2 style="font-size:18px; margin:0;">Messages</h2><div class="user-chip"><div class="avatar"><?= htmlspecialchars($adminInitials) ?></div></div></div>

    <div class="app-body">
      <div class="msg-tabs">
        <button class="msg-tab active" id="tabStudents" onclick="AdminMessages.showTab('students')">Étudiants</button>
        <button class="msg-tab" id="tabContact" onclick="AdminMessages.showTab('contact')">Formulaire de contact <span id="contactNewBadge"></span></button>
      </div>

      <div id="panelStudents">
        <div class="msg-shell">
          <div class="msg-convo-list" id="convoList"></div>
          <div class="msg-pane">
            <div class="msg-pane-head" id="paneHead">Sélectionnez une conversation</div>
            <div class="msg-thread" id="msgThread"></div>
            <form class="msg-compose" id="composeForm" style="display:none;">
              <textarea id="composeBody" rows="1" placeholder="Écrire une réponse..." required></textarea>
              <button type="submit" class="btn btn-gold btn-sm">Envoyer</button>
            </form>
          </div>
        </div>
      </div>

      <div id="panelContact" style="display:none;">
        <div id="contactList"></div>
      </div>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script>window.NEXAS_OPEN_WITH = <?= (int) $openWith ?>;</script>
<script src="js/admin-messages.js"></script>
</body>
</html>
