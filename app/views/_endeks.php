<?php /* Fiyatsız açılış: endeks sahnesi. Harita, demir çubuk kesitlerinden dizilir (site.js). */
$gF = setting('b_fiyat') === '1'; $gH = setting('b_harita') === '1'; $gG = setting('b_grafik') === '1'; $gN = ay('b_nabiz') === '1';
$ort = $b['avg']['d12'] ?? null; $acik = array_filter($b['regions'], fn($r) => $r['sale']); $baz = tarih(endeks_baz()); $gun0 = (int) ay('ana_gun');
$dv = array_filter(array_map(fn($r) => degisim30($r['p']['d12'] ?? null), $b['regions']), fn($x) => $x !== null); $mn = $dv ? min($dv) : 0; $mx = $dv ? max($dv) : 0; ?>
<section class="sahne" id="fiyatlar"><div class="kap sahne-ic<?= $gH ? '' : ' tek' ?>">
  <div class="sahne-sol"><h1><?= nl2br(e(setting('hero_baslik'))) ?></h1><p class="sahne-metin"><?= e(setting('hero_metin')) ?></p>
<?php if ($gG): ?>
    <div class="sahne-endeks"><h2 id="ana-baslik"><?= e(ay('endeks_ad')) ?></h2>
      <p class="buyuk-fiyat" id="ana-fiyat"><span><?= $ort ? tl($ort['e'], 2) : '–' ?></span><em id="ana-donem"></em><button type="button" class="kucuk-dg" id="ana-ort" hidden>Türkiye endeksine dön</button></p>
      <div class="grafik" id="ana-grafik" data-kalem="d12" data-ana="<?= e(ay('endeks_ad')) ?>" data-gun="<?= min($gun0, 1825) ?>"></div>
      <div class="sahne-alt"><div class="aralik" role="group" aria-label="Dönem" data-grafik="ana-grafik"><?php foreach ([7 => ['1H', '1 hafta'], 30 => ['1A', '1 ay'], 90 => ['3A', '3 ay'], 365 => ['1Y', '1 yıl'], 1825 => ['5Y', '5 yıl']] as $g => [$t, $u]): ?><button type="button" data-gun="<?= $g ?>" data-ad="<?= $u ?>" aria-label="<?= $u ?>" aria-pressed="<?= $g === min($gun0, 1825) ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach ?></div><span><?= $baz ?> = 100. Endeks puanı, TL/ton değildir.</span></div></div>
<?php endif ?></div>
<?php if ($gH): ?>
  <div class="sahne-sag"><h2 class="gizli"><?= e(ay('harita_baslik')) ?></h2>
      <div class="harita" id="harita"><svg viewBox="0 0 1000 428" class="hr-yedek" aria-hidden="true"><path d="<?= TR_YOL ?>"/></svg><canvas aria-hidden="true"></canvas><?php foreach ($b['regions'] as $r): if (!($xy = $r['xy'])) continue; $x = degisim30($r['p']['d12'] ?? null); $t = $x !== null && $mx > $mn ? ($x - $mn) / ($mx - $mn) : 0;
        $st = 'left:' . $xy[0] / 10 . '%;top:' . round($xy[1] / 4.28, 2) . '%;--isi:' . ($x !== null ? isi_rengi($t) : '#fff') . ';--t:' . round($t, 2);
        if ($x !== null): ?><button type="button" class="y-<?= $xy[2] ?>" style="<?= $st ?>" data-bolge="<?= e($r['slug']) ?>" data-ad="<?= e($r['name']) ?>"><i></i><span><?= e($r['name']) ?><b><?= yuzde($x) ?></b></span></button><?php else: ?><a class="depo y-<?= $xy[2] ?>" style="<?= $st ?>" href="<?= e(wa("Merhaba, {$r['name']} için bugünkü demir fiyatını öğrenmek istiyorum.", 'harita')) ?>" target="_blank" rel="noopener"><i></i><span><?= e($r['name']) ?><b>Fiyatı öğren</b></span></a><?php endif; endforeach ?></div>
      <?php if ($dv): ?><p class="isi-olcek"><span><?= yuzde($mn, 1) ?></span><i></i><span><?= yuzde($mx, 1) ?></span><small>Son 30 işlem günü. Şehre dokunun, endeksi açılsın.</small></p><?php endif ?></div>
