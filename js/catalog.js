// ===== Nexas Académie — course catalog search/filter (index.php public grid) =====
(function () {
  const grid = document.getElementById('catalogGrid');
  const toolbar = document.getElementById('catalogToolbar');
  if (!grid || !toolbar) return;

  const isLoggedIn = grid.dataset.loggedIn === '1';

  // Purely presentational per-category visuals (mirrors index.php's PHP-side
  // $categoryMeta — no data behind these numbers, matches the existing design).
  const CATEGORY_META = {
    'Recherche': { tag: 'tag-blue', seed: 'research-desk-book-glasses', duration: '12h 45m', rating: '4.8', count: '128',
      icon: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>' },
    'Accompagnement': { tag: 'tag-green', seed: 'mentor-desk-laptop-books', duration: '8h 30m', rating: '4.9', count: '96',
      icon: '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/>' },
    'Technique': { tag: 'tag-purple', seed: 'tech-network-blue-digital', duration: '14h 20m', rating: '4.7', count: '82',
      icon: '<path d="m8 6-6 6 6 6M16 6l6 6-6 6"/>' },
    'Créatif': { tag: 'tag-blue', seed: 'camera-photography-gear', duration: '6h 15m', rating: '4.6', count: '34',
      icon: '<circle cx="12" cy="12" r="3.5"/><path d="M4 8h2l2-3h8l2 3h2a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/>' },
  };
  const LEVEL_LABELS = { debutant: 'Débutant', intermediaire: 'Intermédiaire', avance: 'Avancé', tous: 'Tous niveaux' };
  function metaFor(category) {
    return CATEGORY_META[category] || { tag: 'tag-blue', seed: 'course-generic-' + encodeURIComponent(category), duration: '10h 00m', rating: '4.5', count: '10',
      icon: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>' };
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }

  function debounce(fn, ms) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
  }

  function renderCards(courses) {
    if (!courses.length) {
      grid.innerHTML = '<div class="catalog-empty">Aucun cours ne correspond à votre recherche. Essayez d\'autres filtres.</div>';
      return;
    }
    grid.innerHTML = courses.map(c => {
      const meta = metaFor(c.category);
      const level = LEVEL_LABELS[c.level] || 'Tous niveaux';
      const link = isLoggedIn ? `course-overview.php?id=${c.id}` : 'register.php';
      return `
      <div class="course-card-v2">
        <div class="course-photo-wrap">
          <img src="https://picsum.photos/seed/${encodeURIComponent(meta.seed)}/500/312" alt="${esc(c.title)}" loading="lazy">
          <div class="course-icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${meta.icon}</svg></div>
          <span class="course-tag ${meta.tag}">${esc(c.category)}</span>
        </div>
        <div class="course-body-v2">
          <h4>${esc(c.title)}</h4>
          <p>${esc(c.short_description || c.description || '')}</p>
          <div class="course-meta-row">
            <span class="m"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>${c.modules_count} modules</span>
            <span class="m"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>${meta.duration}</span>
            <span class="m"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M12 20V4M20 20v-7"/></svg>${level}</span>
          </div>
          <div class="course-rating-row">
            <span class="course-rating"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg>${meta.rating} <span class="cnt">(${meta.count})</span></span>
            <a href="${link}" class="btn-course"><span>Commencer le cours</span> →</a>
          </div>
        </div>
      </div>`;
    }).join('');
  }

  async function loadCourses() {
    const params = new URLSearchParams({
      action: 'list',
      q: document.getElementById('catalogSearch').value.trim(),
      category: document.getElementById('catalogCategory').value,
      level: document.getElementById('catalogLevel').value,
      price: document.getElementById('catalogPrice').value,
      sort: document.getElementById('catalogSort').value,
    });
    try {
      const res = await fetch('api/catalog.php?' + params.toString());
      const data = await res.json();
      if (data.ok) renderCards(data.courses);
    } catch (e) {
      grid.innerHTML = '<div class="catalog-empty">Impossible de charger les cours pour le moment.</div>';
    }
  }

  const debouncedLoad = debounce(loadCourses, 300);

  document.getElementById('catalogSearch').addEventListener('input', debouncedLoad);
  ['catalogCategory', 'catalogLevel', 'catalogPrice', 'catalogSort'].forEach(id => {
    document.getElementById(id).addEventListener('change', loadCourses);
  });
  document.getElementById('catalogReset').addEventListener('click', () => {
    document.getElementById('catalogSearch').value = '';
    document.getElementById('catalogCategory').value = 'all';
    document.getElementById('catalogLevel').value = '';
    document.getElementById('catalogPrice').value = 'all';
    document.getElementById('catalogSort').value = 'recent';
    loadCourses();
  });
})();
