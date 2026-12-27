/* Ana sayfa çubuk istifi. Girilen adet kadar nervürlü çubuk, çapa orantılı.
   istifKur 3B çizer (WebGL2); cihaz desteklemiyorsa kesit görünümüne (2B) düşer. Kütüphane kullanmaz. */
const ISTIF_AZ = 700, ISTIF_SOGU = 1700;

/* Çubukları piramit dizer: d = çizilen çap, p = [x, y] merkezler (y, zeminden yukarı) */
function istifDiz(en, boy, mm, adet, tavan) {
  const N = Math.min(adet, ISTIF_AZ); if (!N || en < 40 || boy < 40) return { d: 0, p: [] }; let iyi = null;
  for (let t = 1; t <= N; t++) { const sat = []; let kal = N, g = t; while (kal > 0 && g > 0) { const x = Math.min(g, kal); sat.push(x); kal -= x; g--; } if (kal > 0) continue;
    const d = Math.min(en / (t + .1), boy / (1.06 + (sat.length - 1) * .866), mm * tavan), fark = Math.abs(t / sat.length - 1.7);
    if (!iyi || d > iyi.d * 1.001 || (d >= iyi.d * .999 && fark < iyi.fark)) iyi = { d, t, sat, fark }; }
  const { d, t, sat } = iyi, p = []; sat.forEach((n, r) => { const kay = Math.floor((t - r - n) / 2); for (let i = 0; i < n; i++) p.push([(i + kay + r / 2 + .5) * d, d / 2 + r * d * .866]); });
  return { d, p, en: t * d }; }

