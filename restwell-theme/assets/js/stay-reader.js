/**
 * Your stay: the page-turning book, and single sheets for the shorter documents.
 *
 * Pages are pictures made when the document was uploaded. This script lays them out as a book,
 * turns them (drag, swipe, buttons, arrow keys), zooms, and keeps each page's links and words
 * available to keyboards and screen readers. No outside code.
 */
const cfg = JSON.parse(document.getElementById('stay-data').textContent);
const $ = (id) => document.getElementById(id);
const embed = !!cfg.embed;
const sheets = !!cfg.sheets;
const total = cfg.pages.length;
const note = $('note');
const fileUrl = (pattern, n) => pattern.replace(/%7Bn%7D|\{n\}/i, n);

const stage = $('stage'), book = $('book');
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const ratio = cfg.ratio > 0 ? cfg.ratio : 0.707;

// Each page is a picture made when the document was uploaded, loaded when first needed.
const cache = new Map();
const data = n => { if (!cache.has(n)) cache.set(n, load(n)); return cache.get(n); };
async function load(n) {
  const pg = cfg.pages[n - 1], img = new Image(); img.src = fileUrl(cfg.page, n);
  await img.decode().catch(() => {});
  return { url:img.src, links:pg.links || [], text:pg.text || '' };
}

const mk = side => { const el = document.createElement('div'); el.className = 'pg pg--' + side; el.innerHTML = '<img alt="" draggable="false"><div class="pg__text sr-only"></div><div class="pg__links"></div>'; book.append(el); return el; };
const L = mk('l'), R = mk('r');
async function fill(el, n) {
  if (el._n === n) return; el._n = n; el._hi = undefined; el.hidden = !n; if (!n) return;
  const [img, text, links] = el.children;
  img.removeAttribute('src'); links.replaceChildren(); text.textContent = '';
  const d = await data(n); if (el._n !== n) return;
  img.src = d.url; text.textContent = 'Page ' + n + '. ' + d.text;
  links.replaceChildren(...d.links.map(k => { const a = document.createElement('a'); a.href = k.href; a.setAttribute('aria-label', k.label); a.style.cssText = `left:${k.l}%;top:${k.t}%;width:${k.w}%;height:${k.h}%`; if (/^http/i.test(k.href)) { a.target = '_blank'; a.rel = 'noopener noreferrer'; } return a; }));
}

