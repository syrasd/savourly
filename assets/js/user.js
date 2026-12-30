/* ==========================================================================
   Savourly — User Portal Logic (After Login)
   5-Option Sidebar: Dashboard, Recipes (powered by pakistani.recipes API),
   Favourites, Profile, Log out
   ========================================================================== */

document.addEventListener('DOMContentLoaded', async () => {
  const localData = window.SAVOURLY_DATA;
  if (window.SavourlyI18n) window.SavourlyI18n.init();

  let session = window.SavourlyStore.getSession();
  if (!session) {
    session = { name: 'Fatima Noor', email: 'fatima.noor@example.com', role: 'user', plan: 'free' };
    window.SavourlyStore.setSession(session);
  }

  const isPrem = session.plan === 'premium' || session.role === 'admin';
  const fixPath = (p) => (p.startsWith('http') ? p : location.pathname.includes('/user/') ? `../${p}` : p);

  // Fill user chrome
  document.querySelectorAll('[data-user-name]').forEach((el) => (el.textContent = session.name));
  document.querySelectorAll('[data-user-email]').forEach((el) => (el.textContent = session.email));
  document.querySelectorAll('[data-user-plan]').forEach((el) => (el.textContent = isPrem ? 'Premium' : 'Free'));
  document.querySelectorAll('[data-user-initials]').forEach((el) => {
    const parts = session.name.split(' ').filter(Boolean);
    el.textContent = parts.slice(0, 2).map((p) => p[0].toUpperCase()).join('') || 'SV';
  });

  const upgradeCard = document.getElementById('sidebar-upgrade-card');
  if (upgradeCard && isPrem) {
    upgradeCard.innerHTML = '<h4>Premium Active</h4><p>HD recipe videos unlocked.</p>';
  }

  const mobToggle = document.getElementById('dash-mobile-toggle');
  const sidebar = document.getElementById('dash-sidebar');
  mobToggle?.addEventListener('click', () => sidebar?.classList.toggle('open'));

  document.querySelectorAll('[data-logout-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      window.SavourlyStore.clearSession();
      location.href = '../index.html';
    });
  });

  // Load recipes from https://pakistani.recipes/api/recipes.json (fallback to curated local dishes)
  let allRecipes = [...localData.recipes];
  let visibleCount = 12;
  let activeDiff = 'All';

  const updateStats = (countLabel) => {
    const el = document.getElementById('kpi-recipes-count');
    if (el) el.textContent = countLabel;
  };

  // Modal for viewing full recipe & Premium video
  const modal = document.getElementById('recipe-modal');
  const modalBody = document.getElementById('recipe-modal-body');
  const modalClose = document.getElementById('recipe-modal-close');

  const showRecipe = (recipeId) => {
    const recipe = allRecipes.find((r) => r.id === recipeId) || localData.recipes.find((r) => r.id === recipeId);
    if (!recipe || !modal || !modalBody) return;

    const videoSection = isPrem
      ? `<div class="video-lock-box" style="flex-direction:column;align-items:stretch;">
           <strong>Premium Video Unlocked</strong>
           <div style="position:relative;padding-top:56.25%;border-radius:14px;overflow:hidden;background:#000;width:100%;">
             <iframe src="${recipe.videoUrl}" title="${recipe.title} video" style="position:absolute;inset:0;width:100%;height:100%;border:0;" allowfullscreen></iframe>
           </div>
         </div>`
      : `<div class="video-lock-box">
           <div>
             <strong>HD Cooking Video (Premium)</strong>
             <p style="font-size:0.86rem;">Upgrade to watch step-by-step recipe videos.</p>
           </div>
           <a href="../payment.html" class="btn btn-primary btn-sm">Go Premium — PKR 499/mo</a>
         </div>`;

    const extLink = recipe.externalUrl
      ? `<a href="${recipe.externalUrl}" target="_blank" rel="noopener" class="btn btn-outline btn-sm" style="margin-top:0.85rem;">Full Recipe on pakistani.recipes ↗</a>`
      : '';

    modalBody.innerHTML = `
      <div class="modal-recipe-top">
        <img src="${fixPath(recipe.image)}" alt="${recipe.title}" onerror="this.src='../assets/images/hero-biryani.jpg'">
        <div>
          <span class="recipe-category">${recipe.category}</span>
          <h2 class="section-title" style="font-size:2rem;margin-bottom:0.5rem;">${recipe.title}</h2>
          <p style="margin-bottom:0.9rem;">${recipe.excerpt}</p>
          <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
            <span class="badge badge-free">${recipe.prepTime}</span>
            <span class="badge badge-free">${recipe.servings}</span>
            <span class="badge badge-free">${recipe.difficulty}</span>
          </div>
          ${extLink}
        </div>
      </div>
      <div class="modal-section-grid">
        <div>
          <h3 style="margin-bottom:0.6rem;">Ingredients</h3>
          <ul class="modal-list">${recipe.ingredients.map((i) => `<li>${i}</li>`).join('')}</ul>
        </div>
        <div>
          <h3 style="margin-bottom:0.6rem;">Steps</h3>
          <ol class="modal-list">${recipe.steps.map((s) => `<li>${s}</li>`).join('')}</ol>
        </div>
      </div>
      ${videoSection}
    `;
    modal.classList.add('open');
  };

  if (modal && modalClose) {
    modalClose.addEventListener('click', () => modal.classList.remove('open'));
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.classList.remove('open');
    });
  }

  const cardHtml = (r, favs) => {
    const isFav = favs.includes(r.id);
    return `
      <article class="recipe-card">
        <div class="recipe-img-wrap">
          <img src="${fixPath(r.image)}" alt="${r.title}" loading="lazy" onerror="this.src='../assets/images/hero-biryani.jpg'">
          <button type="button" class="recipe-fav-btn ${isFav ? 'active' : ''}" data-user-fav="${r.id}" aria-label="Toggle favourite">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="${isFav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
              <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
          </button>
          <span class="recipe-video-badge">${isPrem ? 'HD Video' : 'Premium'}</span>
        </div>
        <div class="recipe-body">
          <span class="recipe-category">${r.category}</span>
          <h3 class="recipe-title">${r.title}</h3>
          <p class="recipe-excerpt">${r.excerpt}</p>
          <div class="recipe-meta">
            <span>${r.prepTime}</span>
            <span>${r.difficulty}</span>
          </div>
          <button type="button" class="btn btn-primary" data-user-open="${r.id}">Open Recipe</button>
        </div>
      </article>`;
  };

  const bindCards = (container) => {
    if (!container) return;
    container.querySelectorAll('[data-user-open]').forEach((b) =>
      b.addEventListener('click', () => showRecipe(b.getAttribute('data-user-open')))
    );
    container.querySelectorAll('[data-user-fav]').forEach((b) =>
      b.addEventListener('click', () => {
        const added = window.SavourlyStore.toggleFav(b.getAttribute('data-user-fav'));
        updateFavCount();
        renderRecipesGrid();
        renderFavourites();
        window.SavourlyToast(added ? 'Saved to Favourites.' : 'Removed from Favourites.');
      })
    );
  };

  const updateFavCount = () => {
    const el = document.getElementById('kpi-fav-count');
    if (el) el.textContent = window.SavourlyStore.getFavs().length;
  };

  const renderRecipesGrid = () => {
    const grid = document.getElementById('user-recipes-grid');
    const loadMoreBtn = document.getElementById('load-more-recipes');
    if (!grid) return;

    const searchVal = (document.getElementById('user-recipe-search')?.value || '').toLowerCase().trim();
    const favs = window.SavourlyStore.getFavs();

    const filtered = allRecipes.filter((r) => {
      const diffOk = activeDiff === 'All' || (r.difficulty || '').toLowerCase() === activeDiff.toLowerCase();
      const searchOk = !searchVal || `${r.title} ${r.category} ${r.region || ''} ${r.excerpt} ${(r.keywords || []).join(' ')}`.toLowerCase().includes(searchVal);
      return diffOk && searchOk;
    });

    const slice = filtered.slice(0, visibleCount);
    grid.innerHTML = slice.length
      ? slice.map((r) => cardHtml(r, favs)).join('')
      : `<div class="dash-panel" style="grid-column:1/-1;text-align:center;padding:2.5rem;"><p>No recipes matched "${searchVal}".</p></div>`;

    if (loadMoreBtn) {
      loadMoreBtn.style.display = filtered.length > visibleCount ? 'inline-flex' : 'none';
      loadMoreBtn.textContent = `Load More (${filtered.length - visibleCount} remaining)`;
    }
    bindCards(grid);
  };

  const renderFavourites = () => {
    const grid = document.getElementById('user-favs-grid');
    if (!grid) return;
    const favs = window.SavourlyStore.getFavs();
    const pool = [...allRecipes, ...localData.recipes.filter((lr) => !allRecipes.some((ar) => ar.id === lr.id))];
    const list = pool.filter((r) => favs.includes(r.id));
    if (!list.length) {
      grid.innerHTML = `<div class="dash-panel" style="grid-column:1/-1;text-align:center;padding:2.5rem;">
        <h3>No favourites yet</h3>
        <button type="button" class="btn btn-primary btn-sm" style="margin-top:0.8rem;" id="goto-recipes-empty">Browse Recipes</button>
      </div>`;
      document.getElementById('goto-recipes-empty')?.addEventListener('click', () => openTab('recipes'));
      return;
    }
    grid.innerHTML = list.map((r) => cardHtml(r, favs)).join('');
    bindCards(grid);
  };

  // Tabs
  const tabs = document.querySelectorAll('[data-user-tab]');
  const views = document.querySelectorAll('.user-tab-view');
  const pageHeading = document.getElementById('user-page-heading');
  const headings = {
    dashboard: 'Dashboard',
    recipes: 'Recipes',
    favourites: 'Favourites',
    profile: 'Profile',
  };

  const openTab = (tabName) => {
    tabs.forEach((t) => t.classList.toggle('active', t.getAttribute('data-user-tab') === tabName));
    views.forEach((v) => v.classList.toggle('active', v.id === `user-view-${tabName}`));
    if (pageHeading && headings[tabName]) pageHeading.textContent = headings[tabName];
    sidebar?.classList.remove('open');
    if (tabName === 'favourites') renderFavourites();
    if (tabName === 'recipes') renderRecipesGrid();
  };

  tabs.forEach((btn) => btn.addEventListener('click', () => openTab(btn.getAttribute('data-user-tab'))));

  document.getElementById('user-recipe-search')?.addEventListener('input', () => {
    visibleCount = 12;
    renderRecipesGrid();
  });
  document.getElementById('load-more-recipes')?.addEventListener('click', () => {
    visibleCount += 12;
    renderRecipesGrid();
  });
  document.querySelectorAll('[data-diff]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeDiff = btn.getAttribute('data-diff');
      document.querySelectorAll('[data-diff]').forEach((b) => b.classList.toggle('active', b === btn));
      visibleCount = 12;
      renderRecipesGrid();
    });
  });

  document.getElementById('top-pick-btn')?.addEventListener('click', () => showRecipe(allRecipes[0]?.id || 'authentic-karachi-biryani'));

  // Profile form
  const profName = document.getElementById('prof-name');
  const profEmail = document.getElementById('prof-email');
  if (profName) profName.value = session.name;
  if (profEmail) profEmail.value = session.email;
  document.getElementById('profile-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    session.name = profName.value.trim() || session.name;
    session.email = profEmail.value.trim() || session.email;
    window.SavourlyStore.setSession(session);
    document.querySelectorAll('[data-user-name]').forEach((el) => (el.textContent = session.name));
    document.querySelectorAll('[data-user-email]').forEach((el) => (el.textContent = session.email));
    window.SavourlyToast('Profile saved.');
  });

  updateFavCount();
  renderRecipesGrid();
  renderFavourites();
  openTab(window.SAVOURLY_DEFAULT_USER_TAB || 'dashboard');

  // Fetch live dataset from https://pakistani.recipes/api/recipes.json
  const apiStatusEl = document.getElementById('recipes-api-status');
  if (window.SavourlyAPI) {
    const result = await window.SavourlyAPI.loadAllRecipes();
    allRecipes = result.recipes;
    updateStats(`${allRecipes.length}+`);
    if (apiStatusEl) {
      apiStatusEl.textContent =
        result.source.startsWith('pakistani-recipes')
          ? `Live • ${allRecipes.length} recipes (pakistani.recipes/api/)`
          : `Offline Fallback • ${allRecipes.length} dishes (pakistani.recipes/api/)`;
    }
    renderRecipesGrid();
    renderFavourites();
  }
});
