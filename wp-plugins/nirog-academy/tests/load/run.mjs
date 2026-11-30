// Realistic load: USERS participants log in over RAMP seconds, then each
// one watches a lesson (progress report every BEAT seconds) and moves to
// another page about every NAV seconds, until HOLD seconds have passed.
import { Client, config, stats } from './lib.mjs';
import { readFileSync } from 'node:fs';

const USERS = +process.env.USERS || 500;
const RAMP = +process.env.RAMP || 120;
const HOLD = +process.env.HOLD || 180;
const BEAT = +process.env.BEAT || 30;
const NAV = +process.env.NAV || 120;
const OFFSET = +process.env.OFFSET || 0;
const lessons = ['/courses/lesson/gyan-mudra/', '/courses/lesson/pran-mudra/', '/courses/lesson/reverse-diabetes-with-yoga-and-meditation/', '/courses/lesson/breath-awareness-protected-video-sample/', '/courses/lesson/welcome-to-nirog-bhumi/'];
const pages = ['/courses/', '/courses/programme/demo-yoga-for-diabetes/', '/courses/library/', '/courses/live/', '/courses/notifications/'];

const lat = {}, codes = {}, errs = {};
const note = (k, r) => {
  (lat[k] = lat[k] || []).push(r.ms);
  const ok = r.status >= 200 && r.status < 400;
  codes[k] = codes[k] || { ok: 0, bad: 0 };
  codes[k][ok ? 'ok' : 'bad']++;
  if (!ok) { const e = r.status + ' ' + (r.error || ''); errs[e] = (errs[e] || 0) + 1; }
};
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const t0 = Date.now();
const end = t0 + (RAMP + HOLD) * 1000;
let active = 0, done = 0;

function cpu() {
  const s = readFileSync('/proc/stat', 'utf8').split('\n')[0].split(/\s+/).slice(1).map(Number);
  return { idle: s[3] + s[4], total: s.reduce((a, b) => a + b, 0) };
}
// CPU used by the server's own processes (PHP, database, web server), apart
// from this load generator, as a share of all cores.
import { readdirSync } from 'node:fs';
const CORES = (await import('node:os')).cpus().length;
function procTicks() {
  const t = { php: 0, db: 0, web: 0 };
  for (const pid of readdirSync('/proc').filter((x) => /^\d+$/.test(x))) {
    try {
      const st = readFileSync('/proc/' + pid + '/stat', 'utf8');
      const comm = st.slice(st.indexOf('(') + 1, st.lastIndexOf(')'));
      const f = st.slice(st.lastIndexOf(')') + 2).split(' ');
      const ticks = +f[11] + +f[12];
      if (/php-fpm/.test(comm)) { t.php += ticks; } else if (/mysqld|mariadbd/.test(comm)) { t.db += ticks; } else if (/nginx/.test(comm)) { t.web += ticks; }
    } catch (e) { /* process ended */ }
  }
  return t;
}
const serverSamples = [];
let lastProc = procTicks(), lastProcT = Date.now();
const procSampler = setInterval(() => {
  const now = procTicks(), dt = (Date.now() - lastProcT) / 1000;
  // Recycled PHP workers take their counters with them: never below zero.
  const pct = (k) => Math.max(0, 100 * (now[k] - lastProc[k]) / 100 / dt / CORES); // 100 ticks per second
  serverSamples.push({ php: pct('php'), db: pct('db'), web: pct('web') });
  lastProc = now; lastProcT = Date.now();
}, 5000);
const cpuSamples = [];
let lastCpu = cpu();
const sampler = setInterval(() => { const c = cpu(); cpuSamples.push(100 - 100 * (c.idle - lastCpu.idle) / (c.total - lastCpu.total)); lastCpu = c; }, 2000);

