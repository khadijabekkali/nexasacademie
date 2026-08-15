// ===== Nexas Académie — reusable multilingual-content editor =====
// One generic modal driven by api/translations.php, used for courses,
// lessons, and quizzes from admin-course-builder.js. Field labels/
// widget type (input vs textarea) are inferred from the field name so
// this stays a single component instead of one per entity type.
(function () {
  const LANGS = { en: 'English', fr: 'Français', ar: 'العربية' };
  const FIELD_LABELS = {
    title: 'Titre', short_description: 'Description courte', full_description: 'Description complète',
    objectives: 'Objectifs pédagogiques', requirements: 'Prérequis', learn_outcomes: 'Ce que les étudiants vont apprendre',
    content: 'Contenu', description: 'Description', question_text: 'Énoncé de la question', option_text: 'Texte de l\'option',
    body: 'Message',
  };
  const LONG_FIELDS = ['short_description', 'full_description', 'objectives', 'requirements', 'learn_outcomes', 'content', 'description', 'question_text', 'body'];

  let currentEntity = null;
  let currentEntityId = null;
  let currentFields = [];
  let currentLang = 'en';
  let currentData = {};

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

  async function open(entity, entityId, label) {
    currentEntity = entity;
    currentEntityId = entityId;
    document.getElementById('translationsModalTitle').textContent = 'Traductions — ' + label;
    const data = await api(`api/translations.php?action=list&entity=${entity}&entity_id=${entityId}`);
    if (!data.ok) { alert(data.error || 'Erreur'); return; }
    currentFields = data.fields;
    currentData = data.translations;
    renderStatusRow(data.status);
    setLang('en');
    document.getElementById('translationsModal').classList.add('open');
  }

  function close() {
    document.getElementById('translationsModal').classList.remove('open');
  }

  function renderStatusRow(status) {
    const el = document.getElementById('translationsStatusRow');
    el.innerHTML = Object.keys(LANGS).map(code => `
      <button type="button" class="verify-tab ${code === currentLang ? 'active' : ''}" data-lang-tab="${code}" onclick="NexasTranslations.setLang('${code}')">
        ${LANGS[code]} ${status[code] ? '✓' : '✗'}
      </button>
    `).join('');
  }

  function setLang(lang) {
    currentLang = lang;
    document.querySelectorAll('#translationsStatusRow [data-lang-tab]').forEach(b => {
      b.classList.toggle('active', b.dataset.langTab === lang);
    });
    const row = currentData[lang] || {};
    const form = document.getElementById('translationsForm');
    form.innerHTML = currentFields.map(f => {
      const label = FIELD_LABELS[f] || f;
      const value = esc(row[f] || '');
      return LONG_FIELDS.includes(f)
        ? `<div class="field"><label>${label}</label><textarea name="${f}" rows="3">${value}</textarea></div>`
        : `<div class="field"><label>${label}</label><input type="text" name="${f}" value="${value}"></div>`;
    }).join('') + `
      <p class="text-low mt-8" style="font-size:11.5px;">Laissez vide pour utiliser automatiquement l'anglais, puis le contenu par défaut du cours.</p>
      <button type="submit" class="btn btn-gold btn-sm mt-8">Enregistrer (${LANGS[lang]})</button>
    `;
  }

  async function save(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('action', 'save');
    fd.append('entity', currentEntity);
    fd.append('entity_id', currentEntityId);
    fd.append('language_code', currentLang);
    const data = await api('api/translations.php', { method: 'POST', body: fd });
    if (data.ok) {
      const t = document.getElementById('adminToast');
      if (t) { t.querySelector('span').textContent = 'Traduction enregistrée ✓'; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 2600); }
      // Refresh status + current tab's saved values.
      const refreshed = await api(`api/translations.php?action=list&entity=${currentEntity}&entity_id=${currentEntityId}`);
      if (refreshed.ok) { currentData = refreshed.translations; renderStatusRow(refreshed.status); setLang(currentLang); }
    } else {
      alert(data.error || 'Erreur');
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('translationsForm')?.addEventListener('submit', save);
  });

  window.NexasTranslations = { open, close, setLang };
})();
