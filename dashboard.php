<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/progress.php';
require_once __DIR__ . '/includes/i18n_content.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$enrolledStmt = $pdo->prepare(
    'SELECT c.id, c.title, c.category, c.thumbnail_path, e.progress_percent
     FROM enrollments e JOIN courses c ON c.id = e.course_id
     WHERE e.user_id = ? ORDER BY e.enrolled_at DESC'
);
$enrolledStmt->execute([$currentUser['id']]);
$myCourses = $enrolledStmt->fetchAll();

$overallProgress = $myCourses ? (int) round(array_sum(array_column($myCourses, 'progress_percent')) / count($myCourses)) : 0;

$lessonsDoneStmt = $pdo->prepare('SELECT COUNT(*) FROM lesson_progress WHERE user_id = ?');
$lessonsDoneStmt->execute([$currentUser['id']]);
$lessonsDone = (int) $lessonsDoneStmt->fetchColumn();

$totalLessonsStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id = l.module_id
     WHERE l.status = "published" AND m.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?)'
);
$totalLessonsStmt->execute([$currentUser['id']]);
$totalLessons = (int) $totalLessonsStmt->fetchColumn();

// Upcoming: next unfinished published lesson per enrolled course.
$upcomingStmt = $pdo->prepare(
    'SELECT l.id, l.title, c.id AS course_id, c.title AS course_title
     FROM lessons l
     JOIN modules m ON m.id = l.module_id
     JOIN courses c ON c.id = m.course_id
     WHERE m.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?)
       AND l.status = "published"
       AND l.id NOT IN (SELECT lesson_id FROM lesson_progress WHERE user_id = ?)
     ORDER BY c.id, m.position, l.position LIMIT 3'
);
$upcomingStmt->execute([$currentUser['id'], $currentUser['id']]);
$upcoming = $upcomingStmt->fetchAll();

$annStmt = $pdo->prepare(
    '(SELECT id, title, body, created_at FROM announcements WHERE course_id IS NULL AND status = "published")
     UNION
     (SELECT id, title, body, created_at FROM announcements WHERE course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?) AND status = "published")
     ORDER BY created_at DESC LIMIT 3'
);
$annStmt->execute([$currentUser['id']]);
$announcements = $annStmt->fetchAll();

$contentLang = effective_content_language();
foreach ($myCourses as &$c) {
    $c['title'] = translated_fields('course', (int) $c['id'], $c, $contentLang)['title'];
}
unset($c);
foreach ($upcoming as &$u) {
    $u['title'] = translated_fields('lesson', (int) $u['id'], $u, $contentLang)['title'];
    $u['course_title'] = translated_fields('course', (int) $u['course_id'], ['title' => $u['course_title']], $contentLang)['title'];
}
unset($u);
foreach ($announcements as &$a) {
    $at = translated_fields('announcement', (int) $a['id'], $a, $contentLang);
    $a['title'] = $at['title'];
    $a['body'] = $at['body'];
}
unset($a);

$adminId = admin_user_id();
$unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND recipient_id = ? AND is_read = 0');
$unreadStmt->execute([$adminId, $currentUser['id']]);
$unreadMessages = (int) $unreadStmt->fetchColumn();

