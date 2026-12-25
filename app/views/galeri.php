<?php sayfa_basi('Galeri', 'Depolarımız, kantarımız ve sevkiyat araçlarımız.', 'galeri') ?>
<div class="kap galeri"><?php foreach (rows('SELECT * FROM gallery WHERE visible=1 ORDER BY sort,id') as $g): ?><a href="<?= img($g['image']) ?>" data-buyut><img src="<?= img($g['image']) ?>" alt="<?= e($g['caption']) ?>" loading="lazy"><span><?= e($g['caption']) ?></span></a><?php endforeach ?></div>
<dialog class="buyut" aria-label="Fotoğraf"><img alt=""><p></p><button type="button" aria-label="Kapat"><?= icon('x') ?></button></dialog>
