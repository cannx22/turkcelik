<?php $b = board(); $bolgeSec = function (string $id) use ($b) { ?><select id="<?= $id ?>"><?php foreach ($b['regions'] as $r): if (!$r['p']) continue; ?><option value="<?= e($r['slug']) ?>"<?= $r['slug'] === setting('varsayilan_bolge') ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach ?></select><?php }; ?>
<section class="sayfa-bas"><div class="kap"><h1>Hesaplama araçları</h1><p>Metrajdan faturaya kadar tüm hesap tek yerde. Girdiğiniz değerler tarayıcınızda kalır.</p></div></section>
<div class="kap araclar">
  <div class="sekmeler" role="tablist" aria-label="Hesaplama araçları"><?php foreach (['cubuk' => 'Çubuk ağırlığı', 'metraj' => 'Metraj ve tutar', 'maliyet' => 'Maliyet, KDV, tevkifat', 'hasir' => 'Çelik hasır', 'insaat' => 'İnşaat alanı', 'agirlik' => 'Ağırlık tablosu'] as $k => $t): ?><button role="tab" id="s-<?= $k ?>" aria-controls="<?= $k ?>" aria-selected="<?= $k === 'cubuk' ? 'true' : 'false' ?>"<?= $k === 'cubuk' ? '' : ' tabindex="-1"' ?>><?= $t ?></button><?php endforeach ?></div>

  <section id="cubuk" role="tabpanel" aria-labelledby="s-cubuk" class="arac">
    <div class="arac-sol"><h2>Çubuk ağırlığı hesaplama</h2><p>Alacağınız çubuk adedini çapın yanına yazın. Boş bıraktığınız çaplar hesaba girmez.</p>
      <div class="tablo-kap"><table class="fiyat cubuk"><thead><tr><th scope="col">Çap</th><th scope="col" class="s">1 çubuk (12 m)</th><th scope="col">Adet</th><th scope="col" class="s">Toplam</th></tr></thead><tbody id="c-satir"><?php foreach (CUBUK as $c => $k): ?><tr data-cap="<?= $c ?>"><th scope="row">Ø<?= $c ?></th><td class="s"><?= tl($k, 2) ?> kg</td><td><input inputmode="numeric" placeholder="0" aria-label="Ø<?= $c ?> adet" autocomplete="off"></td><td class="s"><b class="duz">–</b></td></tr><?php endforeach ?></tbody></table></div></div>
    <aside class="ozet"><h3>Toplam ağırlık</h3><strong id="c-kg" aria-live="polite">0,00 kg</strong><dl><div><dt>Toplam çubuk</dt><dd id="c-adet">0</dd></div><div><dt>Ton karşılığı</dt><dd id="c-ton">–</dd></div></dl><a class="dgm wa genis" id="c-wa" href="#" target="_blank" rel="noopener"><?= icon('wa') ?>Liste için fiyat sor</a><button type="button" class="dgm cizgi genis" id="c-kopya">Listeyi kopyala</button><button type="button" class="dgm cizgi genis" data-yazdir>Yazdır</button><button type="button" class="dgm cizgi genis" id="c-temizle">Temizle</button><p class="kucuk">Teorik ağırlıklara göre hesaplanır.</p></aside>
  </section>

  <section id="metraj" role="tabpanel" aria-labelledby="s-metraj" class="arac" hidden>
    <div class="arac-sol"><h2>Metraj listesi</h2>
      <div class="arac-satir"><label>Fiyat bölgesi<?php $bolgeSec('m-bolge') ?></label></div>
      <div class="tablo-kap"><table class="metraj"><thead><tr><th>Çap</th><th>Miktar</th><th>Birim</th><th>Boy (m)</th><th class="s">Ağırlık</th><th class="s">Adet</th><th class="s">Tutar</th><th></th></tr></thead><tbody id="m-satir"></tbody></table></div>
      <button type="button" class="dgm cizgi-k" id="m-ekle">Satır ekle</button></div>
    <aside class="ozet"><h3>Toplam</h3><strong id="m-ton">0 kg</strong><dl><div><dt>Tahmini tutar (KDV dahil)</dt><dd id="m-tutar">–</dd></div><div><dt>Tır sayısı (<?= tl(setting('tir_ton')) ?> ton)</dt><dd id="m-tir">–</dd></div></dl><a class="dgm wa genis" id="m-wa" href="#" target="_blank" rel="noopener"><?= icon('wa') ?>Listeyi satışa gönder</a><a class="dgm cizgi genis" id="m-teklif" href="<?= url('teklif-iste') ?>">Teklif formuna aktar</a><button type="button" class="dgm cizgi genis" id="m-maliyet">KDV ve tevkifata geç</button></aside>
  </section>

  <section id="maliyet" role="tabpanel" aria-labelledby="s-maliyet" class="arac" hidden>
    <form class="arac-sol" id="mal-form"><h2>Maliyet, KDV ve tevkifat</h2>
      <div class="alanlar">
        <label>Miktar (ton)<input name="ton" inputmode="decimal" value="26"></label>
        <label>Ton fiyatı (₺)<input name="fiyat" inputmode="decimal"></label>
        <label>Fiyata KDV<select name="kdvdahil"><option value="1">dahil</option><option value="0">hariç</option></select></label>
        <label>Nakliye (₺/ton, KDV hariç)<input name="nakliye" inputmode="decimal" value="0"></label>
        <label>KDV oranı (%)<input name="kdv" inputmode="decimal" value="<?= e(setting('kdv')) ?>"></label>
        <label>Tevkifat oranı<select name="tevk"><?php for ($i = 0; $i <= 10; $i++): ?><option value="<?= $i ?>"<?= $i === (int) setting('tevkifat') ? ' selected' : '' ?>><?= $i ? "$i/10" : 'Yok' ?></option><?php endfor ?></select></label>
      </div>
      <fieldset class="piyasa"><legend>Fiyatı piyasadan al</legend><label>Bölge<?php $bolgeSec('mal-bolge') ?></label><label>Kalem<select id="mal-kalem"><?php foreach ($b['items'] as $k => $i) if (in_array($i['grp'], ['cubuk', 'kangal', 'hasir'], true)): ?><option value="<?= e($k) ?>"><?= e($i['name']) ?></option><?php endif ?></select></label><button type="button" class="dgm cizgi-k" id="mal-al">Fiyatı getir</button><p class="kucuk" id="mal-durum" role="status"></p></fieldset>
      <p class="kucuk">Demir çelik ürünlerinde tevkifat oranı KDV’nin 5/10’udur ve KDV dahil <?= tl(setting('tevkifat_sinir')) ?> ₺’yi aşmayan işlemlerde uygulanmaz. Alıcının durumuna göre istisnalar olabilir; faturadan önce mali müşavirinize danışın.</p></form>
    <aside class="ozet"><h3>Satıcıya ödenecek</h3><strong id="r-odeme">–</strong><div class="pay" id="r-pay" aria-hidden="true"><i></i><i></i><i></i></div><dl id="r-liste"></dl><button type="button" class="dgm cizgi genis" id="r-kopya">Hesabı kopyala</button><a class="dgm wa genis" id="r-wa" href="#" target="_blank" rel="noopener"><?= icon('wa') ?>Bu hesapla fiyat sor</a></aside>
  </section>

  <section id="hasir" role="tabpanel" aria-labelledby="s-hasir" class="arac" hidden>
    <form class="arac-sol" id="has-form"><h2>Çelik hasır ağırlığı</h2>
      <div class="alanlar"><label>Hazır tip<select name="tip"><option value="">Özel ölçü</option><?php foreach (['Q131' => 5, 'Q188' => 6, 'Q221' => 6.5, 'Q257' => 7, 'Q295' => 7.5, 'Q335' => 8, 'Q378' => 8.5, 'Q424' => 9, 'Q524' => 10] as $t => $d): ?><option value="<?= $d ?>"<?= $t === 'Q188' ? ' selected' : '' ?>><?= "$t/" . substr($t, 1) ?></option><?php endforeach ?></select></label>
      <label>Adet<input name="adet" inputmode="numeric" value="100"></label><label>Boy (m)<input name="boy" inputmode="decimal" value="5"></label><label>En (m)<input name="en" inputmode="decimal" value="2,15"></label><label>Boyuna tel (mm)<input name="d1" inputmode="decimal" value="6"></label><label>Enine tel (mm)<input name="d2" inputmode="decimal" value="6"></label><label>Boyuna aralık (cm)<input name="a1" inputmode="decimal" value="15"></label><label>Enine aralık (cm)<input name="a2" inputmode="decimal" value="15"></label></div>
      <p class="kucuk">Teorik ağırlıktır; üretici toleransına ve kenar paylarına göre değişebilir.</p></form>
    <aside class="ozet"><h3>Toplam ağırlık</h3><strong id="h-ton">–</strong><dl><div><dt>Bir hasır</dt><dd id="h-bir">–</dd></div><div><dt>Kapladığı alan</dt><dd id="h-alan">–</dd></div><div><dt>Metrekare ağırlığı</dt><dd id="h-m2">–</dd></div></dl><a class="dgm wa genis" id="h-wa" href="#" target="_blank" rel="noopener"><?= icon('wa') ?>Bu hasır için fiyat sor</a></aside>
  </section>

  <section id="insaat" role="tabpanel" aria-labelledby="s-insaat" class="arac" hidden>
    <form class="arac-sol" id="ins-form"><h2>İnşaat alanından ön tahmin</h2>
      <div class="alanlar"><label>Kat alanı (m²)<input name="alan" inputmode="decimal" value="250"></label><label>Kat sayısı<input name="kat" inputmode="numeric" value="4"></label><label>Demir yoğunluğu (kg/m²)<input name="kg" inputmode="decimal" value="40"></label><label>Fire (%)<input name="fire" inputmode="decimal" value="3"></label><label>Fiyat bölgesi<?php $bolgeSec('ins-bolge') ?></label></div>
      <p class="kucuk">Yoğunluk ve fire varsayımdır, projenize göre değiştirin. Kesin miktar statik projedeki metrajdan çıkar.</p></form>
    <aside class="ozet"><h3>Tahmini demir</h3><strong id="i-ton">–</strong><dl><div><dt>Toplam alan</dt><dd id="i-alan">–</dd></div><div><dt>Tahmini tutar (KDV dahil)</dt><dd id="i-tutar">–</dd></div><div><dt>Tır sayısı</dt><dd id="i-tir">–</dd></div></dl><a class="dgm wa genis" id="i-wa" href="#" target="_blank" rel="noopener"><?= icon('wa') ?>Bu tonaj için fiyat sor</a></aside>
  </section>

  <section id="agirlik" role="tabpanel" aria-labelledby="s-agirlik" class="arac tek" hidden>
    <div><h2>Nervürlü demir ağırlık tablosu</h2><div class="tablo-kap"><table class="fiyat"><thead><tr><th>Çap</th><th class="s">kg / metre</th><th class="s">kg / 12 m boy</th><th class="s">1 tonda adet (12 m)</th><th class="s">1 tonda metre</th></tr></thead><tbody><?php foreach (KG_M as $c => $k): ?><tr><th scope="row">Ø<?= $c ?></th><td class="s"><?= tl($k, 3) ?></td><td class="s"><?= tl(CUBUK[$c], 2) ?></td><td class="s"><?= tl(1000 / ($k * 12), 1) ?></td><td class="s"><?= tl(1000 / $k) ?></td></tr><?php endforeach ?></tbody></table></div><p class="kucuk">Teorik ağırlıklardır.</p></div>
  </section>
</div>
<?php require __DIR__ . '/_cta.php' ?>
