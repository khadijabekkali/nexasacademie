<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>À propos — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .about-hero{display:grid; grid-template-columns:1fr 1fr; gap:48px; align-items:center; padding:56px 0;}
  .about-photo{aspect-ratio:4/3; border-radius:18px; background:linear-gradient(135deg, rgba(242,169,59,.2), var(--ink-700)); border:1px solid var(--line);}
  .stat-band{display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin:52px 0;}
  .stat-band .item{text-align:center;}
  .stat-band .num{font-family:var(--font-display); font-size:30px; font-weight:700; color:var(--gold);}
  .approach-row{display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-top:20px;}
  @media (max-width: 980px){ .about-hero{grid-template-columns:1fr;} .stat-band{grid-template-columns:repeat(2,1fr);} .approach-row{grid-template-columns:repeat(2,1fr);} }
</style>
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
      </span>
    </a>
    <nav class="nav-links">
      <a href="index.php" data-i18n="nav_home">Accueil</a>
      <a href="index.php#courses" data-i18n="nav_courses">Cours</a>
      <a href="index.php#accompaniment" data-i18n="nav_accompaniment">Accompagnement</a>
      <a href="pricing.php" data-i18n="nav_pricing">Tarifs</a>
      <a href="about.php" class="active" data-i18n="nav_about">À propos</a>
      <a href="#" data-i18n="nav_blog">Blog</a>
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
      <button class="menu-toggle" aria-label="Menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
    </div>
  </div>
</header>

