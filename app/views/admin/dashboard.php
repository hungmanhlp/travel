<?php
$title = 'Bảng điều khiển - ' . APP_NAME;
$totalArticles = max(1, $stats['articles']);
$publishedRate = round(($stats['published'] / $totalArticles) * 100);
$engagementScore = $stats['comments'] ? min(100, $stats['comments'] * 3) : 12;
?>

<section class="admin-card">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
    <div>
      <p class="text-uppercase text-muted mb-1 small">TravelNews CMS</p>
      <h1 class="h3 mb-0">Tổng quan xuất bản</h1>
    </div>
    <div class="pill-list">
      <span class="pill">Tổng bài: <?= $stats['articles'] ?></span>
      <span class="pill">Published: <?= $stats['published'] ?></span>
      <span class="pill">Pending: <?= $stats['pending'] ?></span>
    </div>
  </div>
  <div class="stat-grid">
    <div class="stat-card">
      <span>Xuất bản</span>
      <strong><?= $publishedRate ?>%</strong>
      <small class="text-muted">Tỷ lệ bài đã phát hành</small>
    </div>
    <div class="stat-card">
      <span>Bình luận</span>
      <strong><?= $stats['comments'] ?></strong>
      <small class="text-muted">Tương tác trong toàn hệ thống</small>
    </div>
    <div class="stat-card">
      <span>Nháp</span>
      <strong><?= $stats['drafts'] ?></strong>
      <small class="text-muted">Đang chờ biên tập</small>
    </div>
    <div class="stat-card">
      <span>Điểm tương tác</span>
      <strong><?= $engagementScore ?></strong>
      <small class="text-muted">Ước tính dựa trên bình luận</small>
    </div>
  </div>
</section>

<section class="admin-card">
  <div class="row g-4">
    <div class="col-lg-8">
      <h5 class="mb-3">Hoạt động bài viết gần đây</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Bài viết</th>
              <th>Chuyên mục</th>
              <th>Trạng thái</th>
              <th>Cập nhật</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($latestArticles as $article): ?>
              <tr>
                <td>
                  <a class="text-white text-decoration-none" href="<?= url('admin/article/form/' . $article['id']) ?>">
                    <?= e($article['title']) ?>
                  </a>
                </td>
                <td><?= e($article['category'] ?? '-') ?></td>
                <td><span class="badge-status <?= $article['status'] ?>"><?= ucfirst($article['status']) ?></span></td>
                <td><?= date('d/m H:i', strtotime($article['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="col-lg-4">
      <h5 class="mb-3">Phân bổ chuyên mục</h5>
      <div class="distribution-list">
        <?php foreach ($categoryDistribution as $cat):
          $percent = $totalArticles ? round(($cat['total'] / $totalArticles) * 100) : 0;
        ?>
          <div class="distribution-item">
            <div class="d-flex justify-content-between small text-muted">
              <span><?= e($cat['name']) ?></span>
              <span><?= $cat['total'] ?> bài</span>
            </div>
            <div class="bar-track">
              <div class="bar-fill" data-progress="<?= $percent ?>"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="admin-card">
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Bài chờ duyệt</h5>
        <a class="text-decoration-none" href="<?= url('admin/articles?status=pending') ?>">Xem tất cả</a>
      </div>
      <ul class="list-group list-group-flush bg-transparent">
        <?php if ($pendingArticles): ?>
          <?php foreach ($pendingArticles as $pending): ?>
            <li class="list-group-item bg-transparent text-white d-flex justify-content-between align-items-center">
              <div>
                <strong><?= e($pending['title']) ?></strong>
                <div class="small text-muted">Tác giả: <?= e($pending['author'] ?? 'Ẩn danh') ?></div>
              </div>
              <span class="badge-status pending">Pending</span>
            </li>
          <?php endforeach; ?>
        <?php else: ?>
          <li class="list-group-item bg-transparent text-muted">Không có bài nào cần duyệt.</li>
        <?php endif; ?>
      </ul>
    </div>
    <div class="col-lg-6">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Bình luận mới</h5>
        <a class="text-decoration-none" href="<?= url('admin/comments') ?>">Quản lý</a>
      </div>
      <ul class="list-group list-group-flush bg-transparent">
        <?php if ($recentComments): ?>
          <?php foreach ($recentComments as $comment): ?>
            <li class="list-group-item bg-transparent text-white">
              <div class="d-flex justify-content-between">
                <div>
                  <strong><?= e($comment['name'] ?? 'Độc giả') ?></strong>
                  <div class="small text-muted"><?= e($comment['article_title']) ?> • <?= date('d/m H:i', strtotime($comment['created_at'])) ?></div>
                </div>
                <span class="badge-status <?= $comment['approved'] ? 'published' : 'pending' ?>">
                  <?= $comment['approved'] ? 'Đã duyệt' : 'Chờ duyệt' ?>
                </span>
              </div>
              <p class="small mt-2 mb-0 text-white-50"><?= e($comment['content']) ?></p>
            </li>
          <?php endforeach; ?>
        <?php else: ?>
          <li class="list-group-item bg-transparent text-muted">Chưa có bình luận nào.</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</section>
