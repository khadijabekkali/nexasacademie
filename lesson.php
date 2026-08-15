<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/progress.php';
require_once __DIR__ . '/includes/i18n_content.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$lessonId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT l.*, m.course_id, m.title AS module_title, m.position AS module_position, c.title AS course_title
     FROM lessons l JOIN modules m ON m.id = l.module_id JOIN courses c ON c.id = m.course_id
     WHERE l.id = ?'
);
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    header('Location: courses.php');
    exit;
}
$courseId = (int) $lesson['course_id'];
$isAdmin = is_admin_role($currentUser['role']);
$enrolled = is_enrolled($currentUser['id'], $courseId);

if (!$isAdmin && (!$enrolled || $lesson['status'] !== 'published')) {
    header('Location: course-overview.php?id=' . $courseId);
    exit;
}

$videoStmt = $pdo->prepare('SELECT * FROM lesson_videos WHERE lesson_id = ?');
$videoStmt->execute([$lessonId]);
$video = $videoStmt->fetch();

$subtitles = [];
if ($video) {
    $subStmt = $pdo->prepare('SELECT * FROM video_subtitles WHERE video_id = ? ORDER BY language');
    $subStmt->execute([$video['id']]);
    $subtitles = $subStmt->fetchAll();
}

$resStmt = $pdo->prepare('SELECT id, title, resource_type, original_name FROM resources WHERE lesson_id = ? AND status = "visible" ORDER BY created_at DESC');
$resStmt->execute([$lessonId]);
$lessonResources = $resStmt->fetchAll();

$isDone = false;
if ($enrolled) {
    $doneStmt = $pdo->prepare('SELECT 1 FROM lesson_progress WHERE user_id = ? AND lesson_id = ?');
    $doneStmt->execute([$currentUser['id'], $lessonId]);
    $isDone = (bool) $doneStmt->fetchColumn();
}

// Sibling lessons within the same module, for the sidebar list.
$siblingStmt = $pdo->prepare(
    'SELECT l.id, l.title, l.duration_minutes, l.status,
            (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.lesson_id = l.id AND lp.user_id = ?) AS done
     FROM lessons l WHERE l.module_id = ? ORDER BY l.position ASC, l.id ASC'
);
$siblingStmt->execute([$currentUser['id'], $lesson['module_id']]);
$siblings = $siblingStmt->fetchAll();

$contentLang = effective_content_language();
$t = translated_fields('lesson', $lessonId, $lesson, $contentLang);
$lesson['module_title'] = translated_fields('module', (int) $lesson['module_id'], ['title' => $lesson['module_title']], $contentLang)['title'];
foreach ($siblings as &$s) {
    $s['title'] = translated_fields('lesson', (int) $s['id'], $s, $contentLang)['title'];
}
unset($s);

