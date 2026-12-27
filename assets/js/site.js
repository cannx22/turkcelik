'use strict';
(() => {
const $ = (s, k = document) => k?.querySelector(s) ?? null, $$ = (s, k = document) => k ? [...k.querySelectorAll(s)] : [];
const V = JSON.parse($('#veri').textContent), P = V.pano, KG = V.kgm, BASE = document.body.dataset.base;
const n = (x, d = 0) => x == null || !isFinite(x) ? '–' : x.toLocaleString('tr-TR', { minimumFractionDigits: d, maximumFractionDigits: d });
const para = (x, d = 0) => x == null || !isFinite(x) ? '–' : n(x, d) + '\u00a0₺';
const yuzde = x => (x > 0.004 ? '+' : x < -0.004 ? '−' : '') + '%' + n(Math.abs(x), 2);
const kg = x => x >= 1000 ? n(x / 1000, 3) + ' ton' : n(x, 1) + ' kg';
/* Türkçe sayı okuma: 1.250 = 1250, 2,15 = 2.15, 37.000,50 = 37000.5 */
const oku = s => { s = String(s ?? '').replace(/[^\d.,]/g, ''); if (!s) return 0;
  if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.'); else if (/^[1-9]\d{0,2}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
  const v = parseFloat(s); return isFinite(v) ? v : 0; };
const tam = s => Math.min(1e6, Math.floor(oku(s))); // çubuk adedi tam sayıdır
const waUrl = (m, s) => BASE + '/wa?' + new URLSearchParams({ s, m });
const el = (t, c, x) => { const e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; };
const bolge = slug => P.regions.find(r => r.slug === slug);
const kalemOf = cap => cap <= 8 ? 'd8' : cap <= 10 ? 'd10' : 'd12';
/* Bölgede o çap yayımlanmıyorsa fiyat uydurulmaz, null döner */
const fiyat = (slug, cap) => bolge(slug)?.p[kalemOf(cap)]?.v ?? null;
const tarihTr = d => new Date(d + 'T12:00').toLocaleDateString('tr-TR', { day: 'numeric', month: 'short', year: 'numeric' });

/* Menü, galeri, harita */
const ham = $('.ham'), menu = $('#menu');
ham?.addEventListener('click', () => ham.setAttribute('aria-expanded', menu.classList.toggle('acik')));
const mgKapat = h => $$('.mg.acik', menu).forEach(g => { if (g !== h) { g.classList.remove('acik'); $('button', g).setAttribute('aria-expanded', false); } });
$$('.mg', menu).forEach(g => { const b = $('button', g), yap = a => { mgKapat(g); g.classList.toggle('acik', a); b.setAttribute('aria-expanded', a); };
  b.addEventListener('click', e => { const fare = e.pointerType === 'mouse' && !ham.offsetParent; yap(fare || !g.classList.contains('acik')); });
  g.addEventListener('pointerenter', e => e.pointerType === 'mouse' && !ham.offsetParent && yap(true)); g.addEventListener('pointerleave', e => e.pointerType === 'mouse' && !ham.offsetParent && yap(false)); });
document.addEventListener('click', e => { if (!e.target.closest('.mg')) mgKapat(); });
document.addEventListener('keydown', e => { if (e.key !== 'Escape') return; const g = $('.mg.acik', menu); if (g) { mgKapat(); $('button', g).focus(); } else if (menu?.classList.contains('acik')) { ham.click(); ham.focus(); } });
const kmS = $('.kur-menu [aria-current]'); if (kmS) kmS.parentNode.scrollLeft = kmS.offsetLeft - kmS.parentNode.offsetLeft - 40;
$$('[data-kopya]').forEach(b => b.addEventListener('click', async () => { const s = $('span', b); try { await navigator.clipboard.writeText(b.dataset.kopya); s.textContent = 'Kopyalandı'; } catch { s.textContent = 'Kopyalanamadı'; } setTimeout(() => s.textContent = 'Kopyala', 1800); }));
const dlg = $('.buyut');
$$('[data-buyut]').forEach(a => a.addEventListener('click', e => { e.preventDefault(); $('img', dlg).src = a.href; $('img', dlg).alt = $('p', dlg).textContent = $('span', a).textContent; dlg.showModal(); }));
dlg?.addEventListener('click', e => { if (e.target === dlg || e.target.closest('button')) dlg.close(); });
$$('[data-harita]').forEach(b => b.addEventListener('click', () => { const f = el('iframe'); f.src = b.dataset.harita; f.title = 'Harita'; b.closest('article').append(f); b.remove(); }));

/* Mini çizgiler */
const kivCiz = kok => $$('.kiv', kok).forEach(s => { if (s.firstChild) return; const d = s.dataset.s.split(',').map(Number); if (d.length < 2) return; const a = Math.min(...d), r = Math.max(...d) - a || 1;
  const p = document.createElementNS('http://www.w3.org/2000/svg', 'polyline'); p.setAttribute('points', d.map((v, i) => `${(i / (d.length - 1) * 88 + 1).toFixed(1)},${(r === 1 && a === Math.max(...d) ? 13 : 23 - (v - a) / r * 20).toFixed(1)}`).join(' '));
  p.setAttribute('vector-effect', 'non-scaling-stroke'); s.setAttribute('preserveAspectRatio', 'none'); s.append(p); }); kivCiz(document);

/* ---- Çizgi grafik ---- */
const NS = 'http://www.w3.org/2000/svg', RENK = ['#e5483f', '#3e8fd0'];
const sv = (t, a) => { const e = document.createElementNS(NS, t); for (const k in a) e.setAttribute(k, a[k]); return e; };
function adim(r) { const p = 10 ** Math.floor(Math.log10(r)), m = r / p; return (m <= 1 ? 1 : m <= 2 ? 2 : m <= 5 ? 5 : 10) * p; }
function ciz(kutu, seriler, birim) {
  const st0 = getComputedStyle(kutu), izgara = st0.getPropertyValue('--izgara').trim() || '#2c363d', zem = st0.getPropertyValue('--zem').trim() || '#14191d';
  kutu.replaceChildren(); kutu._ciz = () => ciz(kutu, seriler, birim);
  seriler = seriler.filter(s => s.d.length);
  if (!seriler.length) { kutu.append(el('p', 'soluk', 'Bu seçim için kayıt yok.')); return; }
  const o = kutu.dataset.tv ? parseFloat(getComputedStyle(document.documentElement).fontSize) / 11 : 1; // televizyonda ölçek
  const W = kutu.clientWidth, H = kutu.clientHeight, L = 4, R = W - 62 * o, T = 14 * o, B = H - 28 * o, gun = d => Date.parse(d) / 864e5;
  const hepsi = seriler.flatMap(s => s.v), x0 = Math.min(...seriler.map(s => gun(s.d[0]))), x1 = Math.max(...seriler.map(s => gun(s.d.at(-1))));
  let lo = Math.min(...hepsi), hi = Math.max(...hepsi); const st = adim((hi - lo || hi * .02 || 1) / 3.5);
  lo = Math.floor(lo / st) * st; hi = Math.ceil(hi / st) * st; if (hi === lo) hi = lo + st;
  const X = d => x1 === x0 ? (L + R) / 2 : L + (gun(d) - x0) / (x1 - x0) * (R - L), Y = v => B - (v - lo) / (hi - lo) * (B - T), dec = st < 1 ? 2 : 0;
  const svg = sv('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', tabindex: 0, 'aria-label': seriler.map(s => `${s.ad}: ${n(s.v[0], dec)} değerinden ${n(s.v.at(-1), dec)} değerine`).join('. ') });
  for (let v = lo; v <= hi + st / 2; v += st) { svg.append(sv('line', { x1: L, x2: R, y1: Y(v), y2: Y(v), stroke: izgara })); const t = sv('text', { x: R + 10 * o, y: Y(v) + 4 * o }); t.textContent = n(v, dec); svg.append(t); }
  const ad = Math.max(2, Math.min(6, Math.floor(W / 130 / o)));
  for (let i = 0; i < ad; i++) { const g = x0 + (x1 - x0) * i / (ad - 1), t = sv('text', { x: L + (R - L) * i / (ad - 1), y: H - 6, 'text-anchor': i === 0 ? 'start' : i === ad - 1 ? 'end' : 'middle' });
    t.textContent = new Date(g * 864e5 + 432e5).toLocaleDateString('tr-TR', x1 - x0 > 500 ? { month: 'short', year: 'numeric' } : { day: 'numeric', month: 'short' }); svg.append(t); if (x1 === x0) break; }
  [...seriler].reverse().forEach(s => { const yol = s.d.map((d, i) => (i ? 'L' : 'M') + X(d).toFixed(1) + ' ' + Y(s.v[i]).toFixed(1)).join('');
    if (s === seriler[0]) svg.append(sv('path', { d: `${yol}L${X(s.d.at(-1))} ${B}L${X(s.d[0])} ${B}Z`, fill: s.renk, opacity: .1 }));
    svg.append(sv('path', { class: s === seriler[0] ? 'kor-cizgi' : '', pathLength: 1, d: yol, fill: 'none', stroke: s.renk, 'stroke-width': 2 * o, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
    svg.append(sv('circle', { cx: X(s.d.at(-1)), cy: Y(s.v.at(-1)), r: 5 * o, fill: s.renk, stroke: zem, 'stroke-width': 2 })); });
  const cizgi = sv('line', { y1: T, y2: B, stroke: '#a9b5bc', visibility: 'hidden' }); svg.append(cizgi); kutu.append(svg);
  const ip = el('div', 'ipucu'); ip.hidden = true; kutu.append(ip); const ana = seriler[0]; let sec = ana.d.length - 1;
  const goster = i => { sec = Math.max(0, Math.min(ana.d.length - 1, i)); const d = ana.d[sec], x = X(d); cizgi.setAttribute('x1', x); cizgi.setAttribute('x2', x); cizgi.setAttribute('visibility', 'visible');
    ip.replaceChildren(el('div', 'kucuk', tarihTr(d)), ...seriler.map(s => { const k = s.d.indexOf(d), q = el('span'), i = el('i'); i.style.background = s.renk; const z = el('div'); z.append(el('b', '', k < 0 ? '–' : n(s.v[k], birim === 'puan' ? 2 : dec) + ' ' + birim), document.createTextNode(s.ad)); q.append(i, z); return q; }));
    ip.hidden = false; const w = ip.offsetWidth; ip.style.left = Math.max(0, x + 14 + w > R ? x - w - 14 : x + 14) + 'px'; };
  const gizle = () => { ip.hidden = true; cizgi.setAttribute('visibility', 'hidden'); };
  svg.addEventListener('pointermove', e => { const px = e.clientX - svg.getBoundingClientRect().left; let a = 0, b = ana.d.length - 1; while (b - a > 1) { const m = (a + b) >> 1; X(ana.d[m]) < px ? a = m : b = m; } goster(px - X(ana.d[a]) < X(ana.d[b]) - px ? a : b); });
  svg.addEventListener('pointerleave', gizle); svg.addEventListener('focus', () => svg.matches(':focus-visible') && goster(sec)); svg.addEventListener('blur', gizle);
  svg.addEventListener('keydown', e => { const k = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (k) { e.preventDefault(); goster(sec + k); } });
}
let rz; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(() => $$('.grafik').forEach(g => g._ciz?.()), 150); });
const gecmis = async (b, k, g, e) => { const r = await fetch(`${BASE}/api/gecmis?` + new URLSearchParams({ bolge: b, kalem: k, gun: g, ...(e ? { endeks: 1 } : {}) })); if (!r.ok) throw new Error(r.status); return r.json(); };
async function yukle(kutu, b, k, ad, kiyas, sonra) {
  const no = kutu._no = (kutu._no || 0) + 1; kutu.classList.add('bekle');
  try {
    const [a, o] = await Promise.all([gecmis(b, k, kutu.dataset.gun, kutu.dataset.endeks), kiyas ? gecmis('ortalama', k, kutu.dataset.gun, kutu.dataset.endeks) : null]);
    if (no !== kutu._no) return;
    const birim = a.birim === 'TL' ? '₺' : a.birim, s = [{ ad, d: a.d, v: a.v, renk: a.endeks && kutu.dataset.ana ? (a.v.at(-1) >= a.v[0] ? '#45cd8f' : '#ff8a80') : RENK[0] }]; if (o?.d.length) s.push({ ad: 'Türkiye ortalaması', d: o.d, v: o.v, renk: RENK[1] });
    ciz(kutu, s, birim); kutu.parentElement.querySelector('.anahtar')?.remove();
    if (s.length > 1) { const l = el('div', 'anahtar'); s.forEach(x => { const q = el('span'), i = el('i'); i.style.background = x.renk; q.append(i, x.ad); l.append(q); }); kutu.after(l); }
    sonra?.(a, birim);
  } catch { if (no === kutu._no) kutu.replaceChildren(el('p', 'soluk', 'Grafik yüklenemedi. Sayfayı yenileyip tekrar deneyin.')); }
  finally { if (no === kutu._no) kutu.classList.remove('bekle'); }
}
$$('.aralik').forEach(a => a.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; $$('button', a).forEach(x => x.setAttribute('aria-pressed', x === b)); const g = $('#' + a.dataset.grafik); g.dataset.gun = b.dataset.gun; g._yukle(); }));
const bg = $('#b-grafik'); if (bg) { bg._yukle = () => yukle(bg, bg.dataset.bolge, bg.dataset.kalem, bg.dataset.ad, bg.dataset.bolge !== 'ortalama'); bg._yukle(); }
const indir = (blob, ad) => { const u = URL.createObjectURL(blob), a = el('a'); a.href = u; a.download = ad; a.click(); setTimeout(() => URL.revokeObjectURL(u), 2e3); };

