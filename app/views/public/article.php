<?php
$title = e($article['title']) . ' - ' . APP_NAME;
$meta_description = e($article['excerpt']);
$liked = $isLiked ?? false;
$saved = $isSaved ?? false;
$user = $_SESSION['user'] ?? null;
$commentTree = $commentTree ?? [];

if (!function_exists('render_comment_tree')) {
    function render_comment_tree(array $items, array $article, ?array $user, int $depth = 0): void {
        foreach ($items as $comment):
            $level = max(0, (int)($comment['depth'] ?? $depth));
            $indent = min($level, 5);
            $commentClass = 'comment card card-body mb-3';
            if (!empty($comment['is_admin'])) {
                $commentClass .= ' comment-admin';
            }
            ?>
      <div class="<?= $commentClass ?>" id="comment-<?= $comment['id'] ?>" data-depth="<?= $level ?>" style="--depth: <?= $indent ?>; --thread-gap: 78px;">
        <?php if ($level > 0): ?>
          <span class="thread-line" aria-hidden="true"></span>
        <?php endif; ?>
        <div class="d-flex align-items-center mb-2">
          <img src="<?= e($comment['avatar'] ?: asset('img/avatar-default.png')) ?>" alt="avatar" class="rounded-circle me-2" width="40" height="40">
          <div>
            <strong><?= e($comment['name'] ?: 'Ẩn danh') ?></strong>
            <?php if (!empty($comment['is_admin'])): ?>
              <span class="badge badge-admin ms-1">Admin</span>
            <?php endif; ?>
            <p class="text-muted small mb-0"><?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?></p>
          </div>
        </div>
        <?php if (!empty($comment['parent_name']) && $level > 0): ?>
          <p class="reply-label mb-2 small text-muted">Trả lời <?= e($comment['parent_name']) ?></p>
        <?php endif; ?>
        <p class="mb-2"><?= nl2br(e($comment['content'])) ?></p>
        <button type="button"
                class="btn btn-link btn-sm px-0"
                data-reply-toggle
                data-target="reply-form-<?= $comment['id'] ?>">
          Trả lời
        </button>
        <form class="reply-form d-none mt-2"
              id="reply-form-<?= $comment['id'] ?>"
              data-reply-form
              method="post"
              action="<?= url('article/' . e($article['slug']) . '/comment') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="parent_id" value="<?= $comment['id'] ?>">
          <?php if (!$user): ?>
            <div class="mb-2">
              <input type="text" name="name" class="form-control" placeholder="Tên hiển thị" required>
            </div>
          <?php endif; ?>
          <div class="mb-2">
            <textarea name="content" class="form-control" rows="2" placeholder="Nhập câu trả lời..." required></textarea>
          </div>
          <div class="text-end">
            <button class="btn btn-primary btn-sm">Gửi trả lời</button>
          </div>
        </form>
      </div>
      <?php if (!empty($comment['children'])): ?>
        <?php render_comment_tree($comment['children'], $article, $user, $level + 1); ?>
      <?php endif; ?>
    <?php endforeach;
    }
}
?>

