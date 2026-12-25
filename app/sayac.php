<?php
/* Ziyaret sayacı: taban değer (ayar) + gerçek ziyaretler. Aynı ziyaretçi günde bir kez sayılır. */
function gercek_ziyaret(): int { return (int) val('SELECT COALESCE(SUM(n),0) FROM visit_days'); }
function sayac(): int { return (int) (float) setting('sayac_taban', '0') + gercek_ziyaret(); }
function ziyaret_say(): void {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|curl|wget|python|monitor/i', $ua)) return;
    $gun = date('Y-m-d'); $who = substr(hash('sha256', $gun . ($_SERVER['REMOTE_ADDR'] ?? '') . $ua . setting('tuz')), 0, 24);
    /* Sınır yalnızca yeni ziyaretçiye işler; sayfa açılışları aynı ağdaki diğer ziyaretçilerin hakkını tüketmez */
    if (val('SELECT 1 FROM visits WHERE day=? AND who=?', [$gun, $who]) || throttled('yeni_ziyaret', 40, 86400)) return;
    if (q('INSERT OR IGNORE INTO visits(day,who) VALUES(?,?)', [$gun, $who])->rowCount()) {
        q('INSERT INTO visit_days(day,n) VALUES(?,1) ON CONFLICT(day) DO UPDATE SET n=n+1', [$gun]);
        q('DELETE FROM visits WHERE day<?', [date('Y-m-d', strtotime('-1 day'))]);
    }
}
