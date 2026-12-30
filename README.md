# Savourly — Authentic Pakistani Recipe Platform

A complete, responsive, bilingual (English & Urdu with RTL) Pakistani recipe generator built with **HTML, CSS, JavaScript, PHP, and MySQL**.

## Brand & Design
- **Brand Color:** `#B91422` (uploaded crimson swatch)
- **Text Color:** `#000000` (strict black across light surfaces)
- **Canvas:** `#F7F7FC` airy editorial layout modeled after the uploaded design reference
- **Typography:** `Playfair Display` + `Plus Jakarta Sans` + `Noto Nastaliq Urdu`
- **Responsiveness:** Designed `1920×1080` first, fluidly responsive down to small laptops, tablets, and mobile phones.

## Founders
- **Syeda Shafia Haider** — Co-Founder & Lead Architect
- **Jannat Tauseef Butt** — Co-Founder & Experience Director
- **Minahil Masood** — Co-Founder & AI & Content Lead

## Key Features
1. **Clean Scrollable Landing Page (`index.html`)** — Minimal text matching the editorial sample layout: Hero dish switcher, Highlights strip, About, How it Works, Pricing Plans, **Message from Founders** (Syeda Shafia Haider, Jannat Tauseef Butt, Minahil Masood), Contact, Footer (`All rights reserved`), and Trained AI Chatbot widget. No public recipe grid or API box before login.
2. **Proper Payment Page (`payment.html`)** — Monthly / Yearly billing toggle, Visa/Mastercard, JazzCash, Easypaisa, and Bank Transfer (IBFT), live order summary, receipt confirmation, and instant Premium unlock.
3. **Pakistani Recipes API (`https://pakistani.recipes/api/recipes.json`)** — Keyless open JSON API (340+ authentic Pakistani recipes, CC BY 4.0) loaded strictly inside the logged-in User Portal (`user/dashboard.html` → Recipes tab) via `assets/js/api.js` and optional PHP proxy `api/recipe_lookup.php`.
4. **Trained Savourly AI Assistant (`assets/js/chatbot.js`, `prompts/savourly_system_prompt.txt`, `api/chatbot.php`)** — Knows every page, recipe, ingredient, founder, plan, payment method, and API integration, and politely declines unrelated questions.
5. **User Portal (`user/dashboard.html`)** — 5-option sidebar after login (`Dashboard`, `Recipes`, `Favourites`, `Profile`, `Log out`) with server-protected Premium video gating.
6. **Professional Admin Dashboard (`admin/dashboard.html`)** — Executive KPIs, Free vs Premium growth & split charts, filterable Members Table with Free/Premium controls & CSV export, Recipes & Video toggles, Payments log, AI logs, and System/API Settings.
7. **PHP + MySQL Backend & Security** — `database/schema.sql`, `database/seed_admins.php`, `config/config.php`, `config/db.php`, `includes/auth.php`, `api/video_stream.php`, `api/payment.php`, PDO prepared statements, `password_hash()`, CSRF helpers, `htmlspecialchars()`, rate limiting, and `.env.example`.

## Running Locally
### Instant Browser Preview (Static)
Open `index.html` directly or serve the folder with any static server:
```bash
npx serve .
```
Use **Login / Sign up** → Quick Preview buttons to jump straight into Free User Portal, Premium User Portal, or Admin Dashboard.

### Full PHP + MySQL Mode (XAMPP / Laragon)
1. Copy `.env.example` to `.env` and fill in your DB credentials (no key needed for `https://pakistani.recipes/api/recipes.json`).
2. Import `database/schema.sql` into MySQL / phpMyAdmin.
3. Run `php database/seed_admins.php` once from CLI (with founder env passwords set), then remove/restrict it.
4. Visit `http://localhost/savourly/`.
