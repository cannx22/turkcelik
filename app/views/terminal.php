<?php $b = board(); $open = $b['open']; $sec = get('bolge') ?: ($open ? setting('varsayilan_bolge') : 'ortalama'); ?>
<div class="term">
<div class="kap">
  <div class="term-bas"><h1><?= $open ? 'Fiyat terminali' : 'Türkçelik Terminal' ?></h1><p data-taze="zaman"><?= $b['date'] ? 'Son veri ' . tarih($b['date']) : 'Veri bekleniyor' ?><?= setting('son_guncelleme') ? ', kontrol ' . date('H:i', strtotime(setting('son_guncelleme'))) : '' ?></p></div>
<?php if ($t = tcd()): ?>
  <section class="tcd-serit" aria-label="Türkçelik Demir Endeksi"><div data-taze="tcd"><p><span>TCD</span><b><?= tl($t['v'], 2) ?></b><?= yuzde_i($t['p']) ?></p><dl><?php foreach ($t['don'] as $ad => $x): ?><div><dt><?= $ad ?></dt><dd><?= yuzde_i($x) ?></dd></div><?php endforeach ?><div><dt>1 yılın en yükseği</dt><dd><?= tl($t['yuk'], 2) ?></dd></div><div><dt>En düşüğü</dt><dd><?= tl($t['dus'], 2) ?></dd></div></dl></div>
    <nav><a class="dgm" href="<?= url('ekran') ?>"><?= icon('ekran') ?>Misafir ekranı</a><a href="<?= url('tcd') ?>">TCD nedir?</a></nav></section>
<?php endif ?>
<?php $gA = ay('b_term_arac') === '1' ?>
  <section class="panel term-arac" aria-label="Hesaplama araçları">
<?php if ($gA): ?>  <div class="sekmeler" role="tablist" aria-label="Hesaplama araçları"><?php foreach (['hizli' => 'Hızlı hesap'] + HESAP_ARAC as $k => $t): ?><button type="button" role="tab" id="s-<?= $k ?>" aria-controls="<?= $k ?>" aria-selected="<?= $k === 'hizli' ? 'true' : 'false' ?>"<?= $k === 'hizli' ? '' : ' tabindex="-1"' ?>><?= $t ?></button><?php endforeach ?></div>
<?php endif ?>
  <div class="hizli" id="hizli"<?= $gA ? ' role="tabpanel" aria-labelledby="s-hizli"' : '' ?>><form id="q-form" autocomplete="off"><h2>Hızlı hesap</h2>
      <div class="hizli-al"><label>Çap<select name="cap"><?php foreach (CUBUK as $c => $k): ?><option value="<?= $c ?>"<?= $c === 12 ? ' selected' : '' ?>>Ø<?= $c ?></option><?php endforeach ?></select></label><label>Ton<input name="ton" inputmode="decimal" value="26"></label><label>Adet (<?= tl(setting('boy')) ?> m)<input name="adet" inputmode="numeric"></label><label>Metre<input name="metre" inputmode="decimal"></label><label>Ton fiyatı (₺)<input name="fiyat" inputmode="decimal" placeholder="Siz yazın"></label><label>Fiyata KDV<select name="dahil"><option value="1">dahil</option><option value="0">hariç</option></select></label></div>
      <p class="kucuk">Ton, adet ve metreden birini yazın, diğerleri dolar. Yazdığınız fiyat kaydedilmez. <a href="<?= $gA ? '#metraj' : url('hesaplama#metraj') ?>">Çok satırlı metraj</a></p></form>
    <div class="hizli-son" aria-live="polite"><dl id="q-liste"></dl><button type="button" class="dgm cizgi kucuk-d" id="q-kopya">Hesabı kopyala</button></div></div>
