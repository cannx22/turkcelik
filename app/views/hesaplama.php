<?php $b = board(); ?>
<section class="sayfa-bas"><div class="kap"><h1>Hesaplama araçları</h1><p>Metrajdan faturaya kadar tüm hesap tek yerde. Girdiğiniz değerler tarayıcınızda kalır.</p></div></section>
<div class="kap araclar">
  <div class="sekmeler" role="tablist" aria-label="Hesaplama araçları"><?php foreach (HESAP_ARAC as $k => $t): ?><button role="tab" id="s-<?= $k ?>" aria-controls="<?= $k ?>" aria-selected="<?= $k === 'cubuk' ? 'true' : 'false' ?>"<?= $k === 'cubuk' ? '' : ' tabindex="-1"' ?>><?= $t ?></button><?php endforeach ?></div>

<?php require __DIR__ . '/_hesaplar.php' ?>
</div>
<?php require __DIR__ . '/_cta.php' ?>
