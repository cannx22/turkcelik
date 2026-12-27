<?php
/* Türkçelik endeksi: baz günündeki fiyat 100 kabul edilir. Ziyaretçiye tutar değil bu değer gider. */
function endeks_baz(): string { $d = ay('endeks_baz'); return preg_match('/^\d{4}-\d\d-\d\d$/', $d) ? $d : VARSAYILAN['endeks_baz']; }
/* Serinin baz günündeki (o gün kayıt yoksa sonraki ilk) fiyatı. Yalnızca sunucuda kalır. */
function baz_deger(?array $region, array $it): ?float {
    static $c = []; $a = ($region['id'] ?? 0) . '|' . $it['id'];
    if (array_key_exists($a, $c)) return $c[$a];
    $d = endeks_baz(); $bul = function (string $kosul, array $p) use ($region, $it) {
        $src = $region === null ? 0 : ($region['mode'] === 'oto' ? (int) $region['source_id'] : -1); $en = null;
        if ($src >= 0 && ($r = row("SELECT date,value FROM raw WHERE item_id=? AND source=? $kosul", [$it['id'], $src, ...$p]))) $en = [$r['date'], $r['value'] * $it['mult'] + $it['plus'] + ($region && $it['unit'] === 'TL' ? (float) $region['diff'] : 0)];
        if ($region && ($r = row("SELECT date,value FROM manual WHERE item_id=? AND region_id=? $kosul", [$it['id'], $region['id'], ...$p])) && (!$en || $r['date'] <= $en[0])) $en = [$r['date'], (float) $r['value']];
        return $en[1] ?? null;
    };
    $v = $bul('AND date>=? ORDER BY date LIMIT 1', [$d]) ?? $bul('ORDER BY date DESC LIMIT 1', []);
    return $c[$a] = $v > 0 ? $v : null;
}
/* Son 30 işlem günündeki yüzde değişim */
function degisim30(?array $a): ?float { $s = $a['s'] ?? []; return count($s) > 1 && $s[0] ? round((end($s) / $s[0] - 1) * 100, 2) : null; }
function yuzde(float $x, int $o = 2): string { $r = round($x, $o); return ($r > 0 ? '+' : ($r < 0 ? '−' : '')) . '%' . tl(abs($r), $o); }
function yon_sinif(?float $x): string { return $x === null || abs($x) < .005 ? 'sabit' : ($x > 0 ? 'art' : 'dus'); }
function egilim(?float $x): string { return $x === null ? '–' : ($x >= 3 ? 'Yükseliş' : ($x >= .5 ? 'Ilımlı yükseliş' : ($x > -.5 ? 'Yatay' : ($x > -3 ? 'Ilımlı düşüş' : 'Düşüş')))); }
/* Piyasa nabzı: hepsi yayımlanan veriden hesaplanır */
function nabiz(array $b): array {
    $o = array_filter(array_map(fn($k) => degisim30($b['avg'][$k] ?? null), ['kutuk', 'hurda_i', 'hurda_y', 'cevher']), fn($x) => $x !== null);
    $ham = $o ? array_sum($o) / count($o) : null; $d = degisim30($b['avg']['d12'] ?? null); $kur = degisim30($b['avg']['usd'] ?? null);
    $bask = fn($x) => $x >= 1 ? 'Yukarı yönlü' : ($x <= -1 ? 'Aşağı yönlü' : 'Dengeli');
    $satir = []; if ($d !== null) $satir[] = ['Demir eğilimi', $d, egilim($d)]; if ($ham !== null) $satir[] = ['Hammadde baskısı', $ham, $bask($ham)]; if ($kur !== null) $satir[] = ['Kur etkisi', $kur, $bask($kur)];
    $b30 = array_filter(array_map(fn($r) => degisim30($r['p']['d12'] ?? null), $b['regions']), fn($x) => $x !== null); $n = count($b30);
    $art = count(array_filter($b30, fn($x) => $x > .005)); $dus = count(array_filter($b30, fn($x) => $x < -.005));
    $yay = !$n ? '' : ($dus === $n ? "$n bölgenin tamamı geriledi." : ($art === $n ? "$n bölgenin tamamı yükseldi." : "$n bölgenin {$art} tanesi yükseldi, {$dus} tanesi geriledi."));
    return ['genel' => egilim($d), 'yon' => yon_sinif($d !== null && abs($d) < .5 ? 0.0 : $d), 'satir' => $satir, 'yayilim' => $yay];
}
/* Fiyatın yerini tutan kilitli düğme */
function kilit(string $bolge, string $src): string {
    return '<a class="kilit" href="' . e(wa($bolge === '' ? 'Merhaba, bugünkü demir fiyatını öğrenmek istiyorum.' : "Merhaba, $bolge için bugünkü demir fiyatını öğrenmek istiyorum.", $src)) . '" target="_blank" rel="noopener"><i aria-hidden="true">••.•••&nbsp;₺</i><span>Fiyatı öğren' . ($bolge === '' ? '' : '<span class="gizli">: ' . e($bolge) . '</span>') . '</span></a>';
}
/* Türkçelik Demir Endeksi (TCD): Ø12–Ø32 Türkiye ortalamasının baz gününe oranı. Dönem değişimleri grafikteki ile aynı kuralla hesaplanır. */
function tcd(): ?array {
    static $c = false; if ($c !== false) return $c;
    $it = items()['d12'] ?? null; $s = $it ? series(null, $it) : []; $b = $s ? baz_deger(null, $it) : null;
    if (!$b) return $c = null;
    $s = array_map(fn($v) => round($v / $b * 100, 2), $s); $k = array_keys($s); $son = end($s); $on = count($s) > 1 ? $s[$k[count($k) - 2]] : $son; $don = []; $yil = [];
    foreach (['1 hafta' => 7, '1 ay' => 30, '3 ay' => 90, '1 yıl' => 365] as $ad => $g) {
        $t = date('Y-m-d', strtotime("-$g days")); $p = array_filter($s, fn($d) => $d >= $t, ARRAY_FILTER_USE_KEY); if ($g === 365) $yil = $p;
        if ($p) $don[$ad] = round(($son / reset($p) - 1) * 100, 2);
    }
    return $c = ['v' => $son, 'd' => end($k), 'p' => round(($son / $on - 1) * 100, 2), 'don' => $don, 'yuk' => max($yil ?: [$son]), 'dus' => min($yil ?: [$son]), 'ilk' => $k[0]];
}
/* Endekse giren şehirler: son 30 günde verisi olan kaynak bölgeleri */
function tcd_sehirler(): array {
    $r = rows("SELECT DISTINCT source FROM raw WHERE source>0 AND item_id=(SELECT id FROM items WHERE key='d12') AND date>=?", [date('Y-m-d', strtotime('-30 days'))]);
    $a = array_filter(array_map(fn($x) => KAYNAK_BOLGE[(int) $x['source']] ?? null, $r)); $sira = fn($x) => strtr($x, ['Ç' => 'Cz', 'ç' => 'cz', 'I' => 'Hz', 'ı' => 'hz', 'İ' => 'I', 'Ö' => 'Oz', 'Ş' => 'Sz', 'Ü' => 'Uz', 'ğ' => 'gz', 'ö' => 'oz', 'ş' => 'sz', 'ü' => 'uz']);
    usort($a, fn($x, $y) => strcmp($sira($x), $sira($y)));
    return array_values($a);
}
function yuzde_i(?float $x, int $o = 2): string { return $x === null ? '–' : '<i class="yon ' . yon_sinif($x) . '">' . yuzde($x, $o) . '</i>'; }
