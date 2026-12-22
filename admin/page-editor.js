(() => {
  initMediaLibrary();
  initWizard();
  initLibrary();
  const form = document.querySelector('#page-editor');
  if (form) initEditor(form);

  function updateMediaPreview(wrapper) {
    const input = wrapper.querySelector('[data-media-input]');
    const preview = wrapper.querySelector('[data-media-preview]');
    if (!input || !preview) return;
    const value = input.value.trim();
    preview.textContent = '';
    preview.classList.toggle('is-empty', !value);
    if (!value) {
      const empty = document.createElement('span');
      empty.className = 'editor-media-preview-empty';
      empty.textContent = 'Файл не выбран';
      preview.append(empty);
      return;
    }
    if (/\.(?:mp4|webm)(?:[?#].*)?$/i.test(value)) {
      const icon = document.createElement('span');
      icon.className = 'editor-media-preview-video';
      icon.setAttribute('aria-hidden', 'true');
      icon.textContent = '▶';
      const label = document.createElement('span');
      label.className = 'editor-media-preview-label';
      label.textContent = 'Видео';
      preview.append(icon, label);
    } else {
      const image = document.createElement('img');
      image.src = '../' + value.replace(/^\/+/, '');
      image.alt = '';
      preview.append(image);
    }
  }

  function initMediaLibrary() {
    const modal = document.getElementById('editor-media-modal');
    if (!modal) return;
    const dialog = modal.querySelector('.editor-media-dialog');
    const grid = modal.querySelector('#editor-media-grid');
    const search = modal.querySelector('#editor-media-search');
    const status = modal.querySelector('#editor-media-status');
    const fileInput = modal.querySelector('#editor-media-file');
    const empty = modal.querySelector('#editor-media-empty');
    const fieldLabel = modal.querySelector('[data-media-field-label]');
    const csrf = modal.dataset.csrf || '';
    const tabs = [...modal.querySelectorAll('[data-media-tab], .editor-media-tab')];
    let activeWrapper = null;
    let activeTrigger = null;
    let activeFilter = 'all';

    const setStatus = (text, isError = false) => {
      if (!status) return;
      status.textContent = text;
      status.classList.toggle('is-error', isError);
    };

    const updateCards = () => {
      if (!grid) return;
      const query = (search ? search.value : '').trim().toLowerCase();
      let shown = 0;
      grid.querySelectorAll('.editor-media-card').forEach(card => {
        const typeOk = activeFilter === 'all' || card.dataset.mediaType === activeFilter;
        const name = (card.dataset.mediaName || card.dataset.mediaPath || '').toLowerCase();
        const matches = typeOk && (!query || name.includes(query));
        card.hidden = !matches;
        if (matches) shown++;
      });
      if (empty) empty.hidden = shown !== 0;
    };

    const setFilter = filter => {
      activeFilter = filter || 'all';
      tabs.forEach(tab => tab.classList.toggle('is-active', (tab.dataset.mediaFilter || 'all') === activeFilter));
      updateCards();
    };

    const closeModal = () => {
      if (modal.hidden) return;
      modal.hidden = true;
      document.body.classList.remove('editor-media-open');
      activeWrapper = null;
      if (activeTrigger && typeof activeTrigger.focus === 'function') {
        activeTrigger.focus();
      }
      activeTrigger = null;
    };

    const openModal = (wrapper, trigger) => {
      activeWrapper = wrapper;
      activeTrigger = trigger || null;
      if (search) search.value = '';
      if (fieldLabel) fieldLabel.textContent = wrapper.dataset.mediaLabel || 'медиа';
      setStatus('');
      setFilter('all');
      modal.hidden = false;
      document.body.classList.add('editor-media-open');
      if (search) search.focus();
      else if (dialog) dialog.focus();
    };

    const applyChoice = value => {
      if (!activeWrapper) return;
      const input = activeWrapper.querySelector('[data-media-input]');
      if (!input) return;
      input.value = value;
      updateMediaPreview(activeWrapper);
      if (typeof activeWrapper.__mediaChange === 'function') {
        activeWrapper.__mediaChange(value);
      } else {
        input.dispatchEvent(new Event('input', { bubbles: true }));
      }
    };

    const chooseMedia = path => {
      if (!activeWrapper) return;
      applyChoice(path);
      closeModal();
    };

    document.addEventListener('click', event => {
      if (!(event.target instanceof Element)) return;
      const openButton = event.target.closest('[data-media-open]');
      if (openButton) {
        const wrapper = openButton.closest('[data-media-field]');
        if (wrapper) {
          event.preventDefault();
          openModal(wrapper, openButton);
        }
        return;
      }
      const clearButton = event.target.closest('[data-media-clear]');
      if (clearButton) {
        const wrapper = clearButton.closest('[data-media-field]');
        if (!wrapper) return;
        event.preventDefault();
        const input = wrapper.querySelector('[data-media-input]');
        if (input) input.value = '';
        updateMediaPreview(wrapper);
        if (typeof wrapper.__mediaChange === 'function') wrapper.__mediaChange('');
        else if (input) input.dispatchEvent(new Event('input', { bubbles: true }));
      }
    });

    modal.addEventListener('click', event => {
      if (!(event.target instanceof Element)) return;
      if (event.target.closest('[data-media-close]')) {
        closeModal();
        return;
      }
      const card = event.target.closest('.editor-media-card');
      if (card && grid && grid.contains(card)) {
        chooseMedia(card.dataset.mediaPath || '');
        return;
      }
      const tab = event.target.closest('.editor-media-tab');
      if (tab) {
        setFilter(tab.dataset.mediaFilter || 'all');
      }
    });

    if (search) {
      search.addEventListener('input', updateCards);
      search.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeModal();
      });
    }
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !modal.hidden) closeModal();
    });

    const addMediaCard = item => {
      if (!grid) return;
      const card = document.createElement('button');
      card.type = 'button';
      card.className = 'editor-media-card';
      card.dataset.mediaPath = item.path;
      card.dataset.mediaType = item.type;
      card.dataset.mediaName = item.name || '';
      const thumb = document.createElement('span');
      thumb.className = 'editor-media-thumb';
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
      const name = document.createElement('span');
      name.className = 'editor-media-name';
      name.textContent = item.path;
      card.append(thumb, name);
      grid.prepend(card);
    };

    if (fileInput) {
      fileInput.addEventListener('change', async () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;
        setStatus('Загружаю файл…');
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
          addMediaCard(payload.item);
          updateCards();
          if (typeof window.adminToast === 'function') {
            window.adminToast(payload.message || 'Файл загружен.');
          }
          chooseMedia(payload.item.path);
        } catch (error) {
          setStatus(error instanceof Error && error.message ? error.message : 'Не удалось загрузить файл.', true);
        } finally {
          fileInput.disabled = false;
          fileInput.value = '';
        }
      });
    }

    document.querySelectorAll('[data-media-field]').forEach(updateMediaPreview);
  }

  function initWizard() {
    const wizard = document.getElementById('editor-wizard');
    if (!wizard) return;
    const title = wizard.querySelector('#wizard-title');
    const slug = wizard.querySelector('#wizard-slug');
    if (!title || !slug) return;
    const map = {
      'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'е': 'e', 'ё': 'e',
      'ж': 'zh', 'з': 'z', 'и': 'i', 'й': 'y', 'к': 'k', 'л': 'l', 'м': 'm',
      'н': 'n', 'о': 'o', 'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'у': 'u',
      'ф': 'f', 'х': 'h', 'ц': 'ts', 'ч': 'ch', 'ш': 'sh', 'щ': 'sch', 'ъ': '',
      'ы': 'y', 'ь': '', 'э': 'e', 'ю': 'yu', 'я': 'ya',
    };
    const transliterate = value => value.toLowerCase().split('').map(char => map[char] ?? char).join('')
      .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 70).replace(/-+$/g, '');
    let slugTouched = slug.value.trim() !== '';
    const updateSlug = () => {
      if (slugTouched) return;
      slug.value = transliterate(title.value);
    };
    title.addEventListener('input', updateSlug);
    slug.addEventListener('input', () => {
      slugTouched = slug.value.trim() !== '';
    });
    if (!slugTouched) updateSlug();
  }

  function initLibrary() {
    const search = document.querySelector('#editor-page-search');
    const list = document.querySelector('#editor-pages');
    if (!search || !list) return;
    const items = [...list.querySelectorAll('.editor-page-item')];
    const empty = document.querySelector('#editor-pages-empty');
    const counter = document.querySelector('#editor-pages-count');

    const applyFilter = () => {
      const query = search.value.trim().toLowerCase();
      let shown = 0;
      items.forEach(item => {
        const haystack = (item.dataset.search || item.textContent || '').toLowerCase();
        const matches = !query || haystack.includes(query);
        item.hidden = !matches;
        if (matches) shown++;
      });
      if (empty) empty.hidden = shown !== 0;
      if (counter) counter.textContent = query ? 'Найдено: ' + shown : 'Всего: ' + items.length;
    };

    search.addEventListener('input', applyFilter);
    search.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        search.value = '';
        applyFilter();
      }
    });
    applyFilter();
  }

  function initEditor(form) {
    const status = document.querySelector('#editor-state');
    const stateLabel = status ? status.querySelector('[data-editor-state-label]') : null;
    const fieldsHost = document.querySelector('#editor-fields');
    const frame = document.querySelector('#editor-frame');
    const placeholder = document.querySelector('#editor-preview-placeholder');
    const previewPane = document.querySelector('#editor-preview-pane');
    const previewRefresh = document.querySelector('#editor-preview-refresh');
    const previewToggle = document.querySelector('#editor-preview-toggle');
    const previewToggleLabel = previewToggle ? previewToggle.querySelector('[data-preview-toggle-label]') : null;
    const publish = document.querySelector('#editor-publish');
    const expandAll = document.querySelector('#editor-expand-all');
    const fieldSearch = document.querySelector('#editor-field-search');
    const searchEmpty = document.querySelector('#editor-search-empty');
    const slugInput = document.querySelector('#editor-slug');
    const isNew = form.elements.file.value === 'new';
    const desktopPreview = window.matchMedia('(min-width: 1120px)');
    let draft = null;
    const draftNode = document.getElementById('editor-draft');
    if (draftNode) {
      try {
        draft = JSON.parse(draftNode.textContent || '');
      } catch (error) {
        draft = null;
      }
    }

    let doc = null;
    let ready = false;
    let dirty = false;
    let submitting = false;
    let inputs = 0;
    let savedOpenState = null;
    let previewTimer = null;
    let siteChrome = null;
    let siteContact = null;

    function setStatus(state, text) {
      if (!status) return;
      status.dataset.state = state;
      if (stateLabel) stateLabel.textContent = text;
      else status.textContent = text;
    }

    function setDirty(next) {
      dirty = Boolean(next);
      if (!ready) return;
      setStatus(dirty ? 'dirty' : 'clean', dirty ? 'Есть несохранённые изменения' : 'Изменений нет');
      if (publish) publish.disabled = !dirty || submitting;
    }

    function schedulePreview(delay = 450) {
      if (!ready) return;
      window.clearTimeout(previewTimer);
      previewTimer = window.setTimeout(() => {
        if (desktopPreview.matches || form.classList.contains('editor-preview-open')) {
          renderPreview();
        }
      }, delay);
    }

    function addField(container, label, value, apply, options = {}) {
      const {
        multiline = false,
        media = false,
        required = false,
        counterLimit = 0,
        hint = '',
      } = options;
      const row = document.createElement('div');
      row.className = 'editor-field';
      const head = document.createElement('div');
      head.className = 'editor-field-head';
      const caption = document.createElement('label');
      const input = document.createElement(multiline ? 'textarea' : 'input');
      input.id = 'content-field-' + ++inputs;
      caption.htmlFor = input.id;
      caption.textContent = label;
      if (required) {
        input.required = true;
        const mark = document.createElement('span');
        mark.className = 'editor-required';
        mark.setAttribute('aria-hidden', 'true');
        mark.textContent = ' *';
        caption.append(mark);
      }
      input.value = value;

      let counter = null;
      if (counterLimit > 0) {
        counter = document.createElement('span');
        counter.className = 'editor-counter';
        head.append(caption, counter);
      } else {
        head.append(caption);
      }

      let hintElement = null;
      if (hint) {
        hintElement = document.createElement('p');
        hintElement.className = 'editor-field-hint';
        hintElement.textContent = hint;
      }

      const updateCounter = () => {
        if (!counter) return;
        const length = input.value.length;
        counter.textContent = length + ' / ' + counterLimit;
        counter.classList.toggle('is-over', length > counterLimit);
      };

      if (media) {
        input.readOnly = true;
        input.setAttribute('data-media-input', '');
        input.placeholder = 'Файл не выбран';
        const wrapper = document.createElement('div');
        wrapper.className = 'editor-media-field';
        wrapper.setAttribute('data-media-field', '');
        wrapper.dataset.mediaLabel = label;
        const preview = document.createElement('div');
        preview.className = 'editor-media-preview';
        preview.setAttribute('data-media-preview', '');
        const inputRow = document.createElement('div');
        inputRow.className = 'editor-media-input-row';
        const actions = document.createElement('div');
        actions.className = 'editor-media-actions';
        const openButton = document.createElement('button');
        openButton.type = 'button';
        openButton.className = 'admin-btn admin-btn--secondary admin-btn--sm';
        openButton.setAttribute('data-media-open', '');
        openButton.textContent = 'Выбрать из медиатеки';
        const clearButton = document.createElement('button');
        clearButton.type = 'button';
        clearButton.className = 'admin-btn admin-btn--ghost admin-btn--sm';
        clearButton.setAttribute('data-media-clear', '');
        clearButton.textContent = 'Очистить';
        actions.append(openButton, clearButton);
        inputRow.append(input, actions);
        wrapper.append(preview, inputRow);
        wrapper.__mediaChange = nextValue => {
          input.value = nextValue;
          updateMediaPreview(wrapper);
          apply(nextValue);
          if (ready && !submitting) setDirty(true);
          schedulePreview();
        };
        row.dataset.searchText = [label, hint, 'изображение видео файл'].join(' ').toLowerCase();
        updateCounter();
        row.append(head, wrapper);
        if (hintElement) row.append(hintElement);
        updateMediaPreview(wrapper);
        container.append(row);
        return row;
      }

      input.addEventListener('input', () => {
        apply(input.value);
        updateCounter();
        if (ready && !submitting) setDirty(true);
        schedulePreview();
      });

      row.dataset.searchText = [label, hint, ''].join(' ').toLowerCase();
      updateCounter();
      row.append(head, input);
      if (hintElement) row.append(hintElement);
      container.append(row);
      return row;
    }

    function group(title, opened = false) {
      const section = document.createElement('details');
      section.className = 'editor-group';
      section.open = opened;
      section.dataset.groupTitle = title;
      const summary = document.createElement('summary');
      summary.className = 'editor-group-summary';
      const titleSpan = document.createElement('span');
      titleSpan.className = 'editor-group-title';
      titleSpan.textContent = title;
      const countSpan = document.createElement('span');
      countSpan.className = 'editor-group-count';
      countSpan.textContent = '0';
      summary.append(titleSpan, countSpan);
      section.append(summary);
      section.addEventListener('toggle', () => {
        if (!fieldSearch || !fieldSearch.value.trim()) syncExpandAllLabel();
      });
      fieldsHost.append(section);
      return section;
    }

    function refreshGroupCounts() {
      fieldsHost.querySelectorAll('details.editor-group').forEach(section => {
        const count = section.querySelectorAll('.editor-field').length;
        const badge = section.querySelector('.editor-group-count');
        if (badge) {
          badge.textContent = String(count);
          badge.setAttribute('aria-label', 'Полей: ' + count);
        }
      });
    }

    function visibleGroups() {
      return [...fieldsHost.querySelectorAll('details.editor-group')].filter(section => !section.hidden);
    }

    function syncExpandAllLabel() {
      if (!expandAll) return;
      const groups = visibleGroups();
      const allOpen = groups.length > 0 && groups.every(section => section.open);
      expandAll.textContent = allOpen ? 'Свернуть всё' : 'Развернуть всё';
    }

    function applyFieldSearch(rawQuery) {
      const query = rawQuery.trim().toLowerCase();
      const groups = [...fieldsHost.querySelectorAll('details.editor-group')];
      if (!query) {
        if (savedOpenState) {
          groups.forEach(section => {
            if (savedOpenState.has(section)) section.open = savedOpenState.get(section);
          });
          savedOpenState = null;
        }
        groups.forEach(section => {
          section.hidden = false;
          section.querySelectorAll('.editor-field').forEach(field => { field.hidden = false; });
        });
        if (searchEmpty) searchEmpty.hidden = true;
        syncExpandAllLabel();
        return;
      }
      if (!savedOpenState) {
        savedOpenState = new Map(groups.map(section => [section, section.open]));
      }
      let totalMatches = 0;
      groups.forEach(section => {
        const groupMatches = (section.dataset.groupTitle || '').toLowerCase().includes(query);
        let groupMatchCount = 0;
        section.querySelectorAll('.editor-field').forEach(field => {
          const input = field.querySelector('input:not([type="hidden"]), textarea');
          const haystack = ((field.dataset.searchText || '') + ' ' + (input ? input.value : '')).toLowerCase();
          const matches = groupMatches || haystack.includes(query);
          field.hidden = !matches;
          if (matches) groupMatchCount++;
        });
        section.hidden = groupMatchCount === 0;
        if (groupMatchCount > 0) section.open = true;
        totalMatches += groupMatchCount;
      });
      if (searchEmpty) searchEmpty.hidden = totalMatches !== 0;
      syncExpandAllLabel();
    }

    function editSeo() {
      const initialTitle = isNew ? ((draft && draft.title) || doc.title || '') : doc.title;
      const seo = group('SEO', false);
      let description = doc.querySelector('meta[name="description"]');
      if (!description) {
        description = doc.createElement('meta');
        description.name = 'description';
        doc.head.append(description);
      }
      const initialDescription = isNew ? ((draft && draft.description) || description.content || '') : description.content;
      if (isNew && initialDescription) {
        description.setAttribute('content', initialDescription);
      }
      addField(seo, 'SEO-заголовок', initialTitle, value => {
        doc.title = value;
        doc.querySelector('meta[property="og:title"]')?.setAttribute('content', value);
        if (isNew) {
          const heading = doc.querySelector('main h1');
          if (heading) heading.textContent = value;
        }
      }, {
        required: true,
        counterLimit: 70,
        hint: 'Заголовок вкладки и результата поиска. Рекомендуем до 70 символов.',
      });
      addField(seo, 'SEO-описание', initialDescription, value => {
        description.content = value;
        doc.querySelector('meta[property="og:description"]')?.setAttribute('content', value);
      }, {
        multiline: true,
        counterLimit: 200,
        hint: 'Краткое описание для поисковиков. Рекомендуем до 200 символов.',
      });
    }

    function newContent() {
      const isArticle = form.dataset.section === 'articles';
      const back = isArticle ? 'stati.html' : 'vozmozhnosti.html';
      const initialTitle = draft && typeof draft.title === 'string' ? draft.title : '';
      const initialDescription = draft && typeof draft.description === 'string' ? draft.description : '';
      const initialCover = draft && typeof draft.cover === 'string' ? draft.cover : '';
      doc.querySelector('link[rel="canonical"]')?.setAttribute('href', 'editor-new.html');
      doc.querySelector('main').innerHTML = '<section class="page-head"><div class="w"><a class="article-back" href="' + back +
        '">К списку</a><h1></h1><p class="lead"></p></div></section><section class="sec light"><div class="w article-body"><img hidden alt="" style="max-width:100%;height:auto"><video controls hidden preload="metadata" style="max-width:100%;height:auto"></video><div style="white-space:pre-wrap"></div></div></section>';
      doc.title = initialTitle;
      doc.querySelector('main h1').textContent = initialTitle;
      doc.querySelector('main .lead').textContent = initialDescription;
      const cover = doc.querySelector('main img');
      if (initialCover) {
        cover.src = initialCover;
        cover.hidden = false;
      }
      const area = group('Содержание', true);
      const lead = doc.querySelector('main .lead');
      const body = doc.querySelector('main .article-body div');
      addField(area, 'Краткое описание', initialDescription, value => { lead.textContent = value; }, {
        multiline: true,
        hint: 'Короткий анонс страницы.',
      });
      addField(area, 'Полный текст', '', value => { body.textContent = value; }, {
        multiline: true,
        required: true,
        hint: 'Основной текст материала.',
      });
      for (const [selector, label] of [['img', 'Изображение'], ['video', 'Видео']]) {
        const element = doc.querySelector('main ' + selector);
        addField(area, label, selector === 'img' ? initialCover : '', value => {
          element.hidden = !value.trim();
          if (element.hidden) element.removeAttribute('src');
          else element.setAttribute('src', value.trim());
        }, { media: true });
      }
      addField(area, 'Описание изображения', '', value => { cover.alt = value; }, {
        hint: 'Альтернативный текст для доступности и поиска.',
      });
    }

    function existingContent() {
      const main = doc.querySelector('main');
      const areas = [...main.children].filter(node => node.querySelector('h1,h2,h3,p,img,video'));
      for (const [index, area] of (areas.length ? areas : [main]).entries()) {
        const heading = area.querySelector('h1,h2,h3');
        const section = group(heading?.textContent.trim() || 'Блок ' + (index + 1));
        const walker = doc.createTreeWalker(area, NodeFilter.SHOW_TEXT, {
          acceptNode(node) {
            const parent = node.parentElement;
            return node.data.trim() && parent.closest('h1,h2,h3,h4,p,li,figcaption,.eyebrow,.badge-blue,.stat-num')
              && !parent.closest('script,style,button,option') ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
          }
        });
        while (walker.nextNode()) {
          const node = walker.currentNode;
          const original = node.data;
          const leading = original.match(/^\s*/)[0];
          const trailing = original.match(/\s*$/)[0];
          const name = node.parentElement.closest('h1,h2,h3,h4') ? 'Заголовок' : 'Текст';
          addField(section, name, original.trim(), value => { node.data = leading + value + trailing; }, {
            multiline: name === 'Текст',
          });
        }
        for (const media of area.querySelectorAll('img, video, video source')) {
          addField(section, media.tagName === 'IMG' ? 'Изображение' : 'Видео', media.getAttribute('src') || '',
            value => {
              const path = value.trim();
              if (path !== media.getAttribute('src') && media.id === 'heroVideo') media.dataset.useConfiguredVideo = 'true';
              if (path) media.setAttribute('src', path);
              else media.removeAttribute('src');
            }, { media: true });
          for (const [attribute, label] of (media.tagName === 'IMG' ? [['alt', 'Описание изображения']]
            : media.tagName === 'VIDEO' ? [['poster', 'Обложка видео']] : [])) {
            addField(section, label, media.getAttribute(attribute) || '', value => {
              if (attribute === 'poster' && value !== media.getAttribute(attribute) && media.id === 'heroVideo') media.dataset.useConfiguredVideo = 'true';
              if (value || attribute === 'alt') media.setAttribute(attribute, value);
              else media.removeAttribute(attribute);
            }, { media: attribute === 'poster' });
          }
        }
      }
    }

    function serialize(documentToSerialize) {
      return '<!doctype html>\n' + documentToSerialize.documentElement.outerHTML;
    }

    function applyChromeToPreview(targetDoc, chrome, contact, currentFile) {
      if (contact && typeof contact.phone === 'string' && /^tel:\+[0-9]{8,15}$/.test(contact.href || '')) {
        targetDoc.querySelectorAll('a[href="tel:+78005553535"]').forEach(link => {
          link.href = contact.href;
          link.textContent = contact.phone;
        });
        if (typeof contact.email === 'string' && /^[^\s@]+@[^\s@]+$/.test(contact.email)) {
          targetDoc.querySelectorAll('a[href="mailto:info@videocontrol-ai.ru"]').forEach(link => {
            link.href = 'mailto:' + encodeURIComponent(contact.email).replace('%40', '@');
            if (link.textContent.trim() === 'info@videocontrol-ai.ru') link.textContent = contact.email;
          });
        }
      }
      if (!chrome || typeof chrome !== 'object') return;

      const nav = targetDoc.querySelector('#nav');
      if (nav && Array.isArray(chrome.header_menu)) {
        const items = chrome.header_menu.filter(item => item && typeof item.label === 'string' && typeof item.url === 'string');
        if (items.length) {
          nav.textContent = '';
          items.forEach(item => {
            const link = targetDoc.createElement('a');
            link.href = item.url;
            link.textContent = item.label;
            try {
              const target = new URL(item.url, 'https://preview.local/' + (currentFile || 'index.html'));
              const targetFile = target.pathname.split('/').pop() || 'index.html';
              if (currentFile && currentFile !== 'new' && targetFile === currentFile) {
                link.setAttribute('aria-current', 'page');
              }
            } catch (error) { /* Ignore invalid URLs. */ }
            nav.append(link);
          });
          if (typeof chrome.header_cta_label === 'string' && chrome.header_cta_label.trim()
            && typeof chrome.header_cta_url === 'string' && chrome.header_cta_url.trim()) {
            const cta = targetDoc.createElement('a');
            cta.className = 'btn';
            cta.href = chrome.header_cta_url;
            cta.textContent = chrome.header_cta_label;
            nav.append(cta);
          }
        }
      }

      const footer = targetDoc.querySelector('footer.foot');
      if (!footer) return;
      const description = footer.querySelector('.foot-desc');
      if (description && typeof chrome.footer_description === 'string') description.textContent = chrome.footer_description;
      const columns = footer.querySelectorAll('.foot-cols > div');
      const groups = Array.isArray(chrome.footer_groups) ? chrome.footer_groups : [];
      groups.slice(0, 3).forEach((group, index) => {
        const column = columns[index + 1];
        if (!column || !group || typeof group !== 'object') return;
        const heading = column.querySelector('h4');
        if (heading && typeof group.title === 'string') heading.textContent = group.title;
        const links = Array.isArray(group.links)
          ? group.links.filter(link => link && typeof link.label === 'string' && typeof link.url === 'string')
          : [];
        const list = index === 2 ? column.querySelector('ul.u-mt-16') : column.querySelector('ul');
        if (!list) return;
        list.textContent = '';
        links.forEach(link => {
          const li = targetDoc.createElement('li');
          const anchor = targetDoc.createElement('a');
          anchor.href = link.url;
          anchor.textContent = link.label;
          li.append(anchor);
          list.append(li);
        });
      });
      const legalSpan = footer.querySelector('.foot-legal span');
      if (legalSpan && typeof chrome.footer_copyright === 'string') legalSpan.textContent = chrome.footer_copyright;
      const legalLink = footer.querySelector('.foot-legal a');
      if (legalLink) {
        if (typeof chrome.footer_privacy_label === 'string') legalLink.textContent = chrome.footer_privacy_label;
        if (typeof chrome.footer_privacy_url === 'string' && chrome.footer_privacy_url.trim()) legalLink.href = chrome.footer_privacy_url;
      }
      const credits = footer.querySelector('.foot-credits span');
      if (credits && typeof chrome.footer_credits === 'string') credits.textContent = chrome.footer_credits;
    }

    function renderPreview() {
      if (!doc) return;
      const copy = doc.cloneNode(true);
      applyChromeToPreview(copy, siteChrome, siteContact, form.elements.file.value);
      const base = copy.createElement('base');
      base.href = new URL('../', location.href).href;
      copy.head.prepend(base);
      frame.srcdoc = serialize(copy);
      frame.hidden = false;
      if (placeholder) placeholder.hidden = true;
    }

    fetch('phone.php', { cache: 'no-store' })
      .then(response => response.ok ? response.json() : null)
      .then(contact => {
        if (!contact || typeof contact !== 'object') return;
        siteContact = contact;
        if (contact.chrome && typeof contact.chrome === 'object') {
          siteChrome = contact.chrome;
        }
        if (ready && (desktopPreview.matches || form.classList.contains('editor-preview-open'))) {
          renderPreview();
        }
      })
      .catch(() => { /* Preview uses static HTML when settings are unavailable. */ });

    if (expandAll) {
      expandAll.addEventListener('click', () => {
        const groups = visibleGroups();
        const allOpen = groups.length > 0 && groups.every(section => section.open);
        groups.forEach(section => { section.open = !allOpen; });
        syncExpandAllLabel();
      });
    }

    if (fieldSearch) {
      fieldSearch.addEventListener('input', () => applyFieldSearch(fieldSearch.value));
      fieldSearch.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          fieldSearch.value = '';
          applyFieldSearch('');
        }
      });
    }

    if (slugInput) {
      slugInput.addEventListener('input', () => {
        if (ready && !submitting) setDirty(true);
      });
    }

    if (previewRefresh) {
      previewRefresh.addEventListener('click', renderPreview);
    }

    if (previewToggle) {
      previewToggle.addEventListener('click', () => {
        const willOpen = !form.classList.contains('editor-preview-open');
        form.classList.toggle('editor-preview-open', willOpen);
        previewToggle.setAttribute('aria-expanded', String(willOpen));
        if (previewToggleLabel) previewToggleLabel.textContent = willOpen ? 'Скрыть предпросмотр' : 'Предпросмотр';
        if (willOpen) {
          renderPreview();
          if (previewPane) previewPane.scrollIntoView({ block: 'start' });
        }
      });
    }

    const onDesktopPreviewChange = () => {
      if (!desktopPreview.matches) return;
      form.classList.remove('editor-preview-open');
      if (previewToggle) previewToggle.setAttribute('aria-expanded', 'false');
      if (previewToggleLabel) previewToggleLabel.textContent = 'Предпросмотр';
      renderPreview();
    };
    if (desktopPreview.addEventListener) desktopPreview.addEventListener('change', onDesktopPreviewChange);
    else desktopPreview.addListener(onDesktopPreviewChange);

    form.addEventListener('submit', event => {
      if (!doc || !ready || submitting) {
        event.preventDefault();
        return;
      }
      if (!form.reportValidity()) {
        event.preventDefault();
        return;
      }
      form.elements.html.value = serialize(doc);
      submitting = true;
      if (publish) {
        publish.disabled = true;
        publish.textContent = 'Публикую…';
      }
      setStatus('publishing', 'Публикую изменения…');
    });

    window.addEventListener('beforeunload', event => {
      if (!dirty || submitting) return;
      event.preventDefault();
      event.returnValue = '';
    });

    fetch('../' + encodeURIComponent(form.dataset.template), { cache: 'no-store' })
      .then(response => {
        if (!response.ok) throw new Error('Page unavailable');
        return response.text();
      })
      .then(html => {
        doc = new DOMParser().parseFromString(html, 'text/html');
        if (!doc.querySelector('main')) throw new Error('Missing page content');
        if (isNew) newContent();
        else existingContent();
        editSeo();
        refreshGroupCounts();
        ready = true;
        setDirty(false);
        syncExpandAllLabel();
        if (expandAll) expandAll.disabled = false;
        if (fieldSearch) fieldSearch.disabled = false;
        if (previewToggle) previewToggle.disabled = false;
        if (previewRefresh) previewRefresh.disabled = false;
        if (desktopPreview.matches) renderPreview();
      })
      .catch(() => {
        setStatus('error', 'Не удалось загрузить страницу. Обновите редактор.');
        if (placeholder) placeholder.textContent = 'Не удалось загрузить страницу. Обновите редактор.';
      });
  }
})();
