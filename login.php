<?php session_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Abadi Jaya 22</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="asset/login.css">
</head>
<body>
  <div class="login-container">
    <div class="login-card">
      <div class="login-header">
        <h1>Abadi Jaya 22</h1>
        <p>Silakan masuk ke dashboard</p>
      </div>

      <?php if (isset($_SESSION['error'])): ?>
        <div class="error-message">
          <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login_process.php" id="loginForm">
        <div class="form-group">
          <label for="username">Username</label>
          <input 
            type="text" 
            id="username" 
            name="username" 
            placeholder="Masukkan username" 
            required 
            autocomplete="username"
          >
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input 
            type="password" 
            id="password" 
            name="password" 
            placeholder="Masukkan password" 
            required 
            autocomplete="current-password"
          >
        </div>

        <button type="submit" name="login" class="btn-login" id="btnLogin">
          <span>MASUK</span>
        </button>

        <div class="form-footer">
          <a href="index.html">Kembali ke Beranda</a>
        </div>
      </form>
    </div>
  </div>

  <script>
    const form = document.getElementById('loginForm');
    const btn = document.getElementById('btnLogin');
    
    form.addEventListener('submit', function() {
      btn.classList.add('loading');
      btn.querySelector('span').textContent = 'MEMPROSES...';
    });

    document.getElementById('username').focus();
  </script>
</body>
</html>