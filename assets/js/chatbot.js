/* ==========================================================================
   Savourly AI Assistant — Trained on https://pakistani.recipes/api/recipes.json
   Knows: Live pakistani.recipes catalog (when loaded), Authentic Karachi Biryani,
   Mutton Karahi Karachi Style, Dum Mutton Karahi, South Punjab Mutton Biryani,
   Mutton Nihari (Slow Cooked), Yakhni Pulao, Shahi Korma, Sindhi Sai Bhaji,
   Dal Pakwan, Beef Mantu, Daal Mash/Tadka, Kheer Kharkon, Shahi Haleem,
   Peshawari Chapli Kebab, Shahi Rice Kheer, Urdu/Roman Urdu search, plans,
   payment options, founders, and politely declines unrelated topics.
   ========================================================================== */

window.SavourlyChatbot = {
  isOpen: false,
  liveRecipes: [],

  async preloadApi() {
    if (window.SavourlyAPI && this.liveRecipes.length === 0) {
      try {
        const res = await window.SavourlyAPI.loadAllRecipes();
        if (Array.isArray(res.recipes) && res.recipes.length > 0) {
          this.liveRecipes = res.recipes;
        }
      } catch (_) {}
    }
  },

  normalize(text) {
    return (text || '')
      .toLowerCase()
      .replace(/[^\p{L}\p{N}\s]/gu, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  },

  translateUrduKeywords(q) {
    const map = {
      چاول: 'rice',
      chawal: 'rice',
      بریانی: 'biryani',
      پلاؤ: 'pulao',
      چکن: 'chicken',
      murghi: 'chicken',
      مٹن: 'mutton',
      کڑاہی: 'karahi',
      نہاری: 'nihari',
      بیف: 'beef',
      gosht: 'beef mutton',
      دال: 'daal',
      daal: 'daal',
      dal: 'daal',
      حلیم: 'haleem',
      کباب: 'kebab',
      کھیر: 'kheer',
      میٹھا: 'dessert',
      meetha: 'dessert',
      سندھی: 'sindhi',
      کراچی: 'karachi',
      قیمت: 'pricing',
      پریمیم: 'premium',
      فری: 'free',
      بانی: 'founders',
      ادائیگی: 'payment',
    };
    let expanded = q;
    Object.entries(map).forEach(([ur, en]) => {
      if (q.includes(ur)) expanded += ` ${en}`;
    });
    return expanded;
  },

  async respond(userText) {
    await this.preloadApi();
    if (location.protocol.startsWith('http')) {
      try {
        const endpoint = location.pathname.includes('/user/') || location.pathname.includes('/admin/')
          ? '../api/chatbot.php'
          : 'api/chatbot.php';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: userText, lang: window.SavourlyI18n.current() }),
        });
        if (res.status === 200) {
          const data = await res.json();
          if (data && data.reply) return data.reply;
        }
      } catch (_) {}
    }
    return this.localBrain(userText);
  },

  localBrain(raw) {
    const qRaw = this.normalize(raw);
    const q = this.translateUrduKeywords(qRaw);
    const data = window.SAVOURLY_DATA;
    const isUr = window.SavourlyI18n && window.SavourlyI18n.current() === 'ur';

    if (!q) {
      return isUr
        ? 'السلام علیکم! سیورلی میں خوش آمدید۔ پکوان، پریمیم پلان، ادائیگی یا بانیوں کے بارے میں پوچھیں۔'
        : 'Assalam-o-Alaikum! Ask me about any dish from pakistani.recipes/api/, Free vs Premium plans, payments, or Savourly founders.';
    }

    // Greetings
    if (/^(hi|hello|hey|salam|assalam|aoa|slam)\b/.test(q)) {
      return isUr
        ? 'وعلیکم السلام! میں سیورلی اے آئی ہوں۔ میں pakistani.recipes API کے 340+ پکوانوں، پلانز اور ادائیگی کے بارے میں بتا سکتا ہوں۔'
        : 'Wa-Alaikum-Assalam! I am Savourly AI, trained on https://pakistani.recipes/api/recipes.json (340+ authentic Pakistani dishes). Ask me about dishes like Karachi Biryani, Mutton Karahi, Beef Mantu, Sindhi Sai Bhaji, plans, payments, or our founders!';
    }

    // Founders
    if (/(founder|founded|owner|team|who made|who built|creator|shafia|jannat|minahil)/.test(q)) {
      const names = data.founders.map((f) => `• ${f.name} — ${f.role}`).join('\n');
      return `Savourly was founded by:\n${names}\n\nRead their messages in the "Message from Founders" section on the homepage. All three also hold protected Admin accounts.`;
    }

    // Payment page & options (checked before general pricing)
    if (/(pay|payment|jazzcash|easypaisa|card|visa|mastercard|bank|checkout|buy|purchase)/.test(q)) {
      return `Clicking "Go Premium" opens our dedicated Payment Page (payment.html):\n• Monthly: PKR 499 | Yearly: PKR 4,490 (Save 25%)\n• Methods: Visa/Mastercard, JazzCash, Easypaisa & Bank Transfer (IBFT)\n• Instant receipt & HD video unlock on your account.`;
    }

    // Pricing / Free vs Premium
    if (/(price|pricing|plan|cost|free|premium|upgrade|video|subscription|pkr|month|year)/.test(q)) {
      return `Savourly has two simple plans:\n• Free (PKR 0 forever): 340+ Pakistani recipes after login, smart search, favourites, profile & AI assistant.\n• Premium (PKR 499/mo or PKR 4,490/yr): Everything in Free PLUS HD step-by-step cooking videos for every recipe.`;
    }

    // API & Recipes unlock flow
    if (/(api|pakistani\.recipes|json|endpoint|open data|how do i access recipes|where are recipes|see recipes|unlock recipes|which api|what api)/.test(q)) {
      const liveNote = this.liveRecipes.length > 0 ? ` (${this.liveRecipes.length} recipes loaded live right now!)` : '';
      return `Savourly uses the open Pakistani Recipe API:\nhttps://pakistani.recipes/api/recipes.json${liveNote}\n• Free CC BY 4.0 JSON dataset — no API key needed.\n• The Recipes tab appears in your personal sidebar right after login.`;
    }

    // Admin panel
    if (/(admin|dashboard|panel|monitor|member|table|analytics|revenue)/.test(q)) {
      return `The Admin Dashboard (admin/dashboard.html) is protected by server-side role checks (role = 'admin'). It tracks Total/Free/Premium members, growth charts, revenue, recipe videos, payment logs, AI logs, and pakistani.recipes API status.`;
    }

    // Design, language, security
    if (/(color|colour|red|crimson|black|design|responsive|1920|mobile|urdu|rtl|language|stack|php|mysql|security|csrf|pdo)/.test(q)) {
      return `Savourly Specs:\n• Brand Color: Crimson Red (#B91422), pure black text (#000000), soft white canvas (#F7F7FC).\n• Bilingual: English & Urdu with full RTL support.\n• Responsive: 1920×1080 down to mobile.\n• Stack: HTML, CSS, JavaScript, PHP & MySQL (PDO, password_hash, CSRF, HttpOnly sessions, htmlspecialchars).`;
    }

    // Search live pakistani.recipes API cache + curated data + regional index
    const pool = [
      ...data.recipes.map((r) => ({
        title: r.title,
        region: r.region || 'Pakistan',
        time: r.prepTime,
        summary: r.excerpt,
        ingredients: r.ingredients,
        firstStep: r.steps[0],
        hay: `${r.title} ${r.titleUr || ''} ${r.category} ${r.region || ''} ${r.excerpt} ${(r.keywords || []).join(' ')}`.toLowerCase(),
      })),
      ...data.pakistaniRecipesIndex.map((p) => ({
        title: p.title,
        region: p.region,
        time: p.time,
        summary: p.note,
        ingredients: [],
        firstStep: '',
        hay: `${p.title} ${p.region} ${p.note}`.toLowerCase(),
      })),
      ...this.liveRecipes
        .filter((lr) => !data.recipes.some((dr) => dr.title.toLowerCase() === lr.title.toLowerCase()))
        .map((lr) => ({
          title: lr.title,
          region: lr.region || 'Pakistan',
          time: lr.prepTime,
          summary: lr.excerpt,
          ingredients: lr.ingredients || [],
          firstStep: (lr.steps && lr.steps[0]) || '',
          hay: `${lr.title} ${lr.category} ${lr.excerpt}`.toLowerCase(),
        })),
    ];

    const tokens = q.split(' ').filter((w) => w.length >= 3 && !['show', 'what', 'with', 'make', 'cook', 'recipe', 'recipes', 'tell', 'about', 'from', 'dish', 'dishes', 'how', 'the', 'style'].includes(w));
    const hits = pool
      .map((item) => {
        const t = item.title.toLowerCase();
        const phraseBonus = tokens.length > 1 && t.includes(tokens.join(' ')) ? 10 : 0;
        const titleHits = tokens.filter((tok) => t.includes(tok)).length * 3;
        const hayHits = tokens.filter((tok) => item.hay.includes(tok)).length;
        const score = phraseBonus + titleHits + hayHits;
        return { item, score };
      })
      .filter((x) => x.score > 0)
      .sort((a, b) => b.score - a.score)
      .map((x) => x.item);

    if (hits.length > 0 && (hits.length === 1 || (/(how|make|cook|recipe|step|ingredient|time|tell|about)/.test(q) && hits[0].title.toLowerCase().includes(tokens[0])))) {
      const r = hits[0];
      const ingLine = r.ingredients.length ? `\n• Key Ingredients: ${r.ingredients.slice(0, 4).join(', ')}` : '';
      const stepLine = r.firstStep ? `\n• First Step: ${r.firstStep}` : '';
      return `${r.title} (${r.region} • ${r.time})\n${r.summary}${ingLine}${stepLine}\n\nLog in to view full recipes from pakistani.recipes/api/recipes.json!`;
    }

    if (hits.length > 0 && !/(weather|code|python|java|math|football|cricket|movie|politics|crypto)/.test(q)) {
      const list = hits
        .slice(0, 6)
        .map((r) => `• ${r.title} (${r.region} • ${r.time})`)
        .join('\n');
      const extra = hits.length > 6 ? `\n…plus ${hits.length - 6} more after login!` : '';
      return `Matching dishes from pakistani.recipes:\n${list}${extra}\n\nClick "Login for Recipes" to browse the full 340+ collection.`;
    }

    // Overview
    if (/(what is savourly|about|website|savourly|feature|help|what can you do)/.test(q)) {
      return `Savourly is a Pakistani Recipe platform founded by Syeda Shafia Haider, Jannat Tauseef Butt, and Minahil Masood.\n• Powered by https://pakistani.recipes/api/recipes.json (340+ authentic dishes)\n• Clean homepage — Recipes unlock after login\n• Free & Premium plans with dedicated Payment Page\n• Bilingual English & Urdu (RTL) + Admin Dashboard.`;
    }

    // Polite refusal on off-topic queries
    return `I'm trained exclusively on Savourly and Pakistani recipes from pakistani.recipes/api/. Try asking:\n• "Show me Karachi dishes"\n• "Tell me about Mutton Karahi Karachi Style"\n• "How do I access recipes?"\n• "What's in Premium and how do I pay?"`;
  },

  init() {
    const launcher = document.getElementById('chatbot-launcher');
    const panel = document.getElementById('chatbot-panel');
    const closeBtn = document.getElementById('chatbot-close');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const messages = document.getElementById('chatbot-messages');
    if (!launcher || !panel || !form || !messages) return;

    const append = (text, sender) => {
      const div = document.createElement('div');
      div.className = `chat-msg ${sender}`;
      div.textContent = text;
      messages.appendChild(div);
      messages.scrollTop = messages.scrollHeight;
    };

    if (messages.children.length === 0) {
      append(
        'Assalam-o-Alaikum! I am Savourly AI, trained on pakistani.recipes/api/recipes.json (340+ authentic Pakistani dishes). Ask about dishes, login access, plans, payments, or founders!',
        'bot'
      );
    }

    const toggle = (state) => {
      this.isOpen = typeof state === 'boolean' ? state : !this.isOpen;
      panel.classList.toggle('open', this.isOpen);
      if (this.isOpen) {
        this.preloadApi();
        input.focus();
      }
    };

    launcher.addEventListener('click', () => toggle());
    closeBtn?.addEventListener('click', () => toggle(false));

    document.querySelectorAll('.chatbot-chip').forEach((chip) => {
      chip.addEventListener('click', async () => {
        const text = chip.getAttribute('data-prompt') || chip.textContent;
        append(text, 'user');
        const reply = await this.respond(text);
        setTimeout(() => append(reply, 'bot'), 180);
      });
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = input.value.trim();
      if (!text) return;
      input.value = '';
      append(text, 'user');
      const reply = await this.respond(text);
      setTimeout(() => append(reply, 'bot'), 200);
    });
  },
};