let two = false, zoom = 1, cur = 0, spreads = [], busy = false, zooming = false, pw = 0;
const ZOOMS = [1, 1.5, 2, 3, 4], zoomed = () => zoom > 1.001;
function build(keep) {
  two = !sheets && stage.clientWidth > (embed ? 520 : 760) && stage.clientWidth > stage.clientHeight * 1.05;
  spreads = [];
  if (two) { spreads.push([null, 1]); for (let n = 2; n <= total; n += 2) spreads.push([n, n + 1 <= total ? n + 1 : null]); }
  else for (let n = 1; n <= total; n++) spreads.push([null, n]);
  cur = Math.max(0, spreads.findIndex(s => s.includes(keep)));
  book.classList.toggle('two', two); book.classList.toggle('sheets', sheets); size();
}
const loneSide = () => { if (!two || !spreads.length) return ''; const s = spreads[cur]; return !s[0] ? 'r' : !s[1] ? 'l' : ''; };
// The part of the book that holds pages right now, so zoom and layout changes can keep it steady.
function box() {
  const b = book.getBoundingClientRect(), side = loneSide();
  if (!side || book.classList.contains('lone')) return b;
  return { left: side === 'r' ? b.left + b.width / 2 : b.left, top: b.top, width: b.width / 2, height: b.height };
}
function relayout() { const a = box(); size(); setShift(shiftOf(cur)); setBed(...ext(cur)); const b = box(); stage.scrollLeft += b.left - a.left; }
function size() {
  // On the Your stay page the book needs room below it, or its shadow is cut off in a hard line.
  const pad = embed ? 14 : two ? 28 : 12, padY = embed ? 36 : pad, aw = stage.clientWidth - pad * 2, ah = stage.clientHeight - padY * 2;
  const h = Math.min(ah, aw / (two ? 2 : 1) / ratio) * zoom; pw = h * ratio;
  // Zoomed in on a cover or last page, the book is just that page: no empty half to get lost in.
  const lone = !!loneSide() && zoomed() && !busy; book.classList.toggle('lone', lone);
  book.style.width = pw * (two && !lone ? 2 : 1) + 'px'; book.style.height = h + 'px';
  stage.classList.toggle('zoomed', zoomed());
  book.style.margin = zoomed() ? Math.max(pad, (stage.clientHeight - h) / 2) + 'px auto' : '';
}
// A cover or last page on its own sits in the middle of the screen.
const shiftOf = i => (!two || zoomed()) ? 0 : !spreads[i][0] ? -25 : !spreads[i][1] ? 25 : 0;
const setShift = x => { book.style.transform = x ? `translateX(${x}%)` : ''; };
function status() {
  const s = spreads[cur].filter(Boolean);
  $('count').textContent = (s.length > 1 ? `Pages ${s[0]} and ${s[1]}` : `Page ${s[0]}`) + ` of ${total}` + (zoomed() ? `, ${Math.round(zoom * 100)}%` : '');
  const last = cur === spreads.length - 1 && spreads.length > 1, nx = $('next');
  $('prev').disabled = cur === 0; nx.disabled = spreads.length < 2; nx.textContent = last ? (sheets ? 'First page' : 'Front') : 'Next';
  last ? nx.setAttribute('aria-label', sheets ? 'Go back to the first page' : 'Close the book and go back to the front cover') : nx.removeAttribute('aria-label');
  $('zout').disabled = !zoomed(); $('zin').disabled = zoom >= ZOOMS.at(-1) - .001;
}
async function show() {
  const s = spreads[cur]; setShift(shiftOf(cur)); setBed(...ext(cur)); status();
  await Promise.all([fill(L, s[0]), fill(R, s[1])]); restPile(s[1]);
  for (const t of [spreads[cur + 1], spreads[cur - 1]]) if (t) t.filter(Boolean).forEach(data);
  sharpen();
}
// Zoomed in, swap to a larger picture of the page so the words stay crisp.
async function sharpen() {
  if (zoom <= 1.3) return;
  for (const el of [L, R]) { const n = el._n; if (!n || el._hi === n) continue;
    const i = new Image(); i.src = fileUrl(cfg.big, n); await i.decode().catch(() => {});
    if (el._n === n && i.naturalWidth) { el.firstChild.src = i.src; el._hi = n; } }
}

function run(from, to, ms, fn) {
  return new Promise(res => {
    if (reduced || document.hidden || ms <= 0) { fn(to); return res(); }
    let over = false; const t = performance.now();
    const stop = () => { if (!over) { over = true; fn(to); res(); } };
    const step = now => { if (over) return; const k = Math.min(1, (now - t) / ms), e = k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2; if (k < 1) { fn(from + (to - from) * e); requestAnimationFrame(step); } else stop(); };
    requestAnimationFrame(step); setTimeout(stop, ms + 400);
  });
}

// The soft shadow under the book. It grows or shrinks as a page lands or lifts, so nothing jumps.
const bed = document.createElement('div'); bed.className = 'bed'; book.prepend(bed);
const ext = i => (two && !book.classList.contains('lone')) ? [spreads[i][0] ? 0 : 50, spreads[i][1] ? 100 : 50] : [0, 100];
const setBed = (l, r) => { bed.style.left = l + '%'; bed.style.width = (r - l) + '%'; };

// The turning page is cut into narrow strips, each hinged to the last, so it bends like paper.
const STRIPS = 12, BEND = 58;
function makeLeaf(frontUrl, backUrl) {
  const leaf = document.createElement('div'); leaf.className = 'leaf'; leaf.setAttribute('aria-hidden', 'true');
  leaf.style.setProperty('--n', STRIPS);
  const strips = []; let parent = leaf;
  for (let k = 0; k < STRIPS; k++) {
    const st = document.createElement('div'), f = document.createElement('div'), b = document.createElement('div'), x = k / (STRIPS - 1) * 100;
    st.className = 'strip'; f.className = 'strip__f'; b.className = 'strip__b';
    if (frontUrl) { f.style.backgroundImage = `url("${frontUrl}")`; f.style.backgroundPosition = x + '% 0'; }
    if (backUrl) { b.style.backgroundImage = `url("${backUrl}")`; b.style.backgroundPosition = (100 - x) + '% 0'; }
    const fs = document.createElement('i'), bs = document.createElement('i'); f.append(fs); b.append(bs);
    st.append(f, b); parent.append(st); parent = st; strips.push({ st, fs, bs });
  }
  return { leaf, strips };
}

