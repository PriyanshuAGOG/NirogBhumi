// Small HTTP client with a cookie jar for the load tests.
import { Agent, setGlobalDispatcher } from 'undici';
setGlobalDispatcher(new Agent({ connections: 4096, pipelining: 1, keepAliveTimeout: 30000, connect: { timeout: 60000 }, headersTimeout: 120000, bodyTimeout: 120000 }));

export const BASE = process.env.BASE || 'http://localhost:8080';

export class Client {
  constructor() { this.jar = {}; }
  cookieHeader() { return Object.entries(this.jar).map(([k, v]) => k + '=' + v).join('; '); }
  store(res) {
    const set = res.headers.getSetCookie ? res.headers.getSetCookie() : [];
    for (const c of set) {
      const [pair] = c.split(';');
      const i = pair.indexOf('=');
      const k = pair.slice(0, i).trim(), v = pair.slice(i + 1).trim();
      if (/expires=Thu, 01 Jan 1970|Max-Age=0|=deleted/i.test(c) || v === '') { delete this.jar[k]; } else { this.jar[k] = v; }
    }
  }
  async req(path, opts = {}) {
    const t0 = performance.now();
    const headers = Object.assign({ cookie: this.cookieHeader(), 'user-agent': 'Mozilla/5.0 (Linux; Android 13) LoadTest' }, opts.headers || {});
    let res, body = '';
    try {
      res = await fetch(BASE + path, { method: opts.method || 'GET', headers, body: opts.body, redirect: 'manual' });
      this.store(res);
      body = opts.discard ? (await res.arrayBuffer(), '') : await res.text();
    } catch (e) {
      return { status: 0, ms: performance.now() - t0, body: '', error: String(e.cause || e).slice(0, 120) };
    }
    return { status: res.status, ms: performance.now() - t0, body, location: res.headers.get('location') };
  }
  async login(user, pass) {
    const page = await this.req('/courses/login/');
    const nonce = (page.body.match(/name="_nbanonce" value="([^"]+)"/) || [])[1];
    const form = new URLSearchParams({ nba_action: 'login', redirect_to: '', _nbanonce: nonce || '', log: user, pwd: pass, rememberme: '1' });
    const r = await this.req('/courses/login/', { method: 'POST', body: form.toString(), headers: { 'content-type': 'application/x-www-form-urlencoded' } });
    // Follow the redirect once so the device is registered on first visit.
    if (r.location) { const loc = new URL(r.location, BASE); await this.req(loc.pathname + loc.search); }
    return r;
  }
}

export function config(html) {
  const m = html.match(/var NBA = (\{.*?\});<\/script>/s);
  return m ? JSON.parse(m[1]) : null;
}

export function stats(arr) {
  const d = arr.slice().sort((a, b) => a - b);
  const q = (x) => d.length ? Math.round(d[Math.min(d.length - 1, Math.floor(d.length * x))]) : 0;
  return { n: d.length, p50: q(0.5), p90: q(0.9), p95: q(0.95), p99: q(0.99), max: Math.round(d[d.length - 1] || 0) };
}
