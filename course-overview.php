<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/progress.php';
require_once __DIR__ . '/includes/i18n_content.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$courseId = (int) ($_GET['id'] ?? 0);
if (!$courseId) {
    // Default to the student's most recently enrolled course, if any.
    $stmt = $pdo->prepare('SELECT course_id FROM enrollments WHERE user_id = ? ORDER BY enrolled_at DESC LIMIT 1');
    $stmt->execute([$currentUser['id']]);
    $courseId = (int) $stmt->fetchColumn();
}
if (!$courseId) {
    header('Location: courses.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course || ($course['status'] !== 'published' && !is_admin_role($currentUser['role']))) {
    header('Location: courses.php');
    exit;
}

$enrolled = is_enrolled($currentUser['id'], $courseId);
if ($enrolled) {
    recompute_course_progress($currentUser['id'], $courseId);
}

$contentLang = effective_content_language();
$t = translated_fields('course', $courseId, $course, $contentLang);

$modStmt = $pdo->prepare('SELECT id, title, position FROM modules WHERE course_id = ? ORDER BY position ASC, id ASC');
$modStmt->execute([$courseId]);
$modulesList = $modStmt->fetchAll();

$lessonStmt = $pdo->prepare(
    'SELECT l.id, l.module_id, l.title, l.duration_minutes, l.status,
            (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.lesson_id = l.id AND lp.user_id = ?) AS done
     FROM lessons l WHERE l.module_id = ? ORDER BY l.position ASC, l.id ASC'
);

$totalLessons = 0;
$doneLessons = 0;
foreach ($modulesList as &$mod) {
    $mod['title'] = translated_fields('module', (int) $mod['id'], $mod, $contentLang)['title'];
    $lessonStmt->execute([$currentUser['id'], $mod['id']]);
    $mod['lessons'] = $lessonStmt->fetchAll();
    foreach ($mod['lessons'] as &$l) {
        $l['title'] = translated_fields('lesson', (int) $l['id'], $l, $contentLang)['title'];
        if ($l['status'] === 'published' || is_admin_role($currentUser['role'])) {
            $totalLessons++;
            if ($l['done']) {
                $doneLessons++;
            }
        }
    }
    unset($l);
}
unset($mod);

$progressPercent = $totalLessons > 0 ? (int) round(($doneLessons / $totalLessons) * 100) : 0;

$resStmt = $pdo->prepare('SELECT id, title, resource_type, original_name FROM resources WHERE course_id = ? AND lesson_id IS NULL AND status = "visible" ORDER BY created_at DESC LIMIT 5');
$resStmt->execute([$courseId]);
$courseResources = $resStmt->fetchAll();

$activeNav = 'courses';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($contentLang) ?>" dir="<?= is_rtl_language($contentLang) ? 'rtl' : 'ltr' ?>">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title><?= htmlspecialchars($t['title']) ?> — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <a href="courses.php" class="back-link"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span>Mes cours</span></a>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:4px;"><?= htmlspecialchars($t['title']) ?></h2>
      <p style="font-size:13.5px; margin-bottom:20px; max-width:640px;"><?= htmlspecialchars($t['short_description'] ?: '') ?></p>

      <?php if (!$enrolled): ?>
        <div class="card card-pad" style="margin-bottom:24px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
          <div>
            <h4 style="font-size:15px; margin-bottom:4px;">Vous n'êtes pas encore inscrit(e) à ce cours.</h4>
            <p style="font-size:13px;"><?= (float) $course['price'] > 0
                ? 'Ce cours est payant (' . number_format((float) $course['price'], 2) . ' MAD) — réglez par virement bancaire pour y accéder.'
                : 'Inscrivez-vous pour accéder aux leçons, vidéos et ressources.' ?></p>
          </div>
          <?php if ((float) $course['price'] > 0): ?>
            <a href="payment.php?course_id=<?= (int) $courseId ?>" class="btn btn-gold">Effectuer un virement bancaire</a>
          <?php else: ?>
            <button class="btn btn-gold" id="enrollBtn">S'inscrire maintenant</button>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="co-main-shell">
        <div>
          <div class="co-module-list-card">
            <div class="co-module-list-head"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span>Contenu du cours</span></div>

            <?php if (!$modulesList): ?>
              <div class="empty-state"><p>Ce cours n'a pas encore de contenu publié.</p></div>
            <?php endif; ?>

            <?php $counter = 0; foreach ($modulesList as $mod): ?>
              <div style="padding:10px 0 4px; font-size:12.5px; font-weight:700; color:var(--text-low); text-transform:uppercase; letter-spacing:.04em;"><?= htmlspecialchars($mod['title']) ?></div>
              <?php foreach ($mod['lessons'] as $l):
                  if ($l['status'] !== 'published' && !is_admin_role($currentUser['role'])) continue;
                  $counter++;
                  $statusClass = $l['done'] ? 'done' : 'todo';
                  $statusLabel = $l['done'] ? 'Terminé' : 'À faire';
                  $stClass = $l['done'] ? 'st-done' : 'st-todo';
              ?>
              <a class="co-mod-row" href="lesson.php?id=<?= (int) $l['id'] ?>" style="text-decoration:none; color:inherit; <?= $enrolled ? '' : 'pointer-events:none; opacity:.5;' ?>">
                <div class="co-mod-num <?= $statusClass ?>"><?= $counter ?></div>
                <div class="m-title"><?= htmlspecialchars($l['title']) ?><?= $l['status'] === 'draft' ? ' <span class="text-low">(brouillon)</span>' : '' ?></div>
                <div class="m-time"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg><?= (int) ($l['duration_minutes'] ?: 0) ?> min</div>
                <div class="co-mod-status <?= $stClass ?>"><span><?= $statusLabel ?></span></div>
              </a>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <div class="co-progress-card">
            <h4>Progression du cours</h4>
            <div class="co-progress-inner">
              <div class="co-donut-wrap">
                <div class="co-donut-ring" style="background:conic-gradient(var(--green) 0% <?= $progressPercent ?>%, var(--ink-700) <?= $progressPercent ?>% 100%);"></div>
                <div class="co-donut-hole"><div class="num"><?= $progressPercent ?>%</div><div class="lbl">Progression</div></div>
              </div>
              <div class="co-legend-v2">
                <div class="li"><span class="l"><span class="dot done"></span><span>Terminé</span></span><strong><?= $doneLessons ?></strong></div>
                <div class="li"><span class="l"><span class="dot todo"></span><span>À faire</span></span><strong><?= max(0, $totalLessons - $doneLessons) ?></strong></div>
              </div>
            </div>
          </div>

          <?php if ($courseResources): ?>
          <div style="margin-bottom:8px;">
            <h4 style="font-size:14.5px; margin-bottom:12px;">Ressources du cours</h4>
            <?php foreach ($courseResources as $r): ?>
            <a class="co-resource-card" href="files/serve.php?type=resource&id=<?= (int) $r['id'] ?>" target="_blank" style="text-decoration:none; color:inherit;">
              <div class="r-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4M12 4 7 9M12 4l5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg></div>
              <div><h5><?= htmlspecialchars($r['title']) ?></h5><span><?= htmlspecialchars($r['original_name'] ?: '') ?></span></div>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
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
<script>
document.getElementById('enrollBtn')?.addEventListener('click', async (e) => {
  e.target.disabled = true; e.target.textContent = '...';
  const fd = new FormData();
  fd.append('action', 'enroll');
  fd.append('course_id', <?= (int) $courseId ?>);
  const res = await fetch('api/enroll.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.ok) window.location.reload();
  else { e.target.disabled = false; e.target.textContent = "S'inscrire maintenant"; alert(data.error || 'Erreur'); }
});
</script>
</body>
</html>
