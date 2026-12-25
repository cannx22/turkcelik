<?php $b = board(); $k = $u['item_key']; $a = $b['avg'][$k] ?? null; ?>
<article class="kap urun-sayfa"><div class="urun-foto"><img src="<?= img($u['image']) ?>" alt="<?= e($u['name']) ?>"></div>
<div><p class="geri"><a href="<?= url('urunler') ?>">Ürünler</a></p><h1><?= e($u['name']) ?></h1><p class="giris"><?= e($u['summary']) ?></p>
<?php if ($a): $i = $b['items'][$k]; ?><div class="urun-fiyat"><small>Türkiye ortalaması, <?= e($i['short']) ?><?= $i['kdv'] ? ', KDV ' . e($i['kdv']) : '' ?></small><b><?= $a['v'] === null ? 'Fiyat satış ekibinde' : tl($a['v']) . ' ₺/ton' ?></b><?php require __DIR__ . '/_yon.php' ?></div><?php endif ?>
<div class="metin"><?= md($u['body']) ?></div>
<?php if (trim($u['specs'])): ?><dl class="ozellik"><?php foreach (preg_split('/\R/', trim($u['specs'])) as $s): [$x, $y] = array_pad(explode(':', $s, 2), 2, ''); ?><div><dt><?= e(trim($x)) ?></dt><dd><?= e(trim($y)) ?></dd></div><?php endforeach ?></dl><?php endif ?>
<p class="dgm-grup"><a class="dgm wa" href="<?= e(wa("Merhaba, {$u['name']} için fiyat almak istiyorum.", 'urun')) ?>" target="_blank" rel="noopener"><?= icon('wa') ?>Fiyat sor</a><a class="dgm cizgi-k" href="<?= url('teklif-iste') . '?urun=' . rawurlencode($u['name']) ?>">Teklif iste</a><a class="dgm cizgi-k" href="<?= url('hesaplama') . ($k === 'hasir' ? '#hasir' : '') ?>">Ağırlık hesapla</a></p></div></article>
