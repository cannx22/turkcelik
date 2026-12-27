<?php
/* Tek giriş noktası. Localde: php -S localhost:8080 index.php */
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (PHP_SAPI === 'cli-server' && preg_match('#^/(assets|uploads)/[^.][^:]*$#', $path) && !str_contains($path, '..') && !preg_match('/\.(php\d?|phtml|phar)$/i', $path) && is_file(__DIR__ . $path)) return false;
require __DIR__ . '/app/boot.php';
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN'); header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-src https://www.google.com https://maps.google.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self' https://wa.me");

if (base() !== '' && str_starts_with($path, base())) $path = substr($path, strlen(base()));
$path = '/' . trim($path, '/'); $seg = explode('/', trim($path, '/')); $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
function not_found(): never { http_response_code(404); view('404', ['title' => 'Sayfa bulunamadı']); exit; }

if ($seg[0] === 'yonetim') { require __DIR__ . '/app/admin/index.php'; exit; }

/* Eski sitedeki adresler */
$eski = ['/index' => '/', '/index.php' => '/', '/kurumsal' => '/hakkimizda', '/referanslar' => '/cozum-ortaklari', '/projelerimiz' => '/galeri', '/basindabiz' => '/bulten', '/kvkk' => '/sayfa/kvkk', '/fotogaleri' => '/galeri', '/teklifiste' => '/teklif-iste', '/fiyatlar' => '/terminal'];
if (isset($eski[$path])) redirect($eski[$path], 301);

