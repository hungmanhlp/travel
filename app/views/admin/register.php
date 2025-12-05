<?php
$error = $_SESSION['register_error'] ?? null;
$success = $_SESSION['register_success'] ?? null;
unset($_SESSION['register_error'], $_SESSION['register_success']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký tài khoản - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: radial-gradient(circle at 20% 20%, rgba(255,170,76,0.25), transparent 35%),
                        radial-gradient(circle at 80% 0%, rgba(96,195,255,0.25), transparent 30%),
                        linear-gradient(145deg, #0b1c2c, #172f4e 45%, #1e365c);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #fff;
            font-family: "Inter", system-ui, -apple-system, sans-serif;
        }
        .register-box {
            width: 460px;
            background: rgba(12, 25, 45, 0.78);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 18px;
            padding: 36px;
            backdrop-filter: blur(12px);
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
        }
        .register-box h3 { text-align: center; font-weight: 800; margin-bottom: 10px; }
        .sub-title { text-align: center; color: #c1d7ff; margin-bottom: 20px; }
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
        .toggle-btn { border: none; background: transparent; color: #c9d6ff; }
    </style>
</head>
<body>
    <div class="register-box">
        <h3>Tạo tài khoản</h3>
        <p class="sub-title">Gia nhập cộng đồng TravelNews</p>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

        <form method="post" action="<?= url('register/save') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Họ tên</label>
                <input type="text" name="name" class="form-control" required placeholder="VD: Nguyễn Minh An">
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="you@example.com">
            </div>
            <div class="mb-3">
                <label class="form-label">Mật khẩu</label>
                <div class="input-group">
                    <input type="password" name="password" id="regPass" class="form-control" required minlength="6" placeholder="Mật khẩu">
                    <button type="button" class="toggle-btn input-group-text" data-toggle="regPass">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Xác nhận mật khẩu</label>
                <div class="input-group">
                    <input type="password" name="password_confirm" id="regPass2" class="form-control" required minlength="6" placeholder="Nhập lại mật khẩu">
                    <button type="button" class="toggle-btn input-group-text" data-toggle="regPass2">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <button class="btn btn-primary w-100 py-2">Đăng ký</button>
            <p class="text-center mt-3 mb-0"><a class="text-white" href="<?= url('login') ?>">← Đã có tài khoản? Đăng nhập</a></p>
        </form>
    </div>

    <script>
      document.querySelectorAll('[data-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const targetId = btn.getAttribute('data-toggle');
          const ip = document.getElementById(targetId);
          const icon = btn.querySelector('i');
          if (!ip) return;
          const isPwd = ip.type === 'password';
          ip.type = isPwd ? 'text' : 'password';
          if (icon) icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
      });
    </script>
</body>
</html>