<article class="article-detail">
  <header class="article-hero">
    <div class="article-meta">
      <a class="badge bg-dark" href="<?= url('category/' . e($article['category_slug'])) ?>"><?= e($article['category_name']) ?></a>
      <span>•</span>
      <span><?= date('d M Y', strtotime($article['published_at'])) ?></span>
      <?php if (!empty($article['location'])): ?>
        <span>• <i class="bi bi-geo-alt"></i> <?= e($article['location']) ?></span>
      <?php endif; ?>
      <?php if (!empty($article['reading_time'])): ?>
        <span>• ⏱ <?= (int)$article['reading_time'] ?> phút đọc</span>
      <?php endif; ?>
    </div>
    <h1><?= e($article['title']) ?></h1>
    <div class="author-block">
      <img src="<?= e($article['author_avatar'] ?: asset('img/avatar-default.png')) ?>" alt="" class="rounded-circle" width="48" height="48">
      <div>
        <strong><?= e($article['author_nickname'] ?: $article['author_name']) ?></strong>
        <p class="text-muted mb-0 small">Biên tập viên TravelNews</p>
      </div>
      <div class="ms-auto d-flex gap-2 flex-wrap align-items-center">
        <form class="action-inline" method="post" action="<?= url('article/' . e($article['slug']) . '/react') ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-like <?= $liked ? 'active' : '' ?>" data-react data-slug="<?= e($article['slug']) ?>" data-liked="<?= $liked ? '1' : '0' ?>">
            <i class="bi bi-heart-fill"></i> <span data-count><?= (int)$article['like_count'] ?></span>
          </button>
        </form>
        <form class="action-inline" method="post" action="<?= url('article/' . e($article['slug']) . '/save') ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-save <?= $saved ? 'active' : '' ?>" data-save data-slug="<?= e($article['slug']) ?>" data-saved="<?= $saved ? '1' : '0' ?>">
            <i class="bi bi-bookmark-heart"></i> <span data-count><?= (int)$article['save_count'] ?></span>
          </button>
        </form>
      </div>
    </div>
  </header>

  <div class="article-content">
    <?= render_article_content($article['content']) ?>
  </div>

  <div class="article-share d-flex gap-3 flex-wrap mt-4">
    <span class="text-muted">Chia sẻ:</span>
    <a class="btn btn-outline-secondary btn-sm" target="_blank" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(url('article/'.$article['slug'])) ?>"><i class="bi bi-facebook"></i> Facebook</a>
    <a class="btn btn-outline-secondary btn-sm" target="_blank" href="https://twitter.com/intent/tweet?url=<?= urlencode(url('article/'.$article['slug'])) ?>"><i class="bi bi-twitter-x"></i> X</a>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-copy="<?= url('article/'.$article['slug']) ?>"><i class="bi bi-link-45deg"></i> Sao chép</button>
  </div>
</article>

<section id="comments" class="comments mt-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h5 mb-0">Bình luận (<span data-comment-count><?= (int)$article['comment_count'] ?></span>)</h2>
  </div>

  <form class="comment-form card card-body mb-4" method="post" action="<?= url('article/' . e($article['slug']) . '/comment') ?>">
    <?= csrf_field() ?>
    <?php if (!$user): ?>
      <div class="mb-3">
        <label class="form-label small">Tên hiển thị</label>
        <input type="text" name="name" class="form-control" placeholder="Tên của bạn" required>
      </div>
    <?php else: ?>
      <div class="d-flex align-items-center mb-3">
        <img src="<?= e($user['avatar'] ?? asset('img/avatar-default.png')) ?>" alt="avatar" class="rounded-circle me-2" width="48" height="48">
        <div>
          <strong><?= e($user['nickname'] ?? $user['name']) ?></strong>
          <p class="text-muted small mb-0"><?= e($user['email']) ?></p>
        </div>
      </div>
    <?php endif; ?>
    <div class="mb-3">
      <label class="form-label small">Chia sẻ cảm nhận của bạn</label>
      <textarea name="content" class="form-control" rows="3" placeholder="Hãy nhập bình luận..." required></textarea>
    </div>
    <div class="text-end">
      <button class="btn btn-primary">Gửi bình luận</button>
    </div>
  </form>

  <div data-comment-thread class="comment-thread">
    <?php if (!empty($commentTree)): ?>
      <?php render_comment_tree($commentTree, $article, $user ?? null); ?>
    <?php else: ?>
      <p class="text-muted fst-italic">Hãy là người đầu tiên lên tiếng về hành trình này.</p>
    <?php endif; ?>
  </div>
</section>

<?php if (!empty($related)): ?>
  <section class="mt-5">
    <h2 class="h5 mb-3">Bài viết liên quan</h2>
    <div class="row g-3">
      <?php foreach ($related as $r): ?>
        <div class="col-md-3">
          <a class="related-card" href="<?= url('article/' . e($r['slug'])) ?>">
            <img src="<?= $r['cover_image'] ? e($r['cover_image']) : asset('img/placeholder.jpg') ?>" alt="">
            <p class="mb-1 text-muted small"><?= date('d/m', strtotime($r['published_at'])) ?></p>
            <strong><?= e($r['title']) ?></strong>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