async function user(i) {
  await sleep((i / USERS) * RAMP * 1000);
  const c = new Client();
  const name = 'load' + (OFFSET + i + 1);
  let r = await c.req('/courses/login/'); note('1 log-in page', r);
  const nonce = (r.body.match(/name="_nbanonce" value="([^"]+)"/) || [])[1] || '';
  r = await c.req('/courses/login/', { method: 'POST', body: new URLSearchParams({ nba_action: 'login', redirect_to: '', _nbanonce: nonce, log: name, pwd: 'Load-pass-1', rememberme: '1' }).toString(), headers: { 'content-type': 'application/x-www-form-urlencoded' } });
  note('2 log in (password check)', r);
  active++;
  r = await c.req('/courses/'); note('3 Today', r);
  let lessonUrl = lessons[i % lessons.length];
  r = await c.req(lessonUrl); note('4 lesson page', r);
  let cfg = config(r.body);
  let id = (r.body.match(/data-lesson="(\d+)"/) || [])[1];
  const stream = 's' + i + Math.random().toString(36).slice(2, 10);
  const post = (path, body) => c.req('/wp-json/nirog-academy/v1/' + path, { method: 'POST', body: JSON.stringify(body), headers: { 'content-type': 'application/json', 'x-wp-nonce': cfg ? cfg.nonce : '' } });
  r = await post('stream/claim', { stream }); note('5 playing-now report', r);
  let pos = 0, nextNav = Date.now() + NAV * 1000 * (0.5 + Math.random());
  await sleep(Math.random() * BEAT * 1000);
  while (Date.now() < end) {
    pos += BEAT;
    r = await post('lessons/' + id + '/progress', { position: pos, duration: 900, ranges: [[pos - BEAT, pos]], stream });
    note('6 watch-progress report', r);
    if (Date.now() > nextNav) {
      r = await c.req(pages[Math.floor(Math.random() * pages.length)]); note('7 other page', r);
      lessonUrl = lessons[Math.floor(Math.random() * lessons.length)];
      r = await c.req(lessonUrl); note('4 lesson page', r);
      cfg = config(r.body) || cfg; id = (r.body.match(/data-lesson="(\d+)"/) || [])[1] || id; pos = 0;
      nextNav = Date.now() + NAV * 1000 * (0.5 + Math.random());
    }
    await sleep(BEAT * 1000);
  }
  active--; done++;
}

const progress = setInterval(() => {
  const all = Object.values(codes).reduce((a, c) => a + c.ok + c.bad, 0);
  const sec = Math.round((Date.now() - t0) / 1000);
  console.log(`  t=${sec}s  people online=${active}  requests so far=${all}  server CPU ~${Math.round(cpuSamples.slice(-5).reduce((a, b) => a + b, 0) / Math.max(1, Math.min(5, cpuSamples.length)))}%`);
}, 30000);

await Promise.all(Array.from({ length: USERS }, (_, i) => user(i)));
clearInterval(progress); clearInterval(sampler); clearInterval(procSampler);
const secs = (Date.now() - t0) / 1000;
const total = Object.values(codes).reduce((a, c) => a + c.ok + c.bad, 0);
const bad = Object.values(codes).reduce((a, c) => a + c.bad, 0);
console.log(`\n${USERS} participants, ${Math.round(secs)} s, ${total} requests (${(total / secs).toFixed(1)}/s), errors ${bad} (${(100 * bad / total).toFixed(2)}%)`);
const sv = serverSamples.slice(Math.floor(RAMP / 5));
const avgOf = (k) => Math.round(sv.reduce((a, x) => a + x[k], 0) / Math.max(1, sv.length));
const peakOf = () => Math.round(Math.max(...serverSamples.map((x) => x.php + x.db + x.web)));
console.log(`server only (PHP + database + web server), share of all ${CORES} cores while everyone is online: avg ${avgOf('php') + avgOf('db') + avgOf('web')}% (PHP ${avgOf('php')}%, database ${avgOf('db')}%, web ${avgOf('web')}%), peak ${peakOf()}%`);
const steady = cpuSamples.slice(Math.floor(RAMP / 2));
console.log(`server+generator CPU while everyone is online: avg ${Math.round(steady.reduce((a, b) => a + b, 0) / Math.max(1, steady.length))}%, peak ${Math.round(Math.max(...cpuSamples))}%`);
for (const k of Object.keys(lat).sort()) {
  const s = stats(lat[k]);
  console.log(`${k.padEnd(28)} n=${String(s.n).padStart(6)}  median ${String(s.p50).padStart(5)}ms  p95 ${String(s.p95).padStart(5)}ms  p99 ${String(s.p99).padStart(5)}ms  errors ${codes[k].bad}`);
}
if (Object.keys(errs).length) { console.log('error kinds', JSON.stringify(errs)); }
