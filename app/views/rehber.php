<section class="sayfa-bas"><div class="kap"><h1>Demir rehberi</h1><p>Ağırlık cetveli ve demir alırken en çok sorulanlar.</p></div></section>
<div class="kap rehber">
  <section><div class="baslik"><h2>12 metre ağırlık cetveli</h2><button type="button" class="dgm cizgi-k kucuk-d" data-yazdir>Yazdır</button></div>
  <div class="tablo-kap"><table class="fiyat"><thead><tr><th scope="col">Çap</th><th scope="col" class="s">1 çubuk</th><th scope="col" class="s">10 çubuk</th><th scope="col" class="s">100 çubuk</th><th scope="col" class="s">1 tonda</th></tr></thead><tbody><?php foreach (CUBUK as $c => $k): ?><tr><th scope="row">Ø<?= $c ?></th><td class="s"><b class="duz"><?= tl($k, 2) ?> kg</b></td><td class="s"><?= tl($k * 10, 1) ?> kg</td><td class="s"><?= tl($k * 100) ?> kg</td><td class="s"><?= tl(1000 / $k) ?> adet</td></tr><?php endforeach ?></tbody></table></div>
  <p class="kucuk not">Teorik ağırlıklardır. Bir tondaki adet yuvarlanmıştır.</p><p><a class="dgm kirmizi" href="<?= url('hesaplama') ?>#cubuk">Kendi listenizi hesaplayın</a></p></section>
  <?php if ($sss = rows('SELECT * FROM faqs WHERE visible=1 ORDER BY sort,id')): ?><section class="sss"><h2>Sık sorulanlar</h2><?php foreach ($sss as $s): ?><details><summary><?= e($s['title']) ?></summary><div class="metin"><?= md($s['body']) ?></div></details><?php endforeach ?></section><?php endif ?>
</div>
<?php require __DIR__ . '/_cta.php' ?>
