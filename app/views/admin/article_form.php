<?php
$isEdit = !empty($row['id']);
$title  = ($isEdit ? 'Chỉnh sửa bài viết' : 'Viết bài mới') . ' - ' . APP_NAME;
$mediaGroup = $isEdit
    ? ('article-' . $row['id'])
    : ('draft-' . bin2hex(random_bytes(5)));
?>

<section class="admin-card">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <p class="text-uppercase text-muted small mb-1"><?= $isEdit ? 'Cập nhật' : 'Soạn thảo' ?></p>
      <h1 class="h4 mb-0"><?= $isEdit ? 'Chỉnh sửa bài' : 'Bài viết mới' ?></h1>
    </div>
    <a class="btn btn-outline-light" href="<?= url('admin/articles') ?>"><i class="bi bi-arrow-left"></i> Quay lại danh sách</a>
  </div>

  <form method="post" action="<?= url('admin/article/save') ?>" enctype="multipart/form-data" class="row g-4">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $row['id'] ?? '' ?>">

    <div class="col-lg-8">
      <div class="mb-3">
        <label class="form-label">Tiêu đề</label>
        <input type="text" name="title" class="form-control bg-dark text-white"
               value="<?= e($row['title'] ?? '') ?>" placeholder="Nhập tiêu đề truyền cảm hứng" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Slug</label>
        <input type="text" name="slug" class="form-control bg-dark text-white"
               value="<?= e($row['slug'] ?? '') ?>" placeholder="bai-viet-du-lich">
      </div>
      <div class="mb-3">
        <label class="form-label">Tóm tắt</label>
        <textarea name="excerpt" class="form-control bg-dark text-white" rows="3" placeholder="Mô tả ngắn gọn..."><?= e($row['excerpt'] ?? '') ?></textarea>
      </div>
      <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center">
          <label class="form-label mb-0">Nội dung</label>
          <button class="btn btn-sm btn-outline-light" type="button" data-media-trigger data-target="#admin-article-body">
            <i class="bi bi-image"></i> Chèn ảnh/video
          </button>
        </div>
        <textarea id="admin-article-body" name="body" class="form-control bg-dark text-white" rows="12" placeholder="Viết nội dung, xuống dòng bằng phím Enter..." data-media-group="<?= e($mediaGroup) ?>" required><?= e($row['content'] ?? '') ?></textarea>
        <small class="text-muted">Bạn có thể tải video MP4/WEBM lên qua nút chọn media.</small>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="mb-4">
        <label class="form-label">Ảnh bìa</label>
        <div class="cover-preview mb-2" data-cover-preview>
          <img src="<?= e($row['cover_image'] ?? asset('img/placeholder.jpg')) ?>" alt="cover" class="w-100 rounded-3" style="object-fit:cover;max-height:200px;" data-placeholder="<?= e(asset('img/placeholder.jpg')) ?>">
        </div>
        <?php if (!empty($row['cover_image'])): ?>
          <input type="hidden" name="old_cover" value="<?= e($row['cover_image']) ?>">
        <?php endif; ?>
        <input type="file" class="form-control bg-dark text-white" name="cover_image" accept="image/*">
      </div>

      <div class="mb-3">
        <label class="form-label">Chuyên mục</label>
        <select name="category_id" class="form-select bg-dark text-white">
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($row['category_id'] ?? null) == $cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Địa điểm</label>
          <input type="text" name="location" class="form-control bg-dark text-white" value="<?= e($row['location'] ?? '') ?>" placeholder="VD: Hà Giang">
        </div>
        <div class="col-md-6">
          <label class="form-label">Thời lượng đọc (phút)</label>
          <input type="number" name="reading_time" class="form-control bg-dark text-white" min="1" max="30" value="<?= e($row['reading_time'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label">Trạng thái</label>
        <select name="status" class="form-select bg-dark text-white">
          <option value="draft" <?= ($row['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Nháp</option>
          <option value="pending" <?= ($row['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
          <option value="published" <?= ($row['status'] ?? '') === 'published' ? 'selected' : '' ?>>Xuất bản</option>
        </select>
      </div>

      <div class="d-grid gap-2">
        <button class="btn btn-primary" type="submit">
          <i class="bi bi-save"></i> <?= $isEdit ? 'Cập nhật bài viết' : 'Xuất bản' ?>
        </button>
        <a class="btn btn-outline-light" href="<?= url('admin/articles') ?>">Hủy</a>
      </div>
    </div>
  </form>
</section>