const ISTIF_ORTAK = `#version 300 es
precision highp float;
uniform vec2 uE,uK,uO;uniform float uD,uC,uL;
vec4 izdusum(vec3 p){float w=(uD-p.z)/uD;vec2 s=uK+(p.xy+uO-uK)/w;return vec4((s/uE*2.-1.)*w,(1.-2.*(uD*.45)/(uD-p.z))*w,w);}`;
/* Nervür yüksekliği: iki yarıda hilal nervür, yanlarda boyuna nervür */
const ISTIF_NERVUR = `
const float PI=3.14159265;
float hilal(float a,float z,float yum){float q=(a-.30)/PI,yari=floor(q),u=q-yari,w=pow(max(sin(PI*u),0.),.55);
float f=z/.62+(u-.5)*.95+mod(yari,2.)*.5,k=abs(fract(f)-.5);return smoothstep(.27,.07,k+(1.-w)*.12)*w*.062*yum;}
float boyuna(float a){float k=abs(fract((a-.30)/PI+.5)-.5)*PI;return smoothstep(.13,.06,k)*.036;}`;
const ISTIF_V = ISTIF_ORTAK + ISTIF_NERVUR + `
layout(location=0) in vec4 iA;layout(location=1) in float iM;
uniform int uR,uS,uY;uniform float uB;
out vec3 vP;out float vA,vZ;flat out vec4 vI;flat out int vM;flat out int vT;
void main(){vI=iA;vM=int(iM+.5);vT=uY;int k=gl_VertexID%6,h=gl_VertexID/6;vec3 q;
if(uY==1){int t=gl_VertexID/3,j=gl_VertexID%3;float a=float(t+(j==2?1:0))/float(uR)*2.*PI;q=j==0?vec3(0):vec3(cos(a),sin(a),0)*.485;vA=a;vZ=0.;}
else{int i=h%uR+((k==1||k==2||k==4)?1:0),s=h/uR+((k==2||k==4||k==5)?1:0);float a=-1.05+float(i)/float(uR)*3.9,f=float(s)/float(uS);
float z=f<.86?f/.86*uB:uB+(f-.86)/.14*max(uL-uB,0.);float r=.478+hilal(a,z,smoothstep(uB,uB*.7,z))+boyuna(a);r-=.02*smoothstep(.05,0.,z);
q=vec3(cos(a)*r,sin(a)*r,-z);vA=a;vZ=z;}
vec3 p=vec3(iA.xy,0)+q*uC;p.z-=iA.z>1.5?(iA.z-2.)*uL*uC:0.;gl_Position=izdusum(p);vP=p;}`;
const ISTIF_F = ISTIF_ORTAK + ISTIF_NERVUR + `
in vec3 vP;in float vA,vZ;flat in vec4 vI;flat in int vM;flat in int vT;uniform vec3 uZ;out vec4 cikti;
float rast(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
float gur(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(rast(i),rast(i+vec2(1,0)),f.x),mix(rast(i+vec2(0,1)),rast(i+vec2(1,1)),f.x),f.y);}
vec3 kor(float t){return (mix(vec3(.62,.06,.01),vec3(1.,.62,.22),t)+vec3(0,0,.12)*t*t)*smoothstep(0.,.55,t);}
void main(){vec3 goz=normalize(vec3(uK-uO,uD)-vP),r;float der=-vP.z/(uD-vP.z),sicak=vI.z>1.5?1.:vI.z,tohum=vI.w;
if(vT==1){vec2 q=(vP.xy-vI.xy)/uC;float m=length(q)/.485,ac=.35+tohum*1.5,px=fwidth(q.x);vec2 t=mat2(cos(ac),-sin(ac),sin(ac),cos(ac))*q;
float iz=mix(gur(vec2(t.x*5.+tohum*90.,t.y*62.)),.5,smoothstep(.006,.022,px)),ince=mix(gur(vec2(t.x*14.,t.y*150.+tohum*40.)),.5,smoothstep(.002,.009,px)),leke=gur(q*4.+tohum*70.);
float isik=.56+.09*(q.y*1.3-q.x*.9)+(iz-.5)*.26+(ince-.5)*.18+(leke-.5)*.09+(tohum-.5)*.05;isik*=1.-.42*smoothstep(.86,1.,m);isik+=.16*smoothstep(.9,.95,m)*smoothstep(1.,.96,m)*max(0.,dot(normalize(q+1e-5),vec2(-.6,.8)));
r=vec3(1.,.965,.93)*isik;r=mix(r,kor(sicak)*(1.08-.35*m*m)*(.85+.3*iz),smoothstep(0.,.45,sicak));}
else{float a=vA,z=vZ,ph=fwidth(z/.62),yum=smoothstep(.75,.2,ph),e=.012;
float h0=hilal(a,z,yum)+boyuna(a),ha=hilal(a+e*2.,z,yum)+boyuna(a+e*2.),hz=hilal(a,z+e,yum);float h1=hilal(a,z,yum);
vec3 n0=vec3(cos(a),sin(a),0),t0=vec3(-sin(a),cos(a),0);vec3 n=normalize(n0-t0*(ha-h0)/(e*2.*.5)*1.1+vec3(0,0,1)*(hz-h1)/e*1.1);
float pas=gur(vec2(a*7.+tohum*50.,z*3.))*.6+gur(vec2(a*26.,z*13.+tohum*30.))*.4;pas=mix(pas,.5,smoothstep(.2,.9,ph));
vec3 y=reflect(-goz,n);float ust=smoothstep(.12,.98,dot(y,normalize(vec3(-.42,.86,-.12)))),yan=pow(max(dot(y,normalize(vec3(.80,.42,.42))),0.),7.),dif=max(dot(n,normalize(vec3(-.25,.9,.38))),0.);
float ort=1.;for(int i=0;i<6;i++)if((vM>>i&1)==1){float b=float(i)*PI/3.;ort*=1.-.93*pow(max(cos(a-b),0.),2.2);}if((vM>>6&1)==1)ort*=1.-.9*pow(max(-sin(a),0.),1.6);
float tepe=smoothstep(.02,.055,h1);
r=vec3(.066,.073,.082)+vec3(.20,.22,.24)*dif+vec3(.12,.13,.14)*max(dot(n,normalize(vec3(.85,.35,.40))),0.)+vec3(.80,.84,.88)*pow(ust,2.6)*(.22+.78*tepe)+vec3(.55,.60,.65)*yan*(.3+.7*tepe)+vec3(.40,.425,.45)*tepe*pow(max(dot(n,normalize(vec3(.62,.60,.50))),0.),1.5);
r*=(.62+.62*pas)*mix(.72,1.,smoothstep(0.,.03,h0));r*=ort;r*=mix(.45,1.,smoothstep(0.,.06,z));r+=kor(sicak)*.75*(.55+.45*pas)*exp(-z*.035);}
r=mix(r,uZ,smoothstep(.16,.72,der));cikti=vec4(r,1);}`;
const ISTIF_ZV = ISTIF_ORTAK + `
out vec3 vP;void main(){vec2 k=vec2(gl_VertexID&1,gl_VertexID>>1);vP=vec3(mix(-uE.x,uE.x*2.,k.x),0,mix(uD*.4,-uD*2.,k.y));gl_Position=izdusum(vP);}`;
const ISTIF_ZF = ISTIF_ORTAK + `
in vec3 vP;uniform vec2 uP;uniform float uG,uH;out vec4 cikti;
void main(){float dis=max(max(-vP.x,vP.x-uG),0.),on=max(vP.z,0.),u=length(vec2(dis,on));float isik=.115*exp(-u/(uE.x*.30))*smoothstep(uD*.4,uD*.05,vP.z)*smoothstep(-uD*1.3,0.,vP.z);
float golge=smoothstep(0.,1.,length(vec2(dis/(uC*1.1+uG*.06),on/(uC*.8))));vec2 ek=gl_FragCoord.xy/uP;isik*=smoothstep(0.,.16,ek.x)*smoothstep(0.,.09,ek.y);vec3 r=vec3(.62,.68,.74)*isik*golge+vec3(1.,.32,.08)*uH*.24*smoothstep(0.,.2,ek.x)*exp(-u/(uC*1.1))*smoothstep(-uC*4.,0.,vP.z)*smoothstep(0.,.09,ek.y);
cikti=vec4(r,max(r.r,r.b));}`;

