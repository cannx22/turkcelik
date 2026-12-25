<?php sayfa_basi('Perspektif', '', 'perspektif') ?>
<section class="kap per-giris"><h2><?= e(setting('per_baslik')) ?></h2><p><?= e(setting('per_metin')) ?></p></section>
<div class="kap per"><?php foreach (rows('SELECT * FROM views WHERE visible=1 ORDER BY sort,id') as $v): ?><article><?php if ($v['image']): ?><img src="<?= img($v['image']) ?>" alt="" loading="lazy"><?php endif ?><div><h3><?= e($v['title']) ?></h3><div class="metin"><?= md($v['body']) ?></div></div></article><?php endforeach ?></div>
<?php require __DIR__ . '/_cta.php' ?>
