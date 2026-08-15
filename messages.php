<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$activeNav = 'messages';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Messages — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .msg-shell{display:flex; flex-direction:column; border:1px solid var(--line); border-radius:14px; overflow:hidden; height:calc(100vh - 170px); min-height:480px; max-width:760px;}
  .msg-pane-head{padding:14px 20px; border-bottom:1px solid var(--line); font-weight:600; font-size:14.5px;}
  .msg-thread{flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:12px;}
  .msg-bubble{max-width:75%; padding:10px 14px; border-radius:14px; font-size:13.5px; line-height:1.5;}
  .msg-bubble.me{align-self:flex-end; background:var(--gold); color:var(--gold-ink);}
  .msg-bubble.them{align-self:flex-start; background:var(--ink-800); border:1px solid var(--line);}
  .msg-bubble .ctx{font-size:11px; opacity:.75; margin-bottom:3px;}
  .msg-bubble .time{font-size:10.5px; opacity:.65; margin-top:4px; display:block;}
  .msg-compose{border-top:1px solid var(--line); padding:14px 16px; display:flex; gap:10px;}
  .msg-compose textarea{flex:1; resize:none; border-radius:10px; border:1px solid var(--line); background:var(--ink-800); color:var(--text-hi); padding:10px 12px; font-size:13.5px;}
</style>
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar"><h2 style="font-size:18px; margin:0;">Messages</h2><div class="flex items-center gap-16"><?php include __DIR__ . '/includes/notif-bell.php'; ?><div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div></div></div>

    <div class="app-body">
      <p style="font-size:13px; margin-bottom:16px;" class="text-low">Discutez directement avec l'Admin / Mentor de la plateforme — pour toute question sur un cours ou une leçon.</p>
      <div class="msg-shell">
        <div class="msg-pane-head">Admin / Mentor</div>
        <div class="msg-thread" id="msgThread"></div>
        <form class="msg-compose" id="composeForm">
          <textarea id="composeBody" rows="1" placeholder="Écrire un message..." required></textarea>
          <button type="submit" class="btn btn-gold btn-sm">Envoyer</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<script>
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])); }
function fmtTime(dateStr) {
  const d = new Date(dateStr.replace(' ', 'T'));
  return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }) + ' à ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}
async function loadThread() {
  const res = await fetch('api/messages.php?action=thread');
  const data = await res.json();
  const thread = document.getElementById('msgThread');
  if (!data.ok) return;
  thread.innerHTML = data.messages.map(m => `
    <div class="msg-bubble ${m.sender_id != m.recipient_id && m.recipient_id ? '' : ''} ${m.recipient_id && m.body ? '' : ''} ${m.sender_id === <?= (int) $currentUser['id'] ?> ? 'me' : 'them'}">
      ${m.course_title ? `<div class="ctx">📘 ${esc(m.course_title)}${m.lesson_title ? ' — ' + esc(m.lesson_title) : ''}</div>` : ''}
      ${esc(m.body)}
      <span class="time">${fmtTime(m.created_at)}</span>
    </div>
  `).join('') || `<div class="empty-state"><p>Aucun message pour l'instant. Posez votre première question !</p></div>`;
  thread.scrollTop = thread.scrollHeight;
}
document.getElementById('composeForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const textarea = document.getElementById('composeBody');
  const body = textarea.value.trim();
  if (!body) return;
  const fd = new FormData();
  fd.append('action', 'send');
  fd.append('body', body);
  const res = await fetch('api/messages.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.ok) { textarea.value = ''; await loadThread(); }
});
loadThread();
setInterval(loadThread, 10000);
</script>
</body>
</html>
