// ===== Nexas Académie — Notification bell (topbar) =====
// Expects the topbar markup produced by includes/notif-bell.php:
//   #notifBtn, #notifBadge, #notifPanel, #notifList, #notifMarkAll
(function () {
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }
  function fmtTime(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr.replace(' ', 'T'));
    return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }) + ' à ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  }

  async function load() {
    const btn = document.getElementById('notifBtn');
    if (!btn) return;
    let data;
    try {
      const res = await fetch('api/notifications.php?action=list');
      data = await res.json();
    } catch (e) { return; }
    if (!data.ok) return;

    const badge = document.getElementById('notifBadge');
    if (badge) {
      if (data.unread > 0) { badge.textContent = data.unread > 99 ? '99+' : data.unread; badge.style.display = 'flex'; }
      else { badge.style.display = 'none'; }
    }

    const list = document.getElementById('notifList');
    if (!list) return;
    list.innerHTML = data.notifications.map(n => `
      <a class="notif-item ${n.read_at ? '' : 'unread'}" href="${n.link ? esc(n.link) : '#'}" data-id="${n.id}">
        <span class="txt">${esc(n.text)}</span>
        <span class="time">${fmtTime(n.created_at)}</span>
      </a>
    `).join('') || `<div class="notif-empty">Aucune notification pour l'instant.</div>`;
  }

  function markRead(id) {
    const fd = new FormData();
    fd.append('action', 'mark_read');
    fd.append('id', id);
    fetch('api/notifications.php', { method: 'POST', body: fd });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('notifBtn');
    const panel = document.getElementById('notifPanel');
    const markAllBtn = document.getElementById('notifMarkAll');
    if (!btn || !panel) return;

    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      panel.classList.toggle('open');
      if (panel.classList.contains('open')) load();
    });
    document.addEventListener('click', (e) => {
      if (!panel.contains(e.target) && e.target !== btn) panel.classList.remove('open');
    });
    panel.addEventListener('click', (e) => {
      const item = e.target.closest('.notif-item');
      if (item) markRead(item.dataset.id);
    });
    markAllBtn?.addEventListener('click', async (e) => {
      e.preventDefault();
      const fd = new FormData();
      fd.append('action', 'mark_all_read');
      await fetch('api/notifications.php', { method: 'POST', body: fd });
      await load();
    });

    load();
    setInterval(load, 30000);
  });
})();
