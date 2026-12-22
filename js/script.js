(() => {
  function injectSiteHtml(html, target) {
    if (typeof html !== 'string' || !html.trim() || !target) return;
    const template = document.createElement('template');
    template.innerHTML = html;
    [...template.content.childNodes].forEach(node => {
      let output;
      if (node.nodeType === Node.ELEMENT_NODE && node.tagName === 'SCRIPT') {
        const script = document.createElement('script');
        [...node.attributes].forEach(attr => script.setAttribute(attr.name, attr.value));
        script.textContent = node.textContent;
        output = script;
      } else {
        output = node.cloneNode(true);
      }
      target.append(output);
    });
  }

  function applySiteChrome(chrome) {
    if (!chrome || typeof chrome !== 'object') return;
    const nav = document.querySelector('#nav');
    if (nav && Array.isArray(chrome.header_menu)) {
      const items = chrome.header_menu.filter(item => item && typeof item.label === 'string' && typeof item.url === 'string');
      if (items.length) {
        const currentPath = location.pathname.split('/').pop() || 'index.html';
        const fragment = document.createDocumentFragment();
        items.forEach(item => {
          const link = document.createElement('a');
          link.href = item.url;
          link.textContent = item.label;
          try {
            const target = new URL(item.url, location.href);
            if (target.origin === location.origin && (target.pathname.split('/').pop() || 'index.html') === currentPath) {
              link.setAttribute('aria-current', 'page');
            }
          } catch (error) { /* Ignore invalid URLs. */ }
          fragment.append(link);
        });
        if (typeof chrome.header_cta_label === 'string' && chrome.header_cta_label.trim()
          && typeof chrome.header_cta_url === 'string' && chrome.header_cta_url.trim()) {
          const cta = document.createElement('a');
          cta.className = 'btn';
          cta.href = chrome.header_cta_url;
          cta.textContent = chrome.header_cta_label;
          fragment.append(cta);
        }
        nav.textContent = '';
        nav.append(fragment);
      }
    }

    const footer = document.querySelector('footer.foot');
    if (footer) {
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
          const li = document.createElement('li');
          const anchor = document.createElement('a');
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

    injectSiteHtml(chrome.head_scripts, document.head);
    injectSiteHtml(chrome.body_scripts, document.body);
  }

  function formatPhoneDigits(rawDigits) {
    let digits = String(rawDigits || '').replace(/\D/g, '');
    if (!digits) return '';
    if (digits[0] === '8') digits = '7' + digits.slice(1);
    else if (digits[0] !== '7') digits = '7' + digits;
    digits = digits.slice(0, 11);
    const local = digits.slice(1);
    let out = '+7';
    if (local.length) out += ' (' + local.slice(0, 3);
    if (local.length >= 3) out += ')';
    if (local.length > 3) out += ' ' + local.slice(3, 6);
    if (local.length > 6) out += '-' + local.slice(6, 8);
    if (local.length > 8) out += '-' + local.slice(8, 10);
    return out;
  }

  function attachPhoneMask(input) {
    input.setAttribute('inputmode', 'numeric');
    input.setAttribute('maxlength', '18');
    input.setAttribute('placeholder', '+7 (___) ___-__-__');
    const applyMask = () => {
      const raw = input.value;
      let digits = raw.replace(/\D/g, '');
      const previousDigits = input.dataset.maskDigits || '';
      const previousLength = Number(input.dataset.maskLength || 0);
      if (previousDigits && digits === previousDigits && raw.length < previousLength) {
        digits = previousDigits.slice(0, -1);
      }
      const formatted = formatPhoneDigits(digits);
      input.value = formatted;
      input.dataset.maskDigits = formatted.replace(/\D/g, '');
      input.dataset.maskLength = String(formatted.length);
      if (formatted === '') {
        delete input.dataset.maskDigits;
        delete input.dataset.maskLength;
      }
    };
    input.addEventListener('input', applyMask);
    input.addEventListener('blur', () => {
      if (input.value.replace(/\D/g, '') === '7') {
        input.value = '';
        delete input.dataset.maskDigits;
        delete input.dataset.maskLength;
      }
    });
    if (input.value) applyMask();
  }

  function attachEmailMask(input) {
    input.setAttribute('inputmode', 'email');
    input.setAttribute('autocapitalize', 'none');
    input.setAttribute('spellcheck', 'false');
    const applyMask = () => {
      const raw = input.value;
      let cleaned = raw.toLowerCase().replace(/\s+/g, '').replace(/[^a-z0-9._%+@-]/g, '');
      const atIndex = cleaned.indexOf('@');
      if (atIndex !== -1) {
        cleaned = cleaned.slice(0, atIndex + 1) + cleaned.slice(atIndex + 1).replace(/@/g, '');
      }
      cleaned = cleaned.replace(/^[.@]+/, '');
      if (cleaned !== raw) {
        input.value = cleaned;
      }
    };
    input.addEventListener('input', applyMask);
    input.addEventListener('blur', () => {
      input.value = input.value.trim().replace(/^@+/, '');
    });
  }

  function initInputMasks() {
    document.querySelectorAll('input[type="tel"]').forEach(attachPhoneMask);
    document.querySelectorAll('input[type="email"]').forEach(attachEmailMask);
  }

  initInputMasks();

  if (location.protocol === 'http:' || location.protocol === 'https:') {
    const sitePhoneLinks = document.querySelectorAll('a[href="tel:+78005553535"]');
    const siteEmailLinks = document.querySelectorAll('a[href="mailto:info@videocontrol-ai.ru"]');
    fetch('admin/phone.php')
      .then(response => response.ok ? response.json() : null)
      .then(contact => {
        if (!contact || typeof contact !== 'object') return;
        if (typeof contact.phone === 'string' && /^tel:\+[0-9]{8,15}$/.test(contact.href)) {
          sitePhoneLinks.forEach(link => {
            link.href = contact.href;
            link.textContent = contact.phone;
          });
          if (typeof contact.email === 'string' && /^[^\s@]+@[^\s@]+$/.test(contact.email)) {
            siteEmailLinks.forEach(link => {
              link.href = 'mailto:' + encodeURIComponent(contact.email).replace('%40', '@');
              if (link.textContent.trim() === 'info@videocontrol-ai.ru') link.textContent = contact.email;
            });
          }
        }
        if (contact.chrome) applySiteChrome(contact.chrome);
      })
      .catch(() => { /* The HTML already contains default content. */ });
  }

  const DEMO_DATA = {
    alerts: 3,
    archivedFrames: 142,
    compliance: 94.2,
    monthlyChange: 18,
    cameraCapacity: 40,
    cameras: [
      { id: 0, name: 'CAM-01 • Склад (Рампа 2)', bit: '2450 kbit/s • 25 FPS', bad: true, img: 'img/sclad.jpg',
        msg: 'Уведомление в приложении [08:12]: Сотрудник без каски в зоне погрузки. Стоп-кадр сохранён.',
        boxes: [] },
      { id: 1, name: 'CAM-02 • Цех (Линия 1)', bit: '3120 kbit/s • 30 FPS', bad: true, img: 'img/tsex.jpg',
        msg: 'Уведомление в приложении [10:40]: Остановка операции на участке 2.',
        boxes: [] },
      { id: 2, name: 'CAM-03 • КПП Въезд', bit: '1890 kbit/s • 25 FPS', bad: false, img: 'img/cam-03-kpp.png',
        msg: 'Статус [11:18]: Распознан номер А777АА 77. Нарушений не зафиксировано.',
        boxes: [] },
      { id: 3, name: 'CAM-04 • Конвейер', bit: '1540 kbit/s • 20 FPS', bad: true, img: 'video/2-konveyer.jpg',
        msg: 'Демо-уведомление [13:05]: Превышен заданный порог простоя линии.',
        boxes: [] }
    ]
  };

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const icons = {
    live: '<rect x="3" y="6" width="12" height="12" rx="2"/><path d="m15 10 6-3v10l-6-3"/>',
    alerts: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
    archive: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9H3z"/>',
    stats: '<path d="M4 4v16h16M8 16v-4m4 4V8m4 8v-6"/>',
    check: '<path d="m5 12 4 4L19 6"/>'
  };

  function icon(name) {
    return `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-0.16em">${icons[name]}</svg>`;
  }
  const homeHeader = $('.home-page header.top');
  if (homeHeader) {
    const topBar = $('.home-page .top-bar');
    const updateHeaderHeight = () => {
      const height = homeHeader.offsetHeight + (topBar?.offsetHeight ?? 0);
      document.body.style.setProperty('--header-height', `${height}px`);
    };
    const updateHeaderBackground = () => {
      const isAtTop = document.scrollingElement.scrollTop <= 8;
      homeHeader.classList.toggle('is-at-top', isAtTop);
      topBar?.classList.toggle('is-at-top', isAtTop);
    };

    window.addEventListener('scroll', updateHeaderBackground, { passive: true });
    window.addEventListener('pageshow', updateHeaderBackground);
    updateHeaderBackground();
    updateHeaderHeight();
    if ('ResizeObserver' in window) {
      const headerResize = new ResizeObserver(updateHeaderHeight);
      headerResize.observe(homeHeader);
      if (topBar) headerResize.observe(topBar);
    } else {
      window.addEventListener('resize', updateHeaderHeight);
    }
  }

  /* City selector */
  const OFFICES = {
    'Москва': ['Центральный офис', 'Пресненская набережная, д. 12, Башня Федерация, офис 4102'],
    'Уфа': ['Инженерный центр', 'ул. Менделеева, д. 134/7, Технопарк, корпус Б'],
    'Санкт-Петербург': ['Представительство', 'Лиговский проспект, д. 150, БЦ «Лиговский»']
  };
  const NEAREST = {
    'Екатеринбург': 'Уфа',
    'Казань': 'Уфа',
    'Новосибирск': 'Москва',
    'Оренбург': 'Уфа',
    'Челябинск': 'Уфа',
    'Самара': 'Уфа',
    'Пермь': 'Уфа',
    'Ростов-на-Дону': 'Москва',
    'Краснодар': 'Москва',
    'Нижний Новгород': 'Москва',
    'Воронеж': 'Москва'
  };
  const cityKey = 'vk_city';
  const cityBtn = $('#cityBtn');
  const cityDrop = $('#cityDrop');
  const cityLabel = $('#cityLabel');
  const choices = cityDrop ? $$('button[data-city]', cityDrop) : [];
  const officesList = $('#officesList');
  const nearestOffice = $('#nearestOffice');
  const officeRows = officesList ? $$('[data-office]', officesList) : [];

  function readPreference(key) {
    try {
      return JSON.parse(localStorage.getItem(key));
    } catch {
      return null;
    }
  }

  function updateCity(value) {
    const city = Object.hasOwn(OFFICES, value) || Object.hasOwn(NEAREST, value)
      ? value : 'Москва';
    if (cityLabel) cityLabel.textContent = city;
    choices.forEach(choice => choice.classList.toggle('act', choice.dataset.city === city));
    if (!officesList || !nearestOffice) return;

    const nearby = NEAREST[city];
    nearestOffice.hidden = !nearby;
    nearestOffice.textContent = nearby
      ? `В городе ${city} работаем удалённо и выезжаем на объект. Ближайший офис: ${OFFICES[nearby][0]} (${nearby}).`
      : '';

    const orderedRows = [...officeRows].sort((a, b) =>
      Number(b.dataset.office === city) - Number(a.dataset.office === city)
    );
    orderedRows.forEach((row, index) => {
      const officeCity = row.dataset.office;
      const [name, address] = OFFICES[officeCity];
      const title = document.createElement('strong');
      title.textContent = `${name} (${officeCity}):`;
      row.replaceChildren(title, ` ${address}`);
      row.classList.toggle('office-current', officeCity === city);
      row.style.marginBottom = index === orderedRows.length - 1 ? '0' : '8px';
      officesList.append(row);
    });
  }

  if (cityBtn && cityDrop && cityLabel) {
    const setCityOpen = open => {
      cityDrop.classList.toggle('open', open);
      cityBtn.setAttribute('aria-expanded', String(open));
    };
    cityBtn.addEventListener('click', e => {
      e.stopPropagation();
      setCityOpen(!cityDrop.classList.contains('open'));
    });
    choices.forEach(btn => {
      btn.addEventListener('click', () => {
        const city = btn.dataset.city || btn.textContent.trim();
        try {
          localStorage.setItem(cityKey, JSON.stringify(city));
        } catch {
          // The selection still applies to the current page.
        }
        updateCity(city);
        setCityOpen(false);
        cityBtn.focus();
      });
    });
    document.addEventListener('click', () => setCityOpen(false));
    cityBtn.closest('.city-pick').addEventListener('keydown', e => {
      if (e.key !== 'Escape' || !cityDrop.classList.contains('open')) return;
      setCityOpen(false);
      cityBtn.focus();
    });
  }

  updateCity(readPreference(cityKey));

  /* Mobile menu and clipboard */
  const nb = $('.burger');
  const nav = $('#nav');
  if (nb && nav) {
    nb.addEventListener('click', () => {
      nb.setAttribute('aria-expanded', nav.classList.toggle('open'));
    });
  }

  $$('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.copy); } catch (e) {}
    const orig = b.dataset.t || b.textContent;
    b.dataset.t = orig;
    b.innerHTML = `Скопировано ${icon('check')}`;
    setTimeout(() => b.textContent = orig, 1500);
  }));

  /* Detection demo */
  const demo = $('[data-demo]');
  if (demo) {
    const SCN = [
      {
        img: 'img/sclad.jpg', alt: 'Склад — камера на зоне погрузки',
        ev: [['Человек без каски', 'Зона погрузки, 08:12 • Стоп-кадр в приложении', 1], ['Жилет в порядке', 'Проход погрузчиков • Норма', 0]],
        b: []
      },
      {
        img: 'img/tsex.jpg', alt: 'Цех — камера на участке',
        ev: [['Остановка операции', 'Участок 2, 10:40 • Уведомление в приложении', 1], ['СИЗ в норме', 'Рабочее место у станка', 0]],
        b: []
      },
      {
        img: 'img/line-detection.jpg', alt: 'Конвейер: зелёные рамки выделяют целые ёмкости, розовая рамка выделяет ёмкость с вмятиной',
        ev: [['Простой линии', 'Демонстрация • Превышен порог остановки', 1], ['Операция возобновлена', 'Демонстрация • Событие в журнале', 0]],
        b: []
      }
    ];
    const bs = $$('.chip', demo);
    const show = i => {
      const d = SCN[i];
      bs.forEach((b, j) => b.setAttribute('aria-pressed', i === j));
      const boxes = d.b.map(x => `<div class="bx ${x[5] ? 'bad' : ''}" style="left:${x[0]}%;top:${x[1]}%;width:${x[2]}%;height:${x[3]}%"><em>${x[4]}</em></div>`).join('');
      $('#fr').innerHTML = `<img src="${d.img}" alt="${d.alt}" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover">${boxes}`;
      $('#evs').innerHTML = d.ev.map(e => `<div class="evc ${e[2] ? 'bad' : ''}"><b>${e[0]}</b><small>${e[1]}</small></div>`).join('');
    };
    bs.forEach((b, i) => b.addEventListener('click', () => show(i)));
    show(0);
  }

  /* Monitoring demo */
  const appScreen = $('#appScreen');
  if (appScreen) {
    const cameras = DEMO_DATA.cameras;
    const app = appScreen.closest('.app-showcase');
    const badge = $('.app-bar > .app-badge', app);
    const tabs = $$('.app-tab', app);
    const tabLabels = {
      live: 'Живой просмотр',
      alerts: `Лента нарушений (${DEMO_DATA.alerts})`,
      archive: 'Архив стоп-кадров',
      stats: 'Сводка за смену'
    };
    badge.textContent = `Пример данных · Камеры: ${cameras.length} / ${DEMO_DATA.cameraCapacity}`;
    tabs.forEach(tab => {
      const mode = tab.dataset.apptab;
      tab.innerHTML = `${icon(mode)} ${tabLabels[mode]}`;
    });
    let cur = 0;
    let aiOn = true;

    const drawApp = () => {
      const c = cameras[cur];
      $('#appCamName').textContent = c.name;
      const bx = aiOn ? c.boxes.map(x => `<div class="bx ${x.bad ? 'bad' : ''}" style="left:${x.l}%;top:${x.t}%;width:${x.w}%;height:${x.h}%"><em>${x.txt}</em></div>`).join('') : '';
      appScreen.innerHTML = `<img src="${c.img}" alt="${c.name}">${bx}`;
      const toast = $('#appToast');
      toast.className = c.bad ? 'app-toast' : 'app-toast ok';
      toast.innerHTML = `<span>${c.msg}</span><b style="white-space:nowrap">${c.bad ? 'ТРЕВОГА' : 'НОРМА'}</b>`;
    };

    const drawList = (q = '') => {
      $('#appCamList').innerHTML = cameras.filter(c => c.name.toLowerCase().includes(q.toLowerCase())).map(c => `
        <div class="dev-row ${c.id === cur ? 'act' : ''}" data-camid="${c.id}">
          <img src="${c.img}" alt="">
          <div>
            <b>${c.name}</b>
            <small>${c.bit}</small>
            <small style="color:${c.bad ? 'var(--red)' : '#059669'};font-weight:700">${c.bad ? '● Есть нарушение' : '● В норме'}</small>
          </div>
        </div>
      `).join('');
      $$('.dev-row').forEach(r => r.addEventListener('click', () => {
        cur = +r.dataset.camid;
        drawApp();
        drawList($('#appSearch').value);
      }));
    };

    $('#appSearch').addEventListener('input', e => drawList(e.target.value));
    $('#appAiToggle').addEventListener('click', e => {
      aiOn = !aiOn;
      e.target.setAttribute('aria-pressed', aiOn);
      e.target.textContent = aiOn ? 'ИИ-детекция: ВКЛ' : 'ИИ-детекция: ВЫКЛ';
      drawApp();
    });

    tabs.forEach(tab => tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('act'));
      tab.classList.add('act');
      const mode = tab.dataset.apptab;
      const toast = $('#appToast');
      if (mode === 'live') drawApp();
      if (mode === 'alerts') {
        toast.className = 'app-toast';
        toast.innerHTML = '<span>Активных уведомлений за смену: <b>' + DEMO_DATA.alerts + ' события</b> (без каски, остановка операции, простой линии).</span><b>ЖУРНАЛ</b>';
      }
      if (mode === 'archive') {
        toast.className = 'app-toast ok';
        toast.innerHTML = '<span>В архиве приложения сохранено <b>' + DEMO_DATA.archivedFrames + ' стоп-кадра</b> с разметкой нейросети за текущую неделю.</span><b>АРХИВ</b>';
      }
      if (mode === 'stats') {
        toast.className = 'app-toast ok';
        toast.innerHTML = '<span>Показатель соблюдения регламента за смену: <b>' + DEMO_DATA.compliance + '%</b> (+' + DEMO_DATA.monthlyChange + '% к прошлому месяцу).</span><b>ОТЧЁТ</b>';
      }
    }));

    drawApp();
    drawList();
  }
  /* Scenario filters */
  const cf = $('[data-filter]');
  if (cf) {
    $$('.chip', cf).forEach(c => c.addEventListener('click', () => {
      $$('.chip', cf).forEach(x => x.setAttribute('aria-pressed', x === c));
      let n = 0;
      $$('[data-tags]').forEach(el => {
        const show = c.dataset.f === 'all' || el.dataset.tags.split(' ').includes(c.dataset.f);
        el.hidden = !show;
        if (show) n++;
      });
      const emp = $('#empty');
      if (emp) emp.hidden = n > 0;
    }));
  }

  $$('[data-ba]').forEach(b => {
    const a = $('.a', b);
    const line = $('.ba-line', b);
    const inp = $('input[type="range"]', b);
    if (!a || !inp) return;
    const updateSlider = val => {
      const v = Math.max(0, Math.min(100, Number(val)));
      a.style.clipPath = `inset(0 0 0 ${v}%)`;
      if (line) line.style.left = `${v}%`;
    };
    updateSlider(inp.value || 50);
    inp.addEventListener('input', e => updateSlider(e.target.value));
    inp.addEventListener('change', e => updateSlider(e.target.value));
  });

  /* Site plans */
  const planWrap = $('[data-plan]');
  if (planWrap) {
    const dots = $$('.dot', planWrap);
    const pc = $('#pc');
    const sel = idx => {
      const btn = dots[idx];
      if (!btn || !pc) return;
      dots.forEach((b, i) => b.setAttribute('aria-pressed', i === idx));
      pc.innerHTML = `<h3>${idx + 1}. ${btn.dataset.title}</h3><dl><dt>Что фиксирует система</dt><dd>${btn.dataset.fix}</dd><dt>Чем помогает бизнесу</dt><dd>${btn.dataset.help}</dd><dt>Какие метрики считает</dt><dd>${btn.dataset.kpi}</dd></dl>`;
    };
    dots.forEach((b, i) => b.addEventListener('click', () => sel(i)));
    if (dots.length) sel(0);
  }

  /* Server calculator */
  const cc = $('[data-calc]');
  if (cc) {
    const R = [
      ['RTX 3060 12 ГБ или RTX 4060 Ti 16 ГБ', '6 ядер / 12 потоков', '16 ГБ', 'SSD 512 ГБ'],
      ['RTX 4070 или 4070 Super 12 ГБ', '8 ядер', '32 ГБ', 'SSD 1 ТБ'],
      ['RTX 5080 16 ГБ; в серверном корпусе RTX 4000 Ada 20 ГБ', '12–16 ядер', '32–64 ГБ', 'SSD 2 ТБ'],
      ['NVIDIA L4 24 ГБ (серверная)', '16–24 ядра', '64 ГБ', 'SSD 2–4 ТБ'],
      ['Несколько серверов по 30–40 камер', 'как выше, на каждый сервер', 'на каждый сервер', 'на каждый сервер']
    ];
    const lim = [[8, 15, 30, 40], [5, 12, 25, 30]];
    let m = 0;
    const r = $('input', cc), n = $('.big', cc), o = $('.res dl', cc), mb = $$('.chip', cc);
    const upd = () => {
      const c = +r.value, L = lim[m];
      n.textContent = c >= 50 ? '50+' : c;
      let i = L.findIndex(x => c <= x);
      if (i < 0 || c > 40) i = 4;
      const x = R[i];
      o.innerHTML = `<dt>Видеокарта</dt><dd>${x[0]}</dd><dt>Процессор</dt><dd>${x[1]}</dd><dt>Память</dt><dd>${x[2]}</dd><dt>Диск</dt><dd>${x[3]}</dd>`;
    };
    r.addEventListener('input', upd);
    mb.forEach((b, i) => b.addEventListener('click', () => {
      m = i;
      mb.forEach(x => x.setAttribute('aria-pressed', x === b));
      upd();
    }));
    upd();
  }

  const fl = $('[data-flow]');
  if (fl) {
    const D = [
      'Ваши IP-камеры передают видеопоток по локальной сети (RTSP). Если камеры уже есть и подходят по параметрам, новые покупать не нужно.',
      'Система стоит на сервере с видеокартой на вашем предприятии: видеоаналитика, база данных, архив снимков и сервер приложения.',
      'Нарушение мгновенно отображается в приложении «Видеоконтроль.ИИ» со стоп-кадром, попадает в журнал смен и отчёт.'
    ];
    const bs = $$('.node', fl), t = $('.fdesc', fl.parentNode);
    bs.forEach((b, i) => b.addEventListener('click', () => {
      bs.forEach(x => x.setAttribute('aria-pressed', x === b));
      t.textContent = D[i];
    }));
    t.textContent = D[0];
  }

  /* Brief and contact forms */
  const fm = $('#brief');
  if (fm) {
    const steps = $$('.brief-step', fm);
    const stages = $$('.brief-stages li');
    const progress = $('#stepProgress');
    const stepLabel = $('#stepLbl');
    const back = $('#back', fm);
    const next = $('#nextB', fm);
    const skip = $('#briefSkip', fm);
    const send = $('#send', fm);
    const error = $('#briefError', fm);
    const industry = $('#bInd', fm);
    const objectType = $('#bType', fm);
    const objectTypes = {
      sklad: ['Склад', 'Распределительный центр', 'Логистический терминал', 'Зона погрузки/разгрузки', 'Уличная территория'],
      proiz: ['Цех', 'Производственная линия', 'Производственная площадка', 'Зона погрузки/разгрузки', 'Уличная территория'],
      mag: ['Торговый зал', 'Кассовая зона', 'Склад магазина', 'Подсобное помещение'],
      agro: ['Ферма или теплица', 'Животноводческий комплекс', 'Зернохранилище', 'Уличная территория'],
      construction: ['Строительная площадка', 'Монтажная зона', 'Бытовой городок / КПП', 'Уличная территория'],
      energy: ['Электростанция / ТЭЦ', 'Подстанция', 'Энергоблок / Распределительный пункт', 'Уличная территория'],
      'oil-gas': ['Месторождение / Буровая площадка', 'Нефтеперерабатывающий завод (НПЗ)', 'Нефтебаза / Резервуарный парк', 'Компрессорная / Насосная станция', 'Уличная территория'],
      mining: ['Карьер / Разрез', 'Шахта / Рудник', 'Обогатительная фабрика', 'Склад сырья / Погрузочный узел', 'Уличная территория'],
      other: ['Уличная территория']
    };
    const cameras = $('#bVid', fm);
    const taskList = $('#tasks', fm);
    const tasksByIndustry = {
      sklad: ['Въезд и выезд транспорта', 'Погрузка и выгрузка', 'Безопасность и СИЗ', 'Погрузчики', 'Подсчёт коробок и паллет', 'Повреждения и упаковка', 'Комплектация заказов', 'Свободное место на стеллажах', 'Маршруты и простои'],
      proiz: ['Контроль размеров', 'Дефекты', 'Контроль качества', 'Средства защиты', 'Опасные зоны', 'Комплектация', 'Маркировка', 'Статистика процесса'],
      mag: ['Антивор', 'Контроль касс и зон риска'],
      agro: ['Ранние признаки заболеваний', 'Другие отклонения в поведении животных']
    };
    const taskGroups = new Map();
    let stepIndex = 0;

    function makeTaskGroup(title, name, options, checked = false) {
      const group = document.createElement('fieldset');
      group.className = 'brief-options';
      const legend = document.createElement('legend');
      legend.textContent = title;
      const list = document.createElement('div');
      list.className = 'opts';
      options.forEach(option => {
        const label = document.createElement('label');
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.name = name;
        input.value = option;
        input.checked = checked;
        label.append(input, option);
        list.append(label);
      });
      group.append(legend, list);
      return group;
    }

    const saved = readPreference('vk_tasks');
    const homeTasks = Array.isArray(saved) ? saved.filter(task => typeof task === 'string') : [];
    const homeGroup = homeTasks.length ? makeTaskGroup('Отмечено на главной', 'home', homeTasks, true) : null;

    function renderTasks() {
      const key = industry.value;
      if (!taskGroups.has(key)) {
        const options = tasksByIndustry[key];
        const group = options
          ? makeTaskGroup('Задачи вашей отрасли', 'task', [...options, 'Пока не знаю, хочу обсудить'])
          : document.createElement('p');
        if (!options) {
          group.className = 'brief-note';
          group.textContent = 'Опишите вашу задачу в поле «Что ещё важно учесть?».';
        }
        taskGroups.set(key, group);
      }
      taskList.replaceChildren();
      if (homeGroup) taskList.append(homeGroup);
      taskList.append(taskGroups.get(key));
    }

    function toggleFields(selector, visible) {
      const group = $(selector, fm);
      group.hidden = !visible;
      $$('input, select, textarea', group).forEach(field => { field.disabled = !visible; });
    }

    function updateObjectTypes() {
      const previous = objectType.value;
      const choices = objectTypes[industry.value] || [];
      objectType.replaceChildren(new Option(industry.value ? 'Выберите' : 'Сначала выберите отрасль', ''));
      objectType.disabled = !industry.value;
      if (!industry.value) return;
      choices.forEach(choice => objectType.add(new Option(choice, choice)));
      objectType.add(new Option('Другое', 'other'));
      objectType.value = choices.includes(previous) || previous === 'other' ? previous : '';
    }

    function updateConditions() {
      toggleFields('#otherInd', industry.value === 'other');
      toggleFields('#otherType', objectType.value === 'other');
      const hasCameras = cameras.value !== 'no';
      toggleFields('#camq', hasCameras);
      $('#bBrand', fm).disabled = !hasCameras || $('#bBrandUnknown', fm).checked;
      $('#noCameras', fm).hidden = hasCameras;
    }

    function showStep(index, focus = true) {
      stepIndex = index;
      steps.forEach((step, i) => { step.hidden = i !== index; });
      stages.forEach((stage, i) => {
        if (i === index) stage.setAttribute('aria-current', 'step');
        else stage.removeAttribute('aria-current');
      });
      progress.value = index + 1;
      stepLabel.textContent = `Шаг ${index + 1} из ${steps.length}`;
      back.hidden = index === 0;
      skip.hidden = !steps[index].hasAttribute('data-optional');
      next.hidden = index === steps.length - 1;
      send.hidden = index !== steps.length - 1;
      error.hidden = true;
      if (focus) $('h2', steps[index]).focus();
    }

    function firstInvalid(step) {
      return $$('input, select, textarea', step).find(field => !field.disabled && !field.validity.valid);
    }

    function showError(field) {
      error.textContent = field.validationMessage;
      error.hidden = false;
      field.setAttribute('aria-invalid', 'true');
      field.focus();
    }

    function advance() {
      const invalid = firstInvalid(steps[stepIndex]);
      if (invalid) showError(invalid);
      else showStep(stepIndex + 1);
    }

    fm.addEventListener('change', event => {
      if (event.target === industry) updateObjectTypes();
      updateConditions();
      if (event.target === industry) renderTasks();
    });
    fm.addEventListener('input', event => {
      event.target.removeAttribute('aria-invalid');
      error.hidden = true;
    });
    next.addEventListener('click', advance);
    back.addEventListener('click', () => showStep(stepIndex - 1));
    skip.addEventListener('click', () => showStep(stepIndex + 1));
    fm.addEventListener('submit', async event => {
      event.preventDefault();
      if (stepIndex < steps.length - 1) {
        advance();
        return;
      }
      const invalidStep = steps.findIndex(step => firstInvalid(step));
      if (invalidStep !== -1) {
        showStep(invalidStep, false);
        showError(firstInvalid(steps[invalidStep]));
        return;
      }
      if (send.disabled) return;
      send.disabled = true;
      try {
        if (location.protocol === 'file:') {
          throw new Error('Откройте сайт через сервер, чтобы отправить бриф.');
        }
        const answers = new FormData(fm);
        const details = Object.create(null);
        for (const field of fm.elements) {
          if (!field.name || field.disabled || ['file', 'hidden', 'submit', 'button'].includes(field.type)) continue;
          if (['checkbox', 'radio'].includes(field.type) && !field.checked) continue;
          if (['name', 'phone', 'email', 'consent'].includes(field.name) || !field.value.trim()) continue;
          const label = field.labels?.[0]?.textContent.trim();
          const group = field.closest('fieldset')?.querySelector('legend')?.textContent.trim();
          const title = (['checkbox', 'radio'].includes(field.type) ? group : label) || label || field.name;
          const answer = field.selectedOptions?.[0]?.textContent.trim() || field.value.trim();
          const entry = details[field.name] ??= { question: title, values: [] };
          entry.values.push(answer);
        }
        const payload = new FormData();
        for (const name of ['name', 'phone', 'email', 'consent', 'company', 'industry']) {
          payload.set(name, answers.get(name) || '');
        }
        payload.set('source', 'brief');
        payload.set('message', JSON.stringify({ version: 1, answers: details }));
        const response = await fetch('admin/contact-request.php', { method: 'POST', body: payload });
        if (!response.ok) {
          const result = await response.json().catch(() => null);
          throw new Error(result?.message || 'Не удалось отправить бриф. Попробуйте ещё раз.');
        }
      } catch (failure) {
        error.textContent = failure instanceof TypeError ? 'Не удалось связаться с сервером. Попробуйте ещё раз.' : failure.message;
        error.hidden = false;
        return;
      } finally {
        send.disabled = false;
      }
      fm.hidden = true;
      $('#briefProgress').hidden = true;
      $('#thanks').hidden = false;
      $('#thanks .brief-confirmation').innerHTML = icon('check');
      $('#thanks h2').focus();
    });

    renderTasks();
    updateObjectTypes();
    updateConditions();
    showStep(0, false);
  }

  const cfForm = $('#contactForm');
  if (cfForm) {
    const button = cfForm.querySelector('button[type="submit"]');
    const feedback = document.getElementById('contactFeedback');
    cfForm.addEventListener('submit', async e => {
      e.preventDefault();
      if (button.disabled) return;
      button.disabled = true;
      feedback.textContent = '';
      try {
        if (location.protocol === 'file:') {
          feedback.textContent = 'Откройте сайт через сервер, чтобы отправить заявку.';
          return;
        }
        const response = await fetch(cfForm.action, { method: 'POST', body: new FormData(cfForm) });
        const result = await response.json();
        feedback.textContent = result.message;
        if (response.status === 201) cfForm.reset();
      } catch {
        feedback.textContent = 'Не удалось отправить заявку. Проверьте подключение и попробуйте ещё раз.';
      } finally {
        button.disabled = false;
      }
    });
  }


  /* Кнопка Наверх */
  const backToTop = document.createElement('button');
  backToTop.type = 'button';
  backToTop.id = 'backToTop';
  backToTop.className = 'back-to-top';
  backToTop.innerHTML = `
    <svg class="back-to-top-ring" viewBox="0 0 52 52" aria-hidden="true">
      <circle class="back-to-top-track" cx="26" cy="26" r="23"/>
      <circle class="back-to-top-progress" cx="26" cy="26" r="23"/>
    </svg>
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <path d="M12 19V5m-6 6 6-6 6 6" stroke="#f5faff" stroke-width="2"
        stroke-linecap="round" stroke-linejoin="round"/>
    </svg>`;
  document.body.append(backToTop);

  const progressRing = $('.back-to-top-progress', backToTop);
  const circumference = 2 * Math.PI * Number(progressRing.getAttribute('r'));
  const backToTopMotion = matchMedia('(prefers-reduced-motion: reduce)');
  progressRing.style.strokeDasharray = circumference;
  let backToTopFrame = null;
  let announcedProgress = -1;
  let returnFocusToTop = false;

  function updateBackToTop() {
    backToTopFrame = null;
    const scrollRoot = document.scrollingElement;
    const maxScroll = Math.max(0, scrollRoot.scrollHeight - window.innerHeight);
    const scrollTop = Math.max(0, Math.min(scrollRoot.scrollTop, maxScroll));
    const progress = maxScroll ? scrollTop / maxScroll : 0;
    const visible = scrollTop > 400;
    backToTop.classList.toggle('is-visible', visible);
    backToTop.classList.toggle('is-complete', visible && progress > 0.98);
    progressRing.style.strokeDashoffset = circumference * (1 - progress);

    const percentage = Math.floor(progress * 10) * 10;
    if (percentage !== announcedProgress) {
      backToTop.setAttribute('aria-label', `Наверх, прочитано ${percentage}%`);
      announcedProgress = percentage;
    }

    if (returnFocusToTop && scrollTop <= 1) {
      returnFocusToTop = false;
      const start = $('header.top a[href="index.html"]') || document.body;
      if (start === document.body && !start.hasAttribute('tabindex')) start.tabIndex = -1;
      start.focus({ preventScroll: true });
    }
  }

  function scheduleBackToTop() {
    if (backToTopFrame === null) backToTopFrame = requestAnimationFrame(updateBackToTop);
  }

  backToTop.addEventListener('click', () => {
    returnFocusToTop = true;
    if (backToTopMotion.matches) {
      const rootStyle = document.documentElement.style;
      const behavior = rootStyle.getPropertyValue('scroll-behavior');
      const priority = rootStyle.getPropertyPriority('scroll-behavior');
      rootStyle.setProperty('scroll-behavior', 'auto', 'important');
      window.scrollTo({ top: 0, behavior: 'auto' });
      rootStyle.setProperty('scroll-behavior', behavior, priority);
    } else {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    scheduleBackToTop();
  });

  window.addEventListener('scroll', scheduleBackToTop, { passive: true });
  window.addEventListener('resize', scheduleBackToTop);
  window.addEventListener('pageshow', scheduleBackToTop);
  if ('ResizeObserver' in window) new ResizeObserver(scheduleBackToTop).observe(document.body);
  updateBackToTop();
})();
