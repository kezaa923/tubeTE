<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — ContractMgmt</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN"
        crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-light">

<div class="container">
  <div class="row justify-content-center min-vh-100 align-items-center">
    <div class="col-md-5 col-lg-4">

      <!-- Logo/Header -->
      <div class="text-center mb-4">
        <div class="login-icon mb-3">
          <i class="bi bi-file-earmark-lock2-fill text-primary" style="font-size:3rem;"></i>
        </div>
        <h4 class="fw-bold text-primary">ContractMgmt</h4>
        <p class="text-muted small">Sistem Manajemen Kontrak Supplier &amp; Distributor</p>
      </div>

      <!-- Card Login -->
      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <h5 class="card-title mb-4 text-center">Masuk ke Akun Anda</h5>

          <?php if (!empty($error)): ?>
          <div class="alert alert-danger alert-sm py-2 px-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= Security::e($error) ?>
          </div>
          <?php endif; ?>

          <form method="POST" action="/login.php" novalidate id="loginForm">
            <?= $csrfField ?>

            <div class="mb-3">
              <label for="username" class="form-label fw-semibold">Username</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text"
                       class="form-control"
                       id="username"
                       name="username"
                       maxlength="50"
                       autocomplete="username"
                       required
                       placeholder="Masukkan username">
              </div>
            </div>

            <div class="mb-4">
              <label for="password" class="form-label fw-semibold">Password</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password"
                       class="form-control"
                       id="password"
                       name="password"
                       maxlength="100"
                       autocomplete="current-password"
                       required
                       placeholder="Masukkan password">
                <button class="btn btn-outline-secondary" type="button" id="togglePass" tabindex="-1">
                  <i class="bi bi-eye" id="eyeIcon"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-semibold" id="btnLogin">
              <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
            </button>
          </form>
        </div>
      </div>

      <!-- Demo Credentials -->
      <div class="card mt-3 border-0 bg-info bg-opacity-10">
        <div class="card-body py-2 px-3">
          <p class="small mb-1 fw-semibold text-info"><i class="bi bi-info-circle me-1"></i>Akun Demo</p>
          <p class="small mb-0 text-muted">Admin: <code>admin</code> | Supplier: <code>sup01</code> | Distributor: <code>dis01</code></p>
          <p class="small mb-0 text-muted">Password: <code>P@ssw0rd123!</code></p>
        </div>
      </div>

      <p class="text-center text-muted small mt-3">
        <i class="bi bi-shield-lock-fill text-success me-1"></i>
        Koneksi terenkripsi &amp; aman
      </p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL"
        crossorigin="anonymous"></script>
<script>
// Toggle password visibility
document.getElementById('togglePass').addEventListener('click', function () {
  const pwd  = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  if (pwd.type === 'password') {
    pwd.type = 'text';
    icon.classList.replace('bi-eye', 'bi-eye-slash');
  } else {
    pwd.type = 'password';
    icon.classList.replace('bi-eye-slash', 'bi-eye');
  }
});

// Disable submit setelah klik (anti double submit)
document.getElementById('loginForm').addEventListener('submit', function () {
  const btn = document.getElementById('btnLogin');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
});
</script>
</body>
</html>