function istif3b(cv) {
  const gl = cv.getContext('webgl2', { alpha: true, antialias: true, powerPreference: 'low-power' }); if (!gl) return null;
  const derle = (v, f) => { const p = gl.createProgram(); [[gl.VERTEX_SHADER, v], [gl.FRAGMENT_SHADER, f]].forEach(([t, k]) => { const s = gl.createShader(t); gl.shaderSource(s, k); gl.compileShader(s); gl.attachShader(p, s); }); gl.linkProgram(p);
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(p) || [...gl.getAttachedShaders(p)].map(s => gl.getShaderInfoLog(s)).join());
    const u = {}; for (let i = 0; i < gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS); i++) { const a = gl.getActiveUniform(p, i).name; u[a] = gl.getUniformLocation(p, a); } return { p, u }; };
  let cubuk, zemin, tampon, vao;
  const kur = () => { cubuk = derle(ISTIF_V, ISTIF_F); zemin = derle(ISTIF_ZV, ISTIF_ZF); vao = gl.createVertexArray(); gl.bindVertexArray(vao); tampon = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, tampon);
    gl.enableVertexAttribArray(0); gl.enableVertexAttribArray(1); gl.vertexAttribDivisor(0, 1); gl.vertexAttribDivisor(1, 1); gl.enable(gl.DEPTH_TEST); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); };
  try { kur(); } catch (e) { if (!gl.isContextLost()) console.warn('İstif 3B açılamadı', e); return null; }
  const ortak = (b, s) => { gl.useProgram(b.p); gl.uniform2f(b.u.uE, s.W, s.H); gl.uniform2f(b.u.uK, s.W * s.kx, s.H * 1.26); gl.uniform2f(b.u.uO, s.x0, s.y0); gl.uniform1f(b.u.uD, s.D); gl.uniform1f(b.u.uC, s.d); gl.uniform1f(b.u.uL, s.L); };
  return { kur, gl,
    /* s: sahne; cubuklar: {x, y, isi (0-1) ya da 2+kayma, tohum, maske, acik} — açıktakiler ayrıntılı, içeridekiler sade çizilir */
    ciz(s, cubuklar) { gl.viewport(0, 0, cv.width, cv.height); gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); if (!cubuklar.length) return; gl.bindVertexArray(vao);
      ortak(zemin, s); gl.uniform1f(zemin.u.uG, s.en); gl.uniform1f(zemin.u.uH, s.kor); gl.uniform2f(zemin.u.uP, cv.width, cv.height); gl.enable(gl.BLEND); gl.depthMask(false); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4); gl.depthMask(true); gl.disable(gl.BLEND);
      const ac = cubuklar.filter(c => c.acik), sira = [...ac, ...cubuklar.filter(c => !c.acik)], v = new Float32Array(sira.length * 5); sira.forEach((c, i) => v.set([c.x, c.y, c.isi, c.tohum, c.maske], i * 5));
      gl.bindBuffer(gl.ARRAY_BUFFER, tampon); gl.bufferData(gl.ARRAY_BUFFER, v, gl.DYNAMIC_DRAW); const bas = i => { gl.vertexAttribPointer(0, 4, gl.FLOAT, false, 20, i * 20); gl.vertexAttribPointer(1, 1, gl.FLOAT, false, 20, i * 20 + 16); };
      ortak(cubuk, s); const u = cubuk.u; gl.uniform3fv(u.uZ, s.zemin);
      const ince = s.d * s.dpr > 13, R = ince ? 30 : 14, S = ince ? 200 : 24, B = ince ? Math.min(s.L, 24) : Math.min(s.L, 60);
      bas(0); gl.uniform1i(u.uY, 1); gl.uniform1i(u.uR, ince ? 56 : 24); gl.drawArraysInstanced(gl.TRIANGLES, 0, (ince ? 56 : 24) * 3, sira.length);
      gl.uniform1i(u.uY, 0); gl.uniform1f(u.uB, B); gl.uniform1i(u.uR, R); gl.uniform1i(u.uS, S); gl.drawArraysInstanced(gl.TRIANGLES, 0, R * S * 6, ac.length);
      if (sira.length > ac.length) { bas(ac.length); gl.uniform1i(u.uR, 12); gl.uniform1i(u.uS, 10); gl.drawArraysInstanced(gl.TRIANGLES, 0, 720, sira.length - ac.length); } } };
}