// Single sheets sit in a loose pile: the page you are reading on top, the next pages showing beneath it.
// Next lifts the top sheet, carries it clear of the pile and tucks it in at the back, and the pile moves up one.
const pgAt = i => ((i - 1) % total + total) % total + 1;
const SLOT = [[0, 0, 0], [1.5, 1.1, 1.7], [-1.3, 2, -1.5]], depth = Math.min(total - 1, 2);
const tf = ([x, y, d], sc = 1) => `translate(${x}%,${y}%) rotate(${d}deg) scale(${sc})`;
const mix = (a, b, k) => a.map((v, i) => v + (b[i] - v) * k);
const U = sheets ? [0, 1, 2].map(k => { const el = document.createElement('div'); el.className = 'under'; el.style.zIndex = -1 - k; el.setAttribute('aria-hidden', 'true'); book.append(el); return el; }) : [];
function setUnder(el, n, slot, op = 1) {
  el.hidden = !n; if (!n) return; el.style.transform = tf(slot); el.style.opacity = op;
  if (el._n !== n) { el._n = n; data(n).then(d => { if (el._n === n) el.style.backgroundImage = `url("${d.url}")`; }); }
}
// The pile at rest, with page `top` on top.
function restPile(top) {
  if (!sheets) return; R.style.transform = '';
  setUnder(U[0], depth >= 1 ? pgAt(top + 1) : 0, SLOT[1]); setUnder(U[1], depth >= 2 ? pgAt(top + 2) : 0, SLOT[2]); setUnder(U[2], total >= 4 ? pgAt(top + 3) : 0, SLOT[2], 0);
}
// Part-way through a shuffle. off 0 is page `base` on top, off 1 is the page after it on top.
function pose(leaf, base, off) {
  const out = Math.sin(off * Math.PI), t = off < .5 ? 0 : (off - .5) * 2, e = t * t * (3 - 2 * t), end = SLOT[depth];
  leaf.style.zIndex = off < .5 ? 5 : -4;
  leaf.style.transform = tf([-out * 106 + e * end[0], -out * 4 + e * end[1], -out * 9 + e * end[2]], 1 + out * .035);
  leaf.style.boxShadow = `0 0 0 1px rgba(18,49,60,.08),0 ${2 + out * 16}px ${8 + out * 30}px rgba(18,49,60,${.12 + out * .14})`;
  R.style.transform = tf(mix(SLOT[1], SLOT[0], off)); U[0].hidden = true;
  setUnder(U[1], depth >= 2 ? pgAt(base + 2) : 0, mix(SLOT[2], SLOT[1], off)); setUnder(U[2], total >= 4 ? pgAt(base + 3) : 0, SLOT[2], off);
}
async function beginSheet(dir, to) {
  busy = true; const base = spreads[dir > 0 ? cur : to][1], after = pgAt(base + 1), start = dir > 0 ? 0 : -180;
  const [d] = await Promise.all([data(base), data(after), data(pgAt(base + 2)), data(pgAt(base + 3))]);
  const leaf = document.createElement('div'); leaf.className = 'sheet'; leaf.setAttribute('aria-hidden', 'true'); leaf.style.backgroundImage = `url("${d.url}")`;
  const c = { a:start, set(ang) { c.a = ang; const p = Math.abs(ang - start) / 180; pose(leaf, base, dir > 0 ? p : 1 - p); },
    async end(commit) { const goal = commit ? (dir > 0 ? -180 : 0) : start; await run(c.a, goal, 900 * Math.abs(goal - c.a) / 180 + 80, c.set); if (commit) cur = to; await show(); leaf.remove(); busy = false; } };
  c.set(start); book.append(leaf); await fill(R, after);
  return c;
}

