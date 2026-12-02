<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/brand.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Staff Portal — <?php echo htmlspecialchars($HOTEL_NAME); ?></title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body class="auth-bg">
  <div id="toastContainer" class="toast-container"></div>

  <div class="auth-card">
    <div class="auth-brand">
      <div class="badge-icon"><?php echo $HOTEL_ICON; ?></div>
      <h2><?php echo htmlspecialchars($HOTEL_NAME); ?></h2>
      <p><?php echo htmlspecialchars($HOTEL_TAGLINE); ?></p>
    </div>

    <form id="loginForm">
      <div class="form-group">
        <label for="usernameOrEmail">Username or Email Address</label>
        <input
          type="text"
          id="usernameOrEmail"
          class="form-control"
          placeholder="admin or admin@hotel.com"
          required
          autocomplete="username"
        />
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="password-wrapper">
          <input
            type="password"
            id="password"
            class="form-control"
            placeholder="••••••••"
            required
            autocomplete="current-password"
          />
          <button type="button" id="togglePasswordBtn" class="password-toggle" title="Show/Hide Password">
            👁️
          </button>
        </div>
      </div>

      <button type="submit" id="submitBtn" class="btn btn-primary btn-block" style="padding: 12.5px;">
        <span>Sign In to Portal</span>
      </button>
    </form>

    <div class="demo-box">
      <div>
        <strong>Quick Staff Access:</strong><br />
        User: <code>admin</code> &nbsp;|&nbsp; Pass: <code>Admin@123</code>
      </div>
      <button type="button" id="fillDemoBtn" class="btn btn-gold btn-sm" style="white-space: nowrap;">
        ⚡ Auto-Fill
      </button>
    </div>

    <div class="auth-footer">
      New staff member? <a href="register.php">Create an account</a>
    </div>
  </div>

  <script>
    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    const passwordInput = document.getElementById('password');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const fillDemoBtn = document.getElementById('fillDemoBtn');

    togglePasswordBtn.addEventListener('click', () => {
      const isPass = passwordInput.type === 'password';
      passwordInput.type = isPass ? 'text' : 'password';
      togglePasswordBtn.textContent = isPass ? '🔒' : '👁️';
    });

    fillDemoBtn.addEventListener('click', () => {
      document.getElementById('usernameOrEmail').value = 'admin';
      passwordInput.value = 'Admin@123';
      showToast('Credentials Ready', 'Click "Sign In to Portal" to enter the dashboard.', 'info');
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span>Signing In...</span>';

      const usernameOrEmail = document.getElementById('usernameOrEmail').value.trim();
      const password = passwordInput.value;

      try {
        const res = await fetch('api/login.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ usernameOrEmail, password })
        });
        const data = await res.json();

        if (data.success) {
          showToast('Welcome Back!', 'Authentication verified. Opening dashboard...', 'success');
          setTimeout(() => {
            window.location.href = 'dashboard.php';
          }, 450);
        } else {
          showToast('Authentication Failed', data.error || 'Invalid credentials.', 'error');
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<span>Sign In to Portal</span>';
        }
      } catch (err) {
        showToast('Connection Error', 'Unable to reach the server. Please try again.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<span>Sign In to Portal</span>';
      }
    });

    function showToast(title, message, type = 'info') {
      const container = document.getElementById('toastContainer');
      const toast = document.createElement('div');
      toast.className = `toast toast-${type}`;
      const iconMap = { success: '✅', error: '❌', info: 'ℹ️' };

      toast.innerHTML = `
        <div class="toast-icon">${iconMap[type] || 'ℹ️'}</div>
        <div class="toast-content">
          <div class="toast-title">${title}</div>
          <div class="toast-msg">${message}</div>
        </div>
      `;
      container.appendChild(toast);
      requestAnimationFrame(() => toast.classList.add('show'));
      setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
      }, 3500);
    }
  </script>
</body>
</html>
