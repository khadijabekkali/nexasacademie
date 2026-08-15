// ===== Nexas Académie — Admin panel logic =====
// Real CRUD backed by PHP + MySQL via the /api/*.php endpoints.
// The Admin is the platform's only Mentor — there is no mentor role.

(function () {
  let users = [];
  let courses = [];
  let verifs = [];
  let categories = [];
  let editingUserId = null;
  let editingCourseId = null;
  let activeVerifFilter = 'pending';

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

  const ROLE_LABELS = { student: 'Étudiant', admin: 'Admin' };
  const LEVEL_LABELS = { debutant: 'Débutant', intermediaire: 'Intermédiaire', avance: 'Avancé', tous: 'Tous niveaux' };

  // ---------- Dashboard stats ----------
  async function loadDashboard() {
    const data = await api('api/dashboard-stats.php');
    if (!data.ok) return;
    const s = data.stats;
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('statStudents', s.students);
    set('statCourses', s.courses);
    set('statPublished', s.published_courses);
    set('statDraft', s.draft_courses);
    set('statLessons', s.lessons);
    set('statResources', s.resources);
    set('statVideos', s.videos);
    set('statMessages', s.messages);
    set('statActiveStudents', s.active_students);
    set('statCompletion', s.completion_rate + '%');

    const badge = document.getElementById('sideMsgBadge');
    if (badge) {
      badge.textContent = s.unread_messages;
      badge.style.display = s.unread_messages ? 'inline-flex' : 'none';
    }

    const rs = document.getElementById('dashRecentStudents');
    if (rs) {
      rs.innerHTML = data.recent_students.map(u => `
        <div class="feedback-list-item">
          <div class="doc-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
          <div><h6>${esc(u.name)}</h6><p>${esc(u.email)}</p><span class="when">${esc(u.joined)}</span></div>
        </div>`).join('') || `<div class="empty-state"><p>Aucun étudiant pour le moment.</p></div>`;
    }
    const rc = document.getElementById('dashRecentCourses');
    if (rc) {
      rc.innerHTML = data.recent_courses.map(c => `
        <div class="feedback-list-item">
          <div class="doc-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></div>
          <div><h6>${esc(c.title)}</h6><p>${esc(c.category)} · ${c.status === 'published' ? 'Publié' : 'Brouillon'}</p><span class="when">${esc(c.created)}</span></div>
        </div>`).join('') || `<div class="empty-state"><p>Aucun cours pour le moment.</p></div>`;
    }
    const rm = document.getElementById('dashRecentMessages');
    if (rm) {
      rm.innerHTML = data.recent_messages.map(m => `
        <div class="feedback-list-item">
          <div class="doc-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg></div>
          <div><h6>${esc(m.student_name)}</h6><p>${esc((m.body || '').slice(0, 80))}</p></div>
        </div>`).join('') || `<div class="empty-state"><p>Aucun message pour le moment.</p></div>`;
    }
  }

  // ---------- Users ----------
  async function loadUsers(q) {
    const data = await api('api/users.php?action=list' + (q ? '&q=' + encodeURIComponent(q) : ''));
    if (data.ok) users = data.users;
    renderUsersTable();
  }

  function renderUsersTable() {
    const tbody = document.getElementById('usersTbody');
    if (!tbody) return;
    tbody.innerHTML = users.map(u => `
      <tr>
        <td>
          <div class="cell-main">
            <img class="row-avatar" src="https://picsum.photos/seed/${esc(u.avatar_seed || u.name)}/60/60" alt="">
            <div><div>${esc(u.name)}</div><div class="cell-sub">${esc(u.email)}</div></div>
          </div>
        </td>
        <td>${esc(ROLE_LABELS[u.role] || u.role)}</td>
        <td>${esc(u.joined)}</td>
        <td><span class="status-pill ${u.status === 'active' ? 'active' : 'inactive'}">
          <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
          ${u.status === 'active' ? 'Actif' : 'Inactif'}
        </span></td>
        <td>
          <div class="table-actions">
            <button class="icon-btn-sm" onclick="AdminPanel.editUser(${u.id})" aria-label="Modifier">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </button>
            <button class="icon-btn-sm danger" onclick="AdminPanel.deleteUser(${u.id})" aria-label="Supprimer">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg>
            </button>
          </div>
        </td>
      </tr>
    `).join('') || `<tr><td colspan="5"><div class="empty-state">Aucun utilisateur trouvé.</div></td></tr>`;
  }

  function openUserModal(id) {
    editingUserId = id || null;
    const u = id ? users.find(x => x.id === id) : null;
    document.getElementById('userModalTitle').textContent = u ? "Modifier l'utilisateur" : 'Ajouter un utilisateur';
    document.getElementById('userName').value = u ? u.name : '';
    document.getElementById('userEmail').value = u ? u.email : '';
    document.getElementById('userRole').value = u ? (ROLE_LABELS[u.role] || 'Étudiant') : 'Étudiant';
    document.getElementById('userStatus').value = u ? u.status : 'active';
    document.getElementById('userModal').classList.add('open');
  }
  function closeUserModal() { document.getElementById('userModal').classList.remove('open'); }

  async function saveUser(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', editingUserId ? 'update' : 'create');
    if (editingUserId) fd.append('id', editingUserId);
    fd.append('name', document.getElementById('userName').value.trim());
    fd.append('email', document.getElementById('userEmail').value.trim());
    fd.append('role', document.getElementById('userRole').value);
    fd.append('status', document.getElementById('userStatus').value);

    const data = await api('api/users.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast(editingUserId ? 'Utilisateur mis à jour ✓' : 'Utilisateur ajouté ✓');
      closeUserModal();
      if (data.temp_password) {
        // Shown once — never stored or retrievable afterwards. The new
        // user is forced to replace it on their first login.
        alert('Compte créé. Mot de passe temporaire à transmettre à l\'utilisateur :\n\n' + data.temp_password + '\n\nCe mot de passe ne sera plus jamais affiché et devra être changé à la première connexion.');
      }
      await loadUsers(document.getElementById('userSearch')?.value || '');
    } else {
      showToast(data.error || 'Une erreur est survenue.');
    }
  }

  async function deleteUser(id) {
    if (!confirm('Supprimer cet utilisateur ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    const data = await api('api/users.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast('Utilisateur supprimé ✓');
      await loadUsers(document.getElementById('userSearch')?.value || '');
    } else {
      showToast(data.error || 'Une erreur est survenue.');
    }
  }

  // ---------- Categories ----------
  async function loadCategories() {
    const data = await api('api/categories.php');
    if (data.ok) categories = data.categories;
    const select = document.getElementById('courseCategory');
    if (select) {
      const current = select.value;
      select.innerHTML = categories.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
      if (current) select.value = current;
    }
    const annSelect = document.getElementById('annCourse');
    renderCategoryListModal();
  }

  function renderCategoryListModal() {
    const el = document.getElementById('categoryListModal');
    if (!el) return;
    el.innerHTML = categories.map(c => `
      <div class="flex justify-between items-center" style="padding:8px 0; border-bottom:1px solid var(--line-soft); font-size:13.5px;">
        <span>${esc(c.name)} <span class="text-low">(${c.courses} cours)</span></span>
        <div class="table-actions">
          <button class="icon-btn-sm" onclick="AdminPanel.renameCategory(${c.id}, '${esc(c.name).replace(/'/g, "\\'")}')" aria-label="Renommer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
          </button>
          <button class="icon-btn-sm danger" onclick="AdminPanel.deleteCategory(${c.id})" aria-label="Supprimer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg>
          </button>
        </div>
      </div>`).join('') || `<div class="empty-state"><p>Aucune catégorie.</p></div>`;
  }

  function openCategoryModal() { document.getElementById('categoryModal').classList.add('open'); }
  function closeCategoryModal() { document.getElementById('categoryModal').classList.remove('open'); }

  async function addCategory(e) {
    e.preventDefault();
    const input = document.getElementById('newCategoryName');
    const name = input.value.trim();
    if (!name) return;
    const fd = new FormData();
    fd.append('action', 'create');
    fd.append('name', name);
    const data = await api('api/categories.php', { method: 'POST', body: fd });
    if (data.ok) {
      input.value = '';
      await loadCategories();
      showToast('Catégorie ajoutée ✓');
    } else {
      showToast(data.error || 'Une erreur est survenue.');
    }
  }

  async function renameCategory(id, oldName) {
    const name = prompt('Nouveau nom de la catégorie :', oldName);
    if (!name || name === oldName) return;
    const fd = new FormData();
    fd.append('action', 'rename');
    fd.append('id', id);
    fd.append('name', name);
    const data = await api('api/categories.php', { method: 'POST', body: fd });
    if (data.ok) { await loadCategories(); await loadCourses(); showToast('Catégorie renommée ✓'); }
    else showToast(data.error || 'Une erreur est survenue.');
  }

  async function deleteCategory(id) {
    if (!confirm('Supprimer cette catégorie ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    const data = await api('api/categories.php', { method: 'POST', body: fd });
    if (data.ok) { await loadCategories(); showToast('Catégorie supprimée ✓'); }
    else showToast(data.error || 'Une erreur est survenue.');
  }

  // ---------- Courses ----------
  async function loadCourses(q) {
    const data = await api('api/courses.php?action=list' + (q ? '&q=' + encodeURIComponent(q) : ''));
    if (data.ok) courses = data.courses;
    renderCoursesTable();
  }

  function renderCoursesTable() {
    const tbody = document.getElementById('coursesTbody');
    if (!tbody) return;
    tbody.innerHTML = courses.map(c => `
      <tr>
        <td><div class="cell-main">${esc(c.title)}</div></td>
        <td>${esc(c.category)}</td>
        <td>${esc(LEVEL_LABELS[c.level] || c.level || '—')}</td>
        <td>${esc(c.modules)}</td>
        <td>${esc(c.lessons)}</td>
        <td>${esc(c.students)}</td>
        <td>${c.price > 0 ? Number(c.price).toFixed(2) + ' MAD' : 'Gratuit'}</td>
        <td><span class="status-pill ${c.status === 'published' ? 'published' : 'draft'}">
          <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
          ${c.status === 'published' ? 'Publié' : 'Brouillon'}
        </span></td>
        <td>
          <div class="table-actions">
            <a class="icon-btn-sm" href="admin-course-builder.php?id=${c.id}" aria-label="Gérer le contenu" title="Gérer le contenu (modules, leçons, vidéos, ressources)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/></svg>
            </a>
            <button class="icon-btn-sm" onclick="AdminPanel.editCourse(${c.id})" aria-label="Modifier">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </button>
            <button class="icon-btn-sm danger" onclick="AdminPanel.deleteCourse(${c.id})" aria-label="Supprimer">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg>
            </button>
          </div>
        </td>
      </tr>
    `).join('') || `<tr><td colspan="9"><div class="empty-state">Aucun cours trouvé.</div></td></tr>`;
  }

  async function openCourseModal(id) {
    editingCourseId = id || null;
    await loadCategories();
    document.getElementById('courseModalTitle').textContent = id ? 'Modifier le cours' : 'Ajouter un cours';
    document.getElementById('courseForm').reset();

    if (id) {
      const data = await api('api/courses.php?action=detail&id=' + id);
      if (data.ok) {
        const c = data.course;
        document.getElementById('courseTitle').value = c.title || '';
        document.getElementById('courseShortDesc').value = c.short_description || '';
        document.getElementById('courseFullDesc').value = c.full_description || '';
        if (c.category_id) document.getElementById('courseCategory').value = c.category_id;
        document.getElementById('courseLevel').value = c.level || 'tous';
        document.getElementById('courseDuration').value = c.duration_hours || '';
        document.getElementById('courseLanguage').value = c.language || 'Français';
        document.getElementById('coursePrice').value = c.price || 0;
        document.getElementById('courseStatus').value = c.status || 'draft';
        document.getElementById('courseTags').value = c.tags || '';
        document.getElementById('courseObjectives').value = c.objectives || '';
        document.getElementById('courseRequirements').value = c.requirements || '';
        document.getElementById('courseLearnOutcomes').value = c.learn_outcomes || '';
      }
    } else {
      document.getElementById('courseLanguage').value = 'Français';
      document.getElementById('coursePrice').value = 0;
    }
    document.getElementById('courseModal').classList.add('open');
  }
  function closeCourseModal() { document.getElementById('courseModal').classList.remove('open'); }

  async function saveCourse(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', editingCourseId ? 'update' : 'create');
    if (editingCourseId) fd.append('id', editingCourseId);
    fd.append('title', document.getElementById('courseTitle').value.trim());
    fd.append('short_description', document.getElementById('courseShortDesc').value.trim());
    fd.append('full_description', document.getElementById('courseFullDesc').value.trim());
    fd.append('category_id', document.getElementById('courseCategory').value);
    fd.append('level', document.getElementById('courseLevel').value);
    fd.append('duration_hours', document.getElementById('courseDuration').value);
    fd.append('language', document.getElementById('courseLanguage').value.trim() || 'Français');
    fd.append('price', document.getElementById('coursePrice').value || 0);
    fd.append('status', document.getElementById('courseStatus').value);
    fd.append('tags', document.getElementById('courseTags').value.trim());
    fd.append('objectives', document.getElementById('courseObjectives').value.trim());
    fd.append('requirements', document.getElementById('courseRequirements').value.trim());
    fd.append('learn_outcomes', document.getElementById('courseLearnOutcomes').value.trim());
    const thumb = document.getElementById('courseThumbnail').files[0];
    if (thumb) fd.append('thumbnail', thumb);

    const data = await api('api/courses.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast(editingCourseId ? 'Cours mis à jour ✓' : 'Cours ajouté ✓');
      closeCourseModal();
      await loadCourses(document.getElementById('courseSearch')?.value || '');
      await loadDashboard();
    } else {
      showToast(data.error || 'Une erreur est survenue.');
    }
  }

  async function deleteCourse(id) {
    if (!confirm('Supprimer ce cours et tout son contenu (modules, leçons, vidéos, ressources) ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    const data = await api('api/courses.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast('Cours supprimé ✓');
      await loadCourses(document.getElementById('courseSearch')?.value || '');
      await loadDashboard();
    } else {
      showToast(data.error || 'Une erreur est survenue.');
    }
  }

  // ---------- Announcements ----------
  async function loadAnnouncements() {
    const select = document.getElementById('annCourse');
    if (select && select.children.length <= 1) {
      const cData = await api('api/courses.php?action=list');
      if (cData.ok) {
        cData.courses.forEach(c => {
          const opt = document.createElement('option');
          opt.value = c.id;
          opt.textContent = c.title;
          select.appendChild(opt);
        });
      }
    }
    const data = await api('api/announcements.php');
    const list = document.getElementById('announcementList');
    if (!list || !data.ok) return;
    list.innerHTML = data.announcements.map(a => `
      <div class="verify-card">
        <div class="v-icon" style="background:rgba(242,169,59,.14); color:var(--gold);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 5H4a1 1 0 0 0-1 1v13l4-3h13a1 1 0 0 0 1-1V9"/><path d="M14 2h7v7M21 2l-9 9"/></svg></div>
        <div class="grow">
          <h5>${esc(a.title)} ${a.status === 'draft' ? '<span class="badge badge-mid">Brouillon</span>' : ''}</h5>
          <p>${esc(a.body)}</p>
          <div class="meta"><span>${esc(a.course_title || 'Toute la plateforme')}</span><span>·</span><span>${esc(a.created_at)}</span></div>
        </div>
        <div class="verify-actions">
          <button class="btn-approve" onclick="AdminPanel.toggleAnnouncementStatus(${a.id}, '${a.status}')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>${a.status === 'draft' ? 'Publier' : 'Dépublier'}
          </button>
          <button class="btn-reject" onclick="AdminPanel.deleteAnnouncement(${a.id})">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6 6 18M6 6l12 12"/></svg>Supprimer
          </button>
        </div>
      </div>`).join('') || `<div class="empty-state"><p>Aucune annonce publiée.</p></div>`;
  }

  async function saveAnnouncement(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'create');
    fd.append('title', document.getElementById('annTitle').value.trim());
    fd.append('body', document.getElementById('annBody').value.trim());
    fd.append('status', document.getElementById('annStatus').value);
    const courseId = document.getElementById('annCourse').value;
    if (courseId) fd.append('course_id', courseId);
    const data = await api('api/announcements.php', { method: 'POST', body: fd });
    if (data.ok) {
      document.getElementById('announcementForm').reset();
      showToast('Annonce enregistrée ✓');
      await loadAnnouncements();
    } else {
      showToast(data.error || 'Une erreur est survenue.');
    }
  }

  async function deleteAnnouncement(id) {
    if (!confirm('Supprimer cette annonce ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    const data = await api('api/announcements.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Annonce supprimée ✓'); await loadAnnouncements(); }
    else showToast(data.error || 'Une erreur est survenue.');
  }

  async function toggleAnnouncementStatus(id, currentStatus) {
    const fd = new FormData();
    fd.append('action', 'publish'); fd.append('id', id);
    fd.append('status', currentStatus === 'draft' ? 'published' : 'draft');
    const data = await api('api/announcements.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Statut mis à jour ✓'); await loadAnnouncements(); }
    else showToast(data.error || 'Une erreur est survenue.');
  }

  // ---------- Verifications ----------
  const VERIF_ICONS = {
    submission: { bg: 'rgba(242,169,59,.14)', color: 'var(--gold)', svg: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/>' },
    account: { bg: 'rgba(91,155,240,.14)', color: 'var(--blue)', svg: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>' },
    certificate: { bg: 'rgba(168,109,240,.14)', color: '#c199f5', svg: '<circle cx="12" cy="8" r="6"/><path d="m9 13.5-1.5 7L12 18l4.5 2.5-1.5-7"/>' },
    course: { bg: 'rgba(62,207,142,.14)', color: 'var(--green)', svg: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>' }
  };

  async function loadVerifs(filter, target) {
    const data = await api('api/verifications.php?status=' + encodeURIComponent(filter || activeVerifFilter));
    if (data.ok) verifs = data.items;
    renderVerifList(target);
    const pendingCount = verifs.filter(v => v.status === 'pending').length;
    const badge = document.getElementById('sideVerifBadge');
    if (badge) {
      badge.textContent = pendingCount;
      badge.style.display = pendingCount ? 'inline-flex' : 'none';
    }
    const elPending = document.getElementById('statPending');
    if (elPending) elPending.textContent = pendingCount;
  }

  function renderVerifList(target) {
    const list = target || document.getElementById('verifList');
    if (!list) return;
    list.innerHTML = verifs.map(v => {
      const ic = VERIF_ICONS[v.type] || VERIF_ICONS.submission;
      const statusPill = v.status === 'pending'
        ? `<span class="status-pill pending"><svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>En attente</span>`
        : v.status === 'verified'
        ? `<span class="status-pill verified"><svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>Vérifié</span>`
        : `<span class="status-pill rejected"><svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>Rejeté</span>`;
      return `
      <div class="verify-card" id="verif-${v.id}">
        <div class="v-icon" style="background:${ic.bg}; color:${ic.color};"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${ic.svg}</svg></div>
        <div class="grow">
          <h5>${esc(v.title)}</h5>
          <p>${esc(v.detail)}</p>
          <div class="meta"><span>${esc(v.user_name || 'Système')}</span><span>·</span><span>${esc(v.created)}</span>${statusPill}</div>
        </div>
        ${v.status === 'pending' ? `
        <div class="verify-actions">
          <button class="btn-approve" onclick="AdminPanel.actOnVerif(${v.id}, 'approve')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>Approuver
          </button>
          <button class="btn-reject" onclick="AdminPanel.actOnVerif(${v.id}, 'reject')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6 6 18M6 6l12 12"/></svg>Rejeter
          </button>
        </div>` : ''}
      </div>`;
    }).join('') || `<div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 6 9 17l-5-5"/></svg>
        <p>Aucun élément à afficher ici.</p>
      </div>`;
  }

  async function actOnVerif(id, action) {
    const card = document.getElementById('verif-' + id);
    if (card) card.classList.add('removing');
    const fd = new FormData();
    fd.append('action', action);
    fd.append('id', id);
    const data = await api('api/verifications.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast(action === 'approve' ? 'Élément approuvé ✓' : 'Élément rejeté ✓');
      setTimeout(() => loadVerifs(activeVerifFilter), 250);
    } else {
      showToast(data.error || 'Une erreur est survenue.');
      if (card) card.classList.remove('removing');
    }
  }

  function setVerifFilter(filter, btn) {
    activeVerifFilter = filter;
    document.querySelectorAll('#section-verification .verify-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    loadVerifs(filter);
  }

  // ---------- Payments ----------
  let activePaymentFilter = 'pending';
  let payments = [];

  async function loadPayments(filter) {
    activePaymentFilter = filter || activePaymentFilter;
    const data = await api('api/payments.php?action=list&status=' + encodeURIComponent(activePaymentFilter));
    if (data.ok) payments = data.payments;
    renderPaymentsList();
    const countData = await api('api/payments.php?action=list&status=pending');
    const badge = document.getElementById('sidePaymentsBadge');
    if (badge && countData.ok) {
      const n = countData.payments.length;
      badge.textContent = n;
      badge.style.display = n ? 'inline-flex' : 'none';
    }
  }

  function renderPaymentsList() {
    const el = document.getElementById('paymentsList');
    if (!el) return;
    const providerLabel = { bank_transfer: 'Virement bancaire', stripe: 'Stripe', paypal: 'PayPal' };
    const statusLabel = { pending: 'En attente', approved: 'Approuvé', rejected: 'Refusé', failed: 'Échoué' };
    const statusPillClass = { approved: 'verified', rejected: 'rejected', failed: 'rejected' };
    el.innerHTML = payments.map(p => `
      <div class="verify-card" id="payment-${p.id}">
        <div class="v-icon" style="background:rgba(242,169,59,.14); color:var(--gold);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></div>
        <div class="grow">
          <h5>${esc(p.student_name)} — ${esc(p.course_title)} <span class="badge badge-mid" style="font-size:10px;">${esc(providerLabel[p.provider] || p.provider)}</span></h5>
          <p>${Number(p.amount).toFixed(2)} ${esc(p.currency || 'MAD')} · Référence : ${esc(p.reference || p.provider_payment_id || '—')} · Date : ${esc(p.transfer_date || '—')}</p>
          ${p.note ? `<p class="text-low" style="font-size:12px;">${esc(p.note)}</p>` : ''}
          <div class="meta">
            <span>${esc(p.student_email)}</span><span>·</span><span>${new Date(p.created_at.replace(' ', 'T')).toLocaleDateString('fr-FR')}</span>
            ${p.proof_file_path ? `<a href="files/serve.php?type=payment_proof&id=${p.id}" target="_blank" class="text-gold" style="margin-left:8px;">Voir la preuve ↗</a>` : ''}
          </div>
          ${p.admin_feedback ? `<p class="text-low mt-8" style="font-size:12px;">Retour admin : ${esc(p.admin_feedback)}</p>` : ''}
        </div>
        ${p.status === 'pending' && p.provider === 'bank_transfer' ? `
        <div class="verify-actions">
          <button class="btn-approve" onclick="AdminPanel.reviewPayment(${p.id}, 'approved')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>Approuver
          </button>
          <button class="btn-reject" onclick="AdminPanel.reviewPayment(${p.id}, 'rejected')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6 6 18M6 6l12 12"/></svg>Refuser
          </button>
        </div>` : p.status === 'pending'
          ? `<span class="status-pill pending">En attente de confirmation (${esc(providerLabel[p.provider] || p.provider)})</span>`
          : `<span class="status-pill ${statusPillClass[p.status] || ''}">${esc(statusLabel[p.status] || p.status)}</span>`}
      </div>
    `).join('') || `<div class="empty-state"><p>Aucun paiement à afficher ici.</p></div>`;
  }

  async function reviewPayment(id, decision) {
    let feedback = '';
    if (decision === 'rejected') {
      feedback = prompt('Motif du refus (visible par l\'étudiant, facultatif) :') || '';
    }
    const card = document.getElementById('payment-' + id);
    if (card) card.classList.add('removing');
    const fd = new FormData();
    fd.append('action', 'review'); fd.append('id', id); fd.append('decision', decision); fd.append('feedback', feedback);
    const data = await api('api/payments.php', { method: 'POST', body: fd });
    if (data.ok) {
      showToast(decision === 'approved' ? 'Paiement approuvé — inscription activée ✓' : 'Paiement refusé ✓');
      setTimeout(() => loadPayments(activePaymentFilter), 250);
    } else {
      showToast(data.error || 'Une erreur est survenue.');
      if (card) card.classList.remove('removing');
    }
  }

  function setPaymentFilter(filter, btn) {
    document.querySelectorAll('#section-payments .verify-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    loadPayments(filter);
  }

  async function loadPaymentSettings() {
    const data = await api('api/payments.php?action=settings');
    if (!data.ok || !data.settings) return;
    const s = data.settings;
    document.getElementById('psBankName').value = s.bank_name || '';
    document.getElementById('psAccountHolder').value = s.account_holder || '';
    document.getElementById('psIban').value = s.iban || '';
    document.getElementById('psAccountNumber').value = s.account_number || '';
    document.getElementById('psInstructions').value = s.instructions || '';
    document.getElementById('psReferenceNote').value = s.reference_note || '';
    document.getElementById('psContactEmail').value = s.contact_email || '';
  }

  async function savePaymentSettings(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'update_settings');
    fd.append('bank_name', document.getElementById('psBankName').value.trim());
    fd.append('account_holder', document.getElementById('psAccountHolder').value.trim());
    fd.append('iban', document.getElementById('psIban').value.trim());
    fd.append('account_number', document.getElementById('psAccountNumber').value.trim());
    fd.append('instructions', document.getElementById('psInstructions').value.trim());
    fd.append('reference_note', document.getElementById('psReferenceNote').value.trim());
    fd.append('contact_email', document.getElementById('psContactEmail').value.trim());
    const data = await api('api/payments.php', { method: 'POST', body: fd });
    if (data.ok) showToast('Coordonnées bancaires enregistrées ✓');
    else showToast(data.error || 'Une erreur est survenue.');
  }

  // ---------- Section switching ----------
  function showSection(name) {
    document.querySelectorAll('.admin-section').forEach(s => s.classList.remove('active'));
    document.getElementById('section-' + name)?.classList.add('active');
    document.querySelectorAll('.side-links a[data-section]').forEach(a => {
      a.classList.toggle('active', a.dataset.section === name);
    });
    if (name === 'users') loadUsers();
    if (name === 'courses') { loadCategories(); loadCourses(); }
    if (name === 'verification') loadVerifs('pending');
    if (name === 'announcements') loadAnnouncements();
    if (name === 'payments') { loadPayments('pending'); loadPaymentSettings(); }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    document.querySelectorAll('.side-links a[data-section]').forEach(a => {
      a.addEventListener('click', e => {
        e.preventDefault();
        showSection(a.dataset.section);
      });
    });

    let searchTimer;
    document.getElementById('userSearch')?.addEventListener('input', e => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadUsers(e.target.value), 250);
    });
    document.getElementById('courseSearch')?.addEventListener('input', e => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadCourses(e.target.value), 250);
    });
    document.getElementById('userForm')?.addEventListener('submit', saveUser);
    document.getElementById('courseForm')?.addEventListener('submit', saveCourse);
    document.getElementById('categoryForm')?.addEventListener('submit', addCategory);
    document.getElementById('announcementForm')?.addEventListener('submit', saveAnnouncement);
    document.getElementById('paymentSettingsForm')?.addEventListener('submit', savePaymentSettings);

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
    });

    await Promise.all([loadDashboard(), loadUsers(), loadCourses(), loadCategories(), loadVerifs('pending'), loadPayments('pending')]);
    const dashHolder = document.getElementById('dashRecentVerifs');
    if (dashHolder) renderVerifList(dashHolder);
  });

  window.AdminPanel = {
    openUserModal, closeUserModal, editUser: openUserModal, deleteUser,
    openCourseModal, closeCourseModal, editCourse: openCourseModal, deleteCourse,
    openCategoryModal, closeCategoryModal, renameCategory, deleteCategory,
    deleteAnnouncement, toggleAnnouncementStatus,
    actOnVerif, setVerifFilter, showSection,
    reviewPayment, setPaymentFilter
  };
})();
