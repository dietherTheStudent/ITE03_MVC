<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Categories</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .cat-row {
      display: flex; align-items: center; justify-content: space-between;
      padding: 0.9rem 1rem;
      border-bottom: 1px solid var(--gray-100);
    }
    .cat-row:last-child { border-bottom: none; }
    .cat-info { display: flex; align-items: center; gap: 0.75rem; }
    .cat-icon-big { font-size: 1.5rem; width: 2.25rem; text-align: center; }
    .cat-meta { font-size: 0.78rem; color: var(--color-text-muted); }
    .cat-actions { display: flex; gap: 0.5rem; }
    .icon-btn {
      background: none; border: 1px solid var(--color-border);
      border-radius: var(--radius-sm); padding: 0.35rem 0.6rem;
      cursor: pointer; font-size: 0.85rem; transition: all 0.15s;
    }
    .icon-btn:hover { background: var(--gray-100); }
    .icon-btn.del:hover { background: var(--tipid-red-light); border-color: var(--tipid-red); color: var(--tipid-red); }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title">Categories 🗂️</h1>
        <p class="page-subtitle">Manage your spending categories</p>
      </div>
      <button class="btn btn-primary" onclick="openAddModal()">+ New category</button>
    </div>

    <div class="card" style="padding:0;" id="catListCard">
      <p style="padding:2rem; color:var(--color-text-muted); text-align:center;">No categories yet.</p>
    </div>
  </main>
</div>

<!-- Add / Edit Modal -->
<div class="modal-backdrop" id="catModal" style="display:none;">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modalTitle">New category</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <input type="hidden" id="editCatId" />
    <div class="form-group">
      <label class="form-label">Icon (emoji)</label>
      <input type="text" id="catIcon" class="form-input" value="📦" maxlength="2" style="width:80px;" />
    </div>
    <div class="form-group">
      <label class="form-label">Name</label>
      <input type="text" id="catName" class="form-input" placeholder="e.g. Coffee" />
    </div>
    <div class="form-group">
      <label class="form-label">Monthly budget limit (₱) — optional</label>
      <input type="number" id="catLimit" class="form-input" placeholder="Leave blank for no limit" min="0" />
    </div>
    <p id="catModalError" class="form-error" style="display:none; margin-bottom:0.5rem;"></p>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveCategory()">Save</button>
    </div>
  </div>
</div>

<script src="../public/js/app-db.js"></script>
<script src="../public/js/nav.js"></script>
<script>
  renderShell('categories');

  async function renderList() {
    const cats = await Categories.getAll();
    const catCard = document.getElementById('catListCard');

    if (cats.length === 0) {
      catCard.innerHTML = '<p style="padding:2rem; color:var(--color-text-muted); text-align:center;">No categories yet. Add one above!</p>';
      return;
    }

    // Get spent per cat
    const byCat = await Budget.spentPerCategory();
    const spentMap = Object.fromEntries(byCat.map(c => [c.id, c.spent]));

    catCard.innerHTML = cats.map(cat => {
      const spent = spentMap[cat.id] || 0;
      return `
        <div class="cat-row">
          <div class="cat-info">
            <span class="cat-icon-big">${cat.icon}</span>
            <div>
              <div style="font-weight:600; font-size:0.95rem;">${cat.name}</div>
              <div class="cat-meta">
                Spent this month: ${formatPeso(spent)}
                ${cat.budgetLimit ? ' / Limit: ' + formatPeso(cat.budgetLimit) : ' — No limit set'}
              </div>
            </div>
          </div>
          <div class="cat-actions">
            <button class="icon-btn" onclick="openEditModal('${cat.id}')">✏️ Edit</button>
            <button class="icon-btn del" onclick="deleteCat('${cat.id}')">🗑️</button>
          </div>
        </div>
      `;
    }).join('');
  }

  function openAddModal() {
    document.getElementById('modalTitle').textContent = 'New category';
    document.getElementById('editCatId').value = '';
    document.getElementById('catIcon').value   = '📦';
    document.getElementById('catName').value   = '';
    document.getElementById('catLimit').value  = '';
    document.getElementById('catModalError').style.display = 'none';
    document.getElementById('catModal').style.display = 'flex';
  }

  async function openEditModal(id) {
    const cats = await Categories.getAll();
    const cat = cats.find(c => c.id === id);
    if (!cat) return;
    document.getElementById('modalTitle').textContent = 'Edit category';
    document.getElementById('editCatId').value = id;
    document.getElementById('catIcon').value   = cat.icon;
    document.getElementById('catName').value   = cat.name;
    document.getElementById('catLimit').value  = cat.budgetLimit || '';
    document.getElementById('catModalError').style.display = 'none';
    document.getElementById('catModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('catModal').style.display = 'none';
  }

  async function saveCategory() {
    const id    = document.getElementById('editCatId').value;
    const icon  = document.getElementById('catIcon').value.trim() || '📦';
    const name  = document.getElementById('catName').value.trim();
    const limit = document.getElementById('catLimit').value;
    const errEl = document.getElementById('catModalError');

    if (!name) {
      errEl.textContent = 'Category name is required.';
      errEl.style.display = 'block'; return;
    }

    if (id) {
      await Categories.update(id, { icon, name, budgetLimit: limit ? parseFloat(limit) : null });
      showToast('Category updated ✅');
    } else {
      await Categories.add({ name, icon, budgetLimit: limit ? parseFloat(limit) : null });
      showToast('Category added ✅');
    }
    closeModal();
    renderList();
  }

  async function deleteCat(id) {
    confirmAction('This will also delete all expenses under this category.', async () => {
      await Categories.delete(id);
      showToast('Category deleted', 'error');
      renderList();
    });
  }

  renderList();
</script>
</body>
</html>
