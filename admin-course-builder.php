<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$admin = require_admin();
$adminInitials = user_initials($admin['name']);

$courseId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM courses WHERE id = ?');
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course) {
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Contenu du cours — <?= htmlspecialchars($course['title']) ?> — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .cb-module{border:1px solid var(--line); border-radius:12px; margin-bottom:14px; overflow:hidden;}
  .cb-module-head{display:flex; align-items:center; gap:10px; padding:13px 16px; background:var(--ink-800);}
  .cb-module-head h4{flex:1; font-size:14.5px; margin:0;}
  .cb-lessons{padding:6px 16px 14px;}
  .cb-lesson{display:flex; align-items:center; gap:10px; padding:9px 8px; border-radius:8px; font-size:13px;}
  .cb-lesson:hover{background:var(--ink-800);}
  .cb-lesson .title{flex:1;}
  .cb-mini-btn{width:26px; height:26px; display:inline-flex; align-items:center; justify-content:center; border-radius:7px; border:1px solid var(--line); background:none; color:var(--text-mid); cursor:pointer;}
  .cb-mini-btn:hover{color:var(--text-hi); border-color:var(--gold);}
  .cb-mini-btn svg{width:13px; height:13px;}
  .cb-drag-handle{cursor:grab; color:var(--text-low); font-size:15px; line-height:1; user-select:none; padding:0 2px;}
  .cb-module.dragging, .cb-lesson.dragging{opacity:.4;}
  .cb-module[draggable="true"], .cb-lesson[draggable="true"]{cursor:default;}
  .upload-row{display:flex; align-items:center; gap:10px; padding:10px; border:1px dashed var(--line); border-radius:9px; margin-bottom:8px; font-size:12.5px;}
  .upload-row .grow{flex:1;}
  .sub-lang-row{display:flex; align-items:center; gap:8px; padding:8px 0; border-bottom:1px solid var(--line-soft); font-size:12.5px;}
  .sub-lang-row:last-child{border:none;}
  .lesson-panel{display:none;}
  .lesson-panel.open{display:block;}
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
      <a href="admin.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><span>Cours</span></a>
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
      <a href="admin.php" class="back-link"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span>Retour aux cours</span></a>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($adminInitials) ?></div></div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:4px;"><?= htmlspecialchars($course['title']) ?></h2>
      <p style="font-size:13.5px; margin-bottom:24px;">Gérez la structure du cours : modules → leçons → vidéo, sous-titres et ressources.</p>

      <div style="display:grid; grid-template-columns:2fr 1fr; gap:22px; align-items:start;">
        <div>
          <div class="admin-table-card" style="padding:18px;">
            <div class="table-toolbar" style="padding:0 0 14px;">
              <h3 style="margin:0;">Modules & leçons</h3>
              <button class="btn btn-gold btn-sm" onclick="CourseBuilder.addModule()">+ Ajouter un module</button>
            </div>
            <div id="modulesList"></div>
          </div>

          <div class="admin-table-card" style="padding:18px; margin-top:18px;">
            <div class="table-toolbar" style="padding:0 0 14px;">
              <h3 style="margin:0;">Quiz</h3>
              <button class="btn btn-gold btn-sm" onclick="CourseBuilder.addQuiz()">+ Ajouter un quiz</button>
            </div>
            <div id="quizzesList"></div>
          </div>
        </div>

        <div>
          <div class="card card-pad" style="margin-bottom:18px;">
            <span class="eyebrow">Ressources du cours</span>
            <p style="font-size:12.5px; margin:6px 0 12px;">PDF, documents, présentations… non liés à une leçon précise.</p>
            <div id="courseResourceList" style="margin-bottom:10px;"></div>
            <form id="courseResourceForm" enctype="multipart/form-data">
              <div class="field"><label>Titre</label><input type="text" id="cResTitle" required></div>
              <div class="field"><label>Description</label><input type="text" id="cResDesc"></div>
              <div class="field"><label>Fichier</label><input type="file" id="cResFile" required accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp"></div>
              <button type="submit" class="btn btn-ghost btn-sm">+ Ajouter la ressource</button>
            </form>
          </div>
          <div class="card card-pad">
            <span class="eyebrow">Statut du cours</span>
            <p style="font-size:13px; margin:8px 0;">
              <?= $course['status'] === 'published' ? '✅ Ce cours est publié et visible par les étudiants.' : '📝 Ce cours est en brouillon — invisible pour les étudiants.' ?>
            </p>
            <a href="admin.php" class="btn btn-ghost btn-block btn-sm" onclick="AdminPanel && AdminPanel.editCourse && AdminPanel.editCourse(<?= (int) $course['id'] ?>)">Modifier les informations du cours →</a>
          </div>
          <div class="card card-pad mt-16">
            <span class="eyebrow">Traductions (EN / FR / AR)</span>
            <p style="font-size:12.5px; margin:8px 0 12px;">Le contenu par défaut du cours sert de repli si une langue n'est pas traduite.</p>
            <button type="button" class="btn btn-ghost btn-block btn-sm" onclick="NexasTranslations.open('course', <?= (int) $course['id'] ?>, <?= json_encode($course['title']) ?>)">🌐 Gérer les traductions du cours</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ===== Lesson editor modal ===== -->
<div class="modal-overlay" id="lessonModal">
  <div class="modal-box" style="max-width:680px;">
    <div class="modal-head">
      <h3 id="lessonModalTitle">Leçon</h3>
      <button class="modal-close" onclick="CourseBuilder.closeLessonModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <div style="max-height:72vh; overflow-y:auto; padding-right:4px;">
      <form id="lessonForm">
        <input type="hidden" id="lessonId">
        <input type="hidden" id="lessonModuleId">
        <div class="field"><label>Titre de la leçon</label><input type="text" id="lessonTitle" required></div>
        <div class="field"><label>Contenu / notes</label><textarea id="lessonContent" rows="2"></textarea></div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="field"><label>Durée (minutes)</label><input type="number" id="lessonDuration" min="0"></div>
          <div class="field"><label>Statut</label>
            <select id="lessonStatus"><option value="draft">Brouillon</option><option value="published">Publié</option></select>
          </div>
        </div>
        <button type="submit" class="btn btn-gold btn-sm">Enregistrer la leçon</button>
      </form>
      <button type="button" class="btn btn-ghost btn-sm mt-8" id="lessonTranslationsBtn">🌐 Gérer les traductions de la leçon</button>

      <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--line);">
        <span class="eyebrow">Vidéo de la leçon</span>
        <div id="lessonVideoInfo" style="margin:10px 0;"></div>
        <form id="videoUploadForm" enctype="multipart/form-data">
          <input type="file" id="videoFile" accept="video/mp4,video/webm,.mov,video/quicktime">
          <button type="submit" class="btn btn-ghost btn-sm mt-8">Téléverser / remplacer la vidéo</button>
        </form>
      </div>

      <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--line);" id="subtitlesBlock">
        <span class="eyebrow">Sous-titres</span>
        <div id="subtitlesList" style="margin:10px 0;"></div>
      </div>

      <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--line);">
        <span class="eyebrow">Ressources de la leçon</span>
        <div id="lessonResourceList" style="margin:10px 0;"></div>
        <form id="lessonResourceForm" enctype="multipart/form-data">
          <div class="field"><label>Titre</label><input type="text" id="lResTitle" required></div>
          <div class="field"><label>Fichier</label><input type="file" id="lResFile" required accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp"></div>
          <button type="submit" class="btn btn-ghost btn-sm">+ Ajouter la ressource</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- ===== Quiz meta modal ===== -->
