<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<title>Tarifs — Nexas Académie</title>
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
      </span>
    </a>
    <nav class="nav-links">
      <a href="index.php" data-i18n="nav_home">Accueil</a>
      <a href="index.php#courses" data-i18n="nav_courses">Cours</a>
      <a href="index.php#accompaniment" data-i18n="nav_accompaniment">Accompagnement</a>
      <a href="pricing.php" class="active" data-i18n="nav_pricing">Tarifs</a>
      <a href="about.php" data-i18n="nav_about">À propos</a>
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
      <button class="menu-toggle" aria-label="Menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </div>
</header>

<section class="section" style="padding-top:64px;">
  <div class="container" style="text-align:center;">
    <span class="eyebrow" style="justify-content:center;" data-i18n="pricing_eyebrow">Tarifs</span>
    <h2 style="font-size:36px;" data-i18n="pricing_title">Des tarifs simples et transparents</h2>
    <p style="margin:12px auto 28px; max-width:460px;" data-i18n="pricing_sub">Choisissez la formule adaptée à votre parcours d'apprentissage.</p>
    <div class="toggle-group">
      <button data-mode="monthly" class="active" data-i18n="toggle_monthly">Mensuel</button>
      <button data-mode="yearly" data-i18n="toggle_yearly">Annuel (Économisez 20%)</button>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container grid-3">

    <div class="price-card">
      <h4 style="font-size:15px;" data-i18n="plan1_name">Mode Formation</h4>
      <p style="font-size:12.5px; margin-top:4px;" data-i18n="plan1_sub">Apprenez en autonomie</p>
      <div class="price-amt">
        <span data-monthly="490" data-yearly="390">490</span> <span class="currency">MAD</span><span data-i18n="per_course">/ cours</span>
      </div>
      <ul class="price-list">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan1_feat1">Accès complet au contenu du cours</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan1_feat2">Ressources téléchargeables</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan1_feat3">Quiz &amp; exercices</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan1_feat4">Certificat de réussite</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan1_feat5">Accès à la communauté</span></li>
      </ul>
      <button class="btn btn-ghost btn-block" data-i18n="choose_plan">Choisir ce plan</button>
    </div>

    <div class="price-card featured">
      <span class="most-popular" data-i18n="most_popular">Le plus populaire</span>
      <h4 style="font-size:15px;" data-i18n="plan2_name">Mode Accompagnement</h4>
      <p style="font-size:12.5px; margin-top:4px;" data-i18n="plan2_sub">Apprenez avec le soutien d'un mentor</p>
      <div class="price-amt">
        <span data-monthly="1490" data-yearly="1190">1490</span> <span class="currency">MAD</span><span data-i18n="per_course">/ cours</span>
      </div>
      <ul class="price-list">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan2_feat1">Tout le mode Formation inclus</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan2_feat2">Retours personnalisés sur vos tâches</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan2_feat3">Accompagnement étape par étape</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan2_feat4">Messagerie directe avec le mentor</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan2_feat5">Support prioritaire</span></li>
      </ul>
      <button class="btn btn-gold btn-block" data-i18n="choose_plan">Choisir ce plan</button>
    </div>

    <div class="price-card">
      <h4 style="font-size:15px;" data-i18n="plan3_name">Premium (Accès total)</h4>
      <p style="font-size:12.5px; margin-top:4px;" data-i18n="plan3_sub">Tous les cours + mentorat</p>
      <div class="price-amt">
        <span data-monthly="2990" data-yearly="2390">2990</span> <span class="currency">MAD</span><span data-i18n="per_course">/ cours</span>
      </div>
      <ul class="price-list">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan3_feat1">Tous les cours inclus</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan3_feat2">Mentorat sur tous les cours</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan3_feat3">Sessions en direct &amp; Q&amp;R</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan3_feat4">Certificats pour tous les cours</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg><span data-i18n="plan3_feat5">Accès anticipé aux nouveaux cours</span></li>
      </ul>
      <button class="btn btn-ghost btn-block" data-i18n="choose_plan">Choisir ce plan</button>
    </div>

  </div>
  <p style="text-align:center; font-size:13px; margin-top:30px;" data-i18n="pricing_guarantee">Satisfait ou remboursé sous 7 jours. Annulez à tout moment.</p>
</section>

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
    <div class="footer-bottom">
      <span data-i18n="footer_rights_nexas">© 2026 Nexas Académie. Tous droits réservés.</span>
    </div>
  </div>
</footer>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/translations.js"></script>
<script src="js/i18n.js"></script>
<script src="js/main.js"></script>
</body>
</html>