/* Yedek görünüm: testere izli yüz, koyu kabuk, iki nervür */
function istif2b(cv) {
  const cx = cv.getContext('2d'); let kalip = {}, anahtar = '';
  const cizKalip = (d, dpr, sicak, v) => { const k = document.createElement('canvas'), s = Math.ceil(d * 1.16 * dpr); k.width = k.height = s; const c = k.getContext('2d'), r = d * dpr / 2; c.translate(s / 2, s / 2); c.rotate(v * 1.05 + .3);
    c.fillStyle = sicak ? '#b3280f' : '#363e44'; [0, Math.PI].forEach(a => { c.save(); c.rotate(a); c.beginPath(); c.moveTo(r * .9, -r * .2); c.lineTo(r * 1.1, -r * .1); c.lineTo(r * 1.1, r * .1); c.lineTo(r * .9, r * .2); c.fill(); c.restore(); });
    c.beginPath(); c.arc(0, 0, r * .985, 0, 7); c.fill(); c.rotate(-(v * 1.05 + .3));
    const g = c.createLinearGradient(-r * .7, -r * .8, r * .6, r * .8); (sicak ? [[0, '#ffe2a0'], [.4, '#ff9d3f'], [1, '#e2431b']] : [[0, '#c9c6c2'], [.45, '#a19e9a'], [1, '#75726f']]).forEach(x => g.addColorStop(...x));
    c.beginPath(); c.arc(0, 0, r * .9, 0, 7); c.fillStyle = g; c.fill(); c.save(); c.clip(); c.rotate(.5 + v * .7);
    if (r > 7) { c.lineWidth = Math.max(.5, r * .012); for (let y = -r; y < r; y += Math.max(2, r * .075)) { c.strokeStyle = (Math.round(y * 7) & 1) ? '#ffffff2e' : '#1d252a1f'; c.beginPath(); c.arc(0, y - r * 3, r * 3, .9, 2.25); c.stroke(); } } c.restore(); return k; };
  return { ciz(s, cubuklar) { cx.setTransform(s.dpr, 0, 0, s.dpr, 0, 0); cx.clearRect(0, 0, s.W, s.H); const a = s.d + '/' + s.dpr; if (a !== anahtar) { anahtar = a; kalip = {}; if (s.d) for (let v = 0; v < 4; v++) { kalip['s' + v] = cizKalip(s.d, s.dpr, false, v); kalip['k' + v] = cizKalip(s.d, s.dpr, true, v); } }
    const c = s.d * 1.16; cubuklar.forEach((q, i) => { const kay = Math.max(0, q.isi - 2), x = s.x0 + q.x - c / 2, y = s.H - s.y0 - q.y - kay * 60 - c / 2, isi = Math.min(1, q.isi); cx.globalAlpha = 1 - kay; cx.drawImage(kalip['s' + i % 4], x, y, c, c); if (isi > 0) { cx.globalAlpha = isi ** .8 * (1 - kay); cx.drawImage(kalip['k' + i % 4], x, y, c, c); } }); cx.globalAlpha = 1; } };
}

