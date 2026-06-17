/* ============================================================
   TIPid — Shared Navigation Renderer
   Call renderShell(pageId) in each app page to inject
   the sidebar and set the active link.
   ============================================================ */

const NAV_ITEMS = [
  { id: 'dashboard',  label: 'Dashboard',     icon: '🏠', href: 'dashboard.php' },
  { id: 'expenses',   label: 'Log Expense',    icon: '✏️', href: 'expenses.php' },
  { id: 'history',    label: 'History',        icon: '📋', href: 'history.php' },
  { id: 'categories', label: 'Categories',     icon: '🗂️', href: 'categories.php' },
  { id: 'summary',    label: 'Summary',        icon: '📊', href: 'summary.php' },
  { id: 'settings',   label: 'Settings',       icon: '⚙️', href: 'settings.php' },
];

function renderShell(activePage) {
  // Require auth
  requireAuth();

  const user = Auth.currentUser();

  const navHTML = NAV_ITEMS.map(item => `
    <a href="${item.href}" class="nav-link ${activePage === item.id ? 'active' : ''}">
      <span class="nav-icon">${item.icon}</span>
      ${item.label}
    </a>
  `).join('');

  const sidebar = document.getElementById('sidebar');
  if (sidebar) {
    sidebar.innerHTML = `
      <div class="sidebar-logo">TIPid <span>budget tracker</span></div>
      <nav>${navHTML}</nav>
      <div style="margin-top:auto; padding-top:1rem; border-top:1px solid var(--color-border);">
        <div style="padding:0.5rem 0.75rem; font-size:0.85rem; font-weight:600; color:var(--color-text);">${user.name}</div>
        <div style="padding:0 0.75rem; font-size:0.75rem; color:var(--color-text-muted); margin-bottom:0.75rem;">${user.email}</div>
        <button class="btn btn-outline btn-sm" style="width:100%;" onclick="Auth.logout()">Sign out</button>
      </div>
    `;
  }
}
