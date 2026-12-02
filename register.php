<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
require_once __DIR__ . '/config/brand.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Staff Registration — <?php echo htmlspecialchars($HOTEL_NAME); ?></title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body class="auth-bg">
  <div id="toastContainer" class="toast-container"></div>

  <div class="auth-card">
    <div class="auth-brand">
      <div class="badge-icon"><?php echo $HOTEL_ICON; ?></div>
      <h2><?php echo htmlspecialchars($HOTEL_NAME); ?></h2>
      <p>Create Front Desk & Management Account</p>
    </div>

    <form id="registerForm">
      <div class="form-group">
        <label for="username">Staff Username *</label>
        <input
          type="text"
          id="username"
          class="form-control"
          placeholder="e.g. zahid_staff"
          required
          autocomplete="username"
        />
      </div>

      <div class="form-group">
        <label for="email">Official Email Address *</label>
        <input
          type="email"
          id="email"
          class="form-control"
          placeholder="e.g. zahid@hotel.com"
          required
          autocomplete="email"
        />
      </div>

      <div class="form-group">
        <label for="password">Password (Minimum 6 Characters) *</label>
        <div class="password-wrapper">
          <input
            type="password"
            id="password"
            class="form-control"
            placeholder="••••••••"
            required
            minlength="6"
            autocomplete="new-password"
          />
          <button type="button" id="togglePasswordBtn" class="password-toggle" title="Show/Hide">
            👁️
          </button>
        </div>
      </div>

      <div class="form-group">
        <label for="confirmPassword">Confirm Password *</label>
        <input
          type="password"
          id="confirmPassword"
          class="form-control"
          placeholder="••••••••"
          required
          minlength="6"
          autocomplete="new-password"
        />
      </div>

      <button type="submit" id="submitBtn" class="btn btn-primary btn-block" style="padding: 12.5px;">
        <span>Create Staff Account</span>
      </button>
    </form>

    <div class="auth-footer">
      Already have an account? <a href="login.php">Sign In here</a>
    </div>
  </div>

  <script>
    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('submitBtn');
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirmPassword');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');

    togglePasswordBtn.addEventListener('click', () => {
      const isPass = passwordInput.type === 'password';
      passwordInput.type = isPass ? 'text' : 'password';
      confirmInput.type = isPass ? 'text' : 'password';
      togglePasswordBtn.textContent = isPass ? '🔒' : '👁️';
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const username = document.getElementById('username').value.trim();
      const email = document.getElementById('email').value.trim();
      const password = passwordInput.value;
      const confirmPassword = confirmInput.value;

      if (password !== confirmPassword) {
        showToast('Password Mismatch', 'The confirmation password does not match.', 'error');
        return;
      }

      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span>Creating Account...</span>';

      try {
        const res = await fetch('api/register.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ username, email, password })
        });
        const data = await res.json();

        if (data.success) {
          showToast('Account Created!', 'Registration complete. Redirecting to sign in...', 'success');
          setTimeout(() => {
            window.location.href = 'login.php';
          }, 900);
        } else {
          showToast('Registration Error', data.error || 'Failed to create account.', 'error');
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<span>Create Staff Account</span>';
        }
      } catch (err) {
        showToast('Connection Error', 'Failed to communicate with the server.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<span>Create Staff Account</span>';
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