// Start a page turn. The caller moves the leaf with set() and finishes with end().
async function begin(dir, to = cur + dir) {
  if (sheets && dir > 0 && to === spreads.length) to = 0;
  if (busy || to < 0 || to >= spreads.length || to === cur) return null;
  if (sheets) return beginSheet(dir, to);
  busy = true;
  if (book.classList.contains('lone')) relayout();
  const a = spreads[cur], b = spreads[to], front = dir > 0 ? a[1] : b[1], back = dir > 0 ? b[0] : a[0];
  const got = {}; await Promise.all([front, back, b[0], b[1]].filter(Boolean).map(async n => { got[n] = (await data(n)).url; }));
  const { leaf, strips } = makeLeaf(got[front], got[back]);
  const start = dir > 0 ? 0 : -180, from = shiftOf(cur), dest = shiftOf(to), ea = ext(cur), eb = ext(to);
  const c = { a:start, set(ang) {
      c.a = ang; const p = Math.abs(ang - start) / 180, bend = dir * Math.sin(Math.PI * -ang / 180) * BEND, early = Math.min(1, p * 2), late = Math.max(0, p * 2 - 1);
      let at = ang + bend / 2;
      strips.forEach((s, k) => { const rot = k ? -bend / (STRIPS - 1) : at; if (k) at += rot; const tilt = Math.min(0, Math.max(-180, at));
        s.st.style.transform = `rotateY(${rot}deg)`; const lit = Math.sin(-tilt * Math.PI / 180); s.fs.style.opacity = lit * .2; s.bs.style.opacity = lit * .16; });
      setShift(from + (dest - from) * p);
      setBed(ea[0] + (eb[0] - ea[0]) * (eb[0] < ea[0] ? late : early), ea[1] + (eb[1] - ea[1]) * (eb[1] > ea[1] ? late : early));
    },
    async end(commit) { const goal = commit ? (dir > 0 ? -180 : 0) : start; await run(c.a, goal, 750 * Math.abs(goal - c.a) / 180 + 80, c.set); if (commit) cur = to; else { L._n = R._n = undefined; } await show(); leaf.remove(); busy = false; if (zoomed()) { relayout(); if (commit) stage.scrollTop = 0; } } };
  c.set(start); book.append(leaf);
  if (dir > 0) await fill(R, b[1]); else await fill(L, b[0]);
  return c;
}
const flip = async dir => { const c = await begin(dir); if (c) await c.end(true); };

// On the last page, Next becomes Front and closes the book back to its cover.
const toFront = async () => { const c = await begin(-1, 0); if (c) await c.end(true); };
$('prev').onclick = () => flip(-1); $('next').onclick = () => cur === spreads.length - 1 && !sheets ? toFront() : flip(1);
addEventListener('keydown', e => { if (e.altKey || e.ctrlKey || e.metaKey) return; if (e.key === 'ArrowRight') flip(1); if (e.key === 'ArrowLeft') flip(-1); });
// Zoom keeps the spot under the pointer (or the middle of the screen) where it is.
function applyZoom(z, cx, cy) {
  const a = box(), fx = (cx - a.left) / a.width, fy = (cy - a.top) / a.height;
  zoom = z; size(); setShift(shiftOf(cur)); setBed(...ext(cur));
  const b = box(); stage.scrollLeft += b.left + fx * b.width - cx; stage.scrollTop += b.top + fy * b.height - cy;
}
const clampZ = z => Math.max(1, Math.min(ZOOMS.at(-1), z));
async function zoomTo(z, cx, cy) {
  z = clampZ(z); if (busy || zooming || Math.abs(z - zoom) < .001) return;
  const sr = stage.getBoundingClientRect(); cx ??= sr.left + sr.width / 2; cy ??= sr.top + sr.height / 2;
  zooming = true; await run(zoom, z, 200, v => applyZoom(v, cx, cy)); zooming = false; status(); sharpen();
}
const zoomStep = i => zoomTo(i > 0 ? ZOOMS.find(z => z > zoom + .01) ?? ZOOMS.at(-1) : [...ZOOMS].reverse().find(z => z < zoom - .01) ?? 1);
$('zin').onclick = () => zoomStep(1); $('zout').onclick = () => zoomStep(-1);
addEventListener('keydown', e => { if (e.altKey || e.ctrlKey || e.metaKey) return; if (e.key === '+' || e.key === '=') zoomStep(1); if (e.key === '-') zoomStep(-1); if (e.key === '0') zoomTo(1); });
// Trackpad pinch, or Ctrl and the mouse wheel.
let wt; stage.addEventListener('wheel', e => { if (!e.ctrlKey || busy || zooming) return; e.preventDefault(); applyZoom(clampZ(zoom * Math.exp(-e.deltaY * .01)), e.clientX, e.clientY); status(); clearTimeout(wt); wt = setTimeout(sharpen, 200); }, { passive:false });

