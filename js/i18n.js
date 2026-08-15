// ===== LearnFlow i18n engine =====
// Default language: French. Switch between fr / en / ar (ar = RTL).

(function () {
  const LANG_KEY = 'lf_lang';
  const LABELS = { fr: 'FR', en: 'EN', ar: 'AR' };
  const NAMES = { fr: 'Français', en: 'English', ar: 'العربية' };
  const DIRS = { fr: 'ltr', en: 'ltr', ar: 'rtl' };

  function getDict(lang) {
    return (window.I18N && window.I18N[lang]) || {};
  }

  function applyLanguage(lang) {
    if (!DIRS[lang]) lang = 'fr';
    const dict = getDict(lang);

    document.documentElement.setAttribute('lang', lang);
    document.documentElement.setAttribute('dir', DIRS[lang]);

    document.querySelectorAll('[data-i18n]').forEach(el => {
      const key = el.getAttribute('data-i18n');
      if (dict[key] === undefined) return;
      const tag = el.tagName;
      if (tag === 'TEXTAREA' || tag === 'INPUT') {
        el.value = dict[key];
      } else {
        el.innerHTML = dict[key];
      }
    });

    document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
      const key = el.getAttribute('data-i18n-placeholder');
      if (dict[key] !== undefined) el.setAttribute('placeholder', dict[key]);
    });

    document.querySelectorAll('.lang-label').forEach(el => { el.textContent = LABELS[lang]; });
    document.querySelectorAll('.lang-menu button').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.lang === lang);
    });

    try { localStorage.setItem(LANG_KEY, lang); } catch (e) { /* ignore */ }
    // Also mirror the choice into a cookie so server-rendered pages can
    // resolve database-backed multilingual course/quiz/announcement
    // content (see includes/i18n_content.php) without a page reload —
    // purely additive, the client-side UI dictionary above is unchanged.
    try { document.cookie = 'nexas_lang=' + lang + '; path=/; max-age=31536000; samesite=lax'; } catch (e) { /* ignore */ }
  }

  function currentLang() {
    try {
      const saved = localStorage.getItem(LANG_KEY);
      if (saved && DIRS[saved]) return saved;
    } catch (e) { /* ignore */ }
    return 'fr';
  }

  function setupSwitchers() {
    document.querySelectorAll('.lang-switch').forEach(sw => {
      const btn = sw.querySelector('.lang-btn');
      const menu = sw.querySelector('.lang-menu');
      if (!btn || !menu) return;

      btn.addEventListener('click', e => {
        e.stopPropagation();
        document.querySelectorAll('.lang-switch.open').forEach(o => { if (o !== sw) o.classList.remove('open'); });
        sw.classList.toggle('open');
      });

      menu.querySelectorAll('button[data-lang]').forEach(opt => {
        opt.addEventListener('click', () => {
          applyLanguage(opt.dataset.lang);
          sw.classList.remove('open');
        });
      });
    });

    document.addEventListener('click', () => {
      document.querySelectorAll('.lang-switch.open').forEach(o => o.classList.remove('open'));
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    setupSwitchers();
    applyLanguage(currentLang());
  });
})();
