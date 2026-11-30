// Frame-time measurement for the 3D booklet: opens the reader, turns pages,
// records every animation frame and every long task (main thread blocked
// > 50 ms). CPU is throttled to imitate a mid-range phone.
const { chromium, devices } = require('playwright');
const B = (process.env.BASE || 'http://localhost:8080') + '/courses', PW = process.env.PW, BK = process.env.BK;
const THROTTLE = parseFloat(process.env.THROTTLE || '4');
const GPU = process.env.GPU || 'swiftshader';
(async () => {
  const args = GPU === 'swiftshader' ? ['--enable-unsafe-swiftshader', '--use-gl=angle', '--use-angle=swiftshader'] : [];
  const b = await chromium.launch({ args });
  const out = {};
  for (const [tag, opts] of [['phone', { ...devices['Pixel 7'] }], ['desktop', { viewport: { width: 1366, height: 768 } }]].filter(([t]) => !process.env.ONLY || t === process.env.ONLY)) {
    const ctx = await b.newContext(opts);
    const p = await ctx.newPage();
    await p.goto(B + '/login/'); await p.fill('#nba-log', 'demo-participant'); await p.fill('#nba-pwd', PW);
    await Promise.all([p.waitForNavigation(), p.click('.nba-landing-form button[type="submit"]')]);
    await p.goto(B + '/lesson/' + BK + '/');
    if ((await p.textContent('h1')).includes('Before')) { await p.check('form input[type="checkbox"]'); await Promise.all([p.waitForNavigation(), p.click('main button[type="submit"]')]); }
    const cdp = await ctx.newCDPSession(p);
    await cdp.send('Emulation.setCPUThrottlingRate', { rate: THROTTLE });
    await p.evaluate(() => {
      window.__f = []; window.__lt = [];
      const loop = (t) => { window.__f.push(t); requestAnimationFrame(loop); };
      requestAnimationFrame(loop);
      new PerformanceObserver((l) => { l.getEntries().forEach((e) => window.__lt.push(Math.round(e.duration))); }).observe({ type: 'longtask', buffered: false });
    });
    const t0 = Date.now();
    await p.click('.nba-bookhero-actions [data-open-reader]');
    await p.waitForSelector('.nba-book3d-canvas', { state: 'attached', timeout: 60000 });
    await p.waitForFunction(() => /\d/.test((document.querySelector('.nba-rd-count') || {}).textContent || ''), null, { timeout: 60000 });
    const openMs = Date.now() - t0;
    await p.waitForTimeout(5000); // arrival + cover
    // Measure only the turning phase.
    await p.evaluate(() => { window.__f = []; window.__lt = []; window.__nbaPerf = { render: [], frame: [], pdf: [] }; });
    for (let i = 0; i < 4; i++) { await p.keyboard.press('ArrowRight'); await p.waitForTimeout(1300); }
    for (let i = 0; i < 4; i++) { await p.keyboard.press('ArrowLeft'); await p.waitForTimeout(1300); }
    const r = await p.evaluate(() => {
      const f = window.__f, d = [];
      for (let i = 1; i < f.length; i++) { d.push(f[i] - f[i - 1]); }
      d.sort((a, b2) => a - b2);
      const q = (x) => d.length ? Math.round(d[Math.min(d.length - 1, Math.floor(d.length * x))]) : 0;
      const P = window.__nbaPerf || { render: [], frame: [], pdf: [] };
      const avg = (a) => a.length ? Math.round(a.reduce((x, y) => x + y, 0) / a.length) : 0;
      return { renderAvg: avg(P.render), renderMax: Math.round(Math.max(0, ...P.render)), pdf: P.pdf.slice(-12), frames: d.length, p50: q(0.5), p90: q(0.9), p99: q(0.99), max: Math.round(d[d.length - 1] || 0), over50: d.filter((x) => x > 50).length, longTasks: window.__lt.length, longest: Math.max(0, ...window.__lt) };
    });
    out[tag] = Object.assign({ openMs }, r);
    await ctx.close();
  }
  console.log(JSON.stringify(out, null, 1));
  await b.close();
})();
