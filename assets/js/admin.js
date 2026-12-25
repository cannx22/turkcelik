'use strict';
(() => {
const $ = (s, k = document) => k.querySelector(s), $$ = (s, k = document) => [...k.querySelectorAll(s)];
$('#yan-ac').onclick = e => { e.stopPropagation(); e.target.setAttribute('aria-expanded', $('#yan').classList.toggle('acik')); };
document.addEventListener('click', e => { if (!e.target.closest('#yan')) { $('#yan').classList.remove('acik'); $('#yan-ac').setAttribute('aria-expanded', false); } });
$$('[data-gonder]').forEach(x => x.addEventListener('change', () => x.form.submit()));
$$('[data-onay]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.onay)) e.preventDefault(); }));
$$('.fiyat-giris input').forEach(i => i.addEventListener('input', () => i.classList.toggle('elle', !!i.value.trim())));
const dlg = $('#kutuphane'); let alan = null;
$$('.gorsel-alan').forEach(a => { const im = $('img', a), h = $('input[type=hidden]', a), f = $('input[type=file]', a), ad = $('.dosya-ad', a);
  $('[data-kutuphane]', a).onclick = () => { alan = { im, h, f, ad }; $$('img[data-src]', dlg).forEach(i => { i.src = i.dataset.src; i.removeAttribute('data-src'); }); dlg.showModal(); };
  $('[data-kaldir]', a).onclick = () => { h.value = f.value = ''; im.hidden = true; ad.textContent = ''; };
  f.onchange = () => { ad.textContent = f.files[0] ? f.files[0].name + ', kaydedince yüklenir' : ''; }; });
dlg.addEventListener('click', e => { const b = e.target.closest('[data-dosya]'); if (b && alan) { alan.h.value = b.dataset.dosya; alan.f.value = ''; alan.im.src = $('img', b).src; alan.im.hidden = false; alan.ad.textContent = ''; dlg.close(); } else if (e.target === dlg || e.target.closest('[data-kapat]')) dlg.close(); });
let kirli = false; $$('main form[method=post]').forEach(f => { if (f.querySelector('.kaydet')) f.addEventListener('input', () => kirli = true); f.addEventListener('submit', () => kirli = false); });
addEventListener('beforeunload', e => { if (kirli) e.preventDefault(); });
})();