/* Ana sayfa grafiği ve fiyat haritası */
const ag = $('#ana-grafik'), hr = $('#harita');
if (ag) {
  ag._yukle = () => { const s = ag.dataset.bolge || 'ortalama', ad = ag.dataset.ad || ag.dataset.ana || 'Türkiye ortalaması'; return yukle(ag, s, ag.dataset.kalem, ad, s !== 'ortalama', a => { const v = a.v, f = $('#ana-fiyat span'), y = v.length ? (v.at(-1) / v[0] - 1) * 100 : 0; $('#ana-baslik').textContent = ad; $('#ana-ort').hidden = s === 'ortalama'; if (f && v.length) f.textContent = n(v.at(-1), a.endeks ? 2 : 0); const d = $('#ana-donem'); if (d) { d.textContent = v.length ? `${(x => x.dataset.ad ?? x.textContent)($('.aralik[data-grafik=ana-grafik] [aria-pressed=true]'))} ${yuzde(y)}` : ''; d.className = y > 0 ? 'art' : y < 0 ? 'dus' : ''; } }); };
  const eb = $$('[data-endeks]'), ebSec = k => eb.forEach(x => x.setAttribute('aria-pressed', x.dataset.endeks === k));
  eb.forEach(b => b.addEventListener('click', () => { delete ag.dataset.bolge; ag.dataset.ad = b.dataset.ad; ag.dataset.kalem = b.dataset.endeks; ebSec(b.dataset.endeks); if (hr) $$('.sec', hr).forEach(x => x.classList.remove('sec')); ag._yukle(); }));
  $('#ana-ort').addEventListener('click', () => { delete ag.dataset.bolge; delete ag.dataset.ad; ag.dataset.kalem = 'd12'; ebSec('d12'); $$('.sec', hr ?? document.createElement('i')).forEach(x => x.classList.remove('sec')); ag._yukle(); });
  ag._yukle();
}
hr?.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; if (!ag) { location.href = `${BASE}/demir-fiyatlari/${b.dataset.bolge}`; return; } $$('.sec', hr).forEach(x => x.classList.remove('sec')); b.classList.add('sec'); ag.dataset.bolge = b.dataset.bolge; ag.dataset.ad = b.dataset.ad; ag.dataset.kalem = 'd12'; $$('[data-endeks]').forEach(x => x.setAttribute('aria-pressed', false)); ag._yukle(); const kn = $('#ana-baslik').getBoundingClientRect(); if (kn.top < 60 || kn.top > innerHeight * .7) (ag.dataset.ana ? ag.parentNode : ag.closest('section')).scrollIntoView({ behavior: 'smooth', block: 'start' }); });

