<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Create Account</title>
  <link rel="stylesheet" href="../public/css/style.css" />
  <style>
    .auth-switch { text-align:center; font-size:0.875rem; color:var(--color-text-muted); margin-top:1.25rem; }
    .auth-switch a { color:var(--tipid-green); font-weight:600; }
  </style>
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">TIPid 💚</div>
    <p class="auth-tagline">Start tracking your spending today</p>

    <form id="registerForm" novalidate>
      <div class="form-group">
        <label class="form-label" for="name">Full name</label>
        <input type="text" id="name" class="form-input" placeholder="Juan dela Cruz" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="email">Email address</label>
        <input type="email" id="email" class="form-input" placeholder="you@email.com" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" class="form-input" placeholder="At least 6 characters" required />
        <span class="form-hint">Minimum 6 characters</span>
      </div>
      <p id="regError" class="form-error" style="margin-bottom:0.75rem; display:none;"></p>
      <button type="submit" class="btn btn-primary btn-full" id="regBtn">Create account</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="../index.php">Sign in</a></p>
  </div>

  <script src="../public/js/app-db.js" defer></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (Auth && Auth.currentUser()) {
        window.location.href = '../pages/dashboard.php';
      }

      document.getElementById('registerForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const name     = document.getElementById('name').value.trim();
        const email    = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const errEl    = document.getElementById('regError');
        const btn      = document.getElementById('regBtn');

        btn.disabled = true;
        btn.textContent = 'Creating account...';
        errEl.style.display = 'none';

        const result = await Auth.register({ name, email, password });
        if (result.ok) {
          // Go to onboarding to set income + categories
          window.location.href = '../pages/onboarding.php';
        } else {
          errEl.textContent = result.error;
          errEl.style.display = 'block';
          btn.disabled = false;
          btn.textContent = 'Create account';
        }
      });
    });
  </script>
</body>
</html>