// At normal size, drag or swipe a page across to turn it. Zoomed in, drag to move around.
// A double tap or double click zooms in on that spot, and back out again.
let drag = null, pan = null, tap = null, lastTap = null;
const angle = d => { const p = Math.max(0, Math.min(1, (d.dir > 0 ? -d.dx : d.dx) / (pw * (two ? 1.5 : .85)))); d.p = p; return d.dir > 0 ? -180 * p : -180 * (1 - p); };
stage.addEventListener('pointerdown', e => {
  if (e.target.closest('a') || (e.pointerType === 'mouse' && e.button)) return;
  tap = { id:e.pointerId, x:e.clientX, y:e.clientY, t:performance.now() };
  if (zoomed()) { if (e.pointerType === 'mouse') { pan = { id:e.pointerId, x:e.clientX, y:e.clientY, l:stage.scrollLeft, t:stage.scrollTop }; stage.classList.add('panning'); e.preventDefault(); } return; }
  if (!busy && !zooming && !pinch) drag = { id:e.pointerId, x:e.clientX, y:e.clientY, dx:0, dir:0, t:performance.now() };
});
addEventListener('pointermove', e => {
  if (tap && e.pointerId === tap.id && Math.hypot(e.clientX - tap.x, e.clientY - tap.y) > 8) tap = null;
  if (pan && e.pointerId === pan.id) { stage.scrollLeft = pan.l - (e.clientX - pan.x); stage.scrollTop = pan.t - (e.clientY - pan.y); return; }
  if (pinch || !drag || e.pointerId !== drag.id) return; const d = drag; d.dx = e.clientX - d.x;
  if (!d.dir) { if (Math.abs(d.dx) < 10) return; if (Math.abs(e.clientY - d.y) > Math.abs(d.dx)) { drag = null; return; }
    d.dir = d.dx < 0 ? 1 : -1; begin(d.dir).then(c => { if (!c) { if (drag === d) drag = null; return; } d.c = c; d.done ? c.end(d.commit) : c.set(angle(d)); }); return; }
  if (d.c) d.c.set(angle(d));
});
const up = e => {
  if (pan && e.pointerId === pan.id) { pan = null; stage.classList.remove('panning'); }
  if (tap && e.pointerId === tap.id && e.type === 'pointerup') { const now = performance.now();
    if (now - tap.t < 400) { if (lastTap && now - lastTap.t < 350 && Math.hypot(tap.x - lastTap.x, tap.y - lastTap.y) < 30) { lastTap = null; zoomTo(zoomed() ? 1 : 2, tap.x, tap.y); } else lastTap = { t:now, x:tap.x, y:tap.y }; } }
  tap = null;
  if (!drag || e.pointerId !== drag.id) return; const d = drag; drag = null; if (!d.dir) return; angle(d); d.commit = e.type === 'pointerup' && (d.p > .22 || (performance.now() - d.t < 350 && d.p > .04)); d.done = true; if (d.c) d.c.end(d.commit);
};
addEventListener('pointerup', up); addEventListener('pointercancel', up);
// Two fingers pinch to zoom, around the point between them.
let pinch = null; const gap = t => Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
stage.addEventListener('touchstart', e => { if (e.touches.length === 2 && !busy && !zooming) { pinch = { d:gap(e.touches), z:zoom }; drag = null; tap = null; lastTap = null; } }, { passive:true });
stage.addEventListener('touchmove', e => { if (!pinch || e.touches.length !== 2) return; e.preventDefault(); const t = e.touches; applyZoom(clampZ(pinch.z * gap(t) / pinch.d), (t[0].clientX + t[1].clientX) / 2, (t[0].clientY + t[1].clientY) / 2); }, { passive:false });
const unpinch = e => { if (!pinch || e.touches.length > 1) return; pinch = null; if (zoom < 1.08) { const sr = stage.getBoundingClientRect(); applyZoom(1, sr.left + sr.width / 2, sr.top + sr.height / 2); } status(); sharpen(); };
stage.addEventListener('touchend', unpinch); stage.addEventListener('touchcancel', unpinch);

let rt; addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (busy) return; const keep = spreads[cur].find(Boolean); build(keep); L._n = R._n = undefined; show(); }, 150); });
if (note) note.remove(); $('bar').hidden = false; stage.hidden = false;
const startAt = Math.max(1, Math.min(total, cfg.start || 1));
build(startAt); await show(); await data(startAt);
window.__ready = true;
window.__book = { flip, zoomTo, get zoom() { return zoom; }, get cur() { return cur; }, get busy() { return busy; }, get two() { return two; } };
