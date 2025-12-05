<?php
$title = e($category['name']) . ' - ' . APP_NAME;
$currentPage = $page ?? 1;
$likedIds = $likedIds ?? [];
$savedIds = $savedIds ?? [];
?>

<header class="category-hero mb-4">
  <div>
    <p class="text-uppercase small text-muted mb-1">Chuyên mục</p>
    <h1 class="h2 mb-2"><?= e($category['name']) ?></h1>
    <p class="text-muted mb-0">Tổng hợp bài viết, review và cẩm nang thực tế thuộc chủ đề này.</p>
  </div>
</header>

<?php if (empty($articles)): ?>
  <div class="alert alert-info">Chưa có bài viết trong chuyên mục này.</div>
<?php else: ?>
<section class="row g-4">
  <?php foreach ($articles as $a):
    $liked = in_array((int)$a['id'], $likedIds, true);
    $saved = in_array((int)$a['id'], $savedIds, true);
  ?>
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
          <div class="d-flex justify-content-between align-items-center">
            <div class="stats text-muted small">
              <span class="me-3"><i class="bi bi-heart-fill text-danger"></i> <?= (int)$a['like_count'] ?></span>
              <span><i class="bi bi-bookmark"></i> <?= (int)$a['save_count'] ?></span>
            </div>
            <div class="actions">
              <form class="action-inline" method="post" action="<?= url('article/' . e($a['slug']) . '/react') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-like <?= $liked ? 'active' : '' ?>" data-react data-slug="<?= e($a['slug']) ?>" data-liked="<?= $liked ? '1' : '0' ?>">
                  <i class="bi bi-heart-fill"></i> <span data-count><?= (int)$a['like_count'] ?></span>
                </button>
              </form>
              <form class="action-inline" method="post" action="<?= url('article/' . e($a['slug']) . '/save') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-save <?= $saved ? 'active' : '' ?>" data-save data-slug="<?= e($a['slug']) ?>" data-saved="<?= $saved ? '1' : '0' ?>">
                  <i class="bi bi-bookmark-heart"></i>
                </button>
              </form>
            </div>
          </div>
        </div>
      </article>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?= paginate($total, 9, $currentPage, url('category/' . e($category['slug']))) ?>
