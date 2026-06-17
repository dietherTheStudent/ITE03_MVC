<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — History</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .filter-bar {
      display: flex; gap: 0.75rem; flex-wrap: wrap;
      margin-bottom: 1.5rem; align-items: flex-end;
    }
    .filter-bar .form-group { margin-bottom: 0; }
    .action-btn {
      background: none; border: none; cursor: pointer;
      font-size: 1rem; color: var(--color-text-muted);
      padding: 0.2rem 0.35rem; border-radius: var(--radius-sm);
      transition: background 0.1s;
    }
    .action-btn:hover { background: var(--gray-100); }
    .action-btn.del { color: var(--tipid-red); }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title">Expense history 📋</h1>
        <p class="page-subtitle">All your logged entries</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
      <div class="form-group">
        <label class="form-label">From</label>
        <input type="date" id="filterFrom" class="form-input" style="width:160px;" />
      </div>
      <div class="form-group">
        <label class="form-label">To</label>
        <input type="date" id="filterTo" class="form-input" style="width:160px;" />
      </div>
      <div class="form-group">
        <label class="form-label">Category</label>
        <select id="filterCat" class="form-select" style="width:170px;">
          <option value="">All categories</option>
        </select>
      </div>
      <button class="btn btn-outline" onclick="applyFilter()">Filter</button>
      <button class="btn btn-outline" onclick="clearFilter()">Clear</button>
    </div>

    <!-- Summary Strip -->
    <div class="flex gap-md" style="margin-bottom:1.25rem;">
      <div class="stat-card" style="flex:1;">
        <div class="stat-label">Showing entries</div>
        <div class="stat-value" id="sumCount">0</div>
      </div>
      <div class="stat-card" style="flex:1;">
        <div class="stat-label">Total in view</div>
        <div class="stat-value" id="sumTotal">₱0</div>
      </div>
    </div>

    <!-- Table -->
    <div class="card" style="padding:0;">
      <div class="table-wrap">
        <table id="expTable">
          <thead>
            <tr>
              <th>Date</th>
              <th>Category</th>
              <th>Note</th>
              <th style="text-align:right;">Amount</th>
              <th style="text-align:center;">Actions</th>
            </tr>
          </thead>
          <tbody id="expBody">
            <tr><td colspan="5" style="text-align:center; padding:2rem; color:var(--color-text-muted);">No entries found.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<!-- Edit Modal -->
<div class="modal-backdrop" id="editModal" style="display:none;">
  <div class="modal">
    <div class="modal-header">
      <h3>Edit expense</h3>
      <button class="modal-close" onclick="closeEdit()">✕</button>
    </div>
    <input type="hidden" id="editId" />
    <div class="form-group">
      <label class="form-label">Category</label>
      <select id="editCat" class="form-select"></select>
    </div>
    <div class="form-group">
      <label class="form-label">Amount (₱)</label>
      <input type="number" id="editAmount" class="form-input" min="0.01" step="0.01" />
    </div>
    <div class="form-group">
      <label class="form-label">Date</label>
      <input type="date" id="editDate" class="form-input" />
    </div>
    <div class="form-group">
      <label class="form-label">Note (optional)</label>
      <input type="text" id="editNote" class="form-input" maxlength="100" />
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeEdit()">Cancel</button>
      <button class="btn btn-primary" onclick="saveEdit()">Save changes</button>
    </div>
  </div>
</div>

<script src="../public/js/app-db.js"></script>
<script src="../public/js/nav.js"></script>
<script>
  renderShell('history');

  let filtered = [];
  let allCats = [];
  let allExpenses = [];

  (async () => {
    allCats = await Categories.getAll();
    allExpenses = await Expenses.getAll();
    
    const catSel = document.getElementById('filterCat');
    allCats.forEach(c => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.icon + ' ' + c.name;
      catSel.appendChild(opt);
    });

    const editCatSel = document.getElementById('editCat');
    allCats.forEach(c => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.icon + ' ' + c.name;
      editCatSel.appendChild(opt);
    });

    // Set default filter to current month
    document.getElementById('filterFrom').value = monthStartISO();
    document.getElementById('filterTo').value   = monthEndISO();
    
    applyFilter();
  })();

  async function applyFilter() {
    const from  = document.getElementById('filterFrom').value;
    const to    = document.getElementById('filterTo').value;
    const catId = document.getElementById('filterCat').value;

    let data = allExpenses;
    if (from) data = data.filter(e => e.date >= from);
    if (to)   data = data.filter(e => e.date <= to);
    if (catId) data = data.filter(e => e.categoryId === catId);
    filtered = data.sort((a, b) => b.date.localeCompare(a.date));
    renderTable();
  }

  function clearFilter() {
    document.getElementById('filterFrom').value = monthStartISO();
    document.getElementById('filterTo').value   = monthEndISO();
    document.getElementById('filterCat').value  = '';
    applyFilter();
  }

  function renderTable() {
    const total = filtered.reduce((s, e) => s + e.amount, 0);
    document.getElementById('sumCount').textContent = filtered.length;
    document.getElementById('sumTotal').textContent = formatPeso(total);

    if (filtered.length === 0) {
      document.getElementById('expBody').innerHTML = `
        <tr><td colspan="5" style="text-align:center; padding:2rem; color:var(--color-text-muted);">No entries found.</td></tr>
      `;
      return;
    }

    document.getElementById('expBody').innerHTML = filtered.map(e => `
      <tr>
        <td>${formatDate(e.date)}</td>
        <td>${e.icon} ${e.categoryName}</td>
        <td style="color:var(--color-text-muted);">${e.note || '—'}</td>
        <td style="text-align:right; font-weight:600;">${formatPeso(e.amount)}</td>
        <td style="text-align:center;">
          <button class="action-btn" onclick="openEdit('${e.id}')" title="Edit">✏️</button>
          <button class="action-btn del" onclick="deleteEntry('${e.id}')" title="Delete">🗑️</button>
        </td>
      </tr>
    `).join('');
  }

  /* Edit */
  async function openEdit(id) {
    const exp = allExpenses.find(e => e.id === id);
    if (!exp) return;
    document.getElementById('editId').value     = id;
    document.getElementById('editCat').value    = exp.categoryId;
    document.getElementById('editAmount').value = exp.amount;
    document.getElementById('editDate').value   = exp.date;
    document.getElementById('editNote').value   = exp.note || '';
    document.getElementById('editModal').style.display = 'flex';
  }

  function closeEdit() {
    document.getElementById('editModal').style.display = 'none';
  }

  async function saveEdit() {
    const id     = document.getElementById('editId').value;
    const catId  = document.getElementById('editCat').value;
    const amount = document.getElementById('editAmount').value;
    const date   = document.getElementById('editDate').value;
    const note   = document.getElementById('editNote').value;
    
    await Expenses.update(parseInt(id), { categoryId: parseInt(catId), amount: parseFloat(amount), date, note });
    
    closeEdit();
    showToast('Entry updated ✅');
    
    // Refresh data and re-render
    allExpenses = await Expenses.getAll();
    applyFilter();
  }

  /* Delete */
  async function deleteEntry(id) {
    confirmAction('This expense entry will be permanently deleted.', async () => {
      await Expenses.delete(id);
      showToast('Entry deleted', 'error');
      allExpenses = await Expenses.getAll();
      applyFilter();
    });
  }
</script>
</body>
</html>
