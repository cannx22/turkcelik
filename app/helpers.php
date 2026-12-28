<?php
function base(): string {
    static $b;
    return $b ??= PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server' ? '' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
}
function url(string $p = '/'): string { return base() . '/' . ltrim($p, '/'); }
function asset(string $p): string { $f = ROOT . '/assets/' . $p; return url('assets/' . $p) . '?v=' . (is_file($f) ? filemtime($f) : 0); }
function img(?string $f): string { return $f ? url('uploads/' . rawurlencode($f)) : ''; }
function origin(): string {
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $host = preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https://' : 'http://') . $host;
}
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $p, int $code = 302): never { header('Location: ' . (str_starts_with($p, 'https://') ? $p : url($p)), true, $code); exit; }
function json_out($d, int $code = 200): never {
    http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('tcoturum');
    session_set_cookie_params(['path' => base() . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => str_starts_with(origin(), 'https')]);
    session_start();
}
function csrf(): string { start_session(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function csrf_ok(): bool { start_session(); return isset($_SESSION['csrf']) && is_string($_POST['_t'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['_t']); }
function flash(?string $m = null, string $type = 'ok') {
    start_session();
    if ($m !== null) { $_SESSION['flash'] = [$m, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function post(string $k, int $max = 5000): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function get(string $k, int $max = 300): string { $v = $_GET[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
/* Hız sınırı: IP adresi saklanmaz, yalnızca özeti tutulur. */
function throttled(string $kind, int $max, int $sec, bool $hit = true): bool {
    $who = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . setting('tuz')), 0, 24);
    q('DELETE FROM throttle WHERE at < ?', [time() - 86400]);
    $n = (int) val('SELECT COUNT(*) FROM throttle WHERE kind=? AND who=? AND at>?', [$kind, $who, time() - $sec]);
    if ($n >= $max) return true;
    if ($hit) insert('throttle', ['kind' => $kind, 'who' => $who, 'at' => time()]);
    return false;
}
function slugify(string $s): string {
    $s = strtr($s, ['ı' => 'i', 'İ' => 'i', 'ş' => 's', 'Ş' => 's', 'ğ' => 'g', 'Ğ' => 'g', 'ü' => 'u', 'Ü' => 'u', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c', 'Ø' => 'o']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'kayit';
}
function unique_slug(string $t, string $s, int $id = 0): string {
    $b = $s = slugify($s); $i = 2;
    while (val("SELECT 1 FROM $t WHERE slug=? AND id<>?", [$s, $id])) $s = $b . '-' . $i++;
    return $s;
}
/* "38.400,50", "38,400.50", "38400" -> float. $oran: çarpan gibi küçük sayılar, binlik ayracı aranmaz. */
function num(string $s, bool $oran = false): ?float {
    $s = preg_replace('/[^\d.,\-]/', '', $s);
    if ($s === '' || $s === '-') return null;
    $c = strrpos($s, ','); $d = strrpos($s, '.');
    if ($c !== false && $d !== false) $s = $c > $d ? str_replace(',', '.', str_replace('.', '', $s)) : str_replace(',', '', $s);
    elseif (!$oran && preg_match('/^-?[1-9]\d{0,2}([.,]\d{3})+$/', $s)) $s = str_replace([',', '.'], '', $s);
    else $s = str_replace(',', '.', $s);
    return is_numeric($s) ? (float) $s : null;
}
function tl($n, int $d = 0): string { return $n === null ? '–' : number_format((float) $n, $d, ',', '.'); }
const AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
function tarih(?string $d, bool $saat = false): string {
    if (!$d) return '–';
    $t = strtotime($d);
    return date('j', $t) . ' ' . AYLAR[(int) date('n', $t)] . ' ' . date('Y', $t) . ($saat ? date(' H:i', $t) : '');
}
/* Güvenli hafif biçimlendirme: ## başlık, - liste, **kalın**, boş satır = paragraf */
function md(string $s): string {
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($s)) as $b) {
        if ($b === '') continue;
        $b = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($b));
        if (preg_match('/^## (.+)$/', $b, $m)) { $out .= "<h2>$m[1]</h2>"; continue; }
        $lines = preg_split('/\R/', $b);
        if (!array_filter($lines, fn($l) => !str_starts_with($l, '- '))) $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . substr($l, 2) . '</li>', $lines)) . '</ul>';
        else $out .= '<p>' . implode('<br>', $lines) . '</p>';
    }
    return $out;
}
function phone_intl(string $p): string {
    $d = preg_replace('/\D/', '', $p);
    if (str_starts_with($d, '00')) $d = substr($d, 2);
    if (str_starts_with($d, '0')) $d = '9' . $d;
    if (strlen($d) === 10) $d = '90' . $d;
    return $d;
}
function tel(string $p): string { return 'tel:+' . phone_intl(preg_split('/[\/]|pbx/i', $p)[0]); }
function wa(string $msg, string $src, int $rep = 0): string {
    return url('wa') . '?' . http_build_query(array_filter(['s' => $src, 'r' => $rep, 'm' => $msg]));
}
function default_rep(): ?array { return row('SELECT * FROM reps WHERE visible=1 AND whatsapp<>\'\' ORDER BY is_default DESC, sort, id LIMIT 1'); }
function view(string $name, array $v = [], string $layout = 'layout'): void {
    extract($v, EXTR_SKIP);
    ob_start(); require __DIR__ . "/views/$name.php"; $content = ob_get_clean();
    if ($layout) require __DIR__ . "/views/$layout.php"; else echo $content;
}
function icon(string $n): string {
    static $i = [
        'wa' => '<path fill="currentColor" stroke="none" d="M12 2a9.9 9.9 0 0 0-8.5 15L2 22l5.2-1.4A10 10 0 1 0 12 2Zm0 18.2a8.200 8.200 0 0 1-4.200-1.150l-.3-.18-3.080.81.82-3-.2-.31A8.200 8.200 0 1 1 12 20.200Zm4.500-6.140c-.25-.12-1.460-.72-1.690-.8-.23-.08-.39-.12-.56.13-.16.24-.64.8-.78.97-.14.16-.29.18-.53.06a6.730 6.730 0 0 1-3.360-2.940c-.25-.44.25-.41.73-1.360.08-.16.04-.3-.02-.43l-.76-1.830c-.2-.48-.4-.41-.56-.42h-.47a.9.9 0 0 0-.66.31 2.760 2.760 0 0 0-.86 2.050c0 1.210.88 2.380 1 2.540.13.170 1.740 2.650 4.200 3.720 1.560.67 2.170.73 2.950.61.48-.07 1.460-.6 1.670-1.170.21-.58.21-1.070.15-1.180-.06-.1-.23-.16-.47-.28Z"/>',
        'tel' => '<path d="M5 3h4l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3 7 9 6 9-6"/>',
        'pin' => '<path d="M12 21s7-6.200 7-11.500A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/>',
        'ok' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'x' => '<path d="M5 5l14 14M19 5 5 19"/>',
        'asagi' => '<path d="m6 9 6 6 6-6"/>',
        'indir' => '<path d="M12 4v11m-5-4 5 5 5-5M4 20h16"/>',
        'ekran' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'kopya' => '<rect x="9" y="9" width="11" height="11" rx="1"/><path d="M15 9V4H4v11h5"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.800" aria-hidden="true">' . $i[$n] . '</svg>';
}

/* TR IBAN: uzunluk + mod 97 kontrol basamağı */
function iban_gecerli(string $i): bool {
    if (!preg_match('/^TR\d{24}$/', $i)) return false;
    $m = 0; foreach (str_split(substr($i, 4) . '2927' . substr($i, 2, 2)) as $c) $m = ($m * 10 + (int) $c) % 97;
    return $m === 1;
}
/* Panelden boş bırakılan alanlarda kullanılan varsayılanlar */
/* Hesaplama sekmeleri: panel kimliği => başlık */
const HESAP_ARAC = ['cubuk' => 'Çubuk ağırlığı', 'metraj' => 'Metraj ve tutar', 'maliyet' => 'Maliyet, KDV, tevkifat', 'hasir' => 'Çelik hasır', 'insaat' => 'İnşaat alanı', 'agirlik' => 'Ağırlık tablosu'];
const VARSAYILAN = ['b_term_arac' => '1', 'endeks_baz' => '2026-01-02', 'endeks_ad' => 'Türkçelik Demir Endeksi (TCD)', 'tcd_baslik' => 'TCD Nedir?', 'tcd_metin' => "Türkçelik Demir Endeksi (TCD), Türkiye inşaat demiri piyasasındaki fiyat değişimlerini ulusal ölçekte ölçen ve piyasanın genel seyrini yansıtan bir referans göstergesidir.\n\nTürkçelik Metal Market tarafından geliştirilen TCD, Türkiye’nin başlıca üretim ve ticaret merkezlerinden elde edilen fiyat verilerinin standart bir metodoloji çerçevesinde değerlendirilmesiyle hesaplanmaktadır.\n\nEndeksin temel amacı, Türkiye’nin önde gelen demir ve çelik üreticilerine, büyük ölçekli demir tüccarlarına ve kurumsal alıcılara fiyatlandırma, stok yönetimi ve satın alma kararlarında yön gösterecek ortak bir referans sunmaktır.\n\nGünlük olarak hesaplanan TCD, piyasanın kısa, orta ve uzun vadeli eğilimlerinin izlenmesine ve farklı dönemlerdeki fiyat hareketlerinin karşılaştırılmasına olanak tanımaktadır.\n\nTCD, Türkçelik Terminal üzerinden takip edilebilir.", 'ekran_sure' => '14', 'ekran_metin' => 'Türkçelik Demir Endeksi (TCD), Türkiye inşaat demiri piyasasındaki fiyat değişimlerini ulusal ölçekte ölçen referans göstergesidir.', 'ekran_alt' => 'Güncel fiyat için satış ekibimize danışın.', 'endeks_kalem' => 'd12,hasir,hurda_i', 'b_nabiz' => '1', 'nabiz_baslik' => 'Piyasa nabzı', 'nabiz_not' => '', 'n_talep' => '0', 'n_tedarik' => '0', 'kilit_baslik' => 'Bugün ton fiyatı kaç?', 'kilit_metin' => 'Miktarı ve teslim yerini yazın, size özel fiyatı satış ekibimiz versin.', 'urun_endeks' => 'd12,kangal_n,hasir,kutuk,hurda_i,hurda_y,cevher', 'urun_endeks_b' => 'Ürün endeksleri', 'bolge_baslik' => 'Bölgesel piyasalar', 'marka_gorsel' => 'santiye-2.jpg', 'istif_baslik' => 'Kaç çubuk, kaç ton?', 'istif_metin' => 'Çapı ve adedi seçin, demir önünüze dizilsin. Ağırlığı anında görün.', 'kote_goster' => '1', 'kote_kalem' => 'd12,kutuk,hurda_i,usd,eur', 'ust_dugme' => 'Teklif al', 'menu_bolge' => '1',
    'hero_d1' => 'Kişiye özel teklif al', 'hero_d1u' => 'teklif-iste', 'hero_d2' => 'Terminali aç', 'hero_d2u' => 'terminal', 'b_istif' => '1', 'istif_cap' => '16', 'istif_adet' => '36',
    'masa_s1' => 'İnşaat demiri', 'masa_k1' => 'd12,d10,d8', 'masa_s2' => 'Kangal ve hasır', 'masa_k2' => 'kangal_n,kangal_d,hasir', 'ham_baslik' => 'Hammadde', 'ham_kalem' => 'kutuk,hurda_i,hurda_y,cevher', 'b_parite' => '1', 'parite_baslik' => 'Demir paritesi', 'b_csv' => '1',
    'yan_baslik' => 'KDV ve tevkifat hesapla', 'yan_metin' => 'Satıcıya ve vergi dairesine ne ödeneceğini görün.', 'yan_url' => 'hesaplama#maliyet',
    'b_kart' => '1', 'kart_dugme' => 'Günün fiyat kartı', 'kart_baslik' => 'Günlük demir fiyatları', 'kart_not' => 'Piyasa referansıdır, kesin fiyat satış ekibinden alınır.', 'kart_kaynak' => 'demirfiyatlari.com',
    'harita_baslik' => 'Türkiye demir haritası', 'harita_metin' => 'Fiyat arttıkça demir kızarır. Şehre dokunun, grafiği açılsın.', 'ana_gun' => '365',
    'tir_baslik' => 'Siparişiniz kaç tır eder?', 'tir_metin' => 'Tonajı kaydırın, demir yüklensin.', 'tir_dugme' => 'Bu yük için fiyat sor', 'tir_basla' => '26', 'tir_cap' => '12', 'tir_azami' => '5',
    'sirket_metin' => 'Ticari kayıt, vergi ve iletişim bilgilerimiz.', 'banka_bos_b' => 'IBAN bilgisini satış ekibimizden alın', 'banka_bos_m' => 'Hesap bilgilerimiz için bizi arayın veya yazın.', 'banka_uyari' => 'Ödeme yapmadan önce IBAN’ı telefonla teyit edin. Hesap değişikliği bildiren bir e-posta veya mesaj alırsanız önce bizi arayın.',
    'kar_baslik' => 'Genel başvuru', 'kar_metin' => 'Kendinizi, deneyiminizi ve çalışmak istediğiniz bölümü kısaca yazın. Uygun bir pozisyonda sizi arayalım.', 'gal_metin' => 'Depolarımız, yükleme alanlarımız ve sevkiyat araçlarımız.', 'ortak_b1' => 'Üreticiler ve markalar', 'ortak_b2' => 'Finans ortaklarımız', 'isb_baslik' => 'Birlikte çalışalım', 'isb_metin' => 'Üretici, bayi veya nakliye firmasıysanız iş birliği için bize yazın.', 'ortak_serit' => 'Çözüm ortaklarımız'];
function ay(string $k): string { $v = (string) setting($k); return $v !== '' ? $v : (VARSAYILAN[$k] ?? ''); }
/* Virgüllü kalem listesi; yayından kaldırılmış kalemler atlanır */
function ay_kalem(string $k): array { return array_values(array_filter(explode(',', ay($k)), fn($x) => isset(items()[$x]))); }

/* Menüler ve kısayollar: panelde "Menü ve kısayollar" */
function baglar(string $grup): array {
    static $c; $c ??= rows('SELECT * FROM links WHERE visible=1 ORDER BY sort,id');
    return array_values(array_filter($c, fn($x) => $x['grup'] === $grup && ($x['url'] !== 'bulten' || bulten_var())));
}
function bulten_var(): bool { static $v; return $v ??= (bool) val('SELECT 1 FROM posts WHERE visible=1 AND date<=?', [date('Y-m-d')]); }
function bag_url(string $u): string { return preg_match('#^(https?://|\#)#i', $u) ? $u : url($u); }
function bag(string $u, string $ic, string $ek = ''): string { return '<a href="' . e(bag_url($u)) . '"' . (preg_match('#^https?://#i', $u) ? ' target="_blank" rel="noopener"' : '') . $ek . '>' . $ic . '</a>'; }
/* Kurumsal sayfaların başlığı menüdeki adıyla aynı kalır */
function bag_ad(string $u, string $ad): string { return (string) (val("SELECT title FROM links WHERE grup='kurumsal' AND url=?", [$u]) ?? $ad); }
function bag_gecerli(string $u): bool { return (bool) preg_match('~^(https?://[^\s"<>]+|#[a-z0-9\-]+|[a-z0-9][a-z0-9/_\-]*(\?[^\s"<>:]*)?(#[a-z0-9\-]+)?)$~i', $u); }
/* Sayfa başı: yol, başlık, giriş metni ve kurumsal sekmeleri */
function sayfa_basi(string $baslik, string $metin = '', string $kurumsal = '', array $yol = []): void {
    if ($kurumsal) $baslik = bag_ad($kurumsal, $baslik);
    echo '<section class="sayfa-bas"><div class="kap"><nav class="yol" aria-label="Sayfa yolu"><a href="' . url('/') . '">Ana sayfa</a>';
    foreach ($kurumsal ? ['hakkimizda' => 'Kurumsal'] : $yol as $u => $t) echo '<a href="' . url($u) . '">' . e($t) . '</a>';
    echo '<span>' . e($baslik) . '</span></nav><h1>' . e($baslik) . '</h1>' . ($metin !== '' ? '<p>' . e($metin) . '</p>' : '') . '</div></section>';
    if ($kurumsal) kurumsal_menu($kurumsal);
}
function kurumsal_menu(string $su_an): void {
    echo '<nav class="kur-menu" aria-label="Kurumsal"><div class="kap">';
    foreach (baglar('kurumsal') as $x) echo bag($x['url'], e($x['title']), $x['url'] === $su_an ? ' aria-current="page"' : '');
    echo '</div></nav>';
}
