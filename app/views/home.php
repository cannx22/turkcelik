<?php $b = board(); $open = $b['open']; $ilk = ['cap' => isset(CUBUK[(int) ay('istif_cap')]) ? (int) ay('istif_cap') : 16, 'adet' => max(1, (int) ay('istif_adet'))]; $gI = ay('b_istif') === '1'; $ilkKg = $ilk['adet'] * CUBUK[$ilk['cap']]; ?>
<?php if ($open): ?>
<section class="acilis">
  <div class="kap acilis-ust">
    <div class="acilis-yazi">
      <h1><?= nl2br(e(setting('hero_baslik'))) ?></h1>
      <p><?= e(setting('hero_metin')) ?></p>
      <p class="dgm-grup"><?= bag(ay('hero_d1u'), e(ay('hero_d1')), ' class="dgm kirmizi"') . bag(ay('hero_d2u'), e(ay('hero_d2')), ' class="dgm cizgi"') ?></p>
    </div>
    <?php if ($gI): ?><div class="istif"><canvas id="istif" role="img" aria-label="Girdiğiniz adet kadar demir çubuğun kesit görünümü"></canvas><p id="istif-not" hidden></p></div><?php endif ?>
  </div>
  <?php if ($gI): ?>
  <form class="kap olcer" id="olcer" aria-label="Demir ağırlık hesaplama">
    <fieldset><legend>Demir çapı, mm</legend>
      <div class="caplar"><?php foreach (CUBUK as $c => $k): ?><label><input type="radio" name="cap" value="<?= $c ?>"<?= $c === $ilk['cap'] ? ' checked' : '' ?>><i style="--c:<?= $c ?>"></i><span><?= $c ?></span></label><?php endforeach ?></div></fieldset>
    <label class="olcer-adet">Çubuk adedi (12 m)<span class="adet"><button type="button" data-ek="-1" aria-label="Bir azalt">−</button><input name="adet" inputmode="numeric" value="<?= $ilk['adet'] ?>" autocomplete="off"><button type="button" data-ek="1" aria-label="Bir artır">+</button></span></label>
    <output aria-live="polite"><small>Teorik ağırlık</small><strong data-o="kg"><?= tl($ilkKg, 2) ?> kg</strong><span data-o="islem"><?= $ilk['adet'] ?> × <?= tl(CUBUK[$ilk['cap']], 2) ?> kg</span></output>
    <div class="olcer-son"><a class="dgm wa" data-o="wa-kg" href="<?= e(wa('', 'agirlik')) ?>" target="_blank" rel="noopener"><?= icon('wa') ?>Fiyat sor</a><a class="baglanti" href="<?= url('hesaplama') ?>#cubuk">Birden çok çap gir</a></div>
  </form><?php endif ?>
</section>

<?php if (setting('b_arac') === '1' && baglar('arac')): ?><section class="kap arac-bolum" aria-label="Araçlar"><?php require __DIR__ . '/_araclar.php' ?></section><?php endif ?>

<?php $gF = setting('b_fiyat') === '1'; $gH = setting('b_harita') === '1'; $gG = setting('b_grafik') === '1'; if ($gF || $gH || $gG): $ort = $b['avg']['d12'] ?? null; ?>
<section class="gri masa" id="fiyatlar"><div class="kap">
  <div class="masa-ust"><div><h2><?= e(setting('masa_baslik') ?: (gunun_ozeti($b) ?: 'Fiyat masası')) ?></h2><p>Türkiye ortalaması, Ø12–Ø32<?= $b['date'] ? '. Son veri ' . tarih($b['date']) : '' ?></p></div><?php if ($open && $gF): ?><div class="dgm-grup"><?php if (ay('b_csv') === '1'): ?><button type="button" class="dgm cizgi-k kucuk-d" id="csv"><?= icon('indir') ?>CSV</button><?php endif; if (ay('b_kart') === '1'): ?><button type="button" class="dgm koyu-d kucuk-d" id="kart-indir"><?= icon('indir') ?><?= e(ay('kart_dugme')) ?></button><?php endif ?></div><?php endif ?></div>