<div class="modal-overlay" id="quizModal">
  <div class="modal-box" style="max-width:520px;">
    <div class="modal-head">
      <h3 id="quizModalTitle">Quiz</h3>
      <button class="modal-close" onclick="CourseBuilder.closeQuizModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <form id="quizForm">
      <input type="hidden" id="quizId">
      <div class="field"><label>Titre du quiz</label><input type="text" id="quizTitle" required></div>
      <div class="field"><label>Description</label><textarea id="quizDescription" rows="2"></textarea></div>
      <div class="field"><label>Module (optionnel)</label><select id="quizModuleId"><option value="">— Aucun —</option></select></div>
      <div class="field"><label>Leçon (optionnel — un quiz réussi ici marque la leçon comme terminée)</label><select id="quizLessonId"><option value="">— Aucune —</option></select></div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="field"><label>Score de réussite (%)</label><input type="number" id="quizPassingScore" min="0" max="100" value="70"></div>
        <div class="field"><label>Tentatives max (0 = illimité)</label><input type="number" id="quizMaxAttempts" min="0" value="3"></div>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" id="quizTranslationsBtn" style="display:none;">🌐 Gérer les traductions du quiz</button>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="CourseBuilder.closeQuizModal()">Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Quiz questions modal ===== -->
<div class="modal-overlay" id="quizQuestionsModal">
  <div class="modal-box" style="max-width:640px;">
    <div class="modal-head">
      <h3 id="quizQuestionsModalTitle">Questions du quiz</h3>
      <button class="modal-close" onclick="CourseBuilder.closeQuizQuestionsModal()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <div style="max-height:70vh; overflow-y:auto; padding-right:4px;">
      <div id="quizQuestionsList"></div>
      <button type="button" class="btn btn-ghost btn-sm mt-16" onclick="CourseBuilder.openQuestionEditor()">+ Ajouter une question</button>
    </div>
  </div>
</div>

<!-- ===== Question editor modal ===== -->
<div class="modal-overlay" id="questionEditorModal">
  <div class="modal-box" style="max-width:560px;">
    <div class="modal-head">
      <h3 id="questionEditorTitle">Question</h3>
      <button class="modal-close" onclick="CourseBuilder.closeQuestionEditor()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <form id="questionForm">
      <input type="hidden" id="questionId">
      <div class="field"><label>Énoncé de la question</label><textarea id="questionText" rows="2" required></textarea></div>
      <div class="field"><label>Points</label><input type="number" id="questionPoints" min="1" value="1" style="max-width:100px;"></div>
      <label>Options de réponse (cochez la bonne réponse)</label>
      <div id="optionsList" class="mt-8"></div>
      <button type="button" class="btn btn-ghost btn-sm mt-8" onclick="CourseBuilder.addOptionRow()">+ Ajouter une option</button>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="CourseBuilder.closeQuestionEditor()">Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer la question</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Translations modal (shared: course / lesson / quiz) ===== -->
<div class="modal-overlay" id="translationsModal">
  <div class="modal-box" style="max-width:600px;">
    <div class="modal-head">
      <h3 id="translationsModalTitle">Traductions</h3>
      <button class="modal-close" onclick="NexasTranslations.close()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <div id="translationsStatusRow" class="verify-tabs"></div>
    <form id="translationsForm"></form>
  </div>
</div>

<div class="toast" id="adminToast">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
  <span>Enregistré ✓</span>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script>window.NEXAS_COURSE_ID = <?= (int) $course['id'] ?>;</script>
<script src="js/admin-course-builder.js"></script>
<script src="js/translations-editor.js"></script>
</body>
</html>
