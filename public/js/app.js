/* ============================================================
   TIPid — Core JavaScript
   Handles: Storage, Auth State, Budget Logic, Utilities
   ============================================================ */

'use strict';

/* ─── Storage Keys ─────────────────────────────────────────── */
const KEYS = {
  USER:       'tipid_user',
  CATEGORIES: 'tipid_categories',
  EXPENSES:   'tipid_expenses',
  SETTINGS:   'tipid_settings',
};

/* ─── Storage Helpers ──────────────────────────────────────── */
const Storage = {
  get(key) {
    try { return JSON.parse(localStorage.getItem(key)); }
    catch { return null; }
  },
  set(key, value) {
    localStorage.setItem(key, JSON.stringify(value));
  },
  remove(key) {
    localStorage.removeItem(key);
  },
  clear() {
    Object.values(KEYS).forEach(k => localStorage.removeItem(k));
  },
};

/* ─── Auth ─────────────────────────────────────────────────── */
const Auth = {
  /** Return current logged-in user or null */
  currentUser() {
    return Storage.get(KEYS.USER);
  },

  /** Register a new user. Returns { ok, error } */
  register({ name, email, password }) {
    if (!name || !email || !password) return { ok: false, error: 'All fields are required.' };
    if (password.length < 6) return { ok: false, error: 'Password must be at least 6 characters.' };

    const user = {
      id: crypto.randomUUID(),
      name,
      email,
      passwordHash: btoa(password), // NOTE: not real hashing — replace with bcrypt on a real backend
      monthlyIncome: 0,
      createdAt: new Date().toISOString(),
    };
    Storage.set(KEYS.USER, user);
    return { ok: true, user };
  },

  /** Login. Returns { ok, error } */
  login({ email, password }) {
    const user = Storage.get(KEYS.USER);
    if (!user) return { ok: false, error: 'No account found. Please register first.' };
    if (user.email !== email) return { ok: false, error: 'Email not found.' };
    if (user.passwordHash !== btoa(password)) return { ok: false, error: 'Incorrect password.' };
    Storage.set(KEYS.USER, user);
    return { ok: true, user };
  },

  /** Update user profile fields */
  update(fields) {
    const user = this.currentUser();
    if (!user) return;
    Storage.set(KEYS.USER, { ...user, ...fields });
  },

  /** Delete account and all data */
  deleteAccount() {
    Storage.clear();
  },

  /** Logout — in a real app, clear session token */
  logout() {
    Storage.remove(KEYS.USER);
    window.location.href = loginUrl();
  },
};

/* ─── Login URL helpers ────────────────────────────────────── */
function loginUrl() {
  const path = window.location.pathname;
  if (path.includes('/pages/') || path.includes('/Authenticator/')) {
    return '../index.php';
  }
  return 'index.php';
}

/* ─── Guard: Redirect to login if not authenticated ───────── */
function requireAuth() {
  if (!Auth.currentUser()) {
    window.location.href = loginUrl();
  }
}

/* ─── Categories ───────────────────────────────────────────── */
const Categories = {
  DEFAULT_ICONS: {
    Food:           '🍚',
    Transportation: '🚌',
    Rent:           '🏠',
    Leisure:        '🎮',
    Utilities:      '💡',
    Health:         '💊',
    School:         '📚',
    Other:          '📦',
  },

  getAll() {
    return Storage.get(KEYS.CATEGORIES) || [];
  },

  add({ name, icon = '📦', budgetLimit = null }) {
    const cats = this.getAll();
    const cat = {
      id: crypto.randomUUID(),
      name,
      icon,
      budgetLimit: budgetLimit ? parseFloat(budgetLimit) : null,
      createdAt: new Date().toISOString(),
    };
    cats.push(cat);
    Storage.set(KEYS.CATEGORIES, cats);
    return cat;
  },

  update(id, fields) {
    const cats = this.getAll().map(c =>
      c.id === id ? { ...c, ...fields } : c
    );
    Storage.set(KEYS.CATEGORIES, cats);
  },

  delete(id) {
    const cats = this.getAll().filter(c => c.id !== id);
    Storage.set(KEYS.CATEGORIES, cats);
    // Also delete related expenses
    const exps = Expenses.getAll().filter(e => e.categoryId !== id);
    Storage.set(KEYS.EXPENSES, exps);
  },
};

/* ─── Expenses ─────────────────────────────────────────────── */
const Expenses = {
  getAll() {
    return Storage.get(KEYS.EXPENSES) || [];
  },

  /** Add a new expense entry */
  add({ categoryId, amount, note = '', date = null }) {
    const expenses = this.getAll();
    const entry = {
      id: crypto.randomUUID(),
      categoryId,
      amount: parseFloat(amount),
      note,
      date: date || todayISO(),
      createdAt: new Date().toISOString(),
    };
    expenses.push(entry);
    Storage.set(KEYS.EXPENSES, expenses);
    return entry;
  },

  update(id, fields) {
    const expenses = this.getAll().map(e =>
      e.id === id ? { ...e, ...fields, amount: parseFloat(fields.amount || e.amount) } : e
    );
    Storage.set(KEYS.EXPENSES, expenses);
  },

  delete(id) {
    const expenses = this.getAll().filter(e => e.id !== id);
    Storage.set(KEYS.EXPENSES, expenses);
  },

  /** Filter by date range (ISO strings, inclusive) */
  getByRange(startDate, endDate) {
    return this.getAll().filter(e => e.date >= startDate && e.date <= endDate);
  },

  /** Filter by category id */
  getByCategory(categoryId) {
    return this.getAll().filter(e => e.categoryId === categoryId);
  },
};

