<?php $rs = rows("SELECT * FROM reps WHERE visible=1 AND whatsapp<>'' ORDER BY is_default DESC,sort,id"); if ($rs): ?>
<section class="cta" style="--g:url('<?= e(img(setting('hero_gorsel'))) ?>')"><div class="kap"><h2><?= e(setting('cta_baslik')) ?></h2><p><?= e(setting('cta_metin')) ?></p>
<a class="cta-tel" href="<?= e(tel(setting('telefon'))) ?>"><?= e(setting('telefon')) ?></a>
<p class="dgm-grup"><?php foreach ($rs as $r): ?><a class="dgm wa" href="<?= e(wa('', 'satis', $r['id'])) ?>" target="_blank" rel="noopener"><?= icon('wa') ?><?= count($rs) > 1 ? e($r['name']) : 'WhatsApp’tan yazın' ?></a><?php endforeach ?><a class="dgm cizgi" href="<?= url('teklif-iste') ?>">Teklif iste</a></p></div></section>
<?php endif ?>
