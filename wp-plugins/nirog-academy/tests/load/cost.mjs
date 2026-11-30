// One participant, one request at a time: how long does each request take
// on the server? (No competition, so this is the pure cost of each page.)
import { Client, config, stats } from './lib.mjs';

const c = new Client();
const t0 = performance.now();
const lr = await c.login('load1', 'Load-pass-1');
console.log('login', lr.status, Math.round(performance.now() - t0) + 'ms', Object.keys(c.jar).join(','));

const lessonPage = await c.req('/courses/lesson/gyan-mudra/');
const cfg = config(lessonPage.body);
const lessonId = (lessonPage.body.match(/data-lesson="(\d+)"/) || [])[1];
const prot = await c.req('/courses/lesson/breath-awareness-protected-video-sample/');
const pcfg = JSON.parse(((prot.body.match(/class="nba-player[^"]*" data-config="([^"]+)"/) || [])[1] || '{}').replace(/&quot;/g, '"').replace(/&amp;/g, '&'));
const book = await c.req('/courses/lesson/week-1-booklet-getting-started-2/');
const bcfg = JSON.parse(((book.body.match(/data-config="([^"]+)"/) || [])[1] || '{}').replace(/&quot;/g, '"').replace(/&amp;/g, '&'));
const rest = (p, body) => c.req('/wp-json/nirog-academy/v1/' + p, { method: 'POST', body: JSON.stringify(body), headers: { 'content-type': 'application/json', 'x-wp-nonce': cfg.nonce } });

const tests = {
  'log-in page (visitor)': () => new Client().req('/courses/login/'),
  'Today': () => c.req('/courses/'),
  'Programme page': () => c.req('/courses/programme/demo-yoga-for-diabetes/'),
  'Lesson page (YouTube)': () => c.req('/courses/lesson/gyan-mudra/'),
  'Lesson page (protected video)': () => c.req('/courses/lesson/breath-awareness-protected-video-sample/'),
  'Watch-progress report (REST)': () => rest('lessons/' + lessonId + '/progress', { position: 30, duration: 160, ranges: [[0, 15]], stream: 'abc123' }),
  'Video playlist (protected)': () => c.req(new URL(pcfg.src).pathname + new URL(pcfg.src).search),
  'Booklet PDF (whole file)': () => c.req(new URL(bcfg.url).pathname + new URL(bcfg.url).search, { discard: true }),
  'Static file (CSS)': () => c.req('/wp-content/plugins/nirog-academy/assets/css/academy.css', { discard: true }),
};
for (const [name, fn] of Object.entries(tests)) {
  await fn(); // warm up
  const ms = [], codes = new Set();
  for (let i = 0; i < 25; i++) { const r = await fn(); ms.push(r.ms); codes.add(r.status); }
  const s = stats(ms);
  console.log(name.padEnd(32), 'status', [...codes].join('/'), ' median', s.p50 + 'ms', ' p95', s.p95 + 'ms');
}