// Recent questions this student has already asked about this lesson.
$qStmt = $pdo->prepare(
    "SELECT m.body, m.sender_id, m.created_at FROM messages m
     WHERE m.lesson_id = ? AND (m.sender_id = ? OR m.recipient_id = ?)
     ORDER BY m.created_at ASC"
);
$qStmt->execute([$lessonId, $currentUser['id'], $currentUser['id']]);
$lessonMessages = $qStmt->fetchAll();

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
<style>
  .lesson-shell-v2{display:grid; grid-template-columns:2fr 1fr; gap:22px; align-items:start;}
  .video-wrap{border-radius:16px; overflow:hidden; border:1px solid var(--line); background:var(--ink-900);}
  .video-wrap video{width:100%; display:block; aspect-ratio:16/9; background:#000;}
  .video-empty{aspect-ratio:16/9; display:flex; align-items:center; justify-content:center; color:var(--text-low); font-size:13.5px;}
  .subtitle-picker{display:flex; gap:8px; padding:10px 16px; border-top:1px solid var(--line); font-size:12.5px; align-items:center; flex-wrap:wrap;}
  .subtitle-picker button{padding:5px 10px; border-radius:7px; border:1px solid var(--line); background:none; color:var(--text-mid); cursor:pointer; font-size:12px;}
  .subtitle-picker button.active{border-color:var(--gold); color:var(--gold);}
  .qa-item{padding:10px 12px; border-radius:10px; margin-bottom:8px; font-size:13px; background:var(--ink-800); border:1px solid var(--line);}
  .qa-item.mine{background:rgba(242,169,59,.08); border-color:rgba(242,169,59,.3);}
  .qa-item .who{font-size:11px; color:var(--text-low); margin-bottom:3px;}
  @media (max-width: 980px){ .lesson-shell-v2{grid-template-columns:1fr;} }
</style>
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <a href="course-overview.php?id=<?= $courseId ?>" class="back-link"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span>Retour au cours</span></a>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <div class="flex items-center gap-12 mb-16">
        <h2 style="font-size:20px;"><?= htmlspecialchars($t['title']) ?></h2>
        <?php if ($isDone): ?><span class="badge badge-green">✓ Terminé</span><?php endif; ?>
      </div>

      <div class="lesson-shell-v2">
        <div>
          <div class="video-wrap">
            <?php if ($video): ?>
              <video id="lessonVideo" controls preload="metadata" poster="">
                <source src="files/serve.php?type=video&id=<?= (int) $video['id'] ?>" type="<?= htmlspecialchars($video['mime_type'] ?: 'video/mp4') ?>">
                <?php foreach ($subtitles as $s): ?>
                <track kind="subtitles" srclang="<?= htmlspecialchars($s['language']) ?>" label="<?= htmlspecialchars($s['label']) ?>" src="files/serve.php?type=subtitle&id=<?= (int) $s['id'] ?>">
                <?php endforeach; ?>
                Votre navigateur ne prend pas en charge la lecture vidéo.
              </video>
              <?php if ($subtitles): ?>
              <div class="subtitle-picker">
                <span class="text-low">Sous-titres :</span>
                <button type="button" onclick="setSubtitleTrack(null)" class="active">Désactivés</button>
                <?php foreach ($subtitles as $s): ?>
                <button type="button" onclick="setSubtitleTrack('<?= htmlspecialchars($s['language']) ?>')"><?= htmlspecialchars($s['label']) ?></button>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            <?php else: ?>
              <div class="video-empty">Aucune vidéo n'a encore été ajoutée pour cette leçon.</div>
            <?php endif; ?>
          </div>

          <?php if ($t['content']): ?>
          <p style="font-size:14.5px; max-width:640px; margin-top:18px;"><?= nl2br(htmlspecialchars($t['content'])) ?></p>
          <?php endif; ?>

          <?php if ($lessonResources): ?>
          <div class="mt-24">
            <span class="eyebrow">Ressources de cette leçon</span>
            <div class="res-grid" style="margin-top:12px;">
              <?php foreach ($lessonResources as $r): ?>
              <div class="card res-card">
                <div class="res-icon <?= htmlspecialchars($r['resource_type']) ?>"><?= strtoupper(htmlspecialchars($r['resource_type'])) ?></div>
                <h5><?= htmlspecialchars($r['title']) ?></h5>
                <a href="files/serve.php?type=resource&id=<?= (int) $r['id'] ?>" class="res-dl" target="_blank"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4M12 4 7 9M12 4l5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg><span>Télécharger</span></a>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <div class="mt-24">
            <span class="eyebrow">Poser une question sur cette leçon</span>
            <div style="margin-top:10px; max-width:560px;">
              <?php foreach ($lessonMessages as $m): ?>
                <div class="qa-item <?= $m['sender_id'] == $currentUser['id'] ? 'mine' : '' ?>">
                  <div class="who"><?= $m['sender_id'] == $currentUser['id'] ? 'Vous' : 'Admin / Mentor' ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['created_at']))) ?></div>
                  <?= nl2br(htmlspecialchars($m['body'])) ?>
                </div>
              <?php endforeach; ?>
              <?php if (!$lessonMessages): ?><p class="text-low" style="font-size:12.5px; margin-bottom:10px;">Aucune question posée pour cette leçon.</p><?php endif; ?>
              <form id="lessonQuestionForm">
                <textarea id="questionBody" rows="2" placeholder="Écrivez votre question à l'Admin/Mentor..." style="width:100%; border-radius:9px; border:1px solid var(--line); background:var(--ink-800); color:var(--text-hi); padding:10px 12px; font-size:13px;"></textarea>
                <button type="submit" class="btn btn-gold btn-sm mt-8">Envoyer la question</button>
              </form>
            </div>
          </div>

          <div class="flex justify-between mt-24">
            <button class="btn btn-gold" id="completeToggleBtn" data-done="<?= $isDone ? '1' : '0' ?>"><?= $isDone ? 'Marquer comme non terminé' : 'Marquer comme terminé' ?></button>
            <a href="course-overview.php?id=<?= $courseId ?>" class="btn btn-ghost">Retour au cours →</a>
          </div>
        </div>

        <div class="card card-pad">
          <span class="eyebrow"><?= htmlspecialchars($lesson['module_title']) ?></span>
          <?php foreach ($siblings as $s): if ($s['status'] !== 'published' && !$isAdmin) continue; ?>
          <a href="lesson.php?id=<?= (int) $s['id'] ?>" class="sub-lesson <?= $s['done'] ? 'done' : 'todo' ?>" style="text-decoration:none; color:inherit; <?= $s['id'] == $lessonId ? 'outline:1px solid var(--gold); border-radius:8px;' : '' ?>">
            <div class="sl-left"><span><?= htmlspecialchars($s['title']) ?></span><span class="sl-num"><?= (int) ($s['duration_minutes'] ?: 0) ?> min</span></div>
            <?php if ($s['done']): ?><svg class="status-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
            <?php else: ?><svg class="status-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/></svg><?php endif; ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="toast" id="toast"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg><span>Enregistré ✓</span></div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<script>
function setSubtitleTrack(lang) {
  const video = document.getElementById('lessonVideo');
  if (!video) return;
  Array.from(video.textTracks).forEach(t => { t.mode = (lang && t.language === lang) ? 'showing' : 'hidden'; });
  document.querySelectorAll('.subtitle-picker button').forEach(b => b.classList.remove('active'));
  event.target.classList.add('active');
}

document.getElementById('completeToggleBtn')?.addEventListener('click', async (e) => {
  const btn = e.target;
  const done = btn.dataset.done === '1';
  const fd = new FormData();
  fd.append('action', done ? 'uncomplete' : 'complete');
  fd.append('lesson_id', <?= (int) $lessonId ?>);
  const res = await fetch('api/progress.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.ok) {
    btn.dataset.done = done ? '0' : '1';
    btn.textContent = done ? 'Marquer comme terminé' : 'Marquer comme non terminé';
    const toast = document.getElementById('toast');
    toast.querySelector('span').textContent = done ? 'Marqué comme non terminé' : 'Leçon terminée ✓ (' + data.progress_percent + '% du cours)';
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 2600);
  }
});

document.getElementById('lessonQuestionForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const textarea = document.getElementById('questionBody');
  const body = textarea.value.trim();
  if (!body) return;
  const fd = new FormData();
  fd.append('action', 'send');
  fd.append('body', body);
  fd.append('course_id', <?= (int) $courseId ?>);
  fd.append('lesson_id', <?= (int) $lessonId ?>);
  const res = await fetch('api/messages.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.ok) window.location.reload();
});
</script>
</body>
</html>
