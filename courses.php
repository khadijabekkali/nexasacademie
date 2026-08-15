<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/i18n_content.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$enrolled = $pdo->prepare(
    'SELECT c.id, c.title, c.category, c.short_description, c.thumbnail_path, c.level, e.progress_percent,
            (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = c.id AND l.status = "published") AS lesson_count
     FROM enrollments e JOIN courses c ON c.id = e.course_id
     WHERE e.user_id = ? ORDER BY e.enrolled_at DESC'
);
$enrolled->execute([$currentUser['id']]);
$myCourses = $enrolled->fetchAll();
$myCourseIds = array_column($myCourses, 'id');

$catalogStmt = $pdo->prepare(
    'SELECT c.id, c.title, c.category, c.short_description, c.thumbnail_path, c.level,
            (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = c.id AND l.status = "published") AS lesson_count
     FROM courses c WHERE c.status = "published" ' . ($myCourseIds ? 'AND c.id NOT IN (' . implode(',', array_fill(0, count($myCourseIds), '?')) . ')' : '') . '
     ORDER BY c.created_at DESC'
);
$catalogStmt->execute($myCourseIds);
$catalog = $catalogStmt->fetchAll();
$discoverCategories = $pdo->query("SELECT DISTINCT category FROM courses WHERE status = 'published' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

$contentLang = effective_content_language();
foreach ($myCourses as &$c) {
    $ct = translated_fields('course', (int) $c['id'], $c, $contentLang);
    $c['title'] = $ct['title'];
    $c['short_description'] = $ct['short_description'];
}
unset($c);
foreach ($catalog as &$c) {
    $ct = translated_fields('course', (int) $c['id'], $c, $contentLang);
    $c['title'] = $ct['title'];
    $c['short_description'] = $ct['short_description'];
}
unset($c);

$LEVEL_LABELS = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé', 'tous' => 'Tous niveaux'];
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
<title>Mes cours — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <div class="search-box" style="width:340px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><span>Rechercher un cours...</span></div>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:6px;">Mes cours</h2>
      <p style="font-size:13.5px; margin-bottom:24px;">Continuez votre apprentissage ou découvrez de nouveaux cours.</p>

      <?php if ($myCourses): ?>
      <div class="continue-grid" style="margin-bottom:32px;">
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
      <div class="empty-state" style="margin-bottom:32px;"><p>Vous n'êtes inscrit(e) à aucun cours pour le moment — explorez le catalogue ci-dessous.</p></div>
      <?php endif; ?>

      <div class="discover-head-v2">
        <div class="courses-title-row">
          <div class="badge-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 9 4.9-9 4.9-9-4.9L12 2Z"/><path d="m3 12 9 4.9 9-4.9"/><path d="m3 17 9 4.9 9-4.9"/></svg></div>
          <h2>Tous les cours</h2>
          <span class="pill-outline"><?= (int) count($catalog) ?> cours</span>
        </div>
        <p class="discover-sub">Explorez notre catalogue de cours conçus pour développer vos compétences et vous accompagner vers la réussite.</p>
      </div>

      <div class="search-hero">
        <svg class="search-hero-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" id="discoverSearch" placeholder="Rechercher un cours...">
        <button type="button" class="search-hero-btn" id="discoverSearchBtn" aria-label="Rechercher"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg></button>
      </div>

      <div class="catalog-toolbar" id="discoverToolbar">
        <div class="filter-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
          <select id="discoverCategory">
            <option value="all">Toutes les catégories</option>
            <?php foreach ($discoverCategories as $cat): ?>
              <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10"/><path d="M12 20V4"/><path d="M20 20v-6"/></svg>
          <select id="discoverLevel">
            <option value="">Tous niveaux</option>
            <option value="debutant">Débutant</option>
            <option value="intermediaire">Intermédiaire</option>
            <option value="avance">Avancé</option>
          </select>
        </div>
        <div class="filter-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.6 12.3 12.3 20.6a2 2 0 0 1-2.8 0L3 14.1V3h11.1l6.5 6.5a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>
          <select id="discoverPrice">
            <option value="all">Tous les prix</option>
            <option value="free">Gratuit</option>
            <option value="paid">Payant</option>
          </select>
        </div>
        <div class="filter-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18"/><path d="M8 2v4"/><path d="M16 2v4"/></svg>
          <select id="discoverSort">
            <option value="recent">Plus récents</option>
            <option value="az">Alphabétique (A-Z)</option>
          </select>
        </div>
        <button type="button" class="discover-reset" id="discoverReset"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 1 2.6 6.3"/><path d="M3 21v-6h6"/></svg>Réinitialiser</button>
      </div>

      <div class="continue-grid" style="margin-bottom:0;" id="discoverGrid" data-exclude="<?= htmlspecialchars(implode(',', $myCourseIds)) ?>">
        <?php foreach ($catalog as $c): ?>
        <div class="cc-card">
          <div class="cc-photo"><img src="<?= $c['thumbnail_path'] ? 'files/serve.php?type=thumbnail&id=' . (int) $c['id'] : 'https://picsum.photos/seed/course-' . (int) $c['id'] . '/360/225' ?>" alt="" loading="lazy"></div>
          <div class="cc-body">
            <span class="cc-tag tag-blue"><?= htmlspecialchars($c['category']) ?></span>
            <h5><?= htmlspecialchars($c['title']) ?></h5>
            <p style="font-size:12px; color:var(--text-low); margin:4px 0 10px;"><?= htmlspecialchars($c['short_description'] ?: '') ?></p>
            <button class="btn btn-gold btn-sm btn-block" onclick="enrollCourse(<?= (int) $c['id'] ?>, this)">S'inscrire</button>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$catalog): ?><div class="empty-state"><p>Aucun autre cours disponible pour le moment.</p></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="toast" id="toast"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg><span>Inscription réussie ✓</span></div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<script>
async function enrollCourse(id, btn) {
  btn.disabled = true; btn.textContent = '...';
  const fd = new FormData();
  fd.append('action', 'enroll');
  fd.append('course_id', id);
  const res = await fetch('api/enroll.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.ok) {
    window.location.href = 'course-overview.php?id=' + id;
  } else {
    btn.disabled = false; btn.textContent = "S'inscrire";
    alert(data.error || 'Une erreur est survenue.');
  }
}

(function () {
  const grid = document.getElementById('discoverGrid');
  const toolbar = document.getElementById('discoverToolbar');
  if (!grid || !toolbar) return;
  const exclude = grid.dataset.exclude || '';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }
  function debounce(fn, ms) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
  }
  function renderGrid(courses) {
    if (!courses.length) {
      grid.innerHTML = '<div class="catalog-empty">Aucun cours trouvé pour votre recherche.</div>';
      return;
    }
    const sortEl = document.getElementById('discoverSort');
    if (sortEl && sortEl.value === 'az') {
      courses = [...courses].sort((a, b) => a.title.localeCompare(b.title));
    }
    grid.innerHTML = courses.map(c => `
      <div class="cc-card">
        <div class="cc-photo"><img src="${c.thumbnail_path ? 'files/serve.php?type=thumbnail&id=' + c.id : 'https://picsum.photos/seed/course-' + c.id + '/360/225'}" alt="" loading="lazy"></div>
        <div class="cc-body">
          <span class="cc-tag tag-blue">${esc(c.category)}</span>
          <h5>${esc(c.title)}</h5>
          <p style="font-size:12px; color:var(--text-low); margin:4px 0 10px;">${esc(c.short_description || '')}</p>
          <button class="btn btn-gold btn-sm btn-block" onclick="enrollCourse(${c.id}, this)">S'inscrire</button>
        </div>
      </div>
    `).join('');
  }
  async function loadDiscover() {
    const params = new URLSearchParams({
      action: 'list',
      q: document.getElementById('discoverSearch').value.trim(),
      category: document.getElementById('discoverCategory').value,
      level: document.getElementById('discoverLevel').value,
      price: document.getElementById('discoverPrice').value,
      exclude,
    });
    try {
      const res = await fetch('api/catalog.php?' + params.toString());
      const data = await res.json();
      if (data.ok) renderGrid(data.courses);
    } catch (e) {
      grid.innerHTML = '<div class="catalog-empty">Impossible de charger les cours pour le moment.</div>';
    }
  }
  const debouncedLoad = debounce(loadDiscover, 300);
  document.getElementById('discoverSearch').addEventListener('input', debouncedLoad);
  const searchBtn = document.getElementById('discoverSearchBtn');
  if (searchBtn) searchBtn.addEventListener('click', loadDiscover);
  document.getElementById('discoverSearch').addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); loadDiscover(); }
  });
  ['discoverCategory', 'discoverLevel', 'discoverPrice', 'discoverSort'].forEach(id => {
    document.getElementById(id).addEventListener('change', loadDiscover);
  });
  document.getElementById('discoverReset').addEventListener('click', () => {
    document.getElementById('discoverSearch').value = '';
    document.getElementById('discoverCategory').value = 'all';
    document.getElementById('discoverLevel').value = '';
    document.getElementById('discoverPrice').value = 'all';
    document.getElementById('discoverSort').value = 'recent';
    loadDiscover();
  });
})();
</script>
</body>
</html>
