/*
 * Nirog Bhumi Courses — participant area behaviour.
 * Plain JavaScript, no framework, no external requests.
 */
(function () {
  'use strict';

  var cfg = window.NBA || { i18n: {} };
  var t = function (key) { return (cfg.i18n && cfg.i18n[key]) || key; };

  function api(path, body, opts) {
    opts = opts || {};
    return fetch(cfg.rest + path, {
      method: 'POST',
      credentials: 'same-origin',
      keepalive: !!opts.keepalive,
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
      body: JSON.stringify(body || {})
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        return { ok: res.ok, status: res.status, data: data };
      });
    });
  }

  function randomId() {
    var a = new Uint8Array(12);
    (window.crypto || window.msCrypto).getRandomValues(a);
    return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
  }

  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      if (window.Hls) { resolve(); return; }
      var s = document.createElement('script');
      s.src = src;
      s.onload = resolve;
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }

  /* ---------------------------------------------------------------- password + help */

  document.querySelectorAll('.nba-show-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('aria-controls'));
      if (!input) { return; }
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? btn.dataset.hide : btn.dataset.show;
    });
  });

  var search = document.querySelector('.nba-help-search');
  if (search) {
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      var any = false;
      document.querySelectorAll('.nba-help-item').forEach(function (item) {
        item.hidden = q !== '' && item.dataset.search.indexOf(q) === -1;
        any = any || !item.hidden;
      });
      document.querySelectorAll('.nba-help-section').forEach(function (sec) {
        sec.hidden = !sec.querySelector('.nba-help-item:not([hidden])');
      });
      var none = document.querySelector('.nba-help-none');
      if (none) { none.hidden = any; }
    });
  }

  /* ---------------------------------------------------------------- mobile menu */

  var sheet = document.getElementById('nba-sheet');
  var openBtn = document.querySelector('.nba-head .nba-menu-btn');
  if (sheet && openBtn) {
    var setOpen = function (open) {
      sheet.hidden = !open;
      openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.documentElement.style.overflow = open ? 'hidden' : '';
      if (open) { var first = sheet.querySelector('nav a'); if (first) { first.focus(); } } else { openBtn.focus(); }
    };
    openBtn.addEventListener('click', function () { setOpen(true); });
    sheet.querySelector('.nba-menu-close').addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !sheet.hidden) { setOpen(false); } });
  }

  /* ---------------------------------------------------------------- 3D books */

  // Colour each book's spine from its cover, like a printed book.
  document.querySelectorAll('.nba-b3').forEach(function (book) {
    var img = book.querySelector('.nba-b3-front img');
    if (!img) { return; }
    var tint = function () {
      try {
        var c = document.createElement('canvas');
        c.width = 8; c.height = 24;
        var ctx = c.getContext('2d');
        ctx.drawImage(img, 0, 0, Math.max(1, img.naturalWidth * 0.08), img.naturalHeight, 0, 0, 8, 24);
        var d = ctx.getImageData(0, 0, 8, 24).data, r = 0, g = 0, b = 0, n = d.length / 4;
        for (var i = 0; i < d.length; i += 4) { r += d[i]; g += d[i + 1]; b += d[i + 2]; }
        r = Math.round(r / n * 0.82); g = Math.round(g / n * 0.82); b = Math.round(b / n * 0.82);
        book.style.setProperty('--b3-spine', 'rgb(' + r + ',' + g + ',' + b + ')');
        var light = (r * 299 + g * 587 + b * 114) / 1000 > 150;
        var label = book.querySelector('.nba-b3-spine span');
        if (label && light) { label.style.color = 'rgba(48,69,53,.85)'; }
      } catch (e) { /* keep the default spine colour */ }
    };
    if (img.complete && img.naturalWidth) { tint(); } else { img.addEventListener('load', tint); }
  });

  // The large book on a booklet page can be turned by dragging it.
  var heroBook = document.querySelector('.nba-b3.is-hero');
  if (heroBook) {
    var obj = heroBook.querySelector('.nba-b3-obj');
    var startX = 0, startY = 0, baseY = 22, baseX = 4, rotY = 22, rotX = 4, dragging = false;
    var set = function () { obj.style.transform = 'rotateY(' + rotY + 'deg) rotateX(' + rotX + 'deg)'; };
    heroBook.addEventListener('pointerdown', function (e) {
      dragging = true; startX = e.clientX; startY = e.clientY; baseY = rotY; baseX = rotX;
      heroBook.classList.add('is-dragging');
      heroBook.setPointerCapture(e.pointerId);
    });
    heroBook.addEventListener('pointermove', function (e) {
      if (!dragging) { return; }
      rotY = Math.max(-70, Math.min(160, baseY + (e.clientX - startX) * 0.5));
      rotX = Math.max(-18, Math.min(18, baseX - (e.clientY - startY) * 0.2));
      set();
    });
    var release = function (e) {
      if (!dragging) { return; }
      dragging = false;
      if (e && (Math.abs(e.clientX - startX) > 6 || Math.abs(e.clientY - startY) > 6)) { heroBook.classList.add('is-dragged'); }
      heroBook.classList.remove('is-dragging');
      rotY = 22; rotX = 4; set();
    };
    heroBook.addEventListener('pointerup', release);
    heroBook.addEventListener('pointercancel', release);
  }

  /* ---------------------------------------------------------------- lesson page */

  var page = document.querySelector('.nba-lesson-page');
  if (!page) { return; }
  var lessonId = parseInt(page.dataset.lesson, 10);
  var badge = page.querySelector('.nba-complete-badge');
  var completeBtn = page.querySelector('.nba-complete');

  function markCompleted() {
    lessonDone = true;
    if (waitingForNext) { waitingForNext = false; showUpNext(); }
    if (badge) { badge.hidden = false; }
    if (completeBtn) { completeBtn.remove(); completeBtn = null; }
  }

  /* Player. */
  var playerEl = page.querySelector('.nba-player');
  var player = playerEl ? JSON.parse(playerEl.dataset.config || '{}') : null;
  var media = playerEl ? playerEl.querySelector('.nba-media') : null;
  var statusEl = playerEl ? playerEl.querySelector('.nba-player-status') : null;

  /*
   * A small bridge so the study panel (transcript, notes, captions) can read
   * the time and jump to a moment, whichever player the lesson uses.
   */
  var bridge = window.NBAPlayer = {
    fns: {},
    on: function (type, fn) { (bridge.fns[type] = bridge.fns[type] || []).push(fn); },
    emit: function (type, data) { (bridge.fns[type] || []).forEach(function (fn) { fn(data); }); },
    time: function () { return 0; },
    seek: function () {},
    kind: player ? player.kind : '',
    frame: playerEl ? playerEl.querySelector('.nba-player-frame') : null,
    media: null,
    hls: null,
  };
  if (document.querySelector('.nba-study') && cfg.study) {
    var startStudy = function () { loadClassic(cfg.study, 'NBAStudyLoaded').catch(function () {}); };
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', startStudy); } else { startStudy(); }
  }

  function setStatus(msg, isError) {
    if (!statusEl) { return; }
    statusEl.textContent = msg || '';
    statusEl.classList.toggle('is-error', !!isError);
  }

  if (completeBtn) {
    completeBtn.addEventListener('click', function () {
      completeBtn.disabled = true;
      var finish = function () {
        api('lessons/' + lessonId + '/complete').then(function (r) {
          if (r.ok) { markCompleted(); setStatus(t('completed')); }
          else {
            completeBtn.disabled = false;
            var msg = (r.data && r.data.message) || (readerEl ? t('notRead') : t('notWatched'));
            if (readerEl) { var rs = page.querySelector('.nba-reader-status'); if (rs) { rs.textContent = msg; rs.classList.add('is-error'); } } else { setStatus(msg, true); }
          }
        }).catch(function () { completeBtn.disabled = false; setStatus(t('error'), true); });
      };
      // Send any unsent watch time first, so the server has the latest picture.
      if (tracker) { tracker.flush().then(finish, finish); } else { finish(); }
    });
  }

  var tracker = null;

  /*
   * Up next: when a video or audio ends, a short countdown shows the next
   * lesson, which then opens and starts by itself (a programme setting).
   * In a sequential programme it waits until this lesson counts as watched.
   */
  var lessonDone = !!(player && player.completed);
  var waitingForNext = false;
  function showUpNext() {
    var nx = player && player.next;
    if (!nx || !playerEl || playerEl.querySelector('.nba-upnext')) { return; }
    var host = playerEl.querySelector('.nba-player-frame') || playerEl.querySelector('.nba-audio') || playerEl;
    var left = Math.max(1, nx.seconds | 0);
    var total = left;
    var box = document.createElement('div');
    box.className = 'nba-upnext';
    box.setAttribute('role', 'group');
    box.setAttribute('aria-label', t('upNext'));
    var ring = '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="21"/><circle class="nba-upnext-arc" cx="24" cy="24" r="21"/></svg>';
    box.innerHTML = '<div class="nba-upnext-in"><div class="nba-upnext-ring">' + ring + '<b></b></div>' +
      '<div class="nba-upnext-text"><span class="nba-upnext-eyebrow"></span><strong></strong><span class="nba-upnext-when" aria-live="polite"></span></div>' +
      '<div class="nba-upnext-btns"><a class="nba-btn"></a><button type="button" class="nba-upnext-stay"></button></div></div>';
    box.querySelector('.nba-upnext-eyebrow').textContent = t('upNext');
    box.querySelector('strong').textContent = nx.title;
    var go = box.querySelector('a');
    go.href = nx.url;
    go.textContent = t('playNow');
    box.querySelector('.nba-upnext-stay').textContent = t('stayHere');
    var num = box.querySelector('b');
    var when = box.querySelector('.nba-upnext-when');
    var arc = box.querySelector('.nba-upnext-arc');
    var timer = null;
    var leave = function () {
      clearInterval(timer);
      var done = tracker ? tracker.flush() : null;
      var navigate = function () { location.href = nx.url; };
      if (done && done.then) { done.then(navigate, navigate); setTimeout(navigate, 1500); } else { navigate(); }
    };
    var draw = function () {
      num.textContent = String(left);
      when.textContent = t('startsIn').replace('%d', String(left));
      arc.style.strokeDashoffset = String(132 * (1 - left / total));
    };
    var tick = function () {
      // The countdown waits while the page is in the background.
      if (document.visibilityState === 'hidden') { return; }
      left -= 1;
      if (left <= 0) { num.textContent = '0'; leave(); return; }
      draw();
    };
    go.addEventListener('click', function (e) { e.preventDefault(); leave(); });
    box.querySelector('.nba-upnext-stay').addEventListener('click', function () { clearInterval(timer); box.remove(); });
    draw();
    host.appendChild(box);
    timer = setInterval(tick, 1000);
    go.focus({ preventScroll: true });
  }
  if (player && player.next) {
    bridge.on('ended', function () {
      if (player.next.open || lessonDone) { showUpNext(); return; }
      // Sequential programme: the next lesson opens once the server agrees
      // this one was watched; that answer arrives with the last report.
      waitingForNext = true;
      setTimeout(function () { waitingForNext = false; }, 8000);
    });
  }
  // Arrived from a countdown: start playing straight away when the browser
  // allows it; otherwise show a big "Tap to play" button.
  var autoStart = /[?&]play=1/.test(location.search);
  if (autoStart && history.replaceState) {
    history.replaceState(null, '', location.pathname + location.search.replace(/([?&])play=1(&|$)/, function (m, a, b) { return b ? a : ''; }).replace(/[?&]$/, '') + location.hash);
  }


  /*
   * Booklet reader. The booklet page shows the book; tapping it (or "Start
   * reading") opens it full screen as a 3D book (book3d.js): it glides in,
   * the cover opens, pages turn with a paper sound. Only Back, page arrows,
   * magnifier, sound and full screen are on screen. Devices without WebGL
   * get a simple scroll reader instead. The phone's back button closes it.
   */
  var readerEl = page.querySelector('.nba-reader');
  if (readerEl) { tracker = initReader(readerEl); }

  function loadClassic(src, globalName) {
    return new Promise(function (resolve, reject) {
      if (window[globalName]) { resolve(window[globalName]); return; }
      var s2 = document.createElement('script');
      s2.src = src;
      s2.onload = function () { resolve(window[globalName]); };
      s2.onerror = reject;
      document.head.appendChild(s2);
    });
  }

  function initReader(root) {
    var conf = JSON.parse(root.dataset.config || '{}');
    var stage = root.querySelector('.nba-rd-stage');
    var scrollHost = root.querySelector('.nba-rd-scroll');
    var msg = root.querySelector('.nba-rd-msg');
    var count = root.querySelector('.nba-rd-count');
    var endPill = root.querySelector('.nba-rd-endpill');
    var btnPrev = root.querySelector('[data-act=prev]');
    var btnNext = root.querySelector('[data-act=next]');
    var btnZoom = root.querySelector('[data-act=zoom]');
    var btnSound = root.querySelector('[data-act=sound]');
    var btnFull = root.querySelector('[data-act=full]');
    var dpr = Math.min(window.devicePixelRatio || 1, 2.5);
    var pdf = null, total = 0, ratio = 1.414, loading = null;
    var book = null, mode = '', current = Math.max(1, conf.resume || 1);
    var sent = {}, queue = [], sending = false, isOpen = false, lastFocus = null;
    var zoomed = false, hideTimer = null;

    function store(key, value) { try { if (value === undefined) { return localStorage.getItem(key); } localStorage.setItem(key, value); } catch (e) { return null; } return null; }
    var soundOn = store('nba-book-sound') !== '0';
    btnSound.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
    if (!(document.fullscreenEnabled || document.webkitFullscreenEnabled)) { btnFull.hidden = true; }

    /* ---------- progress */
    function report(n) {
      if (sent[n] || n < 1 || n > total) { return; }
      sent[n] = true;
      queue.push(n);
      pump();
    }
    function pump() {
      if (sending || !queue.length) { return; }
      sending = true;
      var n = queue.shift();
      api('lessons/' + conf.lesson + '/pages', { page: n, total: total }).then(function (r) {
        if (r.ok && r.data && r.data.completed) { conf.completed = true; markCompleted(); }
      }).catch(function () {}).then(function () { sending = false; pump(); });
    }
    function showPages(first, last) {
      current = first;
      last = last || first;
      for (var p = first; p <= last; p++) { report(p); }
      count.textContent = last > first ? first + '–' + last + ' / ' + total : first + ' / ' + total;
      btnPrev.disabled = first <= 1;
      btnNext.disabled = last >= total;
      if (endPill && last < total) { endPill.hidden = true; }
      wake();
    }
    function showEnd() { if (endPill) { endPill.hidden = false; } }

    /* The controls fade while reading and come back on any touch or move. */
    function wake() {
      root.classList.remove('is-idle');
      clearTimeout(hideTimer);
      hideTimer = setTimeout(function () { if (!zoomed) { root.classList.add('is-idle'); } }, 3200);
    }
    root.addEventListener('pointermove', wake);
    root.addEventListener('pointerdown', wake);

    /* ---------- simple reader: phones, tablets and lighter devices
     * Pages side by side; the browser itself does the swipe (smooth on any
     * phone). Only the current page and its neighbours are drawn, one at a
     * time, and pages far away are released to keep memory low. */
    var pager = null, sheets = [], drawn = {}, drawQueue = [], drawingNow = false, scrollTimer = 0, zoomLayer = null;
    function sheetSize() {
      var w = scrollHost.clientWidth - 24, h = scrollHost.clientHeight - 150;
      var sw = Math.min(w, h / ratio);
      return { w: Math.floor(sw), h: Math.floor(sw * ratio) };
    }
    function drawPageInto(holder, n, cssW, cssH) {
      return pdf.getPage(n).then(function (pg) {
        var unit = pg.getViewport({ scale: 1 });
        var vp = pg.getViewport({ scale: (cssW / unit.width) * dpr });
        var canvas = document.createElement('canvas');
        canvas.width = Math.floor(vp.width);
        canvas.height = Math.floor(vp.height);
        canvas.style.width = cssW + 'px';
        canvas.style.height = cssH + 'px';
        canvas.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        return pg.render({ canvasContext: canvas.getContext('2d'), viewport: vp, annotationMode: 0 }).promise.then(function () {
          holder.querySelectorAll('canvas').forEach(function (c) { c.width = 0; c.remove(); });
          holder.insertBefore(canvas, holder.firstChild);
          if (cfg.traceBook && !holder.querySelector('.nba-trace')) {
            var tr = document.createElement('div');
            tr.className = 'nba-trace';
            tr.style.backgroundImage = cfg.traceBook;
            holder.appendChild(tr);
          }
          if (cfg.watermark && !holder.querySelector('.nba-watermark')) {
            var mark = document.createElement('div');
            mark.className = 'nba-watermark';
            mark.textContent = cfg.watermark;
            mark.style.left = (8 + (n * 37) % 46) + '%';
            mark.style.top = (14 + (n * 53) % 66) + '%';
            holder.appendChild(mark);
          }
        });
      });
    }
    function pumpDraw() {
      if (drawingNow || !drawQueue.length || !pager) { return; }
      var n = drawQueue.shift();
      if (drawn[n]) { pumpDraw(); return; }
      drawingNow = true;
      drawn[n] = true;
      var s2 = sheetSize();
      drawPageInto(sheets[n - 1], n, s2.w, s2.h).catch(function () { drawn[n] = false; }).then(function () { drawingNow = false; pumpDraw(); });
    }
    function setPage(n) {
      n = Math.max(1, Math.min(total, n));
      if (n !== current || !count.textContent) { showPages(n); }
      if (n >= total) { showEnd(); }
      // Draw this page first, then the next ones, then the one before.
      drawQueue = [n, n + 1, n + 2, n - 1].filter(function (x) { return x >= 1 && x <= total && !drawn[x]; });
      // Release pages that are far away (keeps phones light).
      Object.keys(drawn).forEach(function (key) {
        var x = parseInt(key, 10);
        if (drawn[x] && Math.abs(x - n) > 3) {
          sheets[x - 1].querySelectorAll('canvas').forEach(function (c) { c.width = 0; c.remove(); });
          drawn[x] = false;
        }
      });
      pumpDraw();
    }
    function buildPager() {
      mode = 'simple';
      root.dataset.mode = 'simple';
      scrollHost.innerHTML = '';
      pager = document.createElement('div');
      pager.className = 'nba-rd-pager';
      sheets = []; drawn = {};
      var s2 = sheetSize();
      for (var i = 1; i <= total; i++) {
        var slide = document.createElement('div');
        slide.className = 'nba-rd-slide';
        var sheet = document.createElement('div');
        sheet.className = 'nba-rd-sheet';
        sheet.style.width = s2.w + 'px';
        sheet.style.height = s2.h + 'px';
        sheet.dataset.page = String(i);
        slide.appendChild(sheet);
        pager.appendChild(slide);
        sheets.push(sheet);
      }
      scrollHost.appendChild(pager);
      pager.addEventListener('scroll', function () {
        clearTimeout(scrollTimer);
        scrollTimer = setTimeout(function () { setPage(Math.round(pager.scrollLeft / pager.clientWidth) + 1); }, 90);
      }, { passive: true });
      // Tap the left or right part of the page to turn.
      pager.addEventListener('click', function (e) {
        var x = e.clientX / window.innerWidth;
        if (x > 0.66) { goPage(current + 1); } else if (x < 0.34) { goPage(current - 1); }
      });
      pager.scrollLeft = (current - 1) * pager.clientWidth;
      setPage(current);
    }
    function goPage(n, instant) {
      n = Math.max(1, Math.min(total, n));
      if (!pager) { return; }
      pager.scrollTo({ left: (n - 1) * pager.clientWidth, behavior: instant ? 'auto' : 'smooth' });
      setPage(n);
    }
    function relayoutPager() {
      if (!pager) { return; }
      var keep = current, s2 = sheetSize();
      sheets.forEach(function (sh) { sh.style.width = s2.w + 'px'; sh.style.height = s2.h + 'px'; sh.querySelectorAll('canvas').forEach(function (c) { c.width = 0; c.remove(); }); });
      drawn = {};
      pager.scrollLeft = (keep - 1) * pager.clientWidth;
      setPage(keep);
    }
    // Magnifier (simple reader): the page drawn larger in a layer you can
    // move around with your finger.
    function toggleSimpleZoom() {
      if (zoomLayer) { zoomLayer.remove(); zoomLayer = null; zoomed = false; }
      else {
        zoomed = true;
        zoomLayer = document.createElement('div');
        zoomLayer.className = 'nba-rd-zoomlayer';
        var holder = document.createElement('div');
        holder.className = 'nba-rd-sheet';
        var w = Math.round(Math.min(window.innerWidth * 2.2, 2000)), h = Math.round(w * ratio);
        holder.style.width = w + 'px'; holder.style.height = h + 'px';
        zoomLayer.appendChild(holder);
        scrollHost.appendChild(zoomLayer);
        drawPageInto(holder, current, w, h).then(function () {
          zoomLayer.scrollLeft = (w - zoomLayer.clientWidth) / 2 * 0.2;
        }).catch(function () {});
      }
      btnZoom.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
      root.classList.toggle('is-zoomed', zoomed);
    }
    var resizeT = 0;
    window.addEventListener('resize', function () { if (mode === 'simple' && isOpen) { clearTimeout(resizeT); resizeT = setTimeout(relayoutPager, 200); } });

    /* Which reader? The 3D book on laptops and computers (wide screen, mouse
     * or trackpad, enough memory and processor); the simple reader on
     * phones, tablets and lighter devices. */
    function wants3D() {
      var forced = store('nba-reader');
      if (forced === '3d') { return true; }
      if (forced === 'simple') { return false; }
      var mm = function (q) { return window.matchMedia && window.matchMedia(q).matches; };
      var conn = navigator.connection || {};
      return window.innerWidth >= 900 && Math.min(screen.width, screen.height) >= 700 &&
        mm('(pointer: fine)') && !mm('(prefers-reduced-motion: reduce)') && !conn.saveData &&
        (navigator.hardwareConcurrency || 4) >= 4 && (navigator.deviceMemory || 8) >= 4;
    }

    /* ---------- the 3D book */
    function coverColor() {
      return new Promise(function (resolve) {
        if (!conf.cover) { resolve(0x4f6b55); return; }
        var img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = function () {
          try {
            var c = document.createElement('canvas'); c.width = 12; c.height = 12;
            var g = c.getContext('2d'); g.drawImage(img, 0, 0, 12, 12);
            var d = g.getImageData(0, 0, 12, 12).data, r = 0, gg = 0, b = 0, n = 0;
            for (var i = 0; i < d.length; i += 4) { r += d[i]; gg += d[i + 1]; b += d[i + 2]; n++; }
            resolve(((r / n) << 16) | ((gg / n) << 8) | (b / n));
          } catch (e) { resolve(0x4f6b55); }
        };
        img.onerror = function () { resolve(0x4f6b55); };
        img.src = conf.cover;
      });
    }
    function buildBook() {
      return Promise.all([import(cfg.book3d), coverColor()]).then(function (res) {
        var mod = res[0];
        if (!mod.webglAvailable()) { throw new Error('no-webgl'); }
        mode = 'book';
        root.dataset.mode = 'book';
        book = mod.createBook({
          host: stage, pdf: pdf, total: total, ratio: ratio, resume: current,
          watermark: cfg.watermark, coverColor: res[1], sound: soundOn,
          onPages: function (first, last) { showPages(first, last); },
          onEnd: showEnd,
          onZoomChange: function (on) { zoomed = on; btnZoom.setAttribute('aria-pressed', on ? 'true' : 'false'); root.classList.toggle('is-zoomed', on); wake(); },
        });
      });
    }

    function load() {
      if (loading) { return loading; }
      msg.hidden = false;
      loading = import(cfg.pdfjs).then(function (lib) {
        lib.GlobalWorkerOptions.workerSrc = cfg.pdfWorker;
        return lib.getDocument({ url: conf.url, withCredentials: true, isEvalSupported: false }).promise;
      }).then(function (doc) {
        pdf = doc;
        total = doc.numPages;
        return doc.getPage(1).then(function (first) {
          var v = first.getViewport({ scale: 1 });
          ratio = v.height / v.width;
          msg.hidden = true;
        });
      }).catch(function () {
        loading = null;
        msg.hidden = false;
        msg.textContent = t('bookletError');
        throw new Error('booklet');
      });
      return loading;
    }

    /* ---------- open / close */
    function open(push) {
      if (isOpen) { return; }
      isOpen = true;
      lastFocus = document.activeElement;
      root.hidden = false;
      if (endPill) { endPill.hidden = true; }
      document.documentElement.classList.add('nba-reading');
      if (push && location.hash !== '#read') { history.pushState({ nbaReader: 1 }, '', '#read'); }
      root.querySelector('.nba-rd-back').focus({ preventScroll: true });
      wake();
      load().then(function () {
        if (!wants3D()) { buildPager(); return null; }
        return buildBook().catch(function () { buildPager(); });
      }).catch(function () {});
    }
    function close(fromHistory) {
      if (!isOpen) { return; }
      isOpen = false;
      root.hidden = true;
      document.documentElement.classList.remove('nba-reading');
      if (document.fullscreenElement && document.exitFullscreen) { document.exitFullscreen().catch(function () {}); }
      if (book) { book.destroy(); book = null; }
      if (zoomLayer) { zoomLayer.remove(); zoomLayer = null; }
      scrollHost.querySelectorAll('canvas').forEach(function (c) { c.width = 0; });
      scrollHost.innerHTML = '';
      pager = null; sheets = []; drawn = {}; drawQueue = [];
      zoomed = false; root.classList.remove('is-zoomed');
      btnZoom.setAttribute('aria-pressed', 'false');
      if (!fromHistory && location.hash === '#read') {
        if (history.state && history.state.nbaReader) { history.back(); return; }
        // Opened straight from the Library, programme or Today: Back returns there,
        // without stopping at the booklet's own page.
        if (openedOnLoad && document.referrer && document.referrer.indexOf(location.origin) === 0 && document.referrer.split('#')[0] !== location.href.split('#')[0] && history.length > 1) { history.back(); return; }
        history.replaceState(null, '', location.pathname + location.search);
      }
      if (lastFocus && lastFocus.focus) { lastFocus.focus({ preventScroll: true }); }
    }
    window.addEventListener('popstate', function () { if (location.hash === '#read') { open(false); } else { close(true); } });

    document.addEventListener('click', function (e) {
      var opener = e.target.closest ? e.target.closest('[data-open-reader]') : null;
      if (opener) {
        e.preventDefault();
        if (opener.querySelector('.nba-b3.is-dragged')) { opener.querySelector('.nba-b3').classList.remove('is-dragged'); return; }
        open(true);
      }
    });

    root.addEventListener('click', function (e) {
      var el2 = e.target.closest ? e.target.closest('[data-act]') : null;
      if (!el2) { return; }
      var act = el2.dataset.act;
      wake();
      if (act === 'close') { close(false); }
      if (act === 'prev') { if (book) { book.prev(); } else { if (zoomLayer) { toggleSimpleZoom(); } goPage(current - 1); } }
      if (act === 'next') { if (book) { book.next(); } else { if (zoomLayer) { toggleSimpleZoom(); } goPage(current + 1); } }
      if (act === 'zoom') {
        if (book) { book.toggleZoom(); } else if (pager) { toggleSimpleZoom(); }
      }
      if (act === 'sound') {
        soundOn = !soundOn;
        store('nba-book-sound', soundOn ? '1' : '0');
        el2.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
        if (book) { book.setSound(soundOn); }
      }
      if (act === 'full') {
        var fs = document.fullscreenElement || document.webkitFullscreenElement;
        if (fs) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); }
        else { var req = root.requestFullscreen || root.webkitRequestFullscreen; if (req) { var pr = req.call(root); if (pr && pr.catch) { pr.catch(function () {}); } } }
      }
    });
    var onFs = function () { root.classList.toggle('is-full', !!(document.fullscreenElement || document.webkitFullscreenElement)); };
    document.addEventListener('fullscreenchange', onFs);
    document.addEventListener('webkitfullscreenchange', onFs);

    document.addEventListener('keydown', function (e) {
      if (!isOpen) { return; }
      if (e.key === 'Escape') { if (zoomed && book) { book.toggleZoom(); } else if (zoomLayer) { toggleSimpleZoom(); } else if (!document.fullscreenElement) { close(false); } return; }
      if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') { e.preventDefault(); btnNext.click(); }
      if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); btnPrev.click(); }
      if (e.key === 'z' || e.key === '+') { btnZoom.click(); }
    });

    var openedOnLoad = location.hash === '#read';
    if (openedOnLoad) { open(false); }

    return {
      flush: function () {
        return new Promise(function (resolve) {
          var wait = function () { if (!sending && !queue.length) { resolve(); } else { setTimeout(wait, 150); } };
          wait();
        });
      },
    };
  }

  /*
   * YouTube lessons: YouTube's player script reports play, pause and time, so
   * these lessons are tracked like protected videos. A plain embed is already
   * on the page; it is swapped for the scripted player once that loads, so
   * the video still plays if the script is blocked.
   */
  if (player && player.kind === 'youtube' && player.yt) {
    var ytFrame = playerEl.querySelector('.nba-yt');
    // YouTube's player is large (about 1 MB) and sets its own cookies, so it
    // is only created when someone presses play. YouTube's small starter
    // script loads quietly after the page, so play starts quickly.
    var wantPlay = false, ytRequested = false, tapped;
    var tappedOnce = new Promise(function (resolve) { tapped = resolve; });
    var requestYT = function () {
      if (ytRequested) { return; }
      ytRequested = true;
      loadClassic('https://www.youtube.com/iframe_api', '__nbaNoGlobal').catch(function () {});
    };
    var poster = ytFrame.querySelector('.nba-yt-poster');
    // Transcript or note pressed before the video started: start it there.
    bridge.seek = function (to) { player.resume = Math.max(0, to); if (poster && poster.isConnected) { poster.click(); } };
    if (poster) {
      poster.addEventListener('pointerenter', requestYT);
      poster.addEventListener('touchstart', requestYT, { passive: true });
      poster.addEventListener('click', function () { wantPlay = true; poster.classList.add('is-loading'); requestYT(); tapped(); });
      if (autoStart) { poster.click(); }
    } else { tapped(); }
    var later = function () { (window.requestIdleCallback || function (f) { setTimeout(f, 300); })(requestYT, { timeout: 4000 }); };
    if (document.readyState === 'complete') { later(); } else { window.addEventListener('load', later); }
    var whenYT = new Promise(function (resolve) {
      if (window.YT && window.YT.Player) { resolve(window.YT); return; }
      var prev = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = function () { if (prev) { prev(); } resolve(window.YT); };
    });
    Promise.all([whenYT, tappedOnce]).then(function (res) {
      var YT = res[0];
      var mount = ytFrame.querySelector('.nba-yt-mount');
      var target = document.createElement('div');
      mount.innerHTML = '';
      mount.appendChild(target);
      var listeners = {}, ticker = null, yp = null;
      var adapter = {
        paused: true,
        seeking: false,
        addEventListener: function (type, fn) { (listeners[type] = listeners[type] || []).push(fn); },
        pause: function () { if (yp && yp.pauseVideo) { yp.pauseVideo(); } },
      };
      Object.defineProperty(adapter, 'currentTime', { get: function () { return yp && yp.getCurrentTime ? yp.getCurrentTime() || 0 : 0; } });
      Object.defineProperty(adapter, 'duration', { get: function () { var d = yp && yp.getDuration ? yp.getDuration() : 0; return d > 0 ? d : NaN; } });
      var emit = function (type) { (listeners[type] || []).forEach(function (fn) { fn(); }); };
      yp = new YT.Player(target, {
        host: 'https://www.youtube-nocookie.com',
        videoId: player.yt,
        playerVars: { rel: 0, modestbranding: 1, playsinline: 1, autoplay: wantPlay ? 1 : 0, start: player.resume > 5 ? Math.floor(player.resume) : 0, origin: location.origin, cc_load_policy: 0 },
        events: {
          onStateChange: function (e) {
            if (e.data === YT.PlayerState.PLAYING) {
              adapter.paused = false;
              emit('play');
              clearInterval(ticker);
              ticker = setInterval(function () { emit('timeupdate'); bridge.emit('time', adapter.currentTime); }, 500);
            } else if (e.data === YT.PlayerState.PAUSED || e.data === YT.PlayerState.ENDED) {
              adapter.paused = true;
              clearInterval(ticker);
              emit(e.data === YT.PlayerState.ENDED ? 'ended' : 'pause');
              bridge.emit(e.data === YT.PlayerState.ENDED ? 'ended' : 'pause');
            }
          },
          onReady: function () { if (wantPlay && yp.playVideo) { yp.playVideo(); } },
          onError: function () { setStatus(t('error'), true); },
        },
      });
      bridge.time = function () { return adapter.currentTime; };
      bridge.seek = function (to) { if (yp && yp.seekTo) { yp.seekTo(Math.max(0, to), true); if (yp.playVideo) { yp.playVideo(); } } };
      var frame = mount.querySelector('iframe');
      if (frame) { frame.setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture; fullscreen'); frame.setAttribute('title', document.title); }
      if (player.trackable) {
        tracker = createTracker(adapter, lessonId, function (result) {
          if (result && result.completed) { markCompleted(); }
        });
      }
    });
  }

  // Full screen turns the phone to fit the video: sideways for wide videos,
  // upright for upright (phone-shot) videos.
  var lockLandscape = function () {
    var fs = document.fullscreenElement || document.webkitFullscreenElement;
    if (fs && playerEl && !playerEl.contains(fs) && fs !== playerEl) { return; }
    var watch = page.querySelector('.nba-watch');
    var upright = watch && watch.classList.contains('is-portrait');
    try {
      if (fs && screen.orientation && screen.orientation.lock) { screen.orientation.lock(upright ? 'portrait' : 'landscape').catch(function () {}); }
      else if (!fs && screen.orientation && screen.orientation.unlock) { screen.orientation.unlock(); }
    } catch (err) { /* not supported */ }
    if (playerEl) { playerEl.classList.toggle('is-full', !!fs); }
  };
  document.addEventListener('fullscreenchange', lockLandscape);
  document.addEventListener('webkitfullscreenchange', lockLandscape);

  if (media && player && player.src) {
    media.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    bridge.media = media;
    bridge.time = function () { return media.currentTime || 0; };
    bridge.seek = function (to) {
      media.currentTime = Math.max(0, to);
      if (media.paused) { var pr = media.play(); if (pr && pr.catch) { pr.catch(function () {}); } }
    };
    media.addEventListener('timeupdate', function () { bridge.emit('time', media.currentTime); });
    media.addEventListener('ended', function () { bridge.emit('ended'); });
    media.addEventListener('loadedmetadata', function () {
      // Upright (phone) videos get a tall frame.
      if (media.videoWidth && media.videoHeight) {
        var watch = page.querySelector('.nba-watch');
        if (watch) { watch.classList.toggle('is-portrait', media.videoHeight > media.videoWidth); }
      }
    });

    var attach = function () {
      if (player.kind === 'hls') {
        var nativeHls = media.canPlayType('application/vnd.apple.mpegurl');
        return loadScript(player.audio && player.audio.length > 1 && cfg.hlsFull ? cfg.hlsFull : cfg.hls).then(function () {
          if (window.Hls && window.Hls.isSupported()) {
            var hls = new window.Hls({ maxBufferLength: 30, capLevelToPlayerSize: true, startLevel: -1 });
            hls.on(window.Hls.Events.ERROR, function (event, data) {
              if (!data.fatal) { return; }
              var code = data.response && data.response.code;
              if (code === 410 || code === 403) { setStatus(t('expired'), true); hls.destroy(); return; }
              if (data.type === window.Hls.ErrorTypes.NETWORK_ERROR) { hls.startLoad(); return; }
              if (data.type === window.Hls.ErrorTypes.MEDIA_ERROR) { hls.recoverMediaError(); return; }
              setStatus(t('error'), true);
            });
            hls.loadSource(player.src);
            hls.attachMedia(media);
            bridge.hls = hls;
            bridge.emit('hls', hls);
          } else if (nativeHls) {
            media.src = player.src;
          } else {
            setStatus(t('error'), true);
          }
        }).catch(function () {
          if (nativeHls) { media.src = player.src; } else { setStatus(t('error'), true); }
        });
      }
      media.src = player.src;
      return Promise.resolve();
    };

    // The video library (hls.js) loads once the page has settled, or at once
    // when someone reaches for the video, so the page itself appears faster.
    var attached = null;
    var attachOnce = function () { if (!attached) { attached = attach(); } return attached; };
    var frameEl = playerEl.querySelector('.nba-player-frame') || playerEl;
    ['pointerdown', 'touchstart', 'keydown', 'focusin'].forEach(function (type) { frameEl.addEventListener(type, attachOnce, { passive: true, once: true }); });
    var soon = function () { (window.requestIdleCallback || function (f) { setTimeout(f, 200); })(attachOnce, { timeout: 2500 }); };
    if (player.kind !== 'hls' || player.resume > 5 || autoStart) { attachOnce(); } else if (document.readyState === 'complete') { soon(); } else { window.addEventListener('load', soon); }

    attachOnce().then(function () {
      if (player.resume > 5) {
        var resumeOnce = function () {
          if (media.duration && player.resume < media.duration - 10) { media.currentTime = player.resume; }
          media.removeEventListener('loadedmetadata', resumeOnce);
        };
        media.addEventListener('loadedmetadata', resumeOnce);
      }
      if (autoStart) {
        var pr = media.play();
        if (pr && pr.catch) { pr.catch(function () { offerTapToPlay(); }); }
      }
    });

    // Browsers may block sound that starts without a tap: show one big button.
    var offerTapToPlay = function () {
      var host = playerEl.querySelector('.nba-player-frame') || playerEl.querySelector('.nba-audio');
      if (!host || host.querySelector('.nba-tapplay')) { return; }
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'nba-tapplay';
      b.innerHTML = '<span aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg></span>';
      b.appendChild(document.createTextNode(t('tapToPlay')));
      b.addEventListener('click', function () { b.remove(); var p2 = media.play(); if (p2 && p2.catch) { p2.catch(function () {}); } });
      media.addEventListener('play', function () { b.remove(); }, { once: true });
      host.appendChild(b);
    };

    if (player.trackable) {
      tracker = createTracker(media, lessonId, function (result) {
        if (result && result.completed) { markCompleted(); }
      });
    }

    /*
     * Our own video controls, drawn inside the video frame like a video
     * app: play, back and forward 10 seconds, the position bar, time, speed,
     * captions and full screen. Full screen takes the whole frame, so the
     * logo, the name watermark and the up-next countdown stay on screen.
     */
    var vframe = playerEl.querySelector('.nba-player-frame');
    if (vframe && media.tagName === 'VIDEO') { buildControls(vframe, media, attachOnce); }
    var abox = playerEl.querySelector('.nba-audio');
    if (abox && media.tagName === 'AUDIO') { buildPrompter(abox, media, attachOnce, player.tracks || []); }

    /* Moving watermark. */
    var mark = playerEl.querySelector('.nba-watermark');
    if (mark) {
      var move = function () {
        mark.style.left = (6 + Math.random() * 58) + '%';
        mark.style.top = (8 + Math.random() * 72) + '%';
      };
      move();
      setInterval(move, 8000);
    }
  }

  /*
   * Audio lessons (Yoga Nidra, guided practice): calm controls and, when the
   * audio has a transcript, the words appear line by line as the voice
   * speaks, like a teleprompter. The text can be hidden for eyes-closed
   * listening, and the screen stays awake while the text is shown.
   */
  function buildPrompter(box, audio, attachOnce, tracks) {
    var ico = {
      play: '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
      pause: '<path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/>',
      back: '<path d="M11.5 5.5A7 7 0 1 1 5 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M11.5 2.5v6l-4-3z" fill="currentColor"/>',
      fwd: '<path d="M12.5 5.5A7 7 0 1 0 19 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12.5 2.5v6l4-3z" fill="currentColor"/>',
      text: '<path d="M5 7h14M5 12h14M5 17h9" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
      full: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
      exit: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
    };
    var svg = function (k) { return '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">' + ico[k] + '</svg>'; };
    var fmt = function (s) { s = Math.max(0, Math.floor(s || 0)); var m = Math.floor(s / 60); return m + ':' + ('0' + (s % 60)).slice(-2); };
    var hasText = tracks.length > 0;
    var intro = box.querySelector('.nba-lead');
    audio.removeAttribute('controls');
    box.classList.add('nba-ap');
    box.innerHTML = '';
    box.appendChild(audio);

    var stage = document.createElement('div');
    stage.className = 'nba-ap-stage';
    stage.innerHTML = '<p class="nba-ap-hint"></p><div class="nba-ap-lines" aria-live="off"></div>';
    stage.querySelector('.nba-ap-hint').textContent = intro ? intro.textContent : '';
    var lines = stage.querySelector('.nba-ap-lines');
    box.appendChild(stage);

    var ctr = document.createElement('div');
    ctr.className = 'nba-ap-ctr';
    ctr.innerHTML =
      '<div class="nba-ap-bar" role="slider" tabindex="0" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0"><i class="nba-ap-buf"></i><i class="nba-ap-fill"></i><b class="nba-ap-knob"></b></div>' +
      '<div class="nba-ap-times"><span class="nba-ap-cur">0:00</span><span class="nba-ap-dur">0:00</span></div>' +
      '<div class="nba-ap-row">' +
      (hasText ? '<button type="button" class="nba-ap-btn nba-ap-text" aria-pressed="true">' + svg('text') + '</button>' : '<span class="nba-ap-btn" aria-hidden="true"></span>') +
      '<button type="button" class="nba-ap-btn nba-ap-back">' + svg('back') + '<small>15</small></button>' +
      '<button type="button" class="nba-ap-play">' + svg('play') + '</button>' +
      '<button type="button" class="nba-ap-btn nba-ap-fwd">' + svg('fwd') + '<small>15</small></button>' +
      '<button type="button" class="nba-ap-btn nba-ap-full">' + svg('full') + '</button>' +
      '</div>';
    box.appendChild(ctr);
    var note = document.createElement('p');
    note.className = 'nba-ap-note';
    note.textContent = t('apLock');
    box.appendChild(note);

    var q = function (s) { return ctr.querySelector(s); };
    var playBtn = q('.nba-ap-play'), bar = q('.nba-ap-bar'), fill = q('.nba-ap-fill'), buf = q('.nba-ap-buf'), knob = q('.nba-ap-knob');
    var curEl = q('.nba-ap-cur'), durEl = q('.nba-ap-dur'), textBtn = q('.nba-ap-text'), fullBtn = q('.nba-ap-full');
    playBtn.setAttribute('aria-label', t('vPlay'));
    q('.nba-ap-back').setAttribute('aria-label', t('apBack'));
    q('.nba-ap-fwd').setAttribute('aria-label', t('apFwd'));
    fullBtn.setAttribute('aria-label', t('vFull'));
    bar.setAttribute('aria-label', t('vSeek'));
    if (textBtn) { textBtn.setAttribute('aria-label', t('apText')); }

    var toggle = function () {
      attachOnce().then(function () {
        if (audio.paused) { var p = audio.play(); if (p && p.catch) { p.catch(function () {}); } } else { audio.pause(); }
      });
    };
    var jump = function (d) { attachOnce().then(function () { audio.currentTime = Math.max(0, Math.min((audio.duration || 0) - 0.5, audio.currentTime + d)); }); };
    playBtn.addEventListener('click', toggle);
    q('.nba-ap-back').addEventListener('click', function () { jump(-15); });
    q('.nba-ap-fwd').addEventListener('click', function () { jump(15); });

    var paint = function () {
      var d = audio.duration || 0, c = audio.currentTime || 0, pct = d ? c / d * 100 : 0;
      fill.style.width = pct + '%';
      knob.style.left = pct + '%';
      curEl.textContent = fmt(c);
      durEl.textContent = fmt(d);
      bar.setAttribute('aria-valuemax', Math.floor(d));
      bar.setAttribute('aria-valuenow', Math.floor(c));
      bar.setAttribute('aria-valuetext', fmt(c) + ' / ' + fmt(d));
      if (d && audio.buffered.length) { buf.style.width = (audio.buffered.end(audio.buffered.length - 1) / d * 100) + '%'; }
    };
    var setPlaying = function () {
      var on = !audio.paused;
      playBtn.innerHTML = svg(on ? 'pause' : 'play');
      playBtn.setAttribute('aria-label', t(on ? 'vPause' : 'vPlay'));
      box.classList.toggle('is-playing', on);
      wake();
    };
    ['timeupdate', 'durationchange', 'progress', 'loadedmetadata'].forEach(function (ev) { audio.addEventListener(ev, paint); });
    ['play', 'pause', 'ended'].forEach(function (ev) { audio.addEventListener(ev, setPlaying); });

    var seekTo = function (e) {
      var r = bar.getBoundingClientRect();
      var x = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width));
      attachOnce().then(function () { if (audio.duration) { audio.currentTime = x * audio.duration; paint(); } });
    };
    bar.addEventListener('pointerdown', function (e) {
      bar.setPointerCapture(e.pointerId); seekTo(e);
      var mv = function (ev) { seekTo(ev); };
      bar.addEventListener('pointermove', mv);
      bar.addEventListener('pointerup', function () { bar.removeEventListener('pointermove', mv); }, { once: true });
    });
    bar.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); jump(-15); }
      if (e.key === 'ArrowRight') { e.preventDefault(); jump(15); }
    });

    /* Keep the screen awake while the words are on screen and the audio plays. */
    var lock = null, centre = null;
    var showText = true;
    var wake = function () {
      var want = hasText && showText && !audio.paused && document.visibilityState === 'visible';
      if (want && !lock && navigator.wakeLock) {
        navigator.wakeLock.request('screen').then(function (l) { lock = l; l.addEventListener('release', function () { lock = null; }); }).catch(function () {});
      } else if (!want && lock) { lock.release().catch(function () {}); lock = null; }
    };
    document.addEventListener('visibilitychange', wake);

    /* Full screen: the whole dark card, for listening lying down. */
    fullBtn.addEventListener('click', function () {
      if (document.fullscreenElement) { document.exitFullscreen(); return; }
      if (box.requestFullscreen) { box.requestFullscreen().catch(function () { box.classList.toggle('is-fill'); }); } else { box.classList.toggle('is-fill'); }
    });
    var onFs = function () {
      var on = document.fullscreenElement === box || box.classList.contains('is-fill');
      fullBtn.innerHTML = svg(on ? 'exit' : 'full');
      fullBtn.setAttribute('aria-label', t(on ? 'vExitFull' : 'vFull'));
      box.classList.toggle('is-fs', on);
      setTimeout(function () { if (centre) { centre(false); } }, 60);
    };
    document.addEventListener('fullscreenchange', onFs);

    if (!hasText) { box.classList.add('no-text'); paint(); return; }

    /* The teleprompter. */
    var cues = [], items = [], active = -1, cache = {}, shownLang = '', userAt = 0;
    var parse = function (text) {
      var out = [];
      var toSec = function (s) { var p = s.trim().replace(',', '.').split(':').map(parseFloat); return p.length === 3 ? p[0] * 3600 + p[1] * 60 + p[2] : p[0] * 60 + p[1]; };
      text.replace(/\r/g, '').split(/\n{2,}/).forEach(function (block) {
        var ls = block.split('\n'), i = 0;
        while (i < ls.length && ls[i].indexOf('-->') === -1) { i++; }
        if (i >= ls.length) { return; }
        var m = ls[i].match(/([\d:.,]+)\s+-->\s+([\d:.,]+)/);
        var body = ls.slice(i + 1).join(' ').replace(/<[^>]+>/g, '').trim();
        if (m && body) { out.push({ s: toSec(m[1]), e: toSec(m[2]), x: body }); }
      });
      return out;
    };
    var load = function (lang) {
      var tr = tracks.filter(function (x) { return x.lang === lang; })[0] || tracks[0];
      if (!cache[tr.lang]) {
        cache[tr.lang] = fetch(tr.src, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); }).then(parse);
        cache[tr.lang].catch(function () { delete cache[tr.lang]; });
      }
      return cache[tr.lang];
    };
    centre = function (smooth) {
      var li = items[Math.max(0, active)];
      if (!li || Date.now() - userAt < 4000) { return; }
      lines.scrollTo({ top: li.offsetTop - lines.clientHeight / 2 + li.offsetHeight / 2, behavior: smooth ? 'smooth' : 'auto' });
    };
    var mark = function () {
      var c = audio.currentTime || 0, lo = 0, hi = cues.length - 1, f = -1;
      while (lo <= hi) { var mid = (lo + hi) >> 1; if (cues[mid].s <= c + 0.15) { f = mid; lo = mid + 1; } else { hi = mid - 1; } }
      if (f === active) { return; }
      if (active >= 0 && items[active]) { items[active].classList.remove('is-now'); }
      active = f;
      items.forEach(function (li, i) { li.classList.toggle('is-past', i < f); });
      if (f >= 0) { items[f].classList.add('is-now'); centre(true); }
    };
    var render = function (lang) {
      if (lang === shownLang) { return; }
      shownLang = lang;
      load(lang).then(function (all) {
        if (shownLang !== lang) { return; }
        cues = all; items = []; active = -1;
        lines.innerHTML = '';
        var top = document.createElement('div'); top.className = 'nba-ap-pad'; lines.appendChild(top);
        all.forEach(function (cue) {
          var p = document.createElement('p');
          p.className = 'nba-ap-line';
          p.textContent = cue.x;
          p.addEventListener('click', function () { attachOnce().then(function () { audio.currentTime = cue.s + 0.01; if (audio.paused) { toggle(); } }); });
          lines.appendChild(p);
          items.push(p);
        });
        var end = document.createElement('div'); end.className = 'nba-ap-pad'; lines.appendChild(end);
        lines.lang = lang;
        box.classList.add('has-lines');
        mark();
        centre(false);
      }).catch(function () { box.classList.add('no-text'); });
    };
    audio.addEventListener('timeupdate', mark);
    audio.addEventListener('seeked', function () { userAt = 0; mark(); centre(true); });
    ['wheel', 'touchmove'].forEach(function (ev) { lines.addEventListener(ev, function () { userAt = Date.now(); }, { passive: true }); });

    var sel = page.querySelector('[data-text-lang]');
    var pick = function () {
      if (sel) { return sel.value; }
      var ui = (document.documentElement.lang || '').slice(0, 2);
      return tracks.some(function (x) { return x.lang === ui; }) ? ui : tracks[0].lang;
    };
    if (sel) { sel.addEventListener('change', function () { render(sel.value); }); }
    render(pick());

    textBtn.addEventListener('click', function () {
      showText = !showText;
      textBtn.setAttribute('aria-pressed', showText ? 'true' : 'false');
      box.classList.toggle('text-off', !showText);
      wake();
      if (showText) { setTimeout(function () { userAt = 0; centre(false); }, 30); }
    });
    paint();
  }

  function buildControls(frame, video, attachOnce) {
    var ico = {
      play: '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
      pause: '<path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/>',
      back: '<path d="M11.5 5.5A7 7 0 1 1 5 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M11.5 2.5v6l-4-3z" fill="currentColor"/>',
      fwd: '<path d="M12.5 5.5A7 7 0 1 0 19 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12.5 2.5v6l4-3z" fill="currentColor"/>',
      cc: '<rect x="3" y="5.5" width="18" height="13" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10.5 10.2a2.2 2.2 0 1 0 0 3.6M16.5 10.2a2.2 2.2 0 1 0 0 3.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
      full: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
      exit: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
    };
    var svg = function (name, size) { return '<svg viewBox="0 0 24 24" width="' + (size || 24) + '" height="' + (size || 24) + '" aria-hidden="true">' + ico[name] + '</svg>'; };
    var btn = function (cls, label, inner) { return '<button type="button" class="nba-vc-btn ' + cls + '" aria-label="' + label + '" title="' + label + '">' + inner + '</button>'; };
    var hasTracks = video.textTracks && video.textTracks.length > 0;
    var ui = document.createElement('div');
    ui.className = 'nba-vc';
    ui.innerHTML =
      '<div class="nba-vc-top">' + (cfg.logo ? '<img class="nba-vc-logo" src="' + cfg.logo + '" alt="Nirog Bhumi" width="113" height="26">' : '') + '<span class="nba-vc-title"></span></div>' +
      '<button type="button" class="nba-vc-big" aria-label="' + t('vPlay') + '">' + svg('play', 34) + '</button>' +
      '<span class="nba-vc-spin" aria-hidden="true"></span>' +
      '<div class="nba-vc-bottom">' +
        '<div class="nba-vc-bar" role="slider" tabindex="0" aria-label="' + t('vSeek') + '" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0"><div class="nba-vc-track"><i class="nba-vc-buf"></i><i class="nba-vc-done"></i><b class="nba-vc-knob"></b></div></div>' +
        '<div class="nba-vc-row">' +
          btn('nba-vc-play', t('vPlay'), svg('play')) +
          btn('nba-vc-back', t('vBack'), svg('back') + '<small>10</small>') +
          btn('nba-vc-fwd', t('vFwd'), svg('fwd') + '<small>10</small>') +
          '<span class="nba-vc-time">0:00 / 0:00</span><span class="nba-vc-gap"></span>' +
          btn('nba-vc-speed', t('vSpeed'), '<span>1×</span>') +
          (hasTracks ? btn('nba-vc-cc', t('vCc'), svg('cc')) : '') +
          btn('nba-vc-full', t('vFull'), svg('full')) +
        '</div>' +
      '</div>';
    ui.querySelector('.nba-vc-title').textContent = (player && player.title) || '';
    video.removeAttribute('controls');
    frame.classList.add('has-vc');
    frame.appendChild(ui);

    var q = function (s) { return ui.querySelector(s); };
    var playBtn = q('.nba-vc-play'), big = q('.nba-vc-big'), bar = q('.nba-vc-bar'), done = q('.nba-vc-done'), buf = q('.nba-vc-buf'), knob = q('.nba-vc-knob');
    var timeEl = q('.nba-vc-time'), speedBtn = q('.nba-vc-speed'), ccBtn = q('.nba-vc-cc'), fullBtn = q('.nba-vc-full');
    var fmt = function (s) {
      s = Math.max(0, Math.floor(s || 0));
      var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
      return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (sec < 10 ? '0' : '') + sec;
    };
    var play = function () { attachOnce(); var pr = video.play(); if (pr && pr.catch) { pr.catch(function () {}); } };
    var toggle = function () { if (video.paused || video.ended) { play(); } else { video.pause(); } };
    var seekBy = function (d) { if (video.duration) { video.currentTime = Math.min(video.duration - 0.2, Math.max(0, video.currentTime + d)); } poke(); };

    // The controls fade away while the video plays and come back on a touch.
    var hideTimer = null;
    var poke = function () {
      frame.classList.add('vc-show');
      clearTimeout(hideTimer);
      if (!video.paused) { hideTimer = setTimeout(function () { if (!bar.classList.contains('is-drag')) { frame.classList.remove('vc-show'); } }, 3000); }
    };
    frame.classList.add('vc-show', 'is-paused');

    var paint = function () {
      var d = video.duration || 0, c = video.currentTime || 0;
      var pct = d ? (c / d) * 100 : 0;
      done.style.width = pct + '%';
      knob.style.left = pct + '%';
      timeEl.textContent = fmt(c) + ' / ' + fmt(d);
      bar.setAttribute('aria-valuemax', String(Math.round(d)));
      bar.setAttribute('aria-valuenow', String(Math.round(c)));
      bar.setAttribute('aria-valuetext', fmt(c));
      if (d && video.buffered && video.buffered.length) { buf.style.width = (video.buffered.end(video.buffered.length - 1) / d) * 100 + '%'; }
    };
    var setPlaying = function () {
      var paused = video.paused || video.ended;
      frame.classList.toggle('is-paused', paused);
      playBtn.innerHTML = svg(paused ? 'play' : 'pause');
      playBtn.setAttribute('aria-label', paused ? t('vPlay') : t('vPause'));
      playBtn.title = playBtn.getAttribute('aria-label');
      poke();
    };
    ['timeupdate', 'durationchange', 'loadedmetadata', 'progress', 'seeked'].forEach(function (e) { video.addEventListener(e, paint); });
    ['play', 'pause', 'ended'].forEach(function (e) { video.addEventListener(e, setPlaying); });
    video.addEventListener('waiting', function () { frame.classList.add('is-wait'); });
    ['playing', 'canplay', 'pause'].forEach(function (e) { video.addEventListener(e, function () { frame.classList.remove('is-wait'); }); });

    playBtn.addEventListener('click', toggle);
    big.addEventListener('click', toggle);
    q('.nba-vc-back').addEventListener('click', function () { seekBy(-10); });
    q('.nba-vc-fwd').addEventListener('click', function () { seekBy(10); });

    // A tap on the picture shows the controls; a tap while they show plays or pauses.
    video.addEventListener('click', function () {
      if (!frame.classList.contains('vc-show') && !video.paused) { poke(); return; }
      toggle();
    });
    frame.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse') { poke(); } });
    frame.addEventListener('mouseleave', function () { if (!video.paused) { frame.classList.remove('vc-show'); } });
    ui.addEventListener('focusin', poke);

    // Position bar: drag or tap anywhere on it; arrow keys move 5 seconds.
    var fromX = function (x) { var r = bar.getBoundingClientRect(); return Math.min(1, Math.max(0, (x - r.left) / r.width)); };
    var dragTo = function (x) {
      if (!video.duration) { return; }
      var f = fromX(x);
      done.style.width = knob.style.left = f * 100 + '%';
      timeEl.textContent = fmt(f * video.duration) + ' / ' + fmt(video.duration);
      return f;
    };
    bar.addEventListener('pointerdown', function (e) {
      attachOnce();
      if (!video.duration) { return; }
      e.preventDefault();
      bar.classList.add('is-drag');
      try { bar.setPointerCapture(e.pointerId); } catch (err) { /* old browser */ }
      dragTo(e.clientX);
      poke();
    });
    bar.addEventListener('pointermove', function (e) { if (bar.classList.contains('is-drag')) { dragTo(e.clientX); } });
    var endDrag = function (e) {
      if (!bar.classList.contains('is-drag')) { return; }
      bar.classList.remove('is-drag');
      var f = dragTo(e.clientX);
      if (f !== undefined) { video.currentTime = Math.min(video.duration - 0.2, f * video.duration); }
      poke();
    };
    bar.addEventListener('pointerup', endDrag);
    bar.addEventListener('pointercancel', endDrag);
    bar.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') { e.preventDefault(); seekBy(-5); }
      if (e.key === 'ArrowRight' || e.key === 'ArrowUp') { e.preventDefault(); seekBy(5); }
      if (e.key === 'Home') { e.preventDefault(); video.currentTime = 0; }
    });

    // Speed: each tap moves to the next speed.
    var speeds = [1, 1.25, 1.5, 2, 0.75];
    speedBtn.addEventListener('click', function () {
      var i = speeds.indexOf(video.playbackRate);
      video.playbackRate = speeds[(i + 1) % speeds.length];
      speedBtn.firstChild.textContent = String(video.playbackRate).replace(/^0\./, '0.') + '×';
      speedBtn.classList.toggle('is-on', video.playbackRate !== 1);
      poke();
    });

    // Captions start off. The CC button shows them in the language chosen
    // under "Read in", drawn by us so they look the same in every browser,
    // in full screen too, and move up while the controls show.
    var tracks = function () { return Array.prototype.slice.call(video.textTracks || []); };
    var capOn = false;
    var capBox = null;
    var capTrack = null;
    var drawCap = function () {
      if (!capBox) { return; }
      var cues = capTrack && capTrack.activeCues ? Array.prototype.slice.call(capTrack.activeCues) : [];
      var text = cues.map(function (c) { return (c.text || '').replace(/<[^>]+>/g, ''); }).join('\n');
      capBox.textContent = text;
      capBox.hidden = !text;
    };
    var useCaptions = function () {
      var sel = page.querySelector('[data-text-lang]');
      var lang = sel ? sel.value : '';
      var list = tracks();
      var pick = list.filter(function (tr) { return tr.language === lang; })[0] || list[0] || null;
      list.forEach(function (tr) {
        tr.removeEventListener('cuechange', drawCap);
        tr.mode = capOn && tr === pick ? 'hidden' : 'disabled';
      });
      capTrack = capOn ? pick : null;
      if (capTrack) { capTrack.addEventListener('cuechange', drawCap); }
      if (ccBtn) { ccBtn.classList.toggle('is-on', capOn); ccBtn.setAttribute('aria-pressed', capOn ? 'true' : 'false'); }
      drawCap();
    };
    if (ccBtn) {
      capBox = document.createElement('div');
      capBox.className = 'nba-vc-cap';
      capBox.hidden = true;
      capBox.setAttribute('aria-live', 'off');
      ui.insertBefore(capBox, ui.firstChild);
      ccBtn.addEventListener('click', function () { capOn = !capOn; useCaptions(); poke(); });
      var langSel = page.querySelector('[data-text-lang]');
      if (langSel) { langSel.addEventListener('change', function () { if (capOn) { useCaptions(); } }); }
      useCaptions();
    }

    // Full screen: the whole frame (video, our controls, logo, name and the
    // countdown). iPhones cannot put a frame in full screen, so there the
    // frame fills the screen instead.
    var realFs = !!(frame.requestFullscreen || frame.webkitRequestFullscreen);
    var isFull = function () { return !!(document.fullscreenElement || document.webkitFullscreenElement) || frame.classList.contains('is-fill'); };
    var paintFull = function () {
      var f = isFull();
      fullBtn.innerHTML = svg(f ? 'exit' : 'full');
      fullBtn.setAttribute('aria-label', f ? t('vExitFull') : t('vFull'));
      fullBtn.title = fullBtn.getAttribute('aria-label');
      frame.classList.toggle('is-fs', f);
    };
    var fill = function (on) {
      frame.classList.toggle('is-fill', on);
      document.documentElement.classList.toggle('nba-noscroll', on);
      paintFull();
    };
    // The phone's Back button closes the filled screen rather than the lesson.
    var openFill = function () { try { history.pushState({ nbaFill: 1 }, ''); } catch (err) { /* ignore */ } fill(true); };
    var closeFill = function () { if (history.state && history.state.nbaFill) { history.back(); } else { fill(false); } };
    window.addEventListener('popstate', function () { if (frame.classList.contains('is-fill')) { fill(false); } });
    fullBtn.addEventListener('click', function () {
      if (isFull()) {
        if (frame.classList.contains('is-fill')) { closeFill(); return; }
        (document.exitFullscreen || document.webkitExitFullscreen).call(document);
        return;
      }
      if (realFs) {
        var r = (frame.requestFullscreen || frame.webkitRequestFullscreen).call(frame);
        if (r && r.catch) { r.catch(function () { openFill(); }); }
      } else {
        openFill();
      }
      poke();
    });
    document.addEventListener('fullscreenchange', paintFull);
    document.addEventListener('webkitfullscreenchange', paintFull);
    video.addEventListener('dblclick', function () { fullBtn.click(); });

    // Keyboard, when the video or its controls have focus.
    frame.addEventListener('keydown', function (e) {
      if (e.target === bar || e.altKey || e.ctrlKey || e.metaKey) { return; }
      var k = e.key.toLowerCase();
      if (k === ' ' || k === 'k') { if (e.target.tagName === 'BUTTON' && k === ' ') { return; } e.preventDefault(); toggle(); }
      else if (k === 'arrowleft' || k === 'j') { e.preventDefault(); seekBy(-10); }
      else if (k === 'arrowright' || k === 'l') { e.preventDefault(); seekBy(10); }
      else if (k === 'f') { e.preventDefault(); fullBtn.click(); }
      else if (k === 'c' && ccBtn) { e.preventDefault(); ccBtn.click(); }
      else if (k === 'escape' && frame.classList.contains('is-fill')) { closeFill(); }
    });
    video.setAttribute('tabindex', '0');
    paint();
    setPlaying();
  }

  /*
   * Watch tracking: collects the ranges actually played (not skipped) and
   * reports them every 30 seconds, on pause, at the end, and when the page
   * is hidden. The server decides when a lesson counts as watched.
   */
  function createTracker(media, lessonId, onResult) {
    var stream = randomId();
    var claimed = false;
    var ranges = [];
    var current = null;
    var lastTime = 0;
    var stopped = false;

    media.addEventListener('play', function () {
      if (stopped) { media.pause(); return; }
      if (!claimed) { claimed = true; api('stream/claim', { stream: stream }); }
      lastTime = media.currentTime;
      current = [media.currentTime, media.currentTime];
    });

    media.addEventListener('timeupdate', function () {
      if (media.paused || media.seeking || !current) { return; }
      var now = media.currentTime;
      var step = now - lastTime;
      if (step > 0 && step < 3) {
        current[1] = now;
      } else {
        closeRange();
        current = [now, now];
      }
      lastTime = now;
    });

    media.addEventListener('seeking', function () { closeRange(); });
    media.addEventListener('seeked', function () {
      lastTime = media.currentTime;
      if (!media.paused) { current = [media.currentTime, media.currentTime]; }
    });
    media.addEventListener('pause', function () { closeRange(); flush(); });
    media.addEventListener('ended', function () { closeRange(); flush(); });
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'hidden') { closeRange(); flush(true); if (!media.paused) { current = [media.currentTime, media.currentTime]; } }
    });
    setInterval(function () {
      if (!media.paused) { closeRange(); current = [media.currentTime, media.currentTime]; flush(); }
    }, 30000);

    function closeRange() {
      if (current && current[1] - current[0] >= 0.5) { ranges.push([current[0], current[1]]); }
      current = null;
    }

    function flush(keepalive) {
      if (stopped) { return Promise.resolve(); }
      var payload = {
        position: media.currentTime || 0,
        duration: isFinite(media.duration) ? media.duration : 0,
        ranges: ranges.splice(0, ranges.length),
        stream: stream
      };
      if (!payload.ranges.length && !keepalive && payload.position === 0) { return Promise.resolve(); }
      return api('lessons/' + lessonId + '/progress', payload, { keepalive: !!keepalive }).then(function (r) {
        if (r.status === 409) {
          stopped = true;
          media.pause();
          setStatus(t('stopped'), true);
          return;
        }
        if (r.status === 403) { setStatus(t('expired'), true); return; }
        if (!r.ok) { ranges = payload.ranges.concat(ranges); return; }
        onResult(r.data);
      }).catch(function () {
        ranges = payload.ranges.concat(ranges); // Try again on the next report.
      });
    }

    return { flush: function () { closeRange(); return flush(); } };
  }
})();
