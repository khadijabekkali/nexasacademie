// ===== Nexas Académie — Admin: student messaging inbox =====
(function () {
  let conversations = [];
  let activeWith = window.NEXAS_OPEN_WITH || null;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }
  async function api(url, opts) {
    const res = await fetch(url, opts);
    let data;
    try { data = await res.json(); } catch (e) { data = { ok: false, error: 'Réponse serveur invalide.' }; }
    if (!res.ok && !data.error) data.error = 'Erreur ' + res.status;
    return data;
  }
  function fmtTime(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr.replace(' ', 'T'));
    return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }) + ' à ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  }

  async function fetchConversations() {
    const data = await api('api/messages.php?action=conversations');
    if (data.ok) conversations = data.conversations;
    renderList();
  }

  async function loadConversations() {
    await fetchConversations();
    if (activeWith) openThread(activeWith);
  }

  function renderList() {
    const el = document.getElementById('convoList');
    if (!el) return;
    el.innerHTML = conversations.map(c => `
      <div class="msg-convo-item ${activeWith == c.id ? 'active' : ''}" onclick="AdminMessages.openThread(${c.id})">
        <img class="row-avatar" src="https://picsum.photos/seed/${esc(c.avatar_seed || c.name)}/60/60" alt="" style="width:36px; height:36px; border-radius:50%;">
        <div style="flex:1; min-width:0;">
          <div class="flex justify-between"><span class="name">${esc(c.name)}</span>${c.unread > 0 ? `<span class="msg-unread-dot"></span>` : ''}</div>
          <div class="preview">${esc(c.last_message || 'Aucun message')}</div>
          ${c.unread > 0 ? `<div style="font-size:11px; color:var(--gold); font-weight:600; margin-top:2px;">${c.unread} non lu${c.unread > 1 ? 's' : ''}</div>` : ''}
        </div>
      </div>
    `).join('') || `<div class="empty-state" style="padding:24px;"><p>Aucun étudiant.</p></div>`;
  }

  async function openThread(id) {
    activeWith = id;
    renderList();
    const data = await api('api/messages.php?action=thread&with=' + id);
    if (!data.ok) return;
    document.getElementById('paneHead').textContent = data.with ? data.with.name : 'Conversation';
    document.getElementById('composeForm').style.display = 'flex';

    const thread = document.getElementById('msgThread');
    thread.innerHTML = data.messages.map(m => `
      <div class="msg-bubble ${m.recipient_id == id ? 'me' : 'them'}">
        ${m.course_title ? `<div class="ctx">📘 ${esc(m.course_title)}${m.lesson_title ? ' — ' + esc(m.lesson_title) : ''}</div>` : ''}
        ${esc(m.body)}
        <span class="time">${fmtTime(m.created_at)}</span>
      </div>
    `).join('') || `<div class="empty-state"><p>Aucun message pour l'instant. Dites bonjour !</p></div>`;
    thread.scrollTop = thread.scrollHeight;

    await fetchConversations();
  }

  async function sendMessage(e) {
    e.preventDefault();
    if (!activeWith) return;
    const textarea = document.getElementById('composeBody');
    const body = textarea.value.trim();
    if (!body) return;
    const fd = new FormData();
    fd.append('action', 'send'); fd.append('with', activeWith); fd.append('body', body);
    const data = await api('api/messages.php', { method: 'POST', body: fd });
    if (data.ok) {
      textarea.value = '';
      await openThread(activeWith);
      await loadConversations();
    }
  }

  // ===== Contact form submissions tab =====
  let contactMessages = [];

  function fmtDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr.replace(' ', 'T'));
    return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) + ' à ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  }

  async function loadContactMessages() {
    const data = await api('api/contact-messages.php');
    if (data.ok) contactMessages = data.messages;
    renderContactList();
    const newCount = contactMessages.filter(m => m.status === 'new').length;
    document.getElementById('contactNewBadge').textContent = newCount > 0 ? `(${newCount})` : '';
  }

  function renderContactList() {
    const el = document.getElementById('contactList');
    if (!el) return;
    el.innerHTML = contactMessages.map(m => `
      <div class="contact-msg-card">
        <div class="cm-head">
          <div>
            <h5>${esc(m.subject)}</h5>
            <div class="cm-meta">${esc(m.name)} — ${esc(m.email)}${m.phone ? ' — ' + esc(m.phone) : ''} — ${fmtDate(m.created_at)}</div>
          </div>
          <span class="status-pill ${esc(m.status)}">${esc(m.status)}</span>
        </div>
        <div class="cm-body">${esc(m.message)}</div>
        <div class="cm-actions">
          <a class="btn btn-ghost btn-sm" href="mailto:${esc(m.email)}">Répondre par e-mail</a>
          ${m.status !== 'read' ? `<button class="btn btn-ghost btn-sm" onclick="AdminMessages.setContactStatus(${m.id}, 'read')">Marquer comme lu</button>` : ''}
          ${m.status !== 'replied' ? `<button class="btn btn-ghost btn-sm" onclick="AdminMessages.setContactStatus(${m.id}, 'replied')">Marquer comme répondu</button>` : ''}
          <button class="btn btn-ghost btn-sm" style="color:var(--red);" onclick="AdminMessages.deleteContact(${m.id})">Supprimer</button>
        </div>
      </div>
    `).join('') || `<div class="empty-state" style="padding:24px;"><p>Aucun message de contact pour l'instant.</p></div>`;
  }

  async function setContactStatus(id, status) {
    const fd = new FormData();
    fd.append('action', 'set-status'); fd.append('id', id); fd.append('status', status);
    const data = await api('api/contact-messages.php', { method: 'POST', body: fd });
    if (data.ok) loadContactMessages();
  }

  async function deleteContact(id) {
    if (!confirm('Supprimer ce message de contact ?')) return;
    const fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    const data = await api('api/contact-messages.php', { method: 'POST', body: fd });
    if (data.ok) loadContactMessages();
  }

  function showTab(tab) {
    document.getElementById('tabStudents').classList.toggle('active', tab === 'students');
    document.getElementById('tabContact').classList.toggle('active', tab === 'contact');
    document.getElementById('panelStudents').style.display = tab === 'students' ? '' : 'none';
    document.getElementById('panelContact').style.display = tab === 'contact' ? '' : 'none';
    if (tab === 'contact') loadContactMessages();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('composeForm')?.addEventListener('submit', sendMessage);
    loadConversations();
    setInterval(loadConversations, 10000);
    loadContactMessages();
    setInterval(loadContactMessages, 30000);
  });

  window.AdminMessages = { openThread, showTab, setContactStatus, deleteContact };
})();
