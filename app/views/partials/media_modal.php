<div class="media-backdrop" data-media-modal hidden>
  <div class="media-modal">
    <div class="media-modal-head">
      <h5 class="mb-0">Thư viện media</h5>
      <button type="button" class="btn-close btn-close-white" data-media-close></button>
    </div>
    <div class="media-modal-body">
      <div class="media-upload">
        <form data-media-upload>
          <?= csrf_field() ?>
          <input type="file" name="files[]" data-media-file accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/ogg" multiple hidden>
          <button type="button" class="btn btn-primary w-100" data-media-pick>Chọn & tải lên</button>
        </form>
        <small class="text-muted d-block mt-2">Media sẽ gắn với bài viết hiện tại. Bạn cũng có thể kéo thả tệp vào cửa sổ này.</small>
        <div class="caption-field mt-3">
          <label class="form-label small text-muted mb-1">Chú thích (tuỳ chọn)</label>
          <input type="text" class="form-control" data-media-caption placeholder="VD: Bình minh ở Bãi Sao">
        </div>
      </div>
      <div class="media-gallery" data-media-list>
        <p class="text-muted small">Chưa có media nào, hãy tải vài tệp lên.</p>
      </div>
      <small class="text-muted d-block mt-2">Nhấn biểu tượng X trên mỗi mục để xoá khỏi thư viện.</small>
    </div>
  </div>
</div>
