// ===== CSRF: attach the per-session token to every non-GET fetch() =====
// Runs immediately (not on DOMContentLoaded) so it patches window.fetch
// before any page-specific script — loaded after main.js on every page —
// makes its first request.
(function () {
  const meta = document.querySelector('meta[name="csrf-token"]');
  const token = meta ? meta.getAttribute('content') : '';
  if (!token || !window.fetch) return;
  const originalFetch = window.fetch;
  window.fetch = function (input, init) {
    init = init || {};
    const method = (init.method || 'GET').toUpperCase();
    if (method !== 'GET' && method !== 'HEAD') {
      const headers = new Headers(init.headers || {});
      if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', token);
      init = Object.assign({}, init, { headers });
    }
    return originalFetch(input, init);
  };
})();

// ===== Mobile sidebar / nav toggle =====
document.addEventListener('DOMContentLoaded', () => {
  // ===== Move language switcher into the hamburger menu on mobile =====
  const langSwitch = document.querySelector('.nav-actions .lang-switch');
  const navLinksEl = document.querySelector('.nav-links');
  if (langSwitch && navLinksEl) {
    const langSwitchOriginalNext = langSwitch.nextElementSibling;
    const langSwitchOriginalParent = langSwitch.parentElement;
    const mobileQuery = window.matchMedia('(max-width: 860px)');

    function placeLangSwitch(isMobile) {
      if (isMobile) {
        if (langSwitch.parentElement !== navLinksEl) {
          navLinksEl.appendChild(langSwitch);
        }
      } else {
        if (langSwitch.parentElement !== langSwitchOriginalParent) {
          langSwitchOriginalParent.insertBefore(langSwitch, langSwitchOriginalNext);
        }
      }
    }
    placeLangSwitch(mobileQuery.matches);
    mobileQuery.addEventListener('change', e => placeLangSwitch(e.matches));
  }

  const toggle = document.querySelector('.menu-toggle');
  const sidebar = document.querySelector('.sidebar');
  const navLinks = document.querySelector('.nav-links');

  if (toggle) {
    toggle.addEventListener('click', () => {
      if (sidebar) sidebar.classList.toggle('open');
      if (navLinks) navLinks.classList.toggle('open');
    });
  }

  // Close mobile sidebar when a link is clicked
  document.querySelectorAll('.sidebar a').forEach(a => {
    a.addEventListener('click', () => sidebar && sidebar.classList.remove('open'));
  });

  // ===== Progress rings =====
  document.querySelectorAll('.ring-wrap, .mini-ring-wrap').forEach(ring => {
    const pct = parseFloat(ring.dataset.pct || '0');
    const circle = ring.querySelector('.ring-val');
    if (!circle) return;
    const radius = circle.r.baseVal.value;
    const circumference = 2 * Math.PI * radius;
    circle.style.strokeDasharray = `${circumference}`;
    circle.style.strokeDashoffset = `${circumference}`;
    requestAnimationFrame(() => {
      const offset = circumference - (pct / 100) * circumference;
      circle.style.strokeDashoffset = offset;
    });
  });

  // ===== Pricing monthly/yearly toggle =====
  const priceToggle = document.querySelector('.toggle-group');
  if (priceToggle) {
    const buttons = priceToggle.querySelectorAll('button');
    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        buttons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const mode = btn.dataset.mode;
        document.querySelectorAll('[data-monthly]').forEach(el => {
          el.textContent = mode === 'yearly' ? el.dataset.yearly : el.dataset.monthly;
        });
      });
    });
  }

  // ===== Dropzone (task submission page) =====
  const dropzone = document.querySelector('.dropzone');
  if (dropzone) {
    const fileInput = dropzone.querySelector('input[type="file"]');
    const label = dropzone.querySelector('.dz-label');
    ['dragover', 'dragenter'].forEach(evt =>
      dropzone.addEventListener(evt, e => { e.preventDefault(); dropzone.style.borderColor = 'var(--gold)'; })
    );
    ['dragleave', 'drop'].forEach(evt =>
      dropzone.addEventListener(evt, e => { e.preventDefault(); dropzone.style.borderColor = ''; })
    );
    dropzone.addEventListener('drop', e => {
      const files = e.dataTransfer.files;
      if (files.length && label) label.textContent = `${files[0].name} ready to upload`;
    });
    dropzone.addEventListener('click', () => fileInput && fileInput.click());
    if (fileInput) {
      fileInput.addEventListener('change', () => {
        if (fileInput.files.length && label) label.textContent = `${fileInput.files[0].name} ready to upload`;
      });
    }
  }

  // ===== Radio-style review options (mentor review page) =====
  document.querySelectorAll('.review-option').forEach(opt => {
    opt.addEventListener('click', () => {
      document.querySelectorAll('.review-option').forEach(o => o.classList.remove('checked'));
      opt.classList.add('checked');
      const input = opt.querySelector('input[type="radio"]');
      if (input) input.checked = true;
    });
  });

  // ===== Contact / generic form submit feedback =====
  document.querySelectorAll('form[data-demo-form]').forEach(form => {
    form.addEventListener('submit', e => {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      if (!btn) return;
      const original = btn.textContent;
      btn.textContent = 'Sent ✓';
      btn.disabled = true;
      setTimeout(() => { btn.textContent = original; btn.disabled = false; form.reset(); }, 2200);
    });
  });

  // ===== Swiper: testimonials =====
  if (document.querySelector('.testi-swiper') && window.Swiper) {
    new Swiper('.testi-swiper', {
      slidesPerView: 1.05,
      spaceBetween: 20,
      breakpoints: {
        700: { slidesPerView: 2, spaceBetween: 22 },
        1080: { slidesPerView: 3, spaceBetween: 24 }
      },
      pagination: { el: '.testi-swiper .swiper-pagination', clickable: true },
      autoplay: { delay: 4500, disableOnInteraction: false }
    });
  }

  // ===== Swiper: course carousel =====
  if (document.querySelector('.course-swiper') && window.Swiper) {
    new Swiper('.course-swiper', {
      slidesPerView: 1.2,
      spaceBetween: 18,
      breakpoints: {
        640: { slidesPerView: 2.2 },
        980: { slidesPerView: 3.2 },
        1280: { slidesPerView: 4 }
      },
      navigation: {
        nextEl: '.course-swiper .swiper-button-next',
        prevEl: '.course-swiper .swiper-button-prev'
      }
    });
  }

  // ===== Swiper: avatar/logo strip (trust row) =====
  if (document.querySelector('.trust-swiper') && window.Swiper) {
    new Swiper('.trust-swiper', {
      slidesPerView: 4,
      spaceBetween: 16,
      loop: true,
      allowTouchMove: false,
      autoplay: { delay: 0, disableOnInteraction: false },
      speed: 4000,
      breakpoints: { 700: { slidesPerView: 6 } }
    });
  }

  // ===== 3D tilt on cards (desktop fine-pointer devices only) =====
  if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    const tiltSelector = '.card, .price-card, .testi-card, .course-card, .co-stat-card, .res-card, .why-card, .course-card-v2, .cc-card, .dash-stat-card, .co-stat-v2, .co-module-list-card, .co-progress-card, .admin-stat-card, .admin-table-card, .verify-card, .co-resource-card, .auth-quote';
    document.querySelectorAll(tiltSelector).forEach(el => {
      el.classList.add('tilt-3d');
      el.addEventListener('mousemove', e => {
        const r = el.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width;
        const py = (e.clientY - r.top) / r.height;
        const rx = (0.5 - py) * 7;
        const ry = (px - 0.5) * 7;
        el.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) scale3d(1.015,1.015,1.015)`;
      });
      el.addEventListener('mouseleave', () => {
        el.style.transform = 'perspective(900px) rotateX(0deg) rotateY(0deg) scale3d(1,1,1)';
      });
    });
  }

  // ===== WhatsApp floating button (auto-injected on every page) =====
  const WA_TOOLTIP_TEXT = {
    fr: 'Discutez avec nous sur WhatsApp',
    en: 'Chat with us on WhatsApp',
    ar: 'تحدث معنا عبر واتساب'
  };
  function currentSiteLang() {
    try {
      const saved = localStorage.getItem('lf_lang');
      if (saved && WA_TOOLTIP_TEXT[saved]) return saved;
    } catch (e) { /* ignore */ }
    return 'fr';
  }

  const waLink = document.createElement('a');
  waLink.className = 'whatsapp-float';
  waLink.href = 'https://wa.me/212605475270';
  waLink.target = '_blank';
  waLink.rel = 'noopener noreferrer';
  waLink.setAttribute('aria-label', 'Chat with us on WhatsApp');
  waLink.innerHTML = `
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M17.6 6.32A7.85 7.85 0 0 0 12.05 4a7.94 7.94 0 0 0-6.9 11.86L4 20l4.24-1.11a7.93 7.93 0 0 0 3.8.97h0a7.94 7.94 0 0 0 5.56-13.54zM12.05 18.4a6.56 6.56 0 0 1-3.35-.92l-.24-.14-2.5.66.67-2.44-.16-.25a6.6 6.6 0 1 1 12.28-3.46 6.56 6.56 0 0 1-6.7 6.55zm3.6-4.93c-.2-.1-1.17-.58-1.35-.64s-.31-.1-.44.1-.5.64-.61.77-.23.14-.42.05a5.4 5.4 0 0 1-1.59-.98 5.95 5.95 0 0 1-1.1-1.37c-.11-.2 0-.3.09-.4s.2-.23.3-.35a1.36 1.36 0 0 0 .2-.33.37.37 0 0 0 0-.35c-.05-.1-.44-1.06-.6-1.45s-.32-.33-.44-.33h-.38a.72.72 0 0 0-.53.25 2.2 2.2 0 0 0-.69 1.64 3.84 3.84 0 0 0 .8 2 8.8 8.8 0 0 0 3.36 3 8.5 8.5 0 0 0 1.12.41 2.7 2.7 0 0 0 1.24.08 2 2 0 0 0 1.33-.94 1.66 1.66 0 0 0 .12-.94c-.05-.09-.18-.14-.38-.24z"/>
    </svg>
    <span class="whatsapp-tooltip">${WA_TOOLTIP_TEXT[currentSiteLang()]}</span>
  `;
  document.body.appendChild(waLink);

  // Keep the tooltip text in sync if the user switches language while on the page
  document.querySelectorAll('.lang-menu button[data-lang]').forEach(btn => {
    btn.addEventListener('click', () => {
      const tooltip = waLink.querySelector('.whatsapp-tooltip');
      if (tooltip) tooltip.textContent = WA_TOOLTIP_TEXT[btn.dataset.lang] || WA_TOOLTIP_TEXT.fr;
    });
  });

  // ===== Scroll-to-top button (auto-injected on every page) =====
  const scrollBtn = document.createElement('button');
  scrollBtn.className = 'scroll-top-btn';
  scrollBtn.type = 'button';
  scrollBtn.setAttribute('aria-label', 'Retour en haut');
  scrollBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
  document.body.appendChild(scrollBtn);

  let scrollTicking = false;
  function updateScrollBtn() {
    scrollBtn.classList.toggle('visible', window.scrollY > 420);
    scrollTicking = false;
  }
  window.addEventListener('scroll', () => {
    if (!scrollTicking) {
      requestAnimationFrame(updateScrollBtn);
      scrollTicking = true;
    }
  }, { passive: true });
  updateScrollBtn();

  scrollBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // ===== Hero scroll-down indicator (bouncing arrow, smooth-scrolls to next section) =====
  const hero = document.querySelector('.hero');
  if (hero && !hero.querySelector('.scroll-down-indicator')) {
    const indicator = document.createElement('div');
    indicator.className = 'scroll-down-indicator';
    indicator.innerHTML = `
      <span class="sdi-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg></span>
    `;
    hero.querySelector('.container')?.appendChild(indicator);
    indicator.addEventListener('click', () => {
      const next = hero.nextElementSibling;
      if (next) next.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  // ===== Smooth-scroll for in-page anchor links (#courses, #accompaniment, etc.) =====
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    const targetId = a.getAttribute('href');
    if (!targetId || targetId === '#') return;
    a.addEventListener('click', e => {
      const target = document.querySelector(targetId);
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // ===== Scroll-reveal animations =====
  const revealSelector = '.card, .price-card, .testi-card, .course-card, .co-stat-card, .res-card, .module-row, .float-card, .stat-band .item, .approach-row .card';
  const revealTargets = document.querySelectorAll(revealSelector);
  if (revealTargets.length && 'IntersectionObserver' in window) {
    revealTargets.forEach((el, i) => {
      el.classList.add('reveal');
      el.style.transitionDelay = Math.min((i % 8) * 55, 380) + 'ms';
    });
    const io = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealTargets.forEach(el => io.observe(el));
  } else {
    revealTargets.forEach(el => el.classList.add('in-view'));
  }
});
