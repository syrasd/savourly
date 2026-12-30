/* ==========================================================================
   Savourly — Professional Admin Dashboard Controller
   Tracks: KPIs, Member Growth Chart, Free vs Premium Split, Members Table
   (toggle Free <-> Premium), Recipes & Video Access, Payments Log, AI Logs,
   and System/pakistani.recipes API Settings.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  const data = window.SAVOURLY_DATA;
  if (window.SavourlyI18n) window.SavourlyI18n.init();

  // State copies persisted cleanly in localStorage for interactive admin demos
  const loadMembers = () => {
    try {
      const saved = JSON.parse(localStorage.getItem('savourly_admin_members') || 'null');
      return Array.isArray(saved) && saved.length ? saved : structuredClone(data.adminMembers);
    } catch {
      return [...data.adminMembers];
    }
  };
  let members = loadMembers();
  const saveMembers = () => localStorage.setItem('savourly_admin_members', JSON.stringify(members));

  const loadPayments = () => {
    try {
      const local = JSON.parse(localStorage.getItem('savourly_payments') || '[]');
      return [...local, ...data.adminPayments];
    } catch {
      return [...data.adminPayments];
    }
  };

  // Tab navigation
  const tabs = document.querySelectorAll('[data-admin-tab]');
  const views = document.querySelectorAll('.admin-tab-view');
  const titleEl = document.getElementById('admin-page-title');
  const sidebar = document.getElementById('dash-sidebar');

  const titles = {
    overview: 'Executive Overview',
    members: 'Members & Plans',
    recipes: 'Recipes & Videos',
    payments: 'Payments & Revenue',
    ai: 'AI Chatbot & Search Logs',
    settings: 'System & Security Settings',
  };

  tabs.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-admin-tab');
      tabs.forEach((t) => t.classList.toggle('active', t === btn));
      views.forEach((v) => v.classList.toggle('active', v.id === `admin-view-${target}`));
      if (titleEl && titles[target]) titleEl.textContent = titles[target];
      if (sidebar) sidebar.classList.remove('open');
    });
  });

  document.getElementById('dash-mobile-toggle')?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
  });

  document.querySelectorAll('[data-logout-btn]').forEach((b) => {
    b.addEventListener('click', () => {
      window.SavourlyStore.clearSession();
      location.href = '../index.html';
    });
  });

  // Render Growth Bar Chart
  const barChart = document.getElementById('admin-growth-chart');
  if (barChart) {
    const maxVal = Math.max(...data.adminMonthlyGrowth.map((m) => m.free));
    barChart.innerHTML = data.adminMonthlyGrowth
      .map((m) => {
        const freeH = Math.round((m.free / maxVal) * 86);
        const premH = Math.round((m.premium / maxVal) * 86);
        return `
          <div class="bar-col">
            <div class="bar-pair">
              <div class="bar-fill free" style="height:${freeH}%;" title="Free: ${m.free}"></div>
              <div class="bar-fill premium" style="height:${premH}%;" title="Premium: ${m.premium}"></div>
            </div>
            <span class="bar-label">${m.month}</span>
          </div>`;
      })
      .join('');
  }

  // Update KPIs & Donut dynamically from members state
  const updateMetrics = () => {
    const total = members.length;
    const premiumCount = members.filter((m) => m.plan === 'premium').length;
    const freeCount = total - premiumCount;
    const pct = total ? Math.round((premiumCount / total) * 100) : 0;

    document.querySelectorAll('[data-kpi-total]').forEach((el) => (el.textContent = total));
    document.querySelectorAll('[data-kpi-free]').forEach((el) => (el.textContent = freeCount));
    document.querySelectorAll('[data-kpi-premium]').forEach((el) => (el.textContent = premiumCount));
    document.querySelectorAll('[data-kpi-pct]').forEach((el) => (el.textContent = `${pct}%`));

    const donut = document.getElementById('admin-donut');
    if (donut) {
      donut.style.background = `conic-gradient(var(--brand) 0% ${pct}%, #1A1A1A ${pct}% 100%)`;
    }
  };

  // Render Members Table (Free & Premium tracking + quick controls)
  const membersBody = document.getElementById('admin-members-body');
  const memberSearch = document.getElementById('admin-member-search');
  const memberFilter = document.getElementById('admin-plan-filter');

  const renderMembers = () => {
    if (!membersBody) return;
    const q = (memberSearch?.value || '').toLowerCase().trim();
    const filter = memberFilter?.value || 'all';

    const filtered = members.filter((m) => {
      const planOk = filter === 'all' || m.plan === filter;
      const searchOk = !q || `${m.name} ${m.email} ${m.role}`.toLowerCase().includes(q);
      return planOk && searchOk;
    });

    membersBody.innerHTML = filtered
      .map(
        (m) => `
        <tr>
          <td><strong>${m.name}</strong></td>
          <td>${m.email}</td>
          <td><span class="badge ${m.role === 'admin' ? 'badge-admin' : 'badge-free'}">${m.role}</span></td>
          <td><span class="badge ${m.plan === 'premium' ? 'badge-premium' : 'badge-free'}">${m.plan}</span></td>
          <td><span class="badge badge-active">${m.status}</span></td>
          <td>${m.joined}</td>
          <td>
            ${
              m.role === 'admin'
                ? '<span style="font-size:0.78rem;font-weight:700;">Protected Admin</span>'
                : `<button type="button" class="btn ${m.plan === 'premium' ? 'btn-outline' : 'btn-primary'} btn-sm" data-toggle-plan="${m.id}">
                     ${m.plan === 'premium' ? 'Set Free' : 'Make Premium'}
                   </button>`
            }
          </td>
        </tr>`
      )
      .join('');

    membersBody.querySelectorAll('[data-toggle-plan]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.getAttribute('data-toggle-plan'));
        members = members.map((m) =>
          m.id === id ? { ...m, plan: m.plan === 'premium' ? 'free' : 'premium', status: 'Active' } : m
        );
        saveMembers();
        updateMetrics();
        renderMembers();
        window.SavourlyToast('Member plan updated in Admin tracker.');
      });
    });

    // Also mirror compact preview table on Overview tab
    const previewBody = document.getElementById('admin-overview-members');
    if (previewBody) {
      previewBody.innerHTML = members
        .slice(0, 6)
        .map(
          (m) => `
          <tr>
            <td><strong>${m.name}</strong></td>
            <td>${m.email}</td>
            <td><span class="badge ${m.plan === 'premium' ? 'badge-premium' : 'badge-free'}">${m.plan}</span></td>
            <td>${m.lastLogin}</td>
          </tr>`
        )
        .join('');
    }
  };

  memberSearch?.addEventListener('input', renderMembers);
  memberFilter?.addEventListener('change', renderMembers);

  // Add Member quick modal/form
  document.getElementById('admin-add-member-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const name = document.getElementById('new-member-name').value.trim();
    const email = document.getElementById('new-member-email').value.trim();
    const plan = document.getElementById('new-member-plan').value;
    if (!name || !email) return;
    members.push({
      id: Date.now(),
      name,
      email,
      role: 'user',
      plan,
      status: 'Active',
      joined: new Date().toISOString().slice(0, 10),
      lastLogin: 'Just added',
    });
    saveMembers();
    updateMetrics();
    renderMembers();
    e.target.reset();
    window.SavourlyToast(`Added ${name} (${plan}) to tracking table.`);
  });

  // Render Recipes & Video Control Table
  const recipesBody = document.getElementById('admin-recipes-body');
  if (recipesBody) {
    recipesBody.innerHTML = data.recipes
      .map(
        (r) => `
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:0.75rem;">
              <img src="../${r.image}" alt="${r.title}" style="width:42px;height:42px;border-radius:50%;object-fit:cover;">
              <strong>${r.title}</strong>
            </div>
          </td>
          <td>${r.category}</td>
          <td>${r.prepTime}</td>
          <td>${r.calories}</td>
          <td><span class="badge badge-premium">Premium Only</span></td>
          <td>
            <label class="toggle-switch">
              <input type="checkbox" ${r.hasVideo ? 'checked' : ''} data-video-toggle="${r.title}">
              <span>Video Active</span>
            </label>
          </td>
        </tr>`
      )
      .join('');
    recipesBody.querySelectorAll('[data-video-toggle]').forEach((cb) => {
      cb.addEventListener('change', () => {
        window.SavourlyToast(`Updated video status for ${cb.getAttribute('data-video-toggle')}.`);
      });
    });
  }

  // Render Payments Log
  const paymentsBody = document.getElementById('admin-payments-body');
  if (paymentsBody) {
    const payments = loadPayments();
    paymentsBody.innerHTML = payments
      .map(
        (p) => `
        <tr>
          <td><code>${p.txn}</code></td>
          <td><strong>${p.member}</strong></td>
          <td>${p.method}</td>
          <td>${p.plan}</td>
          <td><strong>${p.amount}</strong></td>
          <td>${p.date}</td>
          <td><span class="badge ${p.status === 'Paid' ? 'badge-premium' : 'badge-free'}">${p.status}</span></td>
        </tr>`
      )
      .join('');
  }

  // Render AI Logs
  const aiLogsBody = document.getElementById('admin-ai-body');
  if (aiLogsBody) {
    aiLogsBody.innerHTML = data.adminAiLogs
      .map(
        (log) => `
        <tr>
          <td>${log.time}</td>
          <td>${log.query}</td>
          <td><span class="badge badge-free">${log.intent}</span></td>
          <td><span class="badge ${log.status === 'Answered' ? 'badge-premium' : 'badge-admin'}">${log.status}</span></td>
        </tr>`
      )
      .join('');
  }

  // Export CSV button
  document.getElementById('export-members-csv')?.addEventListener('click', () => {
    const header = 'ID,Name,Email,Role,Plan,Status,Joined\n';
    const rows = members.map((m) => `${m.id},"${m.name}",${m.email},${m.role},${m.plan},${m.status},${m.joined}`).join('\n');
    const blob = new Blob([header + rows], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'savourly-members-report.csv';
    a.click();
    window.SavourlyToast('Exported savourly-members-report.csv');
  });

  updateMetrics();
  renderMembers();
});
