<?php
$title = 'Bình luận - ' . APP_NAME;
?>

<section class="admin-card">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <p class="text-uppercase text-muted small mb-1">Tương tác độc giả</p>
      <h1 class="h4 mb-0">Bình luận</h1>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Độc giả</th>
          <th>Nội dung</th>
          <th>Bài viết</th>
          <th>Ngày</th>
          <th>Trạng thái</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): ?>
          <?php foreach ($rows as $comment): ?>
            <tr>
              <td>
                <strong><?= e($comment['name'] ?? 'Ẩn danh') ?></strong>
                <div class="small text-muted"><?= $comment['user_id'] ? 'Thành viên' : 'Khách' ?></div>
              </td>
              <td class="small"><?= nl2br(e(mb_strimwidth($comment['content'], 0, 160, '…'))) ?></td>
              <td class="small text-muted"><?= e($comment['article_title']) ?></td>
              <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?></td>
              <td><span class="badge-status <?= $comment['approved'] ? 'published' : 'pending' ?>"><?= $comment['approved'] ? 'Đã duyệt' : 'Chờ duyệt' ?></span></td>
              <td class="text-end d-flex gap-2 justify-content-end">
                <a class="btn btn-sm btn-outline-info" target="_blank" href="<?= url('article/' . e($comment['article_slug']) . '?preview=1#comment-' . $comment['id']) ?>">
                  <i class="bi bi-eye"></i> Xem
                </a>
                <form class="action-inline" method="post" action="<?= url('admin/comment/toggle/' . $comment['id']) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-light" type="submit">
                    <?= $comment['approved'] ? 'Ẩn' : 'Duyệt' ?>
                  </button>
                </form>
                <form class="action-inline" method="post" action="<?= url('admin/comment/delete/' . $comment['id']) ?>" onsubmit="return confirm('Xóa bình luận này?')">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="text-center text-muted">Chưa có bình luận nào.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
