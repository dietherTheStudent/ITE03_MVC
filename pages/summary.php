<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Summary</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .period-tabs {
      display: flex; gap: 0.5rem; margin-bottom: 2rem;
    }
    .period-tab {
      padding: 0.45rem 1.1rem; border-radius: 999px;
      border: 1.5px solid var(--color-border);
      font-size: 0.85rem; font-weight: 600; cursor: pointer;
      background: var(--color-surface); color: var(--color-text-muted);
      transition: all 0.15s;
    }
    .period-tab.active {
      background: var(--tipid-green); border-color: var(--tipid-green);
      color: #fff;
    }
    .chart-wrap {
      position: relative; max-width: 400px; margin: 0 auto 1.5rem;
    }
    .cat-breakdown-row {
      display: flex; align-items: center; justify-content: space-between;
      padding: 0.65rem 0;
      border-bottom: 1px solid var(--gray-100);
      font-size: 0.9rem;
    }
    .cat-breakdown-row:last-child { border-bottom: none; }
    .vs-limit {
      font-size: 0.75rem;
      color: var(--color-text-muted);
      margin-top: 0.15rem;
    }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-header">
      <h1 class="page-title">Spending summary 📊</h1>
      <p class="page-subtitle">Visual breakdown of your habits</p>
    </div>

    <!-- Period Tabs -->
    <div class="period-tabs">
      <button class="period-tab" onclick="setPeriod('3day', this)">3 Days</button>
      <button class="period-tab" onclick="setPeriod('week', this)">This Week</button>
      <button class="period-tab active" onclick="setPeriod('month', this)">This Month</button>
    </div>

    <!-- Stats -->
    <div class="grid-3 gap-md" style="margin-bottom:2rem;">
      <div class="stat-card">
        <div class="stat-label">Total spent</div>
        <div class="stat-value" id="statSpent">₱0</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total saved</div>
        <div class="stat-value" id="statSaved">₱0</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Biggest category</div>
        <div class="stat-value" style="font-size:1.1rem;" id="statBiggest">—</div>
      </div>
    </div>

    <div class="grid-2 gap-md">
      <!-- Pie Chart -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">Spending breakdown</span>
        </div>
        <div class="chart-wrap">
          <canvas id="pieChart" height="280"></canvas>
        </div>
        <p id="noChartData" style="text-align:center; color:var(--color-text-muted); font-size:0.85rem; display:none;">
          No expenses in this period.
        </p>
      </div>

      <!-- Bar Chart: Actual vs Limit -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">Actual vs budget limit</span>
        </div>
        <canvas id="barChart" height="280"></canvas>
        <p id="noBarData" style="text-align:center; color:var(--color-text-muted); font-size:0.85rem; display:none;">
          No categories with limits set.
        </p>
      </div>
    </div>

    <!-- Category Breakdown Table -->
    <div class="card" style="margin-top:1.5rem;">
      <div class="card-header">
        <span class="card-title">By category</span>
      </div>
      <div id="catBreakdown">
        <p style="color:var(--color-text-muted); font-size:0.85rem;">No data.</p>
      </div>
    </div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="../public/js/app-db.js"></script>