$activeNav = 'dashboard';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($contentLang) ?>" dir="<?= is_rtl_language($contentLang) ? 'rtl' : 'ltr' ?>">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Tableau de bord — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <div class="search-box" style="width:340px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><span>Rechercher des cours...</span></div>
      <div class="flex items-center gap-16">
        <a href="messages.php" class="nav-icon-btn" style="position:relative;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><?php if ($unreadMessages): ?><span class="dot-badge"></span><?php endif; ?></a>
        <?php include __DIR__ . '/includes/notif-bell.php'; ?>
        <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
      </div>
    </div>

    <div class="app-body">
      <div style="display:grid; grid-template-columns:2.6fr 1fr; gap:22px; align-items:start;">
        <div>

          <div class="welcome-banner">
            <div class="welcome-banner-text">
              <h2>Bon retour, <?= htmlspecialchars(explode(' ', $currentUser['name'])[0]) ?> ! 👋</h2>
              <p>Continuez, votre prochaine réussite est plus proche que vous ne le pensez.</p>
            </div>
            <div class="welcome-banner-photo">
              <img src="https://picsum.photos/seed/sunset-harbor-boats/700/400" alt="" loading="lazy">
            </div>
          </div>

          <div class="dash-stats-row">
            <div class="dash-stat-card">
              <div class="top-row">
                <div class="mini-ring-wrap" data-pct="<?= $overallProgress ?>">
                  <svg width="60" height="60" viewBox="0 0 60 60">
                    <circle cx="30" cy="30" r="25" fill="none" stroke="var(--ink-700)" stroke-width="7"/>
                    <circle class="ring-val" cx="30" cy="30" r="25" fill="none" stroke="var(--gold)" stroke-width="7" stroke-linecap="round"/>
                  </svg>
                  <div class="mrv"><?= $overallProgress ?>%</div>
                </div>
                <div><div class="lbl">Progression globale</div></div>
              </div>
              <div class="sub-cta">Continuez comme ça !</div>
            </div>

            <div class="dash-stat-card">
              <div class="top-row">
                <div class="icon-box" style="background:rgba(242,169,59,.14); color:var(--gold);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg></div>
                <div><div class="num"><?= count($myCourses) ?></div><div class="lbl">Cours actifs</div></div>
              </div>
            </div>

            <div class="dash-stat-card">
              <div class="top-row">
                <div class="icon-box" style="background:rgba(62,207,142,.14); color:var(--green);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></div>
                <div><div class="num"><?= $lessonsDone ?> / <?= $totalLessons ?></div><div class="lbl">Leçons terminées</div></div>
              </div>
            </div>

            <div class="dash-stat-card">
              <div class="top-row">
                <div class="icon-box" style="background:rgba(239,106,106,.14); color:var(--red);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg></div>
                <div><div class="num"><?= $unreadMessages ?></div><div class="lbl">Messages non lus</div></div>
              </div>
            </div>
          </div>

          <div class="section-row-head">
            <div class="title-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span>Continuer l'apprentissage</span></div>
            <a href="courses.php">Voir tous mes cours →</a>
          </div>

          <?php if ($myCourses): ?>
          <div class="continue-grid">
            <?php foreach ($myCourses as $c): ?>
            <a href="course-overview.php?id=<?= (int) $c['id'] ?>" class="cc-card" style="text-decoration:none; color:inherit;">
              <div class="cc-photo"><img src="<?= $c['thumbnail_path'] ? 'files/serve.php?type=thumbnail&id=' . (int) $c['id'] : 'https://picsum.photos/seed/course-' . (int) $c['id'] . '/360/225' ?>" alt="" loading="lazy"></div>
              <div class="cc-body">
                <span class="cc-tag tag-blue"><?= htmlspecialchars($c['category']) ?></span>
                <h5><?= htmlspecialchars($c['title']) ?></h5>
                <div class="cc-progress-row"><div class="pbar"><span style="width:<?= (int) $c['progress_percent'] ?>%;"></span></div><span><?= (int) $c['progress_percent'] ?>%</span></div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="empty-state"><p>Vous n'êtes inscrit(e) à aucun cours. <a href="courses.php" class="text-gold">Découvrez le catalogue →</a></p></div>
          <?php endif; ?>

        </div>

        <div>
          <div class="side-panel-card">
            <h4>Prochaines leçons</h4>
            <?php foreach ($upcoming as $u): ?>
            <div class="task-list-item">
              <div class="dot" style="background:var(--gold);"></div>
              <div><h6><?= htmlspecialchars($u['title']) ?></h6><span><?= htmlspecialchars($u['course_title']) ?></span></div>
            </div>
            <?php endforeach; ?>
            <?php if (!$upcoming): ?><p class="text-low" style="font-size:12.5px;">Rien de prévu — bravo, vous êtes à jour !</p><?php endif; ?>
            <a href="courses.php" class="panel-link">Voir tous mes cours →</a>
          </div>

          <div class="side-panel-card">
            <h4>Annonces</h4>
            <?php foreach ($announcements as $a): ?>
            <div class="feedback-list-item">
              <div class="doc-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 5H4a1 1 0 0 0-1 1v13l4-3h13a1 1 0 0 0 1-1V9"/><path d="M14 2h7v7M21 2l-9 9"/></svg></div>
              <div>
                <h6><?= htmlspecialchars($a['title']) ?></h6>
                <p><?= htmlspecialchars($a['body']) ?></p>
                <span class="when"><?= htmlspecialchars(date('d/m/Y', strtotime($a['created_at']))) ?></span>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (!$announcements): ?><p class="text-low" style="font-size:12.5px;">Aucune annonce pour le moment.</p><?php endif; ?>
            <a href="messages.php" class="panel-link">Contacter l'Admin/Mentor →</a>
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
<script src="js/notifications.js"></script>
</body>
</html>
