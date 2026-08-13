<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$stmt = db()->query(
    'SELECT id, title, category, description, modules_count FROM courses WHERE status = "published" ORDER BY created_at ASC'
);
$homeCourses = $stmt->fetchAll();
$catalogCategories = db()->query("SELECT DISTINCT category FROM courses WHERE status = 'published' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

// Presentational metadata keyed by category (not stored in DB, purely visual).
$categoryMeta = [
    'Recherche' => ['tag' => 'tag-blue', 'seed' => 'research-desk-book-glasses', 'duration' => '12h 45m', 'level' => 'Intermédiaire', 'rating' => '4.8', 'count' => '128',
        'icon' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>'],
    'Accompagnement' => ['tag' => 'tag-green', 'seed' => 'mentor-desk-laptop-books', 'duration' => '8h 30m', 'level' => 'Tous niveaux', 'rating' => '4.9', 'count' => '96',
        'icon' => '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/>'],
    'Technique' => ['tag' => 'tag-purple', 'seed' => 'tech-network-blue-digital', 'duration' => '14h 20m', 'level' => 'Avancé', 'rating' => '4.7', 'count' => '82',
        'icon' => '<path d="m8 6-6 6 6 6M16 6l6 6-6 6"/>'],
    'Créatif' => ['tag' => 'tag-blue', 'seed' => 'camera-photography-gear', 'duration' => '6h 15m', 'level' => 'Débutant', 'rating' => '4.6', 'count' => '34',
        'icon' => '<circle cx="12" cy="12" r="3.5"/><path d="M4 8h2l2-3h8l2 3h2a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/>'],
];
function categoryFallback(string $cat): array
{
    return ['tag' => 'tag-blue', 'seed' => 'course-generic-' . md5($cat), 'duration' => '10h 00m', 'level' => 'Tous niveaux', 'rating' => '4.5', 'count' => '10',
        'icon' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>'];
}
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Nexas Académie — Votre réussite, notre mission</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="topnav">
  <div class="topnav-inner">
    <a href="index.php" class="brand nexas-brand">
      <span class="nexas-mark">
        <svg viewBox="0 0 48 48">
            <circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/>
            <path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/>
            <path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/>
            <circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/>
            <path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/>
          </svg>
      </span>
      <span class="nexas-word">
        <span class="nexas-name">NEXAS</span>
        <span class="nexas-sub">ACADÉMIE</span>
        <span class="nexas-tagline" data-i18n="brand_tagline">Votre réussite, notre mission</span>
      </span>
    </a>
    <nav class="nav-links">
      <a href="index.php" class="active" data-i18n="nav_home">Accueil</a>
      <a href="#courses" data-i18n="nav_courses">Cours</a>
      <a href="#accompaniment" data-i18n="nav_accompaniment">Accompagnement</a>
      <a href="pricing.php" data-i18n="nav_pricing">Tarifs</a>
      <a href="about.php" data-i18n="nav_about">À propos</a>
      <a href="contact.php" data-i18n="nav_contact">Contact</a>
    </nav>
    <div class="nav-actions">
      <button class="theme-toggle" type="button" aria-label="Toggle theme">
        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8Z"/></svg>
      </button>
      <div class="lang-switch">
        <button class="lang-btn" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18Z"/></svg>
          <span class="lang-label">FR</span>
          <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="lang-menu">
          <button data-lang="fr" class="active">Français</button>
          <button data-lang="en">English</button>
          <button data-lang="ar">العربية</button>
        </div>
      </div>
      <a href="login.php" class="btn btn-ghost btn-sm" data-i18n="nav_login">Connexion</a>
      <a href="register.php" class="btn btn-gold btn-sm" data-i18n="nav_getstarted">Commencer</a>
      <button class="menu-toggle" aria-label="Menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </div>
</header>

<section class="hero">
  <div class="container">
    <div class="hero-grid">
      <div>
        <span class="pill" data-i18n="home_pill">🚀 2 modes. 1 objectif : votre réussite</span>
        <h1><span data-i18n="home_h1_1">Apprenez.</span><br><span class="accent" data-i18n="home_h1_2">Appliquez.</span><br><span data-i18n="home_h1_3">Réussissez.</span></h1>
        <p class="lead" data-i18n="home_lead">Choisissez votre façon d'apprendre : en autonomie avec notre mode Formation, ou avec un accompagnement personnalisé et des retours de mentor en mode Accompagnement.</p>
        <div class="hero-actions">
          <a href="#courses" class="btn btn-gold" data-i18n="home_btn_explore">Explorer les cours →</a>
          <a href="about.php" class="btn btn-ghost" data-i18n="home_btn_how">Comment ça marche</a>
        </div>
      </div>

      <div class="hero-visual">
        <div class="hero-photo-card">
          <img src="https://picsum.photos/seed/nexas-desk-laptop-scene/800/640" alt="Nexas Académie" loading="lazy">
        </div>
        <div class="hero-float hf1">
          <div class="fc-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></div>
          <h4 data-i18n="home_fc1_title">Mode Formation</h4>
          <p data-i18n="home_fc1_desc">Apprenez à votre rythme. Accès à toutes les leçons et ressources.</p>
        </div>
        <div class="hero-float hf2">
          <div class="fc-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
          <h4 data-i18n="home_fc2_title">Mode Accompagnement</h4>
          <p data-i18n="home_fc2_desc">Recevez des retours sur votre travail et progressez avec votre mentor.</p>
        </div>
      </div>
    </div>

    <div class="hero-stats-band">
      <div class="hsb-item">
        <div class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></div>
        <div><div class="num">21</div><div class="lbl" data-i18n="hero_stat1">Modules</div></div>
      </div>
      <div class="hsb-item">
        <div class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7Z"/></svg></div>
        <div><div class="num">50+</div><div class="lbl" data-i18n="hero_stat2">Leçons vidéo</div></div>
      </div>
      <div class="hsb-item">
        <div class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12V8H6a2 2 0 0 1 0-4h12v4"/><path d="M4 6v12a2 2 0 0 0 2 2h14v-4"/><path d="M18 14h.01"/></svg></div>
        <div><div class="num">100+</div><div class="lbl" data-i18n="hero_stat3">Ressources</div></div>
      </div>
      <div class="hsb-item">
        <div class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6"/><circle cx="18" cy="9" r="2.6"/><path d="M15.5 14.2c2.6.3 4.5 2.3 4.5 5.3"/></svg></div>
        <div><div class="num">5K+</div><div class="lbl" data-i18n="hero_stat4">Étudiants</div></div>
      </div>
      <div class="hsb-item">
        <div class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg></div>
        <div><div class="num">4.9/5</div><div class="lbl" data-i18n="hero_stat5">Note</div></div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="accompaniment">
  <div class="container">
    <div class="section-head" style="margin:0 auto 4px; text-align:center;">
      <span class="eyebrow" style="justify-content:center;" data-i18n="home_why_eyebrow">✦ Deux modes, un objectif</span>
      <h2 data-i18n="home_why_title">Deux modes, pensés pour votre façon <span class="accent" style="color:var(--gold);">d'apprendre</span></h2>
    </div>
    <div class="section-divider">
      <span class="dl"></span>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg>
      <span class="dr"></span>
    </div>

    <div class="grid-5">
      <div class="why-card">
        <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
        <h4 data-i18n="why1_title">Cours pratiques</h4>
        <p data-i18n="why1_desc">Chaque leçon se termine par une réalisation concrète, pas juste du visionnage.</p>
        <div class="why-underline"></div>
      </div>
      <div class="why-card">
        <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 21h8M12 16v5"/></svg></div>
        <h4 data-i18n="why2_title">Projets réels</h4>
        <p data-i18n="why2_desc">Un travail digne d'un portfolio, évalué selon de vrais standards clients.</p>
        <div class="why-underline"></div>
      </div>
      <div class="why-card">
        <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4M12 4 7 9M12 4l5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg></div>
        <h4 data-i18n="why3_title">Retours d'experts</h4>
        <p data-i18n="why3_desc">Des mentors examinent vos rendus et vous disent exactement quoi corriger.</p>
        <div class="why-underline"></div>
      </div>
      <div class="why-card">
        <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/></svg></div>
        <h4 data-i18n="why4_title">Certificat</h4>
        <p data-i18n="why4_desc">Terminez un parcours et obtenez un certificat que vous pourrez vraiment valoriser.</p>
        <div class="why-underline"></div>
      </div>
      <div class="why-card">
        <div class="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
        <h4 data-i18n="why5_title">Accès à vie</h4>
        <p data-i18n="why5_desc">Apprenez à votre rythme, à tout moment.</p>
        <div class="why-underline"></div>
      </div>
    </div>

    <div class="why-tagline">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg>
      <span data-i18n="why_tagline_pre">Un seul objectif :</span> <strong data-i18n="why_tagline_bold">votre réussite.</strong>
    </div>
  </div>
</section>

<section class="section" id="courses">
  <div class="container">
    <div class="courses-head-row">
      <div>
        <div class="courses-title-row">
          <div class="badge-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg></div>
          <h2 data-i18n="courses_title">Tous les cours</h2>
          <span class="pill-outline" data-i18n="course1_meta1">21 modules</span>
        </div>
        <p style="max-width:520px; font-size:13.5px;" data-i18n="courses_sub">Explorez notre catalogue de cours conçus pour développer vos compétences et vous accompagner vers la réussite.</p>
      </div>
      <div class="catalog-toolbar" id="catalogToolbar">
        <div class="search-box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input type="text" id="catalogSearch" data-i18n-placeholder="courses_search_ph" placeholder="Rechercher un cours..."></div>
        <select class="filter-select" id="catalogCategory">
          <option value="all" data-i18n="filter_all_categories">Toutes les catégories</option>
          <?php foreach ($catalogCategories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
          <?php endforeach; ?>
        </select>
        <select class="filter-select" id="catalogLevel">
          <option value="" data-i18n="filter_all_levels">Tous niveaux</option>
          <option value="debutant">Débutant</option>
          <option value="intermediaire">Intermédiaire</option>
          <option value="avance">Avancé</option>
        </select>
        <select class="filter-select" id="catalogPrice">
          <option value="all" data-i18n="filter_all_prices">Tous les prix</option>
          <option value="free" data-i18n="filter_free">Gratuit</option>
          <option value="paid" data-i18n="filter_paid">Payant</option>
        </select>
        <select class="filter-select" id="catalogSort">
          <option value="recent" data-i18n="filter_sort_recent">Plus récents</option>
          <option value="title" data-i18n="filter_sort_title">Titre A-Z</option>
          <option value="price_asc" data-i18n="filter_sort_price_asc">Prix croissant</option>
          <option value="price_desc" data-i18n="filter_sort_price_desc">Prix décroissant</option>
        </select>
        <button type="button" class="btn btn-ghost btn-sm" id="catalogReset" data-i18n="filter_reset">Réinitialiser</button>
      </div>
    </div>

    <div class="courses-grid-v2" id="catalogGrid" data-logged-in="<?= current_user() ? '1' : '0' ?>">
      <?php foreach ($homeCourses as $c): $meta = $categoryMeta[$c['category']] ?? categoryFallback($c['category']); ?>
      <div class="course-card-v2">
        <div class="course-photo-wrap">
          <img src="https://picsum.photos/seed/<?= urlencode($meta['seed']) ?>/500/312" alt="<?= htmlspecialchars($c['title']) ?>" loading="lazy">
          <div class="course-icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><?= $meta['icon'] ?></svg></div>
          <span class="course-tag <?= $meta['tag'] ?>"><?= htmlspecialchars($c['category']) ?></span>
        </div>
        <div class="course-body-v2">
          <h4><?= htmlspecialchars($c['title']) ?></h4>
          <p><?= htmlspecialchars($c['description']) ?></p>
          <div class="course-meta-row">
            <span class="m"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg><?= (int) $c['modules_count'] ?> modules</span>
            <span class="m"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg><?= htmlspecialchars($meta['duration']) ?></span>
            <span class="m"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M12 20V4M20 20v-7"/></svg><?= htmlspecialchars($meta['level']) ?></span>
          </div>
          <div class="course-rating-row">
            <span class="course-rating"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg><?= htmlspecialchars($meta['rating']) ?> <span class="cnt">(<?= htmlspecialchars($meta['count']) ?>)</span></span>
            <a href="<?= current_user() ? 'course-overview.php?id=' . (int) $c['id'] : 'register.php' ?>" class="btn-course"><span data-i18n="course_start_btn">Commencer le cours</span> →</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="cta-v2">
      <svg class="cta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
      <h2 data-i18n="home_cta_title">Prêt·e à apprendre une compétence que vous utiliserez <span class="accent">vraiment</span> ?</h2>
      <p data-i18n="home_cta_desc">Commencez gratuitement en mode Formation, ou faites-vous accompagner par un mentor en mode Accompagnement.</p>
      <a href="pricing.php" class="btn btn-gold" data-i18n="cta_pricing_btn">Voir les tarifs →</a>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid footer-v2">
      <div>
        <a href="index.php" class="nexas-brand" style="margin-bottom:14px; display:flex;">
          <span class="nexas-mark">
            <svg viewBox="0 0 48 48">
            <circle cx="24" cy="24" r="22" fill="#0a0d16" stroke="#f2a93b" stroke-width="1.6"/>
            <path d="M24 12 L38 17.5 L24 23 L10 17.5 Z" fill="#f2a93b"/>
            <path d="M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5" stroke="#ffc266" stroke-width="1.4" fill="none" stroke-linecap="round"/>
            <circle cx="38" cy="17.5" r="1.4" fill="#f2a93b"/>
            <path d="M38 17.5 L38 24.2" stroke="#f2a93b" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z" fill="#ffffff" fill-opacity=".92"/>
          </svg>
          </span>
          <span class="nexas-word">
            <span class="nexas-name">NEXAS</span>
            <span class="nexas-sub">ACADÉMIE</span>
            <span class="nexas-tagline" data-i18n="brand_tagline">Votre réussite, notre mission</span>
          </span>
        </a>
        <div class="footer-divider">
          <span class="fl"></span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg>
          <span class="fr"></span>
        </div>
        <p style="font-size:13.5px; max-width:260px;" data-i18n="footer_tagline">Des cours pratiques et accompagnés par un mentor, qui débouchent sur une vraie réalisation pour votre portfolio.</p>
        <div class="footer-social-v2">
          <a href="#"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.4v7A10 10 0 0 0 22 12Z"/></svg></a>
          <a href="#"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.2c2.7 0 3 0 4.1.1 1.1 0 1.7.2 2.1.4.5.2.9.4 1.3.8.4.4.6.8.8 1.3.2.4.4 1 .4 2.1.1 1.1.1 1.4.1 4.1s0 3-.1 4.1c0 1.1-.2 1.7-.4 2.1a3.5 3.5 0 0 1-2.1 2.1c-.4.2-1 .4-2.1.4-1.1.1-1.4.1-4.1.1s-3 0-4.1-.1c-1.1 0-1.7-.2-2.1-.4a3.5 3.5 0 0 1-2.1-2.1c-.2-.4-.4-1-.4-2.1-.1-1.1-.1-1.4-.1-4.1s0-3 .1-4.1c0-1.1.2-1.7.4-2.1.2-.5.4-.9.8-1.3.4-.4.8-.6 1.3-.8.4-.2 1-.4 2.1-.4C9 2.2 9.3 2.2 12 2.2Zm0 1.8c-2.6 0-3 0-4 .1-.9 0-1.4.2-1.7.3-.4.2-.7.3-1 .6-.3.3-.5.6-.6 1-.1.3-.3.8-.3 1.7-.1 1-.1 1.4-.1 4s0 3 .1 4c0 .9.2 1.4.3 1.7.1.4.3.7.6 1 .3.3.6.5 1 .6.3.1.8.3 1.7.3 1 .1 1.4.1 4 .1s3 0 4-.1c.9 0 1.4-.2 1.7-.3.4-.1.7-.3 1-.6.3-.3.5-.6.6-1 .1-.3.3-.8.3-1.7.1-1 .1-1.4.1-4s0-3-.1-4c0-.9-.2-1.4-.3-1.7a2.7 2.7 0 0 0-.6-1 2.7 2.7 0 0 0-1-.6c-.3-.1-.8-.3-1.7-.3-1-.1-1.4-.1-4-.1Zm0 3.3a4.7 4.7 0 1 1 0 9.4 4.7 4.7 0 0 1 0-9.4Zm0 1.8a2.9 2.9 0 1 0 0 5.8 2.9 2.9 0 0 0 0-5.8Zm5-2.1a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0Z"/></svg></a>
          <a href="#"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M22 5.9c-.7.3-1.5.5-2.3.6.8-.5 1.5-1.3 1.8-2.3-.8.5-1.7.8-2.6 1a4.1 4.1 0 0 0-7 3.7A11.6 11.6 0 0 1 3.4 4.6a4.1 4.1 0 0 0 1.3 5.5c-.7 0-1.3-.2-1.9-.5v.1a4.1 4.1 0 0 0 3.3 4 4.2 4.2 0 0 1-1.9.1 4.1 4.1 0 0 0 3.8 2.9A8.3 8.3 0 0 1 2 18.4a11.6 11.6 0 0 0 6.3 1.8c7.5 0 11.7-6.3 11.7-11.7v-.5c.8-.6 1.5-1.3 2-2.1Z"/></svg></a>
        </div>
      </div>

      <div>
        <h5><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg><span data-i18n="footer_platform">Plateforme</span></h5>
        <ul>
          <li><a href="#courses"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 6 6 6-6 6"/></svg><span data-i18n="footer_courses">Cours</span></a></li>
          <li><a href="pricing.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 6 6 6-6 6"/></svg><span data-i18n="footer_pricing">Tarifs</span></a></li>
          <li><a href="dashboard.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 6 6 6-6 6"/></svg><span data-i18n="footer_dashboard">Tableau de bord</span></a></li>
        </ul>
      </div>

      <div>
        <h5><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg><span data-i18n="footer_company">Entreprise</span></h5>
        <ul>
          <li><a href="about.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 6 6 6-6 6"/></svg><span data-i18n="footer_about">À propos</span></a></li>
          <li><a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 6 6 6-6 6"/></svg><span data-i18n="footer_blog">Blog</span></a></li>
          <li><a href="contact.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 6 6 6-6 6"/></svg><span data-i18n="footer_contact">Contact</span></a></li>
        </ul>
      </div>

      <div>
        <h5><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 3.1 6.3 6.9 1-5 4.9L18.2 21 12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1Z"/></svg><span data-i18n="footer_getintouch">Nous contacter</span></h5>
        <div class="contact-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>hello@learnflow.com</div>
        <div class="contact-item" style="margin-top:12px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .3 2 .6 3a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c1 .3 2 .5 3 .6a2 2 0 0 1 1.7 2Z"/></svg>+212 6 00 00 00 00</div>
        <div class="contact-item" style="margin-top:12px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>Rabat, Maroc</div>
      </div>
    </div>
    <div class="footer-bottom">
      <span data-i18n="footer_rights_nexas">© 2026 Nexas Académie. Tous droits réservés.</span>
      <a href="admin.php" style="font-size:12px; color:var(--text-low);">Espace administrateur</a>
    </div>
  </div>
</footer>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
<script src="js/catalog.js"></script>
</body>
</html>
