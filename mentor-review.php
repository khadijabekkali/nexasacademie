<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/notifications.php';

$currentUser = require_admin();
$currentInitials = user_initials($currentUser['name']);

$feedbackSent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['submission_id']) && csrf_check_form()) {
    $subId = (int) $_POST['submission_id'];
    $feedback = trim($_POST['feedback'] ?? '');
    $decision = $_POST['decision'] ?? 'approved'; // approved | revision | rejected

    $stmt = db()->prepare('UPDATE submissions SET status=?, feedback=?, reviewed_at=NOW() WHERE id=?');
    $stmt->execute([$decision, $feedback, $subId]);

    $sub = db()->prepare('SELECT s.user_id, t.title FROM submissions s JOIN tasks t ON t.id = s.task_id WHERE s.id = ?');
    $sub->execute([$subId]);
    if ($row = $sub->fetch()) {
        $decisionLabels = ['approved' => 'approuvée', 'revision' => 'renvoyée pour révision', 'rejected' => 'refusée'];
        $label = $decisionLabels[$decision] ?? 'révisée';
        create_notification(
            (int) $row['user_id'],
            'submission_review',
            "Votre soumission « {$row['title']} » a été {$label}.",
            'task.php'
        );
    }

    $feedbackSent = true;
}

// Pull the oldest pending submission for review (a simple FIFO review queue).
$stmt = db()->prepare(
    'SELECT s.id, s.link_or_file, s.message, s.submitted_at, t.title AS task_title, u.name AS student_name
     FROM submissions s
     JOIN tasks t ON t.id = s.task_id
     JOIN users u ON u.id = s.user_id
     WHERE s.status = "pending"
     ORDER BY s.submitted_at ASC
     LIMIT 1'
);
$stmt->execute();
$submission = $stmt->fetch();

$pendingCount = (int) db()->query('SELECT COUNT(*) FROM submissions WHERE status = "pending"')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>Révision de soumission — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .rev-shell{display:grid; grid-template-columns:1fr 1.3fr 1fr; gap:20px; align-items:start;}
  .detail-row{display:flex; justify-content:space-between; font-size:13px; padding:8px 0; border-bottom:1px solid var(--line-soft);}
  .detail-row:last-child{border:none;}
  .preview-box{border-radius:12px; overflow:hidden; border:1px solid var(--line); aspect-ratio:16/10; background:linear-gradient(135deg, rgba(242,169,59,.18), var(--ink-800)); display:grid; place-items:center; text-align:center; padding:20px;}
  .file-chip{display:flex; align-items:center; gap:8px; padding:9px 11px; border:1px solid var(--line); border-radius:9px; font-size:12.5px; margin-top:8px;}
  .file-chip svg{width:15px; height:15px; color:var(--gold);}
  .review-option{display:flex; gap:10px; align-items:flex-start; padding:11px; border:1px solid var(--line); border-radius:10px; margin-bottom:9px; cursor:pointer; font-size:13px;}
  .review-option.checked{border-color:var(--gold); background:rgba(242,169,59,.06);}
  .review-option input{margin-top:3px;}
  .review-option strong{display:block; font-size:13.5px; color:var(--text-hi);}
  @media (max-width: 1180px){ .rev-shell{grid-template-columns:1fr 1fr;} .rev-shell > div:last-child{grid-column:1 / -1;} }
  @media (max-width: 760px){ .rev-shell{grid-template-columns:1fr;} .rev-shell > div:last-child{grid-column:auto;} }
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
      <a href="dashboard.php" data-i18n="side_dashboard">Tableau de bord</a>
      <a href="mentor-review.php" class="active" data-i18n="nav_courses">Cours</a>
      <a href="#" data-i18n="side_students">Étudiants</a>
      <a href="#" data-i18n="side_tasks">Tâches</a>
      <a href="#" data-i18n="side_messages">Messages</a>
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
      <button class="nav-icon-btn"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg></button>
      <button class="nav-icon-btn"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 4 1.5 5.5 1.5 5.5H4.5S6 12 6 8Z"/><path d="M9.5 17a2.5 2.5 0 0 0 5 0"/></svg></button>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div><?= htmlspecialchars($currentUser['name']) ?></div>
    </div>
  </div>
</header>

