/* ==========================================================================
   Savourly — Minimal Public Landing Page Script
   Recipes & API browser now live strictly inside the logged-in User Portal.
   ========================================================================== */

window.SavourlyToast = function (message) {
  let toast = document.getElementById('savourly-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'savourly-toast';
    toast.className = 'toast';
    toast.innerHTML = '<span class="toast-dot"></span><span class="toast-text"></span>';
    document.body.appendChild(toast);
  }
  toast.querySelector('.toast-text').textContent = message;
  toast.classList.add('show');
  clearTimeout(window.__savourlyToastTimer);
  window.__savourlyToastTimer = setTimeout(() => toast.classList.remove('show'), 3000);
};

window.SavourlyStore = {
  getFavs() {
    try {
      return JSON.parse(localStorage.getItem('savourly_favs') || '["authentic-karachi-biryani","mutton-karahi-karachi-style"]');
    } catch {
      return ['chicken-biryani'];
    }
  },
  toggleFav(id) {
    const favs = this.getFavs();
    const exists = favs.includes(id);
    const updated = exists ? favs.filter((f) => f !== id) : [...favs, id];
    localStorage.setItem('savourly_favs', JSON.stringify(updated));
    return !exists;
  },
  getSession() {
    try {
      return JSON.parse(localStorage.getItem('savourly_session') || 'null');
    } catch {
      return null;
    }
  },
  setSession(user) {
    localStorage.setItem('savourly_session', JSON.stringify(user));
  },
  clearSession() {
    localStorage.removeItem('savourly_session');
  },
  isPremium() {
    const s = this.getSession();
    return Boolean(s && (s.plan === 'premium' || s.role === 'admin'));
  },
};

document.addEventListener('DOMContentLoaded', () => {
  const data = window.SAVOURLY_DATA;
  if (window.SavourlyI18n) window.SavourlyI18n.init();
  if (window.SavourlyChatbot) window.SavourlyChatbot.init();

  const header = document.querySelector('.site-header');
  if (header) {
    window.addEventListener('scroll', () => header.classList.toggle('scrolled', window.scrollY > 18));
  }

  // Mobile drawer
  const mobileBtn = document.getElementById('mobile-menu-btn');
  const mobileDrawer = document.getElementById('mobile-drawer');
  const mobileClose = document.getElementById('mobile-drawer-close');
  if (mobileBtn && mobileDrawer) {
    mobileBtn.addEventListener('click', () => mobileDrawer.classList.add('open'));
    mobileClose?.addEventListener('click', () => mobileDrawer.classList.remove('open'));
    mobileDrawer.addEventListener('click', (e) => {
      if (e.target === mobileDrawer) mobileDrawer.classList.remove('open');
    });
    mobileDrawer.querySelectorAll('a').forEach((a) =>
      a.addEventListener('click', () => mobileDrawer.classList.remove('open'))
    );
  }

  // Switch top-right button when logged in
  const loginTab = document.getElementById('nav-login-label');
  const loginLink = document.getElementById('nav-login-link');
  const session = window.SavourlyStore.getSession();
  if (session && loginTab && loginLink) {
    loginTab.textContent = session.role === 'admin' ? 'Admin Panel' : 'Recipes Dashboard';
    loginLink.href = session.role === 'admin' ? 'admin/dashboard.html' : 'user/dashboard.html';
  }

  // Hero dish switcher
  const heroDishes = data.recipes.filter((r) => r.featuredHero);
  const heroTitle = document.getElementById('hero-title');
  const heroDesc = document.getElementById('hero-desc');
  const heroCal = document.getElementById('hero-cal');
  const heroTime = document.getElementById('hero-time');
  const heroProtein = document.getElementById('hero-protein');
  const heroImg = document.getElementById('hero-plate-img');
  const heroTag = document.getElementById('hero-plate-tag');
  const heroSwitcher = document.getElementById('hero-dish-switcher');

  const renderHeroDish = (dish) => {
    if (!heroTitle || !dish) return;
    const isUr = window.SavourlyI18n.current() === 'ur';
    heroTitle.textContent = isUr ? dish.titleUr : dish.title;
    heroDesc.textContent = isUr ? dish.excerptUr : dish.excerpt;
    heroCal.textContent = dish.calories;
    heroTime.textContent = dish.prepTime;
    heroProtein.textContent = dish.protein;
    heroTag.textContent = dish.heroLabel;
    heroImg.style.opacity = '0.35';
    setTimeout(() => {
      heroImg.src = dish.image;
      heroImg.alt = dish.title;
      heroImg.style.opacity = '1';
    }, 150);
    heroSwitcher?.querySelectorAll('.hero-dish-btn').forEach((btn) => {
      btn.classList.toggle('active', btn.getAttribute('data-dish') === dish.id);
    });
  };

  if (heroSwitcher && heroDishes.length) {
    heroSwitcher.innerHTML = heroDishes
      .map((d, i) => `<button type="button" class="hero-dish-btn ${i === 0 ? 'active' : ''}" data-dish="${d.id}">${d.title}</button>`)
      .join('');
    heroSwitcher.querySelectorAll('.hero-dish-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const picked = heroDishes.find((d) => d.id === btn.getAttribute('data-dish'));
        if (picked) renderHeroDish(picked);
      });
    });
    renderHeroDish(heroDishes[0]);
  }

  // Concise Founders cards
  const foundersGrid = document.getElementById('founders-grid');
  const renderFounders = () => {
    if (!foundersGrid) return;
    const isUr = window.SavourlyI18n.current() === 'ur';
    foundersGrid.innerHTML = data.founders
      .map(
        (f) => `
        <article class="founder-card">
          <div class="founder-quote-mark" aria-hidden="true">“</div>
          <p class="founder-message">${isUr ? f.messageUr : f.message}</p>
          <div class="founder-profile">
            <div class="founder-monogram" aria-hidden="true">${f.initials}</div>
            <div>
              <h3 class="founder-name">${f.name}</h3>
              <p class="founder-role">${isUr ? f.roleUr : f.role}</p>
            </div>
          </div>
        </article>`
      )
      .join('');
  };
  renderFounders();

  // Contact form
  document.getElementById('contact-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    window.SavourlyToast('Message sent. Thank you!');
    e.target.reset();
  });

  document.addEventListener('savourly:langchange', () => {
    renderFounders();
    if (heroDishes.length) renderHeroDish(heroDishes[0]);
  });
});
