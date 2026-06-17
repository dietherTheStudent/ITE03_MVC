<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TIPid — Login</title>
  <link rel="stylesheet" href="public/css/style.css" />
  <style>
    .divider { text-align:center; color:var(--color-text-muted); font-size:0.8rem; margin:1rem 0; }
    .auth-switch { text-align:center; font-size:0.875rem; color:var(--color-text-muted); margin-top:1.25rem; }
    .auth-switch a { color:var(--tipid-green); font-weight:600; }
    .brand-accent { color:var(--tipid-green); }
    .loading { opacity: 0.6; pointer-events: none; }
  </style>
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">TIPid 💚</div>
    <p class="auth-tagline">Your friendly budget companion</p>

    <form id="loginForm" novalidate>
      <div class="form-group">
        <label class="form-label" for="email">Email address</label>
        <input type="email" id="email" class="form-input" placeholder="you@email.com" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" class="form-input" placeholder="••••••••" required />
      </div>
      <p id="loginError" class="form-error" style="margin-bottom:0.75rem; display:none;"></p>
      <button type="submit" class="btn btn-primary btn-full" id="loginBtn">Sign in</button>
    </form>

    <div class="divider">— or —</div>
    <p class="auth-switch">No account yet? <a href="Authenticator/register.php">Create one free</a></p>
  </div>

  <script src="public/js/app-db.js"></script>
  <script>
    // Wait for app-db.js to load by checking if Auth exists
    function initLoginForm() {
      if (typeof Auth === 'undefined') {
        // Auth not loaded yet, try again
        setTimeout(initLoginForm, 100);
        return;
      }

      // If already logged in, go to dashboard
      if (Auth.currentUser()) {
        window.location.href = 'pages/dashboard.php';
      }

      document.getElementById('loginForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const email    = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const errEl    = document.getElementById('loginError');
        const btn      = document.getElementById('loginBtn');

        btn.disabled = true;
        btn.textContent = 'Signing in...';
        errEl.style.display = 'none';

        const result = await Auth.login({ email, password });
        
        if (result.ok) {
          window.location.href = 'pages/dashboard.php';
        } else {
          errEl.textContent = result.error;
          errEl.style.display = 'block';
          btn.disabled = false;
          btn.textContent = 'Sign in';
        }
      });
    }

    // Start initialization when DOM is ready
    document.addEventListener('DOMContentLoaded', initLoginForm);
    // Or immediately if already loaded
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initLoginForm);
    } else {
      initLoginForm();
    }
  </script>
</body>
</html>
