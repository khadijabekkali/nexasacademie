<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);

// This page represents Task #1 ("Définir votre question de recherche") from the seed data.
const TASK_ID = 1;
$submitSuccess = false;
$submitError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $submitError = 'Session expirée. Merci de recharger la page et réessayer.';
    } else {
    $link = trim($_POST['link'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($link === '') {
        $submitError = 'Merci de coller un lien vers votre projet.';
    } else {
        $stmt = db()->prepare(
            'INSERT INTO submissions (task_id, user_id, link_or_file, message, status) VALUES (?,?,?,?,"pending")'
        );
        $stmt->execute([TASK_ID, $currentUser['id'], $link, $message]);

        db()->prepare(
            'INSERT INTO verifications (type, title, detail, user_id, status)
             VALUES ("submission", "Définir votre question de recherche", ?, ?, "pending")'
        )->execute(["Nouvelle soumission de {$currentUser['name']} à réviser.", $currentUser['id']]);

        $submitSuccess = true;
    }
    }
}

// Real status + attempt count for the logged-in user on this task.
$stmt = db()->prepare('SELECT COUNT(*) FROM submissions WHERE task_id = ? AND user_id = ?');
$stmt->execute([TASK_ID, $currentUser['id']]);
$attemptCount = (int) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT status FROM submissions WHERE task_id = ? AND user_id = ? ORDER BY submitted_at DESC LIMIT 1');
$stmt->execute([TASK_ID, $currentUser['id']]);
$latestStatus = $stmt->fetchColumn() ?: null;
$statusLabels = [
    null        => ['Non soumis', 'badge-mid'],
    'pending'   => ['En révision', 'badge-gold'],
    'approved'  => ['Approuvé', 'badge-green'],
    'revision'  => ['Révision demandée', 'badge-gold'],
    'rejected'  => ['Non approuvé', 'badge-red'],
];
[$statusText, $statusClass] = $statusLabels[$latestStatus] ?? $statusLabels[null];
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>Votre premier projet — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .task-shell{display:grid; grid-template-columns:1.4fr 1fr; gap:24px; align-items:start;}
  .req-list{display:flex; flex-direction:column; gap:10px; margin:16px 0 20px;}
  .req-list li{display:flex; align-items:flex-start; gap:9px; font-size:13.5px; color:var(--text-mid);}
  .req-list svg{width:15px; height:15px; color:var(--gold); margin-top:2px; flex:none;}
  .status-row{display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--line-soft); font-size:13.5px;}
  .status-row:last-child{border:none;}
  @media (max-width: 980px){ .task-shell{grid-template-columns:1fr;} }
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
      <a href="task.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg><span data-i18n="side_tasks">Tâches</span></a>
      <a href="progress.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg><span data-i18n="side_progress">Progression</span></a>
      <a href="messages.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><span data-i18n="side_messages">Messages</span></a>
    </nav>
    <div style="margin-top:auto;"><div class="user-chip"><div class="avatar">KB</div>Khadija Bekkali</div></div>
  </aside>

  <div class="app-main">
    <div class="app-topbar">
      <div>
        <p class="text-low" style="font-size:12.5px;" data-i18n="task_breadcrumb">Module 1 · Tâche</p>
        <h3 style="font-size:19px;" data-i18n="task_title">Définir votre question de recherche</h3>
      </div>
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
        <div class="user-chip"><div class="avatar">KB</div></div>
      </div>
    </div>

    <div class="app-body">
      <div class="task-shell">
        <div>
          <div class="card card-pad">
            <span class="eyebrow" data-i18n="task_desc_eyebrow">Description de la tâche</span>
            <p style="font-size:14.5px;" data-i18n="task_desc_text">Formulez la question de recherche de votre revue systématique à l'aide d'un cadre reconnu (PICO, PICo, SPIDER, etc.). Votre soumission doit inclure :</p>
            <ul class="req-list mt-16">
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="req1">Votre question de recherche formulée selon un cadre (PICO, PICo, SPIDER...)</span></li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="req2">La justification du choix de ce cadre</span></li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="req3">3 mots-clés et leurs synonymes pour chaque concept</span></li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="req4">Un paragraphe de contexte justifiant la pertinence de la revue</span></li>
            </ul>
            <a href="#" class="text-gold" style="font-size:13px; font-weight:600;" data-i18n="task_view_req">Voir les exigences (PDF) ↗</a>
          </div>

          <div class="card card-pad mt-24">
            <span class="eyebrow" data-i18n="task_status_eyebrow">Statut de la tâche</span>
            <div class="status-row"><span class="text-low" data-i18n="status_label">Statut</span><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($statusText) ?></span></div>
            <div class="status-row"><span class="text-low" data-i18n="attempts_label">Tentatives</span><span><?= $attemptCount ?></span></div>
            <p class="mt-16" style="font-size:13px;" data-i18n="task_status_note">Soumettez votre travail pour recevoir les retours de votre mentor.</p>
          </div>
        </div>

        <div class="card card-pad">
          <span class="eyebrow" data-i18n="submit_eyebrow">Soumettre votre travail</span>

          <?php if ($submitSuccess): ?>
            <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin:16px 0;">
              Votre travail a été soumis avec succès. Votre mentor le passera en revue prochainement.
            </div>
          <?php elseif ($submitError): ?>
            <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin:16px 0;">
              <?= htmlspecialchars($submitError) ?>
            </div>
          <?php endif; ?>

          <label class="mt-16" style="margin-bottom:8px;" data-i18n="upload_label">Téléverser votre résultat</label>
          <form method="post" action="task.php">
            <?= csrf_field() ?>
            <div class="dropzone">
              <input type="file" hidden>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4M12 4 7 9M12 4l5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
              <div class="dz-label" data-i18n="dz_text">Glissez-déposez votre fichier ici<br>ou cliquez pour parcourir</div>
              <p style="font-size:11.5px; margin-top:8px;" data-i18n="dz_support">Formats acceptés : .zip, .rar, .pdf, .png, .jpg — 50 Mo max</p>
            </div>

            <div class="field mt-24">
              <label data-i18n="link_label">Ou collez le lien de votre projet</label>
              <input type="url" name="link" placeholder="https://votre-lien.com" data-i18n-placeholder="link_placeholder">
            </div>

            <div class="field">
              <label data-i18n="msg_label">Ajouter un message (facultatif)</label>
              <textarea name="message" rows="3" placeholder="Écrivez un message à votre mentor..." data-i18n-placeholder="msg_placeholder"></textarea>
            </div>

            <button type="submit" class="btn btn-gold btn-block" data-i18n="btn_submit_review">Soumettre pour révision</button>
          </form>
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
