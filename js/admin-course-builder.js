// ===== Nexas Académie — Course builder (modules → lessons → video/subtitles/resources) =====
(function () {
  const COURSE_ID = window.NEXAS_COURSE_ID;
  const SUB_LANGS = { en: 'English', fr: 'Français', ar: 'العربية' };
  let modules = [];
  let lessonsByModule = {};
  let currentLessonId = null;
  let currentVideoId = null;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }

  function showToast(msg) {
    const t = document.getElementById('adminToast');
    if (!t) return;
    t.querySelector('span').textContent = msg;
    t.classList.add('show');
    clearTimeout(showToast._timer);
    showToast._timer = setTimeout(() => t.classList.remove('show'), 2600);
  }

  async function api(url, opts) {
    const res = await fetch(url, opts);
    let data;
    try { data = await res.json(); } catch (e) { data = { ok: false, error: 'Réponse serveur invalide.' }; }
    if (!res.ok && !data.error) data.error = 'Erreur ' + res.status;
    return data;
  }

  function humanSize(bytes) {
    if (!bytes) return '—';
    const units = ['o', 'Ko', 'Mo', 'Go'];
    let i = 0, size = Number(bytes);
    while (size >= 1024 && i < units.length - 1) { size /= 1024; i++; }
    return size.toFixed(1) + ' ' + units[i];
  }

  // ---------- Modules & lessons tree ----------
  async function loadModules() {
    const data = await api('api/modules.php?course_id=' + COURSE_ID);
    if (data.ok) modules = data.modules;
    await Promise.all(modules.map(async m => {
      const ld = await api('api/lessons.php?module_id=' + m.id);
      lessonsByModule[m.id] = ld.ok ? ld.lessons : [];
    }));
    renderModules();
  }

  function renderModules() {
    const el = document.getElementById('modulesList');
    if (!el) return;
    el.innerHTML = modules.map((m, idx) => `
      <div class="cb-module" draggable="true" data-module-id="${m.id}">
        <div class="cb-module-head">
          <span class="cb-drag-handle" title="Glisser pour réordonner" aria-hidden="true">⠿</span>
          <button class="cb-mini-btn" onclick="CourseBuilder.reorderModule(${m.id}, 'up')" ${idx === 0 ? 'disabled' : ''} aria-label="Monter"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg></button>
          <button class="cb-mini-btn" onclick="CourseBuilder.reorderModule(${m.id}, 'down')" ${idx === modules.length - 1 ? 'disabled' : ''} aria-label="Descendre"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></button>
          <h4>${esc(m.title)} <span class="text-low" style="font-weight:400; font-size:12px;">(${m.lesson_count} leçon${m.lesson_count > 1 ? 's' : ''})</span></h4>
          <button class="cb-mini-btn" onclick="CourseBuilder.renameModule(${m.id}, '${esc(m.title).replace(/'/g, "\\'")}')" aria-label="Renommer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>
          <button class="cb-mini-btn" onclick="CourseBuilder.deleteModule(${m.id})" aria-label="Supprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg></button>
        </div>
        <div class="cb-lessons" data-module-id="${m.id}">
          ${(lessonsByModule[m.id] || []).map((l, li) => `
            <div class="cb-lesson" draggable="true" data-lesson-id="${l.id}">
              <span class="cb-drag-handle" title="Glisser pour réordonner" aria-hidden="true">⠿</span>
              <button class="cb-mini-btn" onclick="CourseBuilder.reorderLesson(${l.id}, ${m.id}, 'up')" ${li === 0 ? 'disabled' : ''} aria-label="Monter"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg></button>
              <button class="cb-mini-btn" onclick="CourseBuilder.reorderLesson(${l.id}, ${m.id}, 'down')" ${li === (lessonsByModule[m.id] || []).length - 1 ? 'disabled' : ''} aria-label="Descendre"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></button>
              <span class="title">${esc(l.title)}</span>
              ${l.has_video ? '<span title="Vidéo présente">🎬</span>' : ''}
              ${l.resource_count > 0 ? `<span title="${l.resource_count} ressource(s)">📎${l.resource_count}</span>` : ''}
              <span class="status-pill ${l.status === 'published' ? 'published' : 'draft'}" style="font-size:10.5px;">${l.status === 'published' ? 'Publié' : 'Brouillon'}</span>
              <button class="cb-mini-btn" onclick="CourseBuilder.openLesson(${l.id})" aria-label="Modifier"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>
              <button class="cb-mini-btn" onclick="CourseBuilder.deleteLesson(${l.id}, ${m.id})" aria-label="Supprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg></button>
            </div>
          `).join('') || '<p class="text-low" style="font-size:12.5px; padding:6px 8px;">Aucune leçon.</p>'}
          <button class="btn btn-ghost btn-sm mt-8" onclick="CourseBuilder.addLesson(${m.id})">+ Ajouter une leçon</button>
        </div>
      </div>
    `).join('') || '<div class="empty-state"><p>Aucun module. Créez-en un pour commencer.</p></div>';
    initDragSort();
  }

  // ---------- Drag-and-drop reordering (modules + lessons) ----------
  // Native HTML5 DnD, no external library. Purely a UX shortcut over the
  // same server-validated batch-reorder endpoint — the up/down buttons
  // stay as a fully-working fallback. The server (api/modules.php /
  // api/lessons.php, action=reorder_batch) re-validates that the
  // submitted id set exactly matches what actually belongs to the
  // course/module before touching any row, so a tampered client
  // ordering can never move an item into someone else's course.
  let dragged = null;

  function initDragSort() {
    document.querySelectorAll('.cb-module').forEach(card => {
      card.addEventListener('dragstart', e => {
        dragged = { type: 'module', el: card };
        card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
      });
      card.addEventListener('dragend', () => { card.classList.remove('dragging'); dragged = null; });
      card.addEventListener('dragover', e => {
        if (!dragged || dragged.type !== 'module' || dragged.el === card) return;
        e.preventDefault();
        const list = card.parentElement;
        const after = e.clientY - card.getBoundingClientRect().top > card.offsetHeight / 2;
        list.insertBefore(dragged.el, after ? card.nextSibling : card);
      });
      card.addEventListener('drop', e => { e.preventDefault(); commitModuleOrder(); });
    });

    document.querySelectorAll('.cb-lesson').forEach(row => {
      row.addEventListener('dragstart', e => {
        dragged = { type: 'lesson', el: row };
        row.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.stopPropagation();
      });
      row.addEventListener('dragend', e => { row.classList.remove('dragging'); dragged = null; e.stopPropagation(); });
      row.addEventListener('dragover', e => {
        if (!dragged || dragged.type !== 'lesson' || dragged.el === row) return;
        e.preventDefault();
        e.stopPropagation();
        const list = row.parentElement;
        if (list !== dragged.el.parentElement) return; // no cross-module drops
        const after = e.clientY - row.getBoundingClientRect().top > row.offsetHeight / 2;
        list.insertBefore(dragged.el, after ? row.nextSibling : row);
      });
      row.addEventListener('drop', e => {
        e.preventDefault();
        e.stopPropagation();
        commitLessonOrder(row.parentElement.dataset.moduleId);
      });
    });
  }

  async function commitModuleOrder() {
    const ids = [...document.querySelectorAll('#modulesList > .cb-module')].map(el => Number(el.dataset.moduleId));
    const fd = new FormData();
    fd.append('action', 'reorder_batch');
    fd.append('course_id', COURSE_ID);
    fd.append('order', JSON.stringify(ids));
    const data = await api('api/modules.php', { method: 'POST', body: fd });
    if (data.ok) showToast('Ordre des modules mis à jour ✓');
    else { showToast(data.error || 'Erreur'); await loadModules(); }
  }

  async function commitLessonOrder(moduleId) {
    const list = document.querySelector(`.cb-lessons[data-module-id="${moduleId}"]`);
    if (!list) return;
    const ids = [...list.querySelectorAll('.cb-lesson')].map(el => Number(el.dataset.lessonId));
    const fd = new FormData();
    fd.append('action', 'reorder_batch');
    fd.append('module_id', moduleId);
    fd.append('order', JSON.stringify(ids));
    const data = await api('api/lessons.php', { method: 'POST', body: fd });
    if (data.ok) showToast('Ordre des leçons mis à jour ✓');
    else { showToast(data.error || 'Erreur'); await loadModules(); }
  }

  async function addModule() {
    const title = prompt('Titre du nouveau module :');
    if (!title) return;
    const fd = new FormData();
    fd.append('action', 'create');
    fd.append('course_id', COURSE_ID);
    fd.append('title', title);
    const data = await api('api/modules.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Module ajouté ✓'); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function renameModule(id, oldTitle) {
    const title = prompt('Nouveau titre du module :', oldTitle);
    if (!title || title === oldTitle) return;
    const fd = new FormData();
    fd.append('action', 'rename'); fd.append('id', id); fd.append('title', title);
    const data = await api('api/modules.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Module renommé ✓'); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function deleteModule(id) {
    if (!confirm('Supprimer ce module et toutes ses leçons ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    const data = await api('api/modules.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Module supprimé ✓'); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function reorderModule(id, direction) {
    const fd = new FormData();
    fd.append('action', 'reorder'); fd.append('id', id); fd.append('direction', direction);
    await api('api/modules.php', { method: 'POST', body: fd });
    await loadModules();
  }

  async function addLesson(moduleId) {
    const title = prompt('Titre de la nouvelle leçon :');
    if (!title) return;
    const fd = new FormData();
    fd.append('action', 'create'); fd.append('module_id', moduleId); fd.append('title', title); fd.append('status', 'draft');
    const data = await api('api/lessons.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Leçon ajoutée ✓'); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function deleteLesson(id, moduleId) {
    if (!confirm('Supprimer cette leçon (vidéo, sous-titres et ressources associées seront aussi supprimés) ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    const data = await api('api/lessons.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Leçon supprimée ✓'); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function reorderLesson(id, moduleId, direction) {
    const fd = new FormData();
    fd.append('action', 'reorder'); fd.append('id', id); fd.append('direction', direction);
    await api('api/lessons.php', { method: 'POST', body: fd });
    await loadModules();
  }

  // ---------- Lesson editor modal ----------
  async function openLesson(id) {
    currentLessonId = id;
    const data = await api('api/lessons.php?id=' + id);
    if (!data.ok) { showToast(data.error || 'Erreur'); return; }
    const l = data.lesson;
    document.getElementById('lessonModalTitle').textContent = 'Leçon — ' + l.title;
    document.getElementById('lessonId').value = l.id;
    document.getElementById('lessonModuleId').value = l.module_id;
    document.getElementById('lessonTitle').value = l.title;
    document.getElementById('lessonContent').value = l.content || '';
    document.getElementById('lessonDuration').value = l.duration_minutes || '';
    document.getElementById('lessonStatus').value = l.status;

    currentVideoId = l.video_id || null;
    renderVideoInfo(l);
    renderSubtitles(data.subtitles, l.video_id);
    renderLessonResources(data.resources);

    const transBtn = document.getElementById('lessonTranslationsBtn');
    if (transBtn) transBtn.onclick = () => window.NexasTranslations.open('lesson', l.id, l.title);

    document.getElementById('lessonModal').classList.add('open');
  }
  function closeLessonModal() { document.getElementById('lessonModal').classList.remove('open'); currentLessonId = null; }

  function renderVideoInfo(l) {
    const el = document.getElementById('lessonVideoInfo');
    if (l.video_id) {
      el.innerHTML = `
        <div class="upload-row">
          <span>🎬</span>
          <div class="grow"><strong>${esc(l.video_name || 'video')}</strong><br><span class="text-low">${humanSize(l.video_size)}</span></div>
          <a class="btn btn-ghost btn-sm" href="files/serve.php?type=video&id=${l.video_id}" target="_blank">Aperçu</a>
          <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.deleteVideo()">Supprimer</button>
        </div>`;
    } else {
      el.innerHTML = `<p class="text-low" style="font-size:12.5px;">Aucune vidéo téléversée pour cette leçon.</p>`;
    }
    document.getElementById('subtitlesBlock').style.opacity = l.video_id ? '1' : '.45';
  }

  function renderSubtitles(subs, videoId) {
    const el = document.getElementById('subtitlesList');
    if (!videoId) {
      el.innerHTML = `<p class="text-low" style="font-size:12.5px;">Téléversez d'abord une vidéo pour pouvoir ajouter des sous-titres.</p>`;
      return;
    }
    const byLang = {};
    (subs || []).forEach(s => { byLang[s.language] = s; });
    el.innerHTML = Object.keys(SUB_LANGS).map(code => {
      const s = byLang[code];
      return `
        <div class="sub-lang-row">
          <strong style="width:90px;">${SUB_LANGS[code]}</strong>
          ${s
            ? `<span class="grow">${esc(s.original_name)}</span>
               <a class="btn btn-ghost btn-sm" href="files/serve.php?type=subtitle&id=${s.id}" target="_blank">Voir</a>
               <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.deleteSubtitle(${s.id})">Supprimer</button>`
            : `<input type="file" accept=".srt,.vtt" id="sub-input-${code}" style="flex:1;">
               <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.uploadSubtitle('${code}')">Téléverser</button>`}
        </div>`;
    }).join('');
  }

  const resourceById = {};

  function renderLessonResources(resources) {
    const el = document.getElementById('lessonResourceList');
    (resources || []).forEach(r => { resourceById[r.id] = r; });
    el.innerHTML = (resources || []).map(r => `
      <div class="upload-row">
        <span>📎</span>
        <div class="grow"><strong>${esc(r.title)}</strong><br><span class="text-low">${esc(r.original_name)} · ${humanSize(r.file_size)} · ${r.status === 'hidden' ? 'Masquée' : 'Visible'}</span></div>
        <a class="btn btn-ghost btn-sm" href="files/serve.php?type=resource&id=${r.id}" target="_blank">Voir</a>
        <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.toggleResourceVisibility(${r.id}, true)">${r.status === 'hidden' ? 'Rendre visible' : 'Masquer'}</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.deleteResource(${r.id}, true)">Supprimer</button>
      </div>`).join('') || `<p class="text-low" style="font-size:12.5px;">Aucune ressource.</p>`;
  }

  async function saveLesson(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'update');
    fd.append('id', document.getElementById('lessonId').value);
    fd.append('title', document.getElementById('lessonTitle').value.trim());
    fd.append('content', document.getElementById('lessonContent').value.trim());
    fd.append('duration_minutes', document.getElementById('lessonDuration').value);
    fd.append('status', document.getElementById('lessonStatus').value);
    const data = await api('api/lessons.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Leçon enregistrée ✓'); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function uploadVideo(e) {
    e.preventDefault();
    const file = document.getElementById('videoFile').files[0];
    if (!file) { showToast('Choisissez un fichier vidéo.'); return; }
    const fd = new FormData();
    fd.append('action', 'upload'); fd.append('lesson_id', currentLessonId); fd.append('file', file);
    showToast('Téléversement en cours…');
    const data = await api('api/lesson-video.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Vidéo téléversée ✓'); await openLesson(currentLessonId); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function deleteVideo() {
    if (!confirm('Supprimer la vidéo (et ses sous-titres) de cette leçon ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('lesson_id', currentLessonId);
    const data = await api('api/lesson-video.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Vidéo supprimée ✓'); await openLesson(currentLessonId); await loadModules(); }
    else showToast(data.error || 'Erreur');
  }

  async function uploadSubtitle(lang) {
    const input = document.getElementById('sub-input-' + lang);
    const file = input && input.files[0];
    if (!file) { showToast('Choisissez un fichier .srt ou .vtt.'); return; }
    if (!currentVideoId) { showToast('Téléversez d\'abord une vidéo.'); return; }
    const fd = new FormData();
    fd.append('action', 'upload'); fd.append('video_id', currentVideoId); fd.append('language', lang); fd.append('file', file);
    const data = await api('api/subtitles.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Sous-titres ajoutés ✓'); await openLesson(currentLessonId); }
    else showToast(data.error || 'Erreur');
  }

  async function deleteSubtitle(id) {
    if (!confirm('Supprimer ces sous-titres ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    const data = await api('api/subtitles.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Sous-titres supprimés ✓'); await openLesson(currentLessonId); }
    else showToast(data.error || 'Erreur');
  }

  async function uploadLessonResource(e) {
    e.preventDefault();
    const file = document.getElementById('lResFile').files[0];
    const title = document.getElementById('lResTitle').value.trim();
    if (!file || !title) { showToast('Titre et fichier requis.'); return; }
    const fd = new FormData();
    fd.append('action', 'upload'); fd.append('course_id', COURSE_ID); fd.append('lesson_id', currentLessonId);
    fd.append('title', title); fd.append('file', file);
    const data = await api('api/resources.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast('Ressource ajoutée ✓');
      document.getElementById('lessonResourceForm').reset();
      await openLesson(currentLessonId);
      await loadModules();
    } else showToast(data.error || 'Erreur');
  }

  async function deleteResource(id, isLessonScoped) {
    if (!confirm('Supprimer cette ressource ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    const data = await api('api/resources.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast('Ressource supprimée ✓');
      if (isLessonScoped) { await openLesson(currentLessonId); await loadModules(); }
      else await loadCourseResources();
    } else showToast(data.error || 'Erreur');
  }

  // ---------- Course-level resources ----------
  async function loadCourseResources() {
    const data = await api('api/resources.php?course_id=' + COURSE_ID);
    const el = document.getElementById('courseResourceList');
    if (!data.ok || !el) return;
    const courseOnly = data.resources.filter(r => !r.lesson_id);
    courseOnly.forEach(r => { resourceById[r.id] = r; });
    el.innerHTML = courseOnly.map(r => `
      <div class="upload-row">
        <span>📎</span>
        <div class="grow"><strong>${esc(r.title)}</strong><br><span class="text-low">${esc(r.original_name)} · ${humanSize(r.file_size)} · ${r.status === 'hidden' ? 'Masquée' : 'Visible'}</span></div>
        <a class="btn btn-ghost btn-sm" href="files/serve.php?type=resource&id=${r.id}" target="_blank">Voir</a>
        <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.toggleResourceVisibility(${r.id}, false)">${r.status === 'hidden' ? 'Rendre visible' : 'Masquer'}</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.deleteResource(${r.id}, false)">Supprimer</button>
      </div>`).join('') || `<p class="text-low" style="font-size:12.5px;">Aucune ressource générale.</p>`;
  }

  async function toggleResourceVisibility(id, isLessonScoped) {
    const r = resourceById[id];
    if (!r) return;
    const newStatus = r.status === 'hidden' ? 'visible' : 'hidden';
    const fd = new FormData();
    fd.append('action', 'update'); fd.append('id', id);
    fd.append('title', r.title); fd.append('description', r.description || ''); fd.append('status', newStatus);
    const data = await api('api/resources.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast(newStatus === 'hidden' ? 'Ressource masquée ✓' : 'Ressource visible ✓');
      if (isLessonScoped) await openLesson(currentLessonId);
      else await loadCourseResources();
    } else showToast(data.error || 'Erreur');
  }

  async function uploadCourseResource(e) {
    e.preventDefault();
    const file = document.getElementById('cResFile').files[0];
    const title = document.getElementById('cResTitle').value.trim();
    if (!file || !title) { showToast('Titre et fichier requis.'); return; }
    const fd = new FormData();
    fd.append('action', 'upload'); fd.append('course_id', COURSE_ID);
    fd.append('title', title); fd.append('description', document.getElementById('cResDesc').value.trim());
    fd.append('file', file);
    const data = await api('api/resources.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Ressource ajoutée ✓'); document.getElementById('courseResourceForm').reset(); await loadCourseResources(); }
    else showToast(data.error || 'Erreur');
  }

  // ---------- Quiz management ----------
  let quizzes = [];
  let currentQuizId = null;
  let currentQuestions = [];
  let currentQuestionId = null;
  let currentOptions = [];

  async function loadQuizzes() {
    const data = await api('api/quizzes.php?course_id=' + COURSE_ID);
    if (data.ok) quizzes = data.quizzes;
    renderQuizzes();
  }

  function renderQuizzes() {
    const el = document.getElementById('quizzesList');
    if (!el) return;
    el.innerHTML = quizzes.map(q => `
      <div class="cb-lesson" style="align-items:center;">
        <span class="title">${esc(q.title)}</span>
        <span class="text-low" style="font-size:11.5px;">${q.question_count} question${q.question_count > 1 ? 's' : ''} · seuil ${q.passing_score}%</span>
        <span class="status-pill ${q.status === 'published' ? 'published' : 'draft'}" style="font-size:10.5px;">${q.status === 'published' ? 'Publié' : 'Brouillon'}</span>
        <button class="cb-mini-btn" onclick="CourseBuilder.openQuizQuestions(${q.id})" aria-label="Questions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></button>
        <button class="cb-mini-btn" onclick="CourseBuilder.openQuizModal(${q.id})" aria-label="Modifier"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>
        <button class="cb-mini-btn" onclick="CourseBuilder.togglePublishQuiz(${q.id}, '${q.status}')" aria-label="Publier/Dépublier"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></button>
        <button class="cb-mini-btn" onclick="CourseBuilder.deleteQuiz(${q.id})" aria-label="Supprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg></button>
      </div>
    `).join('') || '<p class="text-low" style="font-size:12.5px; padding:6px 8px;">Aucun quiz. Créez-en un pour commencer.</p>';
  }

  function populateQuizSelects(selectedModuleId, selectedLessonId) {
    const moduleSel = document.getElementById('quizModuleId');
    const lessonSel = document.getElementById('quizLessonId');
    moduleSel.innerHTML = '<option value="">— Aucun —</option>' +
      modules.map(m => `<option value="${m.id}">${esc(m.title)}</option>`).join('');
    const allLessons = Object.values(lessonsByModule).flat();
    lessonSel.innerHTML = '<option value="">— Aucune —</option>' +
      allLessons.map(l => `<option value="${l.id}">${esc(l.title)}</option>`).join('');
    moduleSel.value = selectedModuleId || '';
    lessonSel.value = selectedLessonId || '';
  }

  function addQuiz() {
    document.getElementById('quizModalTitle').textContent = 'Ajouter un quiz';
    document.getElementById('quizForm').reset();
    document.getElementById('quizId').value = '';
    populateQuizSelects('', '');
    document.getElementById('quizTranslationsBtn').style.display = 'none';
    document.getElementById('quizModal').classList.add('open');
  }

  function openQuizModal(id) {
    const q = quizzes.find(x => x.id === id);
    if (!q) return;
    document.getElementById('quizModalTitle').textContent = 'Modifier le quiz';
    document.getElementById('quizId').value = q.id;
    document.getElementById('quizTitle').value = q.title;
    document.getElementById('quizDescription').value = q.description || '';
    document.getElementById('quizPassingScore').value = q.passing_score;
    document.getElementById('quizMaxAttempts').value = q.max_attempts;
    populateQuizSelects(q.module_id || '', q.lesson_id || '');
    const transBtn = document.getElementById('quizTranslationsBtn');
    transBtn.style.display = '';
    transBtn.onclick = () => window.NexasTranslations.open('quiz', q.id, q.title);
    document.getElementById('quizModal').classList.add('open');
  }
  function closeQuizModal() { document.getElementById('quizModal').classList.remove('open'); }

  async function saveQuiz(e) {
    e.preventDefault();
    const id = document.getElementById('quizId').value;
    const fd = new FormData();
    fd.append('action', id ? 'update' : 'create');
    if (id) fd.append('id', id);
    fd.append('course_id', COURSE_ID);
    fd.append('title', document.getElementById('quizTitle').value.trim());
    fd.append('description', document.getElementById('quizDescription').value.trim());
    fd.append('module_id', document.getElementById('quizModuleId').value);
    fd.append('lesson_id', document.getElementById('quizLessonId').value);
    fd.append('passing_score', document.getElementById('quizPassingScore').value);
    fd.append('max_attempts', document.getElementById('quizMaxAttempts').value);
    const data = await api('api/quizzes.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Quiz enregistré ✓'); closeQuizModal(); await loadQuizzes(); }
    else showToast(data.error || 'Erreur');
  }

  async function deleteQuiz(id) {
    if (!confirm('Supprimer ce quiz et toutes ses questions ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    const data = await api('api/quizzes.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Quiz supprimé ✓'); await loadQuizzes(); }
    else showToast(data.error || 'Erreur');
  }

  async function togglePublishQuiz(id, currentStatus) {
    const fd = new FormData();
    fd.append('action', 'publish'); fd.append('id', id);
    fd.append('status', currentStatus === 'published' ? 'draft' : 'published');
    const data = await api('api/quizzes.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Statut du quiz mis à jour ✓'); await loadQuizzes(); }
    else showToast(data.error || 'Erreur');
  }

  // ---------- Quiz questions ----------
  async function openQuizQuestions(quizId) {
    currentQuizId = quizId;
    const q = quizzes.find(x => x.id === quizId);
    document.getElementById('quizQuestionsModalTitle').textContent = 'Questions — ' + (q ? q.title : '');
    await reloadQuizQuestions();
    document.getElementById('quizQuestionsModal').classList.add('open');
  }
  function closeQuizQuestionsModal() { document.getElementById('quizQuestionsModal').classList.remove('open'); currentQuizId = null; }

  async function reloadQuizQuestions() {
    const data = await api('api/quizzes.php?id=' + currentQuizId);
    if (data.ok) currentQuestions = data.questions;
    renderQuizQuestions();
  }

  function renderQuizQuestions() {
    const el = document.getElementById('quizQuestionsList');
    el.innerHTML = currentQuestions.map((q, idx) => `
      <div class="cb-lesson" style="align-items:flex-start; flex-wrap:wrap;">
        <button class="cb-mini-btn" onclick="CourseBuilder.reorderQuestion(${q.id}, 'up')" ${idx === 0 ? 'disabled' : ''} aria-label="Monter"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg></button>
        <button class="cb-mini-btn" onclick="CourseBuilder.reorderQuestion(${q.id}, 'down')" ${idx === currentQuestions.length - 1 ? 'disabled' : ''} aria-label="Descendre"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></button>
        <span class="title">${esc(q.question_text)} <span class="text-low" style="font-size:11px;">(${q.points} pt${q.points > 1 ? 's' : ''}, ${q.options.length} options)</span></span>
        <button class="cb-mini-btn" onclick="CourseBuilder.openQuestionEditor(${q.id})" aria-label="Modifier"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>
        <button class="cb-mini-btn" onclick="CourseBuilder.deleteQuestion(${q.id})" aria-label="Supprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg></button>
      </div>
    `).join('') || '<p class="text-low" style="font-size:12.5px; padding:6px 8px;">Aucune question.</p>';
  }

  async function reorderQuestion(id, direction) {
    const fd = new FormData();
    fd.append('action', 'reorder_question'); fd.append('id', id); fd.append('direction', direction);
    await api('api/quizzes.php', { method: 'POST', body: fd });
    await reloadQuizQuestions();
  }

  async function deleteQuestion(id) {
    if (!confirm('Supprimer cette question ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_question'); fd.append('id', id);
    const data = await api('api/quizzes.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Question supprimée ✓'); await reloadQuizQuestions(); await loadQuizzes(); }
    else showToast(data.error || 'Erreur');
  }

  // ---------- Question editor (with inline options) ----------
  function renderOptionsList() {
    const el = document.getElementById('optionsList');
    el.innerHTML = currentOptions.map((o, i) => `
      <div class="sub-lang-row">
        <input type="radio" name="correctOption" ${o.is_correct ? 'checked' : ''} onchange="CourseBuilder.setCorrectOption(${i})" aria-label="Bonne réponse">
        <input type="text" class="grow" value="${esc(o.text).replace(/"/g, '&quot;')}" oninput="CourseBuilder.updateOptionText(${i}, this.value)" placeholder="Texte de l'option" style="flex:1;">
        <button type="button" class="btn btn-ghost btn-sm" onclick="CourseBuilder.removeOptionRow(${i})">Retirer</button>
      </div>
    `).join('');
  }

  function addOptionRow() {
    if (currentOptions.length >= 8) { showToast('8 options maximum.'); return; }
    currentOptions.push({ text: '', is_correct: currentOptions.length === 0 });
    renderOptionsList();
  }
  function removeOptionRow(i) {
    if (currentOptions.length <= 2) { showToast('2 options minimum.'); return; }
    const wasCorrect = currentOptions[i].is_correct;
    currentOptions.splice(i, 1);
    if (wasCorrect && currentOptions.length) currentOptions[0].is_correct = true;
    renderOptionsList();
  }
  function setCorrectOption(i) {
    currentOptions.forEach((o, idx) => { o.is_correct = idx === i; });
  }
  function updateOptionText(i, value) {
    currentOptions[i].text = value;
  }

  function openQuestionEditor(id) {
    currentQuestionId = id || null;
    const form = document.getElementById('questionForm');
    form.reset();
    if (id) {
      const q = currentQuestions.find(x => x.id === id);
      document.getElementById('questionEditorTitle').textContent = 'Modifier la question';
      document.getElementById('questionId').value = q.id;
      document.getElementById('questionText').value = q.question_text;
      document.getElementById('questionPoints').value = q.points;
      currentOptions = q.options.map(o => ({ text: o.option_text, is_correct: !!o.is_correct }));
    } else {
      document.getElementById('questionEditorTitle').textContent = 'Ajouter une question';
      document.getElementById('questionId').value = '';
      currentOptions = [{ text: '', is_correct: true }, { text: '', is_correct: false }];
    }
    renderOptionsList();
    document.getElementById('questionEditorModal').classList.add('open');
  }
  function closeQuestionEditor() { document.getElementById('questionEditorModal').classList.remove('open'); currentQuestionId = null; }

  async function saveQuestion(e) {
    e.preventDefault();
    if (currentOptions.some(o => !o.text.trim())) { showToast('Chaque option doit avoir un texte.'); return; }
    if (!currentOptions.some(o => o.is_correct)) { showToast('Sélectionnez la bonne réponse.'); return; }
    const fd = new FormData();
    const id = document.getElementById('questionId').value;
    fd.append('action', id ? 'update_question' : 'create_question');
    if (id) fd.append('id', id);
    fd.append('quiz_id', currentQuizId);
    fd.append('question_text', document.getElementById('questionText').value.trim());
    fd.append('points', document.getElementById('questionPoints').value);
    fd.append('options', JSON.stringify(currentOptions));
    const data = await api('api/quizzes.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Question enregistrée ✓'); closeQuestionEditor(); await reloadQuizQuestions(); await loadQuizzes(); }
    else showToast(data.error || 'Erreur');
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('lessonForm')?.addEventListener('submit', saveLesson);
    document.getElementById('videoUploadForm')?.addEventListener('submit', uploadVideo);
    document.getElementById('lessonResourceForm')?.addEventListener('submit', uploadLessonResource);
    document.getElementById('courseResourceForm')?.addEventListener('submit', uploadCourseResource);
    document.getElementById('quizForm')?.addEventListener('submit', saveQuiz);
    document.getElementById('questionForm')?.addEventListener('submit', saveQuestion);
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
    });
    loadModules().then(loadQuizzes);
    loadCourseResources();
  });

  window.CourseBuilder = {
    addModule, renameModule, deleteModule, reorderModule,
    addLesson, deleteLesson, reorderLesson, openLesson, closeLessonModal,
    deleteVideo, uploadSubtitle, deleteSubtitle, deleteResource, toggleResourceVisibility,
    addQuiz, openQuizModal, closeQuizModal, deleteQuiz, togglePublishQuiz,
    openQuizQuestions, closeQuizQuestionsModal, reorderQuestion, deleteQuestion,
    openQuestionEditor, closeQuestionEditor, addOptionRow, removeOptionRow, setCorrectOption, updateOptionText
  };
})();
