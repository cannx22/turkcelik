<?php
/* Fiyat motoru: kaynak verisi (raw) + kalem kuralı (çarpan, ek) + bölge farkı + elle girilen fiyat (manual) */
const KAYNAK = 'https://www.demirfiyatlari.com/includes/islem.php';
const KAYNAK_BOLGE = [1 => 'Ankara', 2 => 'İstanbul', 3 => 'Karabük', 4 => 'Gebze', 5 => 'İskenderun', 6 => 'İzmir', 7 => 'Sivas', 8 => 'Biga', 9 => 'Samsun', 10 => 'Kırıkkale', 11 => 'Tekirdağ', 12 => 'Adana', 13 => 'Bilecik'];
/* Müşterinin verdiği cetvel: 12 metrelik bir çubuğun teorik ağırlığı (kg). Tüm hesaplar bundan türer. */
const CUBUK = [8 => 4.74, 10 => 7.40, 12 => 10.66, 14 => 14.52, 16 => 18.96, 18 => 24.00, 20 => 29.64, 22 => 35.76, 24 => 42.60, 26 => 50.04, 28 => 57.96, 30 => 66.60, 32 => 75.72];
define('KG_M', array_map(fn($k) => $k / 12, CUBUK));

function items(bool $all = false): array {
    static $c = [];
    return $c[(int) $all] ??= array_column(rows('SELECT * FROM items' . ($all ? '' : ' WHERE visible=1') . ' ORDER BY sort,id'), null, 'key');
}
function prices_public(): bool { return setting('fiyat_goster', '1') === '1'; }

/* Bir bölge/kalem için tarih => fiyat serisi. $region null ise Türkiye ortalaması. */
function series(?array $region, array $it, string $from = '0000'): array {
    $out = [];
    $src = $region === null ? 0 : ($region['mode'] === 'oto' ? (int) $region['source_id'] : -1);
    $diff = $region && $it['unit'] === 'TL' ? (float) $region['diff'] : 0.0;
    if ($src >= 0)
        foreach (rows('SELECT date,value FROM raw WHERE item_id=? AND source=? AND date>=? ORDER BY date', [$it['id'], $src, $from]) as $r)
            $out[$r['date']] = round($r['value'] * $it['mult'] + $it['plus'] + $diff, $it['grp'] === 'doviz' ? 4 : 2);
    if ($region) {
        foreach (rows('SELECT date,value FROM manual WHERE region_id=? AND item_id=? AND date>=?', [$region['id'], $it['id'], $from]) as $r) $out[$r['date']] = (float) $r['value'];
        ksort($out);
    }
    return $out;
}
function last_two(array $s): ?array {
    if (!$s) return null;
    $k = array_keys($s); $n = count($k); $v = $s[$k[$n - 1]]; $p = $n > 1 ? $s[$k[$n - 2]] : null;
    return ['v' => $v, 'd' => $k[$n - 1], 'p' => $p ? round(($v - $p) / $p * 100, 2) : 0.0, 's' => array_values(array_slice($s, -30))];
}
/* Tüm piyasa panosu. Fiyatlar gizliyse yalnızca yüzde ve baz günü 100 olan endeks döner. */
function board(bool $admin = false): array {
    static $c = [];
    if (isset($c[(int) $admin])) return $c[(int) $admin];
    $from = date('Y-m-d', strtotime('-60 days'));
    $mask = !$admin && !prices_public();
    $fix = function (?array $l, array $it, ?array $r = null) use ($mask) {
        if ($l && $mask && $it['grp'] !== 'doviz') { $b = baz_deger($r, $it) ?: ($l['s'][0] ?: 1); $l['s'] = array_map(fn($x) => round($x / $b * 100, 2), $l['s']); $l['v'] = null; $l['e'] = end($l['s']); }
        elseif ($l && $it['grp'] !== 'doviz' && ($b = baz_deger($r, $it))) $l['e'] = round($l['v'] / $b * 100, 2);
        return $l;
    };
    $b = ['regions' => [], 'avg' => [], 'items' => []];
    foreach (items($admin) as $k => $it) {
        $b['items'][$k] = ['name' => $it['name'], 'short' => $it['short'], 'grp' => $it['grp'], 'unit' => $it['unit'], 'kdv' => $it['kdv']];
        if ($l = $fix(last_two(series(null, $it, $from)), $it)) $b['avg'][$k] = $l;
    }
    foreach (rows('SELECT * FROM regions' . ($admin ? '' : ' WHERE visible=1') . ' ORDER BY sort,name') as $r) {
        $o = ['id' => $r['id'], 'name' => $r['name'], 'slug' => $r['slug'], 'sale' => (int) $r['sale'], 'note' => $r['note'], 'xy' => harita_xy($r), 'p' => []];
        foreach (items($admin) as $k => $it) {
            if (!in_array($it['grp'], ['cubuk', 'kangal', 'hasir'], true)) continue;
            /* Elle yönetilen bölgede son girilen fiyat, yenisi girilene kadar geçerlidir. */
            $s = series($r, $it, $r['mode'] === 'oto' ? $from : '0000');
            if ($l = $fix(last_two($s), $it, $r)) $o['p'][$k] = $l;
        }
        $b['regions'][] = $o;
    }
    $b['date'] = val('SELECT MAX(date) FROM raw WHERE item_id IN (SELECT id FROM items WHERE grp=\'cubuk\')');
    $b['open'] = !$mask;
    return $c[(int) $admin] = $b;
}

