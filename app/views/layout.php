<?php
$nav ??= ''; $desc ??= setting('seo_aciklama'); $full = $title === setting('seo_baslik') ? $title : $title . ' | ' . setting('firma');
$rep = default_rep(); $waHref = wa('', 'menu');
$urunM = rows('SELECT name,slug FROM products WHERE visible=1 ORDER BY sort,id LIMIT 8');
$b = board(); $sube = rows('SELECT * FROM branches WHERE visible=1 ORDER BY sort,id');
$path_now = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e(origin() . $path_now) ?>">
<meta property="og:title" content="<?= e($full) ?>"><meta property="og:description" content="<?= e($desc) ?>"><meta property="og:type" content="website"><meta property="og:locale" content="tr_TR">
<meta property="og:image" content="<?= e(origin() . img(($ogimg ?? '') ?: setting('hak_gorsel'))) ?>">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= url('assets/fonts/sofia-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/fonts.css') ?>"><link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => setting('unvan'), 'url' => origin() . url('/'), 'image' => origin() . img(setting('hak_gorsel')), 'telephone' => '+' . phone_intl(setting('telefon')), 'email' => setting('eposta'), 'address' => $sube[0]['address'] ?? ''], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</head>
<body class="p-<?= e($nav ?: 'ana') ?>" data-base="<?= e(base()) ?>">
<a class="atla" href="#icerik">İçeriğe geç</a>
<?php if (setting('duyuru')): ?><p class="duyuru"><?= e(setting('duyuru')) ?></p><?php endif ?>
<?php if (ay('kote_goster') === '1'): ?><div class="kote" aria-label="Piyasa özeti"><div class="kap"><ul><?php foreach (ay_kalem('kote_kalem') as $k): if (!($a = $b['avg'][$k] ?? null)) continue; $i = $b['items'][$k]; ?><li><a href="<?= url('terminal') ?>"><span><?= e($k === 'd12' ? 'Demir Ø12–Ø32' : $i['short']) ?></span><b><?php if ($a['v'] === null): echo tl($a['e'], 2); else: ?><?= tl($a['v'], $i['grp'] === 'doviz' ? 2 : 0) ?><small><?= $i['unit'] === 'TL' ? '₺' : e($i['unit']) ?></small><?php endif ?></b><?php require __DIR__ . '/_yon.php' ?><svg class="kiv" data-s="<?= e(implode(',', $a['s'])) ?>" viewBox="0 0 90 26" aria-hidden="true"></svg></a></li><?php endforeach ?></ul></div></div><?php endif ?>
<header class="ust">
  <div class="kap ust-ic">
    <a class="logo" href="<?= url('/') ?>"><img src="<?= asset('img/logo.png') ?>" alt="<?= e(setting('firma')) ?>" width="152" height="60"></a>
    <nav class="menu" id="menu" aria-label="Ana menü">
      <?php foreach (baglar('ust') as $x): $alt = $x['alt'] ? baglar($x['alt']) : []; $su = $nav !== '' && ($x['alt'] ?: $x['url']) === $nav; if ($alt): $mi = 'm-' . $x['alt'] . '-' . $x['id']; $bl = $x['alt'] === 'fiyat' && ay('menu_bolge') === '1'; ?><div class="mg"><button type="button" aria-expanded="false" aria-controls="<?= $mi ?>"<?= $su ? ' class="su-an"' : '' ?>><?= e($x['title']) ?><?= icon('asagi') ?></button><div class="mp<?= $bl ? ' genis-mp' : '' ?>" id="<?= $mi ?>"><?php foreach ($alt as $y) echo bag($y['url'], e($y['title'])); if ($bl): ?><div class="mp-bolge"><b>Bölgeler</b><?php foreach ($b['regions'] as $r): ?><a href="<?= url('demir-fiyatlari/' . $r['slug']) ?>"><?= e($r['name']) ?></a><?php endforeach ?></div><?php endif ?></div></div><?php else: echo bag($x['url'], e($x['title']), $su ? ' aria-current="page"' : ''); endif; endforeach ?>
    </nav>
    <div class="ust-sag">
      <a class="ust-tel" href="<?= e(tel(setting('telefon'))) ?>"><?= icon('tel') ?><span><?= e(setting('telefon')) ?></span></a>
      <?php if ($rep): ?><a class="dgm kirmizi" href="<?= e($waHref) ?>" target="_blank" rel="noopener"><?= icon('wa') ?><?= e(ay('ust_dugme')) ?></a><?php endif ?>
      <button class="ham" aria-expanded="false" aria-controls="menu" aria-label="Menü"><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<main id="icerik"><?= $content ?></main>
