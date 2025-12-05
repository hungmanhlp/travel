<?php
$title = 'Quản lý bài viết - ' . APP_NAME;
$statusCounts = $statusCounts ?? [];
$statusOptions = [
    'all'       => 'Tất cả',
    'published' => 'Xuất bản',
    'pending'   => 'Chờ duyệt',
    'draft'     => 'Nháp',
];
?>

<section class="admin-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <p class="text-uppercase text-muted small mb-1">TravelNews Studio</p>
      <h1 class="h4 mb-0">Bài viết</h1>
    </div>
    <a class="btn btn-primary" href="<?= url('admin/article/form') ?>"><i class="bi bi-plus-circle"></i> Thêm bài viết</a>
  </div>

  <form class="row g-3 mb-3" method="get" action="<?= url('admin/articles') ?>">
    <div class="col-lg-6">
      <div class="position-relative">
        <i class="bi bi-search position-absolute" style="left:14px;top:50%;transform:translateY(-50%);color:#9fb0d3;"></i>
        <input type="search" class="form-control bg-dark text-white ps-5" placeholder="Tìm theo tiêu đề hoặc slug" name="q" value="<?= e($keyword ?? '') ?>">
      </div>
    </div>
    <div class="col-lg-3 col-sm-6">
      <select class="form-select bg-dark text-white" name="status">
        <option value="">Tất cả trạng thái</option>
        <?php foreach ($statusOptions as $key => $label):
          if ($key === 'all') continue;
        ?>
          <option value="<?= $key ?>" <?= ($status ?? '') === $key ? 'selected' : '' ?>>
            <?= $label ?> (<?= $statusCounts[$key] ?? 0 ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-lg-3 col-sm-6">
      <button class="btn btn-outline-light w-100" type="submit">Lọc kết quả</button>
    </div>
  </form>

  <div class="pill-list mb-3">
    <?php foreach ($statusOptions as $key => $label):
      $value = $key === 'all' ? '' : $key;
      $count = $key === 'all'
        ? array_sum($statusCounts ?: [])
        : ($statusCounts[$key] ?? 0);
      $active = ($status ?? '') === $value;
    ?>
      <a class="pill <?= $active ? 'active' : '' ?>" href="<?= url('admin/articles' . ($value ? '?status=' . $value : '')) ?>">
        <?= $label ?> • <?= $count ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Tiêu đề</th>
          <th>Slug</th>
          <th>Chuyên mục</th>
          <th>Lượt tương tác</th>
          <th>Trạng thái</th>
          <th>Cập nhật</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <img src="<?= e($row['cover_image'] ?: asset('img/placeholder.jpg')) ?>" alt="" width="64" height="48" style="object-fit:cover;border-radius:12px;">
                  <div>
                    <a class="text-white text-decoration-none" href="<?= url('admin/article/form/' . $row['id']) ?>"><?= e($row['title']) ?></a>
                    <div class="small text-muted"><?= e($row['category'] ?? 'Chưa phân loại') ?></div>
                  </div>
                </div>
              </td>
              <td class="text-muted small"><?= e($row['slug']) ?></td>
              <td><?= e($row['category'] ?? '-') ?></td>
              <td class="small text-muted">
                <i class="bi bi-heart text-danger"></i> <?= (int)$row['like_count'] ?>
                &nbsp;·&nbsp;
                <i class="bi bi-chat-dots"></i> <?= (int)$row['comment_count'] ?>
              </td>
              <td><span class="badge-status <?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
              <td class="small text-muted"><?= $row['updated_at'] ? date('d/m/Y H:i', strtotime($row['updated_at'])) : '-' ?></td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-light" href="<?= url('admin/article/form/' . $row['id']) ?>">
                  <i class="bi bi-pencil-square"></i>
                </a>
                <form class="action-inline" method="post" action="<?= url('admin/article/delete/' . $row['id']) ?>" onsubmit="return confirm('Xóa bài viết này?')">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="text-center text-muted">Không có bài viết phù hợp bộ lọc.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