<script src="../public/js/nav.js"></script>
<script>
  renderShell('summary');

  let pieChart = null;
  let barChart = null;
  let activePeriod = 'month';
  let allCats = [];

  const COLORS = [
    '#1D9E75','#EF9F27','#7F77DD','#D85A30','#378ADD',
    '#639922','#D4537E','#888780','#E24B4A','#0F6E56',
  ];

  (async () => {
    allCats = await Categories.getAll();
  })();

  function getDateRange(period) {
    const today = todayISO();
    if (period === '3day')  return { start: nDaysAgoISO(2), end: today };
    if (period === 'week')  return { start: weekStartISO(), end: today };
    return { start: monthStartISO(), end: monthEndISO() };
  }

  async function setPeriod(period, el) {
    activePeriod = period;
    document.querySelectorAll('.period-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    await renderSummary();
  }

  async function renderSummary() {
    const { start, end } = getDateRange(activePeriod);
    const s = await Budget.summary(start, end);

    document.getElementById('statSpent').textContent   = formatPeso(s.totalSpent);
    document.getElementById('statSaved').textContent   = formatPeso(s.totalSaved);
    document.getElementById('statBiggest').textContent = s.biggest
      ? s.biggest.icon + ' ' + s.biggest.name
      : '—';

    renderPie(s.byCategory);
    renderBar(s.byCategory);
    renderBreakdown(s.byCategory, s.totalSpent);
  }

  function renderPie(byCategory) {
    const ctx = document.getElementById('pieChart').getContext('2d');
    const noDataEl = document.getElementById('noChartData');

    if (pieChart) pieChart.destroy();

    if (!byCategory || byCategory.length === 0) {
      noDataEl.style.display = 'block';
      document.getElementById('pieChart').style.display = 'none';
      return;
    }
    noDataEl.style.display = 'none';
    document.getElementById('pieChart').style.display = 'block';

    pieChart = new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: byCategory.map(c => c.icon + ' ' + c.name),
        datasets: [{
          data: byCategory.map(c => c.spent),
          backgroundColor: COLORS.slice(0, byCategory.length),
          borderWidth: 2,
          borderColor: '#fff',
        }],
      },
      options: {
        cutout: '58%',
        plugins: {
          legend: { position: 'bottom', labels: { font: { family: 'Plus Jakarta Sans' }, padding: 14 } },
          tooltip: {
            callbacks: {
              label: ctx => ' ' + formatPeso(ctx.raw),
            },
          },
        },
      },
    });
  }

  function renderBar(byCategory) {
    const ctx = document.getElementById('barChart').getContext('2d');
    const noDataEl = document.getElementById('noBarData');

    if (barChart) barChart.destroy();

    const withLimits = byCategory.filter(c => c.budgetLimit);
    if (!withLimits.length) {
      noDataEl.style.display = 'block';
      document.getElementById('barChart').style.display = 'none';
      return;
    }
    noDataEl.style.display = 'none';
    document.getElementById('barChart').style.display = 'block';

    barChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: withLimits.map(c => c.name),
        datasets: [
          {
            label: 'Spent',
            data: withLimits.map(c => c.spent),
            backgroundColor: '#1D9E75',
            borderRadius: 6,
          },
          {
            label: 'Limit',
            data: withLimits.map(c => c.budgetLimit),
            backgroundColor: '#D3D1C7',
            borderRadius: 6,
          },
        ],
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom', labels: { font: { family: 'Plus Jakarta Sans' } } },
          tooltip: {
            callbacks: { label: ctx => ' ' + formatPeso(ctx.raw) },
          },
        },
        scales: {
          y: {
            ticks: { callback: v => '₱' + v.toLocaleString() },
            grid: { color: 'rgba(0,0,0,0.05)' },
          },
          x: { grid: { display: false } },
        },
      },
    });
  }

  function renderBreakdown(byCategory, totalSpent) {
    const el = document.getElementById('catBreakdown');
    if (!byCategory || byCategory.length === 0) {
      el.innerHTML = '<p style="color:var(--color-text-muted); font-size:0.85rem;">No data for this period.</p>';
      return;
    }

    el.innerHTML = byCategory
      .sort((a, b) => b.spent - a.spent)
      .map((c, i) => {
        const pct = totalSpent > 0 ? ((c.spent / totalSpent) * 100).toFixed(1) : 0;
        return `
          <div class="cat-breakdown-row">
            <div>
              <div style="font-weight:600;">${c.icon} ${c.name}</div>
              ${c.budgetLimit
                ? `<div class="vs-limit">Limit: ${formatPeso(c.budgetLimit)} — ${c.spent > c.budgetLimit ? '⚠️ over by ' + formatPeso(c.spent - c.budgetLimit) : 'within limit'}</div>`
                : '<div class="vs-limit">No limit set</div>'}
            </div>
            <div style="text-align:right;">
              <div style="font-weight:700;">${formatPeso(c.spent)}</div>
              <div class="vs-limit">${pct}% of total</div>
            </div>
          </div>
        `;
      }).join('');
  }

  // Initial render
  renderSummary();
</script>
</body>
</html>
