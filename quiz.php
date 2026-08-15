<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/i18n_content.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$quizId = (int) ($_GET['id'] ?? 0);
$activeNav = 'quiz';

if (!$quizId) {
    // Listing: every published quiz across the student's enrolled courses.
    $stmt = $pdo->prepare(
        'SELECT z.id, z.title, z.description, z.passing_score, z.max_attempts, c.id AS course_id, c.title AS course_title,
                (SELECT COUNT(*) FROM quiz_questions q WHERE q.quiz_id = z.id) AS question_count,
                (SELECT COUNT(*) FROM quiz_attempts a WHERE a.quiz_id = z.id AND a.user_id = ? AND a.submitted_at IS NOT NULL) AS attempts_used,
                (SELECT MAX(a.passed) FROM quiz_attempts a WHERE a.quiz_id = z.id AND a.user_id = ? AND a.submitted_at IS NOT NULL) AS passed,
                (SELECT MAX(a.score_percent) FROM quiz_attempts a WHERE a.quiz_id = z.id AND a.user_id = ? AND a.submitted_at IS NOT NULL) AS best_score
         FROM quizzes z
         JOIN courses c ON c.id = z.course_id
         WHERE z.status = "published" AND z.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?)
         ORDER BY c.title ASC, z.position ASC'
    );
    $stmt->execute([$currentUser['id'], $currentUser['id'], $currentUser['id'], $currentUser['id']]);
    $quizzes = $stmt->fetchAll();
    $contentLang = effective_content_language();
    foreach ($quizzes as &$q) {
        $qt = translated_fields('quiz', (int) $q['id'], $q, $contentLang);
        $q['title'] = $qt['title'];
        $q['description'] = $qt['description'];
        $q['course_title'] = translated_fields('course', (int) $q['course_id'], ['title' => $q['course_title']], $contentLang)['title'];
    }
    unset($q);
} else {
    $contentLang = effective_content_language();
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($contentLang) ?>" dir="<?= is_rtl_language($contentLang) ? 'rtl' : 'ltr' ?>">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Quiz — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .quiz-card{border:1px solid var(--line); border-radius:14px; padding:18px 20px; margin-bottom:14px; background:var(--ink-900);}
  .quiz-card h4{font-size:15px; margin-bottom:4px;}
  .quiz-meta{display:flex; gap:14px; flex-wrap:wrap; font-size:12px; color:var(--text-low); margin:8px 0 12px;}
  .quiz-question{border:1px solid var(--line); border-radius:12px; padding:16px 18px; margin-bottom:14px;}
  .quiz-question h5{font-size:14px; margin-bottom:10px;}
  .quiz-option{display:flex; align-items:center; gap:10px; padding:9px 12px; border:1px solid var(--line); border-radius:9px; margin-bottom:8px; font-size:13.5px; cursor:pointer;}
  .quiz-option:hover{border-color:var(--gold);}
  .quiz-option.picked{border-color:var(--gold); background:rgba(242,169,59,.06);}
  .quiz-option.correct{border-color:var(--green); background:rgba(62,207,142,.08);}
  .quiz-option.incorrect{border-color:var(--red); background:rgba(239,106,106,.08);}
  .quiz-result{text-align:center; padding:40px 20px;}
  .quiz-result .score{font-size:44px; font-weight:700; color:var(--gold); margin:12px 0;}
</style>
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <div><h3 style="font-size:19px;">Quiz</h3></div>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <?php if (!$quizId): ?>
        <p style="font-size:13.5px; margin-bottom:22px;">Validez vos acquis avec les quiz de vos cours.</p>
        <?php if (!$quizzes): ?>
          <div class="empty-state"><p>Aucun quiz disponible pour le moment. Inscrivez-vous à un cours pour en débloquer.</p></div>
        <?php else: ?>
          <?php foreach ($quizzes as $q):
              $usedUp = $q['max_attempts'] > 0 && (int) $q['attempts_used'] >= (int) $q['max_attempts'];
          ?>
          <div class="quiz-card">
            <span class="cc-tag tag-blue"><?= htmlspecialchars($q['course_title']) ?></span>
            <h4><?= htmlspecialchars($q['title']) ?></h4>
            <p style="font-size:13px; color:var(--text-mid);"><?= htmlspecialchars($q['description'] ?: '') ?></p>
            <div class="quiz-meta">
              <span><?= (int) $q['question_count'] ?> question(s)</span>
              <span>Seuil de réussite : <?= (int) $q['passing_score'] ?>%</span>
              <span><?= $q['max_attempts'] > 0 ? (int) $q['attempts_used'] . ' / ' . (int) $q['max_attempts'] . ' tentative(s)' : (int) $q['attempts_used'] . ' tentative(s) (illimité)' ?></span>
              <?php if ($q['best_score'] !== null): ?>
                <span class="badge <?= $q['passed'] ? 'badge-green' : 'badge-red' ?>">Meilleur score : <?= (int) $q['best_score'] ?>% — <?= $q['passed'] ? 'Réussi' : 'Non réussi' ?></span>
              <?php endif; ?>
            </div>
            <?php if ($usedUp): ?>
              <button class="btn btn-ghost btn-sm" disabled>Tentatives épuisées</button>
            <?php else: ?>
              <a href="quiz.php?id=<?= (int) $q['id'] ?>" class="btn btn-gold btn-sm"><?= $q['attempts_used'] > 0 ? 'Retenter le quiz' : 'Commencer le quiz' ?></a>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php else: ?>
        <a href="quiz.php" class="back-link" style="margin-bottom:16px; display:inline-flex;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span>Tous les quiz</span></a>
        <div id="quizContainer" style="max-width:720px;"><p class="text-low">Chargement…</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<?php if ($quizId): ?>
<script>window.NEXAS_QUIZ_ID = <?= (int) $quizId ?>;</script>
<script src="js/quiz.js"></script>
<?php endif; ?>
</body>
</html>
