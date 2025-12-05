<?php
$title = 'Bài viết của tôi - ' . APP_NAME;
$statusMap = [
    'published' => ['Đã xuất bản', 'success', 'bi-check-circle'],
    'pending'   => ['Chờ duyệt', 'warning', 'bi-hourglass-split'],
    'draft'     => ['Nháp', 'secondary', 'bi-file-earmark'],
];
?>

<section class="my-articles-page saved-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
      <h1 class="h4 mb-1">Bài viết của tôi</h1>
      <p class="text-muted mb-0">Toàn bộ bài bạn đã gửi lên TravelNews.</p>
    </div>
    <a class="btn btn-primary" href="<?= url('write') ?>"><i class="bi bi-plus-circle me-1"></i> Viết bài mới</a>
  </div>

  <?php if (empty($articles)): ?>
    <div class="alert alert-info">
      Bạn vẫn chưa đăng bài nào. Hãy chia sẻ chuyến đi đầu tiên của bạn bằng cách nhấn “Viết bài mới” nhé!
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($articles as $article):
        $status = strtolower($article['status'] ?? 'draft');
        $badge  = $statusMap[$status] ?? ['Không rõ', 'secondary', 'bi-question-circle'];
        $isPublished = $status === 'published';
        $targetUrl = $isPublished ? url('article/' . e($article['slug'])) : null;
        $dateText = $isPublished && !empty($article['published_at'])
          ? 'Xuất bản: ' . date('d/m/Y H:i', strtotime($article['published_at']))
          : 'Tạo lúc: ' . date('d/m/Y H:i', strtotime($article['created_at']));
      ?>
        <div class="col-md-4">
          <article class="article-card h-100">
            <div class="ratio ratio-16x9 mb-3">
              <img src="<?= $article['cover_image'] ? e($article['cover_image']) : asset('img/placeholder.jpg') ?>" class="rounded-4 object-fit-cover" alt="">
            </div>
            <div class="article-card-body">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-dark"><?= e($article['category_name']) ?></span>
                <span class="badge text-bg-<?= e($badge[1]) ?>"><i class="bi <?= $badge[2] ?>"></i> <?= e($badge[0]) ?></span>
              </div>
              <?php if ($isPublished): ?>
                <h3 class="h5"><a href="<?= $targetUrl ?>"><?= e($article['title']) ?></a></h3>
              <?php else: ?>
                <h3 class="h5 text-muted"><?= e($article['title']) ?></h3>
              <?php endif; ?>
              <p class="text-muted small mb-3"><?= e($article['excerpt']) ?></p>
              <div class="text-muted small mb-2"><?= e($dateText) ?></div>
              <div class="text-muted small d-flex gap-3">
                <span><i class="bi bi-heart-fill text-danger"></i> <?= (int)$article['like_count'] ?></span>
                <span><i class="bi bi-chat-left-text"></i> <?= (int)$article['comment_count'] ?></span>
                <span><i class="bi bi-bookmark"></i> <?= (int)($article['save_count'] ?? 0) ?></span>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