<footer class="alt">
  <div class="kap alt-ic">
    <div><img src="<?= asset('img/logo.png') ?>" alt="" width="152" height="60"><p><?= e(setting('unvan')) ?></p>
      <p class="alt-tel"><a href="<?= e(tel(setting('telefon'))) ?>"><?= e(setting('telefon')) ?></a></p>
      <p class="sosyal"><?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'x' => 'X'] as $k => $t) if (preg_match('#^https?://#', setting($k))): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener"><?= $t ?></a> <?php endif ?></p></div>
    <?php foreach (baglar('ust') as $x): if (!$x['alt'] || !($l = baglar($x['alt']))) continue; ?><nav aria-label="<?= e($x['title']) ?>"><b><?= e($x['title']) ?></b><?php foreach ($l as $y) echo bag($y['url'], e($y['title'])) ?></nav><?php endforeach ?>
    <nav aria-label="Ürünler"><b>Ürünler</b><?php foreach ($urunM as $u): ?><a href="<?= url('urunler/' . $u['slug']) ?>"><?= e($u['name']) ?></a><?php endforeach ?><a href="<?= url('cozum-ortaklari') ?>">Çözüm Ortakları</a><a href="<?= url('teklif-iste') ?>">Teklif iste</a></nav>
    <div class="alt-adres"><?php foreach (array_slice($sube, 0, 2) as $s): ?><address><b><?= e($s['name']) ?></b><?= e($s['address']) ?><?php if ($s['phone']): ?><a href="<?= e(tel($s['phone'])) ?>"><?= e($s['phone']) ?></a><?php endif; if ($s['email']): ?><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a><?php endif ?></address><?php endforeach ?></div>
  </div>
  <div class="kap alt-son"><span>© <?= date('Y') ?> <?= e(setting('firma')) ?></span><?php foreach (rows('SELECT title,slug FROM pages WHERE visible=1 AND footer=1 ORDER BY id') as $s): ?><a href="<?= url('sayfa/' . $s['slug']) ?>"><?= e($s['title']) ?></a><?php endforeach ?><?php if (setting('sayac_goster') === '1'): ?><span>Ziyaret sayacı <b data-sayac><?= tl(sayac()) ?></b> (<?= tl(setting('sayac_taban')) ?>’den başlatıldı)</span><?php endif ?><span class="kaynak"><?= e(setting('kaynak_notu')) ?></span></div>
</footer>
<script type="application/json" id="veri"><?= json_encode(['pano' => $b, 'kgm' => KG_M, 'cubuk' => CUBUK, 'kdv' => (float) setting('kdv'), 'tevkifat' => (int) setting('tevkifat'), 'sinir' => (float) setting('tevkifat_sinir'), 'tir' => (float) setting('tir_ton'), 'boy' => (float) setting('boy'), 'bolge' => setting('varsayilan_bolge'), 'tirGor' => max(1, min(8, (int) ay('tir_azami'))), 'kart' => [ay('kart_baslik'), ay('kart_not'), ay('kart_kaynak')]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php if (!empty($betik)): ?><script src="<?= asset($betik) ?>" defer></script>
<?php endif ?><script src="<?= asset('js/site.js') ?>" defer></script>
</body></html>
