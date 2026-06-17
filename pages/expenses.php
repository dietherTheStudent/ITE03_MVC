<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Log Expense</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .expense-form-card {
      max-width: 520px;
      margin: 0 auto;
    }
    .cat-select-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
      gap: 0.6rem;
      margin-bottom: 1rem;
    }
    .cat-select-btn {
      border: 1.5px solid var(--color-border);
      background: var(--color-surface);
      border-radius: var(--radius-md);
      padding: 0.75rem 0.5rem;
      text-align: center;
      cursor: pointer;
      font-size: 0.82rem;
      font-weight: 600;
      color: var(--color-text);
      transition: all 0.15s;
    }
    .cat-select-btn:hover { border-color: var(--tipid-green); color: var(--tipid-green-dark); }
    .cat-select-btn.selected {
      border-color: var(--tipid-green);
      background: var(--tipid-green-light);
      color: var(--tipid-green-dark);
    }
    .cat-select-btn .cat-icon { font-size: 1.4rem; display: block; margin-bottom: 0.3rem; }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-header">
      <h1 class="page-title">Log an expense ✏️</h1>
      <p class="page-subtitle">Record what you spent today</p>
    </div>

    <div class="card expense-form-card">
      <!-- Category Selection -->
      <div class="form-group">
        <label class="form-label">Category</label>
        <div class="cat-select-grid" id="catGrid">
          <p style="color:var(--color-text-muted); font-size:0.85rem;">No categories. <a href="categories.php">Add some first →</a></p>
        </div>
        <input type="hidden" id="selectedCatId" />
      </div>

      <!-- Amount -->
      <div class="form-group">
        <label class="form-label" for="amount">Amount (₱)</label>
        <input type="number" id="amount" class="form-input" placeholder="0.00" min="0.01" step="0.01" />
      </div>

      <!-- Date -->
      <div class="form-group">
        <label class="form-label" for="expDate">Date</label>
        <input type="date" id="expDate" class="form-input" />
      </div>

      <!-- Note -->
      <div class="form-group">
        <label class="form-label" for="note">Note (optional)</label>
        <input type="text" id="note" class="form-input" placeholder='e.g. "Jollibee lunch"' maxlength="100" />
      </div>

      <p id="formError" class="form-error" style="display:none; margin-bottom:0.75rem;"></p>
      <button class="btn btn-primary btn-full" onclick="saveExpense()">Save expense</button>
    </div>
  </main>
</div>

<script src="../public/js/app-db.js"></script>
<script src="../public/js/nav.js"></script>
<script>
  renderShell('expenses');

  // Default date to today
  document.getElementById('expDate').value = todayISO();

  let selectedCatId = null;

  (async () => {
    // Render category buttons
    const cats = await Categories.getAll();

    if (cats.length > 0) {
      document.getElementById('catGrid').innerHTML = cats.map(cat => `
        <button class="cat-select-btn" data-id="${cat.id}" onclick="selectCat('${cat.id}', this)">
          <span class="cat-icon">${cat.icon}</span>
          ${cat.name}
        </button>
      `).join('');
    }
  })();

  function selectCat(id, el) {
    document.querySelectorAll('.cat-select-btn').forEach(b => b.classList.remove('selected'));
    el.classList.add('selected');
    selectedCatId = id;
    document.getElementById('selectedCatId').value = id;
  }

  async function saveExpense() {
    const amount = parseFloat(document.getElementById('amount').value);
    const date   = document.getElementById('expDate').value;
    const note   = document.getElementById('note').value.trim();
    const errEl  = document.getElementById('formError');

    if (!selectedCatId) {
      errEl.textContent = 'Please select a category.';
      errEl.style.display = 'block'; return;
    }
    if (!amount || amount <= 0) {
      errEl.textContent = 'Please enter a valid amount.';
      errEl.style.display = 'block'; return;
    }
    if (!date) {
      errEl.textContent = 'Please select a date.';
      errEl.style.display = 'block'; return;
    }

    const result = await Expenses.add({ categoryId: selectedCatId, amount, note, date });
    if (result) {
      showToast('Expense saved! ✅');

      // Reset form
      setTimeout(() => {
        document.querySelectorAll('.cat-select-btn').forEach(b => b.classList.remove('selected'));
        selectedCatId = null;
        document.getElementById('amount').value = '';
        document.getElementById('note').value   = '';
        document.getElementById('expDate').value = todayISO();
        errEl.style.display = 'none';
      }, 300);
    } else {
      errEl.textContent = 'Failed to save expense.';
      errEl.style.display = 'block';
    }
  }
</script>
</body>
</html>
