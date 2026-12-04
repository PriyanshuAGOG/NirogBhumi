/*
 * Course Studio — build a programme from JSON (Programmes → Import from JSON).
 * Ask ChatGPT or Claude with the prompt below, paste the answer, check the
 * preview (with the Library matches), and create. The programme starts as a
 * draft.
 */
(function () {
  'use strict';

  var K = window.NBAStudioKit;
  if (!K) { return; }
  var h = K.h, html = K.html, useState = K.useState, useEffect = K.useEffect, useRef = K.useRef;
  var api = K.api, Field = K.Field;
  var n = function (c, word) { return c + ' ' + word + (c === 1 ? '' : 's'); };
  var TYPE = { video: 'Video', audio: 'Audio', booklet: 'Booklet', reading: 'Reading', live: 'Live session' };

  function ImportScreen(props) {
    var js = useState(''), json = js[0], setJson = js[1];
    var ps = useState(null), plan = ps[0], setPlan = ps[1];
    var es = useState(''), error = es[0], setError = es[1];
    var bs = useState(''), busy = bs[0], setBusy = bs[1];
    var ts = useState(null), tools = ts[0], setTools = ts[1];
    var is = useState(0), into = is[0], setInto = is[1];
    var ls = useState([]), progs = ls[0], setProgs = ls[1];
    var file = useRef(null);
    useEffect(function () { api('import/prompt').then(setTools); api('programmes').then(setProgs); }, []);

    var copy = function (text, what) {
      var ok = function () { window.alert(what + ' copied.'); };
      if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(ok, function () { window.prompt('Copy this:', text); }); } else { window.prompt('Copy this:', text); }
    };
    var preview = function () {
      setError(''); setBusy('preview'); setPlan(null);
      api('import/preview', { method: 'POST', body: { json: json } }).then(setPlan, function (e) { setError(e.message); }).then(function () { setBusy(''); });
    };
    var create = function () {
      setError(''); setBusy('create');
      api('import', { method: 'POST', body: { json: json, into: into } }).then(function (r) {
        props.go('#/programme/' + r.programme + '/weeks');
      }, function (e) { setError(e.message); setBusy(''); });
    };
    var loadFile = function (f) {
      if (!f) { return; }
      var reader = new FileReader();
      reader.onload = function () { setJson(String(reader.result || '')); setPlan(null); };
      reader.readAsText(f);
    };
    var linkText = function (l) {
      var label = { video: 'video', booklet: 'booklet', reading: 'reading', download: 'download', youtube: 'YouTube' }[l.field] || l.field;
      return l.match ? html`<span className="st-ok">✓ ${label}: ${l.match.title}${l.match.score < 1 ? ' (close match for “' + l.ref + '”)' : ''}</span>`
        : html`<span className="st-warn-text">✕ ${label} “${l.ref || '—'}” not in the Library</span>`;
    };
    var itemRow = function (it, i) {
      return html`<li key=${i} className="st-import-item">
        <span className="st-tag">${TYPE[it.type] || it.type}</span>
        <strong>${it.title}</strong>${it.day !== null && it.day !== undefined ? html` <span className="st-muted">· day ${it.day}</span>` : null}
        ${it.links.length ? html`<div className="st-import-links">${it.links.map(function (l, j) { return html`<div key=${j}>${linkText(l)}</div>`; })}</div>` : null}
      </li>`;
    };

    return html`<main className="st-page">
      <a className="st-back" href="#/">← Programmes</a>
      <section className="st-hero st-hero-small"><p className="st-eyebrow">Programmes</p><h1>Import from JSON</h1>
        <p className="st-lead">Build a whole programme at once: weeks, lessons, live sessions and check-ins. Videos, booklets, readings and downloads are matched with the Library by name, so upload them to the Library first.</p></section>

      <section className="st-panel st-import-steps">
        <h2 className="st-h2">1. Ask ChatGPT or Claude</h2>
        <p className="st-muted">Copy this instruction, paste it into ChatGPT or Claude, and add your programme below it (your plan, list of lessons, or document). It answers with the JSON.</p>
        <div className="st-article-actions">
          <button type="button" className="st-btn" disabled=${!tools} onClick=${function () { copy(tools.prompt, 'The instruction'); }}>Copy the instruction</button>
          <button type="button" className="st-link" disabled=${!tools} onClick=${function () { setJson(JSON.stringify(tools.example, null, 2)); setPlan(null); }}>Try with the example</button>
        </div>
      </section>

      <section className="st-panel st-import-steps">
        <h2 className="st-h2">2. Paste the JSON</h2>
        <textarea className="st-md-text" rows="14" value=${json} placeholder='{ "programme": { "title": "…" }, "weeks": [ … ] }' onChange=${function (e) { setJson(e.target.value); setPlan(null); }}></textarea>
        <div className="st-article-actions">
          <button type="button" className="st-btn" disabled=${!json.trim() || busy} onClick=${preview}>${busy === 'preview' ? 'Checking…' : 'Check it'}</button>
          <button type="button" className="st-link" onClick=${function () { file.current.click(); }}>Or open a .json file</button>
          <input type="file" accept=".json,application/json,.txt" hidden ref=${file} onChange=${function (e) { loadFile(e.target.files[0]); e.target.value = ''; }} />
        </div>
        ${error ? html`<p className="st-error">${error}</p>` : null}
      </section>

      ${plan ? html`<section className="st-panel st-import-steps st-import-plan">
        <h2 className="st-h2">3. Check and create</h2>
        <p><strong>${plan.programme.title}</strong> — ${n(plan.weeks.length, 'week')}, ${n(plan.count.lessons, 'lesson')}, ${n(plan.count.live, 'live session')}, ${n(plan.count.checkins, 'check-in')}.
          ${plan.count.matched} Library items found${plan.count.missing ? ', ' + plan.count.missing + ' not found' : ''}.</p>
        ${plan.warnings.length ? html`<details className="st-more" open=${plan.warnings.length < 6}><summary>${plan.warnings.length} thing${plan.warnings.length === 1 ? '' : 's'} to check</summary>
          <ul className="st-import-warn">${plan.warnings.map(function (w, i) { return html`<li key=${i}>${w}</li>`; })}</ul></details>` : html`<p className="st-ok">Everything was found in the Library.</p>`}
        ${plan.weeks.map(function (w, i) {
          return html`<div key=${i} className="st-import-week"><h3 className="st-h3">Week ${i + 1} · ${w.title}</h3>
            <ol className="st-import-items">${w.items.map(itemRow)}</ol>
            ${w.checkins.map(function (c, j) { return html`<p key=${j} className="st-muted">Check-in: ${c.title} (${c.questions} questions)</p>`; })}</div>`;
        })}
        ${plan.bonus.length ? html`<div className="st-import-week"><h3 className="st-h3">Bonus</h3><ol className="st-import-items">${plan.bonus.map(itemRow)}</ol></div>` : null}
        ${h(Field, { label: 'Create as' }, html`<select value=${into} onChange=${function (e) { setInto(parseInt(e.target.value, 10)); }}>
          <option value="0">A new programme (draft)</option>
          ${progs.map(function (p) { return html`<option key=${p.id} value=${p.id}>Add these weeks to: ${p.title}</option>`; })}
        </select>`)}
        <div className="st-article-actions">
          <button type="button" className="st-btn" disabled=${busy} onClick=${create}>${busy === 'create' ? 'Creating…' : into ? 'Add the weeks' : 'Create the programme'}</button>
          <span className="st-muted">Missing items can be added afterwards in each lesson. The programme stays a draft until you publish it.</span>
        </div>
      </section>` : null}
    </main>`;
  }

  window.NBAStudioScreens['import'] = ImportScreen;
})();