/* Demirden Türkiye: sınırın içi çubuk kesitleriyle dizilir. Batıdan doğuya kor halinde gelir, soğur; hareketi güçlü şehirler sıcak kalır. */
const hcv = hr && $('canvas', hr);
if (hcv) {
  const KAT = 40, yol = new Path2D($('.hr-yedek path', hr).getAttribute('d')), x = hcv.getContext('2d'), sade = matchMedia('(prefers-reduced-motion:reduce)').matches;
  const sehir = $$('button', hr).map(b => ({ b, x: parseFloat(b.style.left) * 10, y: parseFloat(b.style.top) * 4.28, t: +b.style.getPropertyValue('--t') }));
  const DUR = [[0, [70, 83, 92]], [.35, [176, 122, 84]], [.65, [240, 150, 66]], [1, [255, 214, 140]]];
  const renk = h => { let i = 1; while (i < 3 && h > DUR[i][0]) i++; const [a, p] = DUR[i - 1], [b, q] = DUR[i], o = Math.max(0, Math.min(1, (h - a) / (b - a))); return p.map((c, k) => Math.round(c + (q[k] - c) * o)); };
  let nok = [], pul = [], S = 0, oran = 1, bas = 0, dalga = null, don = 0;
  const kur = () => { sehir.forEach(c => c.t = +c.b.style.getPropertyValue('--t')); const W = hr.clientWidth, H = W * .428, dpr = Math.min(2, devicePixelRatio || 1); if (W < 80) return; hcv.width = W * dpr; hcv.height = H * dpr; oran = W / 1000; S = Math.max(7, Math.min(hr.closest('#ekran') ? W / 76 : 13, W / 62)) / oran; const r = S * .43 * oran * dpr; nok = [];
    for (let y = S / 2, j = 0; y < 428; y += S * .866, j++) for (let u = (j % 2 ? S : S / 2); u < 1000; u += S) if (x.isPointInPath(yol, u, y)) { let h = 0; sehir.forEach(c => { const d2 = (c.x - u) ** 2 + (c.y - y) ** 2; h = Math.max(h, (.42 + .5 * c.t) * Math.exp(-d2 / (2 * (17 + 13 * c.t) ** 2))); }); nok.push([u, y, h]); }
    pul = Array.from({ length: KAT + 1 }, (_, k) => { const c = document.createElement('canvas'), q = c.getContext('2d'), R = Math.ceil(r) + 1, [a, b, d] = renk(k / KAT), g = q; c.width = c.height = R * 2; const gr = g.createRadialGradient(R - r * .3, R - r * .35, r * .1, R, R, r); const ac = (m, v) => Math.min(255, Math.round(m * v)); gr.addColorStop(0, `rgb(${ac(a, 1.45)},${ac(b, 1.45)},${ac(d, 1.45)})`); gr.addColorStop(.6, `rgb(${a},${b},${d})`); gr.addColorStop(1, `rgb(${ac(a, .5)},${ac(b, .5)},${ac(d, .5)})`); g.fillStyle = gr; g.beginPath(); g.arc(R, R, r, 0, 7); g.fill(); return c; });
    hcv.dataset.nokta = nok.length; };
  const ciz3 = t => { don = 0; const g = bas ? t - bas : 1e9, w = dalga ? t - dalga.t : 1e9, k = hcv.width / 1000; let surer = g < 2300 || w < 1300; x.clearRect(0, 0, hcv.width, hcv.height);
    for (const [u, y, h0] of nok) { let h = h0, al = 1; if (g < 2300) { const o = g - u * .95; if (o < 0) continue; al = Math.min(1, o / 160); h = Math.max(h, 1 - o / 1150); } if (w < 1300) { const d = Math.hypot(u - dalga.x, y - dalga.y); h = Math.max(h, Math.exp(-(((d - w * .32) / 26) ** 2)) * (1 - w / 1300)); }
      const p = pul[Math.max(0, Math.min(KAT, Math.round(h * KAT)))]; x.globalAlpha = al; x.drawImage(p, u * k - p.width / 2, y * k - p.height / 2); }
    x.globalAlpha = 1; if (surer) don = requestAnimationFrame(ciz3); else hr.dataset.hazir = 1; };
  const oyna = () => { if (!don) don = requestAnimationFrame(ciz3); };
  kur(); hr.classList.add('dizili'); if (sade) oyna(); else new IntersectionObserver((e, o) => { if (e.some(q => q.isIntersecting)) { o.disconnect(); bas = performance.now(); oyna(); } }, { threshold: .15 }).observe(hr);
  sehir.forEach(c => c.b.addEventListener('click', () => { if (sade) return; dalga = { x: c.x, y: c.y, t: performance.now() }; oyna(); }));
  hr._tazele = () => { kur(); oyna(); }; hr._bastan = () => { if (sade) return; bas = performance.now(); oyna(); };
  let hz; addEventListener('resize', () => { clearTimeout(hz); hz = setTimeout(() => { kur(); oyna(); }, 160); });
}

/* Tablo sıralama, birim ve grup seçimi */
$$('table.sirali').forEach(t => $$('thead th.s:not(.trend)', t).forEach(th => { const b = el('button', 'sirala', th.textContent); b.type = 'button'; th.replaceChildren(b); const ix = [...th.parentNode.children].indexOf(th);
  b.addEventListener('click', () => { const yon = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1; $$('th', t).forEach(x => x.removeAttribute('aria-sort')); th.setAttribute('aria-sort', yon === 1 ? 'ascending' : 'descending');
    const d = tr => { const c = tr.children[ix]?.dataset.v; return c ? +c : null; }, tb = $('tbody', t); [...tb.children].sort((a, b) => { const x = d(a), y = d(b); return x == null ? (y == null ? 0 : 1) : y == null ? -1 : (x - y) * yon; }).forEach(r => tb.append(r)); }); }));
$('#satis-suz')?.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; $$('button', b.parentNode).forEach(x => x.setAttribute('aria-pressed', x === b)); $$('#bolgeler tbody tr').forEach(t => t.hidden = b.dataset.suz !== '' && t.dataset.satis !== b.dataset.suz); });
const mt = $('#masa-tablo');
mt?.addEventListener('click', e => { const b = e.target.closest('.cip button'); if (!b) return; $$('button', b.parentNode).forEach(x => x.setAttribute('aria-pressed', x === b));
  if (b.dataset.tablo) $$('[data-icerik]', mt).forEach(x => x.hidden = x.dataset.icerik !== b.dataset.tablo); else $$('[data-tl]', mt).forEach(x => x.textContent = b.dataset.birim === 'kg' ? n(x.dataset.tl / 1000, 2) : n(+x.dataset.tl)); });
$('#csv')?.addEventListener('click', () => { const k = ['d12', 'd10', 'd8', 'kangal_n', 'kangal_d', 'hasir'].filter(x => P.items[x]); indir(new Blob(['\ufeffBölge;' + k.map(x => `${P.items[x].short} (KDV ${P.items[x].kdv})`).join(';') + ';Tarih\n' + P.regions.filter(r => Object.keys(r.p).length).map(r => [r.name, ...k.map(x => r.p[x]?.v ?? ''), Object.values(r.p)[0].d].join(';')).join('\n')], { type: 'text/csv' }), `demir-fiyatlari-${P.date}.csv`); });
/* Paylaşılabilir günlük fiyat kartı (PNG) */
$('#kart-indir')?.addEventListener('click', async () => {
  const L = P.regions.filter(r => r.p.d12), W = 1080, sat = 74, H = 470 + L.length * sat + 190, c = el('canvas'), x = c.getContext('2d'); c.width = W; c.height = H; await document.fonts.ready; const yz = (t, X, Y, f, r, h = 'left') => { x.font = `${f} "Sofia Sans",sans-serif`; x.fillStyle = r; x.textAlign = h; x.fillText(t, X, Y); };
  x.fillStyle = '#0d1114'; x.fillRect(0, 0, W, H); const g = x.createLinearGradient(0, 0, W, 0); g.addColorStop(0, '#8f9ea8'); g.addColorStop(.45, '#f0a44a'); g.addColorStop(1, '#f04a2c'); x.fillStyle = g; x.fillRect(0, 0, W, 10);
  const lg = new Image(); lg.src = $('.logo img').src; try { await lg.decode(); x.drawImage(lg, 70, 62, 84 * lg.width / lg.height, 84); } catch {}
  yz(V.kart[0], 70, 246, '700 64px', '#fff'); yz(`${new Date(P.date + 'T12:00').toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' })}. ₺/ton, KDV dahil`, 70, 298, '500 32px', '#a9b5bc');
  const kx = [620, 815, 1010], ks = ['d12', 'd10', 'd8']; let y = 390; ks.forEach((k, i) => yz(P.items[k]?.short ?? '', kx[i], y, '600 30px', '#a9b5bc', 'right')); yz('Bölge', 70, y, '600 30px', '#a9b5bc'); y += 22;
  L.forEach(r => { x.fillStyle = '#2c363d'; x.fillRect(70, y, W - 140, 2); yz(r.name, 70, y + 50, '700 38px', '#fff'); ks.forEach((k, i) => yz(r.p[k] ? n(r.p[k].v) : '–', kx[i], y + 50, '700 38px', i ? '#d5dde1' : '#f0a44a', 'right')); y += sat; });
  x.fillStyle = '#2c363d'; x.fillRect(70, y, W - 140, 2); yz($('.ust-tel').textContent.trim(), 70, y + 90, '700 52px', '#fff'); yz(V.kart[1], 70, y + 138, '500 27px', '#a9b5bc'); yz(V.kart[2], W - 70, y + 90, '500 27px', '#87949c', 'right');
  c.toBlob(b => indir(b, `turkcelik-fiyat-${P.date}.png`)); document.body.dataset.kart = `${W}x${H}`; });

