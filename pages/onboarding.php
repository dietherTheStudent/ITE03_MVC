<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Setup</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .onboarding-page {
      min-height: 100vh;
      background: var(--tipid-green-light);
      display: grid;
      place-items: center;
      padding: 2rem 1rem;
    }
    .onboarding-card {
      background: var(--color-surface);
      border-radius: var(--radius-xl);
      padding: 2.5rem 2rem;
      width: 100%;
      max-width: 540px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.1);
    }
    .step-indicator {
      display: flex; gap: 0.5rem; margin-bottom: 2rem;
    }
    .step-dot {
      height: 6px; border-radius: 999px; flex: 1;
      background: var(--color-border);
      transition: background 0.3s;
    }
    .step-dot.active { background: var(--tipid-green); }

    .cat-chip {
      display: inline-flex; align-items: center; gap: 0.4rem;
      background: var(--tipid-green-light); color: var(--tipid-green-dark);
      border: 1px solid var(--tipid-green);
      border-radius: 999px; padding: 0.3rem 0.85rem;
      font-size: 0.82rem; font-weight: 600; cursor: pointer;
      transition: all 0.15s;
    }
    .cat-chip:hover { background: var(--tipid-green); color: #fff; }

    .added-cat {
      display: flex; align-items: center; justify-content: space-between;
      background: var(--gray-50); border: 1px solid var(--color-border);
      border-radius: var(--radius-sm); padding: 0.5rem 0.85rem;
      margin-bottom: 0.5rem; font-size: 0.9rem;
    }
    .remove-cat { background: none; border: none; cursor: pointer; color: var(--tipid-red); font-size: 1.1rem; }
  </style>
</head>
<body class="onboarding-page">
  <div class="onboarding-card">
    <div class="step-indicator">
      <div class="step-dot active" id="dot1"></div>
      <div class="step-dot" id="dot2"></div>
    </div>

    <!-- Step 1: Monthly Income -->
    <div id="step1">
      <h2 style="margin-bottom:0.5rem;">Set your monthly budget 💰</h2>
      <p style="margin-bottom:1.75rem; font-size:0.9rem;">This is your allowance or salary for the month. You can change it anytime.</p>
      <div class="form-group">
        <label class="form-label" for="income">Monthly income / allowance (₱)</label>
        <input type="number" id="income" class="form-input" placeholder="e.g. 15000" min="1" step="100" />
        <span class="form-hint">Filipino students typically set ₱5,000 – ₱20,000</span>
      </div>
      <p id="incomeError" class="form-error" style="display:none; margin-bottom:0.5rem;"></p>
      <button class="btn btn-primary btn-full" onclick="goStep2()">Next →</button>
    </div>

    <!-- Step 2: Spending Categories -->
    <div id="step2" style="display:none;">
      <h2 style="margin-bottom:0.5rem;">Add spending categories 🗂️</h2>
      <p style="margin-bottom:1rem; font-size:0.9rem;">Quick-add common ones, or create your own. You can also add a budget limit per category.</p>

      <!-- Quick add chips -->
      <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:1.25rem;" id="quickChips"></div>

      <!-- Custom add form -->
      <div style="display:grid; grid-template-columns:1fr auto auto; gap:0.5rem; align-items:end; margin-bottom:1rem;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="catName">Category name</label>
          <input type="text" id="catName" class="form-input" placeholder="e.g. Coffee" />
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="catLimit">Budget limit (optional)</label>
          <input type="number" id="catLimit" class="form-input" placeholder="₱" min="0" />
        </div>
        <button class="btn btn-outline" onclick="addCustomCat()" style="height:42px; align-self:end;">+ Add</button>
      </div>

      <!-- Added categories list -->
      <div id="catList"></div>

      <p id="catError" class="form-error" style="display:none; margin-bottom:0.5rem;"></p>
      <div style="display:flex; gap:0.75rem; margin-top:1rem;">
        <button class="btn btn-outline" onclick="goStep1()">← Back</button>
        <button class="btn btn-primary" style="flex:1;" onclick="finishOnboarding()">Start tracking! 🚀</button>
      </div>
    </div>
  </div>

  <script src="../public/js/app-db.js"></script>
  <script>
    requireAuth();

    const QUICK_CATS = [
      { name: 'Food',           icon: '🍚' },
      { name: 'Transportation', icon: '🚌' },
      { name: 'Rent',           icon: '🏠' },
      { name: 'Utilities',      icon: '💡' },
      { name: 'Leisure',        icon: '🎮' },
      { name: 'Health',         icon: '💊' },
      { name: 'School',         icon: '📚' },
    ];

    // Pending categories (not yet saved)
    let pendingCats = [];

    /* Render quick chips */
    function renderChips() {
      const addedNames = pendingCats.map(c => c.name);
      document.getElementById('quickChips').innerHTML = QUICK_CATS
        .filter(c => !addedNames.includes(c.name))
        .map(c => `<span class="cat-chip" onclick="quickAdd('${c.name}','${c.icon}')">${c.icon} ${c.name}</span>`)
        .join('');
    }

    function quickAdd(name, icon) {
      pendingCats.push({ name, icon, budgetLimit: null });
      renderChips();
      renderCatList();
    }

    function addCustomCat() {
      const name  = document.getElementById('catName').value.trim();
      const limit = document.getElementById('catLimit').value;
      if (!name) return;
      if (pendingCats.find(c => c.name.toLowerCase() === name.toLowerCase())) {
        document.getElementById('catError').textContent = 'Category already added.';
        document.getElementById('catError').style.display = 'block';
        return;
      }
      pendingCats.push({ name, icon: '📦', budgetLimit: limit ? parseFloat(limit) : null });
      document.getElementById('catName').value  = '';
      document.getElementById('catLimit').value = '';
      document.getElementById('catError').style.display = 'none';
      renderChips();
      renderCatList();
    }

    function removeCat(name) {
      pendingCats = pendingCats.filter(c => c.name !== name);
      renderChips();
      renderCatList();
    }

    function renderCatList() {
      document.getElementById('catList').innerHTML = pendingCats.map(c => `
        <div class="added-cat">
          <span>${c.icon} ${c.name}${c.budgetLimit ? ' — <b>₱' + c.budgetLimit.toLocaleString() + ' limit</b>' : ''}</span>
          <button class="remove-cat" onclick="removeCat('${c.name}')">✕</button>
        </div>
      `).join('');
    }

    /* Step navigation */
    async function goStep2() {
      const income = parseFloat(document.getElementById('income').value);
      const err    = document.getElementById('incomeError');
      if (!income || income < 1) {
        err.textContent = 'Please enter a valid income amount.';
        err.style.display = 'block';
        return;
      }
      err.style.display = 'none';
      const result = await Auth.update({ monthlyIncome: income });
      if (!result.ok) {
        err.textContent = result.error || 'Failed to save income. Please try again.';
        err.style.display = 'block';
        return;
      }
      document.getElementById('step1').style.display = 'none';
      document.getElementById('step2').style.display = 'block';
      document.getElementById('dot2').classList.add('active');
      renderChips();
      renderCatList();
    }

    function goStep1() {
      document.getElementById('step2').style.display = 'none';
      document.getElementById('step1').style.display = 'block';
      document.getElementById('dot2').classList.remove('active');
    }

    async function finishOnboarding() {
      if (pendingCats.length === 0) {
        document.getElementById('catError').textContent = 'Add at least one spending category.';
        document.getElementById('catError').style.display = 'block';
        return;
      }
      
      // Save all categories to database
      for (const cat of pendingCats) {
        await Categories.add(cat);
      }
      
      window.location.href = 'dashboard.php';
    }
  </script>
</body>
</html>
