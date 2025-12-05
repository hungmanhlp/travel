<?php
$title = 'Bài viết đã lưu - ' . APP_NAME;
?>

<section class="saved-page">
  <h1 class="h4 mb-3">Bài viết bạn đã lưu</h1>
  <?php if (empty($articles)): ?>
    <div class="alert alert-info">Bạn chưa lưu bài viết nào. Hãy thả tim và lưu lại những bài yêu thích!</div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($articles as $a): ?>
        <div class="col-md-4">
          <article class="article-card h-100">
            <div class="ratio ratio-16x9 mb-3">
              <img src="<?= $a['cover_image'] ? e($a['cover_image']) : asset('img/placeholder.jpg') ?>" class="rounded-4 object-fit-cover" alt="">
            </div>
            <div class="article-card-body">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-dark"><?= e($a['category_name']) ?></span>
                <span class="text-muted small"><?= date('d/m/Y', strtotime($a['published_at'])) ?></span>
              </div>
              <h3 class="h5"><a href="<?= url('article/' . e($a['slug'])) ?>"><?= e($a['title']) ?></a></h3>
              <p class="text-muted small mb-3"><?= e($a['excerpt']) ?></p>
              <div class="text-muted small d-flex gap-3">
                <span><i class="bi bi-heart-fill text-danger"></i> <?= (int)$a['like_count'] ?></span>
                <span><i class="bi bi-chat-left-dots"></i> <?= (int)$a['comment_count'] ?></span>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
