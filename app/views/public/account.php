<?php
$title = 'Tài khoản - ' . APP_NAME;
?>

<section class="account-page">
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm bg-dark text-light">
        <div class="card-body text-center">
          <img src="<?= e($me['avatar'] ?: asset('img/avatar-default.png')) ?>" class="rounded-circle mb-3" style="width:120px;height:120px;object-fit:cover;">
          <h5 class="mb-1"><?= e($me['nickname'] ?: $me['name']) ?></h5>
          <p class="text-muted mb-1"><?= e($me['email']) ?></p>
          <span class="badge bg-secondary text-uppercase"><?= e($me['role']) ?></span>
        </div>
      </div>
      <div class="card mt-3 border-0 shadow-sm">
        <div class="card-body">
          <h6 class="mb-2">Liên kết nhanh</h6>
          <div class="list-group list-group-flush">
            <a class="list-group-item list-group-item-action" href="<?= url('saved') ?>"><i class="bi bi-bookmark-heart me-2"></i> Bài viết đã lưu</a>
            <a class="list-group-item list-group-item-action" href="<?= url('write') ?>"><i class="bi bi-pen me-2"></i> Viết bài chia sẻ</a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-bottom">
          <strong>Hồ sơ</strong>
        </div>
        <div class="card-body">
          <form method="post" action="<?= url('account/save') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Nickname</label>
              <input type="text" class="form-control" name="nickname" value="<?= e($me['nickname'] ?: $me['name']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Số điện thoại</label>
              <input type="text" class="form-control" name="phone" value="<?= e($me['phone'] ?: '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Giới thiệu ngắn</label>
              <textarea class="form-control" name="bio" rows="3" placeholder="Bạn là ai, thích phong cách du lịch nào?"><?= e($me['bio'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Avatar</label>
              <input type="file" class="form-control" name="avatar" accept="image/*">
              <small class="text-muted">Ảnh vuông 512px, định dạng JPG/PNG.</small>
            </div>
            <div class="text-end">
              <button class="btn btn-primary"><i class="bi bi-save"></i> Lưu thay đổi</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
