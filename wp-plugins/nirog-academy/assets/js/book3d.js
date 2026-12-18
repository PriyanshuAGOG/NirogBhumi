/*
 * Nirog Bhumi Courses — 3D booklet.
 *
 * A booklet (PDF) shown as a real book: it glides in sideways, the cover
 * opens, and pages curl over the spine when turned — by tapping, dragging a
 * page with a finger or the mouse, or the arrow keys. Paper sounds are made
 * in the browser (no audio files). On phones the camera frames one page at
 * a time. The magnifier zooms into the page; drag (or pinch) to move around.
 *
 * Pages are drawn by PDF.js into canvases and used as textures; only pages
 * near the open spread are drawn, sharper when zoomed.
 *
 * Usage: createBook({ host, pdf, total, ratio, resume, onPages,
 * onEnd, onTurn, sound }) → { next, prev, toggleZoom, zoomed, setSound,
 * destroy }.
 */
import * as THREE from '../vendor/three/three.module.min.js?ver=0.160.1';

const W = 1;                 // page width (world units)
const SEG = 36;              // segments across a page (for the curl)
const T = 0.0055;            // visual thickness of one leaf
const FOV = 26;

const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
const smooth = (t) => t * t * (3 - 2 * t);
const easeOut = (t) => 1 - Math.pow(1 - t, 3);

/* ------------------------------------------------------------------ sound */

class Paper {
  constructor() { this.ctx = null; this.noise = null; this.on = true; this.sample = null; this.loading = false; }
  ensure() {
    if (!this.ctx) {
      const AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) { return null; }
      this.ctx = new AC();
      const len = Math.floor(this.ctx.sampleRate * 0.8);
      this.noise = this.ctx.createBuffer(1, len, this.ctx.sampleRate);
      const d = this.noise.getChannelData(0);
      let last = 0;
      for (let i = 0; i < len; i++) { d[i] = Math.random() * 2 - 1; } // plain white noise: paper is airy, not rumbly
    }
    if (this.ctx.state === 'suspended') { this.ctx.resume().catch(() => {}); }
    this.load();
    return this.ctx;
  }
  burst({ dur, freq, q, gain, attack, type = 'bandpass', sweep = 1, delay = 0 }) {
    const ctx = this.ensure();
    if (!ctx || !this.on) { return; }
    const t0 = ctx.currentTime + delay;
    const src = ctx.createBufferSource();
    src.buffer = this.noise;
    src.playbackRate.value = 0.85 + Math.random() * 0.3;
    const f = ctx.createBiquadFilter();
    f.type = type; f.Q.value = q;
    f.frequency.setValueAtTime(freq, t0);
    f.frequency.exponentialRampToValueAtTime(Math.max(80, freq * sweep), t0 + dur);
    const g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, t0);
    g.gain.exponentialRampToValueAtTime(gain, t0 + attack);
    g.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
    src.connect(f).connect(g).connect(ctx.destination);
    src.start(t0, Math.random() * 0.3);
    src.stop(t0 + dur + 0.05);
  }
  /** Loads the recorded page turn once; until it arrives (or if it cannot load) the soft generated sound is used. */
  load() {
    if (this.sample || this.loading || !this.ctx) { return; }
    this.loading = true;
    fetch(new URL('../audio/page-turn.mp3', import.meta.url))
      .then((r) => (r.ok ? r.arrayBuffer() : Promise.reject()))
      .then((b) => new Promise((ok, no) => this.ctx.decodeAudioData(b, ok, no)))
      .then((buf) => { this.sample = buf; })
      .catch(() => {});
  }
  /** A real recorded page turn (CC0, see assets/audio/CREDITS.txt), slightly varied each time. */
  turn(strength = 1) {
    const ctx = this.ensure();
    if (!ctx || !this.on) { return; }
    const s = clamp(strength, 0.3, 1.2);
    if (this.sample) {
      const src = ctx.createBufferSource();
      src.buffer = this.sample;
      src.playbackRate.value = 0.94 + Math.random() * 0.14;
      const g = ctx.createGain();
      g.gain.value = 0.55 * s * (0.85 + Math.random() * 0.3);
      src.connect(g).connect(ctx.destination);
      src.start();
      return;
    }
    // Fallback while the recording loads: one soft paper "fff".
    const t0 = ctx.currentTime;
    const dur = 0.28;
    const src = ctx.createBufferSource();
    src.buffer = this.noise;
    const bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.Q.value = 0.7;
    bp.frequency.setValueAtTime(3200, t0);
    bp.frequency.exponentialRampToValueAtTime(1800, t0 + dur);
    const g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, t0);
    g.gain.exponentialRampToValueAtTime(0.09 * s, t0 + 0.05);
    g.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
    src.connect(bp).connect(g).connect(ctx.destination);
    src.start(t0, Math.random() * 0.3);
    src.stop(t0 + dur + 0.05);
  }
  /** The page settling on the others: a tiny dry tap. */
  flop(strength = 1) {
    if (this.sample) { return; }
    this.burst({ dur: 0.07, freq: 700, q: 0.8, gain: 0.04 * clamp(strength, 0.3, 1), attack: 0.003, type: 'lowpass', sweep: 0.6 });
  }
  /** Very light tick: page lifted at the edge, or the camera moving to the other page. */
  tick() { this.burst({ dur: 0.07, freq: 3800, q: 2, gain: 0.03, attack: 0.004 }); }
  /** The book arriving. */
  whoosh() { this.burst({ dur: 0.6, freq: 900, q: 0.5, gain: 0.07, attack: 0.18, type: 'lowpass', sweep: 0.5 }); }
}

