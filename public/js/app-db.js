/* ============================================================
   TIPid — Core JavaScript (Database-Backed)
   Handles: Storage, Auth State, Budget Logic, Utilities
   ============================================================ */

'use strict';

/* ─── Base API URL ─────────────────────────────────────────── */
// Determine API base path based on current location
const API_BASE = (() => {
  const path = window.location.pathname;
  if (path.includes('/Authenticator/') || path.includes('/pages/')) {
    return '../api';
  }
  return './api';
})();

/* ─── Storage Keys (for session-only data) ───────────────── */
const KEYS = {
  USER:       'tipid_user',
  CATEGORIES: 'tipid_categories',
  EXPENSES:   'tipid_expenses',
  SETTINGS:   'tipid_settings',
};

/* ─── Session Storage Helpers ──────────────────────────────── */
const Storage = {
  get(key) {
    try { return JSON.parse(sessionStorage.getItem(key)); }
    catch { return null; }
  },
  set(key, value) {
    sessionStorage.setItem(key, JSON.stringify(value));
  },
  remove(key) {
    sessionStorage.removeItem(key);
  },
  clear() {
    Object.values(KEYS).forEach(k => sessionStorage.removeItem(k));
  },
};

/* ─── API Helper ───────────────────────────────────────────── */
async function apiCall(endpoint, action, method = 'POST', body = null) {
  const url = `${API_BASE}/${endpoint}.php?action=${action}`;
  
  try {
    const options = {
      method: method,
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include', // Include cookies for sessions
    };
    
    if (body) {
      options.body = JSON.stringify(body);
    }
    
    const response = await fetch(url, options);
    const data = await response.json();
    
    return data;
  } catch (error) {
    console.error('API call error:', error);
    return { ok: false, error: 'Network error. Please check your connection.' };
  }
}

