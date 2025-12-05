(function () {
  const AppState = window.App || {};
  const baseUrl = (AppState.baseUrl || window.location.origin).replace(/\/$/, '');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || AppState.csrf || '';
  const loggedIn = !!AppState.loggedIn;
  const placeholderImg = `${baseUrl}/assets/img/placeholder.jpg`;

  const notify = (message, type = 'info') => {
    const box = document.createElement('div');
    box.className = `toast-inline toast-${type}`;
    box.textContent = message;
    document.body.appendChild(box);
    requestAnimationFrame(() => box.classList.add('show'));
    setTimeout(() => {
      box.classList.remove('show');
      setTimeout(() => box.remove(), 300);
    }, 2600);
  };

  const postJson = async (path, extra = {}) => {
    const form = new FormData();
    form.append('_token', csrfToken);
    Object.entries(extra).forEach(([k, v]) => form.append(k, v));
    const url = `${baseUrl}/${path.replace(/^\//, '')}`;
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: form,
      credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.message || 'Không thực hiện được hành động.');
    }
    return data;
  };

  const handleToggle = async (btn, endpoint) => {
    if (!loggedIn) {
      window.location.href = `${baseUrl}/login`;
      return;
    }
    if (btn.dataset.busy === '1') return;
    btn.dataset.busy = '1';
    try {
      const slug = btn.dataset.slug;
      if (!slug) throw new Error('Thiếu slug bài viết');
      const result = await postJson(`/article/${slug}/${endpoint}`);
      if (result.message) {
        notify(result.message, 'warning');
        return;
      }
      if (endpoint === 'react') {
        btn.dataset.liked = result.status === 'added' ? '1' : '0';
      } else {
        btn.dataset.saved = result.status === 'added' ? '1' : '0';
      }
      btn.classList.toggle('active', result.status === 'added');
      const counter = btn.querySelector('[data-count]');
      if (counter) counter.textContent = result.count ?? '';
    } catch (err) {
      notify(err.message, 'danger');
    } finally {
      btn.dataset.busy = '0';
    }
  };

  document.addEventListener('click', (event) => {
    const likeBtn = event.target.closest('[data-react]');
    if (likeBtn) {
      event.preventDefault();
      handleToggle(likeBtn, 'react');
      return;
    }
    const saveBtn = event.target.closest('[data-save]');
    if (saveBtn) {
      event.preventDefault();
      handleToggle(saveBtn, 'save');
      return;
    }
    const copyBtn = event.target.closest('[data-copy]');
    if (copyBtn) {
      navigator.clipboard?.writeText(copyBtn.dataset.copy || window.location.href)
        .then(() => notify('Đã sao chép liên kết bài viết!', 'success'))
        .catch(() => notify('Không thể sao chép, hãy thử lại.', 'danger'));
    }
    const toggle = event.target.closest('[data-reply-toggle]');
    if (toggle) {
      event.preventDefault();
      const targetId = toggle.getAttribute('data-target');
      if (!targetId) return;
      const form = document.getElementById(targetId);
      if (!form) return;
      form.classList.toggle('d-none');
      const parentComment = toggle.closest('.comment');
      if (parentComment) {
        parentComment.classList.toggle('comment-replying', !form.classList.contains('d-none'));
      }
      if (!form.classList.contains('d-none')) {
        const textarea = form.querySelector('textarea');
        if (textarea) {
          textarea.focus();
          const len = textarea.value.length;
          textarea.setSelectionRange(len, len);
        }
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
      return;
    }
    if (event.target.matches('[data-newsletter]')) {
      notify('Đăng ký thành công! Hãy kiểm tra email để xác nhận.', 'success');
    }
  });

  document.addEventListener('submit', (event) => {
    restoreFiguresInForm(event.target);

    const inlineForm = event.target?.closest('.action-inline');
    if (!inlineForm) return;
    const btn = inlineForm.querySelector('[data-react], [data-save]');
    if (!btn) return;
    const endpoint = btn.hasAttribute('data-react') ? 'react' : 'save';
    event.preventDefault();
    handleToggle(btn, endpoint);
  });

  const searchPanel = document.querySelector('[data-search-panel]');
  const searchTrigger = document.querySelector('[data-search-trigger]');
  const searchClose = document.querySelector('[data-search-close]');
  const searchInput = document.querySelector('[data-search-input]');
  const searchResults = document.querySelector('[data-search-results]');
  let searchTimer;

  searchTrigger?.addEventListener('click', () => {
    searchPanel?.classList.toggle('active');
    searchInput?.focus();
  });
  searchClose?.addEventListener('click', () => searchPanel?.classList.remove('active'));

  const renderSuggestions = (items = []) => {
    if (!searchResults) return;
    if (!items.length) {
      searchResults.innerHTML = '<p class="text-muted small mb-0">Không tìm thấy bài phù hợp...</p>';
      return;
    }
    searchResults.innerHTML = items.map((item) => {
      const thumb = item.cover_image || placeholderImg;
      return `
        <a class="d-flex align-items-center gap-3 py-2 border-bottom border-white border-opacity-25 text-white text-decoration-none" href="${baseUrl}/article/${item.slug}">
          <img src="${thumb}" width="64" height="64" style="object-fit:cover;border-radius:12px;">
          <div>
            <strong>${item.title}</strong>
            <div class="small text-white-50">${item.excerpt || ''}</div>
          </div>
        </a>
      `;
    }).join('');
  };

  searchInput?.addEventListener('input', (e) => {
    const value = e.target.value.trim();
    clearTimeout(searchTimer);
    if (value.length < 2) {
      renderSuggestions([]);
      return;
    }
    searchTimer = setTimeout(async () => {
      try {
        const res = await fetch(`${baseUrl}/api/search?q=${encodeURIComponent(value)}`);
        const data = await res.json().catch(() => ({ items: [] }));
        renderSuggestions(data.items || []);
      } catch {
        renderSuggestions([]);
      }
    }, 250);
  });

  const cleanCaption = (html) => (html || '').replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim();

  const hydrateFigures = (ta) => {
    const stored = ta.dataset.figures;
    if (!stored) return ta.value || '';
    let idx = 0;
    let figures;
    try {
      figures = JSON.parse(stored);
    } catch {
      return ta.value || '';
    }
    const pattern = /(Hình\s+\d+(?::[^\n\r]*)?|Video\s+\d+(?::[^\n\r]*)?)/gi;
    const current = ta.value || '';
    return current.replace(pattern, (placeholder) => {
      const fig = figures[idx++];
      return fig ? fig.html : placeholder;
    });
  };

  const replaceFigures = (ta) => {
    const hydrated = hydrateFigures(ta);
    let figures = [];
    let img = 0;
    let vid = 0;
    const cleaned = hydrated.replace(/<figure[\s\S]*?<\/figure>/gim, (match) => {
      const isVideo = /<video/i.test(match);
      const captionMatch = match.match(/<figcaption[^>]*>([\s\S]*?)<\/figcaption>/i);
      const captionText = cleanCaption(captionMatch?.[1] || '');
      const order = isVideo ? ++vid : ++img;
      figures.push({ type: isVideo ? 'video' : 'image', html: match });
      const label = isVideo ? `Video ${order}` : `Hình ${order}`;
      return captionText ? `${label}: ${captionText}` : label;
    });
    if (figures.length === 0) return;
    ta.dataset.figures = JSON.stringify(figures);
    if (ta.value !== cleaned) {
      ta.value = cleaned;
    }
  };

  const restoreFigures = (ta) => {
    const stored = ta.dataset.figures;
    if (!stored) return;
    let idx = 0;
    let figures;
    try {
      figures = JSON.parse(stored);
    } catch {
      return;
    }
    const pattern = /(Hình\s+\d+(?::[^\n\r]*)?|Video\s+\d+(?::[^\n\r]*)?)/gi;
    const current = ta.value || '';
    ta.value = current.replace(pattern, (placeholder) => {
      const fig = figures[idx++];
      return fig ? fig.html : placeholder;
    });
  };

  const restoreFiguresInForm = (form) => {
    if (!form || !form.querySelector) return;
    const ta = form.querySelector('#user-article-content, #admin-article-body');
    if (!ta) return;
    restoreFigures(ta);
  };

  const stripMediaMarkup = () => {
    const targets = [
      document.getElementById('user-article-content'),
      document.getElementById('admin-article-body'),
    ].filter(Boolean);
    targets.forEach((ta) => {
      const run = () => replaceFigures(ta);
      run();
      ['input', 'change', 'blur'].forEach((evt) => ta.addEventListener(evt, run));
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    stripMediaMarkup();
    setTimeout(stripMediaMarkup, 50);
  });

  // Tự tạo slug theo tiêu đề (cho trang người dùng)
  const slugify = (text) => (text || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[đ]/g, 'd')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');

  const initSlugSync = () => {
    const titleInput = document.querySelector('input[name="title"]');
    const slugInput = document.querySelector('input[name="slug"]');
    if (!titleInput || !slugInput) return;
    if (slugInput.value.trim()) slugInput.dataset.manual = '1';
    titleInput.addEventListener('input', () => {
      if (slugInput.dataset.manual === '1') return;
      slugInput.value = slugify(titleInput.value);
    });
    slugInput.addEventListener('input', () => {
      slugInput.dataset.manual = slugInput.value.trim() ? '1' : '0';
    });
  };

  document.addEventListener('DOMContentLoaded', initSlugSync);

  const initCoverPreview = () => {
    document.querySelectorAll('input[name="cover_image"]').forEach((input) => {
      const previewImg = input.closest('form')?.querySelector('[data-cover-preview] img');
      if (!previewImg) return;
      const placeholder = previewImg.dataset.placeholder || previewImg.src;
      input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) {
          previewImg.src = placeholder;
          return;
        }
        const url = URL.createObjectURL(file);
        previewImg.src = url;
        previewImg.onload = () => URL.revokeObjectURL(url);
      });
    });
  };

  document.addEventListener('DOMContentLoaded', initCoverPreview);
})();
