/*
 * Course Studio — Library.
 *
 * Every video, live recording, booklet, reading and file, in folders.
 * Tabs by type; a folder tree on the side with the address above the list;
 * upload single files, whole folders (their folders are kept) or ZIP files;
 * drag items onto a folder to move them. Lessons pick from here
 * ("Choose from the Library" in Programmes).
 */
(function () {
  'use strict';

  var K = window.NBAStudioKit;
  if (!K) { return; }
  var h = K.h, html = K.html, useState = K.useState, useEffect = K.useEffect, useRef = K.useRef, useMemo = K.useMemo, Fragment = K.Fragment;
  var CFG = K.CFG, api = K.api, Field = K.Field, minutes = K.minutes;

  var TABS = [['all', 'All'], ['video', 'Videos'], ['booklet', 'Booklets'], ['reading', 'Readings'], ['recording', 'Live recordings'], ['file', 'Files']];
  var KIND = { video: 'Video', audio: 'Audio', recording: 'Live recording', booklet: 'Booklet', reading: 'Reading', file: 'File', zip: 'ZIP' };
  var ICON = { video: '▶', audio: '♪', recording: '●', booklet: '▤', reading: '¶', file: '⎘', zip: '⇩', folder: '' };
  var inTab = function (tab, kind) { return tab === 'all' || kind === tab || (tab === 'video' && kind === 'audio'); };
  var store = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* private mode */ } };
  var read = function (k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v === null ? d : v; } catch (e) { return d; } };
  function mb(b) { return !b ? '' : b >= 1e9 ? (b / 1e9).toFixed(1) + ' GB' : b >= 1e6 ? Math.round(b / 1e6) + ' MB' : Math.max(1, Math.round(b / 1e3)) + ' KB'; }

  /* ------------------------------------------------------------------ folders */

  function tree(folders) {
    var kids = {}, byId = {};
    folders.forEach(function (f) { byId[f.id] = f; (kids[f.parent] = kids[f.parent] || []).push(f); });
    var path = function (id) { var out = []; for (var f = byId[id]; f; f = byId[f.parent]) { out.unshift(f); } return out; };
    var below = function (id) { var out = [id]; (kids[id] || []).forEach(function (c) { out = out.concat(below(c.id)); }); return out; };
    var flat = [];
    var walk = function (pid, depth) { (kids[pid] || []).forEach(function (f) { flat.push({ id: f.id, name: f.name, depth: depth }); walk(f.id, depth + 1); }); };
    walk(0, 0);
    return { kids: kids, byId: byId, path: path, below: below, flat: flat };
  }

  function FolderNode(props) {
    var f = props.folder, t = props.tree;
    var kids = t.kids[f.id] || [];
    var open = props.expanded[f.id];
    var dropRef = useRef(0);
    var onDrop = function (e) {
      e.preventDefault(); e.currentTarget.classList.remove('is-drop');
      var data = e.dataTransfer.getData('application/x-nba');
      if (data) { props.onDrop(JSON.parse(data), f.id); }
    };
    return html`<li>
      <div className=${'st-tree-row' + (props.current === f.id ? ' is-on' : '')} draggable="true"
        onDragStart=${function (e) { e.dataTransfer.setData('application/x-nba', JSON.stringify({ folder: f.id })); }}
        onDragOver=${function (e) { e.preventDefault(); e.currentTarget.classList.add('is-drop'); }}
        onDragLeave=${function (e) { e.currentTarget.classList.remove('is-drop'); }}
        onDrop=${onDrop}>
        <button type="button" className="st-tree-twist" aria-label=${open ? 'Close' : 'Open'} style=${{ visibility: kids.length ? 'visible' : 'hidden' }} onClick=${function () { props.toggle(f.id); }}>${open ? '▾' : '▸'}</button>
        <button type="button" className="st-tree-name" onClick=${function () { props.onOpen(f.id); }}>
          <span className="st-folder-ico" aria-hidden="true"></span><span>${f.name}</span>
          ${props.counts[f.id] ? html`<span className="st-muted">${props.counts[f.id]}</span>` : null}
        </button>
      </div>
      ${open && kids.length ? html`<ul>${kids.map(function (k) { return h(FolderNode, Object.assign({}, props, { key: k.id, folder: k })); })}</ul>` : null}
    </li>`;
  }

  function FolderTree(props) {
    var t = props.tree;
    return html`<nav className="st-tree" aria-label="Folders">
      <div className=${'st-tree-row st-tree-root' + (props.current === 0 ? ' is-on' : '')}
        onDragOver=${function (e) { e.preventDefault(); e.currentTarget.classList.add('is-drop'); }}
        onDragLeave=${function (e) { e.currentTarget.classList.remove('is-drop'); }}
        onDrop=${function (e) { e.preventDefault(); e.currentTarget.classList.remove('is-drop'); var d = e.dataTransfer.getData('application/x-nba'); if (d) { props.onDrop(JSON.parse(d), 0); } }}>
        <button type="button" className="st-tree-name" onClick=${function () { props.onOpen(0); }}><span className="st-folder-ico is-root" aria-hidden="true"></span><span>Library</span><span className="st-muted">${props.total}</span></button>
      </div>
      <ul>${(t.kids[0] || []).map(function (f) { return h(FolderNode, Object.assign({}, props, { key: f.id, folder: f })); })}</ul>
    </nav>`;
  }

  function FolderSelect(props) {
    return html`<select value=${props.value} onChange=${function (e) { props.onChange(parseInt(e.target.value, 10)); }} aria-label=${props.label || 'Folder'}>
      ${props.placeholder ? html`<option value="-1" disabled>${props.placeholder}</option>` : null}
      <option value="0">Library (top)</option>
      ${props.tree.flat.map(function (f) { return html`<option key=${f.id} value=${f.id}>${'  '.repeat(f.depth + 1) + f.name}</option>`; })}
    </select>`;
  }

  /* ------------------------------------------------------------------ uploading */

  function loadMeta(file) {
    return new Promise(function (resolve) {
      if (!/^video\//.test(file.type) && !/\.(mp4|mov|m4v|webm|mkv)$/i.test(file.name)) { resolve({}); return; }
      var v = document.createElement('video'), url = URL.createObjectURL(file), done = false;
      var finish = function (r) { if (!done) { done = true; URL.revokeObjectURL(url); resolve(r); } };
      v.preload = 'metadata'; v.muted = true;
      v.onloadedmetadata = function () { finish({ duration: Math.round(v.duration || 0), width: v.videoWidth, height: v.videoHeight }); };
      v.onerror = function () { finish({}); };
      setTimeout(function () { finish({}); }, 5000);
      v.src = url;
    });
  }

  /* Send one file in pieces; a ZIP is then unpacked a few files at a time. */
  function uploadOne(file, folder, kind, report) {
    return loadMeta(file).then(function (meta) {
      return api('library/uploads', { method: 'POST', body: Object.assign({ name: file.name, size: file.size, folder: folder, kind: kind || '' }, meta) });
    }).then(function (r) {
      var offset = 0, tries = 0;
      var next = function () {
        if (offset >= file.size) { return api('library/uploads/' + r.id + '/finish', { method: 'POST' }); }
        var piece = file.slice(offset, Math.min(file.size, offset + r.chunk));
        return fetch(CFG.rest + 'library/uploads/' + r.id + '?offset=' + offset, {
          method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': CFG.nonce, 'Content-Type': 'application/octet-stream' }, body: piece,
        }).then(function (res) { return res.json().then(function (j) { if (!res.ok) { throw new Error(j.message || 'Upload failed (' + res.status + ')'); } return j; }); })
          .then(function (j) { tries = 0; offset = j.received; report({ state: 'uploading', pct: Math.round(100 * offset / file.size) }); return next(); },
            function (err) { if (++tries > 6) { throw err; } return new Promise(function (ok) { setTimeout(ok, 3000 * tries); }).then(next); });
      };
      return next().then(function (fin) {
        if (!fin.unpack) { return fin; }
        var step = function () {
          return api('library/unpack/' + r.id, { method: 'POST' }).then(function (s) {
            report({ state: 'unpacking', pct: Math.round(100 * s.index / Math.max(1, s.total)), note: s.created + ' files added' + (s.skipped.length ? ', ' + s.skipped.length + ' skipped' : '') });
            return s.done ? s : step();
          });
        };
        return step();
      });
    });
  }

  /* Files dropped from the computer, folders included (their paths are kept). */
  function droppedFiles(dt) {
    var items = dt.items ? Array.prototype.slice.call(dt.items) : [];
    var entries = items.map(function (i) { return i.webkitGetAsEntry ? i.webkitGetAsEntry() : null; }).filter(Boolean);
    if (!entries.length) { return Promise.resolve(Array.prototype.map.call(dt.files, function (f) { return { file: f, path: '' }; })); }
    var out = [];
    var walk = function (entry, path) {
      if (entry.isFile) { return new Promise(function (ok) { entry.file(function (f) { out.push({ file: f, path: path }); ok(); }, function () { ok(); }); }); }
      var reader = entry.createReader(), all = [];
      var more = function () { return new Promise(function (ok) { reader.readEntries(function (list) { ok(list); }, function () { ok([]); }); }).then(function (list) { if (!list.length) { return null; } all = all.concat(list); return more(); }); };
      return more().then(function () { return Promise.all(all.map(function (e) { return walk(e, path ? path + '/' + entry.name : entry.name); })); });
    };
    return Promise.all(entries.map(function (e) { return walk(e, ''); })).then(function () { return out; });
  }

  /* ------------------------------------------------------------------ the Library screen */

  function Library(props) {
    var ds = useState(null), data = ds[0], setData = ds[1];
    var cs = useState(read('nba-lib-folder', 0)), current = cs[0], setCurrent = cs[1];
    var ts = useState(props.route.screen === 'videos' ? 'video' : (props.route.slug && /^[a-z]+$/.test(props.route.slug) ? props.route.slug : read('nba-lib-tab', 'all'))), tab = ts[0], setTab = ts[1];
    var es = useState(read('nba-lib-open', {})), expanded = es[0], setExpanded = es[1];
    var qs = useState(''), q = qs[0], setQ = qs[1];
    var ss = useState({}), sel = ss[0], setSel = ss[1];
    var ps = useState(''), panel = ps[0], setPanel = ps[1];
    var us = useState([]), queue = us[0], setQueue = us[1];
    var ers = useState(''), error = ers[0], setError = ers[1];
    var prs = useState(null), programmes = prs[0], setProgrammes = prs[1];
    var ws = useState(null), worker = ws[0], setWorker = ws[1];
    var ls = useState({ url: '', title: '' }), link = ls[0], setLink = ls[1];
    var fileInput = useRef(null), dirInput = useRef(null), zipInput = useRef(null);
    var working = useRef(false);
    var lastPick = useRef(0);

    var load = function () { return api('library').then(setData).catch(function (e) { setError(e.message); }); };
    useEffect(function () { load(); if (CFG.aiProcessing && CFG.aiProcessing !== '0') { api('worker').then(setWorker).catch(function () {}); } }, []);
    useEffect(function () { store('nba-lib-folder', current); }, [current]);
    useEffect(function () { store('nba-lib-tab', tab); }, [tab]);
    useEffect(function () { store('nba-lib-open', expanded); }, [expanded]);
    // dirInput needs attributes React does not know.
    useEffect(function () { if (dirInput.current) { dirInput.current.setAttribute('webkitdirectory', ''); dirInput.current.setAttribute('directory', ''); } });

    var t = useMemo(function () { return tree(data ? data.folders : []); }, [data]);
    // Make covers for booklets and read video lengths that arrived without them (ZIPs, folders).
    useEffect(function () {
      if (!data || working.current) { return; }
      var todo = data.items.filter(function (i) { return (i.kind === 'booklet' && !i.thumb && i.file_url && i.state === 'ready') || (i.type === 'media' && !i.duration && i.preview); }).slice(0, 4);
      if (!todo.length) { return; }
      working.current = true;
      var run = todo.reduce(function (p, i) {
        return p.then(function () {
          if (i.kind === 'booklet') {
            return K.renderCover(i.file_url).then(function (res) {
              var form = new FormData(); form.append('file', res.blob, 'cover.jpg'); form.append('pages', String(res.pages));
              return api('library/assets/' + i.id + '/cover', { method: 'POST', form: form });
            }).catch(function () {});
          }
          return new Promise(function (ok) {
            var v = document.createElement('video'); v.preload = 'metadata'; v.muted = true;
            v.onloadedmetadata = function () { api('media/' + i.id + '/meta', { method: 'POST', body: { duration: Math.round(v.duration || 0), width: v.videoWidth, height: v.videoHeight } }).then(ok, ok); };
            v.onerror = function () { ok(); };
            setTimeout(ok, 8000);
            v.src = i.preview;
          });
        });
      }, Promise.resolve());
      run.then(function () { working.current = false; return load(); });
    }, [data]);

    if (!data) { return html`<main className="st-page"><p className="st-muted">${error || 'Loading…'}</p></main>`; }

    var crumbs = current && t.byId[current] ? t.path(current) : [];
    if (current && !t.byId[current]) { setTimeout(function () { setCurrent(0); }, 0); }
    var scope = current ? t.below(current) : null;
    var items = data.items.filter(function (i) { return i.kind !== 'zip' || i.state !== 'ready'; });
    var visibleItems = items.filter(function (i) {
      if (!inTab(tab, i.kind)) { return false; }
      if (q) { return i.title.toLowerCase().indexOf(q.toLowerCase()) !== -1 && (!scope || scope.indexOf(i.folder) !== -1); }
      // "All": this folder only (like a file manager). A type: everything of that type in this folder and below.
      return tab === 'all' ? i.folder === current : (!scope || scope.indexOf(i.folder) !== -1);
    });
    var subfolders = tab === 'all' && !q ? (t.kids[current] || []) : [];
    var counts = {};
    items.forEach(function (i) { t.path(i.folder).forEach(function (f) { counts[f.id] = (counts[f.id] || 0) + 1; }); });
    var tabCount = function (k) { return items.filter(function (i) { return inTab(k, i.kind) && (!scope || scope.indexOf(i.folder) !== -1); }).length; };
    var selected = Object.keys(sel).filter(function (k) { return sel[k]; }).map(Number);

    var open = function (id) { setCurrent(id); setSel({}); setQ(''); if (id) { var e = Object.assign({}, expanded); t.path(id).forEach(function (f) { e[f.id] = true; }); setExpanded(e); } };
    var toggle = function (id) { var e = Object.assign({}, expanded); e[id] = !e[id]; setExpanded(e); };
    var act = function (promise) { setError(''); return promise.then(function (r) { if (r && r.folders) { setData(r); } return r; }).catch(function (e) { setError(e.message); }); };
    var onDrop = function (what, folder) {
      if (what.folder) { if (what.folder !== folder) { act(api('library/folders/' + what.folder, { method: 'POST', body: { parent: folder } })); } return; }
      if (what.items) { act(api('library/move', { method: 'POST', body: { ids: what.items, folder: folder } })).then(function () { setSel({}); }); }
    };
    var newFolder = function () {
      var name = window.prompt('Name of the new folder' + (current ? ' (inside "' + t.byId[current].name + '")' : ''));
      if (name && name.trim()) { act(api('library/folders', { method: 'POST', body: { name: name.trim(), parent: current } })).then(function (r) { if (r && r.id) { var e = Object.assign({}, expanded); e[current] = true; setExpanded(e); } }); }
    };
    var renameFolder = function () {
      var name = window.prompt('New name', t.byId[current].name);
      if (name && name.trim()) { act(api('library/folders/' + current, { method: 'POST', body: { name: name.trim() } })); }
    };
    var deleteFolder = function () {
      if (!window.confirm('Delete the folder "' + t.byId[current].name + '"? What is inside moves up one level; nothing is deleted.')) { return; }
      var parent = t.byId[current].parent;
      act(api('library/folders/' + current, { method: 'DELETE' })).then(function () { setCurrent(parent); });
    };
    var programmeFolders = function (pid) {
      if (!pid) { return; }
      act(api('library/folders/programme/' + pid, { method: 'POST' })).then(function (r) { if (r && r.id) { setPanel(''); open(r.id); var e = Object.assign({}, expanded); e[r.id] = true; setExpanded(e); } });
    };
    var rename = function (i, title) { if (title && title !== i.title) { act(api('library/items/' + i.id, { method: 'POST', body: { title: title } })); } };
    var moveSel = function (folder) { if (folder >= 0 && selected.length) { onDrop({ items: selected }, folder); } };
    // Run one request per selected item, one after another, then reload once.
    var each = function (ids, fn, done) {
      setError('');
      var failed = [];
      return ids.reduce(function (p, id) { return p.then(function () { return fn(id).catch(function (e) { failed.push(e.message); }); }); }, Promise.resolve())
        .then(function () { setSel({}); if (failed.length) { setError(failed.length + ' could not be changed: ' + failed[0]); } if (done) { done(); } return load(); });
    };
    var deleteSel = function () {
      var used = data.items.filter(function (i) { return sel[i.id] && i.used_in.length; });
      var free = selected.filter(function (id) { return !used.some(function (u) { return u.id === id; }); });
      if (!free.length) { setError('The selected items are used in lessons, so they cannot be deleted. Choose something else in those lessons first.'); return; }
      var msg = 'Delete ' + free.length + ' item' + (free.length === 1 ? '' : 's') + ' and their files? This cannot be undone.';
      if (used.length) { msg += '\n\n' + used.length + ' selected item' + (used.length === 1 ? ' is' : 's are') + ' used in a lesson and will be kept.'; }
      if (!window.confirm(msg)) { return; }
      each(free, function (id) { return api('library/items/' + id, { method: 'DELETE' }); });
    };
    var renameSel = function () {
      var find = window.prompt('Change the titles of ' + selected.length + ' item' + (selected.length === 1 ? '' : 's') + '.\n\nText to find (leave empty to add text at the start instead):', '');
      if (find === null) { return; }
      var put = window.prompt(find ? 'Replace "' + find + '" with:' : 'Text to add at the start of each title:', '');
      if (put === null) { return; }
      var byId = {};
      data.items.forEach(function (i) { byId[i.id] = i; });
      each(selected.filter(function (id) { return byId[id]; }), function (id) {
        var old = byId[id].title, title = find ? old.split(find).join(put) : put + old;
        return title.trim() && title !== old ? api('library/items/' + id, { method: 'POST', body: { title: title.trim() } }) : Promise.resolve();
      });
    };
    var kindSel = function (kind) {
      var ids = data.items.filter(function (i) { return sel[i.id] && (i.kind === 'video' || i.kind === 'recording') && i.kind !== kind; }).map(function (i) { return i.id; });
      if (!ids.length) { setError('None of the selected items can be changed this way (only videos and live recordings).'); return; }
      each(ids, function (id) { return api('library/items/' + id, { method: 'POST', body: { kind: kind } }); });
    };
    var visibleIds = visibleItems.map(function (i) { return i.id; });
    var shownSel = visibleIds.filter(function (id) { return sel[id]; }).length;
    var selectAll = function (on) {
      var n = Object.assign({}, sel);
      visibleIds.forEach(function (id) { n[id] = on; });
      setSel(n);
    };
    // Shift-click selects everything between the last two clicks.
    var pick = function (i, on, shift) {
      var n = Object.assign({}, sel);
      var a = visibleIds.indexOf(lastPick.current), b = visibleIds.indexOf(i.id);
      if (shift && a !== -1 && b !== -1) {
        visibleIds.slice(Math.min(a, b), Math.max(a, b) + 1).forEach(function (id) { n[id] = on; });
      } else { n[i.id] = on; }
      lastPick.current = i.id;
      setSel(n);
    };

    // Upload a list of {file, path}; folder paths are made inside the current folder.
    var enqueue = function (list) {
      list = list.filter(function (x) { return !/^\./.test(x.file.name) && !/^(thumbs\.db|desktop\.ini)$/i.test(x.file.name); });
      if (!list.length) { return; }
      var base = current, hint = tab === 'recording' ? 'recording' : tab === 'file' ? 'file' : '';
      var jobs = list.map(function (x, n) { return { key: Date.now() + '-' + n, name: (x.path ? x.path + '/' : '') + x.file.name, size: x.file.size, state: 'waiting', pct: 0 }; });
      setQueue(function (old) { return old.filter(function (j) { return j.state !== 'done'; }).concat(jobs); });
      var report = function (key, patch) { setQueue(function (old) { return old.map(function (j) { return j.key === key ? Object.assign({}, j, patch) : j; }); }); };
      var cache = {};
      var folderFor = function (path) {
        if (!path) { return Promise.resolve(base); }
        if (cache[path]) { return cache[path]; }
        var parts = path.split('/'), name = parts.pop();
        cache[path] = folderFor(parts.join('/')).then(function (parent) {
          return api('library/folders', { method: 'POST', body: { name: name, parent: parent, ensure: true } }).then(function (r) { return r.id; });
        });
        return cache[path];
      };
      var warn = function (e) { e.preventDefault(); e.returnValue = ''; };
      window.addEventListener('beforeunload', warn);
      list.reduce(function (p, x, n) {
        return p.then(function () {
          var key = jobs[n].key;
          report(key, { state: 'uploading' });
          return folderFor(x.path).then(function (folder) { return uploadOne(x.file, folder, hint, function (patch) { report(key, patch); }); })
            .then(function () { report(key, { state: 'done', pct: 100 }); if (n % 5 === 4) { load(); } }, function (e) { report(key, { state: 'error', note: e.message }); });
        });
      }, Promise.resolve()).then(function () { window.removeEventListener('beforeunload', warn); load(); });
    };
    var pickFiles = function (input, withPaths) {
      var files = Array.prototype.slice.call(input.files);
      enqueue(files.map(function (f) { var rel = withPaths && f.webkitRelativePath ? f.webkitRelativePath.split('/') : []; rel.pop(); return { file: f, path: rel.join('/') }; }));
      input.value = '';
    };
    var addLink = function (ev) {
      ev.preventDefault();
      act(api('media', { method: 'POST', body: { provider: 'youtube', url: link.url, title: link.title } }).then(function (list) {
        var newest = list.reduce(function (a, m) { return !a || m.id > a.id ? m : a; }, null);
        setLink({ url: '', title: '' }); setPanel('');
        return newest ? api('library/items/' + newest.id, { method: 'POST', body: { folder: current, kind: tab === 'recording' ? 'recording' : 'video' } }) : api('library');
      }));
    };

    var openItem = function (i) {
      if (i.type === 'media') { props.go('#/video/' + i.id); }
      else if (i.kind === 'reading') { props.go('#/reading/' + i.id); }
      else if (i.kind === 'booklet' && i.file_url) { window.open(i.file_url, '_blank', 'noopener'); }
    };
    var meta = function (i) {
      var bits = [KIND[i.kind] || i.kind];
      if (i.duration) { bits.push(minutes(i.duration)); }
      if (i.pages) { bits.push(i.pages + ' pages'); }
      if (i.kind === 'reading' && i.words) { bits.push(i.words + ' words'); }
      if (i.ext) { bits.push(i.ext.toUpperCase()); }
      if (i.size) { bits.push(mb(i.size)); }
      if (i.provider === 'youtube') { bits.push('YouTube'); }
      return bits.join(' · ');
    };
    var status = function (i) {
      if (i.type === 'asset' && i.state === 'uploading') { return html`<span className="st-warn-text">Upload not finished (${i.pct}%)</span>`; }
      if (i.type === 'asset' && i.state === 'unpacking') { return html`<span className="st-warn-text">ZIP not unpacked yet</span>`; }
      if (i.job && i.job.state && i.job.state !== 'ready') { return html`<span className="st-warn-text">${i.job.state === 'review' ? 'Translation to check' : i.job.state === 'failed' ? 'Stopped' : 'Being processed'}</span>`; }
      if (i.type === 'media') { return i.tracks.length ? html`<span className="st-ok">Subtitles: ${i.tracks.map(function (l) { return l === 'hi' ? 'हिन्दी' : 'English'; }).join(', ')}</span>` : html`<span className="st-warn-text">No subtitles yet</span>`; }
      return null;
    };
    var active = queue.filter(function (j) { return j.state !== 'done' && j.state !== 'error'; }).length;

    return html`<main className="st-page st-lib"
      onDragOver=${function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') !== -1) { e.preventDefault(); } }}
      onDrop=${function (e) { if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) { e.preventDefault(); droppedFiles(e.dataTransfer).then(enqueue); } }}>
      <section className="st-hero st-hero-small st-hero-row">
        <div><p className="st-eyebrow">Everything in one place</p><h1>Library</h1>
          <p className="st-lead">Videos, live recordings, booklets, readings and files, in folders. Drop files or whole folders here. In Programmes, lessons take what they need from the Library.</p></div>
        <div className="st-hero-actions">
          <details className="st-menu st-menu-btn">
            <summary className="st-btn">Upload</summary>
            <div>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; fileInput.current.click(); }}>Files…</button>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; dirInput.current.click(); }}>A whole folder…</button>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; zipInput.current.click(); }}>A ZIP file…</button>
            </div>
          </details>
          <details className="st-menu st-menu-btn">
            <summary className="st-btn st-btn-quiet">New</summary>
            <div>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; newFolder(); }}>Folder</button>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; props.go('#/reading/new/' + current); }}>Reading</button>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; setPanel('link'); }}>YouTube video</button>
              <button type="button" onClick=${function (e) { e.target.closest('details').open = false; setPanel('programme'); if (!programmes) { api('programmes').then(setProgrammes); } }}>Folders for a programme</button>
            </div>
          </details>
          <input type="file" multiple hidden ref=${fileInput} onChange=${function (e) { pickFiles(e.target, false); }} />
          <input type="file" hidden ref=${dirInput} onChange=${function (e) { pickFiles(e.target, true); }} />
          <input type="file" accept=".zip,application/zip" hidden ref=${zipInput} onChange=${function (e) { pickFiles(e.target, false); }} />
        </div>
      </section>
      ${error ? html`<p className="st-error">${error}</p>` : null}

      ${panel === 'programme' ? html`<section className="st-panel">
        <div className="st-split-head"><h2 className="st-h2">Folders for a programme</h2><button type="button" className="st-close" onClick=${function () { setPanel(''); }} aria-label="Close">×</button></div>
        <p className="st-muted">Makes a folder for the programme with a folder for each week, and inside each week: ${'Videos, Live sessions, Booklets, Readings, Files'}. Folders that already exist are kept.</p>
        ${programmes === null ? html`<p className="st-muted">Loading…</p>` : html`<div className="st-chips">${programmes.map(function (p) { return html`<button type="button" key=${p.id} className="st-btn st-btn-quiet" onClick=${function () { programmeFolders(p.id); }}>${p.title}</button>`; })}</div>`}
      </section>` : null}
      ${panel === 'link' ? html`<section className="st-panel">
        <div className="st-split-head"><h2 className="st-h2">Add a YouTube video</h2><button type="button" className="st-close" onClick=${function () { setPanel(''); }} aria-label="Close">×</button></div>
        <form className="st-stack" onSubmit=${addLink}>
          ${h(Field, { label: 'YouTube link' }, html`<input value=${link.url} required placeholder="https://youtu.be/…" onChange=${function (e) { setLink(Object.assign({}, link, { url: e.target.value })); }} />`)}
          ${h(Field, { label: 'Title', help: 'Leave empty to use the title from YouTube.' }, html`<input value=${link.title} onChange=${function (e) { setLink(Object.assign({}, link, { title: e.target.value })); }} />`)}
          <p className="st-muted">YouTube videos are not protected: anyone with the link can watch them.</p>
          <div><button className="st-btn" type="submit">Add to ${current ? '"' + t.byId[current].name + '"' : 'the Library'}</button></div>
        </form>
      </section>` : null}

      ${queue.length ? html`<section className="st-panel st-queue">
        <div className="st-split-head"><h2 className="st-h2">${active ? 'Uploading ' + active + ' file' + (active === 1 ? '' : 's') + '…' : 'Uploads finished'}</h2>
          ${!active ? html`<button type="button" className="st-close" onClick=${function () { setQueue([]); }} aria-label="Close">×</button>` : null}</div>
        ${active ? html`<p className="st-muted">Keep this page open until the uploads finish. A short break in the internet is fine.</p>` : null}
        <ul>${queue.map(function (j) {
          return html`<li key=${j.key} className=${'is-' + j.state}>
            <span className="st-queue-name">${j.name}</span>
            <span className="st-muted">${j.state === 'waiting' ? 'waiting' : j.state === 'unpacking' ? 'unpacking ' + j.pct + '%' : j.state === 'done' ? '✓ done' : j.state === 'error' ? '✕ ' + (j.note || 'failed') : j.pct + '%'}${j.note && j.state !== 'error' ? ' · ' + j.note : ''}</span>
            <span className="st-progress st-progress-sm"><span style=${{ width: (j.state === 'done' ? 100 : j.pct) + '%' }}></span></span>
          </li>`;
        })}</ul>
      </section>` : null}

      <div className="st-lib-grid">
        <aside className="st-lib-side">
          ${h(FolderTree, { tree: t, current: current, expanded: expanded, toggle: toggle, onOpen: open, onDrop: onDrop, counts: counts, total: items.length })}
          <button type="button" className="st-link" onClick=${newFolder}>+ New folder${current ? ' here' : ''}</button>
        </aside>

        <section className="st-lib-main">
          <div className="st-crumbs" aria-label="Address">
            <button type="button" onClick=${function () { open(0); }}>Library</button>
            ${crumbs.map(function (f) { return html`<${Fragment} key=${f.id}><span aria-hidden="true">›</span><button type="button" onClick=${function () { open(f.id); }}>${f.name}</button></${Fragment}>`; })}
            ${current ? html`<span className="st-crumb-actions"><button type="button" className="st-link" onClick=${renameFolder}>Rename</button><button type="button" className="st-link st-danger" onClick=${deleteFolder}>Delete folder</button></span>` : null}
          </div>
          ${worker && !worker.online && CFG.aiProcessing && CFG.aiProcessing !== '0' ? html`<p className="st-muted">Processing computer: ${worker.connected ? 'not running' : 'not set up'}.</p>` : null}
          <div className="st-toolbar st-toolbar-tight">
            <div className="st-seg st-tabs-lib" role="tablist">
              ${TABS.map(function (x) { return html`<button type="button" role="tab" key=${x[0]} aria-selected=${tab === x[0] ? 'true' : 'false'} className=${tab === x[0] ? 'is-on' : ''} onClick=${function () { setTab(x[0]); setSel({}); }}>${x[1]} <span className="st-muted">${tabCount(x[0])}</span></button>`; })}
            </div>
            <input type="search" className="st-search" placeholder=${current ? 'Search in this folder' : 'Search the Library'} value=${q} onChange=${function (e) { setQ(e.target.value); }} aria-label="Search" />
          </div>

          ${visibleItems.length ? html`<div className=${'st-bulk' + (selected.length ? ' is-on' : '')}>
            <label className="st-bulk-all"><input type="checkbox" checked=${shownSel > 0 && shownSel === visibleIds.length}
              ref=${function (el) { if (el) { el.indeterminate = shownSel > 0 && shownSel < visibleIds.length; } }}
              onChange=${function (e) { selectAll(e.target.checked); }} />
              ${selected.length ? html`<strong>${selected.length} selected</strong>` : html`<span>Select all ${visibleIds.length}</span>`}</label>
            ${selected.length ? html`<${Fragment}>
              ${shownSel < visibleIds.length ? html`<button type="button" className="st-link" onClick=${function () { selectAll(true); }}>Select all ${visibleIds.length}</button>` : null}
              ${h(FolderSelect, { tree: t, value: -1, placeholder: 'Move to…', onChange: moveSel, label: 'Move to folder' })}
              <button type="button" className="st-link" onClick=${renameSel}>Rename…</button>
              <details className="st-menu">
                <summary className="st-link">More</summary>
                <div>
                  <button type="button" onClick=${function (e) { e.target.closest('details').open = false; kindSel('recording'); }}>Mark as live recordings</button>
                  <button type="button" onClick=${function (e) { e.target.closest('details').open = false; kindSel('video'); }}>Mark as video lessons</button>
                </div>
              </details>
              <button type="button" className="st-link st-danger" onClick=${deleteSel}>Delete</button>
              <button type="button" className="st-link" onClick=${function () { setSel({}); }}>Clear</button>
            </${Fragment}>` : html`<span className="st-muted">Tick items to move, rename or delete many at once. Shift-click ticks a range.</span>`}
          </div>` : null}

          ${!subfolders.length && !visibleItems.length ? html`<div className="st-empty-sub">
            <h2 className="st-h2">${q ? 'Nothing found' : current ? 'This folder is empty' : 'The Library is empty'}</h2>
            ${!q ? html`<p>Drop files or folders here, or use <strong>Upload</strong>. Videos and audio go to Videos, PDFs to Booklets, text files (.txt, .md, .html) to Readings, and worksheets and pictures to Files.${tab === 'recording' ? ' Videos uploaded on this tab are filed as live recordings.' : ''}</p>` : null}
          </div>` : null}

          <ul className="st-files-list">
            ${subfolders.map(function (f) {
              return html`<li key=${'f' + f.id} className="st-file-row is-folder"
                onDragOver=${function (e) { e.preventDefault(); e.currentTarget.classList.add('is-drop'); }}
                onDragLeave=${function (e) { e.currentTarget.classList.remove('is-drop'); }}
                onDrop=${function (e) { e.preventDefault(); e.currentTarget.classList.remove('is-drop'); var d = e.dataTransfer.getData('application/x-nba'); if (d) { onDrop(JSON.parse(d), f.id); } }}>
                <span></span>
                <button type="button" className="st-file-pic" onClick=${function () { open(f.id); }} aria-label=${'Open ' + f.name}><span className="st-folder-ico is-big" aria-hidden="true"></span></button>
                <button type="button" className="st-file-main st-file-open" onClick=${function () { open(f.id); }}><strong>${f.name}</strong><span className="st-muted">${(counts[f.id] || 0) + ' item' + (counts[f.id] === 1 ? '' : 's')}${(t.kids[f.id] || []).length ? ' · ' + t.kids[f.id].length + ' folder' + (t.kids[f.id].length === 1 ? '' : 's') : ''}</span></button>
                <span></span>
              </li>`;
            })}
            ${visibleItems.map(function (i) {
              var where = tab !== 'all' || q ? t.path(i.folder).map(function (f) { return f.name; }).join(' / ') : '';
              return html`<li key=${i.id} className=${'st-file-row' + (sel[i.id] ? ' is-selected' : '')} draggable="true"
                onDragStart=${function (e) { e.dataTransfer.setData('application/x-nba', JSON.stringify({ items: sel[i.id] ? selected : [i.id] })); }}>
                <input type="checkbox" checked=${!!sel[i.id]} aria-label=${'Select ' + i.title} onClick=${function (e) { pick(i, e.target.checked, e.shiftKey); }} onChange=${function () {}} />
                <button type="button" className=${'st-file-pic st-kind-' + i.kind} onClick=${function () { openItem(i); }} aria-label=${'Open ' + i.title}>
                  ${i.thumb ? html`<img src=${i.thumb} alt="" loading="lazy" />` : html`<span aria-hidden="true">${ICON[i.kind] || '•'}</span>`}
                </button>
                <div className="st-file-main">
                  <input className="st-plain-input" defaultValue=${i.title} key=${i.title} aria-label="Title" onBlur=${function (e) { rename(i, e.target.value); }} />
                  <span className="st-muted">${meta(i)}${where ? html` · <button type="button" className="st-link" onClick=${function () { open(i.folder); }}>${where}</button>` : ''}</span>
                  <span className="st-file-status">${status(i)}${i.used_in.length ? html` <span className="st-muted">· In ${i.used_in.slice(0, 2).map(function (u) { return u.title; }).join(', ')}${i.used_in.length > 2 ? ' +' + (i.used_in.length - 2) : ''}</span>` : html` <span className="st-muted">· Not in a lesson</span>`}</span>
                </div>
                <div className="st-file-actions">
                  ${i.type === 'media' ? html`<a className="st-btn st-btn-quiet" href=${'#/video/' + i.id}>Subtitles</a>` : null}
                  ${i.kind === 'reading' ? html`<a className="st-btn st-btn-quiet" href=${'#/reading/' + i.id}>Edit</a>` : null}
                  ${i.kind === 'booklet' && i.file_url ? html`<a className="st-btn st-btn-quiet" href=${i.file_url} target="_blank" rel="noopener">Open</a>` : null}
                  <details className="st-menu">
                    <summary aria-label="More">⋯</summary>
                    <div>
                      <label className="st-menu-label">Move to ${h(FolderSelect, { tree: t, value: i.folder, onChange: function (f) { onDrop({ items: [i.id] }, f); } })}</label>
                      ${i.kind === 'video' ? html`<button type="button" onClick=${function () { act(api('library/items/' + i.id, { method: 'POST', body: { kind: 'recording' } })); }}>Mark as a live recording</button>` : null}
                      ${i.kind === 'recording' ? html`<button type="button" onClick=${function () { act(api('library/items/' + i.id, { method: 'POST', body: { kind: 'video' } })); }}>Mark as a video lesson</button>` : null}
                      <button type="button" className="st-danger" disabled=${i.used_in.length > 0} title=${i.used_in.length ? 'Used in a lesson' : ''} onClick=${function () { if (window.confirm('Delete "' + i.title + '" and its file? This cannot be undone.')) { act(api('library/items/' + i.id, { method: 'DELETE' })); } }}>Delete</button>
                    </div>
                  </details>
                </div>
              </li>`;
            })}
          </ul>
        </section>
      </div>
    </main>`;
  }

  /* ------------------------------------------------------------------ a reading */

  function Reading(props) {
    var id = props.route.id;
    var folderFromRoute = props.route.slug === 'new' && props.route.tab ? parseInt(props.route.tab, 10) || 0 : 0;
    var fs = useState(null), form = fs[0], setForm = fs[1];
    var ss = useState('idle'), save = ss[0], setSave = ss[1];
    var es = useState(''), error = es[0], setError = es[1];
    var ps = useState(''), preview = ps[0], setPreview = ps[1];
    useEffect(function () {
      if (id) { api('library/readings/' + id).then(setForm).catch(function (e) { setError(e.message); }); }
      else { setForm({ title: '', body: '', folder: folderFromRoute, used_in: [] }); }
    }, [id]);
    if (!form) { return html`<main className="st-page"><p className="st-muted">${error || 'Loading…'}</p></main>`; }
    var set = function (k, v) { var n = Object.assign({}, form); n[k] = v; setForm(n); setSave('idle'); };
    var submit = function () {
      setSave('saving'); setError('');
      api('library/readings' + (id ? '/' + id : ''), { method: 'POST', body: { title: form.title, body: form.body, folder: form.folder } })
        .then(function (r) { setSave('saved'); if (!id) { props.go('#/reading/' + r.id); } else { setForm(r); } })
        .catch(function (e) { setSave('error'); setError(e.message); });
    };
    return html`<main className="st-page st-article-edit">
      <a className="st-back" href="#/library">← Library</a>
      <section className="st-hero st-hero-small"><p className="st-eyebrow">Reading</p><h1>${id ? form.title || 'Reading' : 'New reading'}</h1>
        ${form.used_in.length ? html`<p className="st-lead">Used in ${form.used_in.map(function (u) { return u.title; }).join(', ')}. Saving changes those lessons too.</p>` : html`<p className="st-lead">Write it once; use it in any lesson with "Use a reading from the Library".</p>`}</section>
      ${error ? html`<p className="st-error">${error}</p>` : null}
      <div className="st-article-form">
        ${h(Field, { label: 'Title', wide: true }, html`<input value=${form.title} onChange=${function (e) { set('title', e.target.value); }} />`)}
        <div className="st-md">
          <div className="st-md-head"><span className="st-field-label">Text</span><span className="st-muted">Leave a blank line between paragraphs. Simple formatting such as &lt;strong&gt; and lists is kept.</span>
            <button type="button" className="st-link" onClick=${function () { setPreview(preview ? '' : form.body); }}>${preview ? 'Back to writing' : 'Preview'}</button></div>
          ${preview ? html`<div className="st-prose st-md-preview" dangerouslySetInnerHTML=${{ __html: preview.split(/\n{2,}/).map(function (p) { return /^\s*</.test(p) ? p : '<p>' + p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>'; }).join('') }}></div>`
            : html`<textarea className="st-md-text" rows="22" value=${form.body} onChange=${function (e) { set('body', e.target.value); }}></textarea>`}
        </div>
        <div className="st-article-actions">
          <button type="button" className="st-btn" onClick=${submit}>Save</button>
          <${K.SaveState} state=${save} />
        </div>
      </div>
    </main>`;
  }

  /* ------------------------------------------------------------------ the picker used in lessons */

  function LibraryPicker(props) {
    var ds = useState(null), data = ds[0], setData = ds[1];
    var cs = useState(read('nba-lib-folder', 0)), current = cs[0], setCurrent = cs[1];
    var qs = useState(''), q = qs[0], setQ = qs[1];
    useEffect(function () { api('library').then(setData); }, []);
    var t = useMemo(function () { return tree(data ? data.folders : []); }, [data]);
    var kinds = props.kinds;
    var label = kinds.indexOf('booklet') !== -1 ? 'a booklet' : kinds.indexOf('reading') !== -1 ? 'a reading' : kinds.indexOf('file') !== -1 ? 'a file' : 'a video';
    var list = !data ? [] : data.items.filter(function (i) {
      if (kinds.indexOf(i.kind) === -1 || (i.type === 'asset' && i.state !== 'ready')) { return false; }
      if (q) { return i.title.toLowerCase().indexOf(q.toLowerCase()) !== -1; }
      return !current || t.below(current).indexOf(i.folder) !== -1;
    });
    var subs = !data || q ? [] : (t.kids[current] || []).filter(function (f) { return data.items.some(function (i) { return kinds.indexOf(i.kind) !== -1 && t.below(f.id).indexOf(i.folder) !== -1; }); });
    useEffect(function () {
      var esc = function (e) { if (e.key === 'Escape') { props.onClose(); } };
      document.addEventListener('keydown', esc);
      return function () { document.removeEventListener('keydown', esc); };
    }, []);
    return html`<div className="st-modal" role="dialog" aria-modal="true" aria-label=${'Choose ' + label}>
      <div className="st-modal-box">
        <div className="st-split-head"><h2 className="st-h2">Choose ${label} from the Library</h2><button type="button" className="st-close" onClick=${props.onClose} aria-label="Close">×</button></div>
        <div className="st-crumbs">
          <button type="button" onClick=${function () { setCurrent(0); }}>Library</button>
          ${current && t.byId[current] ? t.path(current).map(function (f) { return html`<${Fragment} key=${f.id}><span aria-hidden="true">›</span><button type="button" onClick=${function () { setCurrent(f.id); }}>${f.name}</button></${Fragment}>`; }) : null}
          <input type="search" className="st-search" placeholder="Search" value=${q} onChange=${function (e) { setQ(e.target.value); }} aria-label="Search" />
        </div>
        ${!data ? html`<p className="st-muted">Loading…</p>` : null}
        <ul className="st-files-list st-pick-list">
          ${subs.map(function (f) { return html`<li key=${'f' + f.id} className="st-file-row is-folder"><span></span><button type="button" className="st-file-pic" onClick=${function () { setCurrent(f.id); }}><span className="st-folder-ico is-big" aria-hidden="true"></span></button><button type="button" className="st-file-main st-file-open" onClick=${function () { setCurrent(f.id); }}><strong>${f.name}</strong></button><span></span></li>`; })}
          ${list.map(function (i) {
            return html`<li key=${i.id} className="st-file-row">
              <span></span>
              <span className=${'st-file-pic st-kind-' + i.kind}>${i.thumb ? html`<img src=${i.thumb} alt="" loading="lazy" />` : html`<span aria-hidden="true">${ICON[i.kind] || '•'}</span>`}</span>
              <div className="st-file-main"><strong>${i.title}</strong><span className="st-muted">${KIND[i.kind]}${i.duration ? ' · ' + minutes(i.duration) : ''}${i.pages ? ' · ' + i.pages + ' pages' : ''} · ${t.path(i.folder).map(function (f) { return f.name; }).join(' / ') || 'Library'}</span></div>
              <div className="st-file-actions"><button type="button" className="st-btn" onClick=${function () { props.onPick(i); }}>Use</button></div>
            </li>`;
          })}
          ${data && !list.length && !subs.length ? html`<li className="st-muted st-pick-empty">Nothing here. Upload it in the <a href="#/library">Library</a> first.</li>` : null}
        </ul>
      </div>
    </div>`;
  }

  window.NBAStudioScreens.library = Library;
  window.NBAStudioScreens.videos = Library;
  window.NBAStudioScreens.reading = Reading;
  K.LibraryPicker = LibraryPicker;
})();