<?php if ($gF): $kdvNot = function (array $c) use ($b) { $g = []; foreach ($c as $k) if ($b['items'][$k]['kdv']) $g[$b['items'][$k]['kdv']][] = $b['items'][$k]['short']; return count($g) === 1 ? 'KDV ' . array_key_first($g) . '.' : implode('. ', array_map(fn($d, $a) => implode(', ', $a) . ': KDV ' . $d, array_keys($g), $g)) . ($g ? '.' : ''); }; ?>
  <div class="masa-iki">
    <section class="panel-b" id="masa-tablo"><div class="masa-bas"><div class="cip" role="group" aria-label="Ürün grubu"><button type="button" data-tablo="cubuk" aria-pressed="true"><?= e(ay('masa_s1')) ?></button><button type="button" data-tablo="kangal" aria-pressed="false"><?= e(ay('masa_s2')) ?></button></div><?php if ($open): ?><div class="cip" role="group" aria-label="Birim"><button type="button" data-birim="ton" aria-pressed="true">₺/ton</button><button type="button" data-birim="kg" aria-pressed="false">₺/kg</button></div><?php endif ?></div>
      <div data-icerik="cubuk"><?php $cols = ay_kalem('masa_k1'); require __DIR__ . '/_tablo.php' ?><p class="kucuk"><?= e($kdvNot($cols)) ?></p></div>
      <div data-icerik="kangal" hidden><?php $cols = ay_kalem('masa_k2'); require __DIR__ . '/_tablo.php' ?><p class="kucuk"><?= e($kdvNot($cols)) ?></p></div></section>
    <aside class="masa-yan"><section class="panel-b"><h3><?= e(ay('ham_baslik')) ?></h3><ul class="ham-liste"><?php foreach (ay_kalem('ham_kalem') as $k): if (!($a = $b['avg'][$k] ?? null)) continue; ?><li><span><?= e($b['items'][$k]['name']) ?></span><b><?= $a['v'] === null ? '' : tl($a['v'], $b['items'][$k]['grp'] === 'doviz' ? 2 : 0) . ' ' . ($b['items'][$k]['unit'] === 'TL' ? '₺' : e($b['items'][$k]['unit'])) ?></b><?php require __DIR__ . '/_yon.php' ?></li><?php endforeach ?></ul></section>
      <?php $usd = $b['avg']['usd']['v'] ?? 0; $eur = $b['avg']['eur']['v'] ?? 0; if (ay('b_parite') === '1' && ($ort['v'] ?? null) && $usd && $eur): $kdvsiz = $ort['v'] / (1 + (float) setting('kdv') / 100) / $usd; $ku = $b['avg']['kutuk']['v'] ?? 0; ?><section class="panel-b"><h3><?= e(ay('parite_baslik')) ?></h3><p class="kucuk">1 ton Ø12–Ø32, KDV dahil</p><ul class="ham-liste iki"><li><span>Dolar karşılığı</span><b><?= tl($ort['v'] / $usd) ?> $</b></li><li><span>Euro karşılığı</span><b><?= tl($ort['v'] / $eur) ?> €</b></li><?php if ($ku): ?><li><span>Kütükle fark, KDV hariç</span><b><?= ($kdvsiz >= $ku ? '+' : '−') . tl(abs($kdvsiz - $ku)) ?> $</b></li><?php endif ?></ul></section><?php endif ?>
      <?= bag(ay('yan_url'), '<b>' . e(ay('yan_baslik')) . '</b><span>' . e(ay('yan_metin')) . '</span>', ' class="yan-link"') ?></aside>
  </div>
<?php endif; if ($gH || $gG): ?>
  <div class="masa-koyu<?= $gH && $gG ? '' : ' tek' ?>">
<?php if ($gH): $dv = array_filter(array_map(fn($r) => $r['p']['d12']['v'] ?? null, $b['regions'])); $mn = $dv ? min($dv) : 0; $mx = $dv ? max($dv) : 0; ?>
    <section class="harita-k"><div class="masa-bas"><div><h3><?= e(ay('harita_baslik')) ?></h3><p><?= e($open ? ay('harita_metin') : 'Şehre dokunun, grafiği açılsın.') ?></p></div></div>
      <div class="harita" id="harita"><svg viewBox="0 0 1000 428" aria-hidden="true"><path d="<?= TR_YOL ?>"/></svg><?php foreach ($b['regions'] as $r): if (!($xy = $r['xy'])) continue; $a = $r['p']['d12'] ?? null; $v = $a['v'] ?? null; $t = $v !== null && $mx > $mn ? ($v - $mn) / ($mx - $mn) : 0;
        $st = 'left:' . $xy[0] / 10 . '%;top:' . round($xy[1] / 4.28, 2) . '%;--isi:' . ($a ? isi_rengi($t) : '#fff') . ';--t:' . round($t, 2);
        if ($a): ?><button type="button" class="y-<?= $xy[2] ?>" style="<?= $st ?>" data-bolge="<?= e($r['slug']) ?>" data-ad="<?= e($r['name']) ?>"><i></i><span><?= e($r['name']) ?><b><?= $v === null ? ($a['p'] > 0 ? '+' : ($a['p'] < 0 ? '−' : '')) . '%' . tl(abs($a['p']), 2) : tl($v) ?></b></span></button><?php else: ?><a class="depo y-<?= $xy[2] ?>" style="<?= $st ?>" href="<?= e(wa("Merhaba, {$r['name']} için güncel demir fiyatı almak istiyorum.", 'harita')) ?>" target="_blank" rel="noopener"><i></i><span><?= e($r['name']) ?><b>Fiyat sor</b></span></a><?php endif; endforeach ?></div>
      <?php if ($open && $dv): ?><p class="isi-olcek"><span><?= tl($mn) ?> ₺</span><i></i><span><?= tl($mx) ?> ₺</span></p><?php endif ?></section>
