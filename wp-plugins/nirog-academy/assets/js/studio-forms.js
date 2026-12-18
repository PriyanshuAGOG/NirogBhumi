/*
 * Course Studio — Check-ins: forms the programme team designs for each
 * week (Programmes → a programme → Check-ins), and their answers.
 */
(function () {
  'use strict';

  var K = window.NBAStudioKit;
  if (!K) { return; }
  var h = K.h, html = K.html, useState = K.useState, useEffect = K.useEffect, Fragment = K.Fragment;
  var CFG = K.CFG, api = K.api, Field = K.Field, Check = K.Check;

  var QTYPES = [
    ['rating', 'Rating 1–5'], ['choice', 'One choice'], ['multi', 'Several choices'], ['yesno', 'Yes / No'],
    ['scale', 'Scale 0–10'], ['text', 'Short answer'], ['long', 'Long answer'],
  ];
  var QLABEL = {}; QTYPES.forEach(function (t) { QLABEL[t[0]] = t[1]; });

  /* A starting point the team changes for each week. */
  function starter(week, n) {
    return {
      title: 'Week ' + n + ' check-in', title_hi: 'हफ़्ता ' + n + ' — आपका अनुभव', week: week, opens: 'week_done', day: 0, status: 'publish',
      intro: 'A few quick questions about this week. It takes about two minutes.', intro_hi: 'इस हफ़्ते के बारे में कुछ छोटे सवाल। लगभग दो मिनट लगेंगे।',
      questions: [
        { type: 'rating', text: 'How did this week feel overall?', text_hi: 'यह हफ़्ता कुल मिलाकर कैसा रहा?', required: true },
        { type: 'choice', text: 'Were the practices…', text_hi: 'अभ्यास कैसे लगे?', options: ['Too easy', 'Just right', 'Too hard'], options_hi: ['बहुत आसान', 'ठीक-ठाक', 'बहुत कठिन'], required: true },
        { type: 'choice', text: 'During meditation, did your mind stay in place or wander?', text_hi: 'ध्यान के दौरान आपका मन टिका रहा या भटकता रहा?', options: ['Mostly stayed', 'Wandered sometimes', 'Wandered a lot'], options_hi: ['ज़्यादातर टिका रहा', 'कभी-कभी भटका', 'बहुत भटका'], required: false },
        { type: 'choice', text: 'On how many days did you practise?', text_hi: 'आपने कितने दिन अभ्यास किया?', options: ['0–1', '2–3', '4–5', '6–7'], options_hi: ['0–1', '2–3', '4–5', '6–7'], required: true },
        { type: 'long', text: 'Anything you would like to tell us?', text_hi: 'क्या आप हमें कुछ और बताना चाहेंगे?', required: false },
      ],
    };
  }

  function opensText(f, weekName) {
    if (f.opens === 'now') { return 'Open now for everyone'; }
    if (f.opens === 'day') { return 'Opens on day ' + f.day; }
    return 'Opens after ' + (weekName || 'the week') + '’s lessons' + (f.day ? ' (at the latest on day ' + f.day + ')' : '');
  }

  /* ------------------------------------------------------------------ one question */

  function QuestionEditor(props) {
    var q = props.q;
    var hs = useState(!!(q.text_hi || (q.options_hi || []).length)), showHi = hs[0], setShowHi = hs[1];
    var set = function (k, v) { var n = Object.assign({}, q); n[k] = v; props.onChange(n); };
    var lines = function (v) { return (v || []).join('\n'); };
    var toLines = function (s) { return s.split('\n'); };
    return html`<li className="st-q">
      <div className="st-q-head">
        <span className="st-q-no">${props.n}</span>
        <select value=${q.type} onChange=${function (e) { set('type', e.target.value); }} aria-label="Question type">
          ${QTYPES.map(function (t) { return html`<option key=${t[0]} value=${t[0]}>${t[1]}</option>`; })}
        </select>
        ${h(Check, { checked: !!q.required, label: 'Must answer', onChange: function (v) { set('required', v); } })}
        <span className="st-q-tools">
          <button type="button" className="st-link" disabled=${props.first} onClick=${props.onUp} aria-label="Move up">↑</button>
          <button type="button" className="st-link" disabled=${props.last} onClick=${props.onDown} aria-label="Move down">↓</button>
          <button type="button" className="st-link st-danger" onClick=${props.onRemove}>Remove</button>
        </span>
      </div>
      ${h(Field, { label: 'Question', wide: true }, html`<input value=${q.text || ''} placeholder="For example: How did this week feel?" onChange=${function (e) { set('text', e.target.value); }} />`)}
      ${q.type === 'choice' || q.type === 'multi' ? h(Field, { label: 'Choices', help: 'One per line.', wide: true }, html`<textarea rows="4" value=${lines(q.options)} onChange=${function (e) { set('options', toLines(e.target.value)); }}></textarea>`) : null}
      ${q.type === 'rating' || q.type === 'scale' ? html`<div className="st-grid-2">
        ${h(Field, { label: q.type === 'rating' ? 'Word under 1 (optional)' : 'Meaning of 0 (optional)' }, html`<input value=${q.low || ''} onChange=${function (e) { set('low', e.target.value); }} />`)}
        ${h(Field, { label: q.type === 'rating' ? 'Word under 5 (optional)' : 'Meaning of 10 (optional)' }, html`<input value=${q.high || ''} onChange=${function (e) { set('high', e.target.value); }} />`)}
      </div>` : null}
      ${h(Field, { label: 'Small help text (optional)', wide: true }, html`<input value=${q.help || ''} onChange=${function (e) { set('help', e.target.value); }} />`)}
      <button type="button" className="st-link" onClick=${function () { setShowHi(!showHi); }}>${showHi ? 'Hide Hindi' : (q.text_hi ? 'Hindi ✓' : '+ Hindi')}</button>
      ${showHi ? html`<div className="st-q-hi">
        ${h(Field, { label: 'Question in Hindi', wide: true }, html`<input lang="hi" value=${q.text_hi || ''} onChange=${function (e) { set('text_hi', e.target.value); }} />`)}
        ${q.type === 'choice' || q.type === 'multi' ? h(Field, { label: 'Choices in Hindi', help: 'Same order, one per line.', wide: true }, html`<textarea lang="hi" rows="4" value=${lines(q.options_hi)} onChange=${function (e) { set('options_hi', toLines(e.target.value)); }}></textarea>`) : null}
      </div>` : null}
    </li>`;
  }

  /* ------------------------------------------------------------------ one form */

  function FormEditor(props) {
    var fs = useState(JSON.parse(JSON.stringify(props.form))), f = fs[0], setF = fs[1];
    var ss = useState('idle'), save = ss[0], setSave = ss[1];
    var es = useState(''), error = es[0], setError = es[1];
    var set = function (k, v) { var n = Object.assign({}, f); n[k] = v; setF(n); setSave('idle'); };
    var setQ = function (i, q) { var list = f.questions.slice(); list[i] = q; set('questions', list); };
    var moveQ = function (i, d) { var list = f.questions.slice(); var x = list.splice(i, 1)[0]; list.splice(i + d, 0, x); set('questions', list); };
    var addQ = function (type) { set('questions', f.questions.concat([{ type: type, text: '', required: false, options: type === 'choice' || type === 'multi' ? ['', ''] : undefined }])); };
    var submit = function () {
      setSave('saving'); setError('');
      var body = Object.assign({}, f, { questions: f.questions.map(function (q) { return Object.assign({}, q, { options: (q.options || []).filter(Boolean), options_hi: (q.options_hi || []).filter(Boolean) }); }) });
      api(f.id ? 'forms/' + f.id : 'programmes/' + props.prog.id + '/forms', { method: 'POST', body: body })
        .then(function (r) {
          var fresh = r.forms.filter(function (x) { return x.id === r.id; })[0];
          if (fresh) { setF(JSON.parse(JSON.stringify(fresh))); }
          setSave('saved'); props.onSaved(r.forms);
        }, function (e) { setSave('error'); setError(e.message); });
    };
    var copyAll = function () {
      if (!f.id) { return; }
      api('forms/' + f.id + '/copy-to-weeks', { method: 'POST' }).then(function (r) { window.alert(r.made ? 'Copied to ' + r.made + ' week' + (r.made === 1 ? '' : 's') + '. Change each copy as you like.' : 'Every week already has a check-in.'); props.onSaved(r.forms); });
    };
    var remove = function () {
      if (!window.confirm('Delete this check-in' + (f.responses ? ' and its ' + f.responses + ' answers' : '') + '?')) { return; }
      api('forms/' + f.id, { method: 'DELETE' }).then(function (r) { props.onSaved(r.forms); props.onClose(); });
    };
    return html`<section className="st-form-editor">
      <div className="st-split-head"><h2 className="st-h2">${f.id ? 'Edit check-in' : 'New check-in'}</h2><button type="button" className="st-link" onClick=${props.onClose}>← All check-ins</button></div>
      ${error ? html`<p className="st-error">${error}</p>` : null}
      <div className="st-grid-2">
        ${h(Field, { label: 'Title' }, html`<input value=${f.title} onChange=${function (e) { set('title', e.target.value); }} />`)}
        ${h(Field, { label: 'Week' }, html`<select value=${f.week} onChange=${function (e) { set('week', parseInt(e.target.value, 10)); }}>
          <option value="0">Whole programme</option>
          ${props.prog.weeks.map(function (w, i) { return html`<option key=${w.id} value=${w.id}>Week ${i + 1}${w.title ? ' · ' + w.title : ''}</option>`; })}
        </select>`)}
      </div>
      <div className="st-choice-cards st-choice-3" role="radiogroup" aria-label="When it opens">
        <button type="button" role="radio" aria-checked=${f.opens === 'now'} className=${'st-choice' + (f.opens === 'now' ? ' is-on' : '')} onClick=${function () { set('opens', 'now'); }}>
          <strong>Open now</strong><span>Open for everyone enrolled, whatever they have finished. Switch it back any time.</span></button>
        <button type="button" role="radio" aria-checked=${f.opens === 'week_done'} className=${'st-choice' + (f.opens === 'week_done' ? ' is-on' : '')} onClick=${function () { set('opens', 'week_done'); }}>
          <strong>After the week's lessons</strong><span>Opens when a person has finished every lesson of the week${f.week ? '' : ' (of the programme)'}.</span></button>
        <button type="button" role="radio" aria-checked=${f.opens === 'day'} className=${'st-choice' + (f.opens === 'day' ? ' is-on' : '')} onClick=${function () { set('opens', 'day'); }}>
          <strong>On a day</strong><span>Opens on a set day after each person starts, for everyone.</span></button>
      </div>
      ${f.opens === 'now' ? null : h(Field, { label: f.opens === 'day' ? 'Day' : 'Open at the latest on day (optional)', help: f.opens === 'day' ? 'Day 6 = six days after the start.' : 'Leave 0 to wait for the lessons to be finished.' }, html`<input type="number" min="0" value=${f.day} onChange=${function (e) { set('day', parseInt(e.target.value || '0', 10)); }} />`)}
      ${h(Field, { label: 'A line above the questions (optional)', wide: true }, html`<textarea rows="2" value=${f.intro} onChange=${function (e) { set('intro', e.target.value); }}></textarea>`)}
      <details className="st-more"><summary>Title and intro in Hindi ${f.title_hi ? '✓' : ''}</summary>
        ${h(Field, { label: 'Title in Hindi', wide: true }, html`<input lang="hi" value=${f.title_hi} onChange=${function (e) { set('title_hi', e.target.value); }} />`)}
        ${h(Field, { label: 'Intro in Hindi', wide: true }, html`<textarea lang="hi" rows="2" value=${f.intro_hi} onChange=${function (e) { set('intro_hi', e.target.value); }}></textarea>`)}
      </details>

      <h3 className="st-h3">Questions</h3>
      <ol className="st-qs">
        ${f.questions.map(function (q, i) {
          return h(QuestionEditor, { key: i + (q.id || ''), q: q, n: i + 1, first: i === 0, last: i === f.questions.length - 1,
            onChange: function (nq) { setQ(i, nq); }, onUp: function () { moveQ(i, -1); }, onDown: function () { moveQ(i, 1); },
            onRemove: function () { set('questions', f.questions.filter(function (x, j) { return j !== i; })); } });
        })}
      </ol>
      <div className="st-add-q"><span className="st-muted">Add a question:</span>
        ${QTYPES.map(function (t) { return html`<button type="button" key=${t[0]} className="st-btn st-btn-quiet" onClick=${function () { addQ(t[0]); }}>${t[1]}</button>`; })}
      </div>

      ${h(K.Toggle, { on: f.status !== 'draft', onLabel: 'Live — participants get it when it opens', offLabel: 'Draft — not shown to participants', onChange: function (on) { set('status', on ? 'publish' : 'draft'); } })}
      <div className="st-article-actions">
        <button type="button" className="st-btn" onClick=${submit}>Save</button>
        <${K.SaveState} state=${save} />
        ${f.id && f.url ? html`<a className="st-link" href=${f.url} target="_blank" rel="noopener">See it as participants do ↗</a>` : null}
        ${f.id ? html`<button type="button" className="st-link" onClick=${copyAll}>Copy to every week without a check-in</button>` : null}
        ${f.id ? html`<button type="button" className="st-link st-danger" onClick=${remove}>Delete</button>` : null}
      </div>
    </section>`;
  }

  /* ------------------------------------------------------------------ answers */

  function Results(props) {
    var rs = useState(null), r = rs[0], setR = rs[1];
    useEffect(function () { api('forms/' + props.id + '/results').then(setR); }, [props.id]);
    if (!r) { return html`<p className="st-muted">Loading…</p>`; }
    var csv = CFG.rest + 'forms/' + props.id + '/export?_wpnonce=' + encodeURIComponent(CFG.nonce);
    var bar = function (n, total) { return html`<span className="st-bar"><span style=${{ width: (total ? Math.round(100 * n / total) : 0) + '%' }}></span></span>`; };
    return html`<section className="st-results-view">
      <div className="st-split-head"><h2 className="st-h2">${r.form.title}</h2><button type="button" className="st-link" onClick=${props.onClose}>← All check-ins</button></div>
      <p className="st-muted">${r.responses} ${r.responses === 1 ? 'person has' : 'people have'} answered. <a href=${csv}>Download all answers (spreadsheet)</a></p>
      ${r.questions.map(function (q, i) {
        return html`<div key=${q.id} className="st-result">
          <h3 className="st-h3">${i + 1}. ${q.text} <span className="st-muted">${q.answered} answers</span></h3>
          ${q.average !== undefined && q.average !== null ? html`<p><strong>Average ${q.average}</strong> ${q.type === 'rating' ? 'of 5' : 'of 10'}</p>` : null}
          ${q.counts && q.options ? html`<ul className="st-bars">${q.options.map(function (o, j) { return html`<li key=${j}><span>${o}</span>${bar(q.counts[j] || 0, q.answered)}<span>${q.counts[j] || 0}</span></li>`; })}</ul>` : null}
          ${q.counts && !q.options ? html`<ul className="st-bars">${Object.keys(q.counts).map(function (k) { return html`<li key=${k}><span>${k === 'yes' ? 'Yes' : k === 'no' ? 'No' : k}</span>${bar(q.counts[k], q.answered)}<span>${q.counts[k]}</span></li>`; })}</ul>` : null}
          ${q.texts ? (q.texts.length ? html`<ul className="st-texts">${q.texts.map(function (t, j) { return html`<li key=${j}><p>${t.text}</p><span className="st-muted">${t.name} · ${t.date}</span></li>`; })}</ul>` : html`<p className="st-muted">No written answers yet.</p>`) : null}
        </div>`;
      })}
    </section>`;
  }

  /* ------------------------------------------------------------------ the tab in a programme */

  function CheckinsTab(props) {
    var prog = props.prog;
    var ls = useState(null), list = ls[0], setList = ls[1];
    var es = useState(null), editing = es[0], setEditing = es[1];
    var rs = useState(0), results = rs[0], setResults = rs[1];
    useEffect(function () { api('programmes/' + prog.id + '/forms').then(setList); }, [prog.id]);
    if (!list) { return html`<p className="st-muted">Loading…</p>`; }
    if (editing) {
      return h(FormEditor, { key: 'editor', form: editing, prog: prog, onClose: function () { setEditing(null); },
        onSaved: function (forms) { setList(forms); } });
    }
    if (results) { return h(Results, { id: results, onClose: function () { setResults(0); } }); }
    var groups = prog.weeks.map(function (w, i) { return { id: w.id, name: 'Week ' + (i + 1) + (w.title ? ' · ' + w.title : ''), n: i + 1 }; }).concat([{ id: 0, name: 'Whole programme', n: 0 }]);
    return html`<section className="st-checkins">
      <p className="st-muted">Design a short check-in for each week: how the week felt, whether it was hard enough, how meditation went, anything you want to know. Participants see it on their Today page and in the week when it opens, and get a notification. Start from the suggested questions and change them for each week.</p>
      ${groups.map(function (g) {
        var forms = list.filter(function (f) { return f.week === g.id; });
        if (!g.id && !forms.length) { return null; }
        return html`<div key=${g.id} className="st-checkin-week">
          <h3 className="st-h3">${g.name}</h3>
          ${forms.map(function (f) {
            return html`<div key=${f.id} className="st-checkin-row">
              <div><strong>${f.title}</strong> ${f.status === 'draft' ? html`<span className="st-tag">Draft</span>` : null}
                <span className="st-muted">${f.questions.length} questions · ${opensText(f, 'this week')} · ${f.responses} answered</span></div>
              <div className="st-row-actions">
                <button type="button" className=${'st-btn ' + (f.opens === 'now' ? 'st-btn-quiet' : '')} title=${f.opens === 'now' ? 'Go back to opening after the lessons or on the day you set' : 'Open this check-in for everyone enrolled right now'}
                  onClick=${function () {
                    var now = f.opens !== 'now';
                    if (now && !window.confirm('Open "' + f.title + '" for everyone enrolled now? They will get a notification.')) { return; }
                    api('forms/' + f.id, { method: 'POST', body: Object.assign({}, f, { opens: now ? 'now' : (f.day ? 'day' : 'week_done') }) }).then(function (r) { setList(r.forms); });
                  }}>${f.opens === 'now' ? 'Close early access' : 'Open now'}</button>
                <button type="button" className="st-btn st-btn-quiet" onClick=${function () { setResults(f.id); }}>Answers</button>
                <button type="button" className="st-btn st-btn-quiet" onClick=${function () { setEditing(f); }}>Edit</button>
              </div>
            </div>`;
          })}
          <button type="button" className="st-link" onClick=${function () { setEditing(starter(g.id, g.n || 1)); }}>+ Add a check-in${g.id ? ' for this week' : ''}</button>
        </div>`;
      })}
    </section>`;
  }

  /* ------------------------------------------------------------------ all programmes */

  function CheckinsScreen() {
    var ps = useState(null), progs = ps[0], setProgs = ps[1];
    useEffect(function () {
      api('programmes').then(function (list) {
        return Promise.all(list.map(function (p) { return api('programmes/' + p.id + '/forms').then(function (f) { return Object.assign({}, p, { forms: f }); }); }));
      }).then(setProgs);
    }, []);
    return html`<main className="st-page">
      <section className="st-hero st-hero-small"><p className="st-eyebrow">Feedback</p><h1>Check-ins</h1>
        <p className="st-lead">Weekly forms you design for each programme, and what participants answered. To add or change one, open the programme and its Check-ins tab.</p></section>
      ${!progs ? html`<p className="st-muted">Loading…</p>` : progs.map(function (p) {
        return html`<section key=${p.id} className="st-checkin-week">
          <div className="st-split-head"><h2 className="st-h2">${p.title}</h2><a className="st-btn st-btn-quiet" href=${'#/programme/' + p.id + '/checkins'}>Design check-ins</a></div>
          ${p.forms.length ? p.forms.map(function (f) {
            return html`<div key=${f.id} className="st-checkin-row"><div><strong>${f.title}</strong><span className="st-muted">${f.responses} answered · ${f.questions.length} questions</span></div>
              <a className="st-link" href=${'#/programme/' + p.id + '/checkins'}>Answers →</a></div>`;
          }) : html`<p className="st-muted">No check-ins yet.</p>`}
        </section>`;
      })}
      <p className="st-muted">Questions participants asked under lessons before version 1.11 are still in <a href=${CFG.links.feedback}>Courses → Questions & feedback</a>.</p>
    </main>`;
  }

  K.CheckinsTab = CheckinsTab;
  window.NBAStudioScreens.checkins = CheckinsScreen;
})();
