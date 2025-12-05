(function () {
  const sidebar = document.querySelector('.admin-sidebar');
  const toggleBtn = document.querySelector('[data-sidebar-toggle]');
  toggleBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
  });
  document.addEventListener('click', (evt) => {
    if (!sidebar || window.innerWidth > 992) return;
    if (!sidebar.contains(evt.target) && !toggleBtn?.contains(evt.target)) {
      sidebar.classList.remove('open');
    }
  });

  document.querySelectorAll('[data-progress]').forEach((bar) => {
    const value = parseFloat(bar.dataset.progress || '0');
    requestAnimationFrame(() => {
      bar.style.width = Math.min(100, Math.max(0, value)) + '%';
    });
  });

  document.querySelectorAll('[data-category-source]').forEach((input) => {
    const target = input.closest('form')?.querySelector('[data-category-slug]');
    if (!target) return;
    input.addEventListener('input', () => {
      if (target.dataset.manual === '1') return;
      const slug = input.value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
      target.value = slug;
    });
    target.addEventListener('input', () => {
      target.dataset.manual = target.value.length ? '1' : '0';
    });
  });

  const categoryForm = document.getElementById('categoryForm');
  if (categoryForm) {
    const idField = categoryForm.querySelector('#categoryId');
    const nameField = categoryForm.querySelector('[data-category-source]');
    const slugField = categoryForm.querySelector('[data-category-slug]');
    document.querySelectorAll('[data-edit-category]').forEach((btn) => {
      btn.addEventListener('click', () => {
        idField.value = btn.dataset.id || '';
        nameField.value = btn.dataset.name || '';
        slugField.value = btn.dataset.slug || '';
        slugField.dataset.manual = slugField.value.length ? '1' : '0';
        nameField.focus();
      });
    });
    document.getElementById('categoryReset')?.addEventListener('click', () => {
      idField.value = '';
      nameField.value = '';
      slugField.value = '';
      slugField.dataset.manual = '0';
    });
  }
})();

(() => {
  // Auto slug cho form bài viết admin
  const slugify = (text) => (text || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[đ]/g, 'd')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');

  const initArticleSlug = () => {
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
    const ta = form?.querySelector?.('#admin-article-body');
    if (!ta) return;
    restoreFigures(ta);
  };

  const stripAdminMediaMarkup = () => {
    const ta = document.getElementById('admin-article-body');
    if (!ta) return;
    const run = () => replaceFigures(ta);
    run();
    ['input', 'change', 'blur'].forEach((evt) => ta.addEventListener(evt, run));
  };

  document.addEventListener('DOMContentLoaded', () => {
    initArticleSlug();
    stripAdminMediaMarkup();
    setTimeout(stripAdminMediaMarkup, 50);
  });

  document.addEventListener('submit', (event) => {
    restoreFiguresInForm(event.target);
  });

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