/* ─── Budget Logic ─────────────────────────────────────────── */
const Budget = {
  /** Total spent from a list of expense entries */
  totalSpent(expenses) {
    return expenses.reduce((sum, e) => sum + e.amount, 0);
  },

  /** Remaining balance for current month */
  remainingBalance() {
    const user = Auth.currentUser();
    if (!user) return 0;
    const start = monthStartISO();
    const end   = monthEndISO();
    const monthExpenses = Expenses.getByRange(start, end);
    return user.monthlyIncome - this.totalSpent(monthExpenses);
  },

  /** Spent per category for current month */
  spentPerCategory() {
    const start = monthStartISO();
    const end   = monthEndISO();
    const monthExpenses = Expenses.getByRange(start, end);
    const cats = Categories.getAll();
    return cats.map(cat => {
      const catExpenses = monthExpenses.filter(e => e.categoryId === cat.id);
      const spent = this.totalSpent(catExpenses);
      const limit = cat.budgetLimit;
      const pct   = limit ? Math.min((spent / limit) * 100, 100) : null;
      const status = !limit ? 'none'
                   : pct >= 100 ? 'danger'
                   : pct >= 80  ? 'warning'
                   : 'ok';
      return { ...cat, spent, pct, status };
    });
  },

  /** Biggest expense category this month */
  biggestCategory() {
    const byCat = this.spentPerCategory();
    return byCat.sort((a, b) => b.spent - a.spent)[0] || null;
  },

  /** Check if user has logged any expense today */
  hasLoggedToday() {
    const today = todayISO();
    return Expenses.getAll().some(e => e.date === today);
  },

  /** Generate summary for a date range */
  summary(startDate, endDate) {
    const user = Auth.currentUser();
    const expenses = Expenses.getByRange(startDate, endDate);
    const cats = Categories.getAll();
    const totalSpent = this.totalSpent(expenses);
    const totalIncome = user?.monthlyIncome || 0;
    const totalSaved  = Math.max(totalIncome - totalSpent, 0);

    const byCategory = cats.map(cat => {
      const catExp = expenses.filter(e => e.categoryId === cat.id);
      return {
        ...cat,
        spent: this.totalSpent(catExp),
        entries: catExp.length,
      };
    }).filter(c => c.spent > 0);

    const biggest = [...byCategory].sort((a, b) => b.spent - a.spent)[0] || null;

    return { totalSpent, totalSaved, totalIncome, byCategory, biggest, startDate, endDate };
  },
};

/* ─── Date Utilities ───────────────────────────────────────── */
function todayISO() {
  return new Date().toISOString().split('T')[0];
}
function monthStartISO() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`;
}
function monthEndISO() {
  const d = new Date();
  const last = new Date(d.getFullYear(), d.getMonth() + 1, 0);
  return last.toISOString().split('T')[0];
}
function nDaysAgoISO(n) {
  const d = new Date();
  d.setDate(d.getDate() - n);
  return d.toISOString().split('T')[0];
}
function weekStartISO() {
  const d = new Date();
  const day = d.getDay(); // 0=Sun
  d.setDate(d.getDate() - day);
  return d.toISOString().split('T')[0];
}
function formatDate(isoStr) {
  return new Date(isoStr).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
}

/* ─── Currency Formatter ───────────────────────────────────── */
function formatPeso(amount) {
  return '₱' + Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/* ─── Toast Notification ───────────────────────────────────── */
function showToast(message, type = 'success') {
  const existing = document.querySelector('.toast');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  toast.style.cssText = `
    position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999;
    padding: 0.75rem 1.25rem; border-radius: 12px; font-size: 0.875rem;
    font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 500;
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    background: ${type === 'success' ? '#1D9E75' : type === 'error' ? '#E24B4A' : '#EF9F27'};
    color: white; animation: slideUp 0.25s ease;
  `;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

/* ─── Confirm Dialog ───────────────────────────────────────── */
function confirmAction(message, onConfirm) {
  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.innerHTML = `
    <div class="modal" style="max-width:380px">
      <h3 style="font-family:'Plus Jakarta Sans',sans-serif; font-weight:700; margin-bottom:0.75rem;">Are you sure?</h3>
      <p style="color:#888780; font-size:0.9rem; margin-bottom:1.5rem;">${message}</p>
      <div class="modal-footer">
        <button class="btn btn-outline" id="confirmCancel">Cancel</button>
        <button class="btn btn-danger" id="confirmOk">Delete</button>
      </div>
    </div>
  `;
  document.body.appendChild(backdrop);
  backdrop.querySelector('#confirmCancel').onclick = () => backdrop.remove();
  backdrop.querySelector('#confirmOk').onclick = () => { onConfirm(); backdrop.remove(); };
}

/* ─── Inject styles for toast animation ───────────────────── */
const toastStyle = document.createElement('style');
toastStyle.textContent = `@keyframes slideUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }`;
document.head.appendChild(toastStyle);
