<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập quản trị - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            color: #f5f8ff;
            background: radial-gradient(circle at 20% 20%, rgba(255,170,76,0.25), transparent 35%),
                        radial-gradient(circle at 80% 0%, rgba(96,195,255,0.25), transparent 30%),
                        linear-gradient(135deg, #0b1c2c, #152f4a 45%, #1d3455);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: "Inter", system-ui, -apple-system, sans-serif;
        }
        .login-box {
            width: 420px;
            background: rgba(12, 25, 45, 0.78);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 18px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
            backdrop-filter: blur(12px);
            padding: 36px;
        }
        .login-box h3 {
            text-align: center;
            margin-bottom: 10px;
            font-weight: 800;
            letter-spacing: 0.3px;
        }
        .sub-title {
            text-align: center;
            color: #c1d7ff;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        .form-label { color: #d9e7ff; font-weight: 700; }
        .form-control {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            color: #f5f8ff;
        }
        .form-control:focus {
            border-color: #57c6ff;
            box-shadow: 0 0 0 0.2rem rgba(87,198,255,0.2);
            background: rgba(255,255,255,0.12);
        }
        .form-control::placeholder { color: rgba(255,255,255,0.65); }
        .btn-primary {
            background: linear-gradient(135deg, #ff9f43, #ff6b6b);
            border: none;
            font-weight: 800;
        }
        .btn-primary:hover { filter: brightness(1.05); }
        .toggle-btn {
            border: none;
            background: transparent;
            color: #c9d6ff;
        }
        .footer-link { color: #c1d7ff; text-decoration: none; }
        .footer-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-box">
        <h3>Đăng nhập quản trị</h3>
        <p class="sub-title">TravelNews CMS</p>
        <?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-danger py-2 text-center mb-3">
    Email hoặc mật khẩu không đúng.
  </div>
<?php endif; ?>

<?php if (!empty($_GET['denied'])): ?>
  <div class="alert alert-warning py-2 text-center mb-3">
    Bạn không có quyền truy cập trang quản trị.
  </div>
<?php endif; ?>

        <form method="post" action="<?= url('login') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="Email" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Mật khẩu</label>
                <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Mật khẩu" required>
                    <button type="button" class="toggle-btn input-group-text" id="togglePass">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">Đăng nhập</button>
        </form>

        <hr class="my-3 text-white">
        <div class="d-flex justify-content-between mb-2">
          <a class="footer-link" href="<?= url('password/forgot') ?>">Quên mật khẩu?</a>
          <a class="footer-link" href="<?= url('register') ?>">Đăng ký tài khoản</a>
        </div>
    </div>

    <script>
      const toggle = document.getElementById('togglePass');
      const pass = document.getElementById('password');
      const icon = toggle?.querySelector('i');
      toggle?.addEventListener('click', () => {
        if (!pass) return;
        const isPwd = pass.type === 'password';
        pass.type = isPwd ? 'text' : 'password';
        if (icon) icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
      });
    </script>
</body>
</html>
