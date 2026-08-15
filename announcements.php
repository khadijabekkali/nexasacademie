<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/i18n_content.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$isAdmin = is_admin_role($currentUser['role']);
$pdo = db();

$filterCourse = $_GET['course'] ?? '';

$myCoursesStmt = $pdo->prepare(
    $isAdmin
        ? 'SELECT id, title FROM courses ORDER BY title ASC'
        : 'SELECT c.id, c.title FROM courses c JOIN enrollments e ON e.course_id = c.id WHERE e.user_id = ? ORDER BY c.title ASC'
);
$myCoursesStmt->execute($isAdmin ? [] : [$currentUser['id']]);
$myCourses = $myCoursesStmt->fetchAll();

$sql = 'SELECT a.id, a.title, a.body, a.course_id, a.created_at, c.title AS course_title
        FROM announcements a LEFT JOIN courses c ON c.id = a.course_id
        WHERE a.status = "published"';
$params = [];
if (!$isAdmin) {
    $sql .= ' AND (a.course_id IS NULL OR a.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?))';
    $params[] = $currentUser['id'];
}
if ($filterCourse === 'global') {
    $sql .= ' AND a.course_id IS NULL';
} elseif ($filterCourse !== '') {
    $sql .= ' AND a.course_id = ?';
    $params[] = (int) $filterCourse;
}
$sql .= ' ORDER BY a.created_at DESC LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();

$contentLang = effective_content_language();
foreach ($announcements as &$a) {
    $at = translated_fields('announcement', (int) $a['id'], $a, $contentLang);
    $a['title'] = $at['title'];
    $a['body'] = $at['body'];
}
unset($a);

$activeNav = 'announcements';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($contentLang) ?>" dir="<?= is_rtl_language($contentLang) ? 'rtl' : 'ltr' ?>">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Annonces — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .ann-card{border:1px solid var(--line); border-radius:14px; padding:18px 20px; margin-bottom:14px; background:var(--ink-900);}
  .ann-card h4{font-size:15px; margin-bottom:6px;}
</style>
</head>
<body>

<div class="app-shell">
  <?php if ($isAdmin): ?>
    <aside class="sidebar">
      <a href="index.php" class="brand nexas-brand">
        <span class="nexas-mark"><svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/><path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/><path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/><circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/><path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/><path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/></svg></span>
        <span class="nexas-word"><span class="nexas-name">NEXAS</span><span class="nexas-sub">ACADÉMIE</span><span class="admin-badge">Admin</span></span>
      </a>
      <nav class="side-links">
        <a href="admin.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg><span>Tableau de bord</span></a>
        <a href="announcements.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 5H4a1 1 0 0 0-1 1v13l4-3h13a1 1 0 0 0 1-1V9"/><path d="M14 2h7v7M21 2l-9 9"/></svg><span>Annonces</span></a>
        <a href="community.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span>Communauté</span></a>
        <a href="settings.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/></svg><span>Paramètres</span></a>
      </nav>
      <div style="margin-top:auto;">
        <a href="logout.php" style="display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:9px; font-size:14px; color:var(--text-mid);"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg><span>Déconnexion</span></a>
      </div>
    </aside>
  <?php else: ?>
    <?php include __DIR__ . '/includes/student-nav.php'; ?>
  <?php endif; ?>

  <div class="app-main">
    <div class="app-topbar">
      <div><h3 style="font-size:19px;">Annonces</h3></div>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <div class="verify-tabs">
        <a href="announcements.php" class="verify-tab <?= $filterCourse === '' ? 'active' : '' ?>" style="text-decoration:none;">Toutes</a>
        <a href="announcements.php?course=global" class="verify-tab <?= $filterCourse === 'global' ? 'active' : '' ?>" style="text-decoration:none;">Plateforme</a>
        <?php foreach ($myCourses as $c): ?>
          <a href="announcements.php?course=<?= (int) $c['id'] ?>" class="verify-tab <?= $filterCourse == $c['id'] ? 'active' : '' ?>" style="text-decoration:none;"><?= htmlspecialchars($c['title']) ?></a>
        <?php endforeach; ?>
      </div>

      <div style="max-width:760px;">
        <?php if (!$announcements): ?>
          <div class="empty-state"><p>Aucune annonce pour le moment.</p></div>
        <?php else: foreach ($announcements as $a): ?>
          <div class="ann-card">
            <div class="comm-meta" style="font-size:11.5px; color:var(--text-low); margin-bottom:6px;">
              <span class="cc-tag tag-blue"><?= $a['course_title'] ? htmlspecialchars($a['course_title']) : 'Toute la plateforme' ?></span>
              <span style="margin-left:8px;"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($a['created_at']))) ?></span>
            </div>
            <h4><?= htmlspecialchars($a['title']) ?></h4>
            <p style="font-size:13.5px; white-space:pre-wrap; color:var(--text-mid);"><?= htmlspecialchars($a['body']) ?></p>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
</body>
</html>
