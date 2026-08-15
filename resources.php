<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT r.id, r.title, r.resource_type, r.original_name, r.created_at, c.title AS course_title, l.title AS lesson_title
     FROM resources r
     JOIN courses c ON c.id = r.course_id
     LEFT JOIN lessons l ON l.id = r.lesson_id
     WHERE r.status = "visible" AND r.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?)
     ORDER BY r.created_at DESC'
);
$stmt->execute([$currentUser['id']]);
$resources = $stmt->fetchAll();

$activeNav = 'resources';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Ressources téléchargeables — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <div class="search-box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><span>Rechercher une ressource...</span></div>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:6px;">Ressources téléchargeables</h2>
      <p style="font-size:13.5px; margin-bottom:26px;">Accédez aux fichiers partagés par l'Admin/Mentor pour vos cours.</p>

      <?php if (!$resources): ?>
        <div class="empty-state"><p>Aucune ressource disponible pour le moment. Inscrivez-vous à un cours pour en débloquer.</p></div>
      <?php else: ?>
      <div class="res-grid">
        <?php foreach ($resources as $r): ?>
        <div class="card res-card">
          <div class="res-icon <?= htmlspecialchars($r['resource_type']) ?>"><?= strtoupper(htmlspecialchars($r['resource_type'])) ?></div>
          <h5><?= htmlspecialchars($r['title']) ?></h5>
          <p style="font-size:11.5px; color:var(--text-low); margin:-6px 0 8px;"><?= htmlspecialchars($r['course_title']) ?><?= $r['lesson_title'] ? ' · ' . htmlspecialchars($r['lesson_title']) : '' ?></p>
          <a href="files/serve.php?type=resource&id=<?= (int) $r['id'] ?>" class="res-dl" target="_blank"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4M12 4 7 9M12 4l5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg><span>Télécharger</span></a>
        </div>
        <?php endforeach; ?>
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
