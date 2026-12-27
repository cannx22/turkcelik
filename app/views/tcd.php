<?php $b = board(); $baz = tarih(endeks_baz()); $sh = tcd_sehirler(); sayfa_basi(ay('tcd_baslik'), ay('endeks_ad'), '', ['terminal' => 'Türkçelik Terminal']); ?>
<div class="kap tcd-ust"><div class="metin"><?= md(ay('tcd_metin')) ?></div>
<?php if ($t): ?>
  <aside class="tcd-kart"><h2><?= e(ay('endeks_ad')) ?></h2><p class="tcd-deger"><b><?= tl($t['v'], 2) ?></b><?= yuzde_i($t['p']) ?></p><p class="kucuk"><?= tarih($t['d']) ?> kapanışı. <?= $baz ?> = 100</p>
    <dl><?php foreach ($t['don'] as $ad => $x): ?><div><dt><?= $ad ?></dt><dd><?= yuzde_i($x) ?></dd></div><?php endforeach ?><div><dt>1 yılın en yükseği</dt><dd><?= tl($t['yuk'], 2) ?></dd></div><div><dt>1 yılın en düşüğü</dt><dd><?= tl($t['dus'], 2) ?></dd></div></dl>
    <a class="dgm kirmizi" href="<?= url('terminal') ?>">Terminalde izle</a><a class="dgm cizgi" href="<?= url('ekran') ?>"><?= icon('ekran') ?>Ekrana yansıt</a></aside>
<?php endif ?></div>
<?php if ($t): ?>
<section class="kap tcd-grafik"><div class="grafik-bas"><h2>Endeksin seyri</h2><div class="aralik" role="group" aria-label="Dönem" data-grafik="b-grafik"><?php foreach ([30 => '1 ay', 90 => '3 ay', 365 => '1 yıl', 1825 => '5 yıl', 6000 => 'Tümü'] as $g => $ad): ?><button type="button" data-gun="<?= $g ?>" aria-pressed="<?= $g === 365 ? 'true' : 'false' ?>"><?= $ad ?></button><?php endforeach ?></div></div>
  <div class="grafik" id="b-grafik" data-bolge="ortalama" data-kalem="d12" data-ad="TCD" data-gun="365" data-endeks="1"></div></section>
<?php endif ?>
<section class="bolum gri tcd-yontem"><div class="kap"><h2>Nasıl hesaplanır?</h2><dl>
  <div><dt>Kapsam</dt><dd>Ø12–Ø32 nervürlü inşaat demiri, ton fiyatı.</dd></div>
<?php if ($sh): ?>  <div><dt>Merkezler</dt><dd><?= count($sh) ?> şehir: <?= e(implode(', ', $sh)) ?>.</dd></div>
<?php endif ?>  <div><dt>Ortalama</dt><dd>Her iş günü şehir fiyatlarının eşit ağırlıklı ortalaması alınır. O gün verisi gelmeyen şehir, en çok 7 gün önceki son fiyatıyla hesaba girer.</dd></div>
  <div><dt>Endeks</dt><dd>Günün ortalaması, <?= $baz ?> ortalamasına bölünür ve 100 ile çarpılır. 125 değeri, fiyatların o günden bu yana %25 arttığını gösterir.</dd></div>
<?php if ($t): ?>  <div><dt>Geçmiş</dt><dd>Seri <?= tarih($t['ilk']) ?> gününe kadar geri gider. Şehir bazında kayıt bulunmayan eski dönemde veri kaynağının Türkiye ortalaması kullanılır.</dd></div>
<?php endif ?>  <div><dt>Sınırı</dt><dd>Endeks bir puandır; TL/ton fiyatı, satış teklifi ya da yatırım tavsiyesi değildir. <?= e(setting('kaynak_notu')) ?></dd></div>
</dl></div></section>
<?php require __DIR__ . '/_cta.php' ?>
