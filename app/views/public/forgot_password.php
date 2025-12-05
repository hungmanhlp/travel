<?php
$otpEmail = $otpEmail ?? '';
$showOtp = !empty($otpEmail);
$canChange = isset($_SESSION['user']) && (($_SESSION['user']['role'] ?? '') !== 'admin');
?>
<section class="py-5">
  <div class="d-flex justify-content-center">
    <div class="forgot-card p-4 shadow-lg">
      <h4 class="mb-3">Đổi mật khẩu</h4>
      <?php if (!empty($_SESSION['flash_err_change']) || !empty($_SESSION['flash_err'])): ?>
        <div class="alert alert-danger">
          <?= e($_SESSION['flash_err_change'] ?? $_SESSION['flash_err']); unset($_SESSION['flash_err_change'], $_SESSION['flash_err']); ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($_SESSION['flash_ok_change']) || !empty($_SESSION['flash_ok'])): ?>
        <div class="alert alert-success">
          <?= e($_SESSION['flash_ok_change'] ?? $_SESSION['flash_ok']); unset($_SESSION['flash_ok_change'], $_SESSION['flash_ok']); ?>
        </div>
      <?php endif; ?>

      <?php if ($canChange): ?>
        <form method="post" action="<?= url('account/password'); ?>" class="row g-3 mb-4 pb-3 border-bottom border-secondary">
          <?= csrf_field(); ?>
          <div class="col-12">
            <label class="form-label">Mật khẩu hiện tại</label>
            <div class="input-group">
              <input type="password" name="current_password" id="cp_current" class="form-control" required>
              <button type="button" class="toggle-btn input-group-text" data-toggle="cp_current"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Mật khẩu mới</label>
            <div class="input-group">
              <input type="password" name="new_password" id="cp_new" class="form-control" minlength="6" required>
              <button type="button" class="toggle-btn input-group-text" data-toggle="cp_new"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Xác nhận mật khẩu mới</label>
            <div class="input-group">
              <input type="password" name="confirm_password" id="cp_confirm" class="form-control" minlength="6" required>
              <button type="button" class="toggle-btn input-group-text" data-toggle="cp_confirm"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="col-12">
            <button class="btn btn-success w-100">Đổi mật khẩu</button>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-info mb-4 border-0">
          Đăng nhập tài khoản người dùng để đổi mật khẩu trực tiếp. Nếu quên mật khẩu, hãy dùng OTP bên dưới.
        </div>
      <?php endif; ?>

      <div class="mb-4 pb-3 border-bottom border-secondary">
        <h4 class="mb-1">Quên mật khẩu</h4>
        <p class="text-muted mb-3">Nhập email đã đăng ký để nhận mã OTP đặt lại mật khẩu.</p>
        <form method="post" action="<?= url('password/forgot'); ?>" class="row g-3">
          <?= csrf_field(); ?>
          <div class="col-12">
            <label class="form-label">Email đăng nhập</label>
            <input type="email" name="email" class="form-control" value="<?= e($otpEmail) ?>" placeholder="you@example.com" required>
          </div>
          <div class="col-12">
            <button class="btn btn-primary w-100">Gửi mã OTP</button>
          </div>
          <div class="col-12">
            <p class="text-muted small mb-0">Mã chỉ có hiệu lực 5 phút. Nếu không thấy email, hãy kiểm tra mục Spam/Quảng cáo.</p>
          </div>
        </form>
      </div>

      <?php if($showOtp): ?>
        <div id="otpSection" class="pt-2">
          <h5 class="mb-2">Nhập mã OTP</h5>
          <p class="text-muted mb-3">OTP đã gửi tới <strong><?= e($otpEmail); ?></strong>. Vui lòng nhập mã và tạo mật khẩu mới.</p>
          <form method="post" action="<?= url('password/reset-otp'); ?>" class="row g-3">
            <?= csrf_field(); ?>
            <input type="hidden" name="email" value="<?= e($otpEmail); ?>">
            <div class="col-md-6">
              <label class="form-label">Mã OTP</label>
              <input type="text" name="otp" maxlength="6" pattern="\d{6}" class="form-control" placeholder="VD: 123456" required id="otpInput">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mật khẩu mới</label>
              <div class="input-group">
                <input type="password" name="password" id="otp_new" class="form-control" minlength="6" required>
                <button type="button" class="toggle-btn input-group-text" data-toggle="otp_new"><i class="bi bi-eye"></i></button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Nhập lại mật khẩu</label>
              <div class="input-group">
                <input type="password" name="confirm" id="otp_confirm" class="form-control" minlength="6" required>
                <button type="button" class="toggle-btn input-group-text" data-toggle="otp_confirm"><i class="bi bi-eye"></i></button>
              </div>
            </div>
            <div class="col-12">
              <button class="btn btn-success w-100">Xác nhận đặt lại</button>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if(!empty($otpFocus)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const otpSection = document.getElementById('otpSection');
  if (otpSection) otpSection.scrollIntoView({behavior: 'smooth', block: 'center'});
  const otpInput = document.getElementById('otpInput');
  if (otpInput) { otpInput.focus(); otpInput.select(); }
});
</script>
<?php endif; ?>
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
