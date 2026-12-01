/*
 * Nirog Bhumi Courses — study panel under a lesson.
 *
 * Transcript that follows the video (search, tap a line to jump there),
 * captions, a choice of spoken language, notes pinned to moments in the
 * video, and feedback with a question for the team.
 *
 * Loaded by academy.js only on lesson pages. Talks to the video through
 * window.NBAPlayer, so it works the same for protected and YouTube videos.
 */
(function () {
  'use strict';

  window.NBAStudyLoaded = true;
  var cfg = window.NBA || { i18n: {} };
  var t = function (key) { return (cfg.i18n && cfg.i18n[key]) || key; };
  var root = document.querySelector('.nba-study');
  if (!root) { return; }
  var conf = JSON.parse(root.dataset.study || '{}');
  var P = window.NBAPlayer || { on: function () {}, time: function () { return 0; }, seek: function () {} };
  var playerEl = document.querySelector('.nba-player');

  function api(path, body) {
    return fetch(cfg.rest + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
      body: JSON.stringify(body || {})
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
    });
  }
  function read(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
  function store(key, value) { try { localStorage.setItem(key, value); } catch (e) { /* private mode */ } }
  function fmt(sec) {
    sec = Math.max(0, Math.floor(sec || 0));
    var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (s < 10 ? '0' : '') + s;
  }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }
  function saveFile(name, text) {
    var blob = new Blob(['﻿' + text], { type: 'text/plain;charset=utf-8' });
    var a = el('a');
    a.href = URL.createObjectURL(blob);
    a.download = name.replace(/[\\/:*?"<>|]+/g, '').slice(0, 80) + '.txt';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
  }
  var idle = window.requestIdleCallback || function (fn) { return setTimeout(fn, 200); };

  /* ---------------------------------------------------------------- tabs */

  var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
  var onShow = {};
  function select(key, focus) {
    tabs.forEach(function (tab) {
      var on = tab.dataset.tab === key;
      tab.setAttribute('aria-selected', on ? 'true' : 'false');
      tab.tabIndex = on ? 0 : -1;
      var panel = document.getElementById(tab.getAttribute('aria-controls'));
      if (panel) { panel.hidden = !on; }
      if (on && focus) { tab.focus(); }
    });
    store('nba-study-tab', key);
    if (onShow[key]) { onShow[key](); }
  }
  root.querySelector('.nba-study-tabs').addEventListener('click', function (e) {
    var tab = e.target.closest('[role="tab"]');
    if (tab) { select(tab.dataset.tab); }
  });
  root.querySelector('.nba-study-tabs').addEventListener('keydown', function (e) {
    var i = tabs.indexOf(document.activeElement);
    if (i < 0) { return; }
    var to = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? tabs.length - 1 : null;
    if (to === null) { return; }
    e.preventDefault();
    select(tabs[(to + tabs.length) % tabs.length].dataset.tab, true);
  });
  var hasTab = function (key) { return tabs.some(function (tab) { return tab.dataset.tab === key; }); };

  /* ---------------------------------------------------------------- captions files */

  var tracks = conf.tracks || [];
  var cache = {};
  function parseVTT(text) {
    var cues = [];
    var toSec = function (s) {
      var p = s.trim().replace(',', '.').split(':').map(parseFloat);
      return p.length === 3 ? p[0] * 3600 + p[1] * 60 + p[2] : p[0] * 60 + p[1];
    };
    text.replace(/\r/g, '').split(/\n{2,}/).forEach(function (block) {
      var lines = block.split('\n');
      var i = 0;
      while (i < lines.length && lines[i].indexOf('-->') === -1) { i++; }
      if (i >= lines.length) { return; }
      var m = lines[i].match(/([\d:.,]+)\s+-->\s+([\d:.,]+)/);
      var body = lines.slice(i + 1).join(' ').replace(/<[^>]+>/g, '').trim();
      if (m && body) { cues.push({ s: toSec(m[1]), e: toSec(m[2]), x: body }); }
    });
    return cues;
  }
  function cues(lang) {
    var track = tracks.filter(function (tr) { return tr.lang === lang; })[0];
    if (!track) { return Promise.reject(new Error('no track')); }
    if (!cache[lang]) {
      cache[lang] = fetch(track.src, { credentials: 'same-origin' }).then(function (r) {
        if (!r.ok) { throw new Error('HTTP ' + r.status); }
        return r.text();
      }).then(parseVTT).catch(function (err) { delete cache[lang]; throw err; });
    }
    return cache[lang];
  }
  function cueAt(list, time) {
    var lo = 0, hi = list.length - 1, found = -1;
    while (lo <= hi) {
      var mid = (lo + hi) >> 1;
      if (list[mid].s <= time) { found = mid; lo = mid + 1; } else { hi = mid - 1; }
    }
    return found;
  }

  var langs = tracks.map(function (tr) { return tr.lang; });
  var textLang = read('nba-text-lang');
  if (langs.indexOf(textLang) === -1) { textLang = conf.ui === 'hi' && langs.indexOf('hi') !== -1 ? 'hi' : langs[0]; }
  var textSelect = playerEl ? playerEl.querySelector('[data-text-lang]') : null;
  if (textSelect && textLang) { textSelect.value = textLang; }

  /* ---------------------------------------------------------------- transcript */

  var tsPanel = root.querySelector('.nba-transcript');
  var tsList = tsPanel ? tsPanel.querySelector('.nba-ts-list') : null;
  var tsSearch = tsPanel ? tsPanel.querySelector('.nba-ts-search') : null;
  var tsFollow = tsPanel ? tsPanel.querySelector('.nba-ts-follow input') : null;
  var tsCues = [], tsItems = [], tsActive = -1, tsShownLang = '', userScrolled = 0;

  function renderTranscript(lang) {
    if (!tsList || (tsShownLang === lang && tsCues.length)) { return; }
    tsShownLang = lang;
    cues(lang).then(function (all) {
      if (tsShownLang !== lang) { return; }
      // Captions come in short pieces; the transcript reads better in whole
      // sentences, so pieces are joined until a full stop.
      var list = [];
      all.forEach(function (c) {
        var last = list[list.length - 1];
        if (last && !/[.!?।॥…"”]$/.test(last.x) && c.s - last.e < 1.5 && last.x.length + c.x.length < 240) {
          last.x += ' ' + c.x; last.e = c.e;
        } else { list.push({ s: c.s, e: c.e, x: c.x }); }
      });
      tsCues = list;
      tsItems = [];
      tsActive = -1;
      var frag = document.createDocumentFragment();
      list.forEach(function (cue, i) {
        var li = el('li');
        var b = el('button', 'nba-ts-cue');
        b.type = 'button';
        b.dataset.i = i;
        b.setAttribute('aria-label', t('jumpTo').replace('%s', fmt(cue.s)) + ': ' + cue.x);
        if (conf.timed) { b.appendChild(el('span', 'nba-ts-time', fmt(cue.s))); }
        b.appendChild(el('span', 'nba-ts-text', cue.x));
        li.appendChild(b);
        frag.appendChild(li);
        tsItems.push(li);
      });
      tsList.innerHTML = '';
      tsList.lang = lang;
      tsList.appendChild(frag);
      if (tsSearch && tsSearch.value) { search(); }
      highlight(P.time());
    }).catch(function () {
      tsList.innerHTML = '';
      tsList.appendChild(el('li', 'nba-muted', t('tsError')));
      tsShownLang = '';
    });
  }
  function highlight(time) {
    if (!tsCues.length) { return; }
    var i = cueAt(tsCues, time + 0.2);
    if (i === tsActive) { return; }
    if (tsItems[tsActive]) { tsItems[tsActive].classList.remove('is-on'); }
    tsActive = i;
    var li = tsItems[i];
    if (!li) { return; }
    li.classList.add('is-on');
    // Scroll the transcript box (never the page) unless the reader is scrolling it.
    if (tsFollow && tsFollow.checked && !tsPanel.hidden && Date.now() - userScrolled > 4000 && !(tsSearch && tsSearch.value)) {
      tsList.scrollTo({ top: li.offsetTop - tsList.clientHeight / 2 + li.offsetHeight / 2, behavior: 'smooth' });
    }
  }
  function search() {
    var q = tsSearch.value.trim().toLowerCase();
    var count = 0;
    tsItems.forEach(function (li, i) {
      var text = li.querySelector('.nba-ts-text');
      var raw = tsCues[i].x;
      var at = q ? raw.toLowerCase().indexOf(q) : -1;
      li.hidden = !!q && at === -1;
      if (at === -1) { text.textContent = raw; return; }
      count++;
      text.textContent = '';
      text.appendChild(document.createTextNode(raw.slice(0, at)));
      text.appendChild(el('mark', '', raw.slice(at, at + q.length)));
      text.appendChild(document.createTextNode(raw.slice(at + q.length)));
    });
    var note = tsPanel.querySelector('.nba-ts-count');
    if (!note) { note = el('p', 'nba-ts-count nba-meta'); note.setAttribute('role', 'status'); tsList.parentNode.insertBefore(note, tsList); }
    note.textContent = q ? (count === 1 ? t('tsMatch1') : count ? t('tsMatches').replace('%d', count) : t('tsEmpty')) : '';
  }
  if (tsList) {
    onShow.transcript = function () { renderTranscript(textLang); };
    tsList.addEventListener('click', function (e) {
      var b = e.target.closest('.nba-ts-cue');
      if (b && tsCues[b.dataset.i]) { P.seek(tsCues[b.dataset.i].s); }
    });
    ['wheel', 'touchmove'].forEach(function (type) {
      tsList.addEventListener(type, function () { userScrolled = Date.now(); }, { passive: true });
    });
    if (tsSearch) {
      var st = null;
      tsSearch.addEventListener('input', function () { clearTimeout(st); st = setTimeout(search, 150); });
    }
    P.on('time', highlight);
  }

  /* ---------------------------------------------------------------- captions on the video */

  var ccBtn = playerEl ? playerEl.querySelector('[data-cc]') : null;
  var ccOn = read('nba-cc') === '1';
  var ccBox = null, ccCues = [], ccIndex = -2;
  function nativeTracks() { return P.media && P.media.textTracks ? Array.prototype.slice.call(P.media.textTracks) : []; }
  function applyCaptions() {
    if (ccBtn) {
      ccBtn.setAttribute('aria-pressed', ccOn ? 'true' : 'false');
      ccBtn.title = ccOn ? t('ccOn') : t('ccOff');
    }
    var natives = nativeTracks();
    if (natives.length) {
      // Our own video: the browser draws the captions, full screen included.
      natives.forEach(function (tr) { tr.mode = ccOn && tr.language === textLang ? 'showing' : 'disabled'; });
      return;
    }
    // YouTube: our captions are drawn over the video.
    if (!P.frame) { return; }
    if (!ccBox) { ccBox = el('div', 'nba-cc'); ccBox.setAttribute('aria-hidden', 'true'); P.frame.appendChild(ccBox); }
    ccBox.hidden = true;
    ccCues = [];
    ccIndex = -2;
    if (ccOn && textLang) {
      cues(textLang).then(function (list) { ccCues = list; drawCaption(P.time()); }).catch(function () {});
    }
  }
  function drawCaption(time) {
    if (!ccBox || !ccCues.length) { return; }
    var i = cueAt(ccCues, time);
    var live = i >= 0 && time <= ccCues[i].e ? i : -1;
    if (live === ccIndex) { return; }
    ccIndex = live;
    ccBox.textContent = live >= 0 ? ccCues[live].x : '';
    ccBox.hidden = live < 0;
  }
  if (ccBtn) {
    ccBtn.addEventListener('click', function () { ccOn = !ccOn; store('nba-cc', ccOn ? '1' : '0'); applyCaptions(); });
    P.on('time', drawCaption);
    applyCaptions();
    if (P.media) { P.media.addEventListener('loadedmetadata', applyCaptions); }
  }
  if (textSelect) {
    textSelect.addEventListener('change', function () {
      textLang = textSelect.value;
      store('nba-text-lang', textLang);
      tsCues = [];
      if (tsPanel && !tsPanel.hidden) { renderTranscript(textLang); } else { tsShownLang = ''; }
      applyCaptions();
    });
  }

  /* ---------------------------------------------------------------- spoken language */

  var audioSelect = playerEl ? playerEl.querySelector('[data-audio-lang]') : null;
  if (audioSelect) {
    var audioLangs = Array.prototype.map.call(audioSelect.options, function (o) { return o.value; });
    var audioLang = read('nba-audio-lang');
    if (audioLangs.indexOf(audioLang) === -1) { audioLang = conf.ui === 'hi' && audioLangs.indexOf('hi') !== -1 ? 'hi' : audioLangs[0]; }
    audioSelect.value = audioLang;
    var same = function (a, b) { return (a || '').toLowerCase().slice(0, 2) === b; };
    var applyAudio = function () {
      if (P.hls && P.hls.audioTracks && P.hls.audioTracks.length) {
        var idx = -1;
        P.hls.audioTracks.forEach(function (tr, i) { if (idx === -1 && same(tr.lang, audioLang)) { idx = i; } });
        if (idx !== -1 && P.hls.audioTrack !== idx) { P.hls.audioTrack = idx; }
        return;
      }
      // Safari plays the stream itself and lists the languages here.
      var list = P.media && P.media.audioTracks;
      if (list && list.length) {
        var match = Array.prototype.some.call(list, function (tr) { return same(tr.language, audioLang); });
        if (match) { Array.prototype.forEach.call(list, function (tr) { tr.enabled = same(tr.language, audioLang); }); }
      }
    };
    var watchHls = function (h) {
      if (!h || !window.Hls) { return; }
      h.on(window.Hls.Events.AUDIO_TRACKS_UPDATED, applyAudio);
      h.on(window.Hls.Events.MANIFEST_PARSED, applyAudio);
      applyAudio();
    };
    if (P.hls) { watchHls(P.hls); }
    P.on('hls', watchHls);
    if (P.media && P.media.audioTracks && P.media.audioTracks.addEventListener) { P.media.audioTracks.addEventListener('addtrack', applyAudio); }
    audioSelect.addEventListener('change', function () {
      audioLang = audioSelect.value;
      store('nba-audio-lang', audioLang);
      applyAudio();
    });
  }

  /* ---------------------------------------------------------------- notes */

  var notesPanel = root.querySelector('.nba-notes');
  var note = notesPanel.querySelector('.nba-note');
  var noteStatus = notesPanel.querySelector('.nba-note-status');
  var marks = (conf.marks || []).slice();
  var markList = notesPanel.querySelector('.nba-marks');
  var markForm = notesPanel.querySelector('.nba-mark-form');
  var markInput = markForm ? markForm.querySelector('input') : null;
  var markTime = markForm ? markForm.querySelector('.nba-mark-time') : null;
  var markAt = 0, saveTimer = null, saving = Promise.resolve();

  function save(withMarks) {
    clearTimeout(saveTimer);
    noteStatus.textContent = t('saving');
    var body = { body: note.value };
    if (withMarks) { body.marks = marks; }
    saving = saving.then(function () {
      return api('lessons/' + conf.lesson + '/note', body).then(function (r) {
        noteStatus.textContent = r.ok ? t('saved') : t('error');
      }).catch(function () { noteStatus.textContent = t('error'); });
    });
    return saving;
  }
  function renderMarks() {
    if (!markList) { return; }
    markList.innerHTML = '';
    if (!marks.length) { markList.appendChild(el('li', 'nba-marks-empty nba-meta', t('noMarks'))); return; }
    marks.forEach(function (m, i) {
      var li = el('li');
      var jump = el('button', 'nba-mark-jump', fmt(m.t));
      jump.type = 'button';
      jump.dataset.t = m.t;
      jump.setAttribute('aria-label', t('jumpTo').replace('%s', fmt(m.t)));
      var del = el('button', 'nba-mark-del', '×');
      del.type = 'button';
      del.dataset.i = i;
      del.setAttribute('aria-label', t('deleteNote'));
      li.appendChild(jump);
      li.appendChild(el('p', '', m.x));
      li.appendChild(del);
      markList.appendChild(li);
    });
  }
  note.addEventListener('input', function () {
    clearTimeout(saveTimer);
    noteStatus.textContent = t('saving');
    saveTimer = setTimeout(function () { save(false); }, 900);
  });
  if (markForm) {
    var syncTime = function (time) {
      if (markInput.value === '' && document.activeElement !== markInput) { markAt = Math.floor(time || 0); markTime.textContent = fmt(markAt); }
    };
    P.on('time', syncTime);
    // The moment is fixed when you start writing, so the video can keep playing.
    markInput.addEventListener('focus', function () { if (markInput.value === '') { markAt = Math.floor(P.time()); markTime.textContent = fmt(markAt); } });
    markForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var x = markInput.value.trim();
      if (!x) { markInput.focus(); return; }
      marks.push({ t: markAt, x: x });
      marks.sort(function (a, b) { return a.t - b.t; });
      markInput.value = '';
      renderMarks();
      save(true);
    });
    markList.addEventListener('click', function (e) {
      var jump = e.target.closest('.nba-mark-jump');
      if (jump) { P.seek(parseFloat(jump.dataset.t)); return; }
      var del = e.target.closest('.nba-mark-del');
      if (del) { marks.splice(parseInt(del.dataset.i, 10), 1); renderMarks(); save(true); }
    });
    renderMarks();
  }

  /* ---------------------------------------------------------------- downloads */

  root.addEventListener('click', function (e) {
    var b = e.target.closest('[data-download]');
    if (!b) { return; }
    var title = conf.title || document.title;
    if (b.dataset.download === 'notes') {
      var lines = [title, ''];
      marks.forEach(function (m) { lines.push('[' + fmt(m.t) + '] ' + m.x); });
      if (note.value.trim()) { lines.push('', note.value.trim()); }
      saveFile(title + ' - ' + t('notesFile'), lines.join('\r\n'));
    } else {
      cues(textLang).then(function (list) {
        var out = [title, ''];
        list.forEach(function (c) { out.push((conf.timed ? '[' + fmt(c.s) + '] ' : '') + c.x); });
        saveFile(title + ' - ' + t('transcriptFile') + ' (' + textLang + ')', out.join('\r\n'));
      }).catch(function () {});
    }
  });

  /* ---------------------------------------------------------------- feedback */

  var fb = root.querySelector('.nba-feedback');
  var fbStatus = fb.querySelector('.nba-fb-status');
  var fbButton = fb.querySelector('button[type="submit"]');
  fb.addEventListener('submit', function (e) {
    e.preventDefault();
    var val = function (name) { var c = fb.querySelector('[name="' + name + '"]:checked'); return c ? parseInt(c.value, 10) : 0; };
    var data = { rating: val('rating'), clear: val('clear'), improve: fb.improve.value, question: fb.question.value };
    if (!data.rating && !data.clear && !data.improve.trim() && !data.question.trim()) { fbStatus.textContent = t('pickRating'); return; }
    fbButton.disabled = true;
    fbStatus.textContent = t('saving');
    api('lessons/' + conf.lesson + '/feedback', data).then(function (r) {
      fbStatus.textContent = r.ok ? (data.question.trim() ? t('thanksQ') : t('thanks')) : ((r.data && r.data.message) || t('error'));
      if (r.ok) { root.classList.add('has-feedback'); if (prompt) { prompt.remove(); } }
    }).catch(function () { fbStatus.textContent = t('error'); }).then(function () { fbButton.disabled = false; });
  });

  // When the video ends, a gentle invitation to give feedback (once).
  var prompt = null;
  var given = !!fb.querySelector('[name="rating"]:checked');
  P.on('ended', function () {
    if (given || prompt || !playerEl) { return; }
    prompt = el('div', 'nba-fb-prompt');
    prompt.appendChild(el('p', '', t('askNow')));
    var go = el('button', 'nba-btn nba-btn-sm', t('askBtn'));
    go.type = 'button';
    go.addEventListener('click', function () {
      select('ask');
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      var first = fb.querySelector('input');
      if (first) { setTimeout(function () { first.focus({ preventScroll: true }); }, 400); }
      prompt.remove();
    });
    prompt.appendChild(go);
    playerEl.appendChild(prompt);
  });

  /* ---------------------------------------------------------------- start */

  var wanted = location.hash.indexOf('#study-') === 0 ? location.hash.slice(7) : read('nba-study-tab');
  if (wanted && hasTab(wanted)) { select(wanted); if (location.hash.indexOf('#study-') === 0) { idle(function () { root.scrollIntoView({ block: 'start' }); }); } }
  else if (tabs[0] && onShow[tabs[0].dataset.tab]) { onShow[tabs[0].dataset.tab](); }
})();
