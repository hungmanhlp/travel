<?php
$title = 'Tìm kiếm - ' . APP_NAME;
$currentPage = $page ?? 1;
$likedIds = $likedIds ?? [];
$savedIds = $savedIds ?? [];
?>

<section class="search-page mb-4">
  <h1 class="h4 mb-3">Tìm kiếm</h1>
  <form class="search-form large" method="get" action="<?= url('search') ?>">
    <i class="bi bi-search"></i>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Nhập từ khóa..." autofocus>
    <button class="btn btn-primary">Tìm</button>
  </form>
  <?php if ($q): ?>
    <p class="text-muted small mt-2"><?= $total ?> kết quả cho "<strong><?= e($q) ?></strong>"</p>
  <?php endif; ?>
</section>

<?php if (empty($articles)): ?>
  <div class="alert alert-info">Không tìm thấy kết quả phù hợp.</div>
<?php else: ?>
<div class="row g-4">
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
</div>
<?php endif; ?>

<?= paginate($total, 9, $currentPage, url('search?q=' . urlencode($q))) ?>
