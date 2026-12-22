(() => {
  const toast = (message, type = 'success') => {
    if (typeof window.adminToast === 'function') {
      window.adminToast(message, type);
    } else {
      window.alert(message);
    }
  };

  /* Demo action buttons and links */
  document.addEventListener('click', event => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;
    const refresh = target.closest('[data-demo-refresh]');
    if (refresh) {
      event.preventDefault();
      window.location.reload();
      return;
    }
    const action = target.closest('[data-demo-action]');
    if (action) {
      event.preventDefault();
      toast(action.getAttribute('data-demo-action') || 'Это демо-версия: действие недоступно.');
    }
  });

  /* Demo forms */
  document.addEventListener('submit', event => {
    const form = event.target instanceof Element ? event.target.closest('form') : null;
    if (!form) return;
    if (!form.matches('[data-demo-form], [data-demo-status]')) return;
    event.preventDefault();
    if (form.matches('[data-demo-status]')) {
      handleDemoStatus(form);
      return;
    }
    toast('Это демо-версия: изменения не сохраняются.');
  });

  function handleDemoStatus(form) {
    const details = form.closest('.demo-request-detail');
    const select = form.querySelector('select[name="status"]');
    if (!details || !select) return;
    const label = select.options[select.selectedIndex] ? select.options[select.selectedIndex].textContent : select.value;
    const detailChip = details.querySelector('.admin-request-detail-head [data-status-chip]');
    if (detailChip) {
      detailChip.className = 'admin-chip admin-chip--' + select.value;
      detailChip.textContent = label;
    }
    const id = details.dataset.detailId;
    const listItem = document.querySelector('.admin-request-item[data-request-id="' + id + '"]');
    if (listItem) {
      const listChip = listItem.querySelector('[data-status-chip]');
      if (listChip) {
        listChip.className = 'admin-chip admin-chip--' + select.value;
        listChip.textContent = label;
      }
    }
    toast('Статус изменён (демо): ' + label);
  }

  /* Requests page: filters, search and detail switching */
  const requestsRoot = document.querySelector('[data-demo-requests]');
  if (requestsRoot) {
    const tabs = [...requestsRoot.querySelectorAll('[data-demo-tab]')];
    const items = [...requestsRoot.querySelectorAll('.admin-request-item')];
    const details = [...requestsRoot.querySelectorAll('.demo-request-detail')];
    const search = requestsRoot.querySelector('#requests-q');
    const summary = requestsRoot.querySelector('#demo-list-summary');
    const empty = requestsRoot.querySelector('#demo-request-empty');
    let activeStatus = 'all';

    const selectRequest = id => {
      items.forEach(item => {
        const selected = item.dataset.requestId === String(id);
        item.classList.toggle('is-selected', selected);
        if (selected) item.setAttribute('aria-current', 'true');
        else item.removeAttribute('aria-current');
      });
      details.forEach(detail => {
        detail.hidden = detail.dataset.detailId !== String(id);
      });
    };

    const applyFilter = () => {
      const query = (search ? search.value : '').trim().toLowerCase();
      let shown = 0;
      items.forEach(item => {
        const matchesStatus = activeStatus === 'all' || item.dataset.status === activeStatus;
        const matchesSearch = !query || (item.dataset.search || '').includes(query);
        const visible = matchesStatus && matchesSearch;
        item.hidden = !visible;
        if (visible) shown++;
      });
      if (summary) {
        summary.textContent = shown > 0 ? 'Показано ' + shown + ' из ' + items.length : 'Заявок не найдено';
      }
      if (empty) empty.hidden = shown !== 0;
      const selected = requestsRoot.querySelector('.admin-request-item.is-selected');
      if (!selected || selected.hidden) {
        const first = items.find(item => !item.hidden);
        if (first) selectRequest(first.dataset.requestId);
      }
    };

    tabs.forEach(tab => {
      tab.addEventListener('click', event => {
        event.preventDefault();
        activeStatus = tab.dataset.demoTab || 'all';
        tabs.forEach(item => {
          const active = item === tab;
          item.classList.toggle('is-active', active);
          if (active) item.setAttribute('aria-current', 'true');
          else item.removeAttribute('aria-current');
        });
        applyFilter();
      });
    });

    items.forEach(item => {
      item.addEventListener('click', event => {
        event.preventDefault();
        selectRequest(item.dataset.requestId);
      });
    });

    if (search) search.addEventListener('input', applyFilter);
    applyFilter();
  }

  /* Pages library search */
  const pageSearch = document.querySelector('#editor-page-search');
  const pageList = document.querySelector('#editor-pages');
  if (pageSearch && pageList) {
    const items = [...pageList.querySelectorAll('.editor-page-item')];
    const counter = document.querySelector('#editor-pages-count');
    const empty = document.querySelector('#editor-pages-empty');
    const apply = () => {
      const query = pageSearch.value.trim().toLowerCase();
      let shown = 0;
      items.forEach(item => {
        const matches = !query || (item.dataset.search || '').includes(query);
        item.hidden = !matches;
        if (matches) shown++;
      });
      if (counter) counter.textContent = query ? 'Найдено: ' + shown : 'Всего: ' + items.length;
      if (empty) empty.hidden = shown !== 0;
    };
    pageSearch.addEventListener('input', apply);
    pageSearch.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        pageSearch.value = '';
        apply();
      }
    });
    apply();
  }

  /* Editor demo: expand groups and mobile preview toggle */
  const editorForm = document.querySelector('#demo-editor');
  if (editorForm) {
    const groups = [...editorForm.querySelectorAll('.editor-group')];
    const expand = editorForm.querySelector('#editor-expand-all');
    const syncExpand = () => {
      if (!expand) return;
      const allOpen = groups.length > 0 && groups.every(group => group.open);
      expand.textContent = allOpen ? 'Свернуть всё' : 'Развернуть всё';
    };
    if (expand) {
      expand.addEventListener('click', () => {
        const allOpen = groups.every(group => group.open);
        groups.forEach(group => { group.open = !allOpen; });
        syncExpand();
      });
    }
    groups.forEach(group => group.addEventListener('toggle', syncExpand));
    syncExpand();

    const toggle = editorForm.querySelector('#editor-preview-toggle');
    const label = toggle ? toggle.querySelector('[data-preview-toggle-label]') : null;
    const previewPane = editorForm.querySelector('#editor-preview-pane');
    if (toggle) {
      toggle.addEventListener('click', () => {
        const open = !editorForm.classList.contains('editor-preview-open');
        editorForm.classList.toggle('editor-preview-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        if (label) label.textContent = open ? 'Скрыть предпросмотр' : 'Предпросмотр';
        if (open && previewPane) previewPane.scrollIntoView({ block: 'start' });
      });
    }
  }
})();