switch (true) {
    case $path === '/':
        view('home', ['title' => setting('seo_baslik'), 'nav' => '', 'betik' => 'js/istif.js']); break;
    case $path === '/terminal':
        view('terminal', ['title' => prices_public() ? 'Demir fiyat terminali' : 'Türkçelik Terminal', 'desc' => prices_public() ? 'Bölgelere göre güncel inşaat demiri fiyatları, fiyat geçmişi, hammadde ve döviz.' : 'Türkiye inşaat demiri endeksi, bölgesel piyasa hareketleri, hammadde ve döviz.', 'nav' => 'fiyat']); break;
    case $path === '/tcd':
        view('tcd', ['title' => ay('endeks_ad'), 'desc' => 'Türkiye inşaat demiri piyasasını ulusal ölçekte ölçen Türkçelik Demir Endeksi: güncel değer, geçmiş ve hesaplama yöntemi.', 'nav' => 'fiyat', 't' => tcd()]); break;
    case $path === '/ekran':
        header('X-Robots-Tag: noindex'); view('ekran', ['t' => tcd(), 'b' => board()], ''); break;
    case $path === '/hesaplama':
        view('hesaplama', ['title' => 'Demir ağırlık, tonaj, KDV ve tevkifat hesaplama', 'desc' => 'Ø8–Ø32 çubuk adedinden toplam kilogram; adet, metre ve tonaj dönüşümü; KDV ve tevkifat hesabı; çelik hasır ağırlığı.', 'nav' => 'fiyat']); break;
    case $path === '/rehber':
        view('rehber', ['title' => 'Demir ağırlık cetveli ve rehber', 'desc' => '12 metrelik nervürlü inşaat demiri teorik ağırlık cetveli, Ø8–Ø32, ve sık sorulan sorular.', 'nav' => 'fiyat']); break;
    case $path === '/urunler':
        view('urunler', ['title' => 'Ürünler', 'nav' => 'urunler']); break;
    case $seg[0] === 'urunler' && count($seg) === 2:
        $u = row('SELECT * FROM products WHERE slug=? AND visible=1', [$seg[1]]) ?? not_found();
        view('urun', ['title' => $u['name'], 'desc' => $u['summary'], 'ogimg' => $u['image'], 'u' => $u, 'nav' => 'urunler']); break;
    case $path === '/hakkimizda':
        view('hakkimizda', ['title' => 'Hakkımızda', 'desc' => setting('hak_ozet'), 'nav' => 'kurumsal']); break;
    case $path === '/perspektif':
        view('perspektif', ['title' => 'Perspektif', 'desc' => setting('per_metin'), 'nav' => 'kurumsal']); break;
    case $path === '/sirket-bilgileri':
        view('sirket', ['title' => 'Şirket Bilgileri', 'desc' => setting('unvan') . ' ticari unvan, sermaye, vergi ve iletişim bilgileri.', 'nav' => 'kurumsal']); break;
    case $path === '/banka-hesaplari':
        view('banka', ['title' => 'Banka Hesapları', 'desc' => setting('unvan') . ' banka hesap ve IBAN bilgileri.', 'nav' => 'kurumsal']); break;
    case $path === '/insan-kaynaklari':
        view('kariyer', ['title' => 'İnsan Kaynakları', 'desc' => setting('kariyer_metin'), 'nav' => 'kurumsal']); break;
    case $path === '/cozum-ortaklari':
        view('ortaklar', ['title' => 'Çözüm Ortaklarımız', 'desc' => setting('ortak_metin'), 'nav' => 'cozum-ortaklari']); break;
    case $seg[0] === 'demir-fiyatlari' && count($seg) === 2:
        $r = row('SELECT * FROM regions WHERE slug=? AND visible=1', [$seg[1]]) ?? not_found();
        view('bolge', ['title' => $r['name'] . (prices_public() ? ' demir fiyatları' : ' demir piyasası'), 'desc' => $r['name'] . (prices_public() ? ' güncel inşaat demiri fiyatları: Ø8, Ø10, Ø12–Ø32, kangal ve çelik hasır. Günlük değişim ve fiyat geçmişi.' : ' inşaat demiri endeksi: Ø8, Ø10, Ø12–Ø32, kangal ve çelik hasır. Günlük değişim, geçmiş ve fiyat teklifi.'), 'nav' => 'fiyat', 'r' => $r]); break;
    case $path === '/galeri':
        view('galeri', ['title' => 'Galeri', 'nav' => 'kurumsal']); break;
    case $path === '/bulten':
        view('bulten', ['title' => 'Piyasa bülteni', 'nav' => 'bulten']); break;
    case $seg[0] === 'bulten' && count($seg) === 2:
        $y = row('SELECT * FROM posts WHERE slug=? AND visible=1 AND date<=?', [$seg[1], date('Y-m-d')]) ?? not_found();
        view('yazi', ['title' => $y['title'], 'desc' => $y['summary'], 'ogimg' => $y['image'], 'y' => $y, 'nav' => 'bulten']); break;
    case $path === '/iletisim' || $path === '/teklif-iste':
        require __DIR__ . '/app/form.php'; break;
    case $seg[0] === 'sayfa' && count($seg) === 2:
        $s = row('SELECT * FROM pages WHERE slug=? AND visible=1', [$seg[1]]) ?? not_found();
        view('sayfa', ['title' => $s['title'], 's' => $s, 'nav' => '']); break;

    case $path === '/wa':
        /* WhatsApp'a yönlendirir ve hangi düğmeden gelindiğini sayar */
        $r = (int) get('r') ? row("SELECT * FROM reps WHERE id=? AND visible=1 AND whatsapp<>''", [(int) get('r')]) : null;
        $r ??= default_rep();
        if (!$r) redirect('/iletisim');
        insert('wa_clicks', ['at' => date('Y-m-d H:i:s'), 'rep_id' => $r['id'], 'src' => preg_replace('/[^a-z0-9\-]/', '', get('s', 30))]);
        header('X-Robots-Tag: noindex');
        redirect('https://wa.me/' . phone_intl($r['whatsapp']) . '?text=' . rawurlencode(get('m', 1500) ?: setting('wa_mesaj')));
    case $path === '/api/ziyaret' && $isPost:
        if (setting('sayac_goster') !== '1') json_out(['toplam' => null]);
        ziyaret_say(); json_out(['toplam' => sayac()]);
    case $path === '/api/pano':
        json_out(board());
    case $path === '/api/gecmis':
        $it = items()[get('kalem')] ?? null; $bolge = get('bolge');
        $r = $bolge && $bolge !== 'ortalama' ? row('SELECT * FROM regions WHERE slug=? AND visible=1', [$bolge]) : null;
        if (!$it || ($bolge && $bolge !== 'ortalama' && !$r)) json_out(['hata' => 'Kayıt yok'], 404);
        $gun = max(1, min(6000, (int) get('gun') ?: 90));
        $s = series($r, $it, date('Y-m-d', strtotime("-$gun days"))); $endeks = (!prices_public() || get('endeks') === '1') && $it['grp'] !== 'doviz';
        if ($endeks && $s) { $b = baz_deger($r, $it) ?: reset($s); $s = array_map(fn($v) => round($v / $b * 100, 2), $s); }
        json_out(['endeks' => $endeks, 'birim' => $endeks ? 'puan' : $it['unit'], 'd' => array_keys($s), 'v' => array_values($s)]);
    case $path === '/api/yenile' && $isPost:
        /* Yerel PHP sunucusu tek iş parçacıklıdır; çekimi ayrı süreçte yap ki site beklemesin */
        if (PHP_SAPI === 'cli-server' && PHP_OS_FAMILY === 'Windows') {
            $bekle = time() - (int) setting('son_deneme') < max(15, (int) setting('cekim_araligi', '60')) * 60;
            if (!$bekle && setting('oto_cekim', '1') === '1') pclose(popen('start "" /B "' . PHP_BINARY . '" "' . __DIR__ . '\\cron.php" >NUL 2>&1', 'r'));
            json_out(['yeni' => false]);
        }
        $son = setting('son_guncelleme'); refresh();
        json_out(['yeni' => (string) val("SELECT v FROM settings WHERE k='son_guncelleme'") !== $son]);
    case $path === '/robots.txt':
        header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: " . url('/yonetim') . "\nDisallow: " . url('/wa') . "\nSitemap: " . origin() . url('/sitemap.xml') . "\n"; break;
    case $path === '/sitemap.xml':
        header('Content-Type: application/xml; charset=utf-8');
        $u = ['/', '/terminal', '/tcd', '/hesaplama', '/rehber', '/urunler', '/hakkimizda', '/perspektif', '/sirket-bilgileri', '/banka-hesaplari', '/insan-kaynaklari', '/cozum-ortaklari', '/galeri', '/teklif-iste', '/iletisim'];
        foreach (rows('SELECT slug FROM regions WHERE visible=1') as $r) $u[] = '/demir-fiyatlari/' . $r['slug'];
        foreach (rows('SELECT slug FROM products WHERE visible=1') as $r) $u[] = '/urunler/' . $r['slug'];
        foreach (rows('SELECT slug FROM posts WHERE visible=1 AND date<=?', [date('Y-m-d')]) as $r) $u[] = '/bulten/' . $r['slug'];
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($u as $x) echo '<url><loc>' . e(origin() . url($x)) . '</loc></url>';
        echo '</urlset>'; break;
    default: not_found();
}
