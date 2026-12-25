<nav class="arac-kart" aria-label="Kısayollar"><?php foreach (baglar('arac') as $x) echo bag($x['url'], '<b>' . e($x['title']) . '</b><span>' . e($x['body']) . '</span>') ?></nav>
