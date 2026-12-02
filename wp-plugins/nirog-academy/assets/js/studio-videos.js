/*
 * Course Studio — Videos.
 *
 * Upload a video from the browser; the processing computer listens to it,
 * translates it, a person checks the translation here, and the computer
 * then makes the voice and the protected video. Also: captions for any
 * video, YouTube links, and folders uploaded by hand.
 */
(function () {
  'use strict';

  var K = window.NBAStudioKit;
  if (!K) { return; }
  var h = K.h, html = K.html, useState = K.useState, useEffect = K.useEffect, useRef = K.useRef, Fragment = K.Fragment;
  var CFG = K.CFG, api = K.api, Field = K.Field, Check = K.Check, minutes = K.minutes;

  var LANGS = { en: 'English', hi: 'हिन्दी' };
  // Automatic transcripts need a processing computer (Settings → Automatic transcripts). Off by default.
  var AI = !!CFG.aiProcessing && CFG.aiProcessing !== '0';
  var VOICES = {
    hi: [['hf_alpha', 'Woman (Hindi)'], ['hf_beta', 'Woman 2 (Hindi)'], ['hm_omega', 'Man (Hindi)'], ['hm_psi', 'Man 2 (Hindi)']],
    en: [['af_heart', 'Woman (English)'], ['am_michael', 'Man (English)']],
  };
  var STEPS = [
    ['uploading', 'Upload'], ['waiting', 'Waiting'], ['transcribing', 'Listening and translating'], ['review', 'Check the translation'],
    ['approved', 'Waiting'], ['building', 'Making the video'], ['ready', 'Ready'],
  ];

  function clock(sec) {
    sec = Math.max(0, Math.floor(sec || 0));
    var m = Math.floor(sec / 60), s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
  }
  function ago(ts) {
    if (!ts) { return 'never'; }
    var d = Math.max(0, Math.round(Date.now() / 1000 - ts));
    if (d < 90) { return d + ' s ago'; }
    if (d < 5400) { return Math.round(d / 60) + ' min ago'; }
    if (d < 172800) { return Math.round(d / 3600) + ' h ago'; }
    return Math.round(d / 86400) + ' days ago';
  }
  function mb(bytes) { return bytes >= 1e9 ? (bytes / 1e9).toFixed(1) + ' GB' : Math.max(1, Math.round(bytes / 1e6)) + ' MB'; }

  /* What a person needs to know about a video's processing, in one line. */
  function jobLine(job, worker) {
    if (!job) { return null; }
    var s = job.state;
    if (s === 'uploading') { return ['busy', 'Uploading… ' + job.pct + '%']; }
    if (s === 'waiting') { return ['wait', worker && worker.online ? 'In the queue — the processing computer starts soon' : 'Waiting for the processing computer (it is not running)']; }
    if (s === 'transcribing') { return ['busy', (job.message || 'Listening and translating') + ' · ' + job.pct + '%']; }
    if (s === 'review') { return ['todo', 'Ready to check' + (job.flags ? ' — ' + job.flags + ' line' + (job.flags === 1 ? '' : 's') + ' to look at closely' : '')]; }
    if (s === 'approved') { return ['wait', worker && worker.online ? 'Approved — the video is made next' : 'Approved — waiting for the processing computer']; }
    if (s === 'building') { return ['busy', (job.message || 'Making the video') + ' · ' + job.pct + '%']; }
    if (s === 'failed') { return ['bad', 'Stopped: ' + (job.error || 'unknown problem')]; }
    return null;
  }

  /* ------------------------------------------------------------------ the processing computer */

  function WorkerPanel(props) {
    var w = props.worker;
    var ks = useState(''), key = ks[0], setKey = ks[1];
    var gs = useState(null), glossary = gs[0], setGlossary = gs[1];
    var ss = useState(''), saved = ss[0], setSaved = ss[1];
    var command = function (k) { return '.\\lesson-ai.ps1 worker --site ' + (w.site || '').replace(/\/$/, '') + ' --key ' + k; };
    var makeKey = function () {
      if (w.connected && !window.confirm('A new key disconnects the computer that uses the old key. Continue?')) { return; }
      api('worker/key', { method: 'POST' }).then(function (r) { setKey(r.key); props.onChange(); }).catch(function (e) { window.alert(e.message); });
    };
    var saveGlossary = function () {
      api('worker/glossary', { method: 'POST', body: { glossary: glossary } }).then(function () { setSaved('Saved'); setTimeout(function () { setSaved(''); }, 2000); });
    };
    return html`<section className="st-panel st-worker-panel">
      <div className="st-split-head"><h2 className="st-h2">Processing computer</h2><button type="button" className="st-close" onClick=${props.onClose} aria-label="Close">×</button></div>
      <p className="st-muted">Listening, translating, the AI voice and encrypting need a strong computer, which normal hosting does not have. One computer in your team (or a server) does this work: it checks this website for new videos, processes them with free, open AI models, and sends the result back. Videos are not sent to any other company.</p>
      <ol className="st-steps">
        <li>On that computer, install the AI lesson helper once (see the guide <a href=${CFG.links.aiGuide}>"Processing computer"</a>).</li>
        <li>${CFG.canWorker ? html`Create a key: <button type="button" className="st-btn st-btn-quiet" onClick=${makeKey}>${w.connected ? 'Make a new key' : 'Create a key'}</button>` : 'Ask an administrator to create a key.'}</li>
        <li>In the helper's folder, run this once in PowerShell. It is remembered; afterwards just run <code>.\\lesson-ai.ps1 worker</code>.
          ${key ? html`<pre className="st-code" onClick=${function (e) { var r = document.createRange(); r.selectNodeContents(e.currentTarget); var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r); }}>${command(key)}</pre>
            <p className="st-warn">Copy it now: the key is shown only once. Anyone with it can send videos to this site.</p>` : html`<pre className="st-code st-code-dim">${command('nbw_…')}</pre>`}
        </li>
        <li>Leave it running. Videos you upload here are processed in order.</li>
      </ol>
      <div className="st-field is-wide">
        <span className="st-field-label">Key words the translation must get right</span>
        <span className="st-field-help">One per line: <code>English word,Hindi word|another spelling</code>. Lines where the English word appears but none of the Hindi words do are marked for a closer look.</span>
        ${glossary === null
          ? html`<button type="button" className="st-link" onClick=${function () { api('worker').then(function (r) { setGlossary(r.glossary || ''); }); }}>Show and edit the key words</button>`
          : html`<${Fragment}><textarea rows="10" className="st-mono" value=${glossary} onChange=${function (e) { setGlossary(e.target.value); }}></textarea>
              <div><button type="button" className="st-btn st-btn-quiet" onClick=${saveGlossary}>Save key words</button> <span className="st-muted">${saved}</span></div></${Fragment}>`}
      </div>
    </section>`;
  }

  function WorkerBar(props) {
    var w = props.worker;
    if (!w) { return null; }
    var state = !w.connected ? 'off' : w.online ? 'on' : 'idle';
    var text = state === 'off' ? 'Processing computer: not set up' : state === 'on' ? 'Processing computer: online' + (w.name ? ' (' + w.name + ')' : '') : 'Processing computer: not running — last seen ' + ago(w.last_seen);
    return html`<button type="button" className=${'st-worker st-worker-' + state} onClick=${props.onOpen}><span className="st-dot" aria-hidden="true"></span>${text}<span className="st-muted"> · ${state === 'off' ? 'Set up' : 'Details'}</span></button>`;
  }

  /* ------------------------------------------------------------------ upload */

  function Uploader(props) {
    var fs = useState(null), file = fs[0], setFile = fs[1];
    var ts = useState(''), title = ts[0], setTitle = ts[1];
    var ls = useState('auto'), lang = ls[0], setLang = ls[1];
    var vs = useState(true), voice = vs[0], setVoice = vs[1];
    var ns = useState('hf_alpha'), voiceName = ns[0], setVoiceName = ns[1];
    var ps = useState(null), progress = ps[0], setProgress = ps[1];
    var es = useState(''), error = es[0], setError = es[1];
    var is = useState(null), info = is[0], setInfo = is[1];
    var input = useRef(null);
    var busy = progress !== null;

    useEffect(function () {
      if (!busy) { return undefined; }
      var warn = function (e) { e.preventDefault(); e.returnValue = ''; };
      window.addEventListener('beforeunload', warn);
      return function () { window.removeEventListener('beforeunload', warn); };
    }, [busy]);

    var pick = function (f) {
      if (!f) { return; }
      if (!/^video\//.test(f.type) && !/\.(mp4|mov|m4v|mkv|webm|avi|3gp)$/i.test(f.name)) { setError('Choose a video file (MP4, MOV, MKV, WebM).'); return; }
      setError(''); setFile(f); setInfo(null);
      if (!title) { setTitle(f.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').replace(/\s+/g, ' ').trim()); }
      // Read the length and shape in the browser, and check that it plays here.
      var v = document.createElement('video');
      var url = URL.createObjectURL(f);
      var done = function (ok) { setInfo(ok ? { duration: Math.round(v.duration || 0), width: v.videoWidth, height: v.videoHeight, ok: v.videoWidth > 0 } : { ok: false }); URL.revokeObjectURL(url); };
      v.preload = 'metadata'; v.muted = true;
      v.onloadedmetadata = function () { done(true); };
      v.onerror = function () { done(false); };
      v.src = url;
    };

    var send = function (ev) {
      ev.preventDefault();
      if (!file) { return; }
      setError(''); setProgress(0);
      var started = Date.now();
      api('uploads', { method: 'POST', body: { title: title, name: file.name, size: file.size, lang: lang, voice: AI && voice, voice_name: AI && voice ? voiceName : '', duration: info && info.duration || 0, width: info && info.width || 0, height: info && info.height || 0 } }).then(function (r) {
        var id = r.id, chunk = r.chunk, offset = 0, tries = 0;
        var next = function () {
          if (offset >= file.size) {
            return api('uploads/' + id + '/finish', { method: 'POST' }).then(function (list) { setProgress(null); setFile(null); setTitle(''); props.onDone(list); });
          }
          var piece = file.slice(offset, Math.min(file.size, offset + chunk));
          return fetch(CFG.rest + 'uploads/' + id + '?offset=' + offset, {
            method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': CFG.nonce, 'Content-Type': 'application/octet-stream' }, body: piece,
          }).then(function (res) { return res.json().then(function (j) { if (!res.ok) { throw new Error(j.message || 'Upload failed (' + res.status + ')'); } return j; }); })
            .then(function (j) {
              tries = 0;
              offset = j.received;
              var secs = (Date.now() - started) / 1000;
              setProgress({ pct: Math.round(100 * offset / file.size), done: offset, left: secs > 3 && offset ? Math.round(secs * (file.size - offset) / offset) : null });
              return next();
            }, function (err) {
              // A dropped connection: wait and carry on from where the server is.
              if (++tries > 6) { throw err; }
              return new Promise(function (r2) { setTimeout(r2, 3000 * tries); }).then(next);
            });
        };
        return next();
      }).catch(function (e) { setError(e.message); setProgress(null); });
    };

    return html`<section className="st-panel st-upload">
      <div className="st-split-head"><h2 className="st-h2">Upload a video</h2>${!busy ? html`<button type="button" className="st-close" onClick=${props.onClose} aria-label="Close">×</button>` : null}</div>
      <form className="st-stack" onSubmit=${send}>
        <div className=${'st-drop' + (file ? ' has-file' : '')} onDragOver=${function (e) { e.preventDefault(); }} onDrop=${function (e) { e.preventDefault(); if (!busy) { pick(e.dataTransfer.files[0]); } }}>
          ${file ? html`<div><strong>${file.name}</strong><br/><span className="st-muted">${mb(file.size)}${info && info.duration ? ' · ' + clock(info.duration) + (info.height > info.width ? ' · upright' : '') : ''}</span></div>`
            : html`<div><strong>Drop the video here</strong><br/><span className="st-muted">MP4 or MOV from a phone or camera, upright or wide. Large files are fine: the upload continues after a short break in the connection.</span></div>`}
          ${!busy ? html`<button type="button" className="st-btn st-btn-quiet" onClick=${function () { input.current.click(); }}>${file ? 'Choose another' : 'Choose a video'}</button>` : null}
          <input type="file" accept="video/*,.mkv,.mov" hidden ref=${input} onChange=${function (e) { pick(e.target.files[0]); e.target.value = ''; }} />
        </div>
        ${h(Field, { label: 'Title' }, html`<input value=${title} required disabled=${busy} onChange=${function (e) { setTitle(e.target.value); }} />`)}
        ${info && !info.ok ? html`<p className="st-warn">This browser cannot play this file, so some participants may not be able to either (often iPhone videos saved as HEVC). For the best result, export or share it as MP4 (H.264) and upload that.</p>` : null}
        ${AI ? html`<${Fragment}><div className="st-grid-2">
          ${h(Field, { label: 'Language spoken in the video' }, html`<select value=${lang} disabled=${busy} onChange=${function (e) { setLang(e.target.value); }}>
            <option value="auto">Find out by itself</option><option value="en">English</option><option value="hi">Hindi</option></select>`)}
          ${voice ? h(Field, { label: 'AI voice for the other language' }, html`<select value=${voiceName} disabled=${busy} onChange=${function (e) { setVoiceName(e.target.value); }}>
            ${(lang === 'hi' ? VOICES.en : VOICES.hi).map(function (v) { return html`<option key=${v[0]} value=${v[0]}>${v[1]}</option>`; })}</select>`) : null}
        </div>
        ${h(Check, { checked: voice, label: 'Also make an AI voice, so participants can listen in the other language (English ↔ Hindi)', onChange: setVoice })}
        <p className="st-muted">Every video gets a transcript and captions in English and Hindi. Before anything is published, you check the translation here.</p></${Fragment}>`
          : html`<p className="st-muted">The video plays as it is, as a private video only your participants can open. Afterwards, press <strong>Subtitles</strong> on the video to add English and Hindi subtitles.</p>`}
        ${busy ? html`<div className="st-progress" role="progressbar" aria-valuenow=${progress.pct} aria-valuemin="0" aria-valuemax="100"><span style=${{ width: progress.pct + '%' }}></span></div>
          <p className="st-muted">${progress.pct}% · ${mb(progress.done)} of ${mb(file.size)}${progress.left !== null ? ' · about ' + (progress.left > 90 ? Math.round(progress.left / 60) + ' min' : progress.left + ' s') + ' left' : ''}. Keep this page open until it finishes.</p>` : null}
        ${error ? html`<p className="st-error">${error}</p>` : null}
        <div><button className="st-btn" type="submit" disabled=${!file || busy}>${busy ? 'Uploading…' : AI ? 'Upload and process' : 'Upload'}</button></div>
      </form>
    </section>`;
  }

  /* ------------------------------------------------------------------ list */

  function Videos(props) {
    var ms = useState(null), media = ms[0], setMedia = ms[1];
    var ws = useState(null), worker = ws[0], setWorker = ws[1];
    var ps = useState(''), panel = ps[0], setPanel = ps[1];
    var es = useState(''), error = es[0], setError = es[1];
    var rs = useState(null), results = rs[0], setResults = rs[1];
    var fs = useState('all'), filter = fs[0], setFilter = fs[1];
    var qs = useState(''), q = qs[0], setQ = qs[1];
    var ls = useState({ provider: 'youtube', url: '', title: '', duration: '' }), link = ls[0], setLink = ls[1];

    var load = function () {
      api('media').then(setMedia).catch(function (e) { setError(e.message); });
      api('worker').then(setWorker).catch(function () {});
    };
    useEffect(load, []);
    // While anything is being processed, look again every 10 seconds.
    var active = (media || []).some(function (m) { return m.job && ['uploading', 'waiting', 'transcribing', 'approved', 'building'].indexOf(m.job.state) !== -1; });
    useEffect(function () {
      if (!active) { return undefined; }
      var t = setInterval(load, 10000);
      return function () { clearInterval(t); };
    }, [active]);

    var rename = function (m, title) { if (title && title !== m.title) { api('media/' + m.id, { method: 'POST', body: { title: title } }).then(setMedia); } };
    var act = function (path, method, confirmText) {
      if (confirmText && !window.confirm(confirmText)) { return; }
      setError('');
      api(path, { method: method || 'POST' }).then(setMedia).catch(function (e) { setError(e.message); });
    };
    var addTrack = function (m, lang, file) {
      if (!file) { return; }
      var fd = new FormData(); fd.append('lang', lang); fd.append('file', file);
      api('media/' + m.id + '/tracks', { method: 'POST', form: fd }).then(setMedia).catch(function (e) { setError(e.message); });
    };
    var importNow = function () { api('media/import', { method: 'POST' }).then(function (r) { setMedia(r.media); setResults(r.results); }).catch(function (e) { setError(e.message); }); };
    var addLink = function (ev) {
      ev.preventDefault(); setError('');
      api('media', { method: 'POST', body: link }).then(function (list) { setMedia(list); setLink({ provider: link.provider, url: '', title: '', duration: '' }); setPanel(''); }).catch(function (e) { setError(e.message); });
    };
    var source = { hls: 'Protected', upload: 'Uploaded', file: 'Private file', youtube: 'YouTube', external: 'Link' };
    var todo = (media || []).filter(function (m) { return m.job && (m.job.state === 'review' || m.job.state === 'failed'); }).length;
    var shown = (media || []).filter(function (m) {
      if (q && m.title.toLowerCase().indexOf(q.toLowerCase()) === -1) { return false; }
      if (filter === 'todo') { return m.job && (m.job.state === 'review' || m.job.state === 'failed'); }
      if (filter === 'busy') { return m.job && m.job.state !== 'ready' && m.job.state !== 'review' && m.job.state !== 'failed'; }
      if (filter === 'unused') { return !m.used_in.length; }
      return true;
    });

    return html`<main className="st-page">
      <section className="st-hero st-hero-small st-hero-row">
        <div><p className="st-eyebrow">All programmes</p><h1>Videos</h1>
          <p className="st-lead">${AI ? 'Upload a video once; use it in any lesson. Transcripts, captions and the Hindi or English voice are made for you, and you check the translation before it is published.' : 'Upload a video once; use it in any lesson. Give every video English and Hindi subtitles, so participants can choose which to read.'}</p></div>
        <div className="st-hero-actions">
          <button type="button" className="st-btn" onClick=${function () { setPanel(panel === 'upload' ? '' : 'upload'); }}>Upload a video</button>
          <button type="button" className="st-btn st-btn-quiet" onClick=${function () { setPanel(panel === 'link' ? '' : 'link'); }}>Add a YouTube link</button>
        </div>
      </section>
      ${AI ? h(WorkerBar, { worker: worker, onOpen: function () { setPanel(panel === 'worker' ? '' : 'worker'); } }) : null}
      ${error ? html`<p className="st-error">${error}</p>` : null}
      ${panel === 'upload' ? h(Uploader, { onClose: function () { setPanel(''); }, onDone: function (list) { setMedia(list); setPanel(''); } }) : null}
      ${panel === 'worker' && worker ? h(WorkerPanel, { worker: worker, onClose: function () { setPanel(''); }, onChange: load }) : null}
      ${panel === 'link' ? html`<section className="st-panel">
        <div className="st-split-head"><h2 className="st-h2">Add a video by link</h2><button type="button" className="st-close" onClick=${function () { setPanel(''); }} aria-label="Close">×</button></div>
        <form className="st-stack" onSubmit=${addLink}>
          <div className="st-seg">${['youtube', 'external'].map(function (p) { return html`<button type="button" key=${p} className=${link.provider === p ? 'is-on' : ''} onClick=${function () { setLink(Object.assign({}, link, { provider: p })); }}>${p === 'youtube' ? 'YouTube' : 'Video service link'}</button>`; })}</div>
          <p className="st-muted">${link.provider === 'youtube' ? 'Public or unlisted YouTube videos play inside the lesson and viewing is tracked. They are not protected: anyone with the link can watch them.' : 'An HLS (.m3u8) or MP4 link from a video service such as Bunny Stream.'}</p>
          ${h(Field, { label: 'Link' }, html`<input value=${link.url} required placeholder=${link.provider === 'youtube' ? 'https://youtu.be/…' : 'https://'} onChange=${function (e) { setLink(Object.assign({}, link, { url: e.target.value })); }} />`)}
          ${h(Field, { label: 'Title', help: link.provider === 'youtube' ? 'Leave empty to use the title from YouTube.' : null }, html`<input value=${link.title} required=${link.provider !== 'youtube'} onChange=${function (e) { setLink(Object.assign({}, link, { title: e.target.value })); }} />`)}
          <div><button className="st-btn" type="submit">Add</button></div>
        </form>
      </section>` : null}

      <div className="st-toolbar">
        <div className="st-seg" role="group" aria-label="Show">
          ${[['all', 'All'], ['todo', 'To check' + (todo ? ' (' + todo + ')' : '')], ['busy', 'Being processed'], ['unused', 'Not in a lesson']].map(function (f) {
            return html`<button type="button" key=${f[0]} className=${filter === f[0] ? 'is-on' : ''} onClick=${function () { setFilter(f[0]); }}>${f[1]}</button>`;
          })}
        </div>
        <input type="search" className="st-search" placeholder="Search videos" value=${q} onChange=${function (e) { setQ(e.target.value); }} aria-label="Search videos" />
      </div>

      ${media === null ? html`<p className="st-muted">Loading…</p>` : null}
      ${media && !shown.length ? html`<p className="st-empty-week">${media.length ? 'Nothing here.' : 'No videos yet. Press "Upload a video" to add your first one.'}</p>` : null}
      <ul className="st-videos">
        ${shown.map(function (m) {
          var line = jobLine(m.job, worker);
          var state = m.job ? m.job.state : '';
          var langs = (m.tracks || []).map(function (t) { return t.lang; });
          return html`<li key=${m.id} className=${'st-video' + (state === 'review' ? ' is-todo' : '')}>
            <div className="st-video-pic">${m.poster || m.thumb ? html`<img src=${m.poster || m.thumb} alt="" loading="lazy" />` : html`<span aria-hidden="true">▶</span>`}</div>
            <div className="st-video-main">
              <input className="st-plain-input st-video-title" defaultValue=${m.title} onBlur=${function (e) { rename(m, e.target.value); }} aria-label="Video title" />
              <p className="st-video-meta">
                <span>${source[m.provider] || m.provider}</span>
                ${m.duration ? html`<span>${minutes(m.duration)}</span>` : null}
                ${langs.length ? html`<span>Subtitles: ${langs.map(function (l) { return LANGS[l] || l; }).join(', ')}</span>` : html`<span className="st-warn-text">No subtitles yet</span>`}
                ${(m.audio || []).length ? html`<span>Listen in: ${m.audio.join(', ')}</span>` : null}
                <span>${m.used_in.length ? 'In ' + m.used_in.slice(0, 2).join(', ') + (m.used_in.length > 2 ? ' +' + (m.used_in.length - 2) : '') : 'Not in a lesson yet'}</span>
              </p>
              ${line ? html`<p className=${'st-job st-job-' + line[0]}>${line[1]}</p>` : !m.ok ? html`<p className="st-job st-job-bad">${m.status}</p>` : null}
              ${line && (state === 'uploading' || state === 'transcribing' || state === 'building') ? html`<div className="st-progress st-progress-sm"><span style=${{ width: (m.job.pct || 2) + '%' }}></span></div>` : null}
            </div>
            <div className="st-video-actions">
              ${state === 'review' ? html`<a className="st-btn" href=${'#/video/' + m.id}>Check translation</a>` : null}
              ${state === 'failed' ? html`<button type="button" className="st-btn" onClick=${function () { act('media/' + m.id + '/retry'); }}>Try again</button>` : null}
              ${state !== 'review' && state !== 'uploading' && m.provider !== 'external' ? html`<a className=${'st-btn' + (langs.length >= 2 ? ' st-btn-quiet' : '')} href=${'#/video/' + m.id}>Subtitles</a>` : null}
              <details className="st-menu">
                <summary aria-label="More">⋯</summary>
                <div>
                  ${!m.job ? (m.tracks || []).map(function (t) { return html`<button type="button" key=${t.lang} onClick=${function () { act('media/' + m.id + '/tracks/' + t.lang, 'DELETE', 'Remove the ' + t.label + ' captions?'); }}>Remove ${t.label} captions</button>`; }) : null}
                  ${m.job && m.job.has_source && state === 'ready' ? html`<button type="button" onClick=${function () { act('media/' + m.id + '/original', 'DELETE', 'Delete the original file to save space? The video keeps working, but cannot be remade later.'); }}>Delete the original file${m.job.size ? ' (' + mb(m.job.size) + ')' : ''}</button>` : null}
                  <button type="button" className="st-danger" disabled=${m.used_in.length > 0} title=${m.used_in.length ? 'Used in a lesson' : ''} onClick=${function () { act('media/' + m.id, 'DELETE', 'Delete "' + m.title + '" and its files? This cannot be undone.'); }}>Delete video</button>
                </div>
              </details>
            </div>
          </li>`;
        })}
      </ul>

      ${CFG.canImport ? html`<details className="st-more">
        <summary>Uploaded a protected folder with File Manager?</summary>
        <p className="st-muted">Folders made on a computer with <code>encode-lesson</code> or the AI lesson helper can be uploaded to <code>${CFG.mediaFolder}</code>. Then press:</p>
        <button type="button" className="st-btn st-btn-quiet" onClick=${importNow}>Find uploaded folders</button>
        ${results ? html`<ul className="st-results">${results.length ? results.map(function (r) { return html`<li key=${r.folder}><code>${r.folder}</code> — ${r.status}${r.message ? ': ' + r.message : ''}</li>`; }) : html`<li>No folders found.</li>`}</ul>` : null}
      </details>` : null}
    </main>`;
  }

  /* ------------------------------------------------------------------ subtitles */

  function parseTime(v) {
    var p = String(v).trim().replace(',', '.').split(':').map(parseFloat);
    if (p.some(isNaN)) { return null; }
    return p.length === 3 ? p[0] * 3600 + p[1] * 60 + p[2] : p.length === 2 ? p[0] * 60 + p[1] : p[0];
  }
  function fmtTime(t) {
    t = Math.max(0, t || 0);
    var m = Math.floor(t / 60), s = t - m * 60;
    return m + ':' + (s < 10 ? '0' : '') + s.toFixed(1);
  }
  var ytReady = null;
  function loadYT() {
    if (!ytReady) {
      ytReady = new Promise(function (resolve) {
        if (window.YT && window.YT.Player) { resolve(window.YT); return; }
        var prev = window.onYouTubeIframeAPIReady;
        window.onYouTubeIframeAPIReady = function () { if (prev) { prev(); } resolve(window.YT); };
        var sc = document.createElement('script'); sc.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(sc);
      });
    }
    return ytReady;
  }

  /* The video beside the lines: our own file, or YouTube. Reports the time; can jump. */
  function Preview(props) {
    var box = useRef(null);
    useEffect(function () {
      var api2 = { time: function () { return 0; }, seek: function () {} };
      props.onReady(api2);
      if (props.source) {
        var v = box.current.querySelector('video');
        api2.time = function () { return v.currentTime || 0; };
        api2.seek = function (t) { v.currentTime = t; v.play().catch(function () {}); };
        var on = function () { props.onTime(v.currentTime); };
        v.addEventListener('timeupdate', on);
        return function () { v.removeEventListener('timeupdate', on); };
      }
      if (props.youtube) {
        var yp = null, timer = null, alive = true;
        loadYT().then(function (YT) {
          if (!alive) { return; }
          yp = new YT.Player(box.current.querySelector('.st-yt-target'), { videoId: props.youtube, playerVars: { rel: 0, playsinline: 1, modestbranding: 1 } });
          api2.time = function () { return yp && yp.getCurrentTime ? yp.getCurrentTime() : 0; };
          api2.seek = function (t) { if (yp && yp.seekTo) { yp.seekTo(t, true); yp.playVideo(); } };
          timer = setInterval(function () { props.onTime(api2.time()); }, 300);
        });
        return function () { alive = false; clearInterval(timer); if (yp && yp.destroy) { yp.destroy(); } };
      }
      return undefined;
    }, [props.source, props.youtube]);
    return html`<div ref=${box} className="st-preview">
      ${props.source ? html`<video src=${props.source} controls playsinline preload="metadata" poster=${props.poster || undefined}></video>`
        : props.youtube ? html`<div className="st-yt-box"><div className="st-yt-target"></div></div>`
        : html`<${Fragment}>${props.poster ? html`<img src=${props.poster} alt="" />` : null}<p className="st-muted">This protected video cannot be played here. Watch it in the lesson ("Open as participant") while you write.</p></${Fragment}>`}
    </div>`;
  }

  function PasteDialog(props) {
    var ts = useState(''), text = ts[0], setText = ts[1];
    var lines = text.split(/\r?\n/).map(function (l) { return l.trim(); }).filter(function (l) { return l !== ''; });
    var ok = lines.length === props.count;
    return html`<section className="st-panel st-paste">
      <div className="st-split-head"><h2 className="st-h2">Paste the ${LANGS[props.lang]} lines</h2><button type="button" className="st-close" onClick=${props.onClose} aria-label="Close">×</button></div>
      <p className="st-muted">Paste one line for each line of the video, in the same order (${props.count} lines). Line 1 goes to the first line, line 2 to the second, and so on. Times stay as they are.</p>
      <textarea lang=${props.lang} rows="12" value=${text} onChange=${function (e) { setText(e.target.value); }} placeholder=${'1st line\n2nd line\n…'}></textarea>
      <p className=${ok || !lines.length ? 'st-muted' : 'st-warn'}>${lines.length} of ${props.count} lines${!ok && lines.length ? ' — the numbers do not match. Check for joined or split lines.' : ''}</p>
      <div className="st-article-actions">
        <button type="button" className="st-btn" disabled=${!lines.length} onClick=${function () { props.onApply(lines); }}>${ok ? 'Fill in the ' + LANGS[props.lang] + ' lines' : 'Fill in the first ' + Math.min(lines.length, props.count) + ' lines'}</button>
      </div>
    </section>`;
  }

  function Subtitles(props) {
    var id = props.route.id;
    var ds = useState(null), data = ds[0], setData = ds[1];
    var ls = useState(null), t = ls[0], setT = ls[1];
    var es = useState(''), error = es[0], setError = es[1];
    var ss = useState('idle'), save = ss[0], setSave = ss[1];
    var fs = useState(''), filter = fs[0], setFilter = fs[1];
    var ps = useState(''), paste = ps[0], setPaste = ps[1];
    var cs = useState(-1), current = cs[0], setCurrent = cs[1];
    var os = useState(null), opts = os[0], setOpts = os[1];
    var player = useRef({ time: function () { return 0; }, seek: function () {} });
    var timer = useRef(null);
    var latest = useRef(null);

    useEffect(function () {
      api('media/' + id + '/transcript').then(function (r) {
        setData(r);
        var tr = r.transcript;
        if (!tr.source_lang) { tr = { source_lang: 'en', targets: ['hi'], segments: [] }; }
        if (!tr.targets || !tr.targets.length) { tr.targets = [tr.source_lang === 'hi' ? 'en' : 'hi']; }
        setT(tr);
        var o = (r.job && r.job.options) || {};
        setOpts({ voice: o.voice !== false, voice_name: o.voice_name || '' });
      }).catch(function (e) { setError(e.message); });
    }, [id]);

    var persist = function () {
      var cur = latest.current;
      if (!cur) { return Promise.resolve(); }
      latest.current = null;
      setSave('saving');
      return api('media/' + id + '/transcript', { method: 'POST', body: { source_lang: cur.source_lang, targets: cur.targets, segments: cur.segments } })
        .then(function () { setSave(latest.current ? 'saving' : 'saved'); }, function (e) { latest.current = latest.current || cur; setSave('error'); setError(e.message); });
    };
    var update = function (next, now) {
      setT(next);
      latest.current = next;
      setSave('saving');
      clearTimeout(timer.current);
      timer.current = setTimeout(persist, now ? 0 : 900);
    };
    useEffect(function () { return function () { clearTimeout(timer.current); if (latest.current) { persist(); } }; }, []);

    if (error && !t) { return html`<main className="st-page"><a className="st-back" href="#/videos">← Videos</a><p className="st-error">${error}</p></main>`; }
    if (!t) { return html`<main className="st-page"><p className="st-muted">Loading…</p></main>`; }

    var langs = [t.source_lang].concat(t.targets);
    var other = t.targets[0];
    var segs = t.segments;
    var setLine = function (i, patch) {
      var copy = segs.slice();
      copy[i] = Object.assign({}, copy[i], patch);
      update(Object.assign({}, t, { segments: copy }));
    };
    var setText = function (i, lang, v) {
      var text = Object.assign({}, segs[i].text); text[lang] = v;
      setLine(i, { text: text, flag: '' });
    };
    var setTimeOf = function (i, key, v) {
      var n = parseTime(v);
      if (n === null) { return; }
      setLine(i, (function () { var o = {}; o[key] = Math.round(n * 10) / 10; return o; })());
    };
    var remove = function (i) {
      if ((segs[i].text[t.source_lang] || segs[i].text[other]) && !window.confirm('Delete this line?')) { return; }
      update(Object.assign({}, t, { segments: segs.filter(function (x, j) { return j !== i; }) }), true);
    };
    var addAt = function (time) {
      var start = Math.round(time * 10) / 10;
      var idx = segs.filter(function (x) { return x.start <= start; }).length;
      var nextStart = segs[idx] ? segs[idx].start : start + 4;
      var line = { start: start, end: Math.max(start + 1, Math.min(start + 4, nextStart)), src: '', text: {}, flag: '', words: [] };
      langs.forEach(function (l) { line.text[l] = ''; });
      var copy = segs.slice(); copy.splice(idx, 0, line);
      update(Object.assign({}, t, { segments: copy }), true);
    };
    var importFile = function (lang, file) {
      if (!file) { return; }
      var fd = new FormData(); fd.append('lang', lang); fd.append('file', file);
      setSave('saving');
      api('media/' + id + '/transcript/import', { method: 'POST', form: fd }).then(function (r) {
        var tr = r.transcript; if (!tr.targets.length) { tr.targets = [tr.source_lang === 'hi' ? 'en' : 'hi']; }
        setT(tr); setSave('saved');
        setError(r.flags ? r.imported + ' ' + LANGS[lang] + ' lines imported. Their times differ from the existing lines in ' + r.flags + ' places — see "Needs a look".' : '');
        if (r.flags) { setFilter('problems'); }
      }).catch(function (e) { setSave('error'); setError(e.message); });
    };
    var applyPaste = function (lines) {
      var copy = segs.map(function (x, i) {
        if (i >= lines.length) { return x; }
        var text = Object.assign({}, x.text); text[paste] = lines[i];
        return Object.assign({}, x, { text: text });
      });
      update(Object.assign({}, t, { segments: copy }), true);
      setPaste('');
    };
    var copyLines = function (lang) {
      var text = segs.map(function (x) { return (x.text[lang] || '').replace(/\s+/g, ' ').trim(); }).join('\n');
      var done = function () { setError(''); window.alert(segs.length + ' lines copied. Paste them into your translation tool and ask it to keep exactly one line for each line. Then use "Paste ' + LANGS[lang === t.source_lang ? other : t.source_lang] + ' lines".'); };
      if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done, function () { window.prompt('Copy these lines:', text); }); } else { window.prompt('Copy these lines:', text); }
    };
    var setSpoken = function (lang) {
      if (lang === t.source_lang) { return; }
      update(Object.assign({}, t, { source_lang: lang, targets: [lang === 'hi' ? 'en' : 'hi'] }), true);
    };
    var onTime = function (time) {
      var idx = -1;
      for (var i = 0; i < segs.length; i++) { if (segs[i].start <= time + 0.05) { idx = i; } else { break; } }
      if (idx !== current) { setCurrent(idx); }
    };
    var approve = function () {
      persist().then(function () { return api('media/' + id + '/approve', { method: 'POST', body: opts }); })
        .then(function () { props.go('#/videos'); }).catch(function (e) { setError(e.message); });
    };

    var filled = function (lang) { return segs.filter(function (x) { return (x.text[lang] || '').trim() !== ''; }).length; };
    var problems = function (x, i) {
      var out = [];
      if (x.end <= x.start) { out.push('ends before it starts'); }
      if (segs[i + 1] && x.end > segs[i + 1].start + 0.05) { out.push('overlaps the next line'); }
      langs.forEach(function (l) { if ((x.text[l] || '').length > 110) { out.push(LANGS[l] + ' is long for two lines on a phone'); } });
      return out;
    };
    var job = data.job || {};
    var isReview = AI && job.state === 'review';

    return html`<main className="st-page st-review">
      <a className="st-back" href="#/videos">← Videos</a>
      <section className="st-hero st-hero-small st-hero-row">
        <div><p className="st-eyebrow">${isReview ? 'Check the translation' : 'Subtitles'}</p><h1>${data.title}</h1>
          <p className="st-lead">${isReview ? 'Read every line before approving: the AI makes mistakes that matter in health instructions.' : 'Participants choose English or हिन्दी under the video, and read the same lines as a transcript. Changes are live as soon as they are saved.'}</p></div>
        <div className="st-sub-stats">
          ${langs.map(function (l) { var n = filled(l); return html`<span key=${l} className=${n === segs.length && segs.length ? 'st-ok' : 'st-warn-text'}>${LANGS[l]}: ${n} of ${segs.length} lines</span>`; })}
          <${K.SaveState} state=${save} />
        </div>
      </section>
      ${error ? html`<p className="st-error">${error}</p>` : null}
      ${paste ? h(PasteDialog, { lang: paste, count: segs.length, onClose: function () { setPaste(''); }, onApply: applyPaste }) : null}

      <div className="st-review-grid">
        <aside className="st-review-player">
          ${h(Preview, { source: data.source, youtube: data.provider === 'youtube' ? data.youtube : '', poster: data.poster, onTime: onTime, onReady: function (a) { player.current = a; } })}
          <button type="button" className="st-btn" onClick=${function () { addAt(player.current.time()); }}>+ Add a line at this moment</button>
          <div className="st-side-box">
            <p className="st-field-label">Spoken in the video</p>
            <div className="st-seg">${['en', 'hi'].map(function (l) { return html`<button type="button" key=${l} className=${t.source_lang === l ? 'is-on' : ''} onClick=${function () { setSpoken(l); }}>${LANGS[l]}</button>`; })}</div>
          </div>
          <div className="st-side-box">
            <p className="st-field-label">Bring in subtitles</p>
            ${['en', 'hi'].map(function (l) {
              return html`<label key=${l} className="st-btn st-btn-quiet st-file-btn">Import ${LANGS[l]} file (.srt / .vtt)<input type="file" accept=".srt,.vtt,text/vtt" hidden onChange=${function (e) { importFile(l, e.target.files[0]); e.target.value = ''; }} /></label>`;
            })}
            ${segs.length ? html`<${Fragment}>
              <button type="button" className="st-link" onClick=${function () { copyLines(t.source_lang); }}>Copy all ${LANGS[t.source_lang]} lines (to translate)</button>
              <button type="button" className="st-link" onClick=${function () { setPaste(other); }}>Paste ${LANGS[other]} lines</button>
            </${Fragment}>` : null}
            <p className="st-muted">Tip: YouTube Studio makes automatic subtitles for videos you upload there (they can stay private) and lets you download them as .srt.</p>
          </div>
          ${isReview ? html`<div className="st-review-approve">
            ${other ? h(Check, { checked: opts.voice, label: 'Make an AI voice in ' + (LANGS[other] || other), onChange: function (v) { setOpts(Object.assign({}, opts, { voice: v })); } }) : null}
            <button type="button" className="st-btn" onClick=${approve}>Approve and make the video</button>
          </div>` : null}
        </aside>

        <div>
          ${segs.length ? html`<div className="st-toolbar st-toolbar-tight">
            <div className="st-seg" role="group" aria-label="Show">
              ${[['', 'All lines'], ['missing', 'Missing ' + LANGS[other]], ['problems', 'Needs a look']].map(function (f) { return html`<button type="button" key=${f[0]} className=${filter === f[0] ? 'is-on' : ''} onClick=${function () { setFilter(f[0]); }}>${f[1]}</button>`; })}
            </div>
          </div>` : html`<div className="st-empty-sub">
            <h2 className="st-h2">No subtitles yet</h2>
            <p>Three ways to start:</p>
            <ol>
              <li><strong>Import</strong> a subtitle file you already have (for example downloaded from YouTube Studio).</li>
              <li><strong>Write them here:</strong> play the video, and at each sentence press <em>+ Add a line at this moment</em>.</li>
              <li><strong>Paste</strong> a written script: add one line first, then use <em>Paste</em>.</li>
            </ol>
          </div>`}
          <ol className="st-lines">
            ${segs.map(function (x, i) {
              var pr = problems(x, i);
              if (filter === 'missing' && (x.text[other] || '').trim()) { return null; }
              if (filter === 'problems' && !pr.length && !x.flag) { return null; }
              return html`<li key=${i + ':' + x.start} className=${(x.flag || pr.length ? 'is-flag ' : '') + (i === current ? 'is-now' : '')}>
                <div className="st-line-times">
                  <button type="button" className="st-line-time" onClick=${function () { player.current.seek(x.start); }} title="Play from here">▶ ${i + 1}</button>
                  <input aria-label="Starts at" defaultValue=${fmtTime(x.start)} key=${'s' + x.start} onBlur=${function (e) { setTimeOf(i, 'start', e.target.value); }} />
                  <input aria-label="Ends at" defaultValue=${fmtTime(x.end)} key=${'e' + x.end} onBlur=${function (e) { setTimeOf(i, 'end', e.target.value); }} />
                  <button type="button" className="st-link" title="Set the start to the video's current moment" onClick=${function () { setLine(i, { start: Math.round(player.current.time() * 10) / 10 }); }}>start = now</button>
                </div>
                <div className=${'st-line-cols st-cols-' + langs.length}>
                  ${langs.map(function (l) {
                    return html`<label key=${l}><span className="st-line-lang">${LANGS[l] || l}</span>
                      <textarea lang=${l} rows=${Math.max(2, Math.ceil((x.text[l] || '').length / 42))} value=${x.text[l] || ''} onChange=${function (e) { setText(i, l, e.target.value); }}></textarea></label>`;
                  })}
                </div>
                <button type="button" className="st-mark-del" aria-label="Delete this line" onClick=${function () { remove(i); }}>×</button>
                ${x.flag ? html`<p className="st-line-flag">⚑ Check: ${x.flag}</p>` : null}
                ${pr.length ? html`<p className="st-line-flag">${pr.join(' · ')}</p>` : null}
              </li>`;
            })}
          </ol>
        </div>
      </div>
    </main>`;
  }

  window.NBAStudioScreens.videos = Videos;
  window.NBAStudioScreens.video = Subtitles;
})();