<?php if ($gA) { $seciliArac = 'hizli'; require __DIR__ . '/_hesaplar.php'; } ?>
  </section>
  <form class="komut" id="komut" autocomplete="off"><label for="komut-g"><span class="gizli">Komut</span>&gt;</label><input id="komut-g" placeholder="ankara 16mm 25 ton" spellcheck="false" autocapitalize="off"><button>Hesapla</button></form>
  <p class="komut-ornek">Dene: <?php foreach (['iskenderun 12mm 26 ton', 'izmir 8mm 400 adet', 'karabük 20mm 1500 metre'] as $k): ?><button type="button" data-komut="<?= $k ?>"><?= $k ?></button><?php endforeach ?></p>
  <output id="komut-sonuc" class="komut-sonuc" aria-live="polite" hidden></output>
  <dl class="kartlar" data-taze="kartlar"><?php foreach ($b['avg'] as $k => $a): $i = $b['items'][$k]; ?>
    <div><dt><?= e($i['short']) ?><?= $open && $i['kdv'] ? '<small>KDV ' . e($i['kdv']) . '</small>' : '' ?></dt><dd><b><?= $a['v'] === null ? tl($a['e'], 2) : tl($a['v'], $i['grp'] === 'doviz' ? 2 : 0) ?><small><?= $a['v'] === null ? '' : ($i['unit'] === 'TL' ? '₺' : e($i['unit'])) ?></small></b><?php require __DIR__ . '/_yon.php' ?></dd><svg class="kiv" data-s="<?= e(implode(',', $a['s'])) ?>" viewBox="0 0 90 26" aria-hidden="true"></svg></div><?php endforeach ?></dl>

  <section class="panel">
    <div class="filtre">
      <label>Bölge<select id="t-bolge"><option value="ortalama">Türkiye ortalaması</option><?php foreach ($b['regions'] as $r): if (!$r['p']) continue; ?><option value="<?= e($r['slug']) ?>"<?= $r['slug'] === $sec ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach ?></select></label>
      <label>Kalem<select id="t-kalem"><?php foreach ($b['items'] as $k => $i): ?><option value="<?= e($k) ?>" data-grp="<?= e($i['grp']) ?>"><?= e($i['name']) ?></option><?php endforeach ?></select></label>
      <div class="aralik" role="group" aria-label="Dönem" data-grafik="t-grafik"><?php foreach ([7 => '1 hafta', 30 => '1 ay', 90 => '3 ay', 365 => '1 yıl', 6000 => 'Tümü'] as $g => $t): ?><button type="button" data-gun="<?= $g ?>" aria-pressed="<?= $g === 90 ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach ?></div>
    </div>
    <div class="grafik-bas"><h2 id="t-baslik">&nbsp;</h2><p id="t-ozet"></p></div>
    <div class="grafik uzun" id="t-grafik" data-kalem="d12" data-gun="90" data-kiyas="1"></div>
    <details class="gecmis"><summary>Tablo olarak göster</summary><p><button type="button" class="dgm cizgi kucuk-d" id="t-csv">CSV indir</button></p><div class="tablo-kap"><table class="fiyat" id="t-tablo"><thead><tr><th scope="col">Tarih</th><th scope="col" class="s">Değer</th><th scope="col" class="s">Değişim</th></tr></thead><tbody></tbody></table></div></details>
  </section>

  <section class="panel"><div class="grafik-bas"><h2>Bölgesel piyasa</h2><p><?= $open ? '₺/ton, KDV dahil' : 'Endeks, ' . tarih(endeks_baz()) . ' = 100' ?></p></div><?php $cols = ['d12', 'd10', 'd8']; require __DIR__ . '/_tablo.php' ?></section>

  <div class="term-iki">
    <section class="panel"><div class="grafik-bas"><h2>Bölgelerin ortalamaya farkı</h2><p>Ø12–Ø32, <?= $open ? '₺/ton' : 'endeks puanı' ?></p></div><div id="t-fark"></div></section>
    <section class="panel"><div class="grafik-bas"><h2>Kangal ve çelik hasır</h2><p><?= $open ? '₺/ton. Hasır KDV hariç' : 'Endeks, ' . tarih(endeks_baz()) . ' = 100' ?></p></div><?php $cols = ['kangal_n', 'kangal_d', 'hasir']; require __DIR__ . '/_tablo.php' ?></section>
  </div>
  <p class="kucuk not"><?= e(setting('fiyat_notu')) ?> <?= e(setting('kaynak_notu')) ?></p>
</div></div>
<?php require __DIR__ . '/_cta.php' ?>