/* ---- Tır yükleme: her tır kasasında 13 kat demir, yeni kat kor halinde iner ---- */
const tf = $('#tir');
if (tf) {
  const KAT = 13, saha = $('#tirlar'), t = k => $(`[data-t=${k}]`, tf);
  const tirYap = () => { const s = sv('svg', { viewBox: '0 0 340 112', class: 'tir' }), r = (x, y, w, h, c, rx = 0) => { const q = sv('rect', { x, y, width: w, height: h, rx, class: c }); s.append(q); return q; };
    r(6, 72, 246, 6, 't-sasi', 1); r(8, 32, 3, 40, 't-dikme'); r(88, 32, 3, 40, 't-dikme'); r(168, 32, 3, 40, 't-dikme'); r(246, 24, 5, 48, 't-dikme');
    for (let i = 0; i < KAT; i++) { const q = r(13 + (i % 2) * 2, 68.6 - i * 3.1, 229, 2.8, 't-demir', 1.3); q.style.setProperty('--i', i % KAT); }
    s.append(sv('path', { d: 'M262 84V32q0-6 6-6h34q6 0 9 6l15 26q3 5 3 10v16z', class: 't-kabin' }), sv('path', { d: 'M294 33h8q3 0 5 3l12 21h-25z', class: 't-cam' })); r(250, 78, 80, 6, 't-sasi', 1);
    [34, 60, 86, 268, 310].forEach(x => { s.append(sv('circle', { cx: x, cy: 90, r: 12, class: 't-teker' }), sv('circle', { cx: x, cy: 90, r: 5, class: 't-jant' })); }); return s; };
  const ciz2 = () => { const ton = Math.min(1e5, Math.max(0, tam(tf.ton.value))), c = +tf.cap.value, say = Math.ceil(ton / V.tir), gor = Math.max(1, Math.min(V.tirGor, say)), ad = Math.floor(ton * 1000 / V.cubuk[c]), bos = say * V.tir - ton;
    while (saha.children.length > gor) saha.lastChild.remove(); while (saha.children.length < gor) saha.append(tirYap());
    [...saha.children].forEach((s, i) => { const yuk = Math.max(0, Math.min(V.tir, ton - i * V.tir)), kat = yuk ? Math.max(1, Math.round(yuk / V.tir * KAT)) : 0; $$('.t-demir', s).forEach((q, j) => q.classList.toggle('var', j < kat)); });
    saha.dataset.tir = say; saha.dataset.kat = $$('.t-demir.var', saha).length; t('tir').textContent = `${n(say)} tır`;
    t('bilgi').textContent = ton ? `${n(ton)} ton, Ø${c} ile yaklaşık ${n(ad)} çubuk. ${bos >= 1 ? `Son tırda ${n(bos)} tonluk yer var.` : 'Tırlar tam dolu.'}` + (say > V.tirGor ? ` Görselde ilk ${V.tirGor} tır var.` : '') : 'Tonaj girin.';
    t('wa').href = waUrl(`Merhaba, ${n(ton)} ton Ø${c} nervürlü demir (yaklaşık ${n(ad)} çubuk, ${n(say)} tır) için fiyat almak istiyorum.`, 'tir'); };
  tf.kay.addEventListener('input', () => { tf.ton.value = tf.kay.value; ciz2(); }); tf.ton.addEventListener('input', () => { tf.kay.value = tam(tf.ton.value); ciz2(); }); tf.cap.addEventListener('change', ciz2); tf.addEventListener('submit', e => e.preventDefault());
  new IntersectionObserver((g, o) => { if (g.some(x => x.isIntersecting)) { o.disconnect(); ciz2(); } }, { threshold: .15 }).observe(saha);
}


/* ---- Çubuk istifi ----
   Girilen adet kadar çubuğun kesiti, çapa orantılı. Yeni çubuk kor halinde gelir, çeliğe soğur. */
function istifKur(cv, not) {
  const cx = cv.getContext('2d'), AZ = 700, sakin = matchMedia('(prefers-reduced-motion:reduce)').matches; let W, H, dpr, yer = [], boy = 0, bas = [], cap = 0, raf = 0, kalip = {};
  /* Kesit kalıbı: testere izli yüz, koyu kabuk, iki nervür */
  const cizKalip = (d, sicak, v) => { const k = document.createElement('canvas'), s = Math.ceil(d * 1.16 * dpr); k.width = k.height = s; const c = k.getContext('2d'), r = d * dpr / 2; c.translate(s / 2, s / 2); c.rotate(v * 1.05 + .3);
    c.fillStyle = sicak ? '#b3280f' : '#363e44'; [0, Math.PI].forEach(a => { c.save(); c.rotate(a); c.beginPath(); c.moveTo(r * .9, -r * .2); c.lineTo(r * 1.1, -r * .1); c.lineTo(r * 1.1, r * .1); c.lineTo(r * .9, r * .2); c.fill(); c.restore(); });
    c.beginPath(); c.arc(0, 0, r * .985, 0, 7); c.fill(); c.rotate(-(v * 1.05 + .3));
    const g = c.createLinearGradient(-r * .7, -r * .8, r * .6, r * .8); (sicak ? [[0, '#ffe2a0'], [.4, '#ff9d3f'], [1, '#e2431b']] : [[0, '#eef1f2'], [.45, '#b9c2c7'], [1, '#7f8a91']]).forEach(x => g.addColorStop(...x));
    c.beginPath(); c.arc(0, 0, r * .9, 0, 7); c.fillStyle = g; c.fill(); c.save(); c.clip(); c.rotate(.5 + v * .7);
    if (r > 7) { c.lineWidth = Math.max(.5, r * .012); for (let y = -r; y < r; y += Math.max(2, r * .075)) { c.strokeStyle = (Math.round(y * 7) & 1) ? '#ffffff2e' : '#1d252a1f'; c.beginPath(); c.arc(0, y - r * 3, r * 3, .9, 2.25); c.stroke(); } } c.restore();
    const gl = c.createRadialGradient(-r * .22, -r * .28, r * .35, 0, 0, r * .92); gl.addColorStop(0, '#14191d00'); gl.addColorStop(1, sicak ? '#7a140a80' : '#14191d73'); c.fillStyle = gl; c.beginPath(); c.arc(0, 0, r * .9, 0, 7); c.fill();
    c.lineWidth = Math.max(.6, r * .03); c.strokeStyle = sicak ? '#fff0c888' : '#ffffffa6'; c.beginPath(); c.arc(0, 0, r * .87, Math.PI * .95, Math.PI * 1.6); c.stroke(); return k; };
  const olcu = () => { const b = cv.getBoundingClientRect(); dpr = Math.min(2, devicePixelRatio || 1); W = b.width; H = b.height; cv.width = W * dpr; cv.height = H * dpr; };
  const diz = (mm, adet) => { const N = Math.min(adet, AZ); if (!N || W < 80 || H < 80) return { d: 0, p: [] }; let en = null; const tavan = H * .0125;
    for (let t = 1; t <= N; t++) { const sat = []; let kal = N, g = t; while (kal > 0 && g > 0) { const x = Math.min(g, kal); sat.push(x); kal -= x; g--; } if (kal > 0) continue; const d = Math.min((W - 24) / (t + .1), (H - 26) / (1 + (sat.length - 1) * .866 + .06), mm * tavan); if (!en || d > en.d * 1.001 || (d >= en.d * .999 && Math.abs(t / sat.length - 1.7) < Math.abs(en.t / en.sat.length - 1.7))) en = { d, t, sat }; }
    const { d, t, sat } = en, x0 = (W - t * d) / 2 + d / 2, p = []; sat.forEach((n, r) => { const kay = Math.floor((t - r - n) / 2); for (let i = 0; i < n; i++) p.push([x0 + r * d / 2 + (i + kay) * d, H - 14 - d / 2 - r * d * .866]); }); return { d, p }; };
  const kare = t => { raf = 0; cx.setTransform(dpr, 0, 0, dpr, 0, 0); cx.clearRect(0, 0, W, H); let canli = false;
    if (yer.length) { const xs = yer.map(p => p[0]), a = Math.min(...xs) - boy / 2, b = Math.max(...xs) + boy / 2, kor = bas.reduce((s, x) => s + (t < x ? 0 : Math.max(0, 1 - (t - x) / 1700)), 0) / yer.length; cx.save(); cx.translate((a + b) / 2, H - 13); cx.scale((b - a) / 2 + 40, 15 + kor * 26); const g = cx.createRadialGradient(0, 0, 0, 0, 0, 1); g.addColorStop(0, `rgba(${150 + kor * 105 | 0},${165 - kor * 45 | 0},${175 - kor * 125 | 0},${.3 + kor * .35})`); g.addColorStop(1, 'rgba(120,130,140,0)'); cx.fillStyle = g; cx.beginPath(); cx.arc(0, 0, 1, 0, 7); cx.fill(); cx.restore(); }
    const cizi = boy * 1.16; yer.forEach(([x, y], i) => { const yas = t - bas[i]; if (yas < 0) { canli = true; return; } const dus = Math.min(1, yas / 420), e = 1 - (1 - dus) ** 3, yy = y - (1 - e) * 60, isi = Math.max(0, 1 - yas / 1700); if (isi > 0) canli = true;
      cx.globalAlpha = Math.min(1, yas / 120); cx.drawImage(kalip['s' + i % 4], x - cizi / 2, yy - cizi / 2, cizi, cizi); if (isi > 0) { cx.globalAlpha = isi ** .8 * Math.min(1, yas / 120); cx.drawImage(kalip['k' + i % 4], x - cizi / 2, yy - cizi / 2, cizi, cizi); } cx.globalAlpha = 1; });
    if (canli) raf = requestAnimationFrame(kare); };
  const ayarla = (mm, adet) => { const eski = cap === mm ? yer.length : 0, { d, p } = diz(mm, adet), simdi = performance.now(); if (d !== boy || !kalip.s0) { kalip = {}; if (d) for (let v = 0; v < 4; v++) { kalip['s' + v] = cizKalip(d, false, v); kalip['k' + v] = cizKalip(d, true, v); } }
    const yeni = p.length - eski, ara = yeni > 0 ? Math.min(45, 700 / yeni) : 0; bas = p.map((_, i) => sakin ? -1e5 : i < eski ? (bas[i] ?? -1e5) : simdi + (i - eski) * ara); boy = d; yer = p; cap = mm; cv.dataset.cubuk = p.length;
    not.hidden = adet <= AZ; not.textContent = `Görselde ilk ${n(AZ)} çubuk var`; if (!raf) raf = requestAnimationFrame(kare); };
  olcu(); let son = [16, 0]; new ResizeObserver(() => { const e = W + 'x' + H; olcu(); if (e !== W + 'x' + H) { kalip = {}; const b = bas; ayarla(...son); bas = yer.map((_, i) => b[i] ?? -1e5); } else { cv.width = cv.width; if (!raf) raf = requestAnimationFrame(kare); } }).observe(cv);
  return (mm, adet) => { son = [mm, adet]; ayarla(mm, adet); };
}