function istifKur(cv, not) {
  const uc = istif3b(cv), cizer = uc || istif2b(cv), sakin = matchMedia('(prefers-reduced-motion:reduce)').matches;
  const renk = getComputedStyle(cv.closest('.acilis')).backgroundColor.match(/[\d.]+/g).slice(0, 3).map(x => x / 255);
  let W = 0, H = 0, dpr = 1, son = [16, 0], cubuklar = [], bas = [], sahne = null, raf = 0, onceki = 0, agir = 0; cv.dataset.cizim = uc ? '3b' : '2b';
  const olcu = () => { const b = cv.getBoundingClientRect(); dpr = Math.min(2, devicePixelRatio || 1); W = b.width; H = b.height; cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr); };
  const kare = t => { raf = 0; if (!sahne || !W) return; let canli = false, kor = 0; const gor = [];
    /* Zayıf cihazda canlandırma takılıyorsa son hale geç */
    if (onceki && t - onceki > 130) { if (++agir > 3) bas = bas.map(() => -1e5); } else agir = 0; onceki = t;
    cubuklar.forEach((c, i) => { const yas = t - bas[i]; if (yas < 0) { canli = true; return; } const g = Math.min(1, yas / 620), kay = (1 - g) ** 3, isi = Math.max(0, 1 - Math.max(0, yas - 250) / ISTIF_SOGU); if (isi > 0) canli = true; kor += isi; c.isi = kay > .001 ? 2 + kay : isi; gor.push(c); });
    sahne.kor = cubuklar.length ? kor / cubuklar.length : 0; cizer.ciz(sahne, gor); if (canli) raf = requestAnimationFrame(kare); else onceki = 0; cv.dataset.durum = canli ? 'canli' : 'hazir'; };
  const iste = () => { if (!raf) raf = requestAnimationFrame(kare); };
  const ayarla = (mm, adet, koru) => { const dar = W < 560, enAz = uc ? W * (dar ? .70 : .60) : W - 24, ayni = koru || son[0] === mm ? cubuklar.length : 0, eskiBas = bas;
    const { d, p, en = 0 } = istifDiz(enAz, H * (uc ? .80 : .92), mm, adet, H * .0125), simdi = performance.now();
    const an = (x, y) => Math.round(x / d * 2) + ',' + Math.round(y / d / .866 - .2), var_ = new Set(p.map(q => an(...q)));
    cubuklar = p.map(([x, y], i) => { let m = 0; for (let k = 0; k < 6; k++) if (var_.has(an(x + Math.cos(k * Math.PI / 3) * d, y + Math.sin(k * Math.PI / 3) * d))) m |= 1 << k; if (y < d * .6) m |= 64; return { x, y, isi: 0, tohum: (Math.sin(i * 127.1 + 3) * 43758.5453 % 1 + 1) % 1 * .999, maske: m, acik: (m & 7) !== 7 }; });
    const yeni = p.length - ayni, ara = yeni > 0 ? Math.min(45, 700 / yeni) : 0; bas = p.map((_, i) => sakin ? -1e5 : i < ayni ? (eskiBas[i] ?? -1e5) : simdi + (i - ayni) * ara);
    const D = W * 1.75; sahne = { W, H, dpr, d, en, D, L: d ? D * 2.6 / d : 1, kx: dar ? 1.62 : 1.5, x0: uc ? (dar ? 14 : W * .05) + (enAz - en) * .35 : (W - en) / 2, y0: uc ? H * .075 : 14, zemin: renk, kor: 0 };
    son = [mm, adet]; cv.dataset.cubuk = p.length; not.hidden = adet <= ISTIF_AZ; not.textContent = `Görselde ilk ${ISTIF_AZ} çubuk var`; onceki = 0; iste(); };
  olcu(); new ResizeObserver(() => { const e = W + 'x' + H; const b = cv.getBoundingClientRect(); if (e === b.width + 'x' + b.height) return; olcu(); ayarla(...son, true); }).observe(cv);
  if (uc) { cv.addEventListener('webglcontextlost', e => e.preventDefault()); cv.addEventListener('webglcontextrestored', () => { uc.kur(); iste(); }); }
  /* Dizilme, bölüm ilk kez ekrana girince baştan oynar */
  if (!sakin) new IntersectionObserver((g, o) => { if (!g.some(x => x.isIntersecting)) return; o.disconnect(); const s = performance.now(), ara = Math.min(45, 700 / (cubuklar.length || 1)); bas = cubuklar.map((_, i) => s + i * ara); onceki = 0; agir = 0; iste(); }, { threshold: .35 }).observe(cv);
  return (mm, adet) => ayarla(mm, adet);
}