<?php endif; if ($gG): ?>
    <section class="grafik-k"><div class="masa-bas"><div><h3 id="ana-baslik">Türkiye ortalaması</h3><p>Ø12–Ø32<?= $open ? ', ₺/ton' : '' ?></p></div><button type="button" class="kucuk-dg" id="ana-ort" hidden>Ortalamaya dön</button></div>
      <?php if ($ort): ?><p class="buyuk-fiyat" id="ana-fiyat"><?= $ort['v'] === null ? '' : '<span>' . tl($ort['v']) . '</span><small>₺</small>' ?><em id="ana-donem"></em></p><?php endif ?>
      <div class="grafik" id="ana-grafik" data-kalem="d12" data-gun="<?= (int) ay('ana_gun') ?>"></div>
      <div class="aralik" role="group" aria-label="Dönem" data-grafik="ana-grafik"><?php foreach ([30 => '1 ay', 90 => '3 ay', 365 => '1 yıl', 1825 => '5 yıl', 6000 => 'Tümü'] as $g => $t): ?><button type="button" data-gun="<?= $g ?>" aria-pressed="<?= $g === (int) ay('ana_gun') ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach ?></div></section>
<?php endif ?></div>
<?php endif ?>
  <p class="kucuk not"><?= e(setting('fiyat_notu')) ?> <a href="<?= url('sayfa/yasal-uyari') ?>">Yasal uyarı</a></p>
</div></section>
<?php endif ?>
<?php else: require __DIR__ . '/_endeks.php'; if ($gI): ?>
<section class="acilis istif-bolum">
  <div class="kap acilis-ust">
    <div class="acilis-yazi">
      <h2><?= nl2br(e(ay('istif_baslik'))) ?></h2>
      <p><?= e(ay('istif_metin')) ?></p>
    </div>
    <div class="istif"><canvas id="istif" role="img" aria-label="Girdiğiniz adet kadar demir çubuğun kesit görünümü"></canvas><p id="istif-not" hidden></p></div>
  </div>
  <?php if ($gI): ?>
  <form class="kap olcer" id="olcer" aria-label="Demir ağırlık hesaplama">
    <fieldset><legend>Demir çapı, mm</legend>
      <div class="caplar"><?php foreach (CUBUK as $c => $k): ?><label><input type="radio" name="cap" value="<?= $c ?>"<?= $c === $ilk['cap'] ? ' checked' : '' ?>><i style="--c:<?= $c ?>"></i><span><?= $c ?></span></label><?php endforeach ?></div></fieldset>
    <label class="olcer-adet">Çubuk adedi (12 m)<span class="adet"><button type="button" data-ek="-1" aria-label="Bir azalt">−</button><input name="adet" inputmode="numeric" value="<?= $ilk['adet'] ?>" autocomplete="off"><button type="button" data-ek="1" aria-label="Bir artır">+</button></span></label>
    <output aria-live="polite"><small>Teorik ağırlık</small><strong data-o="kg"><?= tl($ilkKg, 2) ?> kg</strong><span data-o="islem"><?= $ilk['adet'] ?> × <?= tl(CUBUK[$ilk['cap']], 2) ?> kg</span></output>
    <div class="olcer-son"><a class="dgm wa" data-o="wa-kg" href="<?= e(wa('', 'agirlik')) ?>" target="_blank" rel="noopener"><?= icon('wa') ?>Fiyat sor</a><a class="baglanti" href="<?= url('hesaplama') ?>#cubuk">Birden çok çap gir</a></div>
  </form><?php endif ?>
</section>
<?php endif; endif ?>

