/* ==========================================================================
   Savourly — Payment Page Logic
   Handles Monthly/Yearly switch, payment methods (JazzCash, Easypaisa,
   Card, Bank Transfer), validation, order summary, and Premium activation.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  if (window.SavourlyI18n) window.SavourlyI18n.init();
  if (window.SavourlyChatbot) window.SavourlyChatbot.init();

  const state = {
    cycle: new URLSearchParams(window.location.search).get('cycle') === 'yearly' ? 'yearly' : 'monthly',
    method: 'card',
  };

  const pricing = {
    monthly: { label: 'Savourly Premium (Monthly)', amount: 499, period: '/ month', tax: 0 },
    yearly: { label: 'Savourly Premium (Yearly — Save 25%)', amount: 4490, period: '/ year', tax: 0 },
  };

  const methodLabels = {
    card: 'Credit / Debit Card (Visa / Mastercard)',
    jazzcash: 'JazzCash Mobile Wallet',
    easypaisa: 'Easypaisa Mobile Account',
    bank: 'Direct Bank Transfer (IBFT)',
  };

  const dynamicFields = document.getElementById('dynamic-payment-fields');
  const summaryPlan = document.getElementById('summary-plan-name');
  const summarySubtotal = document.getElementById('summary-subtotal');
  const summaryMethod = document.getElementById('summary-method');
  const summaryTotal = document.getElementById('summary-total');
  const paySubmitBtn = document.getElementById('pay-submit-btn');
  const paymentFormWrap = document.getElementById('payment-form-wrap');
  const paymentSuccessWrap = document.getElementById('payment-success-wrap');

  const renderFields = () => {
    if (!dynamicFields) return;
    if (state.method === 'card') {
      dynamicFields.innerHTML = `
        <div class="form-group">
          <label for="card-holder">Name on Card</label>
          <input id="card-holder" class="form-control" type="text" placeholder="e.g. Ayesha Siddiqui" required>
        </div>
        <div class="form-group">
          <label for="card-number">Card Number</label>
          <input id="card-number" class="form-control" type="text" inputmode="numeric" maxlength="19" placeholder="4242 •••• •••• 4242" required>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label for="card-expiry">Expiry Date</label>
            <input id="card-expiry" class="form-control" type="text" maxlength="5" placeholder="MM/YY" required>
          </div>
          <div class="form-group">
            <label for="card-cvv">CVV</label>
            <input id="card-cvv" class="form-control" type="password" maxlength="4" placeholder="123" required>
          </div>
        </div>`;
    } else if (state.method === 'jazzcash' || state.method === 'easypaisa') {
      const label = state.method === 'jazzcash' ? 'JazzCash' : 'Easypaisa';
      dynamicFields.innerHTML = `
        <div class="notice-banner" style="margin-bottom:1.1rem;">
          <span>Enter your registered <strong>${label}</strong> mobile number. You will receive a secure MPIN confirmation prompt.</span>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label for="wallet-phone">${label} Mobile Number</label>
            <input id="wallet-phone" class="form-control" type="tel" placeholder="03XX-XXXXXXX" required>
          </div>
          <div class="form-group">
            <label for="wallet-cnic">Last 6 Digits of CNIC</label>
            <input id="wallet-cnic" class="form-control" type="text" maxlength="6" placeholder="123456" required>
          </div>
        </div>`;
    } else {
      dynamicFields.innerHTML = `
        <div class="notice-banner" style="margin-bottom:1.1rem;flex-direction:column;align-items:flex-start;">
          <strong>Savourly Culinary Pvt. Ltd. — Official Bank Details</strong>
          <span>Bank: Meezan Bank • Account: 0284-0105928374 • IBAN: PK42MEZN0002840105928374</span>
        </div>
        <div class="form-group">
          <label for="bank-ref">Transfer Reference / TID Number</label>
          <input id="bank-ref" class="form-control" type="text" placeholder="e.g. IBFT-894201" required>
        </div>`;
    }
  };

  const updateSummary = () => {
    const plan = pricing[state.cycle];
    if (summaryPlan) summaryPlan.textContent = plan.label;
    if (summarySubtotal) summarySubtotal.textContent = `PKR ${plan.amount.toLocaleString()}`;
    if (summaryMethod) summaryMethod.textContent = methodLabels[state.method];
    if (summaryTotal) summaryTotal.textContent = `PKR ${plan.amount.toLocaleString()}`;
    if (paySubmitBtn) paySubmitBtn.textContent = `Complete Payment — PKR ${plan.amount.toLocaleString()}`;
  };

  document.querySelectorAll('[data-cycle]').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-cycle') === state.cycle);
    btn.addEventListener('click', () => {
      state.cycle = btn.getAttribute('data-cycle');
      document.querySelectorAll('[data-cycle]').forEach((b) => b.classList.toggle('active', b === btn));
      updateSummary();
    });
  });

  document.querySelectorAll('[data-method]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.method = btn.getAttribute('data-method');
      document.querySelectorAll('[data-method]').forEach((b) => b.classList.toggle('active', b === btn));
      renderFields();
      updateSummary();
    });
  });

  renderFields();
  updateSummary();

  const paymentForm = document.getElementById('savourly-payment-form');
  if (paymentForm) {
    paymentForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = document.getElementById('pay-email').value.trim();
      const fullName = document.getElementById('pay-name').value.trim();
      if (!email || !fullName) return;

      const plan = pricing[state.cycle];
      const txnId = 'SAV-' + Math.floor(10000 + Math.random() * 90000);

      // Update active demo session immediately to Premium so videos unlock seamlessly
      const existing = window.SavourlyStore.getSession();
      window.SavourlyStore.setSession({
        name: existing ? existing.name : fullName,
        email: existing ? existing.email : email,
        role: existing ? existing.role : 'user',
        plan: 'premium',
        lastTxn: txnId,
      });

      // Notify PHP endpoint when running on PHP server
      if (location.protocol.startsWith('http')) {
        fetch('api/payment.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            name: fullName,
            email,
            cycle: state.cycle,
            method: state.method,
            amount_pkr: plan.amount,
          }),
        }).catch(() => {});
      }

      // Save payment log for Admin Dashboard preview
      try {
        const payments = JSON.parse(localStorage.getItem('savourly_payments') || '[]');
        payments.unshift({
          txn: txnId,
          member: fullName,
          method: methodLabels[state.method].split(' ')[0],
          plan: state.cycle === 'yearly' ? 'Premium Yearly' : 'Premium Monthly',
          amount: `PKR ${plan.amount.toLocaleString()}`,
          date: new Date().toISOString().slice(0, 10),
          status: 'Paid',
        });
        localStorage.setItem('savourly_payments', JSON.stringify(payments));
      } catch (_) {}

      const txnEl = document.getElementById('receipt-txn');
      const planEl = document.getElementById('receipt-plan');
      const amtEl = document.getElementById('receipt-amount');
      if (txnEl) txnEl.textContent = txnId;
      if (planEl) planEl.textContent = plan.label;
      if (amtEl) amtEl.textContent = `PKR ${plan.amount.toLocaleString()}`;

      if (paymentFormWrap) paymentFormWrap.style.display = 'none';
      if (paymentSuccessWrap) paymentSuccessWrap.style.display = 'block';
    });
  }
});
