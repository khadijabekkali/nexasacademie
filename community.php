<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$isAdmin = is_admin_role($currentUser['role']);
$pdo = db();

$postId = (int) ($_GET['id'] ?? 0);
$activeNav = 'community';
$formError = '';

// ---- Handle classic-form POSTs (create post / reply / moderation) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $formError = 'Session expirée. Merci de réessayer.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'create_post') {
            $title = trim($_POST['title'] ?? '');
            $body = trim($_POST['body'] ?? '');
            $courseId = !empty($_POST['course_id']) ? (int) $_POST['course_id'] : null;
            if ($title === '' || $body === '') {
                $formError = 'Titre et message requis.';
            } elseif ($courseId !== null && !$isAdmin && !is_enrolled($currentUser['id'], $courseId)) {
                $formError = 'Vous devez être inscrit(e) à ce cours.';
            } else {
                $recentStmt = $pdo->prepare('SELECT COUNT(*) FROM community_posts WHERE user_id = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
                $recentStmt->execute([$currentUser['id']]);
                if (!$isAdmin && (int) $recentStmt->fetchColumn() >= 5) {
                    $formError = 'Trop de publications récentes. Merci de patienter avant de publier à nouveau.';
                } else {
                    $ins = $pdo->prepare('INSERT INTO community_posts (course_id, user_id, title, body) VALUES (?,?,?,?)');
                    $ins->execute([$courseId, $currentUser['id'], $title, $body]);
                    header('Location: community.php?id=' . $pdo->lastInsertId());
                    exit;
                }
            }
        } elseif ($formAction === 'reply') {
            $pid = (int) ($_POST['post_id'] ?? 0);
            $body = trim($_POST['body'] ?? '');
            $post = $pdo->prepare('SELECT course_id, is_locked FROM community_posts WHERE id = ?');
            $post->execute([$pid]);
            $post = $post->fetch();
            if (!$post) {
                $formError = 'Discussion introuvable.';
            } elseif ($post['is_locked']) {
                $formError = 'Cette discussion est verrouillée.';
            } elseif ($body === '') {
                $formError = 'Réponse vide.';
            } elseif ($post['course_id'] && !$isAdmin && !is_enrolled($currentUser['id'], (int) $post['course_id'])) {
                $formError = 'Accès refusé.';
            } else {
                $recentReplyStmt = $pdo->prepare('SELECT COUNT(*) FROM community_replies WHERE user_id = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
                $recentReplyStmt->execute([$currentUser['id']]);
                if (!$isAdmin && (int) $recentReplyStmt->fetchColumn() >= 15) {
                    $formError = 'Trop de réponses récentes. Merci de patienter avant de publier à nouveau.';
                } else {
                    $ins = $pdo->prepare('INSERT INTO community_replies (post_id, user_id, body) VALUES (?,?,?)');
                    $ins->execute([$pid, $currentUser['id'], $body]);
                    header('Location: community.php?id=' . $pid);
                    exit;
                }
            }
        } elseif ($isAdmin && in_array($formAction, ['pin', 'unpin', 'lock', 'unlock', 'delete_post', 'delete_reply'], true)) {
            $id = (int) ($_POST['id'] ?? 0);
            if ($formAction === 'pin' || $formAction === 'unpin') {
                $pdo->prepare('UPDATE community_posts SET is_pinned = ? WHERE id = ?')->execute([$formAction === 'pin' ? 1 : 0, $id]);
                header('Location: community.php' . ($postId ? '?id=' . $postId : ''));
                exit;
            }
            if ($formAction === 'lock' || $formAction === 'unlock') {
                $pdo->prepare('UPDATE community_posts SET is_locked = ? WHERE id = ?')->execute([$formAction === 'lock' ? 1 : 0, $id]);
                app_log('community_post_moderated', ['id' => $id, 'action' => $formAction, 'admin_id' => $currentUser['id']]);
                header('Location: community.php?id=' . $id);
                exit;
            }
            if ($formAction === 'delete_post') {
                $pdo->prepare('DELETE FROM community_posts WHERE id = ?')->execute([$id]);
                app_log('community_post_deleted', ['id' => $id, 'admin_id' => $currentUser['id']]);
                header('Location: community.php');
                exit;
            }
            if ($formAction === 'delete_reply') {
                $pdo->prepare('DELETE FROM community_replies WHERE id = ?')->execute([$id]);
                app_log('community_reply_deleted', ['id' => $id, 'admin_id' => $currentUser['id']]);
                header('Location: community.php?id=' . $postId);
                exit;
            }
        }
    }
}

// ---- Data for rendering ----
$myCoursesStmt = $pdo->prepare(
    $isAdmin
        ? 'SELECT id, title FROM courses ORDER BY title ASC'
        : 'SELECT c.id, c.title FROM courses c JOIN enrollments e ON e.course_id = c.id WHERE e.user_id = ? ORDER BY c.title ASC'
);
$myCoursesStmt->execute($isAdmin ? [] : [$currentUser['id']]);
$myCourses = $myCoursesStmt->fetchAll();