<?php endif ?>
</div>
<div class="kap sahne-son">
  <div class="ter-kart"><?php foreach (ay_kalem('endeks_kalem') as $k): if (!($a = $b['avg'][$k] ?? null) || $b['items'][$k]['grp'] === 'doviz') continue; $ad = $k === 'd12' ? 'İnşaat demiri' : $b['items'][$k]['name']; ?><button type="button" data-endeks="<?= e($k) ?>" data-ad="<?= e($k === 'd12' ? ay('endeks_ad') : $ad . ' endeksi') ?>" aria-pressed="<?= $k === 'd12' ? 'true' : 'false' ?>"<?= $gG ? '' : ' disabled' ?>><span><?= e($ad) ?></span><b><?= tl($a['e'], 2) ?></b><?php require __DIR__ . '/_yon.php' ?></button><?php endforeach;
    foreach (['usd', 'eur'] as $k): if (!($a = $b['avg'][$k] ?? null)) continue; ?><div><span><?= e($b['items'][$k]['name']) ?>, TCMB</span><b><?= tl($a['v'], 2) ?></b><?php require __DIR__ . '/_yon.php' ?></div><?php endforeach ?></div>
  <a class="kilit-kart" href="<?= e(wa('Merhaba, bugünkü demir fiyatını öğrenmek istiyorum.', 'kilit')) ?>" target="_blank" rel="noopener"><span><?= e(ay('kilit_baslik')) ?><small><?= e(ay('kilit_metin')) ?></small></span><b aria-hidden="true">••.•••</b><strong>Fiyatı öğren<?= icon('ok') ?></strong></a>
</div></section>

<?php $ue = array_filter(ay_kalem('urun_endeks'), fn($k) => isset($b['avg'][$k]['e'])); $yan = $gN || $ue; if ($gF || $yan): $kapali = count($b['regions']) - count($acik); ?>
<section class="kap veri-ic<?= $gF && $yan ? '' : ' tek' ?>">
<?php if ($gF): ?>
  <div class="ter-tablo" id="bolgeler"><div class="masa-bas"><div><h2><?= e(ay('bolge_baslik')) ?></h2><p>Ø12–Ø32 endeksi. <?= count($acik) ?> bölgede satış açık<?= $b['date'] ? ', son veri ' . tarih($b['date']) : '' ?>.</p></div><?php if ($kapali): ?><div class="cip" role="group" aria-label="Satış durumu" id="satis-suz"><button type="button" data-suz="" aria-pressed="true">Tüm bölgeler</button><button type="button" data-suz="1" aria-pressed="false">Satışa açık</button><button type="button" data-suz="0" aria-pressed="false">Satışa kapalı</button></div><?php endif ?></div>
    <div class="tablo-kap"><table class="fiyat sirali"><thead><tr><th scope="col">Bölge</th><th scope="col" class="s">Endeks</th><th scope="col" class="s mg-yok">Günlük</th><th scope="col" class="s">30 gün</th><th scope="col" class="mg-yok">Eğilim</th><th scope="col" class="s trend">Seyir</th><th scope="col" class="mg-yok">Satış</th><th scope="col"><span class="gizli">Ton fiyatı</span></th></tr></thead><tbody>
