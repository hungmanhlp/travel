(function () {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const baseUrl = (window.App?.baseUrl || '').replace(/\/$/, '');

  const enhanceArticleMedia = () => {
    const container = document.querySelector('.article-content');
    if (!container) return;
    let imageIndex = 0;
    let videoIndex = 0;
    container.querySelectorAll('img:not([data-captioned]), video:not([data-captioned])').forEach((node) => {
      const isVideo = node.tagName === 'VIDEO';
      if (!isVideo && (!node.src || /uploads\/avatars\//i.test(node.src))) {
        return;
      }
      node.dataset.captioned = '1';
      const ensureFigure = () => {
        const existing = node.closest('figure');
        if (existing) return existing;
        const wrapper = document.createElement('figure');
        wrapper.className = 'article-inline-figure';
        node.parentNode.insertBefore(wrapper, node);
        wrapper.appendChild(node);
        return wrapper;
      };
      const figure = ensureFigure();
      figure.classList.add('article-inline-figure');
      let caption = figure.querySelector('figcaption');
      if (!caption) {
        caption = document.createElement('figcaption');
        figure.appendChild(caption);
      }
      const existingText = caption.textContent?.trim() || '';
      const label = isVideo ? `Video ${++videoIndex}` : `Hình ${++imageIndex}`;
      const suffix = existingText ? `: ${existingText}` : '';
      caption.innerHTML = `<strong><em>${label}${suffix}</em></strong>`;
      caption.classList.add('article-caption');
    });
  };

  document.addEventListener('DOMContentLoaded', enhanceArticleMedia);

  const modal = document.querySelector('[data-media-modal]');
  if (!modal) return;

  const gallery = modal.querySelector('[data-media-list]');
  const captionInput = modal.querySelector('[data-media-caption]');
  const fileInput = modal.querySelector('[data-media-file]');
  const pickBtn = modal.querySelector('[data-media-pick]');
  const closeBtn = modal.querySelector('[data-media-close]');

  let currentTarget = null;
  let currentGroup = '';
  let loading = false;
  let dropActiveTimer = null;

  const buildUrl = (path) => {
    const sanitized = path.replace(/^\//, '');
    return baseUrl ? `${baseUrl}/${sanitized}` : `/${sanitized}`;
  };

  const showModal = (textarea) => {
    currentTarget = textarea;
    currentGroup = textarea?.dataset?.mediaGroup || '';
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    loadGallery();
  };

  const hideModal = () => {
    modal.hidden = true;
    document.body.style.overflow = '';
  };

  const renderGallery = (items = []) => {
    if (!items.length) {
      gallery.innerHTML = '<p class="empty-state">Chưa có media nào – tải ảnh hoặc video để chèn vào bài viết.</p>';
      return;
    }
    gallery.innerHTML = items.map((item) => {
      const isVideo = (item.mime || '').startsWith('video');
      const thumb = isVideo
        ? '<div class="media-thumb video"><i class="bi bi-play-fill"></i></div>'
        : `<img src="${item.url}" alt="media">`;
      const name = item.name || item.url.split('/').pop() || (isVideo ? 'Video' : 'Ảnh');
      return `
        <div class="media-item" data-media-item data-url="${item.url}" data-mime="${item.mime || ''}" data-id="${item.id || ''}">
          ${thumb}
          <button type="button" class="media-remove" data-media-delete data-id="${item.id}" title="Xóa">
            <i class="bi bi-x"></i>
          </button>
          <small>${name}</small>
        </div>
      `;
    }).join('');
  };

  const loadGallery = async () => {
    if (loading) return;
    loading = true;
    gallery.innerHTML = '<p class="text-muted small">Đang tải thư viện...</p>';
    const groupQuery = currentGroup ? `?group=${encodeURIComponent(currentGroup)}` : '';
    try {
      const res = await fetch(buildUrl('media/list' + groupQuery), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });
      const data = await res.json();
      renderGallery(data.items || []);
    } catch (err) {
      gallery.innerHTML = '<p class="text-danger small">Không thể tải thư viện media.</p>';
    } finally {
      loading = false;
    }
  };

  const sanitizeCaption = (text) => text.replace(/[<>]/g, '').trim();

  const insertSnippet = (url, mime = '') => {
    if (!currentTarget || !url) return;
    const isVideo = mime.startsWith('video');
    const inner = isVideo
      ? `<video controls preload="metadata" src="${url}"></video>`
      : `<img src="${url}" alt="media">`;
    const captionText = sanitizeCaption(captionInput?.value || '');
    if (captionInput) captionInput.value = '';
    const captionHtml = captionText ? `<figcaption>${captionText}</figcaption>` : '';
    const snippet = `\n<figure class="article-inline-figure" data-embed="${isVideo ? 'video' : 'image'}">\n  ${inner}\n  ${captionHtml}\n</figure>\n`;
    const textarea = currentTarget;
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? textarea.value.length;
    const text = textarea.value;
    textarea.value = text.slice(0, start) + snippet + text.slice(end);
    const cursor = start + snippet.length;
    textarea.focus();
    textarea.setSelectionRange(cursor, cursor);
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
    enhanceArticleMedia();
  };

  const uploadFiles = async (formData) => {
    const res = await fetch(buildUrl('media/upload'), {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData,
      credentials: 'same-origin',
    });
    if (!res.ok) {
      const err = await res.json().catch(() => ({}));
      throw new Error(err.message || 'Không thể tải file lên.');
    }
    return res.json();
  };

  const deleteMedia = async (id) => {
    const form = new FormData();
    form.append('_token', csrf);
    form.append('id', id);
    const res = await fetch(buildUrl('media/delete'), {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: form,
      credentials: 'same-origin',
    });
    if (!res.ok) {
      const err = await res.json().catch(() => ({}));
      throw new Error(err.message || 'Không thể xoá media.');
    }
    return res.json();
  };

  const triggerPick = () => fileInput?.click();

  pickBtn?.addEventListener('click', triggerPick);

  const handleFiles = async (files) => {
    if (!files?.length) return;
    const formData = new FormData();
    formData.append('_token', csrf);
    if (currentGroup) formData.append('_group', currentGroup);
    Array.from(files).forEach((file) => formData.append('files[]', file));
    pickBtn.disabled = true;
    pickBtn.textContent = 'Đang tải...';
    try {
      await uploadFiles(formData);
      await loadGallery();
    } catch (err) {
      alert(err.message);
    } finally {
      pickBtn.disabled = false;
      pickBtn.textContent = 'Chọn & tải lên';
    }
  };

  fileInput?.addEventListener('change', async () => {
    if (!fileInput.files?.length) return;
    await handleFiles(fileInput.files);
    fileInput.value = '';
  });

  modal.addEventListener('click', async (event) => {
    if (event.target === modal) {
      hideModal();
      return;
    }
    const deleteBtn = event.target.closest('[data-media-delete]');
    if (deleteBtn) {
      event.preventDefault();
      event.stopPropagation();
      const mediaId = deleteBtn.getAttribute('data-id');
      if (!mediaId) return;
      try {
        await deleteMedia(mediaId);
        await loadGallery();
      } catch (err) {
        alert(err.message);
      }
      return;
    }
    const item = event.target.closest('[data-media-item]');
    if (item) {
      insertSnippet(item.dataset.url, item.dataset.mime || '');
      hideModal();
    }
  });

  closeBtn?.addEventListener('click', hideModal);

  const dropTargets = [modal];
  dropTargets.forEach((el) => {
    if (!el) return;
    const addHighlight = () => {
      el.classList.add('drag-active');
      clearTimeout(dropActiveTimer);
      dropActiveTimer = setTimeout(() => el.classList.remove('drag-active'), 300);
    };
    ['dragenter', 'dragover'].forEach((evt) => {
      el.addEventListener(evt, (e) => {
        e.preventDefault();
        e.stopPropagation();
        addHighlight();
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      el.addEventListener(evt, (e) => {
        e.preventDefault();
        e.stopPropagation();
        el.classList.remove('drag-active');
      });
    });
    el.addEventListener('drop', async (e) => {
      const files = e.dataTransfer?.files;
      if (files?.length) {
        await handleFiles(files);
      }
    });
  });

  document.querySelectorAll('[data-media-trigger]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const selector = btn.getAttribute('data-target');
      const target = selector ? document.querySelector(selector) : null;
      if (!target) return;
      showModal(target);
    });
  });
})();