/* ---- Kaynaktan veri çekme ---- */
function http_multi(array $reqs, bool $tekrar = true): array {
    $out = [];
    foreach (array_chunk($reqs, 4, true) as $chunk) {
        $mh = curl_multi_init(); $hs = [];
        foreach ($chunk as $k => $r) {
            $h = curl_init($r['url']);
            curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; FiyatTerminali/1.0)']);
            if (isset($r['post'])) curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($r['post']));
            curl_multi_add_handle($mh, $h); $hs[$k] = $h;
        }
        do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1); } while ($run && $st === CURLM_OK);
        foreach ($hs as $k => $h) { $out[$k] = curl_getinfo($h, CURLINFO_HTTP_CODE) === 200 ? (string) curl_multi_getcontent($h) : null; curl_multi_remove_handle($mh, $h); }
        curl_multi_close($mh);
    }
    /* Yanıt vermeyen adresleri bir kez daha dene */
    if ($tekrar && ($bos = array_filter($out, fn($x) => $x === null)) && count($bos) <= 8) $out = array_replace($out, http_multi(array_intersect_key($reqs, $bos), false));
    return $out;
}
function save_raw(int $src, int $item, string $date, float $v): void {
    q('INSERT INTO raw(source,item_id,date,value) VALUES(?,?,?,?) ON CONFLICT(item_id,source,date) DO UPDATE SET value=excluded.value', [$src, $item, $date, $v]);
}
/* Kaynaktan [$from, bugün] aralığını okur. Dönen: ['n'=>kayıt, 'warn'=>[...]] */
function fetch_prices(string $from): array {
    $items = array_filter(items(true), fn($i) => $i['src_mt']);
    $reqs = [];
    foreach ($items as $i) $reqs[$i['src_mt'] . '|' . $i['src_tur']] = ['url' => KAYNAK, 'post' => ['iop' => 'liste', 'dt1' => date('d.m.Y', strtotime($from)), 'dt2' => date('d.m.Y'), 'ma' => $i['src_mt'], 'tr' => $i['src_tur']]];
    $res = http_multi($reqs);
    $n = 0; $warn = []; $limit = (float) setting('sapma_siniri', '25'); $today = date('Y-m-d');
    db()->beginTransaction();
    try {
        foreach ($items as $it) {
            $key = $it['src_mt'] . '|' . $it['src_tur'];
            $j = json_decode(trim($res[$key] ?? ''), true);
            if (!is_array($j['veri'] ?? null) || !$j['veri']) { $warn[$key] = $it['name'] . ': kaynaktan yanıt alınamadı'; continue; }
            foreach ($j['veri'] as $src => $list) {
                $prev = val('SELECT value FROM raw WHERE item_id=? AND source=? AND date<? ORDER BY date DESC LIMIT 1', [$it['id'], (int) $src, $from]);
                foreach ($list as $p) {
                    $v = num((string) ($p['fiyatlar'][$it['src_col']] ?? '')); $d = date('Y-m-d', intdiv((int) ($p['x'] ?? 0), 1000));
                    if (!$v || $v <= 0 || $d < '2014-01-01' || $d > $today) continue;
                    if ($prev && abs($v - $prev) / $prev * 100 > $limit) { $warn[] = "{$it['name']} / " . (KAYNAK_BOLGE[$src] ?? 'genel') . " $d: " . tl($v) . ' değeri önceki ' . tl($prev) . " fiyatından %$limit üzeri saptı, alınmadı"; continue; }
                    save_raw((int) $src, (int) $it['id'], $d, $v); $prev = $v; $n++;
                }
            }
        }
        /* Türkiye ortalaması: bölgelerin eşit ağırlıklı ortalaması. O gün verisi gelmeyen bölge, en çok 7 gün önceki son fiyatıyla sayılır;
           böylece ortalama yalnızca eksik veri yüzünden oynamaz. */
        q("INSERT INTO raw(source,item_id,date,value)
           SELECT 0, item_id, date, AVG(v) FROM (SELECT g.item_id, g.date, (SELECT r.value FROM raw r WHERE r.item_id=g.item_id AND r.source=s.source AND r.date<=g.date AND r.date>=date(g.date,'-7 days') ORDER BY r.date DESC LIMIT 1) v
             FROM (SELECT DISTINCT item_id,date FROM raw WHERE source>0 AND date>=?) g JOIN (SELECT DISTINCT item_id,source FROM raw WHERE source>0) s ON s.item_id=g.item_id) WHERE v IS NOT NULL GROUP BY item_id,date
           ON CONFLICT(item_id,source,date) DO UPDATE SET value=excluded.value", [$from]);
        db()->commit();
    } catch (Throwable $t) { db()->rollBack(); throw $t; }
    return ['n' => $n, 'warn' => array_values($warn)];
}
function fetch_fx(int $days = 0): int {
    $reqs = ['b' => ['url' => 'https://www.tcmb.gov.tr/kurlar/today.xml']];
    for ($i = 1; $i <= $days; $i++) { $t = strtotime("-$i days"); if (date('N', $t) < 6) $reqs[$i] = ['url' => 'https://www.tcmb.gov.tr/kurlar/' . date('Ym', $t) . '/' . date('dmY', $t) . '.xml']; }
    $n = 0; $it = items(true);
    foreach (http_multi($reqs) as $xml) {
        $x = $xml ? @simplexml_load_string($xml) : false;
        if (!$x || !preg_match('/^(\d\d)\.(\d\d)\.(\d{4})$/', (string) $x['Tarih'], $m)) continue;
        foreach ($x->Currency as $c) foreach (['USD' => 'usd', 'EUR' => 'eur'] as $code => $k)
            if ((string) $c['CurrencyCode'] === $code && ($v = (float) $c->ForexSelling) > 0 && isset($it[$k])) { save_raw(0, (int) $it[$k]['id'], "$m[3]-$m[2]-$m[1]", $v); $n++; }
    }
    return $n;
}
/* Uzun dönem Türkiye ortalaması (2014'ten bugüne) */
function import_long_history(): int {
    $r = http_multi(['a' => ['url' => KAYNAK, 'post' => ['iop' => 'cvh', 'adi' => 'Avg', 'mt_id' => 1]]])['a'];
    $j = json_decode(trim((string) $r), true); $n = 0;
    if (!is_array($j)) return 0;
    $items = array_filter(items(true), fn($i) => $i['src_mt'] == 1);
    db()->beginTransaction();
    foreach ($j as $p) foreach ($items as $it) if ($v = num((string) ($p['fiyatlar'][$it['src_col']] ?? ''))) { save_raw(0, (int) $it['id'], date('Y-m-d', intdiv((int) $p['x'], 1000)), $v); $n++; }
    db()->commit();
    return $n;
}
function refresh(bool $force = false): array {
    $lock = fopen(ROOT . '/data/cekim.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return ['ok' => false, 'msg' => 'Şu anda başka bir güncelleme çalışıyor.'];
    try {
        /* Kilit alındıktan sonra tekrar bak: başka bir ziyaret az önce güncellemiş olabilir. */
        $last = (int) val("SELECT v FROM settings WHERE k='son_deneme'");
        if (!$force && (setting('oto_cekim', '1') !== '1' || time() - $last < max(15, (int) setting('cekim_araligi', '60')) * 60)) return ['ok' => true, 'skip' => true, 'msg' => 'Veri güncel.'];
        set_setting('son_deneme', (string) time());
        $last_date = val('SELECT MAX(date) FROM raw WHERE source>0') ?: date('Y-m-d', strtotime('-30 days'));
        $r = fetch_prices(date('Y-m-d', min(strtotime($last_date . ' -3 days'), strtotime('-7 days'))));
        $fx = fetch_fx();
        foreach ($r['warn'] as $w) logla($w, 'uyarı');
        if (!$fx) logla('TCMB döviz kuru alınamadı', 'uyarı');
        if ($r['n']) set_setting('son_guncelleme', date('Y-m-d H:i:s'));
        $msg = $r['n'] ? "Fiyatlar güncellendi: {$r['n']} kayıt" . ($fx ? ', döviz kurları tamam' : '') . ($r['warn'] ? ', ' . count($r['warn']) . ' uyarı' : '') . '.' : 'Kaynaktan fiyat alınamadı; son geçerli fiyatlar yayında kalıyor.';
        logla($msg, $r['n'] ? 'bilgi' : 'hata');
        return ['ok' => $r['n'] > 0, 'msg' => $msg];
    } catch (Throwable $t) {
        logla('Güncelleme hatası: ' . $t->getMessage(), 'hata');
        return ['ok' => false, 'msg' => 'Güncelleme sırasında hata oluştu. Ayrıntı işlem kayıtlarında.'];
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}
