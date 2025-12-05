<?php
$title   = 'Đăng bài viết - ' . APP_NAME;
$mediaGroup = 'draft-' . bin2hex(random_bytes(5));
$error   = $_SESSION['write_error'] ?? null;
$success = $_SESSION['write_success'] ?? null;
unset($_SESSION['write_error'], $_SESSION['write_success']);
?>

<section class="write-page">
  <div class="row g-4">
    <div class="col-lg-7">
      <h1 class="h3 mb-3">Chia sẻ trải nghiệm của bạn</h1>
      <p class="text-muted">Bài viết sau khi gửi sẽ được đội ngũ TravelNews duyệt và biên tập trước khi xuất bản.</p>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= url('write') ?>" enctype="multipart/form-data" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Tiêu đề</label>
          <input type="text" name="title" class="form-control" placeholder="VD: Review trekking Tà Năng Phan Dũng" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Slug (đường dẫn)</label>
          <input type="text" name="slug" class="form-control" placeholder="vd: review-ta-nang">
          <small class="text-muted">Chỉ dạng chữ thường, số và dấu gạch ngang.</small>
        </div>
        <div class="mb-3">
          <label class="form-label">Tóm tắt ngắn</label>
          <textarea name="excerpt" class="form-control" rows="3" placeholder="Tóm tắt 2-3 câu..."></textarea>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Chuyên mục</label>
            <select name="category_id" class="form-select" required>
              <option value="">-- Chọn --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Thời lượng đọc (phút)</label>
            <input type="number" name="reading_time" class="form-control" min="1" max="30">
          </div>
          <div class="col-md-3">
            <label class="form-label">Địa điểm</label>
            <input type="text" name="location" class="form-control" placeholder="TP.HCM, Hà Giang...">
          </div>
        </div>
        <div class="mb-3 mt-3">
          <label class="form-label">Ảnh bìa</label>
          <div class="cover-preview mb-2" data-cover-preview>
            <img src="<?= e(asset('img/placeholder.jpg')) ?>" alt="cover" class="w-100 rounded-3" style="object-fit:cover;max-height:200px;" data-placeholder="<?= e(asset('img/placeholder.jpg')) ?>">
          </div>
          <input type="file" name="cover_image" class="form-control" accept="image/*">
          <small class="text-muted">Ảnh dạng JPG/PNG, tối thiểu 1000px.</small>
        </div>
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center">
            <label class="form-label mb-0">Nội dung</label>
            <button class="btn btn-sm btn-outline-light" type="button" data-media-trigger data-target="#user-article-content">
              <i class="bi bi-image"></i> Chèn ảnh/video
            </button>
          </div>
          <textarea id="user-article-content" name="content" class="form-control" rows="12" placeholder="Viết nội dung, xuống dòng bằng phím Enter. Nếu bạn dán iframe hoặc hình ảnh thì hệ thống sẽ hiển thị đúng." data-media-group="<?= e($mediaGroup) ?>" required></textarea>
          <small class="text-muted d-block mt-1">Để chèn video, hãy tải file MP4/WEBM lên bằng nút “Chèn ảnh/video”.</small>
        </div>
        <div class="text-end">
          <button class="btn btn-primary"><i class="bi bi-send"></i> Gửi bài</button>
        </div>
      </form>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm tips-card">
        <div class="card-body">
          <h5>Mẹo để được duyệt nhanh</h5>
          <ul class="small ps-3 mb-3">
            <li>Ảnh chất lượng rõ nét, không dính watermark.</li>
            <li>Nội dung tối thiểu 500 chữ, có kinh nghiệm thực tế.</li>
            <li>Không quảng cáo trá hình hay chứa thông tin sai lệch.</li>
          </ul>
          <p class="small text-muted mb-0">Sau khi duyệt, TravelNews sẽ thông báo qua email đăng ký. Bạn có thể chỉnh sửa bất cứ lúc nào trong trang tài khoản.</p>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include APP_PATH . '/views/partials/media_modal.php'; ?>
