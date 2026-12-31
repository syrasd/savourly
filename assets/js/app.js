/**
 * Savourly — Main Frontend Interactive Script
 * Handles sticky header, mobile menu, live API recipe explorer,
 * favourites toggle, contact form submission, and Savourly AI chatbot.
 */
(() => {
  'use strict';

  const header = document.getElementById('siteHeader');
  const mobileMenuBtn = document.getElementById('mobileMenuBtn');
  const mobileNavDrawer = document.getElementById('mobileNavDrawer');
  const dashSidebar = document.getElementById('dashSidebar');
  const dashMenuToggle = document.getElementById('dashMenuToggle');

  if (header) {
    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 18);
    }, { passive: true });
  }

  if (mobileMenuBtn && mobileNavDrawer) {
    mobileMenuBtn.addEventListener('click', () => {
      const open = mobileNavDrawer.classList.toggle('open');
      mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    mobileNavDrawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        mobileNavDrawer.classList.remove('open');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
      });
    });
  }

  if (dashMenuToggle && dashSidebar) {
    dashMenuToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      dashSidebar.classList.toggle('open');
    });

    document.addEventListener('click', (e) => {
      if (dashSidebar.classList.contains('open') && !dashSidebar.contains(e.target) && e.target !== dashMenuToggle) {
        dashSidebar.classList.remove('open');
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && dashSidebar.classList.contains('open')) {
        dashSidebar.classList.remove('open');
      }
    });
  }

  // ------------------------------------------------------------------
  // Live Pakistani Recipes Explorer (uses api/recipes.php)
  // ------------------------------------------------------------------
  const explorerGrid = document.getElementById('recipeExplorerGrid');
  if (explorerGrid) {
    const searchInput = document.getElementById('recipeSearchInput');
    const regionSelect = document.getElementById('recipeRegionSelect');
    const diffSelect = document.getElementById('recipeDifficultySelect');
    const resetBtn = document.getElementById('recipeResetBtn');
    const countLabel = document.getElementById('recipeResultCount');
    const loadMoreBtn = document.getElementById('loadMoreRecipesBtn');
    const catChips = Array.from(document.querySelectorAll('.chip-btn[data-category]'));

    const state = {
      q: '',
      category: 'all',
      region: 'all',
      difficulty: 'all',
      offset: 0,
      limit: 12,
      total: 0,
      loading: false,
    };

    const apiEndpoint = explorerGrid.dataset.endpoint || 'api/recipes.php';
    const favEndpoint = explorerGrid.dataset.favEndpoint || 'api/favourite.php';
    const csrfToken = explorerGrid.dataset.csrf || '';
    const pageLang = explorerGrid.dataset.lang || 'en';
    const viewLabel = explorerGrid.dataset.viewLabel || 'View Recipe →';
    const savedSlugs = new Set(JSON.parse(explorerGrid.dataset.saved || '[]'));

    const escapeHtml = (str) => String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

    const renderRecipeCard = (r) => {
      const totalMin = (Number(r.prepTime) || 0) + (Number(r.cookTime) || 0);
      const isSaved = savedSlugs.has(r.slug);
      const title = r.displayTitle || r.title;
      const desc = r.displayDescription || r.description;
      const catLabel = r.displayCategory || r.category.replace('-', ' ');
      const regLabel = r.displayRegion || r.regionName || 'Pakistan';
      const diffLabel = r.displayDifficulty || r.difficulty;
      return `
        <article class="recipe-card">
          <div class="recipe-thumb-wrap">
            <a href="${escapeHtml(r.detailUrl)}">
              <img class="recipe-thumb" src="${escapeHtml(r.image)}" alt="${escapeHtml(title)}" width="400" height="300" loading="lazy" decoding="async">
            </a>
            <span class="recipe-cat-badge">${escapeHtml(catLabel)}</span>
            <button type="button" class="recipe-fav-btn ${isSaved ? 'saved' : ''}" data-fav-slug="${escapeHtml(r.slug)}" title="Save to Favourites" aria-label="Save ${escapeHtml(title)} to favourites">
              ${isSaved ? '♥' : '♡'}
            </button>
          </div>
          <div class="recipe-body">
            <div class="recipe-region">${escapeHtml(regLabel)}</div>
            <h3 class="recipe-title"><a href="${escapeHtml(r.detailUrl)}">${escapeHtml(title)}</a></h3>
            <p class="recipe-excerpt">${escapeHtml(desc)}</p>
            <div class="recipe-footer">
              <span>⏱ ${totalMin} ${pageLang === 'ur' ? 'منٹ' : 'min'} • ${escapeHtml(diffLabel)}</span>
              <a href="${escapeHtml(r.detailUrl)}" class="recipe-view-link">${escapeHtml(viewLabel)}</a>
            </div>
          </div>
        </article>
      `;
    };

    const fetchRecipes = async (append = false) => {
      if (state.loading) return;
      state.loading = true;
      if (!append) {
        state.offset = 0;
        explorerGrid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:32px;">Loading authentic Pakistani recipes...</p>';
      }

      const params = new URLSearchParams({
        q: state.q,
        category: state.category,
        region: state.region,
        difficulty: state.difficulty,
        lang: pageLang,
        limit: String(state.limit),
        offset: String(state.offset),
      });

      try {
        const res = await fetch(`${apiEndpoint}?${params.toString()}`);
        const data = await res.json();
        if (!data.ok) throw new Error('API error');

        state.total = data.total;
        const html = data.recipes.map(renderRecipeCard).join('');
        if (append) {
          explorerGrid.insertAdjacentHTML('beforeend', html);
        } else if (data.recipes.length === 0) {
          explorerGrid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:40px;font-weight:600;">No recipes matched your filter. Try searching "biryani", "chawal", "chicken", or reset filters.</p>';
        } else {
          explorerGrid.innerHTML = html;
        }

        if (countLabel) {
          const shown = Math.min(state.offset + data.recipes.length, state.total);
          countLabel.textContent = pageLang === 'ur'
            ? `${state.total} میں سے ${shown} ترکیبیں دکھائی جا رہی ہیں`
            : `Showing ${shown} of ${state.total} recipes from pakistani.recipes API`;
        }
        if (loadMoreBtn) {
          loadMoreBtn.style.display = (state.offset + data.recipes.length < state.total) ? 'inline-flex' : 'none';
        }
      } catch (err) {
        explorerGrid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:32px;">Unable to load recipes right now. Please refresh.</p>';
      } finally {
        state.loading = false;
      }
    };

    let debounceTimer = null;
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
          state.q = searchInput.value.trim();
          fetchRecipes(false);
        }, 280);
      });
    }

    if (regionSelect) {
      regionSelect.addEventListener('change', () => {
        state.region = regionSelect.value;
        fetchRecipes(false);
      });
    }

    if (diffSelect) {
      diffSelect.addEventListener('change', () => {
        state.difficulty = diffSelect.value;
        fetchRecipes(false);
      });
    }

    catChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        catChips.forEach((c) => c.classList.remove('active'));
        chip.classList.add('active');
        state.category = chip.dataset.category || 'all';
        fetchRecipes(false);
      });
    });

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        state.q = '';
        state.category = 'all';
        state.region = 'all';
        state.difficulty = 'all';
        if (searchInput) searchInput.value = '';
        if (regionSelect) regionSelect.value = 'all';
        if (diffSelect) diffSelect.value = 'all';
        catChips.forEach((c) => c.classList.toggle('active', c.dataset.category === 'all'));
        fetchRecipes(false);
      });
    }

    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', () => {
        state.offset += state.limit;
        fetchRecipes(true);
      });
    }

    // Event delegation for Favourite heart buttons
    document.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-fav-slug]');
      if (!btn) return;
      const slug = btn.dataset.favSlug;
      try {
        const res = await fetch(favEndpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
          body: JSON.stringify({ slug, csrf_token: csrfToken }),
        });
        const data = await res.json();
        if (res.status === 401 && data.loginUrl) {
          window.location.href = data.loginUrl;
          return;
        }
        if (data.ok) {
          btn.classList.toggle('saved', Boolean(data.saved));
          btn.textContent = data.saved ? '♥' : '♡';
          if (data.saved) savedSlugs.add(slug);
          else savedSlugs.delete(slug);
        }
      } catch (err) {
        // Silent fail
      }
    });

    if (explorerGrid.dataset.ssr !== '1') {
      fetchRecipes(false);
    }
  }

  // ------------------------------------------------------------------
  // Contact Form Submission
  // ------------------------------------------------------------------
  const contactForm = document.getElementById('contactForm');
  if (contactForm) {
    const contactStatus = document.getElementById('contactStatus');
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = contactForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      try {
        const res = await fetch(contactForm.action, {
          method: 'POST',
          body: new FormData(contactForm),
        });
        const data = await res.json();
        if (contactStatus) {
          contactStatus.style.display = 'block';
          contactStatus.className = `form-alert ${data.ok ? 'success' : 'error'}`;
          contactStatus.textContent = data.message || 'Done.';
        }
        if (data.ok) contactForm.reset();
      } catch (err) {
        if (contactStatus) {
          contactStatus.style.display = 'block';
          contactStatus.className = 'form-alert error';
          contactStatus.textContent = 'Network error. Please try again.';
        }
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  // ------------------------------------------------------------------
  // Savourly Trained AI Chatbot Widget
  // ------------------------------------------------------------------
  const chatbotToggle = document.getElementById('chatbotToggle');
  const chatbotDrawer = document.getElementById('chatbotDrawer');
  const chatbotClose = document.getElementById('chatbotClose');
  const heroAskAiBtn = document.getElementById('heroAskAiBtn');
  const chatForm = document.getElementById('chatForm');
  const chatInput = document.getElementById('chatInput');
  const chatMessages = document.getElementById('chatMessages');

  const openChatbot = () => {
    if (!chatbotDrawer) return;
    chatbotDrawer.classList.add('open');
    if (chatInput) chatInput.focus();
  };

  if (chatbotToggle && chatbotDrawer) {
    chatbotToggle.addEventListener('click', () => {
      chatbotDrawer.classList.toggle('open');
      if (chatbotDrawer.classList.contains('open') && chatInput) chatInput.focus();
    });
  }
  if (chatbotClose && chatbotDrawer) {
    chatbotClose.addEventListener('click', () => chatbotDrawer.classList.remove('open'));
  }
  if (heroAskAiBtn) {
    heroAskAiBtn.addEventListener('click', openChatbot);
  }

  const appendBubble = (text, sender, recipes = []) => {
    if (!chatMessages) return;
    const div = document.createElement('div');
    div.className = `chat-bubble ${sender}`;

    // Safe lightweight markdown formatting (**bold**, *italic*)
    const escaped = String(text || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/\*(.+?)\*/g, '<em>$1</em>');
    div.innerHTML = escaped;

    if (Array.isArray(recipes) && recipes.length > 0) {
      recipes.forEach((r) => {
        const card = document.createElement('a');
        card.className = 'chat-recipe-mini';
        card.href = r.url;
        card.innerHTML = `
          <img src="${r.image}" alt="${r.title}" loading="lazy">
          <div>
            <div style="font-weight:700;font-size:0.82rem;">${r.title}</div>
            <div style="font-size:0.74rem;opacity:0.8;">${r.regionName} • ${r.totalTime} min</div>
          </div>
        `;
        div.appendChild(card);
      });
    }

    chatMessages.appendChild(div);
    chatMessages.scrollTop = chatMessages.scrollHeight;
  };

  const sendChatMessage = async (msg) => {
    if (!chatbotDrawer || !msg.trim()) return;
    appendBubble(msg, 'user');

    const endpoint = chatbotDrawer.dataset.endpoint || 'api/chatbot.php';
    const csrf = chatbotDrawer.dataset.csrf || '';
    const lang = chatbotDrawer.dataset.lang || 'en';

    const typing = document.createElement('div');
    typing.className = 'chat-bubble bot';
    typing.textContent = lang === 'ur' ? 'جواب تیار ہو رہا ہے...' : 'Thinking...';
    chatMessages.appendChild(typing);
    chatMessages.scrollTop = chatMessages.scrollHeight;

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ message: msg, lang, csrf_token: csrf }),
      });
      const data = await res.json();
      typing.remove();
      appendBubble(data.reply || data.message || 'Sorry, please try again.', 'bot', data.recipes || []);
    } catch (err) {
      typing.remove();
      appendBubble('Connection issue. Please try again in a moment.', 'bot');
    }
  };

  if (chatForm && chatInput) {
    chatForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const val = chatInput.value.trim();
      if (!val) return;
      chatInput.value = '';
      sendChatMessage(val);
    });
  }

  document.querySelectorAll('.chat-chip[data-prompt]').forEach((chip) => {
    chip.addEventListener('click', () => {
      sendChatMessage(chip.dataset.prompt || '');
    });
  });
})();