<?php foreach ($b['regions'] as $r): $a = $r['p']['d12'] ?? null; $x = degisim30($a); ?>
<tr data-satis="<?= $r['sale'] ? 1 : 0 ?>"><th scope="row"><a href="<?= url('demir-fiyatlari/' . $r['slug']) ?>"><?= e($r['name']) ?></a></th><?php if ($a): ?><td class="s" data-v="<?= $a['e'] ?>"><b><?= tl($a['e'], 2) ?></b></td><td class="s mg-yok" data-v="<?= $a['p'] ?>"><?php require __DIR__ . '/_yon.php' ?></td><td class="s" data-v="<?= $x ?>"><i class="yon <?= yon_sinif($x) ?>"><?= yuzde($x ?? 0) ?></i></td><td class="mg-yok"><?= egilim($x) ?></td><td class="s trend"><svg class="kiv" data-s="<?= e(implode(',', $a['s'])) ?>" viewBox="0 0 90 26" aria-hidden="true"></svg></td><?php else: ?><td class="sor" colspan="2">Doğrudan depodan fiyat</td><td class="mg-yok"></td><td class="mg-yok"></td><td class="trend"></td><?php endif ?><td class="mg-yok"><span class="rozet <?= $r['sale'] ? 'art' : 'sabit' ?>"><?= $r['sale'] ? 'Açık' : 'Kapalı' ?></span></td><td class="s"><?= $r['sale'] ? kilit($r['name'], 'tablo') : '<span class="kapali">Satışa kapalı</span>' ?></td></tr>
<?php endforeach ?></tbody></table></div></div>
<?php endif; if ($yan): ?>
  <aside><?php if ($gN): $nb = nabiz($b); $duz = [1 => ['Zayıf', 30], 2 => ['Normal', 58], 3 => ['Güçlü', 88]]; ?><section><h2><?= e(ay('nabiz_baslik')) ?></h2>
      <p class="nabiz-genel"><b>Genel görünüm</b><span class="rozet <?= $nb['yon'] ?>"><?= e($nb['genel']) ?></span></p>
      <ul class="nabiz"><?php foreach ($nb['satir'] as [$ad, $x, $et]): $g = min(50, max(2, abs($x) * 8)); ?><li><span><?= e($ad) ?></span><b><?= e($et) ?>, <?= yuzde($x, 1) ?></b><i><u class="<?= yon_sinif($x) ?>" style="width:<?= round($g, 1) ?>%;<?= $x < 0 ? 'right' : 'left' ?>:50%"></u></i></li><?php endforeach;
      foreach (['n_talep' => 'Yurt içi talep', 'n_tedarik' => 'Tedarik yoğunluğu'] as $k => $ad): if (!isset($duz[(int) ay($k)])) continue; [$et, $g] = $duz[(int) ay($k)]; ?><li class="dolu"><span><?= $ad ?></span><b><?= $et ?></b><i><u style="width:<?= $g ?>%;left:0"></u></i></li><?php endforeach ?></ul>
      <p class="nabiz-not"><?= e(trim($nb['yayilim'] . ' ' . ay('nabiz_not'))) ?></p></section>
<?php endif; if ($ue): $ev = array_map(fn($k) => $b['avg'][$k]['e'], $ue); $sp = max(5, max(array_map(fn($x) => abs($x - 100), $ev))); ?><section><h2><?= e(ay('urun_endeks_b')) ?></h2><p class="kucuk"><?= $baz ?> = 100</p>
      <ul class="u-endeks"><?php foreach ($ue as $k): $x = $b['avg'][$k]['e'] - 100; ?><li><span><?= e($b['items'][$k]['name']) ?></span><b><?= tl($x + 100, 2) ?></b><i><u class="<?= yon_sinif($x) ?>" style="width:<?= round(max(.6, abs($x) / $sp * 50), 1) ?>%;<?= $x < 0 ? 'right' : 'left' ?>:50%"></u></i></li><?php endforeach ?></ul></section><?php endif ?></aside>
<?php endif ?></section>
<?php endif; if (setting('b_arac') === '1' && baglar('arac')): ?><div class="kap ter-arac"><?php require __DIR__ . '/_araclar.php' ?></div><?php endif ?>
<p class="kap kucuk veri-not"><?= e(setting('fiyat_notu')) ?> <a href="<?= url('sayfa/yasal-uyari') ?>">Yasal uyarı</a></p>
