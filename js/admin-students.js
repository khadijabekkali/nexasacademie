// ===== Nexas Académie — Admin: student management =====
(function () {
  let students = [];
  let activeFilter = '';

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
  function timeAgo(dateStr) {
    if (!dateStr) return 'Jamais';
    const diff = (Date.now() - new Date(dateStr.replace(' ', 'T'))) / 1000;
    if (diff < 300) return 'À l\'instant';
    if (diff < 3600) return Math.floor(diff / 60) + ' min';
    if (diff < 86400) return Math.floor(diff / 3600) + ' h';
    return Math.floor(diff / 86400) + ' j';
  }

  async function loadStudents(q) {
    const params = new URLSearchParams({ action: 'list' });
    if (q) params.set('q', q);
    if (activeFilter) params.set('status', activeFilter);
    const data = await api('api/students.php?' + params.toString());
    if (data.ok) students = data.students;
    render();
  }

  function render() {
    const tbody = document.getElementById('studentsTbody');
    if (!tbody) return;
    tbody.innerHTML = students.map(s => `
      <tr>
        <td>
          <div class="cell-main">
            <img class="row-avatar" src="https://picsum.photos/seed/${esc(s.avatar_seed || s.name)}/60/60" alt="">
            <div><div>${esc(s.name)}</div><div class="cell-sub">${esc(s.email)}</div></div>
          </div>
        </td>
        <td>${esc(s.joined)}</td>
        <td>${s.course_count}</td>
        <td>${s.unread_messages > 0 ? `<span class="status-pill pending">${s.unread_messages} non lu(s)</span>` : '—'}</td>
        <td>${timeAgo(s.last_active_at)}</td>
        <td><span class="status-pill ${s.status === 'active' ? 'active' : 'inactive'}">
          <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
          ${s.status === 'active' ? 'Actif' : 'Inactif'}
        </span></td>
        <td>
          <div class="table-actions">
            <button class="icon-btn-sm" onclick="StudentsAdmin.openProfile(${s.id})" aria-label="Voir le profil">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
            <a class="icon-btn-sm" href="admin-messages.php?with=${s.id}" aria-label="Envoyer un message">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>
            </a>
            <button class="icon-btn-sm ${s.status === 'active' ? 'danger' : ''}" onclick="StudentsAdmin.toggleStatus(${s.id}, '${s.status}')" aria-label="${s.status === 'active' ? 'Désactiver' : 'Activer'}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v10M18.4 6.6a9 9 0 1 1-12.8 0"/></svg>
            </button>
          </div>
        </td>
      </tr>
    `).join('') || `<tr><td colspan="7"><div class="empty-state">Aucun étudiant trouvé.</div></td></tr>`;
  }

  async function toggleStatus(id, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    if (!confirm(newStatus === 'inactive' ? 'Désactiver ce compte étudiant ?' : 'Réactiver ce compte étudiant ?')) return;
    const fd = new FormData();
    fd.append('action', 'status'); fd.append('id', id); fd.append('status', newStatus);
    const data = await api('api/students.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Statut mis à jour ✓'); await loadStudents(document.getElementById('studentSearch')?.value); }
    else showToast(data.error || 'Erreur');
  }

  function setFilter(status, btn) {
    activeFilter = status;
    document.querySelectorAll('.verify-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    loadStudents(document.getElementById('studentSearch')?.value);
  }

  async function openProfile(id) {
    const data = await api('api/students.php?action=profile&id=' + id);
    if (!data.ok) { showToast(data.error || 'Erreur'); return; }
    const s = data.student;
    document.getElementById('profileModalTitle').textContent = 'Profil — ' + s.name;
    document.getElementById('editStudentId').value = s.id;
    document.getElementById('editStudentName').value = s.name;
    document.getElementById('editStudentEmail').value = s.email;

    document.getElementById('profileBody').innerHTML = `
      <div class="flex items-center gap-12 mb-16">
        <div class="avatar" style="width:44px; height:44px;">${esc(s.name.split(' ').map(p => p[0]).slice(0, 2).join('').toUpperCase())}</div>
        <div><h4 style="font-size:15px;">${esc(s.name)}</h4><span class="text-low" style="font-size:12.5px;">${esc(s.email)}</span></div>
      </div>
      <div class="detail-row" style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--line-soft); font-size:13px;"><span class="text-low">Statut</span><span>${s.status === 'active' ? 'Actif' : 'Inactif'}</span></div>
      <div class="detail-row" style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--line-soft); font-size:13px;"><span class="text-low">Leçons terminées</span><span>${data.completed_lessons}</span></div>
      <div class="detail-row" style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--line-soft); font-size:13px;"><span class="text-low">Messages non lus</span><span>${data.unread_messages}</span></div>
      <div class="detail-row" style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--line-soft); font-size:13px;"><span class="text-low">Dernière activité</span><span>${timeAgo(s.last_active_at)}</span></div>
      <div style="margin-top:14px;">
        <span class="eyebrow">Cours &amp; progression</span>
        ${data.courses.map(c => `
          <div style="margin:10px 0;">
            <div class="flex justify-between" style="font-size:13px; margin-bottom:4px;"><span>${esc(c.title)}</span><span>${c.progress_percent}%</span></div>
            <div class="pbar"><span style="width:${c.progress_percent}%;"></span></div>
          </div>`).join('') || '<p class="text-low" style="font-size:12.5px; margin-top:8px;">Aucun cours.</p>'}
      </div>
    `;
    document.getElementById('profileModal').classList.add('open');
  }
  function closeProfile() { document.getElementById('profileModal').classList.remove('open'); }

  async function saveStudent(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'update');
    fd.append('id', document.getElementById('editStudentId').value);
    fd.append('name', document.getElementById('editStudentName').value.trim());
    fd.append('email', document.getElementById('editStudentEmail').value.trim());
    const data = await api('api/students.php', { method: 'POST', body: fd });
    if (data.ok) { showToast('Informations mises à jour ✓'); closeProfile(); await loadStudents(); }
    else showToast(data.error || 'Erreur');
  }

  document.addEventListener('DOMContentLoaded', () => {
    let t;
    document.getElementById('studentSearch')?.addEventListener('input', e => {
      clearTimeout(t);
      t = setTimeout(() => loadStudents(e.target.value), 250);
    });
    document.getElementById('editStudentForm')?.addEventListener('submit', saveStudent);
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
    });
    loadStudents();
  });

  window.StudentsAdmin = { setFilter, openProfile, closeProfile, toggleStatus };
})();