<?php if (setting('b_tir') === '1'): $tt = max(1, (int) (float) setting('tir_ton', '26')); $tb = max(1, (int) ay('tir_basla')); $tm = $tt * max(1, min(8, (int) ay('tir_azami'))); ?>
<section class="tir-bolum"><form class="kap" id="tir"><div class="tir-bas"><div><h2><?= e(ay('tir_baslik')) ?></h2><p><?= e(ay('tir_metin')) ?></p></div>
  <output aria-live="polite"><strong data-t="tir">1 tır</strong><span data-t="bilgi"></span></output></div>
  <div class="tirlar" id="tirlar" role="img" aria-label="Yüklenen tırlar"></div>
  <div class="tir-ayar"><label class="kaydir">Tonaj<input type="range" name="kay" min="1" max="<?= $tm ?>" value="<?= $tb ?>"></label><label>Ton<input name="ton" inputmode="numeric" value="<?= $tb ?>" autocomplete="off"></label><label>Çap<select name="cap"><?php foreach (CUBUK as $c => $k): ?><option value="<?= $c ?>"<?= $c === (int) ay('tir_cap') ? ' selected' : '' ?>>Ø<?= $c ?></option><?php endforeach ?></select></label><a class="dgm wa" data-t="wa" href="<?= e(wa('', 'tir')) ?>" target="_blank" rel="noopener"><?= icon('wa') ?><?= e(ay('tir_dugme')) ?></a></div></form></section>
<?php endif ?>

<?php if (setting('b_urun') === '1' && ($ur = rows('SELECT * FROM products WHERE visible=1 ORDER BY sort,id LIMIT 6'))): ?>
<section class="bolum"><div class="kap"><div class="baslik"><h2><?= e(setting('urun_baslik')) ?></h2><p><?= e(setting('urun_metin')) ?></p></div>
  <div class="urun-secki" id="secki"><ul><?php foreach ($ur as $i => $u): ?><li><a href="<?= url('urunler/' . $u['slug']) ?>" data-i="<?= $i ?>"<?= $i ? '' : ' class="sec"' ?>><img src="<?= img($u['image']) ?>" alt="" loading="lazy"><b><?= e($u['name']) ?></b><span><?= e($u['summary']) ?></span></a></li><?php endforeach ?></ul>
  <div class="secki-foto" aria-hidden="true"><?php foreach ($ur as $i => $u): ?><img src="<?= img($u['image']) ?>" alt=""<?= $i ? '' : ' class="sec"' ?> loading="lazy"><?php endforeach ?></div></div>
</div></section>
<?php endif ?>

<?php if (setting('b_hakkimizda') === '1'): ?>
<section class="marka"><img src="<?= img(ay('marka_gorsel')) ?>" alt="" loading="lazy"><div class="kap marka-ic"><h2><?= e(setting('hak_baslik')) ?></h2><div><p><?= e(setting('hak_ozet')) ?></p><a class="baglanti" href="<?= url('hakkimizda') ?>">Hakkımızda</a></div></div></section>
<?php endif; if (setting('b_guven') === '1' && ($f = rows('SELECT * FROM facts WHERE visible=1 ORDER BY sort,id LIMIT 3'))): ?><dl class="kap guven"><?php foreach ($f as $x): ?><div><dd><?= e($x['value']) ?></dd><dt><?= e($x['label']) ?></dt></div><?php endforeach; if (setting('sayac_goster') === '1'): ?><div><dd data-sayac><?= tl(sayac()) ?></dd><dt>site ziyareti (sayaç <?= tl(setting('sayac_taban')) ?>’den başlatıldı)</dt></div><?php endif ?></dl><?php endif ?>

<?php if (setting('b_faaliyet') === '1' && ($fa = rows('SELECT * FROM areas WHERE visible=1 ORDER BY sort,id'))): ?>
<section class="bolum ust-siki"><div class="kap"><div class="baslik"><h2><?= e(setting('faaliyet_baslik')) ?></h2></div><?php require __DIR__ . '/_faaliyet.php' ?></div></section>
<?php endif;
if (setting('b_bulten') === '1' && ($ya = rows('SELECT * FROM posts WHERE visible=1 AND date<=? ORDER BY date DESC,id DESC LIMIT 3', [date('Y-m-d')]))): ?>
<section class="bolum ust-siki"><div class="kap"><div class="baslik"><h2>Piyasa bülteni</h2><p><a class="baglanti" href="<?= url('bulten') ?>">Tüm yazılar</a></p></div><?php require __DIR__ . '/_yazilar.php' ?></div></section>
<?php endif;
if (setting('b_ortak') === '1' && ($rf = rows('SELECT * FROM partners WHERE visible=1 ORDER BY sort,id LIMIT 14'))): ?>
<section class="kap ref-bolum ortak-bolum"><h2 class="orta-b"><?= e(ay('ortak_serit')) ?> <a class="baglanti" href="<?= url('cozum-ortaklari') ?>">Tümü</a></h2><?php require __DIR__ . '/_refs.php' ?></section>
<?php endif;
if (setting('b_referans') === '1' && ($rf = rows('SELECT * FROM refs WHERE visible=1 ORDER BY sort,id'))): ?>
<section class="kap ref-bolum"><h2 class="orta-b"><?= e(ay('ortak_b2')) ?></h2><?php require __DIR__ . '/_refs.php' ?></section>
<?php endif; require __DIR__ . '/_cta.php' ?>
