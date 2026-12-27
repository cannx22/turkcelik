<?php /* Bölge fiyat tablosu. $cols: kalem anahtarları */
$cols = array_values(array_filter($cols, fn($k) => isset($b['items'][$k]))); ?>
<div class="tablo-kap"><table class="fiyat sirali">
<thead><tr><th scope="col">Bölge</th><?php foreach ($cols as $k): ?><th scope="col" class="s"><?= e($b['items'][$k]['short']) ?></th><?php endforeach ?><th scope="col" class="s trend">30 gün</th><th scope="col"><span class="gizli">İşlem</span></th></tr></thead>
<tbody data-taze="t-<?= e($cols[0] ?? '') ?>">
<?php foreach ($b['regions'] as $r): if (!array_intersect($cols, array_keys($r['p'])) && !in_array('d12', $cols, true)) continue; ?>
<tr data-bolge="<?= e($r['slug']) ?>"><th scope="row"><a href="<?= url('demir-fiyatlari/' . $r['slug']) ?>"><?= e($r['name']) ?></a><?php if ($r['note']): ?><small><?= e($r['note']) ?></small><?php endif ?></th>
<?php if (!$r['p']): ?><td class="sor" colspan="<?= count($cols) ?>"><?= $b['open'] ? 'Güncel fiyat satış ekibinde' : 'Doğrudan depodan fiyat' ?></td><td class="trend"></td>
<?php else: foreach ($cols as $k): $a = $r['p'][$k] ?? null; ?><td class="s" data-v="<?= e($a['v'] ?? $a['e'] ?? '') ?>"><?php if ($a): ?><b<?= $a['v'] === null ? '' : ' data-tl="' . e($a['v']) . '"' ?>><?= $a['v'] === null ? tl($a['e'] ?? 0, 2) : tl($a['v']) ?></b><?php require __DIR__ . '/_yon.php'; else: ?><span class="yok">–</span><?php endif ?></td><?php endforeach ?>
<td class="s trend"><?php $f = array_intersect($cols, array_keys($r['p'])); if ($f): $sp = $r['p'][reset($f)]['s']; ?><svg class="kiv" data-s="<?= e(implode(',', $sp)) ?>" viewBox="0 0 90 26" aria-hidden="true"></svg><?php endif ?></td><?php endif ?>
<td class="s"><?php if ($r['sale'] && !$b['open']): echo kilit($r['name'], 'tablo'); elseif ($r['sale']): ?><a class="satir-wa" href="<?= e(wa("Merhaba, {$r['name']} için güncel demir fiyatı almak istiyorum.", 'tablo')) ?>" target="_blank" rel="noopener"><?= icon('wa') ?>Fiyat sor<span class="gizli">: <?= e($r['name']) ?></span></a><?php else: ?><span class="kapali">Satışa kapalı</span><?php endif ?></td></tr>
<?php endforeach ?></tbody></table></div>