/* ------------------------------------------------------------------ book */

export function createBook(opts) {
  const host = opts.host;
  const pdf = opts.pdf;
  const total = opts.total;
  const H = W * opts.ratio;
  const L = Math.ceil(total / 2);                 // leaves
  // With an odd page count the last leaf has a blank back: stop before it.
  const maxK = total % 2 === 0 ? L : L - 1;
  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const sound = new Paper();
  sound.on = opts.sound !== false;

  // Phones have very dense screens: drawing every physical pixel costs a lot
  // and is not visible on a moving page. Cap the resolution, skip MSAA where
  // the screen is dense anyway, and lower it further if frames are slow.
  const deviceRatio = window.devicePixelRatio || 1;
  // Sharp while reading (still pages), lighter while a page moves.
  let readRatio = Math.min(deviceRatio, 2);
  let moveRatio = Math.min(readRatio, window.innerWidth < 820 ? 1.25 : 1.5);
  let pixelRatio = readRatio;
  const renderer = new THREE.WebGLRenderer({ antialias: deviceRatio < 1.5, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(pixelRatio);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.setClearColor(0x000000, 0);
  host.appendChild(renderer.domElement);
  renderer.domElement.className = 'nba-book3d-canvas';
  const maxTex = Math.min(4096, renderer.capabilities.maxTextureSize || 2048);
  const aniso = renderer.capabilities.getMaxAnisotropy ? renderer.capabilities.getMaxAnisotropy() : 1;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(FOV, 1, 0.05, 50);
  // Bright, soft light: flat paper reads as white; curls get gentle shading.
  scene.add(new THREE.HemisphereLight(0xffffff, 0xf3ead8, 2.1));
  const key = new THREE.DirectionalLight(0xfffaf0, 1.15);
  key.position.set(-0.6, 1.4, 4);
  scene.add(key);

  // The whole book leans back a little, like a book held in front of you.
  const book = new THREE.Group();
  scene.add(book);
  const shelf = new THREE.Group();          // offset left/right when closed
  book.add(shelf);

  // Soft shadow behind the book.
  const shadowTex = (() => {
    const c = document.createElement('canvas'); c.width = c.height = 256;
    const g = c.getContext('2d');
    const r = g.createRadialGradient(128, 128, 10, 128, 128, 128);
    r.addColorStop(0, 'rgba(40,35,25,0.32)'); r.addColorStop(0.6, 'rgba(40,35,25,0.12)'); r.addColorStop(1, 'rgba(40,35,25,0)');
    g.fillStyle = r; g.fillRect(0, 0, 256, 256);
    return new THREE.CanvasTexture(c);
  })();
  const shadow = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false }));
  shadow.position.set(0.06, -0.08, -0.18);
  book.add(shadow);

  // Page-edge texture for the stack sides.
  const edgeTex = (() => {
    const c = document.createElement('canvas'); c.width = 8; c.height = 128;
    const g = c.getContext('2d');
    g.fillStyle = '#f2ecdd'; g.fillRect(0, 0, 8, 128);
    for (let y = 0; y < 128; y += 3) { g.fillStyle = 'rgba(120,105,80,' + (0.08 + Math.random() * 0.12) + ')'; g.fillRect(0, y, 8, 1); }
    const t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; return t;
  })();
  const paperColor = new THREE.Color(0xfbf8f1);
  const coverColor = new THREE.Color(opts.coverColor || 0x4f6b55);

  const makeBlock = () => {
    const edge = new THREE.MeshLambertMaterial({ map: edgeTex });
    const top = new THREE.MeshLambertMaterial({ color: paperColor });
    const back = new THREE.MeshLambertMaterial({ color: coverColor });
    // Box faces: +x, -x, +y, -y, +z, -z
    const m = new THREE.Mesh(new THREE.BoxGeometry(1, 1, 1), [edge, edge, edge, edge, top, back]);
    m.visible = false;
    shelf.add(m);
    return m;
  };
  const rightBlock = makeBlock();
  const leftBlock = makeBlock();

  /* ---------- textures */
  const tex = {};            // page -> { t: Texture, h: px }
  let drawing = false;
  let gatePages = [1];       // pages that must be ready before the book arrives

  function drawPage(n, hpx) {
    return pdf.getPage(n).then((pg) => {
      const unit = pg.getViewport({ scale: 1 });
      const scale = hpx / unit.height;
      const vp = pg.getViewport({ scale });
      const c = document.createElement('canvas');
      c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
      const g = c.getContext('2d');
      g.fillStyle = '#ffffff'; g.fillRect(0, 0, c.width, c.height);
      task = pg.render({ canvasContext: g, viewport: vp, annotationMode: 0 });
      return task.promise.then(() => {
        // A soft shadow in the gutter, on the spine side of the page.
        const spineLeft = n % 2 === 1;          // odd pages sit on the right
        const gw = c.width * 0.07;
        const gr = g.createLinearGradient(spineLeft ? 0 : c.width, 0, spineLeft ? gw : c.width - gw, 0);
        gr.addColorStop(0, 'rgba(60,50,35,0.16)'); gr.addColorStop(1, 'rgba(60,50,35,0)');
        g.fillStyle = gr; g.fillRect(spineLeft ? 0 : c.width - gw, 0, gw, c.height);
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        t.anisotropy = aniso;
        t.generateMipmaps = true;
        t.minFilter = THREE.LinearMipmapLinearFilter;
        return t;
      });
    });
  }
  // Pages are drawn by PDF.js on the main thread, which can take a few
  // hundred milliseconds for a page full of photos. So:
  //  - nothing is drawn while a page is turning or the camera moves; a
  //    drawing in progress is cancelled when a turn starts and redone later;
  //  - quick, smaller versions of the next pages are drawn first (so they are
  //    ready before the reader gets there), sharp versions afterwards.
  // Priority: 0 = visible page (quick), 1 = coming pages (quick), 2 = sharp.
  const jobs = {};             // page -> { hpx, pri }
  let task = null, animating = false, stillSince = 0, sharpTimer = 0;
  function want(n, hpx, pri = 1) {
    if (n < 1 || n > total) { return; }
    hpx = clamp(Math.round(hpx), 256, maxTex);
    if (tex[n] && tex[n].h >= hpx * 0.9) { return; }
    const j = jobs[n];
    if (j && j.hpx >= hpx * 0.9) { j.pri = Math.min(j.pri, pri); return; }
    jobs[n] = { hpx: Math.max(hpx, j ? j.hpx : 0), pri: Math.min(pri, j ? j.pri : 9) };
    schedule();
  }
  let idleHandle = 0;
  function schedule() {
    if (drawing || idleHandle || destroyed) { return; }
    const go = () => { idleHandle = 0; pump(); };
    idleHandle = window.requestIdleCallback ? window.requestIdleCallback(go, { timeout: 250 }) : setTimeout(go, 40);
  }
  function pump() {
    if (drawing || destroyed) { return; }
    if (animating) { return; }              // frame() calls schedule() when motion stops
    const keys = Object.keys(jobs).map(Number);
    if (!keys.length) { return; }
    const focusPage = 2 * k + 1;
    keys.sort((x, y) => (jobs[x].pri - jobs[y].pri) || (Math.abs(x - focusPage) - Math.abs(y - focusPage)));
    const n = keys[0];
    const job = jobs[n];
    // Sharp versions wait until the reader has stopped on a page for a
    // moment, so quick page turns are never slowed down by them.
    const still = performance.now() - stillSince;
    if (job.pri >= 2 && still < 700) {
      clearTimeout(sharpTimer);
      sharpTimer = setTimeout(schedule, 720 - still);
      return;
    }
    delete jobs[n];
    if (tex[n] && tex[n].h >= job.hpx * 0.9) { schedule(); return; }
    drawing = true;
    drawPage(n, job.hpx).then((t) => {
      if (!t || !t.image || !t.image.width) { if (t) { t.dispose(); } return; }
      if (tex[n] && tex[n].h > job.hpx) { t.dispose(); return; }
      if (tex[n]) { tex[n].t.dispose(); }
      tex[n] = { t, h: job.hpx };
      applyTextures();
      dirty = true;
      kick();
    }).catch(() => {
      // Cancelled because a turn started: put it back.
      if (!destroyed && (!jobs[n] || jobs[n].hpx < job.hpx)) { jobs[n] = job; }
    }).then(() => { drawing = false; task = null; schedule(); });
  }
  function interruptDrawing() {
    if (task) { try { task.cancel(); } catch (e) { /* already done */ } }
  }
  function dropFar() {
    Object.keys(tex).forEach((key2) => {
      const n = parseInt(key2, 10);
      if (Math.abs(n - (2 * k + 1)) > 8) { tex[n].t.dispose(); delete tex[n]; }
    });
  }

  /* ---------- leaves */
  const leaves = [];
  for (let i = 0; i < L; i++) {
    const geo = new THREE.PlaneGeometry(W, H, SEG, 1);
    geo.translate(W / 2, 0, 0);
    const front = new THREE.MeshLambertMaterial({ color: 0xffffff, side: THREE.FrontSide });
    const back = new THREE.MeshLambertMaterial({ color: 0xffffff, side: THREE.BackSide });
    const mf = new THREE.Mesh(geo, front);
    const mb = new THREE.Mesh(geo, back);
    const g = new THREE.Group();
    g.add(mf); g.add(mb);
    shelf.add(g);
    leaves.push({
      i, geo, front, back, group: g,
      theta: 0, target: 0, vel: 0, dir: 1, dragging: false, lift: 0,
      hard: i === 0 || (i === L - 1 && L > 2 && total % 2 === 0),
      frontPage: 2 * i + 1, backPage: 2 * i + 2 <= total ? 2 * i + 2 : 0,
      shape: -1,
    });
  }

  function applyTextures() {
    leaves.forEach((lf) => {
      const f = tex[lf.frontPage];
      if (f && lf.front.map !== f.t) { lf.front.map = f.t; lf.front.needsUpdate = true; }
      if (lf.backPage) {
        const b = tex[lf.backPage];
        if (b) {
          if (!lf.back.userData.src || lf.back.userData.src !== b.t) {
            // The back face is seen mirrored; flip the image back.
            const t2 = new THREE.CanvasTexture(b.t.image);
            t2.colorSpace = THREE.SRGBColorSpace; t2.anisotropy = aniso;
            t2.minFilter = THREE.LinearMipmapLinearFilter;
            t2.wrapS = THREE.RepeatWrapping; t2.repeat.x = -1; t2.offset.x = 1;
            if (lf.back.map) { lf.back.map.dispose(); }
            lf.back.map = t2; lf.back.userData.src = b.t; lf.back.needsUpdate = true;
          }
        }
      }
    });
  }

  /** Bend a leaf: θ is the turn (0 = flat on the right, π = flat on the left). */
  function shapeLeaf(lf) {
    const th = lf.theta;
    const lifted = th > 0.0005 && th < Math.PI - 0.0005;
    const curl = lf.hard ? 0 : (lf.dragging ? 1.15 : 0.85);
    const key3 = Math.round(th * 2000) + ':' + lf.dir + ':' + (lf.dragging ? 1 : 0);
    if (key3 === lf.shape) { return; }
    lf.shape = key3;
    const pos = lf.geo.attributes.position;
    const xs = [0], zs = [0];
    const dx = W / SEG;
    for (let c = 1; c <= SEG; c++) {
      const s = (c - 0.5) / SEG;
      let a = th;
      if (lifted) { a += lf.dir * curl * Math.sin(th) * Math.pow(s, 1.7); }
      a = clamp(a, -0.02, Math.PI + 0.02);
      xs[c] = xs[c - 1] + Math.cos(a) * dx;
      zs[c] = zs[c - 1] + Math.sin(a) * dx;
    }
    for (let row = 0; row <= 1; row++) {
      for (let c = 0; c <= SEG; c++) {
        const idx = row * (SEG + 1) + c;
        pos.setX(idx, xs[c]);
        pos.setZ(idx, zs[c]);
      }
    }
    pos.needsUpdate = true;
    lf.geo.computeVertexNormals();
    lf.geo.computeBoundingSphere();
  }

  /* ---------- state */
  let k = 0;                  // leaves turned (target π)
  let focus = 'right';        // phone: which page the camera frames
  let zoom = 1, zoomTarget = 1, panX = 0, panY = 0;
  let dirty = true, raf = 0, destroyed = false;
  let arrive = reduce ? 1 : 0, arriveStart = 0;
  const openedAt = performance.now();
  let shelfX = -W / 2, camX = 0, camY = 0, camD = 4;
  let size = { w: 1, h: 1 };
  const portrait = () => size.w / size.h < 0.85;

  function layoutStacks() {
    const near = new Set();
    for (let i = k - 2; i <= k + 1; i++) { if (i >= 0 && i < L) { near.add(i); } }
    leaves.forEach((lf) => {
      const moving = Math.abs(lf.theta - lf.target) > 0.0008 || lf.dragging || Math.abs(lf.vel) > 0.001;
      const show = near.has(lf.i) || moving;
      lf.group.visible = show;
      if (!show) { return; }
      const onLeft = lf.target > Math.PI / 2;
      const rank = onLeft ? (k - 1 - lf.i) : (lf.i - k);
      const zRest = -Math.max(0, rank) * T;
      const t = lf.theta / Math.PI;
      const zr = -Math.max(0, lf.i - k) * T, zl = -Math.max(0, k - 1 - lf.i) * T;
      lf.group.position.z = moving ? (zr * (1 - smooth(t)) + zl * smooth(t)) + 0.0015 : zRest;
      lf.group.renderOrder = moving ? 3 : 2 - Math.max(0, rank);
      shapeLeaf(lf);
    });
    const rightCount = Math.max(0, L - k - 2);
    const leftCount = Math.max(0, k - 2);
    const blk = (m, count, side) => {
      const th = Math.max(count * T, 0.004);
      m.visible = count > 0 || (side > 0 ? L - k > 0 : k > 0);
      m.scale.set(W, H, th);
      m.position.set(side * W / 2, 0, -2 * T - th / 2);
    };
    blk(rightBlock, rightCount, 1);
    blk(leftBlock, leftCount, -1);
  }

  function spread() {
    // A booklet with an odd number of pages has a blank back on its last leaf.
    const left = k >= 1 && 2 * k <= total ? 2 * k : 0;
    const right = 2 * k + 1 <= total ? 2 * k + 1 : 0;
    if (!left && !right) { return { left: 0, right: total }; }
    return { left, right };
  }

  function wantNear() {
    const pagePx = (size.h * 0.86) * readRatio;
    const z = Math.max(zoom, zoomTarget);
    const sharp = clamp(pagePx * (z > 1.05 ? Math.min(z, 2.6) : 1), 512, maxTex);
    const quick = Math.min(sharp, 900);
    const sp = spread();
    [sp.left, sp.right].forEach((n) => { if (n) { want(n, quick, 0); } });
    // The reader usually goes forward: prepare more pages ahead than behind.
    for (let n = 2 * k - 2; n <= 2 * k + 6; n++) { want(n, quick, 1); }
    [sp.left, sp.right].forEach((n) => { if (n) { want(n, sharp, 2); } });
  }

  let lastReported = '', reportedOnce = false;
  function report() {
    const sp = spread();
    const key4 = sp.left + '-' + sp.right + '-' + (portrait() ? focus : '');
    if (key4 === lastReported) { return; }
    lastReported = key4;
    let first = sp.left || sp.right, last = sp.right || sp.left;
    if (portrait() && sp.left && sp.right) { first = last = focus === 'left' ? sp.left : sp.right; }
    if (opts.onPages) { opts.onPages(first, last, k === 0 ? 'closed' : (k >= L ? 'end' : 'open')); }
    if (last >= total && opts.onEnd) { opts.onEnd(); }
  }

  function turnTo(newK, strength = 1) {
    newK = clamp(newK, 0, maxK);
    if (newK === k) { return false; }
    const forward = newK > k;
    if (forward) {
      for (let i = k; i < newK; i++) { const lf = leaves[i]; lf.target = Math.PI; lf.dir = 1; }
    } else {
      for (let i = newK; i < k; i++) { const lf = leaves[i]; lf.target = 0; lf.dir = -1; }
    }
    k = newK;
    interruptDrawing();
    focus = forward ? (k >= L ? 'left' : (k === 0 ? 'right' : 'left')) : (k === 0 ? 'right' : 'right');
    sound.turn(strength);
    dropFar();
    wantNear();
    report();
    dirty = true;
    kick();
    return true;
  }

  function next() {
    if (zoom > 1.05) { return; }
    if (portrait() && k > 0 && k < L && focus === 'left' && spread().right) { focus = 'right'; sound.tick(); dirty = true; kick(); report(); return; }
    turnTo(k + 1);
  }
  function prev() {
    if (zoom > 1.05) { return; }
    if (portrait() && k > 0 && focus === 'right' && spread().left) { focus = 'left'; sound.tick(); dirty = true; kick(); report(); return; }
    if (turnTo(k - 1) && portrait()) { focus = k === 0 ? 'right' : 'right'; }
  }

  /* ---------- camera */
  function fitCamera(dt) {
    const aspect = size.w / size.h;
    const closed = k === 0 || k >= L;
    const shelfTarget = k === 0 ? -W / 2 : (k >= L ? W / 2 : 0);
    shelfX += (shelfTarget - shelfX) * Math.min(1, dt * 6);
    shelf.position.x = shelfX;
    const tanH = Math.tan((FOV * Math.PI / 180) / 2);
    let wantW, centerX = 0;
    if (portrait()) {
      wantW = W * 1.1;
      if (!closed) { centerX = focus === 'left' ? -W / 2 : W / 2; }
    } else {
      wantW = closed ? W * 1.35 : W * 2.16;
    }
    const wantH = H * (portrait() ? 1.08 : 1.14);
    const dH = (wantH / 2) / tanH;
    const dW = (wantW / 2) / (tanH * aspect);
    const base = Math.max(dH, dW);
    zoom += (zoomTarget - zoom) * Math.min(1, dt * 8);
    const d = base / zoom;
    const maxPanX = zoom > 1.01 ? (W * (portrait() || closed ? 0.5 : 1) - (d * tanH * aspect)) : 0;
    const maxPanY = zoom > 1.01 ? (H / 2 - d * tanH) : 0;
    panX = clamp(panX, -Math.max(0, maxPanX), Math.max(0, maxPanX));
    panY = clamp(panY, -Math.max(0, maxPanY), Math.max(0, maxPanY));
    const tx = centerX + (zoom > 1.01 ? panX : 0);
    const ty = zoom > 1.01 ? panY : 0;
    const f = Math.min(1, dt * 7);
    camX += (tx - camX) * f; camY += (ty - camY) * f; camD += (d - camD) * f;
    camera.position.set(camX, camY - 0.04 * (1 / zoom), camD);
    camera.lookAt(camX, camY, 0);
    const still = Math.abs(tx - camX) < 0.0005 && Math.abs(ty - camY) < 0.0005 && Math.abs(d - camD) < 0.0005 && Math.abs(shelfTarget - shelfX) < 0.0005 && Math.abs(zoomTarget - zoom) < 0.001;
    return !still;
  }

  function resize() {
    const r = host.getBoundingClientRect();
    size = { w: Math.max(1, r.width), h: Math.max(1, r.height) };
    renderer.setSize(size.w, size.h, false);
    renderer.domElement.style.width = size.w + 'px';
    renderer.domElement.style.height = size.h + 'px';
    camera.aspect = size.w / size.h;
    camera.updateProjectionMatrix();
    shadow.scale.set(W * 2.6, H * 1.25, 1);
    wantNear();
    dirty = true;
    kick();
  }

  /* ---------- animation */
  let lastT = 0;
  const slow = [];
  function setRatio(r) {
    if (Math.abs(r - pixelRatio) < 0.01) { return; }
    pixelRatio = r;
    renderer.setPixelRatio(r);
    renderer.setSize(size.w, size.h, false);
  }
  function frame(now) {
    raf = 0;
    if (destroyed) { return; }
    const dt = Math.min(0.05, (now - (lastT || now)) / 1000) || 0.016;
    lastT = now;
    let busy = false;

    // Arrival: the closed book glides in from the side, turning to face you.
    if (arrive < 1 && !arriveStart && gatePages.some((n) => !tex[n]) && now - openedAt < 4000) {
      book.visible = false;
      kick();
      return;
    }
    book.visible = true;
    if (arrive < 1) {
      if (!arriveStart) { arriveStart = now; sound.whoosh(); }
      arrive = Math.min(1, (now - arriveStart) / 1300);
      const e = easeOut(arrive);
      book.position.set((1 - e) * 2.6, (1 - e) * -0.25, (1 - e) * -0.8);
      book.rotation.set(-0.16 * e + (1 - e) * 0.05, (1 - e) * -1.15, (1 - e) * 0.18);
      busy = true;
      if (arrive >= 1) { arrived(); }
    } else {
      book.position.set(0, 0, 0);
      book.rotation.set(-0.16 + (portrait() ? 0.1 : 0), 0, 0);
    }

    // Leaves: spring towards their target; a soft landing sound.
    leaves.forEach((lf) => {
      if (lf.dragging) { busy = true; return; }
      const goal = lf.target + lf.lift;
      const diff = goal - lf.theta;
      if (Math.abs(diff) < 0.0006 && Math.abs(lf.vel) < 0.002) {
        if (lf.theta !== goal) { lf.theta = goal; dirty = true; }
        lf.vel = 0;
        if (lf.landing) { lf.landing = false; sound.flop(0.7); }
        return;
      }
      const K = reduce ? 180 : 52, D = reduce ? 26 : 12.5;
      lf.vel += (diff * K - lf.vel * D) * dt;
      lf.theta += lf.vel * dt;
      lf.theta = clamp(lf.theta, -0.02, Math.PI + 0.02);
      lf.landing = Math.abs(diff) > 0.3 || lf.landing;
      busy = true; dirty = true;
    });

    if (fitCamera(dt)) { busy = true; dirty = true; }
    if (dirty || busy) {
      layoutStacks();
      renderer.render(scene, camera);
      dirty = false;
    }
    // Slow device: draw fewer pixels while moving (never below 1 per CSS pixel).
    if (busy && lastT && dt > 0) {
      slow.push(dt);
      if (slow.length > 24) { slow.shift(); }
      const avg = slow.reduce((x, y) => x + y, 0) / slow.length;
      if (slow.length === 24 && avg > 0.028 && moveRatio > 1) {
        moveRatio = Math.max(1, moveRatio * 0.8);
        setRatio(moveRatio);
        slow.length = 0;
      }
    }
    const wasAnimating = animating;
    animating = busy;
    if (!wasAnimating && busy) { setRatio(moveRatio); }
    if (wasAnimating && !busy) {
      stillSince = performance.now();
      // Still again: draw the page sharply for reading.
      setRatio(readRatio);
      layoutStacks();
      renderer.render(scene, camera);
      schedule();
    }
    if (!reportedOnce) { reportedOnce = true; report(); }
    if (busy) { kick(); }
  }
  function kick() { if (!raf && !destroyed) { raf = requestAnimationFrame(frame); } }

  /* ---------- input */
  const el = renderer.domElement;
  el.style.touchAction = 'none';
  const pointers = new Map();
  let gesture = null;           // { type: 'tap'|'turn'|'pan'|'pinch', ... }
  let lastTap = 0;

  function spineScreenX() {
    const v = new THREE.Vector3(0, 0, 0);
    shelf.localToWorld(v);
    v.project(camera);
    return (v.x * 0.5 + 0.5) * size.w;
  }
  function pageScreenWidth() {
    const a = new THREE.Vector3(0, 0, 0), b = new THREE.Vector3(W, 0, 0);
    shelf.localToWorld(a); shelf.localToWorld(b);
    a.project(camera); b.project(camera);
    return Math.abs(b.x - a.x) * 0.5 * size.w;
  }
  const localX = (e) => e.clientX - el.getBoundingClientRect().left;
  const localY = (e) => e.clientY - el.getBoundingClientRect().top;

  el.addEventListener('pointerdown', (e) => {
    sound.ensure();
    el.setPointerCapture(e.pointerId);
    pointers.set(e.pointerId, { x: localX(e), y: localY(e) });
    if (pointers.size === 2) {
      const [p1, p2] = [...pointers.values()];
      gesture = { type: 'pinch', d0: Math.hypot(p1.x - p2.x, p1.y - p2.y), z0: zoomTarget };
      return;
    }
    gesture = { type: 'tap', x0: localX(e), y0: localY(e), t0: performance.now(), panX0: panX, panY0: panY };
  });

  el.addEventListener('pointermove', (e) => {
    const p = pointers.get(e.pointerId);
    const x = localX(e), y = localY(e);
    if (!p) {
      // Desktop hover: lift the page corner a little near the edges.
      if (e.pointerType === 'mouse' && zoom < 1.05 && !portrait()) {
        const sx = spineScreenX(), pw = pageScreenWidth();
        const nearRight = k < maxK && x > sx + pw * 0.82 && x < sx + pw * 1.04;
        const nearLeft = k > 0 && x < sx - pw * 0.82 && x > sx - pw * 1.04;
        leaves.forEach((lf) => { lf.lift = 0; });
        if (nearRight && !leaves[k].hard) { leaves[k].lift = 0.16; }
        if (nearLeft && !leaves[k - 1].hard) { leaves[k - 1].lift = -0.16; }
        el.style.cursor = nearRight || nearLeft ? 'grab' : (zoom > 1.05 ? 'move' : 'default');
        kick();
      }
      return;
    }
    p.x = x; p.y = y;
    if (!gesture) { return; }
    if (gesture.type === 'pinch' && pointers.size >= 2) {
      const [p1, p2] = [...pointers.values()];
      const d = Math.hypot(p1.x - p2.x, p1.y - p2.y);
      zoomTarget = clamp(gesture.z0 * d / Math.max(1, gesture.d0), 1, 4);
      wantNear(); kick();
      return;
    }
    const dx = x - gesture.x0, dy = y - gesture.y0;
    if (gesture.type === 'tap' && Math.hypot(dx, dy) > 8) {
      if (zoom > 1.05) {
        gesture.type = 'pan';
      } else if (Math.abs(dx) > Math.abs(dy)) {
        const sx = spineScreenX();
        const forward = dx < 0;
        const idx = forward ? k : k - 1;
        if (idx >= 0 && idx < maxK + (forward ? 0 : 1) && (forward ? gesture.x0 > sx - 4 || portrait() : gesture.x0 < sx + 4 || portrait())) {
          gesture.type = 'turn';
          gesture.leaf = leaves[idx];
          gesture.forward = forward;
          gesture.leaf.dragging = true;
          interruptDrawing();
          gesture.leaf.dir = forward ? 1 : -1;
          gesture.leaf.lift = 0;
          gesture.lastX = x; gesture.lastT = performance.now(); gesture.v = 0;
          sound.tick();
        } else {
          gesture.type = 'none';
        }
      } else {
        gesture.type = 'none';
      }
    }
    if (gesture.type === 'pan') {
      const scale = (camD * Math.tan((FOV * Math.PI / 180) / 2) * 2) / size.h;
      panX = gesture.panX0 - dx * scale;
      panY = gesture.panY0 + dy * scale;
      kick();
    }
    if (gesture.type === 'turn') {
      const lf = gesture.leaf;
      if (portrait()) {
        // On a phone the finger crosses the whole screen.
        const prog = clamp((gesture.forward ? gesture.x0 - x : x - gesture.x0) / (size.w * 0.7), 0, 1);
        lf.theta = gesture.forward ? prog * Math.PI : Math.PI * (1 - prog);
      } else {
        const sx = spineScreenX(), pw = pageScreenWidth();
        const rel = clamp((x - sx) / Math.max(1, pw), -1, 1);
        lf.theta = clamp(Math.acos(rel), 0, Math.PI);
      }
      const now = performance.now();
      gesture.v = (x - gesture.lastX) / Math.max(1, now - gesture.lastT);
      gesture.lastX = x; gesture.lastT = now;
      dirty = true; kick();
    }
  });

  const end = (e) => {
    if (!pointers.has(e.pointerId)) { return; }
    pointers.delete(e.pointerId);
    if (!gesture) { return; }
    if (gesture.type === 'pinch') { if (pointers.size === 0) { gesture = null; } return; }
    if (gesture.type === 'turn') {
      const lf = gesture.leaf;
      lf.dragging = false;
      const flick = gesture.v;                 // px per ms; negative = to the left
      const across = lf.theta > Math.PI / 2;
      const goForward = flick < -0.35 ? true : flick > 0.35 ? false : across;
      lf.vel = -flick * 4;
      lf.landing = true;
      if (gesture.forward) {
        if (goForward) { turnTo(k + 1, 0.8); } else { lf.target = 0; sound.flop(0.35); kick(); }
      } else {
        if (!goForward) { turnTo(k - 1, 0.8); } else { lf.target = Math.PI; sound.flop(0.35); kick(); }
      }
      gesture = null;
      return;
    }
    if (gesture.type === 'tap') {
      const now = performance.now();
      const x = gesture.x0;
      if (now - lastTap < 300) {
        // Double tap: zoom in where tapped, or back out.
        lastTap = 0;
        if (opts.onZoomRequest) { opts.onZoomRequest(); }
        toggleZoom(x, gesture.y0);
        gesture = null;
        return;
      }
      lastTap = now;
      if (zoom > 1.05) { gesture = null; return; }
      const tapX = x;
      setTimeout(() => {
        if (lastTap !== now) { return; }   // became a double tap
        const sx = portrait() ? size.w / 2 : spineScreenX();
        if (portrait()) { if (tapX > size.w * 0.5) { next(); } else { prev(); } }
        else if (tapX >= sx) { next(); } else { prev(); }
        if (opts.onTurn) { opts.onTurn(); }
      }, 260);
    }
    gesture = null;
  };
  el.addEventListener('pointerup', end);
  el.addEventListener('pointercancel', end);
  el.addEventListener('pointerleave', () => { if (!pointers.size) { leaves.forEach((lf) => { lf.lift = 0; }); kick(); } });
  el.addEventListener('wheel', (e) => {
    if (!e.ctrlKey && zoom < 1.05) { return; }
    e.preventDefault();
    zoomTarget = clamp(zoomTarget * (e.deltaY < 0 ? 1.12 : 0.89), 1, 4);
    if (zoomTarget < 1.03) { zoomTarget = 1; panX = panY = 0; }
    if (opts.onZoomChange) { opts.onZoomChange(zoomTarget > 1.03); }
    wantNear(); kick();
  }, { passive: false });

  function toggleZoom(sxPx, syPx) {
    if (zoomTarget > 1.03) {
      zoomTarget = 1; panX = panY = 0;
    } else {
      zoomTarget = portrait() ? 2.2 : 2.4;
      if (typeof sxPx === 'number') {
        const scale = (camD * Math.tan((FOV * Math.PI / 180) / 2) * 2) / size.h;
        panX = (sxPx - size.w / 2) * scale;
        panY = -(syPx - size.h / 2) * scale;
      } else {
        const sp = spread();
        panX = portrait() ? 0 : (sp.right ? W / 2 : -W / 2);
        panY = H * 0.25;
      }
    }
    if (opts.onZoomChange) { opts.onZoomChange(zoomTarget > 1.03); }
    sound.tick();
    wantNear();
    dirty = true; kick();
    return zoomTarget > 1.03;
  }

  const onResize = () => resize();
  window.addEventListener('resize', onResize);
  const ro = window.ResizeObserver ? new ResizeObserver(onResize) : null;
  if (ro) { ro.observe(host); }

  /* ---------- start */
  // Open at the remembered page: turn the earlier leaves straight away.
  const startLeaf = clamp(Math.floor((opts.resume || 1) / 2), 0, L);
  for (let i = 0; i < Math.max(0, startLeaf - 1); i++) { leaves[i].theta = leaves[i].target = Math.PI; }
  k = Math.max(0, startLeaf - 1);
  resize();
  // The cover and the first spread are drawn before the book arrives, so
  // nothing has to be drawn while it glides in and opens.
  const openAt = Math.min(maxK, Math.max(1, startLeaf));
  gatePages = [2 * k + 1, 2 * openAt, 2 * openAt + 1].filter((n) => n >= 1 && n <= total);
  gatePages.forEach((n) => want(n, 900, 0));
  wantNear();
  kick();
  // After arriving, open the cover (or the last remembered page).
  let opened = false;
  function arrived() {
    if (opened) { return; }
    opened = true;
    setTimeout(() => { if (!destroyed && k < L && k === Math.max(0, startLeaf - 1)) { turnTo(Math.max(1, startLeaf), 0.8); } }, reduce ? 0 : 160);
  }
  if (reduce) { arrived(); }

  return {
    next, prev,
    toggleZoom: () => toggleZoom(),
    zoomed: () => zoomTarget > 1.03,
    setSound: (on) => { sound.on = !!on; },
    page: () => spread(),
    destroy() {
      destroyed = true;
      interruptDrawing();
      clearTimeout(sharpTimer);
      if (idleHandle) { (window.cancelIdleCallback || clearTimeout)(idleHandle); }
      if (raf) { cancelAnimationFrame(raf); }
      window.removeEventListener('resize', onResize);
      if (ro) { ro.disconnect(); }
      Object.keys(tex).forEach((n) => tex[n].t.dispose());
      leaves.forEach((lf) => { lf.geo.dispose(); lf.front.dispose(); lf.back.dispose(); if (lf.back.map) { lf.back.map.dispose(); } });
      renderer.dispose();
      if (renderer.domElement.parentNode) { renderer.domElement.parentNode.removeChild(renderer.domElement); }
      if (sound.ctx) { sound.ctx.close().catch(() => {}); }
    },
  };
}

export function webglAvailable() {
  try {
    const c = document.createElement('canvas');
    return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
  } catch (e) { return false; }
}
