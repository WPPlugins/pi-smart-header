(function () {
  'use strict';

  if (window.PISmartHeader) return; // Guard against double inclusion.

  // ---------------------------------------------------------------------------
  // Configuration (window.PISH_CONFIG, printed by PHP). Values are validated here too.
  // ---------------------------------------------------------------------------
  const cfg = (window.PISH_CONFIG && typeof window.PISH_CONFIG === 'object') ? window.PISH_CONFIG : {};

  const num = (v, d) => { const n = parseFloat(v); return Number.isFinite(n) ? n : d; }; // 0 is a valid value.
  const clamp = (n, min, max) => Math.min(max, Math.max(min, n));
  const oneOf = (v, allowed, d) => (typeof v === 'string' && allowed.indexOf(v) !== -1) ? v : d;

  const SELECTOR      = (typeof cfg.selector === 'string' && cfg.selector) ? cfg.selector : '.pi-smart-header';
  const MODE          = oneOf(cfg.mode, ['always', 'autohide', 'static'], 'autohide');
  const METHOD        = oneOf(cfg.method, ['sticky', 'fixed'], 'sticky');
  const BELOW_MODE    = oneOf(cfg.belowMode, ['inherit', 'always', 'autohide', 'static'], 'inherit');
  const MIN_HIDE_Y    = Math.max(0, num(cfg.minHideY, 120));
  const DELTA         = Math.max(0, num(cfg.delta, 8));
  const OFFSET_TOP    = num(cfg.offsetTop, 0);
  const BELOW_W       = Math.max(0, num(cfg.belowWidth, 768));
  const DYNAMIC_COLOR = !!num(cfg.dynamicColor, 0);
  const COLOR_SAMPLE  = clamp(num(cfg.colorSample, 0.5), 0, 1);
  const DEFAULT_TYPE  = oneOf(cfg.headerType, ['dark', 'light'], 'dark');
  const DEFAULT_POS   = oneOf(cfg.headerPosition, ['over', 'top'], 'over');
  const Z_INDEX       = num(cfg.zIndex, 9999);
  const PIN_SELECTOR  = (typeof cfg.pinSelector === 'string') ? cfg.pinSelector : '[aria-expanded="true"]';
  const ENTRANCE      = !!num(cfg.entrance, 1);

  const OBSERVE_AFTER_LOAD_MS = 5000; // How long the DOM is watched for late headers after the page load.
  const SCROLL_IDLE_MS = 140; // Time without scroll events after which "scrolling" ends.
  const OPENING_MS = 1500; // After the load, how long a scroll with no user input still counts as the browser's own.

  // Page-load entrance. The names below are shared with the critical CSS (PISH_Frontend::get_entrance_css).
  const ENTER_ANIMATION = 'pish-enter';          // @keyframes / animation name.
  const ENTER_FROM_VAR  = '--pish-enter-from';   // Starting distance, fixed by the JS when the slide begins.
  const READY_CLASS     = 'pish-ready';          // Set on <html> once the entrance is over: the entrance CSS stops applying.

  // Diagnostics: add ?pish-debug to the page URL to log visibility changes and sudden scroll drops.
  const DEBUG = /[?&]pish-debug(=|&|$)/.test(window.location.search);
  const dbg = function () { if (DEBUG && window.console) console.log.apply(console, ['[PI Smart Header]'].concat(Array.prototype.slice.call(arguments))); };
  const logError = (e) => { if (window.console) console.error('[PI Smart Header]', e); };

  const docEl = document.documentElement;
  const mql = window.matchMedia ? window.matchMedia('(max-width: ' + BELOW_W + 'px)') : null;

  // ---------------------------------------------------------------------------
  // State
  // ---------------------------------------------------------------------------
  const items = new Map();   // header element -> item state
  const pins = new Set();    // pin reasons set through the public API

  let lastY = 0;             // scroll position at the previous processed frame
  let base = 0;              // where the current run (same direction) started
  let ext = 0;               // furthest point reached in the current direction
  let dir = null;            // 'up' | 'down' | null (last scroll direction)
  let renderedDir = null;
  let maxScroll = Infinity;  // cached; clamps iOS/macOS rubber-band overscroll
  let scrolling = false;
  let scrolled = false;
  let idleTimer = 0;
  let lastMoveTs = 0;        // timestamp of the last scroll movement (the idle timer is armed lazily)
  let ticking = false;
  let measureQueued = false;
  let applyQueued = false;
  let rescanQueued = false;
  let running = false;
  let warned = false;
  let effectiveMode = MODE;
  let heightVar = -1;

  // Dynamic color
  let sections = [];
  let active = new Set();
  let io = null;
  let ioKey = '';
  let currentColor = null;

  // Header size changes arrive with the new size already computed: no layout read is needed here.
  const ro = ('ResizeObserver' in window) ? new ResizeObserver((entries) => {
    let changed = false;
    entries.forEach((entry) => {
      const item = items.get(entry.target);
      if (!item) return;
      let h = item.height;
      if (entry.borderBoxSize && entry.borderBoxSize.length) h = Math.round(entry.borderBoxSize[0].blockSize);
      else if (entry.contentRect) h = Math.round(entry.contentRect.height);
      if (h !== item.height) { item.height = h; changed = true; }
    });
    if (changed) scheduleApply();
  }) : null;

  // ---------------------------------------------------------------------------
  // Helpers
  // ---------------------------------------------------------------------------
  const readY = () => {
    const y = Math.max(0, window.pageYOffset || docEl.scrollTop || 0);
    if (y <= maxScroll) return y;
    // The cached maximum can be stale (content added later, <html> with a fixed height): refresh it
    // before clamping, otherwise the position would look frozen and the header would stop reacting.
    maxScroll = Math.max(0, docEl.scrollHeight - docEl.clientHeight);
    return Math.min(y, maxScroll);
  };
  const flagTargets = () => Array.from(items.keys()); // Flags live on the headers only: touching <html> would invalidate the style of the whole document.

  // Mirrors PISH_Frontend::resolve_position() in PHP.
  const resolvePosition = (mode, isOver) => {
    if (mode === 'static') return isOver ? 'absolute' : 'relative';
    return (isOver || METHOD === 'fixed') ? 'fixed' : 'sticky';
  };

  const getEffectiveMode = () => (BELOW_MODE !== 'inherit' && mql && mql.matches) ? BELOW_MODE : MODE;

  const isPinned = (item) => item.focus || item.menuOpen || pins.size > 0;

  const setVisible = (item, on) => {
    if (item.visible === on) return;
    item.visible = on;
    dbg(on ? 'show' : 'hide', 'y=' + Math.round(lastY), 'dir=' + dir);
    item.el.classList.toggle('pish--visible', on);
    item.el.classList.toggle('pish--hidden', !on);
  };

  const setScrolled = (on) => {
    if (scrolled === on) return;
    scrolled = on;
    items.forEach((item) => item.el.classList.toggle('pish--scrolled', on));
  };

  const setScrolling = (on) => {
    if (scrolling === on) return;
    scrolling = on;
    flagTargets().forEach((n) => n.classList.toggle('pish--scrolling', on));
  };

  const renderDir = () => {
    if (renderedDir === dir) return;
    renderedDir = dir;
    flagTargets().forEach((n) => {
      n.classList.toggle('pish-dir-up', dir === 'up');
      n.classList.toggle('pish-dir-down', dir === 'down');
    });
  };

  // Restart the movement measurement from the current position (used after a pin is released).
  const resetAnchor = () => { base = ext = lastY; };

  // ---------------------------------------------------------------------------
  // Styles, spacer, metrics
  // ---------------------------------------------------------------------------
  const applyStyles = (item) => {
    const s = item.el.style;
    s.position = item.position;
    if (item.position === 'relative') {
      s.top = 'auto'; s.left = 'auto'; s.right = 'auto'; s.width = 'auto';
    } else {
      s.top = 'var(--pish-top, ' + OFFSET_TOP + 'px)';
      s.left = '0'; s.right = '0'; s.width = '100%';
    }
    s.zIndex = String(Z_INDEX);
  };

  // A fixed header that is not an overlay leaves the flow: a spacer keeps the layout in place.
  const syncSpacer = (item) => {
    const needs = item.position === 'fixed' && !item.isOver && !!item.el.parentNode;
    if (needs && !item.spacer) {
      item.spacer = document.createElement('div');
      item.spacer.className = 'pish-spacer';
      item.spacer.setAttribute('aria-hidden', 'true');
      item.el.parentNode.insertBefore(item.spacer, item.el);
    } else if (!needs && item.spacer) {
      if (item.spacer.parentNode) item.spacer.parentNode.removeChild(item.spacer);
      item.spacer = null;
    }
    if (item.spacer) {
      const h = item.height + 'px';
      if (item.spacer.style.height !== h) item.spacer.style.height = h;
    }
  };

  const applyMode = () => {
    effectiveMode = getEffectiveMode();
    const bp = BELOW_MODE !== 'inherit' && !!mql && mql.matches;

    items.forEach((item) => {
      const el = item.el;
      item.position = resolvePosition(effectiveMode, item.isOver);
      applyStyles(item);

      ['always', 'autohide', 'static'].forEach((m) => el.classList.toggle('pish--mode-' + m, m === effectiveMode));
      ['sticky', 'fixed'].forEach((m) => el.classList.toggle('pish--method-' + m, m === METHOD));
      el.classList.toggle('pish--disabled-bp', bp && MODE === 'autohide' && effectiveMode !== 'autohide');

      if (effectiveMode !== 'autohide') setVisible(item, true);
      syncSpacer(item);
    });
  };

  // Applies the already known heights: spacer, --pish-height and the color sampling line (no layout reads).
  const applyMetrics = () => {
    let maxH = 0;
    items.forEach((item) => { if (item.height > maxH) maxH = item.height; });

    items.forEach(syncSpacer);

    if (maxH !== heightVar) {
      heightVar = maxH;
      docEl.style.setProperty('--pish-height', maxH + 'px');
    }
    if (DYNAMIC_COLOR) rebuildColorObserver();
  };

  // Full measurement (init, load, resize, breakpoint): all reads first, then the writes.
  const measure = () => {
    maxScroll = Math.max(0, docEl.scrollHeight - docEl.clientHeight);

    items.forEach((item) => {
      item.height = item.el.offsetHeight;
      if (DYNAMIC_COLOR) {
        const top = parseFloat(window.getComputedStyle(item.el).top);
        item.topPx = Number.isFinite(top) ? top : 0;
      }
    });

    applyMetrics();
  };

  function scheduleMeasure() {
    if (measureQueued) return;
    measureQueued = true;
    window.requestAnimationFrame(() => { measureQueued = false; measure(); });
  }

  function scheduleApply() {
    if (applyQueued) return;
    applyQueued = true;
    window.requestAnimationFrame(() => { applyQueued = false; applyMetrics(); });
  }

  // ---------------------------------------------------------------------------
  // Scroll engine
  // ---------------------------------------------------------------------------
  // Direction tracking with hysteresis: the direction only reverses after DELTA px of movement against it, so
  // sub-pixel / fractional-DPI jitter and tiny layout adjustments can never flip it (and never restart the
  // distance measurement).
  const track = (y) => {
    if (dir === null) {
      dir = y > lastY ? 'down' : 'up';
      base = lastY; ext = y; renderDir();
    } else if (dir === 'down') {
      if (y >= ext) ext = y;
      else if (ext - y >= DELTA) { dir = 'up'; base = ext; ext = y; renderDir(); }
    } else {
      if (y <= ext) ext = y;
      else if (y - ext >= DELTA) { dir = 'down'; base = ext; ext = y; renderDir(); }
    }
  };

  const updateVisibility = (y) => {
    items.forEach((item) => {
      let want = null; // null = leave unchanged

      if (effectiveMode !== 'autohide' || isPinned(item) || y <= 0 || y < MIN_HIDE_Y) {
        want = true;
      } else if (dir === 'down' && ext - base >= DELTA) {
        want = false;
      } else if (dir === 'up' && base - ext >= DELTA) {
        want = true;
      }
      // A hide that arrives during the page-load entrance. If the header is still held out of view, the entrance is
      // skipped (same hidden position: nothing moves, and the header never shows up just to disappear). Once it is
      // sliding in, the hide waits for the end of the slide: the browser does not transition a property that an
      // animation is overriding, so hiding right away would make the header snap out.
      if (want === false && item.entering && !skipEnter(item)) want = null;
      if (want !== null) setVisible(item, want);
    });
  };

  const endScrolling = () => {
    idleTimer = 0;
    const left = SCROLL_IDLE_MS - (Date.now() - lastMoveTs);
    if (left > 5) { idleTimer = window.setTimeout(endScrolling, left); return; } // moved again meanwhile
    setScrolling(false);
  };

  // While the page is opening, the browser itself may move it (restored position after a reload or "back", link to
  // an anchor). Those moves are not the visitor scrolling: hiding the header for them would show it and take it away
  // again at once. They end with the first input of the visitor, or shortly after the load.
  let opening = true;
  const endOpening = () => { opening = false; };
  const watchOpening = () => {
    ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach((type) => {
      window.addEventListener(type, endOpening, { capture: true, passive: true, once: true });
    });
    const later = () => window.setTimeout(endOpening, OPENING_MS);
    if (document.readyState === 'complete') later(); else window.addEventListener('load', later, { once: true });
  };

  const frame = () => {
    try {
      const y = readY();

      if (y !== lastY && opening) {
        lastY = y; // Silent re-synchronisation: no direction, so the visibility does not change.
        resetAnchor();
      } else if (y !== lastY) {
        if (DEBUG && y - lastY < -400) console.warn('[PI Smart Header] sudden scroll drop', Math.round(lastY), '->', Math.round(y), '| html:', docEl.className, '| scrollRestoration:', history.scrollRestoration);
        track(y);
        lastY = y;
        lastMoveTs = Date.now();
        setScrolling(true);
        if (!idleTimer) idleTimer = window.setTimeout(endScrolling, SCROLL_IDLE_MS);
      }

      setScrolled(y > 0);
      updateVisibility(y);
    } finally {
      ticking = false; // Never leave the engine stuck if something throws.
    }
  };

  const onScroll = () => {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(frame);
  };

  // Silent re-synchronisation (load, bfcache restore): never interpreted as a user scroll.
  const resync = () => {
    lastY = readY();
    resetAnchor();
    setScrolled(lastY > 0);
    scheduleMeasure();
    scheduleRescan();
  };

  // ---------------------------------------------------------------------------
  // Dynamic color (IntersectionObserver on a 1px band at the sampling line: zero work during scroll)
  // ---------------------------------------------------------------------------
  const updateHeaderClass = (el, targetType) => {
    if (el.classList.contains('pish-' + targetType)) return;

    if (targetType === 'light') {
      el.classList.remove('pish-dark');
      el.classList.add('pish-light');
    } else {
      el.classList.remove('pish-light');
      el.classList.add('pish-dark');
    }
  };

  const setColor = (type) => {
    if (type === currentColor) return;
    currentColor = type;
    items.forEach((item) => updateHeaderClass(item.el, type));
    docEl.setAttribute('data-pish-color', type);
  };

  const resolveColor = () => {
    let winner = null;
    active.forEach((node) => {
      if (!winner) { winner = node; return; }
      if (winner.contains(node)) winner = node;            // nested: the deepest section wins
      else if (node.contains(winner)) { /* keep the deeper one */ }
      else if (winner.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING) winner = node; // else: the later one
    });

    const attr = winner ? winner.getAttribute('data-header-color') : null;
    setColor((attr === 'light' || attr === 'dark') ? attr : DEFAULT_TYPE);
  };

  const onIntersect = (entries) => {
    entries.forEach((e) => { if (e.isIntersecting) active.add(e.target); else active.delete(e.target); });
    resolveColor();
  };

  function rebuildColorObserver() {
    if (!DYNAMIC_COLOR || !('IntersectionObserver' in window) || !items.size) return;

    const first = items.values().next().value;
    const vh = docEl.clientHeight || window.innerHeight;
    // Sampling line = header top + header height * sampling point (0 = top edge, 0.5 = center, 1 = bottom edge).
    const top = clamp(Math.round(first.topPx + first.height * COLOR_SAMPLE), 0, Math.max(0, vh - 1));
    const bottom = Math.max(0, vh - top - 1);
    const key = top + ':' + bottom;

    if (io && key === ioKey) return;
    ioKey = key;

    if (io) io.disconnect();
    active = new Set();
    io = new IntersectionObserver(onIntersect, {
      root: null,
      rootMargin: '-' + top + 'px 0px -' + bottom + 'px 0px',
      threshold: 0
    });
    sections.forEach((s) => io.observe(s));
  }

  function scanSections() {
    if (!DYNAMIC_COLOR) return;
    const found = Array.from(document.querySelectorAll('[data-header-color]'));
    const same = found.length === sections.length && found.every((n, i) => n === sections[i]);
    if (same) return;

    if (!found.length && currentColor) setColor(DEFAULT_TYPE); // No section left: back to the page color.
    sections = found;
    ioKey = '';                 // force a new observer with the new targets
    rebuildColorObserver();
  }

  // ---------------------------------------------------------------------------
  // Headers
  // ---------------------------------------------------------------------------
  const checkMenu = (item) => {
    let open = false;
    if (PIN_SELECTOR) {
      try { open = !!item.el.querySelector(PIN_SELECTOR); } catch (e) { open = false; }
    }
    if (open === item.menuOpen) return;
    item.menuOpen = open;
    if (open) { setVisible(item, true); releaseEnter(item); } else resetAnchor();
  };

  // ---------------------------------------------------------------------------
  // Page-load entrance
  // The critical CSS (PISH_Frontend::get_entrance_css) holds every header out of view and slides it in once an
  // initial delay is over. That delay is only a ceiling. The JS refines the behavior so it holds on any site:
  //  - it ends the wait as soon as the page has finished loading (and the fonts are ready), so the header never
  //    slides in while its own size (logo, fonts) is still changing;
  //  - it fixes the starting distance in pixels when the slide begins, so a later size change cannot move it;
  //  - it marks <html> as ready when the entrance is over, so the entrance never replays for a header that is shown
  //    later (breakpoint change, late render).
  // Without JS, or without the Web Animations API, the CSS ceiling alone brings the header in.
  // ---------------------------------------------------------------------------
  const getEnterAnimation = (el) => {
    if (typeof el.getAnimations !== 'function') return null;
    try {
      const list = el.getAnimations();
      for (let i = 0; i < list.length; i++) {
        if (list[i].animationName === ENTER_ANIMATION) return list[i];
      }
    } catch (e) { /* Not supported: the CSS ceiling brings the header in. */ }
    return null;
  };

  // True while the header is still held out of view (delay phase of the entrance).
  const isHeld = (item) => {
    const anim = item.enterAnim;
    if (!anim || !anim.effect || typeof anim.effect.getComputedTiming !== 'function') return false;
    try { return Number(anim.currentTime) < anim.effect.getComputedTiming().delay; } catch (e) { return false; }
  };

  // Fixes the starting distance to the current header height, so later size changes cannot move the header.
  const freezeEnter = (item) => {
    if (item.frozen) return;
    item.frozen = true;
    const h = item.el.getBoundingClientRect().height;
    item.el.style.setProperty(ENTER_FROM_VAR, 'calc(-' + h + 'px - var(--pish-top, 0px) - var(--pish-hide-extra, 24px))');
  };

  // Ends the wait of one header: the slide starts now.
  const releaseEnter = (item) => {
    if (!item.entering || !isHeld(item)) return;
    try {
      freezeEnter(item);
      item.enterAnim.currentTime = item.enterAnim.effect.getComputedTiming().delay;
    } catch (e) { logError(e); }
  };

  const releaseAllEnters = () => { items.forEach(releaseEnter); };

  // Cancels the entrance of a header that is still held out of view. Returns true when it did.
  const skipEnter = (item) => {
    if (!item.entering || !isHeld(item)) return false;
    try { item.enterAnim.cancel(); } catch (e) { return false; }
    return true;
  };

  // Marks the page as ready once no header is entering any more.
  const settleEntrance = () => {
    let pending = false;
    items.forEach((item) => { if (item.entering) pending = true; });
    if (!pending) docEl.classList.add(READY_CLASS);
  };

  // Runs fn once the page has finished loading and the web fonts are ready (both change the size of a header).
  const whenPageSettled = (fn) => {
    const afterLoad = () => {
      const fonts = document.fonts && document.fonts.ready;
      if (fonts && typeof fonts.then === 'function') fonts.then(fn, fn); else fn();
    };
    if (document.readyState === 'complete') afterLoad(); else window.addEventListener('load', afterLoad, { once: true });
  };

  let enterQueued = false;
  const scheduleEnterRelease = () => {
    if (enterQueued) return;
    enterQueued = true;
    whenPageSettled(() => {
      enterQueued = false;
      // Two frames: the layout of the loaded page has been applied and the ResizeObserver has reported it.
      window.requestAnimationFrame(() => window.requestAnimationFrame(releaseAllEnters));
      window.setTimeout(releaseAllEnters, 250); // requestAnimationFrame does not run in background tabs.
    });
  };

  const register = (el) => {
    const item = {
      el: el,
      isOver: el.classList.contains('pish-over'),
      visible: null,
      focus: false,
      menuOpen: false,
      height: el.offsetHeight,
      topPx: 0,
      position: 'sticky',
      spacer: null,
      entering: false,   // Page-load entrance in progress (held or sliding in).
      enterAnim: null,   // The entrance CSSAnimation while it is in progress.
      frozen: false,     // The starting distance of the entrance has been fixed in pixels.
      mo: null
    };
    items.set(el, item);

    // A header added later starts with the current scroll state.
    el.classList.toggle('pish--scrolled', scrolled);
    el.classList.toggle('pish--scrolling', scrolling);
    el.classList.toggle('pish-dir-up', renderedDir === 'up');
    el.classList.toggle('pish-dir-down', renderedDir === 'down');

    // Keyboard focus inside the header always reveals it. Mouse clicks do not pin it.
    el.addEventListener('focusin', (e) => {
      let keyboard = true;
      try { keyboard = e.target.matches(':focus-visible'); } catch (err) { keyboard = true; }
      if (!keyboard) return;
      item.focus = true;
      setVisible(item, true);
      releaseEnter(item);
    });
    el.addEventListener('focusout', (e) => {
      if (e.relatedTarget && el.contains(e.relatedTarget)) return;
      if (item.focus) { item.focus = false; resetAnchor(); }
    });

    // Open menus / search panels (aria-expanded="true") keep the header visible.
    if (PIN_SELECTOR && window.MutationObserver) {
      try {
        item.mo = new MutationObserver(() => checkMenu(item));
        item.mo.observe(el, { attributes: true, subtree: true, attributeFilter: ['aria-expanded'] });
        checkMenu(item);
      } catch (e) { logError(e); item.mo = null; }
    }

    if (ro) ro.observe(el);
    if (currentColor) updateHeaderClass(el, currentColor);
    setVisible(item, true);

    // Page-load entrance (see the block above). The animation exists only if the CSS applied it to this header.
    if (ENTRANCE) {
      const anim = getEnterAnimation(el);
      if (anim) {
        item.entering = true;
        item.enterAnim = anim;
        // The slide begins (end of the wait, by release or by the CSS ceiling): fix the starting distance.
        el.addEventListener('animationstart', (e) => {
          if (e.target === el && e.animationName === ENTER_ANIMATION) freezeEnter(item);
        });
        if (!isHeld(item)) freezeEnter(item); // Already sliding in when the JS got here.
        // Over (finished, cancelled or the header was removed): clean up and evaluate the visibility again, so a
        // scroll made meanwhile hides the header with a normal transition.
        const done = () => {
          item.entering = false;
          item.enterAnim = null;
          item.el.style.removeProperty(ENTER_FROM_VAR);
          settleEntrance();
          onScroll();
        };
        anim.finished.then(done, done);
        scheduleEnterRelease();
      }
    }
  };

  const unregister = (item) => {
    if (item.mo) item.mo.disconnect();
    if (ro) ro.unobserve(item.el);
    if (item.spacer && item.spacer.parentNode) item.spacer.parentNode.removeChild(item.spacer);
    items.delete(item.el);
  };

  // Returns true when at least one new header has been registered.
  const scanHeaders = () => {
    let list;
    try {
      list = document.querySelectorAll(SELECTOR);
    } catch (e) {
      if (!warned) { warned = true; if (window.console) console.warn('[PI Smart Header] Invalid selector:', SELECTOR); }
      return false;
    }

    let added = false;
    list.forEach((el) => {
      if (items.has(el)) return;
      el.classList.add('pish');
      el.classList.add('pish-' + DEFAULT_TYPE);
      el.classList.add('pish-' + DEFAULT_POS);
      register(el);
      added = true;
    });

    // Drop headers that have been removed from the DOM.
    Array.from(items.values()).forEach((item) => { if (!item.el.isConnected) unregister(item); });

    if (added) {
      applyMode();
      onScroll(); // Evaluates the visibility of the new header at the current position.
    }
    return added;
  };

  function scheduleRescan() {
    if (rescanQueued) return;
    rescanQueued = true;
    window.setTimeout(() => {
      rescanQueued = false;
      const added = scanHeaders();
      scanSections();
      if (added) scheduleMeasure();
    }, 200);
  }

  // ---------------------------------------------------------------------------
  // Lifecycle
  // ---------------------------------------------------------------------------
  const withPreinit = (fn) => {
    // While set, transitions are disabled: the initial state is applied without animating.
    docEl.classList.add('pish-preinit');

    let released = false;
    const release = () => {
      if (released) return;
      released = true;
      docEl.classList.remove('pish-preinit');
    };

    try {
      fn();
    } catch (e) {
      logError(e); // A failure must never leave transitions disabled.
    }

    window.requestAnimationFrame(() => window.requestAnimationFrame(release));
    // requestAnimationFrame does not run in background tabs / prerendering: a timer guarantees the release.
    window.setTimeout(release, 400);
  };

  const run = () => {
    if (running) return;
    running = true;

    measure();
    lastY = readY();
    resetAnchor();
    setScrolled(lastY > 0);

    watchOpening();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', scheduleMeasure, { passive: true });
    window.addEventListener('load', resync);
    window.addEventListener('pageshow', (e) => { if (e.persisted) resync(); });

    if (mql) {
      const onBreakpoint = () => { applyMode(); scheduleMeasure(); };
      if (mql.addEventListener) mql.addEventListener('change', onBreakpoint);
      else if (mql.addListener) mql.addListener(onBreakpoint);
    }

    // Headers rendered late (builders, ajax) are picked up while the page settles: the observer watches the
    // DOM only until a few seconds after load, then disconnects. Later additions: PISmartHeader.refresh().
    if (window.MutationObserver && document.body) {
      try {
        const bodyMo = new MutationObserver(scheduleRescan);
        bodyMo.observe(document.body, { childList: true, subtree: true });
        const stop = () => window.setTimeout(() => bodyMo.disconnect(), OBSERVE_AFTER_LOAD_MS);
        if (document.readyState === 'complete') stop(); else window.addEventListener('load', stop, { once: true });
      } catch (e) { logError(e); }
    }
    scanSections();
    dbg('running', 'headers=' + items.size, 'mode=' + effectiveMode, 'y=' + Math.round(lastY), 'maxScroll=' + maxScroll);
  };

  // The engine starts even when no header is found yet: headers rendered later (builders, ajax, refresh())
  // react to scrolling like the others.
  const init = () => {
    withPreinit(() => {
      scanHeaders();
      run();
    });

    if (items.size) {
      if (ENTRANCE) settleEntrance(); // No header is entering (animation not applied, reduced motion...): ready now.
    } else {
      // No header yet: look again once the page has fully loaded.
      const late = () => {
        withPreinit(() => { scanHeaders(); measure(); });
        if (ENTRANCE) settleEntrance();
      };
      if (document.readyState === 'complete') late(); else window.addEventListener('load', late, { once: true });
    }
  };

  // Small public API for themes / custom code.
  window.PISmartHeader = {
    version: cfg.version || '',
    refresh: () => { scanHeaders(); scanSections(); scheduleMeasure(); },
    pin: (reason) => { pins.add(String(reason || 'api')); items.forEach((item) => { setVisible(item, true); releaseEnter(item); }); },
    unpin: (reason) => { pins.delete(String(reason || 'api')); resetAnchor(); }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