<div class="app-body" style="max-width:1280px; margin:0 auto;">
  <p class="text-low" style="font-size:13px; margin-bottom:4px;" data-i18n="review_breadcrumb">Soumissions</p>

  <?php if ($feedbackSent): ?>
    <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px;">
      Retour envoyé avec succès. <?= $pendingCount ?> soumission(s) restante(s) en attente.
    </div>
  <?php endif; ?>

  <?php if (!$submission): ?>
    <div class="card card-pad" style="text-align:center; padding:60px 20px;">
      <h2 style="font-size:19px; margin-bottom:8px;">Aucune soumission en attente</h2>
      <p style="font-size:13.5px;">Toutes les soumissions ont été révisées. Bon travail !</p>
    </div>
  <?php else: ?>
    <h2 style="font-size:21px; margin-bottom:22px;">
      <?= htmlspecialchars($submission['task_title']) ?> — <?= htmlspecialchars($submission['student_name']) ?>
    </h2>

    <div class="rev-shell">
      <div class="card card-pad">
        <span class="eyebrow" data-i18n="detail_eyebrow">Détails de la soumission</span>
        <div class="flex items-center gap-12 mb-16">
          <div class="avatar" style="width:40px; height:40px;"><?= htmlspecialchars(user_initials($submission['student_name'])) ?></div>
          <div>
            <h4 style="font-size:14px;"><?= htmlspecialchars($submission['student_name']) ?></h4>
          </div>
        </div>
        <div class="detail-row"><span class="text-low" data-i18n="submitted_label">Soumis le</span><span><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($submission['submitted_at']))) ?></span></div>
        <div class="detail-row"><span class="text-low" data-i18n="attempt_label">Tâche</span><span><?= htmlspecialchars($submission['task_title']) ?></span></div>
        <label class="mt-16" data-i18n="files_label">Fichiers / Lien</label>
        <div class="file-chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z"/></svg><?= htmlspecialchars($submission['link_or_file'] ?: 'Aucun lien fourni') ?></div>
        <label class="mt-16" data-i18n="message_label">Message de l'étudiant(e)</label>
        <p style="font-size:13px; background:var(--ink-800); border:1px solid var(--line); border-radius:9px; padding:11px;"><?= nl2br(htmlspecialchars($submission['message'] ?: 'Aucun message.')) ?></p>
      </div>

      <div class="card card-pad">
        <span class="eyebrow" data-i18n="preview_eyebrow">Aperçu</span>
        <div class="preview-box" style="position:relative; background:none; padding:0;">
          <img src="https://picsum.photos/seed/research-question-document/600/375" alt="Aperçu du document" class="ph-cover" loading="lazy" style="position:absolute; inset:0;">
          <div style="position:relative; z-index:2; background:rgba(8,10,18,.55); backdrop-filter:blur(2px); padding:16px 20px; border-radius:10px;">
            <h4 style="font-size:16px; margin-bottom:6px; color:#fff;"><?= htmlspecialchars($submission['task_title']) ?></h4>
            <p style="font-size:12px; color:rgba(255,255,255,.8);" data-i18n="preview_sub">Aperçu du document soumis</p>
          </div>
        </div>
      </div>

      <div class="card card-pad">
        <span class="eyebrow" data-i18n="your_review_eyebrow">Votre évaluation</span>
        <form method="post" action="mentor-review.php">
          <?= csrf_field() ?>
          <input type="hidden" name="submission_id" value="<?= (int) $submission['id'] ?>">
          <label data-i18n="feedback_label">Retour</label>
          <textarea name="feedback" rows="5" placeholder="Rédigez votre retour pour l'étudiant(e)..."></textarea>

          <label class="mt-16" data-i18n="status_label2">Statut</label>
          <div class="review-option checked">
            <input type="radio" name="decision" value="approved" checked>
            <div><strong data-i18n="opt_approved">Approuvé — Bon travail !</strong></div>
          </div>
          <div class="review-option">
            <input type="radio" name="decision" value="revision">
            <div><strong data-i18n="opt_revision">Révision requise — À améliorer</strong></div>
          </div>
          <div class="review-option">
            <input type="radio" name="decision" value="rejected">
            <div><strong data-i18n="opt_notapproved">Non approuvé — À refaire</strong></div>
          </div>

          <button type="submit" class="btn btn-gold btn-block mt-24" data-i18n="btn_send_feedback">Envoyer le retour</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
</body>
</html>
