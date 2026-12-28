<?php
sayfa_basi('Galeri', ay('gal_metin'), 'galeri');
/* Dört ve üzeri fotoğrafta ilk dördü büyük düzeni kurar; kalanlar boşluk bırakmadan sıralanır */
$hepsi = rows('SELECT * FROM gallery WHERE visible=1 ORDER BY sort,id');
$on = count($hepsi) >= 4 ? array_slice($hepsi, 0, 4) : []; $alt = array_slice($hepsi, count($on)); $n = count($alt);
$iki = $n === 1 ? 0 : [0, 4, 2][$n % 3]; // sondaki bu kadar fotoğraf ikişerli durur
$kart = function (array $g, string $sinif = ''): void { ?><a href="<?= img($g['image']) ?>" data-buyut<?= $sinif ? ' class="' . $sinif . '"' : '' ?>><img src="<?= img($g['image']) ?>" alt="<?= e($g['caption']) ?>" loading="lazy"><span><?= e($g['caption']) ?></span></a><?php };
?>
<div class="kap galeri"><?php if ($on): ?><div class="gal-on"><?php foreach ($on as $g) $kart($g) ?></div><?php endif; if ($alt): ?><div class="gal-alt"><?php foreach ($alt as $i => $g) $kart($g, $n === 1 ? 'tek' : ($i >= $n - $iki ? 'iki' : '')) ?></div><?php endif ?></div>
<dialog class="buyut" aria-label="Fotoğraf"><img alt=""><div class="buyut-alt"><p></p><small aria-live="polite"></small></div><button type="button" class="kapat" aria-label="Kapat"><?= icon('x') ?></button><?php if (count($hepsi) > 1): ?><button type="button" class="onceki" data-git="-1" aria-label="Önceki fotoğraf"><?= icon('ok') ?></button><button type="button" class="ileri" data-git="1" aria-label="Sonraki fotoğraf"><?= icon('ok') ?></button><?php endif ?></dialog>
