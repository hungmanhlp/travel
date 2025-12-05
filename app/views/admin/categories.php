<?php
$title = 'Chuyên mục - ' . APP_NAME;
?>

<section class="admin-card">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <p class="text-uppercase text-muted small mb-1">Kiến trúc nội dung</p>
      <h1 class="h4 mb-0">Chuyên mục</h1>
    </div>
  </div>

  <form class="row g-3 mb-4" method="post" action="<?= url('admin/category/save') ?>" id="categoryForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="categoryId">
    <div class="col-lg-4 col-sm-6">
      <label class="form-label">Tên chuyên mục</label>
      <input type="text" name="name" class="form-control bg-dark text-white" data-category-source placeholder="Ví dụ: Ẩm thực" required>
    </div>
    <div class="col-lg-4 col-sm-6">
      <label class="form-label">Slug</label>
      <input type="text" name="slug" class="form-control bg-dark text-white" data-category-slug placeholder="am-thuc" required>
    </div>
    <div class="col-lg-4 col-sm-12 d-flex align-items-end gap-2">
      <button class="btn btn-primary w-100" type="submit"><i class="bi bi-save"></i> Lưu chuyên mục</button>
      <button class="btn btn-outline-light" type="button" id="categoryReset">Mới</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Tên</th>
          <th>Slug</th>
          <th>Bài viết</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $cat): ?>
          <tr>
            <td><?= e($cat['name']) ?></td>
            <td class="text-muted small"><?= e($cat['slug']) ?></td>
            <td><?= (int)$cat['total_articles'] ?></td>
            <td class="text-end">
              <button class="btn btn-sm btn-outline-light" type="button"
                      data-edit-category
                      data-id="<?= $cat['id'] ?>"
                      data-name="<?= e($cat['name']) ?>"
                      data-slug="<?= e($cat['slug']) ?>">
                <i class="bi bi-pencil"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