<div class="container">
  <div class="about-hero">
    <div>
      <span class="eyebrow" data-i18n="about_eyebrow">À propos de Nexas Académie</span>
      <h2 style="font-size:32px;" data-i18n="about_title">Nexas Académie a été créée pour aider les apprenants à ne pas seulement regarder, mais à réellement pratiquer et obtenir des résultats concrets.</h2>
    </div>
    <img class="about-photo ph-cover" src="https://picsum.photos/seed/nexas-team-researchers/700/525" alt="L'équipe Nexas Académie" loading="lazy">
  </div>

  <div class="grid-3">
    <div class="card card-pad">
      <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/></svg></div>
      <h4 style="font-size:15.5px; margin-bottom:6px;" data-i18n="mission_title">Notre mission</h4>
      <p style="font-size:13.5px;" data-i18n="mission_desc">Rendre l'éducation de qualité pratique, accessible et orientée résultats.</p>
    </div>
    <div class="card card-pad">
      <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></div>
      <h4 style="font-size:15.5px; margin-bottom:6px;" data-i18n="vision_title">Notre vision</h4>
      <p style="font-size:13.5px;" data-i18n="vision_desc">Donner à plus d'1 million d'apprenants les moyens de développer des compétences et un impact réel.</p>
    </div>
    <div class="card card-pad">
      <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg></div>
      <h4 style="font-size:15.5px; margin-bottom:6px;" data-i18n="values_title">Nos valeurs</h4>
      <p style="font-size:13.5px;" data-i18n="values_desc">Pragmatisme, intégrité, soutien et amélioration continue.</p>
    </div>
  </div>

  <div class="stat-band">
    <div class="item"><div class="num">1 000+</div><div class="text-low" style="font-size:12.5px;" data-i18n="stat_students">Étudiants</div></div>
    <div class="item"><div class="num">25+</div><div class="text-low" style="font-size:12.5px;" data-i18n="stat_courses">Cours</div></div>
    <div class="item"><div class="num">50+</div><div class="text-low" style="font-size:12.5px;" data-i18n="stat_projects">Projets évalués</div></div>
    <div class="item"><div class="num">4,8/5</div><div class="text-low" style="font-size:12.5px;" data-i18n="stat_rating">Note moyenne</div></div>
  </div>

  <div class="section" style="padding-top:0;">
    <span class="eyebrow" data-i18n="approach_eyebrow">Notre approche</span>
    <div class="approach-row">
      <div class="card card-pad">
        <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></div>
        <h4 style="font-size:14px; margin-bottom:6px;" data-i18n="app1_title">Apprendre</h4>
        <p style="font-size:13px;" data-i18n="app1_desc">Suivez des leçons claires et pratiques.</p>
      </div>
      <div class="card card-pad">
        <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m4 17 6-6-6-6M12 19h8"/></svg></div>
        <h4 style="font-size:14px; margin-bottom:6px;" data-i18n="app2_title">Appliquer</h4>
        <p style="font-size:13px;" data-i18n="app2_desc">Travaillez sur de vrais projets et tâches.</p>
      </div>
      <div class="card card-pad">
        <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></div>
        <h4 style="font-size:14px; margin-bottom:6px;" data-i18n="app3_title">Recevoir des retours</h4>
        <p style="font-size:13px;" data-i18n="app3_desc">Obtenez des retours personnalisés.</p>
      </div>
      <div class="card card-pad">
        <div class="icon-tile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg></div>
        <h4 style="font-size:14px; margin-bottom:6px;" data-i18n="app4_title">Progresser</h4>
        <p style="font-size:13px;" data-i18n="app4_desc">Améliorez-vous et débloquez de nouveaux niveaux.</p>
      </div>
    </div>
  </div>

  <div class="section" style="padding-top:0;">
    <div class="section-head" style="text-align:center; margin:0 auto 30px;">
      <span class="eyebrow" style="justify-content:center;" data-i18n="about_testi_eyebrow">Paroles de la communauté</span>
      <h2 style="font-size:28px;" data-i18n="about_testi_title">De vrais retours de vrais apprenants</h2>
    </div>
    <div class="swiper testi-swiper">
      <div class="swiper-wrapper">
        <div class="swiper-slide"><div class="testi-card"><div class="testi-stars">★★★★★</div><p class="testi-quote" data-i18n="at1_quote">« La mission se ressent dans chaque leçon — rien ne semble être du remplissage. »</p><div class="testi-person"><div class="avatar"><img class="avatar-photo" src="https://picsum.photos/seed/rania-portrait/80/80" alt="Rania N." loading="lazy"></div><div><h5>Rania N.</h5><span data-i18n="at1_role">Étudiante en Accompagnement</span></div></div></div></div>
        <div class="swiper-slide"><div class="testi-card"><div class="testi-stars">★★★★★</div><p class="testi-quote" data-i18n="at2_quote">« Les mentors examinent vraiment votre travail comme le ferait un développeur senior. »</p><div class="testi-person"><div class="avatar"><img class="avatar-photo" src="https://picsum.photos/seed/omar-portrait/80/80" alt="Omar B." loading="lazy"></div><div><h5>Omar B.</h5><span data-i18n="at2_role">Étudiant en Formation</span></div></div></div></div>
        <div class="swiper-slide"><div class="testi-card"><div class="testi-stars">★★★★★</div><p class="testi-quote" data-i18n="at3_quote">« Je suis passée de l'enfer des tutoriels à un portfolio dont je suis fière. »</p><div class="testi-person"><div class="avatar"><img class="avatar-photo" src="https://picsum.photos/seed/lina-portrait/80/80" alt="Lina F." loading="lazy"></div><div><h5>Lina F.</h5><span data-i18n="at3_role">Étudiante Premium</span></div></div></div></div>
      </div>
      <div class="swiper-pagination mt-24" style="position:relative;"></div>
    </div>
  </div>
</div>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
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
      </span>
    </a>
        <p style="margin-top:14px; font-size:13.5px; max-width:260px;" data-i18n="footer_tagline">Des cours pratiques et accompagnés par un mentor, qui débouchent sur une vraie réalisation pour votre portfolio.</p>
      </div>
      <div><h5 data-i18n="footer_platform">Plateforme</h5><ul><li><a href="index.php#courses" data-i18n="footer_courses">Cours</a></li><li><a href="pricing.php" data-i18n="footer_pricing">Tarifs</a></li><li><a href="dashboard.php" data-i18n="footer_dashboard">Tableau de bord</a></li></ul></div>
      <div><h5 data-i18n="footer_company">Entreprise</h5><ul><li><a href="about.php" data-i18n="footer_about">À propos</a></li><li><a href="#" data-i18n="footer_blog">Blog</a></li><li><a href="contact.php" data-i18n="footer_contact">Contact</a></li></ul></div>
      <div><h5 data-i18n="footer_getintouch">Nous contacter</h5><ul><li><a href="mailto:hello@learnflow.com">hello@learnflow.com</a></li><li>Rabat, Maroc</li></ul></div>
    </div>
    <div class="footer-bottom"><span data-i18n="footer_rights_nexas">© 2026 Nexas Académie. Tous droits réservés.</span></div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
</body>
</html>
