(() => {
  initMediaPage();
  initChromeRepeater();

  /* ===== Toast ===== */
  let toastElement = null;
  let toastHideTimer = null;
  let toastRemoveTimer = null;

  function showToast(message, type = 'success') {
    if (!toastElement) {
      toastElement = document.createElement('div');
      toastElement.className = 'admin-toast';
      toastElement.setAttribute('role', 'status');
      toastElement.setAttribute('aria-live', 'polite');
      toastElement.hidden = true;
      document.body.append(toastElement);
    }
    window.clearTimeout(toastHideTimer);
    window.clearTimeout(toastRemoveTimer);
    toastElement.textContent = message;
    toastElement.classList.toggle('admin-toast--error', type === 'error');
    toastElement.hidden = false;
    requestAnimationFrame(() => toastElement.classList.add('is-visible'));
    toastHideTimer = window.setTimeout(() => {
      toastElement.classList.remove('is-visible');
      toastRemoveTimer = window.setTimeout(() => {
        toastElement.hidden = true;
      }, 220);
    }, 3200);
  }
  window.adminToast = showToast;

  /* ===== Confirmation for destructive forms ===== */
  document.addEventListener('submit', event => {
    const form = event.target instanceof Element ? event.target.closest('form[data-confirm-form]') : null;
    if (!form) return;
    const message = form.dataset.confirm || 'Подтвердить действие?';
    if (!window.confirm(message)) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);

  /* ===== Mobile navigation ===== */
  const sidebar = document.getElementById('admin-sidebar');
  const navOpenButton = document.querySelector('[data-admin-nav-open]');
  if (sidebar && navOpenButton) {
    const closeButtons = document.querySelectorAll('[data-admin-nav-close]');
    const mobile = window.matchMedia('(max-width: 900px)');
    const isOpen = () => document.body.classList.contains('admin-nav-open');

    const setOpen = (open, moveFocus = true) => {
      const isMobile = mobile.matches;
      const visible = !isMobile || open;
      const wasOpen = isOpen();
      document.body.classList.toggle('admin-nav-open', isMobile && open);
      navOpenButton.setAttribute('aria-expanded', String(isMobile && open));
      sidebar.toggleAttribute('inert', !visible);
      if (visible) sidebar.removeAttribute('aria-hidden');
      else sidebar.setAttribute('aria-hidden', 'true');
      if (!isMobile) return;
      if (open && moveFocus) {
        sidebar.querySelector('.admin-sidebar-close')?.focus();
      } else if (!open && moveFocus && wasOpen) {
        navOpenButton.focus();
      }
    };

    setOpen(false, false);
    navOpenButton.addEventListener('click', () => setOpen(true));
    closeButtons.forEach(button => button.addEventListener('click', () => setOpen(false)));
    sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
      if (mobile.matches) setOpen(false, false);
    }));
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && isOpen()) setOpen(false);
    });
    const onBreakpointChange = () => setOpen(false, false);
    if (mobile.addEventListener) mobile.addEventListener('change', onBreakpointChange);
    else mobile.addListener(onBreakpointChange);
  }

  /* ===== Live contact preview in settings ===== */
  const contactForm = document.querySelector('[data-contact-form]');
  if (contactForm) {
    const phoneInput = contactForm.querySelector('#phone');
    const emailInput = contactForm.querySelector('#email');
    const phonePreview = contactForm.querySelector('[data-preview-phone]');
    const emailPreview = contactForm.querySelector('[data-preview-email]');
    const updateContactPreview = () => {
      if (phonePreview && phoneInput) {
        const rawPhone = phoneInput.value.trim();
        const digits = rawPhone.replace(/[^0-9]/g, '');
        phonePreview.textContent = rawPhone || 'Телефон не указан';
        const link = phonePreview.closest('a');
        if (link) link.setAttribute('href', digits ? 'tel:+' + digits : '#');
      }
      if (emailPreview && emailInput) {
        const rawEmail = emailInput.value.trim();
        emailPreview.textContent = rawEmail || 'Почта не указана';
        const link = emailPreview.closest('a');
        if (link) link.setAttribute('href', rawEmail.includes('@') ? 'mailto:' + rawEmail : '#');
      }
    };
    phoneInput?.addEventListener('input', updateContactPreview);
    emailInput?.addEventListener('input', updateContactPreview);
    updateContactPreview();
  }

  /* ===== Request status updates without page reload ===== */
  function updateNewCountBadge(count) {
    const badge = document.querySelector('.admin-nav-badge');
    if (!badge) return;
    const value = badge.querySelector('[data-new-count]');
    if (value) value.textContent = String(count);
    badge.hidden = count <= 0;
  }

  function updateStatusTabCounts(oldStatus, newStatus) {
    if (!oldStatus || !newStatus || oldStatus === newStatus) return;
    const oldCount = document.querySelector(`[data-status-tab="${oldStatus}"] [data-tab-count]`);
    const newCount = document.querySelector(`[data-status-tab="${newStatus}"] [data-tab-count]`);
    if (oldCount) {
      oldCount.textContent = String(Math.max(0, (parseInt(oldCount.textContent, 10) || 0) - 1));
    }
    if (newCount) {
      newCount.textContent = String((parseInt(newCount.textContent, 10) || 0) + 1);
    }
  }

  function updateRequestStatusUi(requestId, status, label) {
    if (!requestId) return;
    const chips = document.querySelectorAll(
      `[data-request-id="${requestId}"] [data-status-chip], [data-detail-request-id="${requestId}"] [data-status-chip]`
    );
    chips.forEach(chip => {
      chip.className = 'admin-chip admin-chip--' + status;
      chip.textContent = label;
    });
    const form = document.querySelector(`form[data-status-form][data-request-id="${requestId}"]`);
    if (form) form.dataset.currentStatus = status;
  }

  function appendStatusHistory(oldLabel, newStatus, newLabel) {
    const history = document.querySelector('.admin-status-history');
    if (!history) return;
    const body = history.querySelector('.admin-status-history-body');
    if (!body) return;
    let list = body.querySelector('.admin-status-history-list');
    if (!list) {
      body.textContent = '';
      list = document.createElement('ul');
      list.className = 'admin-status-history-list';
      body.append(list);
    }
    const item = document.createElement('li');
    const change = document.createElement('span');
    change.className = 'admin-history-change';
    const oldChip = document.createElement('span');
    oldChip.className = 'admin-chip admin-chip--neutral';
    oldChip.textContent = oldLabel || '—';
    const arrow = document.createElement('span');
    arrow.setAttribute('aria-hidden', 'true');
    arrow.textContent = '—';
    const newChip = document.createElement('span');
    newChip.className = 'admin-chip admin-chip--' + newStatus;
    newChip.textContent = newLabel;
    change.append(oldChip, arrow, newChip);
    const meta = document.createElement('span');
    meta.className = 'admin-history-meta';
    const now = new Date();
    const date = now.toLocaleDateString('ru-RU');
    const time = now.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
    const user = document.querySelector('.admin-user-info strong')?.textContent.trim() || 'admin';
    meta.textContent = date + ', ' + time + ' · ' + user;
    item.append(change, meta);
    list.prepend(item);
    const count = history.querySelector('.editor-group-count');
    if (count) count.textContent = String((parseInt(count.textContent, 10) || 0) + 1);
  }

  document.addEventListener('submit', async event => {
    const form = event.target instanceof Element ? event.target.closest('form[data-status-form]') : null;
    if (!form) return;
    if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') return;
    event.preventDefault();

    const requestId = form.dataset.requestId || '';
    const oldStatus = form.dataset.currentStatus || '';
    const select = form.querySelector('select[name="status"]');
    const submitButton = form.querySelector('button[type="submit"]');
    if (!select) return;
    const newStatus = select.value;
    if (newStatus === oldStatus) {
      showToast('Статус не изменился.');
      return;
    }

    if (submitButton) submitButton.disabled = true;
    form.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'fetch',
          'Accept': 'application/json',
        },
      });
      let payload = null;
      try {
        payload = await response.json();
      } catch (parseError) {
        payload = null;
      }
      if (!response.ok || !payload || !payload.ok) {
        throw new Error(payload && payload.message ? payload.message : 'Не удалось сохранить статус. Попробуйте ещё раз.');
      }

      const detailChip = document.querySelector(`[data-detail-request-id="${requestId}"] [data-status-chip]`);
      const oldLabel = detailChip ? detailChip.textContent.trim() : '';
      updateRequestStatusUi(requestId, payload.status, payload.statusLabel);
      appendStatusHistory(oldLabel, payload.status, payload.statusLabel);
      updateStatusTabCounts(oldStatus, payload.status);
      if (typeof payload.newCount === 'number') {
        updateNewCountBadge(payload.newCount);
      }
      if (select.value !== payload.status) select.value = payload.status;
      showToast(payload.message || 'Статус сохранён.');
    } catch (error) {
      if (select && oldStatus) select.value = oldStatus;
      showToast(error instanceof Error && error.message ? error.message : 'Не удалось сохранить статус. Попробуйте ещё раз.', 'error');
    } finally {
      if (submitButton) submitButton.disabled = false;
      form.removeAttribute('aria-busy');
    }
  });

  /* ===== Request manager and note ===== */
  document.addEventListener('submit', async event => {
    const form = event.target instanceof Element ? event.target.closest('form[data-meta-form]') : null;
    if (!form) return;
    if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') return;
    event.preventDefault();
    const submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) submitButton.disabled = true;
    form.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'fetch',
          'Accept': 'application/json',
        },
      });
      let payload = null;
      try {
        payload = await response.json();
      } catch (parseError) {
        payload = null;
      }
      if (!response.ok || !payload || !payload.ok) {
        throw new Error(payload && payload.message ? payload.message : 'Не удалось сохранить заметку. Попробуйте ещё раз.');
      }
      showToast(payload.message || 'Заметка и ответственный сохранены.');
    } catch (error) {
      showToast(error instanceof Error && error.message ? error.message : 'Не удалось сохранить заметку. Попробуйте ещё раз.', 'error');
    } finally {
      if (submitButton) submitButton.disabled = false;
      form.removeAttribute('aria-busy');
    }
  });

  /* ===== Quick actions: copy and print ===== */
  async function copyToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
      try {
        await navigator.clipboard.writeText(text);
        return true;
      } catch (error) {
        // Ниже попробуем запасной способ через выделение текста.
      }
    }
    const helper = document.createElement('textarea');
    helper.value = text;
    helper.setAttribute('readonly', '');
    helper.style.position = 'fixed';
    helper.style.top = '-1000px';
    helper.style.opacity = '0';
    document.body.append(helper);
    helper.select();
    let copied = false;
    try {
      copied = document.execCommand('copy');
    } catch (error) {
      copied = false;
    }
    helper.remove();
    return copied;
  }

  document.addEventListener('click', async event => {
    const copyButton = event.target instanceof Element ? event.target.closest('[data-copy-request]') : null;
    if (copyButton) {
      const targetId = copyButton.getAttribute('data-copy-target');
      const source = targetId ? document.getElementById(targetId) : null;
      if (!source) return;
      const label = copyButton.querySelector('[data-copy-label]');
      const originalLabel = label ? label.textContent : '';
      try {
        const copied = await copyToClipboard(source.value);
        if (!copied) throw new Error('copy failed');
        if (label) {
          label.textContent = 'Скопировано';
          window.setTimeout(() => {
            label.textContent = originalLabel;
          }, 2000);
        }
        showToast('Текст заявки скопирован.');
      } catch (error) {
        if (label && originalLabel) label.textContent = originalLabel;
        showToast('Не удалось скопировать. Откройте блок «Текст заявки для копирования».', 'error');
      }
      return;
    }

    const printButton = event.target instanceof Element ? event.target.closest('[data-print-request]') : null;
    if (printButton) {
      window.print();
    }
  });

  /* ===== Media library page ===== */
  function initMediaPage() {
    const page = document.querySelector('[data-media-page]');
    if (!page) return;
    const grid = page.querySelector('#media-page-grid');
    const search = page.querySelector('#media-search');
    const tabs = [...page.querySelectorAll('[data-media-page-filter]')];
    const empty = page.querySelector('#media-page-empty');
    const fileInput = page.querySelector('#media-page-file');
    const status = page.querySelector('#media-page-status');
    const totalCount = page.querySelector('[data-media-total-count]');
    const totalSize = page.querySelector('[data-media-total-size]');
    if (!grid) return;
    const csrf = grid.dataset.csrf || '';
    let filter = 'all';
    let totalBytes = parseInt(grid.dataset.totalSize || '0', 10) || 0;

    const formatSize = bytes => {
      if (bytes < 1024) return bytes + ' Б';
      if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' КБ';
      return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' МБ';
    };

    const updateFilter = () => {
      const query = (search ? search.value : '').trim().toLowerCase();
      let shown = 0;
      grid.querySelectorAll('.media-card').forEach(card => {
        const typeOk = filter === 'all' || card.dataset.mediaType === filter;
        const name = (card.dataset.mediaName || card.dataset.mediaPath || '').toLowerCase();
        const matches = typeOk && (!query || name.includes(query));
        card.hidden = !matches;
        if (matches) shown++;
      });
      if (empty) empty.hidden = shown !== 0;
    };

    const setStatus = (text, isError = false) => {
      if (!status) return;
      status.textContent = text;
      status.classList.toggle('is-error', isError);
    };

    const setFilter = value => {
      filter = value || 'all';
      tabs.forEach(tab => tab.classList.toggle('is-active', (tab.dataset.mediaPageFilter || 'all') === filter));
      updateFilter();
    };

    const buildCard = item => {
      const card = document.createElement('article');
      card.className = 'media-card';
      card.dataset.mediaPath = item.path;
      card.dataset.mediaType = item.type;
      card.dataset.mediaName = item.name || '';
      card.dataset.mediaSize = String(item.size || 0);

      const thumb = document.createElement('div');
      thumb.className = 'media-card-thumb';
      if (item.type === 'image') {
        const image = document.createElement('img');
        image.src = '../' + item.path;
        image.alt = '';
        image.loading = 'lazy';
        thumb.append(image);
      } else {
        const video = document.createElement('video');
        video.src = '../' + item.path;
        video.muted = true;
        video.preload = 'metadata';
        video.playsInline = true;
        thumb.append(video);
        const play = document.createElement('span');
        play.className = 'editor-media-play';
        play.setAttribute('aria-hidden', 'true');
        play.textContent = '▶';
        thumb.append(play);
      }
      const badge = document.createElement('span');
      badge.className = 'media-type-badge';
      badge.textContent = item.type === 'image' ? 'Изображение' : 'Видео';
      thumb.append(badge);

      const body = document.createElement('div');
      body.className = 'media-card-body';
      const name = document.createElement('strong');
      name.className = 'media-card-name';
      name.title = item.path;
      name.textContent = item.name || item.path;
      const meta = document.createElement('span');
      meta.className = 'media-card-meta';
      meta.textContent = formatSize(Number(item.size || 0));
      const usage = document.createElement('span');
      usage.className = 'media-card-usage';
      usage.title = 'Файл не используется на страницах сайта';
      usage.textContent = 'Не используется';
      const actions = document.createElement('div');
      actions.className = 'media-card-actions';
      const form = document.createElement('form');
      form.method = 'post';
      form.dataset.confirmForm = '';
      form.dataset.confirm = 'Удалить файл ' + (item.name || item.path) + '? Это действие нельзя отменить.';
      const makeHidden = (fieldName, fieldValue) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = fieldName;
        input.value = fieldValue;
        return input;
      };
      form.append(makeHidden('csrf', csrf), makeHidden('action', 'delete_media'), makeHidden('path', item.path));
      const removeButton = document.createElement('button');
      removeButton.className = 'admin-btn admin-btn--ghost admin-btn--sm';
      removeButton.type = 'submit';
      removeButton.textContent = 'Удалить';
      form.append(removeButton);
      actions.append(form);
      body.append(name, meta, usage, actions);
      card.append(thumb, body);
      return card;
    };

    tabs.forEach(tab => {
      tab.addEventListener('click', () => setFilter(tab.dataset.mediaPageFilter || 'all'));
    });
    if (search) search.addEventListener('input', updateFilter);
    updateFilter();

    if (fileInput) {
      fileInput.addEventListener('change', async () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;
        setStatus('Загружаю файл…', false);
        fileInput.disabled = true;
        const body = new FormData();
        body.append('csrf', csrf);
        body.append('action', 'upload_media');
        body.append('file', file);
        try {
          const response = await fetch('./', {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: {
              'X-Requested-With': 'fetch',
              'Accept': 'application/json',
            },
          });
          let payload = null;
          try {
            payload = await response.json();
          } catch (parseError) {
            payload = null;
          }
          if (!response.ok || !payload || !payload.ok) {
            throw new Error(payload && payload.message ? payload.message : 'Не удалось загрузить файл.');
          }
          if (search) search.value = '';
          setFilter('all');
          const card = buildCard(payload.item);
          grid.prepend(card);
          updateFilter();
          totalBytes += Number(payload.item.size || 0);
          if (totalCount) totalCount.textContent = String((parseInt(totalCount.textContent, 10) || 0) + 1);
          if (totalSize) totalSize.textContent = formatSize(totalBytes);
          setStatus('');
          showToast(payload.message || 'Файл загружен.');
        } catch (error) {
          setStatus(error instanceof Error && error.message ? error.message : 'Не удалось загрузить файл.', true);
        } finally {
          fileInput.disabled = false;
          fileInput.value = '';
        }
      });
    }
  }

  /* ===== Repeaters for header/footer settings ===== */
  function initChromeRepeater() {
    document.querySelectorAll('[data-repeater]').forEach(repeater => {
      const list = repeater.querySelector('[data-repeater-list]');
      const addButton = repeater.querySelector('[data-repeater-add]');
      const template = repeater.querySelector('template[data-repeater-template]');
      if (!list || !addButton || !template) return;
      addButton.addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector('[data-repeater-row]');
        list.append(fragment);
        const firstInput = row ? row.querySelector('input') : null;
        if (firstInput) firstInput.focus();
      });
    });
    document.addEventListener('click', event => {
      const removeButton = event.target instanceof Element ? event.target.closest('[data-repeater-remove]') : null;
      if (!removeButton) return;
      const row = removeButton.closest('[data-repeater-row]');
      if (row) row.remove();
    });
  }
})();