if ($postId) {
    $stmt = $pdo->prepare(
        'SELECT p.*, u.name AS author_name, u.role AS author_role, c.title AS course_title
         FROM community_posts p JOIN users u ON u.id = p.user_id LEFT JOIN courses c ON c.id = p.course_id
         WHERE p.id = ?'
    );
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post || (!$isAdmin && $post['course_id'] && !is_enrolled($currentUser['id'], (int) $post['course_id']))) {
        header('Location: community.php');
        exit;
    }
    $repliesStmt = $pdo->prepare(
        'SELECT r.*, u.name AS author_name, u.role AS author_role
         FROM community_replies r JOIN users u ON u.id = r.user_id WHERE r.post_id = ? ORDER BY r.created_at ASC'
    );
    $repliesStmt->execute([$postId]);
    $replies = $repliesStmt->fetchAll();
} else {
    $filterCourse = $_GET['course'] ?? '';
    $sql = 'SELECT p.id, p.course_id, p.title, p.body, p.is_pinned, p.is_locked, p.created_at,
                   u.name AS author_name, u.role AS author_role, c.title AS course_title,
                   (SELECT COUNT(*) FROM community_replies r WHERE r.post_id = p.id) AS reply_count
            FROM community_posts p JOIN users u ON u.id = p.user_id LEFT JOIN courses c ON c.id = p.course_id';
    $where = [];
    $params = [];
    if (!$isAdmin) {
        $where[] = '(p.course_id IS NULL OR p.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?))';
        $params[] = $currentUser['id'];
    }
    if ($filterCourse === 'global') {
        $where[] = 'p.course_id IS NULL';
    } elseif ($filterCourse !== '') {
        $where[] = 'p.course_id = ?';
        $params[] = (int) $filterCourse;
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY p.is_pinned DESC, p.created_at DESC LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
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
<title>Communauté — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .comm-post-card{border:1px solid var(--line); border-radius:14px; padding:16px 18px; margin-bottom:12px; background:var(--ink-900);}
  .comm-post-card h4{font-size:14.5px; margin-bottom:4px;}
  .comm-meta{font-size:11.5px; color:var(--text-low); display:flex; gap:8px; align-items:center; flex-wrap:wrap;}
  .comm-reply{border-top:1px solid var(--line-soft); padding:14px 0;}
  .comm-reply:first-child{border-top:none; padding-top:0;}
  .role-pill{font-size:10px; font-weight:700; padding:2px 7px; border-radius:99px; background:rgba(242,169,59,.15); color:var(--gold); text-transform:uppercase;}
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
        <a href="admin-students.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/></svg><span>Étudiants</span></a>
        <a href="admin-messages.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><span>Messages</span></a>
        <a href="community.php" class="active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span>Communauté</span></a>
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
      <div><h3 style="font-size:19px;">Communauté</h3></div>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <?php if ($formError): ?>
        <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px; max-width:700px;">
          <?= htmlspecialchars($formError) ?>
        </div>
      <?php endif; ?>

      <?php if (!$postId): ?>
        <p style="font-size:13.5px; margin-bottom:18px;">Échangez avec les autres apprenants et l'Admin/Mentor — questions générales ou spécifiques à un cours.</p>

        <div class="card card-pad" style="max-width:700px; margin-bottom:22px;">
          <span class="eyebrow">Nouvelle discussion</span>
          <form method="post" action="community.php" class="mt-16">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="create_post">
            <div class="field"><label>Titre</label><input type="text" name="title" maxlength="200" required></div>
            <div class="field"><label>Cours (optionnel — laisser vide pour une discussion générale)</label>
              <select name="course_id">
                <option value="">— Discussion générale —</option>
                <?php foreach ($myCourses as $c): ?>
                  <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>Message</label><textarea name="body" rows="3" maxlength="8000" required></textarea></div>
            <button type="submit" class="btn btn-gold">Publier</button>
          </form>
        </div>

        <div style="max-width:700px;">
          <?php if (!$posts): ?>
            <div class="empty-state"><p>Aucune discussion pour le moment. Soyez le premier à en lancer une !</p></div>
          <?php else: foreach ($posts as $p): ?>
            <a href="community.php?id=<?= (int) $p['id'] ?>" class="comm-post-card" style="display:block; text-decoration:none; color:inherit;">
              <div class="comm-meta" style="margin-bottom:6px;">
                <?php if ($p['is_pinned']): ?><span class="badge badge-gold">📌 Épinglé</span><?php endif; ?>
                <?php if ($p['is_locked']): ?><span class="badge badge-mid">🔒 Verrouillé</span><?php endif; ?>
                <span><?= $p['course_title'] ? htmlspecialchars($p['course_title']) : 'Discussion générale' ?></span>
              </div>
              <h4><?= htmlspecialchars($p['title']) ?></h4>
              <p style="font-size:13px; color:var(--text-mid); margin:4px 0 8px;"><?= htmlspecialchars(mb_strimwidth($p['body'], 0, 160, '…')) ?></p>
              <div class="comm-meta">
                <span><?= htmlspecialchars($p['author_name']) ?></span>
                <?php if ($p['author_role'] === 'admin'): ?><span class="role-pill">Mentor</span><?php endif; ?>
                <span>·</span><span><?= htmlspecialchars(date('d/m/Y', strtotime($p['created_at']))) ?></span>
                <span>·</span><span><?= (int) $p['reply_count'] ?> réponse(s)</span>
              </div>
            </a>
          <?php endforeach; endif; ?>
        </div>

      <?php else: ?>
        <a href="community.php" class="back-link" style="margin-bottom:16px; display:inline-flex;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span>Toutes les discussions</span></a>

        <div class="comm-post-card" style="max-width:760px;">
          <div class="comm-meta" style="margin-bottom:8px;">
            <?php if ($post['is_pinned']): ?><span class="badge badge-gold">📌 Épinglé</span><?php endif; ?>
            <?php if ($post['is_locked']): ?><span class="badge badge-mid">🔒 Verrouillé</span><?php endif; ?>
            <span><?= $post['course_title'] ? htmlspecialchars($post['course_title']) : 'Discussion générale' ?></span>
          </div>
          <h3 style="font-size:18px;"><?= htmlspecialchars($post['title']) ?></h3>
          <p style="font-size:13.5px; white-space:pre-wrap; margin:10px 0;"><?= htmlspecialchars($post['body']) ?></p>
          <div class="comm-meta">
            <span><?= htmlspecialchars($post['author_name']) ?></span>
            <?php if ($post['author_role'] === 'admin'): ?><span class="role-pill">Mentor</span><?php endif; ?>
            <span>·</span><span><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($post['created_at']))) ?></span>
          </div>

          <?php if ($isAdmin): ?>
            <div class="flex gap-8 mt-16">
              <form method="post" action="community.php?id=<?= (int) $postId ?>" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="<?= $post['is_pinned'] ? 'unpin' : 'pin' ?>">
                <input type="hidden" name="id" value="<?= (int) $postId ?>">
                <button type="submit" class="btn btn-ghost btn-sm"><?= $post['is_pinned'] ? 'Désépingler' : 'Épingler' ?></button>
              </form>
              <form method="post" action="community.php?id=<?= (int) $postId ?>" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="<?= $post['is_locked'] ? 'unlock' : 'lock' ?>">
                <input type="hidden" name="id" value="<?= (int) $postId ?>">
                <button type="submit" class="btn btn-ghost btn-sm"><?= $post['is_locked'] ? 'Déverrouiller' : 'Verrouiller' ?></button>
              </form>
              <form method="post" action="community.php" style="display:inline;" onsubmit="return confirm('Supprimer cette discussion et toutes ses réponses ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="delete_post">
                <input type="hidden" name="id" value="<?= (int) $postId ?>">
                <button type="submit" class="btn btn-ghost btn-sm">Supprimer</button>
              </form>
            </div>
          <?php endif; ?>
        </div>

        <div style="max-width:760px;">
          <h5 style="font-size:13.5px; margin:20px 0 10px;"><?= count($replies) ?> réponse(s)</h5>
          <div class="card card-pad">
            <?php foreach ($replies as $r): ?>
              <div class="comm-reply">
                <div class="comm-meta" style="margin-bottom:6px;">
                  <strong style="color:var(--text-hi); font-size:13px;"><?= htmlspecialchars($r['author_name']) ?></strong>
                  <?php if ($r['author_role'] === 'admin'): ?><span class="role-pill">Mentor</span><?php endif; ?>
                  <span>·</span><span><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($r['created_at']))) ?></span>
                  <?php if ($isAdmin): ?>
                    <form method="post" action="community.php?id=<?= (int) $postId ?>" style="display:inline;" onsubmit="return confirm('Supprimer cette réponse ?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="form_action" value="delete_reply">
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                      <button type="submit" class="btn btn-ghost btn-sm" style="padding:2px 8px; font-size:11px;">Supprimer</button>
                    </form>
                  <?php endif; ?>
                </div>
                <p style="font-size:13.5px; white-space:pre-wrap;"><?= htmlspecialchars($r['body']) ?></p>
              </div>
            <?php endforeach; ?>
            <?php if (!$replies): ?><p class="text-low" style="font-size:13px;">Aucune réponse pour le moment.</p><?php endif; ?>
          </div>

          <?php if (!$post['is_locked']): ?>
            <form method="post" action="community.php?id=<?= (int) $postId ?>" class="card card-pad mt-16">
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="reply">
              <input type="hidden" name="post_id" value="<?= (int) $postId ?>">
              <div class="field"><label>Votre réponse</label><textarea name="body" rows="3" maxlength="4000" required></textarea></div>
              <button type="submit" class="btn btn-gold btn-sm">Répondre</button>
            </form>
          <?php else: ?>
            <p class="text-low mt-16" style="font-size:13px;">Cette discussion est verrouillée — les réponses ne sont plus acceptées.</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
</body>
</html>
