/* ==========================================================================
   Savourly — Live Pakistani Recipes API Client
   Endpoint: https://pakistani.recipes/api/recipes.json (CC BY 4.0, no key needed)
   Used inside the logged-in User Portal (Recipes tab) & Chatbot sync.
   ========================================================================== */

window.SavourlyAPI = {
  endpoint: 'https://pakistani.recipes/api/recipes.json',
  cache: null,

  async loadAllRecipes() {
    if (Array.isArray(this.cache) && this.cache.length > 0) {
      return { source: 'pakistani-recipes-cache', recipes: this.cache };
    }

    // 1. Direct fetch to open keyless JSON endpoint (works on static, http, and https)
    try {
      const res = await fetch(this.endpoint, { headers: { Accept: 'application/json' } });
      if (res.ok) {
        const raw = await res.json();
        const list = Array.isArray(raw) ? raw : raw.recipes || raw.data || [];
        if (Array.isArray(list) && list.length > 0) {
          this.cache = list.map((item, idx) => this.normalizeRecipe(item, idx));
          return { source: 'pakistani-recipes-live', recipes: this.cache };
        }
      }
    } catch (_) {
      // Try PHP server proxy next if direct CORS/network isn't available
    }

    // 2. Optional PHP proxy (api/recipe_lookup.php)
    if (location.protocol.startsWith('http')) {
      try {
        const proxyPath = location.pathname.includes('/user/') || location.pathname.includes('/admin/')
          ? '../api/recipe_lookup.php'
          : 'api/recipe_lookup.php';
        const res = await fetch(proxyPath, { headers: { Accept: 'application/json' } });
        if (res.ok) {
          const payload = await res.json();
          const list = Array.isArray(payload) ? payload : payload.recipes || payload.data || [];
          if (Array.isArray(list) && list.length > 0) {
            this.cache = list.map((item, idx) => this.normalizeRecipe(item, idx));
            return { source: 'pakistani-recipes-proxy', recipes: this.cache };
          }
        }
      } catch (_) {}
    }

    // 3. Offline curated dataset aligned with pakistani.recipes
    this.cache = window.SAVOURLY_DATA.recipes.map((r) => ({ ...r, fromApi: false }));
    return { source: 'local-fallback', recipes: this.cache };
  },

  normalizeRecipe(item, idx) {
    const localImgs = window.SAVOURLY_DATA.recipes.map((r) => r.image);
    const prep = Number(item.prepTime) || 0;
    const cook = Number(item.cookTime) || 0;
    const total = prep + cook;
    const diff = item.difficulty
      ? String(item.difficulty).charAt(0).toUpperCase() + String(item.difficulty).slice(1)
      : 'Medium';

    const rawIngredients = Array.isArray(item.ingredients)
      ? item.ingredients
      : item.ingredientCount
      ? [`${item.ingredientCount} authentic Pakistani ingredients — see full list on pakistani.recipes.`]
      : ['Open the full recipe link below for exact ingredient quantities.'];

    const rawSteps = Array.isArray(item.instructions)
      ? item.instructions
      : item.instructions
      ? [String(item.instructions)]
      : ['Open the full recipe link below for step-by-step instructions.'];

    return {
      id: item.slug || `pk-${idx}`,
      title: item.title || 'Pakistani Recipe',
      titleUr: item.title || 'پاکستانی پکوان',
      region: item.region || 'Pakistan',
      category: item.category || 'Pakistani',
      image: item.image || localImgs[idx % localImgs.length],
      calories: item.calories || '—',
      prepTime: total > 0 ? `${total} min` : '45 min',
      protein: item.protein || '—',
      servings: item.servings ? `${item.servings} servings` : '4 servings',
      difficulty: diff,
      excerpt: item.description || 'Authentic Pakistani recipe from pakistani.recipes.',
      ingredients: rawIngredients,
      steps: rawSteps,
      videoUrl: 'https://www.youtube.com/embed/95BCU1n268w',
      hasVideo: true,
      keywords: `${item.title || ''} ${item.description || ''} ${item.category || ''} ${item.region || ''}`
        .toLowerCase()
        .split(/\s+/)
        .filter(Boolean),
      externalUrl: item.url || 'https://pakistani.recipes',
      fromApi: true,
    };
  },
};