/* ─── Auth ─────────────────────────────────────────────────── */
const Auth = {
  /** Return current logged-in user from session storage */
  currentUser() {
    return Storage.get(KEYS.USER);
  },

  /** Register a new user. Returns { ok, error } */
  async register({ name, email, password }) {
    if (!name || !email || !password) return { ok: false, error: 'All fields are required.' };
    if (password.length < 6) return { ok: false, error: 'Password must be at least 6 characters.' };

    const result = await apiCall('auth', 'register', 'POST', { name, email, password });
    
    if (result.ok) {
      Storage.set(KEYS.USER, result.user);
    }
    
    return result;
  },

  /** Login. Returns { ok, error } */
  async login({ email, password }) {
    if (!email || !password) return { ok: false, error: 'Email and password are required.' };
    
    const result = await apiCall('auth', 'login', 'POST', { email, password });
    
    if (result.ok) {
      Storage.set(KEYS.USER, result.user);
    }
    
    return result;
  },

  /** Update user profile fields */
  async update(fields) {
    const user = this.currentUser();
    if (!user) return;
    
    const result = await apiCall('user', 'updateProfile', 'POST', fields);
    
    if (result.ok) {
      Storage.set(KEYS.USER, { ...user, ...fields });
    }
    
    return result;
  },

  /** Delete account and all data */
  async deleteAccount() {
    const result = await apiCall('user', 'deleteAccount', 'POST');
    
    if (result.ok) {
      Storage.clear();
    }
    
    return result;
  },

  /** Logout */
  async logout() {
    await apiCall('auth', 'logout', 'GET');
    Storage.clear();
    window.location.href = loginUrl();
  },

  /** Change password */
  async changePassword({ currentPassword, newPassword, confirmPassword }) {
    return await apiCall('user', 'changePassword', 'POST', {
      currentPassword,
      newPassword,
      confirmPassword,
    });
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

  async getAll() {
    // Try cache first
    const cached = Storage.get(KEYS.CATEGORIES);
    if (cached) return cached;
    
    const result = await apiCall('categories', 'getAll', 'GET');
    
    if (result.ok) {
      Storage.set(KEYS.CATEGORIES, result.categories);
      return result.categories;
    }
    
    return [];
  },

  async add({ name, icon = '📦', budgetLimit = null }) {
    const result = await apiCall('categories', 'add', 'POST', {
      name,
      icon,
      budgetLimit,
    });
    
    if (result.ok) {
      // Invalidate cache
      Storage.remove(KEYS.CATEGORIES);
      return result.category;
    }
    
    return null;
  },

  async update(id, fields) {
    const result = await apiCall('categories', 'update', 'POST', {
      id,
      ...fields,
    });
    
    if (result.ok) {
      Storage.remove(KEYS.CATEGORIES);
    }
    
    return result;
  },

  async delete(id) {
    const result = await apiCall('categories', 'delete', 'POST', { id });
    
    if (result.ok) {
      Storage.remove(KEYS.CATEGORIES);
      Storage.remove(KEYS.EXPENSES);
    }
    
    return result;
  },
};

/* ─── Expenses ─────────────────────────────────────────────── */
const Expenses = {
  async getAll() {
    // Try cache first
    const cached = Storage.get(KEYS.EXPENSES);
    if (cached) return cached;
    
    const result = await apiCall('expenses', 'getAll', 'GET');
    
    if (result.ok) {
      Storage.set(KEYS.EXPENSES, result.expenses);
      return result.expenses;
    }
    
    return [];
  },

  /** Add a new expense entry */
  async add({ categoryId, amount, note = '', date = null }) {
    const result = await apiCall('expenses', 'add', 'POST', {
      categoryId,
      amount,
      note,
      date: date || todayISO(),
    });
    
    if (result.ok) {
      Storage.remove(KEYS.EXPENSES);
      return result.expense;
    }
    
    return null;
  },

  async update(id, fields) {
    const result = await apiCall('expenses', 'update', 'POST', {
      id,
      ...fields,
    });
    
    if (result.ok) {
      Storage.remove(KEYS.EXPENSES);
    }
    
    return result;
  },

  async delete(id) {
    const result = await apiCall('expenses', 'delete', 'POST', { id });
    
    if (result.ok) {
      Storage.remove(KEYS.EXPENSES);
    }
    
    return result;
  },

  /** Filter by date range (ISO strings, inclusive) */
  async getByRange(startDate, endDate) {
    const expenses = await this.getAll();
    return expenses.filter(e => e.date >= startDate && e.date <= endDate);
  },

  /** Filter by category id */
  async getByCategory(categoryId) {
    const expenses = await this.getAll();
    return expenses.filter(e => e.categoryId === categoryId);
  },
};

/* ─── Budget Logic ─────────────────────────────────────────── */
const Budget = {
  /** Total spent from a list of expense entries */
  totalSpent(expenses) {
    return expenses.reduce((sum, e) => sum + e.amount, 0);
  },

  /** Spent per category for the current month */
  async spentPerCategory() {
    const expenses = await Expenses.getAll();
    const now = new Date();
    const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
    const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    
    const monthExpenses = expenses.filter(e => {
      const expDate = new Date(e.date);
      return expDate >= monthStart && expDate <= monthEnd;
    });
    
    const byCategory = {};
    monthExpenses.forEach(e => {
      if (!byCategory[e.categoryId]) {
        byCategory[e.categoryId] = { id: e.categoryId, name: e.categoryName, spent: 0 };
      }
      byCategory[e.categoryId].spent += e.amount;
    });
    
    return Object.values(byCategory);
  },

  /** Calculate if user is over budget for a category */
  async isOverBudget(categoryId, limit) {
    const catExpenses = await Expenses.getByCategory(categoryId);
    const now = new Date();
    const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
    const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    
    const monthSpent = catExpenses
      .filter(e => {
        const expDate = new Date(e.date);
        return expDate >= monthStart && expDate <= monthEnd;
      })
      .reduce((sum, e) => sum + e.amount, 0);
    
    return monthSpent > limit;
  },

  /** Get percentage spent of budget */
  async getPercentSpent(categoryId, limit) {
    const catExpenses = await Expenses.getByCategory(categoryId);
    const now = new Date();
    const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
    const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    
    const monthSpent = catExpenses
      .filter(e => {
        const expDate = new Date(e.date);
        return expDate >= monthStart && expDate <= monthEnd;
      })
      .reduce((sum, e) => sum + e.amount, 0);
    
    return limit > 0 ? Math.round((monthSpent / limit) * 100) : 0;
  },
};

/* ─── Utility Functions ────────────────────────────────────── */
function todayISO() {
  const today = new Date();
  return today.toISOString().split('T')[0];
}

function formatCurrency(amount) {
  return '₱' + parseFloat(amount).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function formatDate(dateStr) {
  const date = new Date(dateStr + 'T00:00:00');
  return date.toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
}

function getCurrentMonthRange() {
  const now = new Date();
  const start = new Date(now.getFullYear(), now.getMonth(), 1);
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
  return {
    start: start.toISOString().split('T')[0],
    end: end.toISOString().split('T')[0],
  };
}

function formatPeso(amount) {
  return formatCurrency(amount);
}

// Extended Budget functions
Budget.remainingBalance = async function() {
  const user = Auth.currentUser();
  const expenses = await Expenses.getAll();
  const now = new Date();
  const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
  const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
  
  const monthSpent = expenses
    .filter(e => {
      const expDate = new Date(e.date);
      return expDate >= monthStart && expDate <= monthEnd;
    })
    .reduce((sum, e) => sum + e.amount, 0);
  
  return user.monthlyIncome - monthSpent;
};

Budget.hasLoggedToday = async function() {
  const expenses = await Expenses.getAll();
  const today = todayISO();
  return expenses.some(e => e.date === today);
};

Budget.getSpentThisMonth = async function() {
  const expenses = await Expenses.getAll();
  const now = new Date();
  const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
  const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
  
  return expenses
    .filter(e => {
      const expDate = new Date(e.date);
      return expDate >= monthStart && expDate <= monthEnd;
    })
    .reduce((sum, e) => sum + e.amount, 0);
};

Budget.getCategoryStatus = async function(categoryId, budgetLimit) {
  const pct = await Budget.getPercentSpent(categoryId, budgetLimit);
  if (pct >= 100) return { status: 'danger', pct: Math.min(pct, 100) };
  if (pct >= 75) return { status: 'warning', pct };
  return { status: 'good', pct };
};

/* ─── UI Helper Functions ──────────────────────────────────── */
function monthStartISO() {
  const now = new Date();
  const start = new Date(now.getFullYear(), now.getMonth(), 1);
  return start.toISOString().split('T')[0];
}

function monthEndISO() {
  const now = new Date();
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
  return end.toISOString().split('T')[0];
}

function nDaysAgoISO(n) {
  const now = new Date();
  now.setDate(now.getDate() - n);
  return now.toISOString().split('T')[0];
}

function weekStartISO() {
  const now = new Date();
  const day = now.getDay();
  const diff = now.getDate() - day + (day === 0 ? -6 : 1);
  const start = new Date(now.setDate(diff));
  return start.toISOString().split('T')[0];
}

function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.style.cssText = `
    position: fixed; bottom: 20px; right: 20px; 
    background: ${type === 'error' ? '#EF5350' : '#4CAF50'};
    color: #fff; padding: 12px 20px; border-radius: 6px;
    font-weight: 600; font-size: 0.9rem; z-index: 999;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
  `;
  toast.textContent = message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function confirmAction(message, callback) {
  if (confirm(message)) {
    callback();
  }
}

// Summary calculation for date ranges
Budget.summary = async function(startDate, endDate) {
  const user = Auth.currentUser();
  const expenses = await Expenses.getAll();
  
  const rangeExpenses = expenses.filter(e => e.date >= startDate && e.date <= endDate);
  const totalSpent = rangeExpenses.reduce((sum, e) => sum + e.amount, 0);
  const totalSaved = Math.max(0, user.monthlyIncome - totalSpent);
  
  // Group by category
  const byCategory = {};
  rangeExpenses.forEach(e => {
    if (!byCategory[e.categoryId]) {
      byCategory[e.categoryId] = {
        id: e.categoryId,
        icon: e.icon,
        name: e.categoryName,
        spent: 0,
        budgetLimit: null,
      };
    }
    byCategory[e.categoryId].spent += e.amount;
  });
  
  // Get budget limits
  const cats = await Categories.getAll();
  Object.values(byCategory).forEach(cat => {
    const catInfo = cats.find(c => c.id === cat.id);
    if (catInfo) {
      cat.budgetLimit = catInfo.budgetLimit;
    }
  });
  
  const byCategoryArray = Object.values(byCategory).sort((a, b) => b.spent - a.spent);
  
  return {
    totalSpent,
    totalSaved,
    byCategory: byCategoryArray,
    biggest: byCategoryArray[0] || null,
  };
};
