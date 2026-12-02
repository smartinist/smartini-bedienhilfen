/*
 * SMARTini Bedienhilfen – widget.
 * Vanilla JS, no dependencies, no requests to other servers.
 *
 * Encapsulation: trigger and popup live in a shadow root; the popup is a native modal <dialog>
 * (top layer, focus stays inside, Escape closes, focus returns to the trigger).
 * Page effects: attributes on <html> drive the rules in page.css. Text size and line height are
 * measured per element, because sites mix rem, px, clamp() and reduced root font sizes.
 * Greyscale is a backdrop-filter layer, so no page element gets a filter and fixed/sticky keep working.
 */
(() => {
  'use strict';

  const cfg = window.smrtBhConfig;
  if (!cfg || window.smrtBhLoaded) { return; }
  // Second line of defence; the server already leaves builders and the Customizer out.
  if (/[?&](bricks|brickspreview|elementor-preview|customize_changeset_uuid)=/.test(location.search)) { return; }
  if (window.self !== window.top && (window.wp && window.wp.customize)) { return; }
  window.smrtBhLoaded = true;

  const doc = document;
  const html = doc.documentElement;
  const t = cfg.i18n;
  const ATTR = 'data-smrt-bh-';
  const KEY = 'smrt-bh-state';
  const FS = [1, 1.25, 1.5, 1.75, 2];
  const LH = [1, 1.3, 1.6, 2];
  const num = (n) => n.toLocaleString(html.lang || undefined);

  /* ---------- functions ---------- */

  const DEFS = {
    textsize:   { group: 'text',   max: 4, value: (i) => num(FS[i]) + '×' },
    lineheight: { group: 'text',   max: 3, value: (i) => num(LH[i]) + '×' },
    align:      { group: 'text',   max: 2, value: (i) => [t.alignLeft, t.alignRight][i - 1] },
    font:       { group: 'text',   max: 1 },
    contrast:   { group: 'visual', max: 3, value: (i) => [t.contrastDark, t.contrastLight, t.contrastHigh][i - 1] },
    gray:       { group: 'visual', max: 1 },
    images:     { group: 'visual', max: 1 },
    motion:     { group: 'visual', max: 1 },
    links:      { group: 'nav',    max: 1 },
    mask:       { group: 'nav',    max: 1 },
    focus:      { group: 'nav',    max: 1 },
    structure:  { group: 'nav',    max: 0 },
  };
  const enabled = Object.keys(DEFS).filter((k) => cfg.features.includes(k));
  const stateKeys = enabled.filter((k) => DEFS[k].max > 0);

  /* ---------- state and storage (no cookie; nothing is written before a visitor switches something on) ---------- */

  const storeName = cfg.storage === 'local' ? 'localStorage' : cfg.storage === 'session' ? 'sessionStorage' : null;
  const state = {};
  stateKeys.forEach((k) => { state[k] = 0; });

  const loadState = () => {
    if (!storeName) { return; }
    try {
      const raw = JSON.parse(window[storeName].getItem(KEY) || 'null');
      const saved = raw && raw.s;
      if (!saved) { return; }
      stateKeys.forEach((k) => {
        const v = Number(saved[k]);
        if (Number.isInteger(v) && v > 0 && v <= DEFS[k].max) { state[k] = v; }
      });
    } catch (e) { /* storage blocked or unreadable: start clean */ }
  };

  const attrMap = (s) => {
    const a = {};
    if (s.align) { a.align = ['left', 'right'][s.align - 1]; }
    if (s.textsize) { a.text = '1'; }
    if (s.font) { a.font = '1'; }
    if (s.contrast) { a.contrast = ['dark', 'light', 'high'][s.contrast - 1]; }
    if (s.images) { a.images = '1'; }
    if (s.motion) { a.motion = '1'; }
    if (s.links) { a.links = '1'; }
    if (s.focus) { a.focus = '1'; }
    return a;
  };

  const saveState = () => {
    if (!storeName) { return; }
    try {
      if (stateKeys.some((k) => state[k])) {
        const early = attrMap(state);
        if (state.gray) { early.gray = 'root'; }
        window[storeName].setItem(KEY, JSON.stringify({ s: state, a: early }));
      } else {
        window[storeName].removeItem(KEY);
      }
    } catch (e) { /* ignore */ }
  };

  /* ---------- small DOM helpers ---------- */

  const h = (tag, props, ...children) => {
    const el = doc.createElement(tag);
    Object.entries(props || {}).forEach(([k, v]) => {
      if (v === false || v == null) { return; }
      if (k === 'class') { el.className = v; } else { el.setAttribute(k, v === true ? '' : v); }
    });
    children.forEach((c) => { if (c != null) { el.append(c); } });
    return el;
  };

  // Own drawings on a 24 px grid: [stroked path, filled path].
  const ICONS = {
    person:     ['M5.2 7.9Q7.6 10.6 12 10.8Q16.4 10.6 18.8 7.9M12 10.8v4.4M12 15.2l-3.1 5M12 15.2l3.1 5', 'M12 3.4a2 2 0 1 0 0 4a2 2 0 1 0 0-4z'],
    textsize:   ['M2.5 19l5-13l5 13M4.4 15h6.2M14 19l3.2-8.4l3.3 8.4M15.2 16.2h4'],
    lineheight: ['M11 6h10M11 12h10M11 18h10M5 5v14M2.5 7.5L5 5l2.5 2.5M2.5 16.5L5 19l2.5-2.5'],
    align:      ['M4 6h16M4 10h10M4 14h16M4 18h10'],
    font:       ['M2.5 18l4.5-12l4.5 12M4.2 14h5.6M20.5 18v-5.2a2.6 2.6 0 0 0-5.2-.3M20.5 15.4a2.6 2.6 0 1 1-5.2 0a2.6 2.6 0 0 1 5.2 0z'],
    contrast:   ['M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z', 'M12 3a9 9 0 0 1 0 18z'],
    gray:       ['M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z', 'M19.6 4.4v15.2H4.4z'],
    images:     ['M4 5h16v14H4zM4 16l5-5l4 4l3-3l4 4M3 3l18 18', 'M15.5 7.6a1 1 0 1 0 0 2a1 1 0 1 0 0-2z'],
    motion:     ['M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18zM10 9v6M14 9v6'],
    links:      ['M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1'],
    mask:       ['M3 5h18M3 19h18M5 9h14v6H5z'],
    focus:      ['M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3', 'M12 10.4a1.6 1.6 0 1 0 0 3.2a1.6 1.6 0 1 0 0-3.2z'],
    structure:  ['M5 5v14M5 7h3M5 12h3M5 17h3M11 7h9M11 12h9M11 17h9'],
    reset:      ['M4 12a8 8 0 1 0 2.6-5.9M4 4v4.5h4.5'],
    close:      ['M6 6l12 12M18 6L6 18'],
    back:       ['M14 6l-6 6l6 6'],
    next:       ['M10 6l6 6l-6 6'],
    check:      ['M5 12.5l4.5 4.5L19 7.5'],
  };
  const SVG = 'http://www.w3.org/2000/svg';
  const icon = (name) => {
    const svg = doc.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    ICONS[name].forEach((d, i) => {
      if (!d) { return; }
      const p = doc.createElementNS(SVG, 'path');
      p.setAttribute('d', d);
      if (i === 1) { p.setAttribute('class', 'fill'); }
      svg.append(p);
    });
    return svg;
  };

  /* ---------- build: host, shadow root, trigger, popup ---------- */

  const host = h('div', { class: 'smrt-bh-host' });
  // Zero-size and fixed: the host never takes part in the page layout. Below the admin bar (z-index 99999).
  host.style.cssText = ['position:fixed', 'top:0', 'left:0', 'width:0', 'height:0', 'margin:0', 'padding:0', 'border:0',
    'z-index:99998', 'display:block', 'visibility:visible', 'opacity:1', 'transform:none', 'filter:none', 'contain:none']
    .map((d) => d + ' !important').join(';');
  const shadow = host.attachShadow({ mode: 'open' });

  const adminBar = doc.getElementById('wpadminbar');
  const root = h('div', { class: 'root pos-' + cfg.position + (cfg.hideMobile ? ' hide-mobile' : '') + (adminBar ? ' has-ab' : '') });
  if (html.lang) { root.lang = html.lang; } // hyphenation inside the popup follows the page language
  const offsetY = cfg.position.startsWith('middle') ? cfg.offsetY : Math.max(0, cfg.offsetY);
  root.style.cssText = `--size:${cfg.size}px;--x:${cfg.offsetX}px;--y:${offsetY}px;--icon:${cfg.iconColor};--accent:${cfg.accent};display:none`;

  const grayEl = h('div', { class: 'gray', hidden: true });
  const maskTop = h('div', { class: 'mask mask-top', hidden: true });
  const maskBottom = h('div', { class: 'mask mask-bottom', hidden: true });

  const activeHint = h('span', { class: 'sr', id: 'bh-active' }, t.active);
  const badge = h('span', { class: 'badge', hidden: true }, icon('check'));
  const trigger = h('button', {
    class: 'trigger', type: 'button', 'aria-haspopup': 'dialog', 'aria-expanded': 'false', 'aria-label': cfg.label, title: cfg.label,
  }, icon('person'), badge);

  const title = h('h2', { id: 'bh-title', tabindex: '-1' }, cfg.label);
  const resetBtn = h('button', { class: 'head-btn', type: 'button', 'aria-label': t.reset, title: t.reset }, icon('reset'));
  const closeBtn = h('button', { class: 'head-btn', type: 'button', 'aria-label': t.close, title: t.close }, icon('close'));
  const live = h('div', { class: 'sr', 'aria-live': 'polite', role: 'status' });

  const tiles = {};
  const mainView = h('div', { class: 'view' });
  [['text', t.groupText], ['visual', t.groupVisual], ['nav', t.groupNav]].forEach(([group, heading]) => {
    const keys = enabled.filter((k) => DEFS[k].group === group);
    if (!keys.length) { return; }
    const grid = h('div', { class: 'grid' });
    keys.forEach((key) => {
      const def = DEFS[key];
      const shown = h('span');
      const spoken = h('span', { class: 'sr' });
      const value = h('span', { class: 'tile-value', id: 'bh-v-' + key }, shown, spoken);
      const bars = def.max > 1 ? h('span', { class: 'bars', 'aria-hidden': 'true' }) : null;
      if (bars) { for (let i = 0; i < def.max; i++) { bars.append(h('span')); } }
      const text = h('span', { class: 'tile-text' }, h('span', { class: 'tile-label' }, t.features[key]), ' ', value, bars);
      const btn = h('button', { class: 'tile', type: 'button', 'data-key': key },
        h('span', { class: 'tile-icon' }, icon(key)), text, def.max === 0 ? h('span', { class: 'tile-next' }, icon('next')) : null);
      if (def.max > 0) { btn.setAttribute('aria-pressed', 'false'); }
      tiles[key] = { btn, shown, spoken, bars };
      grid.append(btn);
    });
    mainView.append(h('section', { class: 'group' }, h('h3', null, heading), grid));
  });

  const backBtn = h('button', { class: 'back', type: 'button' }, icon('back'), h('span', null, t.back));
  const structureTitle = h('h3', { id: 'bh-structure', tabindex: '-1' }, t.features.structure);
  const structureList = h('ul', { class: 'headings', 'aria-labelledby': 'bh-structure' });
  const structureView = h('div', { class: 'view', hidden: true }, backBtn,
    h('section', { class: 'group' }, structureTitle, h('p', { class: 'hint' }, t.structureHint), structureList));

  const panel = h('dialog', { class: 'panel', 'aria-labelledby': 'bh-title' },
    h('header', { class: 'head' }, h('span', { class: 'head-icon' }, icon('person')), title, resetBtn, closeBtn),
    h('div', { class: 'body' }, mainView, structureView),
    live);

  const css = h('link', { rel: 'stylesheet', href: cfg.cssUrl });
  const show = () => { root.style.display = ''; };
  css.addEventListener('load', show);
  css.addEventListener('error', show);
  root.append(grayEl, maskTop, maskBottom, trigger, activeHint, panel);
  shadow.append(css, root);

  /* ---------- effects on the page ---------- */

  const mobile = window.matchMedia('(max-width: 767px)');
  const level = (k) => (cfg.hideMobile && mobile.matches ? 0 : state[k] || 0);
  const setAttr = (name, value) => {
    if (value) { html.setAttribute(ATTR + name, value); } else { html.removeAttribute(ATTR + name); }
  };

  // Text size and line height.
  const SKIP = /^(SCRIPT|STYLE|NOSCRIPT|TEMPLATE|SVG|IMG|PICTURE|SOURCE|VIDEO|AUDIO|CANVAS|IFRAME|OBJECT|EMBED|BR|HR|WBR)$/i;
  const touched = new Map();
  const putBack = (el, prop, prev) => {
    if (prev) { el.style.setProperty(prop, prev[0], prev[1]); } else { el.style.removeProperty(prop); }
  };
  const restoreText = () => {
    touched.forEach((prev, el) => {
      putBack(el, 'font-size', prev[0]);
      putBack(el, 'line-height', prev[1]);
      if (!el.getAttribute('style')) { el.removeAttribute('style'); }
    });
    touched.clear();
  };
  const inlineValue = (el, prop) => {
    const v = el.style.getPropertyValue(prop);
    return v ? [v, el.style.getPropertyPriority(prop)] : null;
  };

  const scaleText = () => {
    const f = FS[level('textsize')];
    const l = LH[level('lineheight')];
    if (!touched.size && f === 1 && l === 1) { return; }
    html.setAttribute(ATTR + 'measuring', '');
    restoreText(); // measure the page as the site styles it right now (rem, clamp(), breakpoints)
    if (f !== 1 || l !== 1) {
      const sizes = new Map();
      const ratios = new Map();
      const cap = window.innerWidth * 0.14;
      const jobs = [];
      const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_ELEMENT, {
        acceptNode: (el) => (el === host || el.id === 'wpadminbar' || SKIP.test(el.tagName) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT),
      });
      for (let el = doc.body; el; el = walker.nextNode()) {
        const cs = getComputedStyle(el);
        const size = parseFloat(cs.fontSize) || 0;
        const ratio = cs.lineHeight === 'normal' || !size ? 0 : parseFloat(cs.lineHeight) / size;
        sizes.set(el, size);
        ratios.set(el, ratio);
        const top = el === doc.body;
        const parent = el.parentElement;
        // Only where the size is set anew; everything below inherits. <html> stays untouched,
        // so rem spacing and grids keep their size.
        // Large headings stop growing at 14 % of the viewport width; on a phone, twice a 48 px heading helps nobody.
        const newSize = f !== 1 && size && (top || Math.abs(size - sizes.get(parent)) > 0.01) ? Math.min(size * f, Math.max(size, cap)) : 0;
        // Unitless, so fixed pixel line heights grow with the text.
        let newLine = 0;
        if (top || Math.abs(ratio - ratios.get(parent)) > 0.001) {
          newLine = ratio ? ratio * l : (l !== 1 ? 1.2 * l : 0);
        }
        if (newSize || newLine) { jobs.push([el, newSize, newLine]); }
      }
      jobs.forEach(([el, newSize, newLine]) => {
        touched.set(el, [inlineValue(el, 'font-size'), inlineValue(el, 'line-height')]);
        if (newSize) { el.style.setProperty('font-size', newSize.toFixed(2) + 'px', 'important'); }
        if (newLine) { el.style.setProperty('line-height', newLine.toFixed(3), 'important'); }
      });
    }
    void doc.body.offsetHeight;
    html.removeAttribute(ATTR + 'measuring');
  };

  let textTimer = 0;
  const scaleTextSoon = (ms) => {
    if (!level('textsize') && !level('lineheight')) { return; }
    clearTimeout(textTimer);
    textTimer = setTimeout(scaleText, ms);
  };
  let lastWidth = window.innerWidth;
  window.addEventListener('resize', () => {
    if (window.innerWidth !== lastWidth) { lastWidth = window.innerWidth; scaleTextSoon(150); }
    placeGray();
  }, { passive: true });
  // Content added later (filters, sliders, lazy lists). Own changes are style attributes and not observed.
  new MutationObserver((records) => {
    if (records.some((r) => r.addedNodes.length && r.target !== host && !(adminBar && adminBar.contains(r.target)))) { scaleTextSoon(250); }
  }).observe(doc.body, { childList: true, subtree: true });

  // Greyscale layer: starts below the admin bar, so the bar keeps its colours.
  const hasBackdrop = !!(window.CSS && (CSS.supports('backdrop-filter', 'grayscale(1)') || CSS.supports('-webkit-backdrop-filter', 'grayscale(1)')));
  function placeGray() {
    if (grayEl.hidden) { return; }
    const top = adminBar ? Math.max(0, Math.round(adminBar.getBoundingClientRect().bottom)) : 0;
    root.style.setProperty('--gray-top', top + 'px');
  }
  window.addEventListener('scroll', placeGray, { passive: true });

  // Reading mask: follows mouse, finger and keyboard focus.
  const MASK = 96;
  let maskY = Math.round(window.innerHeight / 2);
  let maskFrame = 0;
  const drawMask = () => {
    maskFrame = 0;
    const top = Math.max(0, maskY - MASK / 2);
    maskTop.style.height = top + 'px';
    maskBottom.style.top = (top + MASK) + 'px';
  };
  const moveMask = (y) => {
    maskY = y;
    if (!maskFrame) { maskFrame = requestAnimationFrame(drawMask); }
  };
  let maskEl = null; // element the mask follows after keyboard focus, until the pointer moves again
  const toElement = () => {
    if (!maskEl || !maskEl.isConnected) { return; }
    const r = maskEl.getBoundingClientRect();
    const y = Math.round(r.top + Math.min(r.height, MASK) / 2);
    moveMask(Math.min(window.innerHeight - MASK / 2, Math.max(MASK / 2, y)));
  };
  const onPointer = (e) => { maskEl = null; moveMask(e.clientY); };
  const onFocus = (e) => {
    if (e.target === host || !(e.target instanceof Element)) { return; }
    maskEl = e.target;
    toElement();
  };
  let maskOn = false;
  const setMask = (on) => {
    if (on === maskOn) { return; }
    maskOn = on;
    maskTop.hidden = maskBottom.hidden = !on;
    const method = on ? 'addEventListener' : 'removeEventListener';
    window[method]('pointermove', onPointer, { passive: true });
    window[method]('pointerdown', onPointer, { passive: true });
    doc[method]('focusin', onFocus);
    window[method]('scroll', toElement, { passive: true });
    if (on) { drawMask(); }
  };

  // Stop motion: stylesheet for CSS, here for videos that play on their own.
  const pausedVideos = new Set();
  let motionOn = false;
  const setMotion = (on) => {
    if (on === motionOn) { return; }
    motionOn = on;
    if (on) {
      doc.querySelectorAll('video').forEach((v) => {
        if (!v.paused && (v.autoplay || v.loop || v.muted)) { v.pause(); pausedVideos.add(v); }
      });
    } else {
      pausedVideos.forEach((v) => { if (v.isConnected) { const p = v.play(); if (p && p.catch) { p.catch(() => {}); } } });
      pausedVideos.clear();
    }
  };

  const apply = () => {
    const s = {};
    stateKeys.forEach((k) => { s[k] = level(k); });
    const attrs = attrMap(s);
    ['text', 'align', 'font', 'contrast', 'images', 'motion', 'links', 'focus'].forEach((name) => setAttr(name, attrs[name]));
    grayEl.hidden = !(s.gray && hasBackdrop);
    setAttr('gray', s.gray && !hasBackdrop ? 'root' : '');
    placeGray();
    setMask(!!s.mask);
    setMotion(!!s.motion);
    scaleText();

    const any = stateKeys.some((k) => s[k]);
    badge.hidden = !any;
    if (any) { trigger.setAttribute('aria-describedby', 'bh-active'); } else { trigger.removeAttribute('aria-describedby'); }

    stateKeys.forEach((key) => {
      const def = DEFS[key];
      const { btn, shown, spoken, bars } = tiles[key];
      const v = state[key];
      btn.setAttribute('aria-pressed', v ? 'true' : 'false');
      btn.classList.toggle('is-on', !!v);
      if (def.max > 1) {
        shown.textContent = v ? def.value(v) : '';
        spoken.textContent = v ? ', ' + t.level.replace('%1$s', v).replace('%2$s', def.max) : '';
        [...bars.children].forEach((bar, i) => bar.classList.toggle('on', i < v));
      }
    });
    // Site scripts (e.g. a GSAP animation) can react: document.addEventListener('smrt-bh:change', e => e.detail.motion)
    doc.dispatchEvent(new CustomEvent('smrt-bh:change', { detail: { ...s } }));
  };

  /* ---------- popup behaviour ---------- */

  const say = (text) => {
    live.textContent = '';
    setTimeout(() => { live.textContent = text; }, 50);
  };

  const showView = (view) => {
    mainView.hidden = view !== mainView;
    structureView.hidden = view !== structureView;
    panel.querySelector('.body').scrollTop = 0;
  };

  let jumpTarget = null;
  const closePanel = () => { if (panel.open) { panel.close(); } };
  const openPanel = () => {
    if (panel.open) { return; }
    showView(mainView);
    if (panel.showModal) { panel.showModal(); } else { panel.setAttribute('open', ''); }
    trigger.setAttribute('aria-expanded', 'true');
    title.focus();
  };
  panel.addEventListener('close', () => {
    trigger.setAttribute('aria-expanded', 'false');
    if (jumpTarget) {
      const el = jumpTarget;
      jumpTarget = null;
      jumpTo(el);
    } else {
      trigger.focus();
    }
  });
  // Click beside the popup closes it.
  panel.addEventListener('click', (e) => {
    if (e.target !== panel) { return; }
    const r = panel.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) { closePanel(); }
  });
  panel.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab') { return; }
    const items = [...panel.querySelectorAll('button')].filter((el) => el.getClientRects().length);
    if (!items.length) { return; }
    const first = items[0];
    const last = items[items.length - 1];
    const current = shadow.activeElement;
    if (e.shiftKey && (current === first || !items.includes(current))) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && current === last) { e.preventDefault(); first.focus(); }
  });
  trigger.addEventListener('click', openPanel);
  closeBtn.addEventListener('click', closePanel);
  backBtn.addEventListener('click', () => { showView(mainView); tiles.structure.btn.focus(); });

  resetBtn.addEventListener('click', () => {
    stateKeys.forEach((k) => { state[k] = 0; });
    saveState();
    apply();
    say(t.resetDone);
  });

  mainView.addEventListener('click', (e) => {
    const btn = e.target.closest('.tile');
    if (!btn) { return; }
    const key = btn.dataset.key;
    const def = DEFS[key];
    if (key === 'structure') { openStructure(); return; }
    state[key] = (state[key] + 1) % (def.max + 1);
    saveState();
    apply();
    const v = state[key];
    const label = t.features[key];
    say(def.max > 1 ? label + ': ' + (v ? def.value(v) : t.stateOff) : label + ' ' + (v ? t.on : t.off));
  });

  /* ---------- page structure ---------- */

  const visible = (el) => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden'
    && !el.closest('#wpadminbar, [aria-hidden="true"], [hidden], [inert], .smrt-bh-host');

  function openStructure() {
    structureList.textContent = '';
    const headings = [...doc.querySelectorAll('h1, h2, h3, h4, h5, h6, [role="heading"][aria-level]')].filter(visible);
    headings.forEach((el) => {
      const lvl = Math.min(6, Math.max(1, parseInt(el.getAttribute('aria-level') || el.tagName.slice(1), 10) || 2));
      const text = (el.getAttribute('aria-label') || el.textContent || '').replace(/\s+/g, ' ').trim();
      if (!text) { return; }
      const btn = h('button', { type: 'button', class: 'heading', style: `--level:${lvl - 1}` },
        h('span', { class: 'heading-level', 'aria-hidden': 'true' }, 'H' + lvl),
        h('span', { class: 'sr' }, t.heading.replace('%s', lvl) + ': '),
        h('span', null, text));
      btn.addEventListener('click', () => { jumpTarget = el; closePanel(); });
      structureList.append(h('li', null, btn));
    });
    if (!structureList.children.length) { structureList.append(h('li', { class: 'hint' }, t.noHeadings)); }
    showView(structureView);
    structureTitle.focus();
  }

  function jumpTo(el) {
    const hadTabindex = el.hasAttribute('tabindex');
    if (!hadTabindex) { el.setAttribute('tabindex', '-1'); }
    el.setAttribute(ATTR + 'target', '');
    const calm = level('motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    el.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
    el.focus({ preventScroll: true });
    el.addEventListener('blur', () => {
      el.removeAttribute(ATTR + 'target');
      if (!hadTabindex) { el.removeAttribute('tabindex'); }
    }, { once: true });
  }

  /* ---------- start ---------- */

  loadState();
  const start = () => {
    doc.body.append(host);
    apply();
  };
  if (mobile.addEventListener) { mobile.addEventListener('change', apply); }
  if (doc.body) { start(); } else { doc.addEventListener('DOMContentLoaded', start); }
})();
