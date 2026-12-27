<?php /* Misafir ekranı: televizyon ve projeksiyon için tam ekran TCD. Ölçü birimi ekrana göre büyür (ekran.css). */
$dv = array_filter(array_map(fn($r) => degisim30($r['p']['d12'] ?? null), $b['regions']), fn($x) => $x !== null); $mn = $dv ? min($dv) : 0; $mx = $dv ? max($dv) : 0;
$harita = setting('b_harita') === '1' && $dv; $bol = array_filter($b['regions'], fn($r) => isset($r['p']['d12']['e'])); $ue = array_filter(ay_kalem('urun_endeks'), fn($k) => $k !== 'd12' && isset($b['avg'][$k]['e'])); ?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><meta name="theme-color" content="#10161a">
<title><?= e(ay('endeks_ad')) ?> | Misafir ekranı</title><link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/fonts.css') ?>"><link rel="stylesheet" href="<?= asset('css/ekran.css') ?>"></head>
<body data-base="<?= e(base()) ?>"><main id="ekran" data-sure="<?= max(5, min(120, (int) ay('ekran_sure'))) ?>">
<header><img src="<?= asset('img/logo-beyaz.png') ?>" alt="<?= e(setting('firma')) ?>"><p id="ek-selam" hidden></p><p class="saat"><span id="ek-tarih"><?= tarih(date('Y-m-d')) ?></span><b id="ek-saat"><?= date('H:i') ?></b></p></header>
<section class="ana"><h1><?= e(ay('endeks_ad')) ?></h1>
<?php if ($t): ?>
  <div data-taze="ek-tcd"><p class="deger"><b><?= tl($t['v'], 2) ?></b><span><?= yuzde_i($t['p']) ?><small><?= tarih($t['d']) ?></small></span></p>
  <dl><?php foreach ($t['don'] as $ad => $x): ?><div><dt><?= $ad ?></dt><dd><?= yuzde_i($x) ?></dd></div><?php endforeach ?></dl></div>
  <div class="grafik" id="ek-grafik" data-tv="1" data-endeks="1" data-ana="TCD" data-gun="365"></div>
<?php else: ?><p>Endeks verisi hazırlanıyor.</p><?php endif ?></section>
<section class="sahneler" aria-label="Piyasa ayrıntıları">
<?php if ($harita): ?>  <article><h2>Şehirlerin son 30 işlem günü</h2><div class="hr-kap" inert><?php require __DIR__ . '/_harita.php' ?></div></article>
<?php endif; if ($bol): ?>  <article><h2>Bölgesel piyasalar</h2><table><thead><tr><th>Şehir</th><th>Endeks</th><th>Günlük</th><th>30 gün</th></tr></thead><tbody data-taze="ek-bolge"><?php foreach ($bol as $r): $a = $r['p']['d12']; ?><tr><th><?= e($r['name']) ?></th><td><?= tl($a['e'], 2) ?></td><td><?= yuzde_i($a['p']) ?></td><td><?= yuzde_i(degisim30($a)) ?></td></tr><?php endforeach ?></tbody></table></article>
<?php endif; if ($ue): ?>  <article><h2>Ürünler, hammadde ve kur</h2><table><thead><tr><th>Kalem</th><th>Değer</th><th>Günlük</th><th>30 gün</th></tr></thead><tbody data-taze="ek-urun"><?php foreach ([...$ue, ...array_filter(['usd', 'eur'], fn($k) => isset($b['avg'][$k]))] as $k): $a = $b['avg'][$k]; ?><tr><th><?= e($b['items'][$k]['name']) ?></th><td><?= tl($b['items'][$k]['grp'] === 'doviz' ? $a['v'] : $a['e'], 2) ?></td><td><?= yuzde_i($a['p']) ?></td><td><?= yuzde_i(degisim30($a)) ?></td></tr><?php endforeach ?></tbody></table></article>
<?php endif ?>  <article class="tanim"><h2><?= e(ay('tcd_baslik')) ?></h2><p><?= e(ay('ekran_metin')) ?></p><?php if ($sh = tcd_sehirler()): ?><p class="kucuk"><?= count($sh) ?> şehir: <?= e(implode(', ', $sh)) ?>.</p><?php endif ?></article>
  <div class="cizgi" id="ek-cizgi" aria-hidden="true"></div></section>
<footer><span><?= tarih(endeks_baz()) ?> = 100. Endeks puanıdır, TL/ton değildir. <?= e(setting('kaynak_notu')) ?></span><b id="ek-durum" role="status" data-asil="<?= e(ay('ekran_alt')) ?>"><?= e(ay('ekran_alt')) ?></b></footer>
<form class="kumanda" id="ek-kumanda"><button type="button" id="ek-tam"><?= icon('ekran') ?>Tam ekran</button><button type="button" id="ek-dur" aria-pressed="false">Duraklat</button><label>Karşılama yazısı<input id="ek-yazi" maxlength="60" placeholder="Hoş geldiniz" autocomplete="off"></label><a href="<?= url('terminal') ?>">Terminale dön</a></form>
</main>
<script type="application/json" id="veri"><?= json_encode(['pano' => $b, 'kgm' => KG_M], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><script src="<?= asset('js/site.js') ?>" defer></script></body></html>