/* ---- Ana sayfa ağırlık hesabı ---- */
const ol = $('#olcer');
if (ol) {
  const o = k => $(`[data-o=${k}]`, ol), istif = istifKur($('#istif'), $('#istif-not'));
  try { const k = JSON.parse(localStorage.getItem('olcer') || 'null'); if (k && V.cubuk[k[0]] && k[1] > 0) { ol.cap.value = k[0]; ol.elements.adet.value = k[1]; } } catch {}
  const hes = () => { const c = +ol.cap.value, ad = tam(ol.elements.adet.value), top = ad * V.cubuk[c];
    o('kg').textContent = n(top, 2) + '\u00a0kg'; o('islem').textContent = `${n(ad)} × ${n(V.cubuk[c], 2)} kg` + (top >= 1000 ? ` (${n(top / 1000, 3)} ton)` : '');
    o('wa-kg').href = waUrl(`Merhaba, ${n(ad)} adet Ø${c} nervürlü demir (12 m, teorik ${n(top, 2)} kg) için fiyat almak istiyorum.`, 'agirlik'); istif(c, ad); try { localStorage.setItem('olcer', JSON.stringify([c, ad])); } catch {} };
  ol.addEventListener('click', e => { const b = e.target.closest('[data-ek]'); if (b) { ol.elements.adet.value = Math.max(0, tam(ol.elements.adet.value) + +b.dataset.ek); hes(); } });
  ol.addEventListener('input', hes); ol.addEventListener('submit', e => e.preventDefault()); hes();
}
/* Ürün seçkisi */
const sc = $('#secki');
if (sc) { const sec = e => { const a = e.target.closest('a[data-i]'); if (a) { $$('a[data-i]', sc).forEach(x => x.classList.toggle('sec', x === a)); $$('.secki-foto img', sc).forEach((x, i) => x.classList.toggle('sec', i === +a.dataset.i)); } }; sc.addEventListener('pointerover', sec); sc.addEventListener('focusin', sec); }

