<?php
$title = 'Tin tức du lịch - ' . APP_NAME;
$currentPage = $page ?? 1;
$likedIds = $likedIds ?? [];
$savedIds = $savedIds ?? [];
?>

<section class="hero-card mb-5">
  <div class="row g-4 align-items-center">
    <div class="col-lg-6">
      <p class="eyebrow text-uppercase mb-2">Travel Magazine</p>
      <h1 class="display-5 fw-bold">Sẵn sàng lên đường mỗi ngày</h1>
      <p class="lead">Từ những cung đường trekking xanh mướt đến chuyến staycation đầy màu sắc, TravelNews giúp bạn vẽ nên hành trình hoàn hảo.</p>
      <div class="hero-cta">
        <a class="btn btn-primary btn-lg" href="<?= url('search') ?>"><i class="bi bi-compass"></i> Khám phá ngay</a>
        <small class="text-muted d-block mt-2">Dùng ô tìm kiếm realtime trên đầu trang để tra cứu nhanh.</small>
      </div>
      <div class="hero-badges mt-3">
        <div>🧭 1.200+ hành trình thực tế</div>
        <div>🌺 58 điểm đến nổi bật</div>
        <div>☕ 48 editor & creator</div>
      </div>
      <div class="d-flex gap-3 mt-3 trending-tags">
        <span>Xu hướng:</span>
        <a href="<?= url('search?q=camping') ?>">#Camping</a>
        <a href="<?= url('search?q=food') ?>">#FoodTour</a>
        <a href="<?= url('search?q=phu-quoc') ?>">#MàuNước</a>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="hero-visual">
        <img src="<?= asset('img/placeholder.jpg') ?>" alt="Travel" class="img-fluid rounded-4 shadow-lg">
        <div class="floating-card shadow">
          <strong>3.482+</strong>
          <span>Bài viết thực tế</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="mood-grid mb-5">
  <article class="mood-card" style="--mood-color:#ffb703;">
    <div>
      <p class="mood-label">Năng lượng</p>
      <h3>Trekking & Trail</h3>
      <p>Leo núi, săn mây và các cung đường thử thách.</p>
    </div>
    <a class="mood-link" href="<?= url('search?q=trekking') ?>">Khám phá</a>
  </article>
  <article class="mood-card" style="--mood-color:#14b8a6;">
    <div>
      <p class="mood-label">Thảnh thơi</p>
      <h3>Nghỉ dưỡng ven biển</h3>
      <p>Resort ven biển, bungalow đầy cảm hứng.</p>
    </div>
    <a class="mood-link" href="<?= url('search?q=resort') ?>">Đặt lịch</a>
  </article>
  <article class="mood-card" style="--mood-color:#f97316;">
    <div>
      <p class="mood-label">Ẩm thực</p>
      <h3>Food tour địa phương</h3>
      <p>Từ phố cổ Hội An đến các góc quán Hà Nội.</p>
    </div>
    <a class="mood-link" href="<?= url('search?q=food') ?>">Ăn gì?</a>
  </article>
</section>

<?php if (!empty($trending)): ?>
  <section class="mb-5">
    <div class="section-header d-flex justify-content-between align-items-center mb-3">
      <h2 class="h4 mb-0"><i class="bi bi-fire text-warning me-2"></i> Bài viết nổi bật</h2>
      <a class="text-decoration-none" href="<?= url('search?q=hot') ?>">Xem thêm</a>
    </div>
    <div class="row g-4">
      <?php foreach ($trending as $card): ?>
        <div class="col-md-3">
          <article class="trend-card h-100">
            <a href="<?= url('article/' . e($card['slug'])) ?>" class="stretched-link"></a>
            <img src="<?= $card['cover_image'] ? e($card['cover_image']) : asset('img/placeholder.jpg') ?>" alt="" class="rounded-3 mb-3">
            <p class="small text-muted mb-1"><?= date('d M Y', strtotime($card['published_at'])) ?></p>
            <h3 class="h6 mb-2"><?= e($card['title']) ?></h3>
            <p class="text-muted small mb-3"><?= e($card['excerpt']) ?></p>
            <div class="d-flex gap-3 text-muted small">
              <span><i class="bi bi-heart-fill text-danger"></i> <?= (int)$card['like_count'] ?></span>
              <span><i class="bi bi-chat-left-text"></i> <?= (int)$card['comment_count'] ?></span>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<section class="mb-4">
  <div class="section-header d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="h4 mb-0">Mới cập nhật</h2>
      <small class="text-muted">Ấn phẩm từ cộng đồng TravelNews</small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <?php foreach (array_slice($categories, 0, 6) as $cat): ?>
        <a class="badge rounded-pill bg-dark-subtle text-dark text-decoration-none" href="<?= url('category/' . e($cat['slug'])) ?>">
          <?= e($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="row g-4">
    <?php foreach ($articles as $a):
      $liked = in_array((int)$a['id'], $likedIds, true);
      $saved = in_array((int)$a['id'], $savedIds, true);
    ?>
      <div class="col-md-4">
        <article class="article-card h-100">
          <div class="ratio ratio-16x9 mb-3">
            <img src="<?= $a['cover_image'] ? e($a['cover_image']) : asset('img/placeholder.jpg') ?>" alt="" class="rounded-4 object-fit-cover">
          </div>
          <div class="article-card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-primary-subtle text-primary"><?= e($a['category_name']) ?></span>
              <span class="text-muted small"><i class="bi bi-clock"></i> <?= date('d/m', strtotime($a['published_at'])) ?></span>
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
</section>

<?= paginate($total, 9, $currentPage, url('')) ?>

<?php if (!empty($latest)): ?>
  <section class="latest-strip mt-5">
    <h2 class="h5 mb-3">Góc nhanh</h2>
    <div class="latest-scroll">
      <?php foreach ($latest as $item): ?>
        <a class="latest-item" href="<?= url('article/' . e($item['slug'])) ?>">
          <img src="<?= $item['cover_image'] ? e($item['cover_image']) : asset('img/placeholder.jpg') ?>" alt="">
          <div>
            <p class="mb-1 text-muted small"><?= date('d/m', strtotime($item['published_at'])) ?></p>
            <strong><?= e($item['title']) ?></strong>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
