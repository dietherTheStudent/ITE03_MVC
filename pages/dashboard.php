<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Dashboard</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .checkin-banner {
      background: var(--tipid-green);
      color: #fff;
      border-radius: var(--radius-lg);
      padding: 1.25rem 1.5rem;
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 1.75rem;
    }
    .checkin-banner h3 { color: #fff; font-size: 1rem; margin-bottom: 0.15rem; }
    .checkin-banner p  { color: rgba(255,255,255,0.8); font-size: 0.85rem; }
    .cat-card {
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      padding: 1rem 1.25rem;
    }
    .cat-card-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem; }
    .cat-name { font-weight: 600; font-size: 0.9rem; }
    .cat-amounts { font-size: 0.8rem; color: var(--color-text-muted); margin-bottom: 0.4rem; }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-header flex-between">
      <div>
        <h1 class="page-title" id="greeting">Good morning! 👋</h1>
        <p class="page-subtitle" id="dateDisplay"></p>
      </div>
      <a href="expenses.php" class="btn btn-primary">+ Log Expense</a>
    </div>

    <!-- Daily Check-in Banner (shown only if not logged today) -->
    <div class="checkin-banner" id="checkinBanner" style="display:none;">
      <div>
        <h3>You haven't logged today yet!</h3>
        <p>How much did you spend today?</p>
      </div>
      <a href="expenses.php" class="btn" style="background:#fff; color:var(--tipid-green-dark); font-weight:700;">Log now →</a>
    </div>

    <!-- Stats Row -->
    <div class="grid-3 gap-md" style="margin-bottom:2rem;">
      <div class="stat-card">
        <div class="stat-label">Monthly income</div>
        <div class="stat-value" id="statIncome">₱0</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Spent this month</div>
        <div class="stat-value" id="statSpent">₱0</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Remaining balance</div>
        <div class="stat-value" id="statBalance">₱0</div>
        <div class="stat-sub" id="statBalanceSub"></div>
      </div>
    </div>

    <!-- Category Cards -->
    <div style="margin-bottom:1.25rem; display:flex; align-items:center; justify-content:space-between;">
      <h2 style="font-size:1.1rem;">Spending by category</h2>
      <a href="categories.php" style="font-size:0.85rem; color:var(--tipid-green);">Manage →</a>
    </div>
    <div class="grid-3 gap-md" id="categoryGrid">
      <p style="color:var(--color-text-muted); font-size:0.9rem;" id="noCatMsg">No categories yet. <a href="categories.php">Add some →</a></p>
    </div>

    <!-- Recent Expenses -->
    <div style="margin-top:2rem;">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem;">
        <h2 style="font-size:1.1rem;">Recent expenses</h2>
        <a href="history.php" style="font-size:0.85rem; color:var(--tipid-green);">View all →</a>
      </div>
      <div class="card" id="recentExpenses">
        <p style="color:var(--color-text-muted); font-size:0.9rem;">No expenses logged yet.</p>
      </div>
    </div>
  </main>
</div>

<script src="../public/js/app-db.js"></script>
<script src="../public/js/nav.js"></script>
<script>
  renderShell('dashboard');

  // Initialize dashboard data
  (async () => {
    const user = Auth.currentUser();

    /* --- Greeting & Date --- */
    const hour = new Date().getHours();
    const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    document.getElementById('greeting').textContent = `${greet}, ${user.name}! 👋`;
    document.getElementById('dateDisplay').textContent = new Date().toLocaleDateString('en-PH', {
      weekday: 'long', month: 'long', day: 'numeric', year: 'numeric'
    });

    /* --- Check-in Banner --- */
    if (!await Budget.hasLoggedToday()) {
      document.getElementById('checkinBanner').style.display = 'flex';
    }

    /* --- Stats --- */
    const income  = user.monthlyIncome;
    const spent   = await Budget.getSpentThisMonth();
    const balance = await Budget.remainingBalance();
    
    document.getElementById('statIncome').textContent  = formatPeso(income);
    document.getElementById('statSpent').textContent   = formatPeso(spent);
    document.getElementById('statBalance').textContent = formatPeso(balance);
    
    if (balance < 0) {
      document.getElementById('statBalanceSub').textContent = '⚠️ Over budget!';
      document.getElementById('statBalanceSub').style.color = 'var(--tipid-red)';
    }

    /* --- Category Cards --- */
    const cats = await Categories.getAll();
    const catData = await Budget.spentPerCategory();
    
    if (catData.length > 0) {
      const noCatMsg = document.getElementById('noCatMsg');
      if (noCatMsg) noCatMsg.remove();
      
      document.getElementById('categoryGrid').innerHTML = await Promise.all(catData.map(async cat => {
        let badge = 'On track';
        let badgeClass = 'badge-green';
        let pct = 0;
        
        if (cat.budgetLimit) {
          const status = await Budget.getCategoryStatus(cat.id, cat.budgetLimit);
          pct = status.pct;
          if (status.status === 'danger') {
            badge = 'Over limit';
            badgeClass = 'badge-red';
          } else if (status.status === 'warning') {
            badge = 'Near limit';
            badgeClass = 'badge-amber';
          }
        }
        
        const catInfo = cats.find(c => c.id === cat.id) || {};
        return `
          <div class="cat-card">
            <div class="cat-card-top">
              <span class="cat-name">${catInfo.icon || '📦'} ${cat.name}</span>
              <span class="badge ${badgeClass}">${badge}</span>
            </div>
            <div class="cat-amounts">
              ${formatPeso(cat.spent)} spent${cat.budgetLimit ? ' of ' + formatPeso(cat.budgetLimit) : ''}
            </div>
            ${cat.budgetLimit ? `
              <div class="progress-bar-wrap">
                <div class="progress-bar-fill ${badgeClass.replace('badge-', '')}" style="width:${pct}%;"></div>
              </div>
            ` : ''}
          </div>
        `;
      })).then(results => results.join(''));
    }

    /* --- Recent Expenses (last 5) --- */
    const expenses = await Expenses.getAll();
    const recent = expenses.slice(0, 5);

    if (recent.length > 0) {
      document.getElementById('recentExpenses').innerHTML = `
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>Category</th>
              <th>Note</th>
              <th style="text-align:right;">Amount</th>
            </tr>
          </thead>
          <tbody>
            ${recent.map(e => `
              <tr>
                <td>${formatDate(e.date)}</td>
                <td>${e.icon} ${e.categoryName}</td>
                <td style="color:var(--color-text-muted);">${e.note || '—'}</td>
                <td style="text-align:right; font-weight:600;">${formatPeso(e.amount)}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      `;
    }
  })();
</script>
</body>
</html>