/* ---- Terminal ---- */
const tg = $('#t-grafik');
if (tg) {
  const tb = $('#t-bolge'), tk = $('#t-kalem'); let son = null;
  const uygun = () => { const r = bolge(tb.value); $$('option', tk).forEach(o => { const genel = ['hammadde', 'doviz'].includes(o.dataset.grp); o.disabled = r ? !r.p[o.value] : !P.avg[o.value]; if (genel && !r) o.disabled = !P.avg[o.value]; }); if (tk.selectedOptions[0]?.disabled) tk.value = $$('option', tk).find(o => !o.disabled)?.value ?? 'd12'; };
  tg._yukle = () => { uygun(); const r = bolge(tb.value), ad = r?.name ?? 'Türkiye ortalaması', it = P.items[tk.value], hz = `${ad}, ${it.short}`;
    yukle(tg, tb.value, tk.value, ad, !!r, (a, birim) => { son = { a, ad: hz }; $('#t-baslik').textContent = hz; const v = a.v, d = a.endeks || it.grp === 'doviz' ? 2 : 0;
      $('#t-ozet').textContent = v.length ? `${n(v.at(-1), a.endeks ? 2 : d)} ${birim}, dönemde ${yuzde((v.at(-1) / v[0] - 1) * 100)}. En düşük ${n(Math.min(...v), d)}, en yüksek ${n(Math.max(...v), d)}` : 'Kayıt yok';
      const t = $('#t-tablo tbody'); t.replaceChildren(...a.d.map((x, i) => { const tr = el('tr'), p = i ? (v[i] / v[i - 1] - 1) * 100 : 0; tr.append(el('td', '', tarihTr(x)), el('td', 's', n(v[i], d) + ' ' + birim), el('td', 's', yuzde(p))); return tr; }).reverse().slice(0, 400)); }); };
  tb.addEventListener('change', tg._yukle); tk.addEventListener('change', tg._yukle);
  if (!$$('option', tb).some(o => o.defaultSelected)) tb.value = 'ortalama';
  tg._yukle();
  $('#t-csv').addEventListener('click', () => { if (!son) return; const u = URL.createObjectURL(new Blob(['\ufeffTarih;Değer\n' + son.a.d.map((d, i) => d + ';' + String(son.a.v[i]).replace('.', ',')).join('\n')], { type: 'text/csv' })), a = el('a'); a.href = u; a.download = son.ad.replace(/[^\wğüşıöçĞÜŞİÖÇ]+/g, '-') + '.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(u), 1e3); });

  const fr = $('#t-fark'); fr._yukle = () => { const al1 = x => x?.v ?? x?.e, ort = al1(P.avg.d12), pn = !P.open, liste = P.regions.filter(r => r.p.d12); fr.replaceChildren();
  if (ort != null) { const f = liste.map(r => [r.name, al1(r.p.d12) - ort]).sort((a, b) => b[1] - a[1]), mx = Math.max(...f.map(x => Math.abs(x[1])), pn ? .1 : 1);
    f.forEach(([ad, x]) => { const s = el('div', 'fark'), k = el('div'), i = el('i', x >= 0 ? 'p' : 'n'); i.style.width = Math.abs(x) / mx * 50 + '%'; k.append(i); s.title = `${ad}: ${pn ? n(ort + x, 2) + ' puan' : para(ort + x)}`; s.append(el('span', '', ad), k, el('b', '', (x > 0 ? '+' : x < 0 ? '−' : '') + n(Math.abs(x), pn ? 2 : 0))); fr.append(s); });
  } else fr.append(el('p', 'soluk', 'Bölge fiyatları için satış ekibimize yazın.')); }; fr._yukle();

  /* Hızlı hesap: ton, adet ve metre birbirini doldurur; fiyat yalnızca bu ekranda kalır */
  const qf = $('#q-form'); let asil = 'ton', qMetin = '';
  const qHes = e => { const h = e?.target?.name; if (['ton', 'adet', 'metre'].includes(h)) asil = h; const k = KG[+qf.cap.value], v = oku(qf[asil].value), w = { ton: v * 1000, adet: v * k * V.boy, metre: v * k }[asil];
    const yazi = { ton: n(w / 1000, 3), adet: n(w / k / V.boy), metre: n(w / k, 1) }; for (const a in yazi) if (a !== asil) qf[a].value = w ? yazi[a] : '';
    const f = oku(qf.fiyat.value), kd = V.kdv / 100, mat = w / 1000 * (qf.dahil.value === '1' ? f / (1 + kd) : f), kdv = mat * kd, top = mat + kdv, uyg = top > V.sinir, tv = uyg ? kdv * V.tevkifat / 10 : 0, var1 = w && f;
    const L = [['Ağırlık', w ? kg(w) : '–'], ['Tır', w ? n(w / 1000 / V.tir, 1) : '–'], ['Mal bedeli', var1 ? para(mat, 2) : '–'], [`KDV (%${n(V.kdv)})`, var1 ? para(kdv, 2) : '–'], ['Fatura toplamı', var1 ? para(top, 2) : '–'], [`Satıcıya ödenecek${uyg && V.tevkifat ? `, ${V.tevkifat}/10 tevkifatlı` : ''}`, var1 ? para(top - tv, 2) : '–']];
    $('#q-liste').replaceChildren(...L.map(([a, b]) => { const d = el('div'); d.append(el('dt', '', a), el('dd', '', b)); return d; })); qMetin = [`Ø${qf.cap.value} nervürlü demir`, `${qf.adet.value || 0} adet, ${qf.metre.value || 0} metre`, ...L.filter(x => x[1] !== '–').map(x => x.join(': '))].join('\n'); };
  qf.addEventListener('input', qHes); qf.addEventListener('submit', e => e.preventDefault()); qHes();
  $('#q-kopya').onclick = async e => { const d = e.currentTarget; try { await navigator.clipboard.writeText(qMetin); d.textContent = 'Kopyalandı'; } catch { d.textContent = 'Kopyalanamadı'; } setTimeout(() => d.textContent = 'Hesabı kopyala', 1800); };

  /* Komut satırı: "ankara 16mm 25 ton", "izmir 8 400 adet" */
  const sade = s => s.toLocaleLowerCase('tr').replace(/ı/g, 'i').replace(/ş/g, 's').replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ö/g, 'o').replace(/ç/g, 'c').replace(/i̇/g, 'i');
  const kom = $('#komut'), giris = $('#komut-g'), cik = $('#komut-sonuc');
  const yaz = (...x) => { cik.replaceChildren(...x); cik.hidden = false; };
  const calis = () => { let s = ' ' + sade(giris.value) + ' '; if (!s.trim()) return;
    const r = P.regions.find(r => s.includes(sade(r.name))) ?? bolge(V.bolge), ek = !P.regions.some(r => s.includes(sade(r.name)));
    const m = s.match(/([\d.,]+)\s*(ton|kg|adet|boy|metre|m)(?![a-z0-9])/); if (m) s = s.replace(m[0], ' ');
    const c = s.match(/(?:ø|o|q|\s)(\d{1,2})\s*(?:mm|luk|lik)?(?=\s)/), cap = c ? +c[1] : 0;
    if (!KG[cap]) return yaz(el('p', '', 'Çap anlaşılamadı. Şöyle yazın: ankara 16mm 25 ton'));
    const ad = m ? oku(m[1]) : 1, b = m?.[2] ?? 'ton', kilo = { ton: ad * 1000, kg: ad, adet: ad * KG[cap] * V.boy, boy: ad * KG[cap] * V.boy, metre: ad * KG[cap], m: ad * KG[cap] }[b], f = fiyat(r.slug, cap);
    const a = el('a', 'dgm wa', 'Kesin fiyat sor'); a.href = waUrl(`Merhaba, ${r.name} teslim Ø${cap} nervürlü demir, ${kg(kilo)} için kesin fiyat almak istiyorum.`, 'komut'); a.target = '_blank'; a.rel = 'noopener';
    yaz(el('span', '', `${r.name}, Ø${cap}, ${kg(kilo)}${ek ? ' (bölge yazılmadı, varsayılan alındı)' : ''}`), el('strong', '', f == null ? 'Fiyatı satıştan alın' : para(f * kilo / 1000)),
      el('p', '', (f == null ? '' : `${para(f)}/ton, KDV dahil. `) + `${n(kilo / (KG[cap] * V.boy))} adet ${n(V.boy)} m boy, ${n(kilo / KG[cap])} metre, ${n(kilo / 1000 / V.tir, 1)} tır.`), a);
    if (r.p.d12) { tb.value = r.slug; if (r.p[kalemOf(cap)]) tk.value = kalemOf(cap); tg._yukle(); } };
  kom.addEventListener('submit', e => { e.preventDefault(); calis(); });
  $$('[data-komut]').forEach(b => b.addEventListener('click', () => { giris.value = b.dataset.komut; calis(); }));
}

/* ---- Hesaplama araçları ---- */
const sek = $$('.sekmeler [role=tab]');
if (sek.length) {
  const ac = (id, yaz = true) => { sek.forEach(b => { const s = b.getAttribute('aria-controls') === id; b.setAttribute('aria-selected', s); b.tabIndex = s ? 0 : -1; $('#' + b.getAttribute('aria-controls')).hidden = !s; }); if (yaz) history.replaceState(null, '', '#' + id); };
  sek.forEach((b, i) => { b.addEventListener('click', () => ac(b.getAttribute('aria-controls'))); b.addEventListener('keydown', e => { const k = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (k) { const h = sek[(i + k + sek.length) % sek.length]; h.focus(); h.click(); } }); });
  const hashAc = () => { const h = location.hash.slice(1); if (sek.some(b => b.getAttribute('aria-controls') === h)) ac(h, false); }; hashAc(); addEventListener('hashchange', hashAc);

  /* Çubuk ağırlığı listesi: yalnızca kg */
  const cs = $$('#c-satir tr'); let cMetin = '';
  const cHes = () => { let top = 0, say = 0; const L = [], kayit = {}; cs.forEach(tr => { const c = +tr.dataset.cap, a = tam($('input', tr).value), w = a * V.cubuk[c]; $('b', tr).textContent = a ? n(w, 2) + '\u00a0kg' : '–'; tr.classList.toggle('dolu', a > 0); if (a) { top += w; say += a; kayit[c] = a; L.push(`Ø${c}: ${n(a)} adet × ${n(V.cubuk[c], 2)} kg = ${n(w, 2)} kg`); } });
    $('#c-kg').textContent = n(top, 2) + '\u00a0kg'; $('#c-adet').textContent = n(say); $('#c-ton').textContent = top ? n(top / 1000, 3) + ' ton' : '–'; cMetin = L.join('\n') + `\nToplam: ${n(top, 2)} kg`;
    $('#c-wa').href = waUrl('Merhaba, aşağıdaki liste için fiyat almak istiyorum (12 m çubuk):\n' + cMetin, 'cubuk'); try { localStorage.setItem('cubuk', JSON.stringify(kayit)); } catch {} };
  try { const k = JSON.parse(localStorage.getItem('cubuk') || '{}'); cs.forEach(tr => { if (k[tr.dataset.cap]) $('input', tr).value = k[tr.dataset.cap]; }); } catch {}
  $('#c-satir').addEventListener('input', cHes); $('#c-temizle').onclick = () => { cs.forEach(tr => $('input', tr).value = ''); cHes(); }; cHes();
  $('#c-kopya').onclick = async e => { try { await navigator.clipboard.writeText(cMetin); e.target.textContent = 'Kopyalandı'; } catch { e.target.textContent = 'Kopyalanamadı'; } setTimeout(() => e.target.textContent = 'Listeyi kopyala', 1800); };

  /* Metraj */
  const mg = $('#m-satir'), mb = $('#m-bolge'); let metraj = [], mTon = 0, mTutar = null;
  const satir = (cap = 12, mik = '', bir = 'adet') => { const tr = el('tr'), hc = (...x) => { const td = el('td'); td.append(...x); tr.append(td); return td; };
    const c = el('select'); Object.keys(KG).forEach(k => c.append(new Option('Ø' + k, k, false, +k === cap))); c.ariaLabel = 'Çap';
    const m = el('input'); m.inputMode = 'decimal'; m.value = mik; m.ariaLabel = 'Miktar'; const b = el('select'); [['adet', 'adet'], ['metre', 'metre'], ['ton', 'ton'], ['kg', 'kg']].forEach(([v, t]) => b.append(new Option(t, v, false, v === bir))); b.ariaLabel = 'Birim';
    const y = el('input'); y.inputMode = 'decimal'; y.value = n(V.boy); y.ariaLabel = 'Boy'; hc(c); hc(m); hc(b); hc(y); const o = [0, 1, 2].map(() => { const td = hc(); td.className = 's'; return td; });
    const s = el('button', 'sil', '×'); s.type = 'button'; s.ariaLabel = 'Satırı sil'; s.onclick = () => { tr.remove(); if (!mg.children.length) mg.append(satir()); mHes(); }; hc(s); tr._ = { c, m, b, y, o }; return tr; };
  const mHes = () => { metraj = []; let top = 0, eksik = false; [...mg.children].forEach(tr => { const { c, m, b, y, o } = tr._, cap = +c.value, k = KG[cap], v = oku(m.value), boy = oku(y.value) || V.boy, w = { adet: v * boy * k, metre: v * k, ton: v * 1000, kg: v }[b.value], f = fiyat(mb.value, cap);
      o[0].textContent = w ? kg(w) : '–'; o[1].textContent = w ? n(w / k / boy) : '–'; o[2].textContent = w && f != null ? para(f * w / 1000) : '–'; if (w) { metraj.push({ cap, w, f }); top += w; if (f == null) eksik = true; } });
    mTon = top / 1000; mTutar = eksik || !top ? null : metraj.reduce((a, x) => a + x.f * x.w / 1000, 0); $('#m-ton').textContent = kg(top); $('#m-tutar').textContent = eksik ? 'Bu bölgede eksik çap var' : para(mTutar); $('#m-tir').textContent = top ? n(Math.ceil(mTon / V.tir)) : '–';
    $('#m-wa').href = waUrl(`Merhaba, aşağıdaki liste için fiyat almak istiyorum (${mb.selectedOptions[0]?.text ?? ''}):\n` + metraj.map(x => `- Ø${x.cap}: ${kg(x.w)}`).join('\n') + `\nToplam: ${kg(top)}`, 'metraj'); };
  mg.append(satir(8, '500'), satir(12, '400'), satir(16, '250')); $('#metraj').addEventListener('input', mHes); $('#m-ekle').onclick = () => { mg.append(satir()); mHes(); mg.lastChild._.m.focus(); }; mHes();
  $('#m-teklif').addEventListener('click', () => { try { sessionStorage.setItem('metraj', JSON.stringify(metraj.map(x => ['Nervürlü demir Ø' + x.cap, (x.w / 1000).toFixed(3).replace('.', ',')]))); } catch {} });

  /* Maliyet, KDV, tevkifat */
  const mf = $('#mal-form'); let ozet = '';
  const malHes = () => { const t = oku(mf.ton.value), k = oku(mf.kdv.value) / 100, b0 = oku(mf.fiyat.value), birim = mf.kdvdahil.value === '1' ? b0 / (1 + k) : b0;
    const mal = t * birim, nak = t * oku(mf.nakliye.value), mat = mal + nak, kdv = mat * k, top = mat + kdv, uyg = top > V.sinir, tv = uyg ? kdv * mf.tevk.value / 10 : 0, od = top - tv;
    $('#r-odeme').textContent = b0 ? para(od, 2) : '–'; const L = [['Mal bedeli (KDV hariç)', mal, '#a9b5bc'], ...(nak ? [['Nakliye (KDV hariç)', nak, '#a9b5bc']] : []), [`Hesaplanan KDV (%${n(k * 100)})`, kdv], ['Satıcıya ödenecek KDV', kdv - tv, '#3e8fd0'], [`Alıcının beyan edeceği KDV${uyg ? '' : ' (sınır altı)'}`, tv, '#e5483f'], ['Fatura toplamı', top]];
    $('#r-liste').replaceChildren(...L.map(([a, v, r]) => { const d = el('div'), dt = el('dt'); if (r) { const i = el('i'); i.style.background = r; dt.append(i); } dt.append(a); d.append(dt, el('dd', '', b0 ? para(v, 2) : '–')); return d; }));
    [[mat, '#a9b5bc'], [kdv - tv, '#3e8fd0'], [tv, '#e5483f']].forEach(([v, r], i) => { const p = $('#r-pay').children[i]; p.style.cssText = `background:${r};width:${top ? v / top * 100 : 0}%`; });
    ozet = `Miktar: ${n(t, 2)} ton\n` + L.map(([a, v]) => `${a}: ${para(v, 2)}`).join('\n') + `\nSatıcıya ödenecek: ${para(od, 2)}`; $('#r-wa').href = waUrl('Merhaba, aşağıdaki hesap için kesin fiyat almak istiyorum:\n' + ozet, 'maliyet'); };
  const al = () => { const k = $('#mal-kalem').value, r = bolge($('#mal-bolge').value), v = r?.p[k]?.v, it = P.items[k]; if (v == null) { $('#mal-durum').textContent = `${r?.name ?? 'Bu bölge'} için ${it.short} fiyatı yayımlanmıyor. Başka bölge seçin veya fiyatı elle girin.`; return; }
    mf.fiyat.value = n(v); mf.kdvdahil.value = it.kdv === 'dahil' ? '1' : '0'; $('#mal-durum').textContent = `${r.name} ${it.short}: ${para(v)}/ton, KDV ${it.kdv}.`; malHes(); };
  mf.addEventListener('input', malHes); mf.addEventListener('submit', e => e.preventDefault()); $('#mal-al').onclick = al; al(); malHes();
  $('#m-maliyet').onclick = () => { if (mTon) mf.ton.value = n(mTon, 3); if (mTutar) { mf.fiyat.value = n(mTutar / mTon, 2); mf.kdvdahil.value = '1'; $('#mal-durum').textContent = 'Fiyat, metraj listesinin ton ortalamasıdır.'; } malHes(); ac('maliyet'); $('.sekmeler').scrollIntoView({ block: 'center' }); };
  $('#r-kopya').onclick = async e => { try { await navigator.clipboard.writeText(ozet); e.target.textContent = 'Kopyalandı'; } catch { e.target.textContent = 'Kopyalanamadı'; } setTimeout(() => e.target.textContent = 'Hesabı kopyala', 1800); };

  /* Çelik hasır */
  const hf = $('#has-form'); const metreKg = d => d * d * Math.PI / 4 * 7850 / 1e6;
  const hHes = e => { if (e?.target === hf.tip && hf.tip.value) { hf.d1.value = hf.d2.value = n(+hf.tip.value, hf.tip.value % 1 ? 1 : 0); hf.a1.value = hf.a2.value = '15'; } else if (['d1', 'd2', 'a1', 'a2'].includes(e?.target?.name)) hf.tip.value = '';
    const [ad, boy, en, d1, d2, a1, a2] = ['adet', 'boy', 'en', 'd1', 'd2', 'a1', 'a2'].map(x => oku(hf[x].value)); if (!(boy && en && a1 && a2)) return;
    const s1 = Math.floor(en * 100 / a1 + 1e-9) + 1, s2 = Math.floor(boy * 100 / a2 + 1e-9) + 1, w = s1 * boy * metreKg(d1) + s2 * en * metreKg(d2);
    $('#h-ton').textContent = kg(w * ad); $('#h-bir').textContent = n(w, 2) + ' kg'; $('#h-alan').textContent = n(ad * boy * en, 1) + ' m²'; $('#h-m2').textContent = n(w / (boy * en), 2) + ' kg/m²';
    $('#h-wa').href = waUrl(`Merhaba, çelik hasır fiyatı almak istiyorum: ${n(ad)} adet, ${n(boy, 2)} x ${n(en, 2)} m, tel ${n(d1, 1)}/${n(d2, 1)} mm, aralık ${n(a1)}x${n(a2)} cm. Teorik ağırlık ${kg(w * ad)}.`, 'hasir'); };
  hf.addEventListener('input', hHes); hf.addEventListener('submit', e => e.preventDefault()); hHes();

  /* İnşaat alanı */
  const inf = $('#ins-form'), iHes = () => { const al = oku(inf.alan.value) * oku(inf.kat.value), t = al * oku(inf.kg.value) * (1 + oku(inf.fire.value) / 100) / 1000, f = fiyat($('#ins-bolge').value, 16);
    $('#i-ton').textContent = n(t, 1) + ' ton'; $('#i-alan').textContent = n(al) + ' m²'; $('#i-tutar').textContent = f == null ? '–' : para(f * t); $('#i-tir').textContent = n(Math.ceil(t / V.tir)); $('#i-wa').href = waUrl(`Merhaba, ${n(al)} m² inşaat için yaklaşık ${n(t, 1)} ton nervürlü demir fiyatı almak istiyorum.`, 'insaat'); };
  inf.addEventListener('input', iHes); inf.addEventListener('submit', e => e.preventDefault()); iHes();
}

/* Teklif formu satırları */
const kl = $('#kalemler');
if (kl) {
  const ekle = (u = '', t = '') => { const k = kl.firstElementChild.cloneNode(true), i = $$('input', k); i[0].value = u; i[1].value = t; kl.append(k); return i[0]; };
  $('#kalem-ekle').onclick = () => ekle().focus(); kl.addEventListener('click', e => { const s = e.target.closest('.sil'); if (s && kl.children.length > 1) s.parentElement.remove(); });
  try { const m = JSON.parse(sessionStorage.getItem('metraj') || 'null'); sessionStorage.removeItem('metraj'); if (m?.length && !$('.hata')) { m.forEach(x => ekle(...x)); kl.firstElementChild.remove(); } } catch {}
}

$$('[data-yazdir]').forEach(b => b.addEventListener('click', () => print()));
/* Ziyaret sayacı */
if ($('[data-sayac]')) fetch(BASE + '/api/ziyaret', { method: 'POST' }).then(r => r.json()).then(j => { if (j.toplam != null) $$('[data-sayac]').forEach(e => e.textContent = n(j.toplam)); }).catch(() => {});

/* Sayfa açıldıktan sonra kaynağı arka planda yokla (sunucu kendi aralığını uygular) */
addEventListener('load', () => setTimeout(() => fetch(BASE + '/api/yenile', { method: 'POST' }).catch(() => {}), 1500));

/* Açık bırakılan terminal ve misafir ekranı: sayfa yenilenmeden, yazılanlar silinmeden veri tazelenir */
const ek = $('#ekran');
if (tg || ek) {
  const ARA = 3e5, durum = $('#ek-durum'); let sonT = Date.now(), eskiP = JSON.stringify(P), calisir = false;
  const tazele = async () => { if (calisir) return; calisir = true; sonT = Date.now();
    try {
      await fetch(BASE + '/api/yenile', { method: 'POST' }).catch(() => {});
      const r = await fetch(location.pathname + location.search, { cache: 'no-store' }); if (!r.ok) throw new Error(r.status);
      const d = new DOMParser().parseFromString(await r.text(), 'text/html'), yeni = JSON.parse($('#veri', d).textContent).pano, ys = JSON.stringify(yeni), ayni = ys === eskiP;
      if (ek && $('script[src]', d)?.getAttribute('src') !== $('script[src]').getAttribute('src')) { location.reload(); return; }
      $$('[data-taze]').forEach(e => { const y = $(`[data-taze="${e.dataset.taze}"]`, d); if (y && (!ayni || e.dataset.taze === 'zaman')) { e.innerHTML = y.innerHTML; kivCiz(e); } });
      if (!ayni) { eskiP = ys; Object.assign(P, yeni); [tg, $('#t-fark'), $('#ek-grafik')].forEach(e => e?._yukle?.());
        if (hr) { $$('[data-bolge]', hr).forEach(b => { const y = $(`#harita [data-bolge="${b.dataset.bolge}"]`, d); if (y) { b.style.cssText = y.style.cssText; b.innerHTML = y.innerHTML; } }); hr._tazele?.(); } }
      if (durum) { durum.textContent = durum.dataset.asil; durum.classList.remove('kopuk'); }
    } catch { if (durum) { durum.textContent = 'Bağlantı yok, son alınan veri gösteriliyor.'; durum.classList.add('kopuk'); } }
    finally { calisir = false; } };
  setInterval(tazele, ARA); addEventListener('online', tazele); document.addEventListener('visibilitychange', () => { if (!document.hidden && Date.now() - sonT > ARA) tazele(); }); document.addEventListener('tazele', tazele);
}

/* ---- Misafir ekranı ---- */
if (ek) {
  const g = $('#ek-grafik'), sh = $$('.sahneler article', ek), cz = $('#ek-cizgi'), sure = ek.dataset.sure * 1000, dur = $('#ek-dur'); let i = -1, zam = 0;
  if (g) { g._yukle = () => yukle(g, 'ortalama', 'd12', 'TCD', false); g._yukle(); }
  const saat = () => { const t = new Date(); $('#ek-saat').textContent = t.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' }); $('#ek-tarih').textContent = t.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric', weekday: 'long' }); }; saat(); setInterval(saat, 1000);
  const git = k => { i = (k + sh.length) % sh.length; sh.forEach((a, j) => { a.classList.toggle('acik', j === i); a.setAttribute('aria-hidden', j !== i); }); if (hr && sh[i].contains(hr)) hr._bastan?.(); clearTimeout(zam); cz.replaceChildren();
    if (dur.getAttribute('aria-pressed') === 'true' || sh.length < 2) return; const c = el('i'); c.style.animationDuration = sure + 'ms'; cz.append(c); zam = setTimeout(() => git(i + 1), sure); }; git(0);
  dur.onclick = () => { const d = dur.getAttribute('aria-pressed') !== 'true'; dur.setAttribute('aria-pressed', d); dur.textContent = d ? 'Devam et' : 'Duraklat'; git(i); };
  const tamB = $('#ek-tam'), tam1 = () => document.fullscreenElement ? document.exitFullscreen() : ek.ownerDocument.documentElement.requestFullscreen?.().catch(() => {}); tamB.onclick = tam1;
  document.addEventListener('fullscreenchange', () => tamB.lastChild.textContent = document.fullscreenElement ? 'Tam ekrandan çık' : 'Tam ekran');
  /* Karşılama yazısı yalnızca bu cihazda saklanır */
  const yz = $('#ek-yazi'), sl = $('#ek-selam'), selam = () => { sl.textContent = yz.value.trim(); sl.hidden = !sl.textContent; try { localStorage.setItem('ekran-selam', yz.value.trim()); } catch {} };
  try { yz.value = localStorage.getItem('ekran-selam') || ''; } catch {} selam(); yz.addEventListener('input', selam); $('#ek-kumanda').addEventListener('submit', e => { e.preventDefault(); yz.blur(); });
  /* Fare durunca düğmeler ve imleç kaybolur; ekran uykuya geçmez */
  let bos; const oyna1 = () => { ek.classList.remove('sessiz'); clearTimeout(bos); bos = setTimeout(() => { if (!$('#ek-kumanda').contains(document.activeElement) || document.activeElement !== yz) ek.classList.add('sessiz'); }, 3500); }; ['pointermove', 'pointerdown', 'keydown'].forEach(o => addEventListener(o, oyna1)); oyna1();
  const uyanik = () => { if (!document.hidden) navigator.wakeLock?.request('screen').catch(() => {}); }; uyanik(); document.addEventListener('visibilitychange', uyanik);
  addEventListener('keydown', e => { if (e.target === yz || e.ctrlKey || e.metaKey || e.altKey) return; if (e.key === 'ArrowRight') git(i + 1); else if (e.key === 'ArrowLeft') git(i - 1); else if (e.key.toLowerCase() === 'f') tam1(); });
}
})();
