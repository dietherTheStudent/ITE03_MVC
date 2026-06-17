<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Settings</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .settings-section { max-width: 520px; margin-bottom: 2rem; }
    .section-divider {
      border: none; border-top: 1px solid var(--color-border);
      margin: 2rem 0;
    }
    .danger-zone {
      border: 1px solid var(--tipid-red);
      border-radius: var(--radius-lg);
      padding: 1.5rem;
      max-width: 520px;
    }
    .danger-zone h3 { color: var(--tipid-red); margin-bottom: 0.5rem; }
    .danger-zone p  { font-size: 0.875rem; margin-bottom: 1rem; }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-header">
      <h1 class="page-title">Settings ⚙️</h1>
      <p class="page-subtitle">Manage your account and preferences</p>
    </div>

    <!-- Profile Info -->
    <div class="settings-section">
      <h2 style="font-size:1.05rem; margin-bottom:1rem;">Account info</h2>
      <div class="card" style="padding:1rem 1.25rem;">
        <div style="display:flex; gap:1rem; align-items:center;">
          <div style="width:48px; height:48px; border-radius:50%; background:var(--tipid-green-light);
            display:flex; align-items:center; justify-content:center; font-size:1.2rem; font-weight:700;
            color:var(--tipid-green-dark);" id="avatarInitials">JD</div>
          <div>
            <div style="font-weight:700;" id="profileName">—</div>
            <div style="font-size:0.83rem; color:var(--color-text-muted);" id="profileEmail">—</div>
          </div>
        </div>
      </div>
    </div>

    <hr class="section-divider" />

    <!-- Monthly Income -->
    <div class="settings-section">
      <h2 style="font-size:1.05rem; margin-bottom:1rem;">Monthly income / allowance</h2>
      <div class="form-group">
        <label class="form-label">Amount (₱)</label>
        <input type="number" id="incomeInput" class="form-input" min="1" step="100" />
        <span class="form-hint">Your current monthly income or allowance</span>
      </div>
      <button class="btn btn-primary" onclick="saveIncome()">Save income</button>
    </div>

    <hr class="section-divider" />

    <!-- Change Password -->
    <div class="settings-section">
      <h2 style="font-size:1.05rem; margin-bottom:1rem;">Change password</h2>
      <div class="form-group">
        <label class="form-label">Current password</label>
        <input type="password" id="curPwd" class="form-input" placeholder="••••••••" />
      </div>
      <div class="form-group">
        <label class="form-label">New password</label>
        <input type="password" id="newPwd" class="form-input" placeholder="At least 6 characters" />
      </div>
      <div class="form-group">
        <label class="form-label">Confirm new password</label>
        <input type="password" id="confirmPwd" class="form-input" placeholder="Repeat new password" />
      </div>
      <p id="pwdError" class="form-error" style="display:none; margin-bottom:0.5rem;"></p>
      <button class="btn btn-primary" onclick="changePassword()">Update password</button>
    </div>

    <hr class="section-divider" />

    <!-- Danger Zone -->
    <div class="danger-zone">
      <h3>Danger zone ⚠️</h3>
      <p>Permanently delete your account and all your expense data. This cannot be undone.</p>
      <button class="btn btn-danger" onclick="deleteAccount()">Delete my account</button>
    </div>
  </main>
</div>

<script src="../public/js/app-db.js"></script>
<script src="../public/js/nav.js"></script>
<script>
  renderShell('settings');

  const user = Auth.currentUser();

  // Populate profile
  document.getElementById('profileName').textContent  = user.name;
  document.getElementById('profileEmail').textContent = user.email;
  document.getElementById('avatarInitials').textContent =
    user.name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
  document.getElementById('incomeInput').value = user.monthlyIncome || '';

  async function saveIncome() {
    const income = parseFloat(document.getElementById('incomeInput').value);
    if (!income || income < 1) {
      showToast('Please enter a valid income amount.', 'error'); return;
    }
    await Auth.update({ monthlyIncome: income });
    showToast('Income updated ✅');
  }

  async function changePassword() {
    const curPwd     = document.getElementById('curPwd').value;
    const newPwd     = document.getElementById('newPwd').value;
    const confirmPwd = document.getElementById('confirmPwd').value;
    const errEl      = document.getElementById('pwdError');

    if (!curPwd || !newPwd || !confirmPwd) {
      errEl.textContent = 'All password fields are required.';
      errEl.style.display = 'block'; return;
    }
    
    if (newPwd.length < 6) {
      errEl.textContent = 'New password must be at least 6 characters.';
      errEl.style.display = 'block'; return;
    }
    
    if (newPwd !== confirmPwd) {
      errEl.textContent = 'New passwords do not match.';
      errEl.style.display = 'block'; return;
    }

    const result = await Auth.changePassword({
      currentPassword: curPwd,
      newPassword: newPwd,
      confirmPassword: confirmPwd
    });

    if (result.ok) {
      errEl.style.display = 'none';
      document.getElementById('curPwd').value     = '';
      document.getElementById('newPwd').value     = '';
      document.getElementById('confirmPwd').value = '';
      showToast('Password updated ✅');
    } else {
      errEl.textContent = result.error || 'Failed to change password.';
      errEl.style.display = 'block';
    }
  }

  async function deleteAccount() {
    confirmAction('Your account and ALL your expense data will be permanently deleted. This cannot be undone.', async () => {
      const result = await Auth.deleteAccount();
      if (result.ok) {
        window.location.href = '../index.php';
      } else {
        showToast(result.error || 'Failed to delete account.', 'error');
      }
    });
  }
</script>
</body>
</html>
