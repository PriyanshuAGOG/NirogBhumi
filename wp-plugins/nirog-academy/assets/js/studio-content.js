/*
 * Course Studio — Wording and Help centre.
 *
 * Wording: every sentence participants read, by screen, in English and
 * Hindi. Your version replaces the built-in one; clear it to go back.
 *
 * Help centre: articles for participants (the Help page of the courses)
 * and for the team (read here). Built-in guides can be edited or hidden;
 * your own articles can be added. Written in simple Markdown.
 */
(function () {
  'use strict';

  var K = window.NBAStudioKit;
  if (!K) { return; }
  var h = K.h, html = K.html, useState = K.useState, useEffect = K.useEffect, useRef = K.useRef, useMemo = K.useMemo, Fragment = K.Fragment;
  var CFG = K.CFG, api = K.api, Field = K.Field, Check = K.Check, SaveState = K.SaveState;

  /* ------------------------------------------------------------------ wording */

  function WordingRow(props) {
    var it = props.item;
    var lang = props.lang;
    var original = lang === 'en' ? it.text : it.hi;
    var custom = lang === 'en' ? it.en_custom : it.hi_custom;
    var vs = useState(custom), value = vs[0], setValue = vs[1];
    var changed = value.trim() !== '' && value.trim() !== original;
    var markers = (it.text.match(/%(\d+\$)?[sdf]/g) || []);
    return html`<li className=${'st-word' + (changed ? ' is-changed' : '') + (props.error ? ' has-error' : '')}>
      <div className="st-word-orig">
        <span className="st-line-lang">${lang === 'en' ? 'Built-in English' : 'Built-in Hindi'}</span>
        <p lang=${lang}>${original || html`<em className="st-muted">No Hindi yet — the English is shown</em>`}</p>
        ${lang === 'hi' ? html`<p className="st-muted st-word-en">${it.text}</p>` : null}
      </div>
      <div className="st-word-edit">
        <span className="st-line-lang">Your wording ${changed ? html`<span className="st-tag st-tag-reading">changed</span>` : null}</span>
        <textarea lang=${lang} rows=${Math.max(1, Math.ceil(((value || original || '').length) / 70))} placeholder="Leave empty to keep the built-in text" value=${value}
          onChange=${function (e) { setValue(e.target.value); props.onChange(it.text, lang, e.target.value); }}></textarea>
        ${markers.length ? html`<span className="st-field-help">Keep ${markers.join(' ')} — it is replaced by a name, date or number.</span>` : null}
        ${props.error ? html`<span className="st-error">${props.error}</span>` : null}
        ${changed ? html`<button type="button" className="st-link" onClick=${function () { setValue(''); props.onChange(it.text, lang, ''); }}>Back to the built-in text</button>` : null}
      </div>
    </li>`;
  }

  function Wording() {
    var gs = useState(null), groups = gs[0], setGroups = gs[1];
    var cs = useState(''), current = cs[0], setCurrent = cs[1];
    var ls = useState('en'), lang = ls[0], setLang = ls[1];
    var qs = useState(''), q = qs[0], setQ = qs[1];
    var os = useState(false), onlyChanged = os[0], setOnlyChanged = os[1];
    var ss = useState('idle'), save = ss[0], setSave = ss[1];
    var es = useState({}), errors = es[0], setErrors = es[1];
    var pending = useRef({});
    var timer = useRef(null);

    useEffect(function () { api('wording').then(function (g) { setGroups(g); setCurrent(g[0] ? g[0].key : ''); }); }, []);

    var flush = function () {
      var changes = Object.keys(pending.current).map(function (k) { return pending.current[k]; });
      pending.current = {};
      if (!changes.length) { return; }
      setSave('saving');
      api('wording', { method: 'POST', body: { changes: changes } }).then(function (r) {
        var errs = {};
        (r.errors || []).forEach(function (e) { errs[e.lang + '|' + e.text] = e.message; });
        setErrors(function (old) {
          var next = Object.assign({}, old);
          changes.forEach(function (c) { delete next[c.lang + '|' + c.text]; });
          return Object.assign(next, errs);
        });
        setSave(r.errors && r.errors.length ? 'error' : 'saved');
        // Keep the list in step, so "changed" counts are right.
        setGroups(function (old) {
          return old.map(function (g) {
            return Object.assign({}, g, { items: g.items.map(function (it) {
              var c = changes.filter(function (x) { return x.text === it.text && !errs[x.lang + '|' + x.text]; });
              if (!c.length) { return it; }
              var copy = Object.assign({}, it);
              c.forEach(function (x) { copy[x.lang + '_custom'] = x.value.trim() === (x.lang === 'en' ? it.text : it.hi) ? '' : x.value.trim(); });
              return copy;
            }) });
          });
        });
      }).catch(function () { setSave('error'); });
    };
    var change = function (text, l, value) {
      pending.current[l + '|' + text] = { text: text, lang: l, value: value };
      setSave('saving');
      clearTimeout(timer.current);
      timer.current = setTimeout(flush, 900);
    };

    if (!groups) { return html`<main className="st-page"><p className="st-muted">Loading…</p></main>`; }
    var needle = q.trim().toLowerCase();
    var matches = function (it) {
      if (onlyChanged && !it.en_custom && !it.hi_custom) { return false; }
      if (!needle) { return true; }
      return (it.text + ' ' + it.hi + ' ' + it.en_custom + ' ' + it.hi_custom).toLowerCase().indexOf(needle) !== -1;
    };
    var searching = needle || onlyChanged;
    var visible = groups.map(function (g) { return Object.assign({}, g, { items: g.items.filter(matches) }); })
      .filter(function (g) { return searching ? g.items.length : g.key === current; });
    var changedIn = function (g) { return g.items.filter(function (it) { return it.en_custom || it.hi_custom; }).length; };

    return html`<main className="st-page">
      <section className="st-hero st-hero-small">
        <p className="st-eyebrow">What participants read</p>
        <h1>Wording</h1>
        <p className="st-lead">Change any sentence on the course pages and in emails, in English and Hindi. Your wording replaces the built-in text and is kept when the plugin is updated. Lesson and programme texts are edited in Programmes.</p>
      </section>
      <div className="st-toolbar">
        <div className="st-seg" role="group" aria-label="Language">
          <button type="button" className=${lang === 'en' ? 'is-on' : ''} onClick=${function () { setLang('en'); }}>English</button>
          <button type="button" className=${lang === 'hi' ? 'is-on' : ''} onClick=${function () { setLang('hi'); }}>हिन्दी</button>
        </div>
        <div className="st-toolbar-right">
          ${h(Check, { checked: onlyChanged, label: 'Only what we changed', onChange: setOnlyChanged })}
          <input type="search" className="st-search" placeholder="Search all sentences" value=${q} onChange=${function (e) { setQ(e.target.value); }} aria-label="Search all sentences" />
          <${SaveState} state=${save} />
        </div>
      </div>
      <div className="st-twocol">
        <nav className="st-sidenav" aria-label="Screens">
          ${groups.map(function (g) {
            var n = changedIn(g);
            return html`<button type="button" key=${g.key} className=${!searching && current === g.key ? 'is-on' : ''} onClick=${function () { setQ(''); setOnlyChanged(false); setCurrent(g.key); }}>
              <span>${g.label}</span><span className="st-muted">${n ? n + ' changed' : g.items.length}</span></button>`;
          })}
        </nav>
        <div>
          ${!visible.length ? html`<p className="st-empty-week">Nothing found.</p>` : null}
          ${visible.map(function (g) {
            return html`<section key=${g.key + lang} className="st-word-group">
              ${searching ? html`<h2 className="st-h2">${g.label}</h2>` : null}
              <ul className="st-words">${g.items.map(function (it) {
                return h(WordingRow, { key: lang + it.text, item: it, lang: lang, onChange: change, error: errors[lang + '|' + it.text] });
              })}</ul>
            </section>`;
          })}
        </div>
      </div>
    </main>`;
  }

  /* ------------------------------------------------------------------ help centre: list */

  var AUD = { participant: 'For participants', admin: 'For the team' };

  function HelpCentre(props) {
    var ds = useState(null), data = ds[0], setData = ds[1];
    var as = useState(props.route.slug === 'admin' ? 'admin' : 'participant'), aud = as[0], setAud = as[1];
    var qs = useState(''), q = qs[0], setQ = qs[1];
    var load = function () { api('docs').then(setData); };
    useEffect(load, []);
    var toggle = function (d) {
      api('docs/' + aud + '/' + d.slug + '/hidden', { method: 'POST', body: { hidden: !d.hidden } }).then(load);
    };
    if (!data) { return html`<main className="st-page"><p className="st-muted">Loading…</p></main>`; }
    var list = data[aud].filter(function (d) { return !q || (d.title + ' ' + d.summary).toLowerCase().indexOf(q.toLowerCase()) !== -1; });
    var sections = [];
    list.forEach(function (d) {
      var s = sections.filter(function (x) { return x.name === d.category; })[0];
      if (!s) { s = { name: d.category, items: [] }; sections.push(s); }
      s.items.push(d);
    });
    var badge = { builtin: null, edited: ['Edited', 'reading'], custom: ['Yours', 'live'] };

    return html`<main className="st-page">
      <section className="st-hero st-hero-small st-hero-row">
        <div><p className="st-eyebrow">Guides</p><h1>Help centre</h1>
          <p className="st-lead">${aud === 'participant'
            ? html`Articles participants find under Help on the course pages (<a href=${data.helpUrl} target="_blank" rel="noopener">open it ↗</a>). Edit any of them, hide what you do not need, or add your own.`
            : 'How to run the courses: for everyone in the team. Read them here, and add your own team procedures.'}</p></div>
        <div className="st-hero-actions"><a className="st-btn" href=${'#/article/new/' + aud}>New article</a></div>
      </section>
      <div className="st-toolbar">
        <div className="st-seg" role="group" aria-label="Readers">
          ${['participant', 'admin'].map(function (a) { return html`<button type="button" key=${a} className=${aud === a ? 'is-on' : ''} onClick=${function () { setAud(a); window.history.replaceState(null, '', '#/help/' + a); }}>${AUD[a]} <span className="st-muted">${data[a].length}</span></button>`; })}
        </div>
        <input type="search" className="st-search" placeholder="Search articles" value=${q} onChange=${function (e) { setQ(e.target.value); }} aria-label="Search articles" />
      </div>
      ${sections.map(function (s) {
        return html`<section key=${s.name} className="st-doc-section">
          <h2 className="st-eyebrow">${s.name}</h2>
          <ul className="st-docs">${s.items.map(function (d) {
            var b = badge[d.source];
            return html`<li key=${d.slug} className=${d.hidden ? 'is-hidden' : ''}>
              <a className="st-doc-main" href=${'#/article/' + d.slug + '/' + aud}>
                <strong>${d.title}</strong>${b ? html` <span className=${'st-tag st-tag-' + b[1]}>${b[0]}</span>` : null}${d.hidden ? html` <span className="st-tag">Hidden</span>` : null}
                ${d.summary ? html`<span className="st-muted">${d.summary}</span>` : null}
              </a>
              <div className="st-doc-actions">
                <a className="st-link" href=${'#/article/' + d.slug + '/' + aud + '?edit=1'}>Edit</a>
                <button type="button" className="st-link" onClick=${function () { toggle(d); }}>${d.hidden ? 'Show' : 'Hide'}</button>
              </div>
            </li>`;
          })}</ul>
        </section>`;
      })}
    </main>`;
  }

  /* ------------------------------------------------------------------ help centre: one article */

  function Article(props) {
    var slug = props.route.slug;
    var aud = props.route.tab === 'admin' ? 'admin' : 'participant';
    var isNew = slug === 'new';
    var ds = useState(null), doc = ds[0], setDoc = ds[1];
    var fs = useState(null), form = fs[0], setForm = fs[1];
    var ms = useState(isNew || /[?&]edit=1/.test(window.location.hash)), editing = ms[0], setEditing = ms[1];
    var ps = useState(''), preview = ps[0], setPreview = ps[1];
    var ss = useState('idle'), save = ss[0], setSave = ss[1];
    var es = useState(''), error = es[0], setError = es[1];
    var cs = useState([]), cats = cs[0], setCats = cs[1];
    var hs = useState(false), showHi = hs[0], setShowHi = hs[1];

    var fill = function (d) {
      setDoc(d);
      setForm({ title: d.title_en || d.title, summary: d.summary_en || '', category: d.category, order: d.order, body: d.body, title_hi: d.title_hi, summary_hi: d.summary_hi, body_hi: d.body_hi, hidden: d.hidden });
      setShowHi(!!(d.title_hi || d.body_hi));
    };
    useEffect(function () {
      api('docs').then(function (all) {
        var names = (all.categories[aud] || []).slice();
        all[aud].forEach(function (d) { if (names.indexOf(d.category) === -1) { names.push(d.category); } });
        setCats(names);
        if (isNew) { setForm({ title: '', summary: '', category: names[0] || '', order: 100, body: '', title_hi: '', summary_hi: '', body_hi: '', hidden: false }); }
      });
      if (!isNew) { api('docs/' + aud + '/' + slug).then(fill).catch(function (e) { setError(e.message); }); }
    }, [slug, aud]);

    var set = function (k, v) { setForm(Object.assign({}, form, (function () { var o = {}; o[k] = v; return o; })())); setSave('idle'); };
    var submit = function () {
      setSave('saving'); setError('');
      api('docs/' + aud, { method: 'POST', body: Object.assign({ slug: isNew ? '' : slug }, form) }).then(function (d) {
        setSave('saved');
        if (isNew) { props.go('#/article/' + d.slug + '/' + aud); return; }
        fill(d); setEditing(false);
      }).catch(function (e) { setSave('error'); setError(e.message); });
    };
    var reset = function () {
      if (!window.confirm(doc.source === 'edited' ? 'Go back to the original built-in article? Your version is deleted.' : 'Delete this article?')) { return; }
      api('docs/' + aud + '/' + slug, { method: 'DELETE' }).then(function () {
        if (doc.source === 'edited') { api('docs/' + aud + '/' + slug).then(fill); setEditing(false); } else { props.go('#/help/' + aud); }
      });
    };
    var showPreview = function () {
      api('docs/preview', { method: 'POST', body: { body: form.body } }).then(function (r) { setPreview(r.html); });
    };

    if (error && !form) { return html`<main className="st-page"><a className="st-back" href=${'#/help/' + aud}>← Help centre</a><p className="st-error">${error}</p></main>`; }
    if (!form || (!isNew && !doc)) { return html`<main className="st-page"><p className="st-muted">Loading…</p></main>`; }

    if (!editing) {
      return html`<main className="st-page st-article">
        <a className="st-back" href=${'#/help/' + aud}>← Help centre · ${AUD[aud]}</a>
        <section className="st-hero st-hero-small st-hero-row">
          <div><p className="st-eyebrow">${doc.category}${doc.hidden ? ' · hidden' : ''}</p><h1>${doc.title}</h1>${doc.summary ? html`<p className="st-lead">${doc.summary}</p>` : null}</div>
          <div className="st-hero-actions">
            <button type="button" className="st-btn st-btn-quiet" onClick=${function () { setEditing(true); }}>Edit</button>
            ${aud === 'participant' ? html`<a className="st-btn st-btn-quiet" href=${CFG.helpUrl + doc.slug + '/'} target="_blank" rel="noopener">As participants see it ↗</a>` : null}
          </div>
        </section>
        <div className="st-prose" dangerouslySetInnerHTML=${{ __html: doc.html }}></div>
        ${doc.updated ? html`<p className="st-muted">Last updated ${doc.updated}${doc.source === 'builtin' ? ' (built-in guide)' : ''}</p>` : null}
      </main>`;
    }

    return html`<main className="st-page st-article-edit">
      <a className="st-back" href=${isNew ? '#/help/' + aud : '#/article/' + slug + '/' + aud}>← ${isNew ? 'Help centre' : 'Back to the article'}</a>
      <section className="st-hero st-hero-small">
        <p className="st-eyebrow">${AUD[aud]}${doc && doc.source === 'builtin' ? ' · built-in guide' : ''}</p>
        <h1>${isNew ? 'New article' : 'Edit article'}</h1>
        ${doc && doc.source === 'builtin' ? html`<p className="st-lead">Saving keeps your version; plugin updates will not overwrite it. You can always go back to the original.</p>` : null}
      </section>
      ${error ? html`<p className="st-error">${error}</p>` : null}
      <div className="st-article-form">
        ${h(Field, { label: 'Title', wide: true }, html`<input value=${form.title} onChange=${function (e) { set('title', e.target.value); }} />`)}
        ${h(Field, { label: 'One-line summary', help: 'Shown in the list.', wide: true }, html`<input value=${form.summary} onChange=${function (e) { set('summary', e.target.value); }} />`)}
        <div className="st-grid-2">
          ${h(Field, { label: 'Section' }, html`<input list="st-cats" value=${form.category} onChange=${function (e) { set('category', e.target.value); }} />`)}
          <datalist id="st-cats">${cats.map(function (c) { return html`<option key=${c} value=${c} />`; })}</datalist>
          ${h(Field, { label: 'Position in the section', help: 'Smaller numbers come first.' }, html`<input type="number" value=${form.order} onChange=${function (e) { set('order', parseInt(e.target.value || '100', 10)); }} />`)}
        </div>
        <div className="st-md">
          <div className="st-md-head"><span className="st-field-label">Article</span>
            <span className="st-muted"># Heading · **bold** · - list · 1. steps · [link](https://…) · | table |</span>
            <button type="button" className="st-link" onClick=${preview ? function () { setPreview(''); } : showPreview}>${preview ? 'Back to writing' : 'Preview'}</button></div>
          ${preview ? html`<div className="st-prose st-md-preview" dangerouslySetInnerHTML=${{ __html: preview }}></div>`
            : html`<textarea className="st-md-text" rows="22" value=${form.body} onChange=${function (e) { set('body', e.target.value); }}></textarea>`}
        </div>
        ${aud === 'participant' ? html`<details className="st-more" open=${showHi}>
          <summary>Hindi version ${form.title_hi || form.body_hi ? '(written)' : '(optional — otherwise the English is shown)'}</summary>
          ${h(Field, { label: 'Title in Hindi', wide: true }, html`<input lang="hi" value=${form.title_hi} onChange=${function (e) { set('title_hi', e.target.value); }} />`)}
          ${h(Field, { label: 'Summary in Hindi', wide: true }, html`<input lang="hi" value=${form.summary_hi} onChange=${function (e) { set('summary_hi', e.target.value); }} />`)}
          ${h(Field, { label: 'Article in Hindi', wide: true }, html`<textarea lang="hi" className="st-md-text" rows="16" value=${form.body_hi} onChange=${function (e) { set('body_hi', e.target.value); }}></textarea>`)}
        </details>` : null}
        ${h(Check, { checked: form.hidden, label: 'Hidden (only the team can see it here)', onChange: function (v) { set('hidden', v); } })}
        <div className="st-article-actions">
          <button type="button" className="st-btn" onClick=${submit}>Save</button>
          <${SaveState} state=${save} />
          ${doc && doc.source === 'edited' ? html`<button type="button" className="st-link st-danger" onClick=${reset}>Back to the original</button>` : null}
          ${doc && doc.source === 'custom' ? html`<button type="button" className="st-link st-danger" onClick=${reset}>Delete article</button>` : null}
        </div>
      </div>
    </main>`;
  }

  window.NBAStudioScreens.wording = Wording;
  window.NBAStudioScreens.help = HelpCentre;
  window.NBAStudioScreens.article = Article;
})();
