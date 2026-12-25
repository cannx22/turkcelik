<section class="sayfa-bas"><div class="kap"><h1>Ürünler</h1><p><?= e(setting('urun_metin')) ?></p></div></section>
<div class="bolum"><div class="kap urunler"><?php foreach (rows('SELECT * FROM products WHERE visible=1 ORDER BY sort,id') as $u): ?><a class="urun" href="<?= url('urunler/' . $u['slug']) ?>"><img src="<?= img($u['image']) ?>" alt="" loading="lazy"><span><b><?= e($u['name']) ?></b><?= e($u['summary']) ?></span></a><?php endforeach ?></div></div>
<?php require __DIR__ . '/_cta.php' ?>
