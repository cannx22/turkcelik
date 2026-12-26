<?php
/* Yönetim paneli */
require __DIR__ . '/moduller.php';
start_session(); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow');
$sec = $seg[1] ?? ''; $id = (int) ($seg[2] ?? 0);

/* İlk kurulum: hiç kullanıcı yoksa hesap yalnızca komut satırından (kur.php) açılır */
$me = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]) : null;
if ($me && !hash_equals($_SESSION['pv'] ?? '', substr($me['pass'], -12))) $me = null; // parola değişince eski oturum düşer
if ($isPost && !csrf_ok()) { flash('Oturum süresi doldu, işlemi tekrarlayın.', 'hata'); redirect('/yonetim'); }

if (!$me) {
    $hata = '';
    if ($isPost && $sec === 'giris') {
        $u = row('SELECT * FROM users WHERE username=?', [post('kullanici', 60)]);
        if (throttled('giris', 8, 900, false)) $hata = 'Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.';
        elseif (password_verify((string) ($_POST['parola'] ?? ''), $u['pass'] ?? '$2y$10$abcdefghijklmnopqrstuuGQ1Q3Q0Q0Q0Q0Q0Q0Q0Q0Q0Q0Q0Q0Q') && $u) {
            session_regenerate_id(true); $_SESSION['uid'] = $u['id']; $_SESSION['pv'] = substr($u['pass'], -12);
            update('users', ['last_login' => date('Y-m-d H:i:s')], $u['id']); redirect('/yonetim');
        } else { throttled('giris', 8, 900); $hata = 'Kullanıcı adı veya parola hatalı.'; }
    }
    view('admin/giris', ['hata' => $hata], ''); exit;
}
$admin = $me['role'] === 'yonetici';
if ($isPost && $sec === 'cikis') { $_SESSION = []; session_destroy(); redirect('/yonetim'); }
function yetki(bool $ok): void { if (!$ok) { http_response_code(403); panel('mesaj', ['baslik' => 'Yetkiniz yok', 'metin' => 'Bu bölümü yalnızca yönetici rolündeki kullanıcılar açabilir.']); exit; } }
function panel(string $v, array $d = []): void { global $me, $sec, $admin; view('admin/' . $v, $d + ['me' => $me, 'sec' => $sec, 'admin' => $admin], 'admin/kabuk'); }

/* Görsel yükleme: içerik gerçekten görsel mi bakılır, ad rastgele verilir */
function yukle_gorsel(array $f): string {
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(in_array($f['error'], [1, 2], true) ? 'Görsel sunucu sınırından büyük.' : 'Görsel yüklenemedi.');
    if ($f['size'] > 10 * 1048576) throw new RuntimeException('Görsel en fazla 10 MB olabilir.');
    $i = @getimagesize($f['tmp_name']); $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$i[2] ?? 0] ?? null;
    if (!$ext) throw new RuntimeException('Yalnızca JPG, PNG, WebP veya GIF yükleyin.');
    $n = substr(slugify(pathinfo($f['name'], PATHINFO_FILENAME)), 0, 40) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/uploads/' . $n)) throw new RuntimeException('Görsel kaydedilemedi. uploads klasörünün yazma iznini kontrol edin.');
    return $n;
}
function gorseller(): array { $f = glob(ROOT . '/uploads/*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE) ?: []; usort($f, fn($a, $b) => filemtime($b) <=> filemtime($a)); return array_map('basename', $f); }
/* Formdan gelen görsel alanı: yeni dosya > kütüphaneden seçim */
function gorsel_alani(string $k): string {
    if (!empty($_FILES[$k . '_dosya']['name'])) return yukle_gorsel($_FILES[$k . '_dosya']);
    $v = basename(post($k, 200)); return $v !== '' && is_file(ROOT . '/uploads/' . $v) ? $v : '';
}

if (isset(MODUL[$sec])) { require __DIR__ . '/crud.php'; exit; }

switch ($sec) {
case '':
    panel('ozet', ['baslik' => 'Genel bakış', 'b' => board(true),
        'yeni' => (int) val("SELECT COUNT(*) FROM requests WHERE status='yeni'"),
        'son' => rows('SELECT * FROM requests ORDER BY id DESC LIMIT 6'),
        'wa' => rows("SELECT src, COUNT(*) n FROM wa_clicks WHERE at>=? GROUP BY src ORDER BY n DESC", [date('Y-m-d', strtotime('-30 days'))]),
        'log' => rows('SELECT * FROM logs ORDER BY id DESC LIMIT 5')]); break;

case 'fiyatlar':
    if ($isPost) {
        if (post('islem') === 'cek') { $r = refresh(true); flash($r['msg'], $r['ok'] ? 'ok' : 'hata'); redirect('/yonetim/fiyatlar'); }
        $d = post('tarih', 10); $d = preg_match('/^\d{4}-\d\d-\d\d$/', $d) && strtotime($d) && $d <= date('Y-m-d') ? $d : date('Y-m-d');
        $reg = array_column(rows('SELECT * FROM regions'), null, 'id'); $its = array_column(items(true), null, 'id'); $n = 0; $bad = [];
        db()->beginTransaction();
        foreach ((array) ($_POST['f'] ?? []) as $r => $xs) foreach ((array) $xs as $i => $v) {
            if (!isset($reg[$r], $its[$i]) || !is_string($v)) continue;
            $eski = val('SELECT value FROM manual WHERE region_id=? AND item_id=? AND date=?', [$r, $i, $d]); $v = trim($v);
            if ($v === '') { if ($eski !== null) { q('DELETE FROM manual WHERE region_id=? AND item_id=? AND date=?', [$r, $i, $d]); $n++; } continue; }
            $x = num($v); if (!$x || $x < 100 || $x > 10000000) { $bad[] = $reg[$r]['name'] . ' ' . $its[$i]['short']; continue; }
            if ($eski === null || abs($eski - $x) > .001) { q('INSERT INTO manual(region_id,item_id,date,value,user,at) VALUES(?,?,?,?,?,?) ON CONFLICT(region_id,item_id,date) DO UPDATE SET value=excluded.value,user=excluded.user,at=excluded.at', [$r, $i, $d, $x, $me['username'], date('Y-m-d H:i:s')]); $n++; }
        }
        db()->commit();
        if ($n) logla("{$me['username']} $n fiyat değiştirdi ($d)");
        flash($bad ? 'Geçersiz değer kaydedilmedi: ' . implode(', ', $bad) . ". Kaydedilen: $n" : ($n ? "$n fiyat kaydedildi ve yayında." : 'Değişiklik yok.'), $bad ? 'hata' : 'ok');
        redirect('/yonetim/fiyatlar?tarih=' . $d);
    }
    $d = get('tarih', 10); if (!preg_match('/^\d{4}-\d\d-\d\d$/', $d) || $d > date('Y-m-d')) $d = date('Y-m-d');
    panel('fiyatlar', ['baslik' => 'Fiyatlar', 'd' => $d, 'b' => board(true), 'reg' => rows('SELECT * FROM regions ORDER BY sort,name')]); break;

case 'kurallar':
    if ($isPost) {
        $bad = [];
        foreach (items(true) as $it) { $x = $_POST['k'][$it['id']] ?? null; if (!is_array($x)) continue;
            $m = num((string) ($x['mult'] ?? ''), true); $neg = str_starts_with(trim((string) ($x['plus'] ?? '')), '-'); $p = num((string) ($x['plus'] ?? '0')) ?? 0.0;
            if (!$m || $m < .1 || $m > 10) { $bad[] = $it['short']; continue; }
            update('items', ['name' => mb_substr(trim((string) $x['name']), 0, 80) ?: $it['name'], 'short' => mb_substr(trim((string) $x['short']), 0, 30) ?: $it['short'], 'mult' => $m, 'plus' => $p, 'kdv' => in_array($x['kdv'] ?? '', ['', 'dahil', 'hariç'], true) ? $x['kdv'] : '', 'visible' => isset($x['visible']) ? 1 : 0], $it['id']); }
        logla("{$me['username']} fiyat kurallarını güncelledi");
        flash($bad ? 'Çarpan 0,1 ile 10 arasında olmalı: ' . implode(', ', $bad) : 'Kurallar kaydedildi, yayındaki fiyatlara uygulandı.', $bad ? 'hata' : 'ok'); redirect('/yonetim/kurallar');
    }
    panel('kurallar', ['baslik' => 'Fiyat kuralları', 'its' => items(true), 'b' => board(true)]); break;

case 'gecmis':
    $its = items(true); $k = isset($its[get('kalem')]) ? get('kalem') : 'd12'; $reg = rows('SELECT * FROM regions ORDER BY sort,name'); $rid = (int) get('bolge');
    $r = $rid ? row('SELECT * FROM regions WHERE id=?', [$rid]) : null; $gun = max(7, min(6000, (int) get('gun') ?: 90)); $s = array_reverse(series($r, $its[$k], date('Y-m-d', strtotime("-$gun days"))), true);
    if (get('csv')) { header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . slugify(($r['name'] ?? 'ortalama') . '-' . $its[$k]['short']) . '.csv"'); echo "\xEF\xBB\xBFTarih;Fiyat\n"; foreach ($s as $d => $v) echo $d . ';' . str_replace('.', ',', (string) $v) . "\n"; exit; }
    $el = $r ? array_column(rows('SELECT date,user FROM manual WHERE region_id=? AND item_id=?', [$rid, $its[$k]['id']]), 'user', 'date') : [];
    panel('gecmis', ['baslik' => 'Fiyat geçmişi', 'its' => $its, 'k' => $k, 'reg' => $reg, 'rid' => $rid, 'gun' => $gun, 's' => $s, 'el' => $el]); break;

case 'talepler':
    $t = $id ? (row('SELECT * FROM requests WHERE id=?', [$id]) ?? redirect('/yonetim/talepler')) : null;
    if ($isPost && $t) {
        if (post('islem') === 'sil') { yetki($admin); q('DELETE FROM requests WHERE id=?', [$id]); flash("{$t['code']} silindi."); redirect('/yonetim/talepler'); }
        if (isset(DURUM[post('status')])) update('requests', ['status' => post('status'), 'note' => post('note', 3000)], $id);
        flash('Talep güncellendi.'); redirect("/yonetim/talepler/$id");
    }
    if ($t) { panel('talep', ['baslik' => $t['code'], 't' => $t]); break; }
    $w = '1=1'; $p = []; if (isset(DURUM[get('durum')])) { $w .= ' AND status=?'; $p[] = get('durum'); } if (in_array(get('tur'), ['teklif', 'iletisim'], true)) { $w .= ' AND type=?'; $p[] = get('tur'); }
    if (($a = get('ara', 80)) !== '') { $w .= ' AND (name LIKE ? OR company LIKE ? OR phone LIKE ? OR code LIKE ?)'; array_push($p, ...array_fill(0, 4, "%$a%")); }
    panel('talepler', ['baslik' => 'Talepler', 'rs' => rows("SELECT * FROM requests WHERE $w ORDER BY id DESC LIMIT 300", $p)]); break;

case 'medya':
    if ($isPost) {
        if (post('islem') === 'sil') {
            $f = basename(post('dosya', 200)); $kul = gorsel_kullanimi($f);
            if ($kul) flash('Bu görsel kullanımda: ' . implode(', ', $kul) . '. Önce oradan kaldırın.', 'hata');
            elseif (in_array($f, gorseller(), true) && unlink(ROOT . '/uploads/' . $f)) flash('Görsel silindi.');
        } else { $n = 0; $h = []; $fs = $_FILES['dosyalar'] ?? ['name' => []];
            foreach ($fs['name'] as $i => $ad) { if ($ad === '') continue; try { yukle_gorsel(['name' => $ad, 'tmp_name' => $fs['tmp_name'][$i], 'error' => $fs['error'][$i], 'size' => $fs['size'][$i]]); $n++; } catch (RuntimeException $x) { $h[] = "$ad: " . $x->getMessage(); } }
            flash(($n ? "$n görsel yüklendi. " : '') . implode(' ', $h) ?: 'Dosya seçilmedi.', $h || !$n ? 'hata' : 'ok'); }
        redirect('/yonetim/medya');
    }
    panel('medya', ['baslik' => 'Görseller', 'fs' => gorseller()]); break;

case 'icerik': case 'vitrin': case 'ayarlar':
    if ($sec === 'ayarlar') yetki($admin);
    $gr = ['icerik' => ICERIK, 'vitrin' => VITRIN, 'ayarlar' => AYAR][$sec];
    if ($isPost) {
        $bad = [];
        foreach ($gr as $g) foreach ($g as $k => $f) { if (!is_array($f)) continue; [$ad, $tip] = $f;
            try { $v = $tip === 'gorsel' ? gorsel_alani($k) : ($tip === 'evet' ? (isset($_POST[$k]) ? '1' : '0') : post($k, 8000)); } catch (RuntimeException $x) { $bad[] = "$ad: " . $x->getMessage(); continue; }
            if ($tip === 'sayi') { $x = num($v, true); if (str_contains($v, '.') && preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) $x = num($v); if ($x === null || $x < 0) { $bad[] = "$ad sayı olmalı"; continue; } $v = (string) $x; }
            if ($tip === 'url' && $v !== '' && !preg_match('#^https?://#', $v)) { $bad[] = "$ad https:// ile başlamalı"; continue; }
            if ($tip === 'kalemler') $v = implode(',', array_filter((array) ($_POST[$k] ?? []), fn($x) => is_string($x) && isset(items()[$x])));
            if ($tip === 'sec' && !isset($f[3][$v])) continue;
            if ($tip === 'tarih' && $v !== '' && (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || $v > date('Y-m-d'))) { $bad[] = "$ad geçerli bir geçmiş tarih olmalı"; continue; }
            if ($tip === 'tam' && $v !== '') { if (!ctype_digit($v) || $v < $f[3][0] || $v > $f[3][1]) { $bad[] = "$ad {$f[3][0]} ile {$f[3][1]} arasında olmalı"; continue; } $v = (string) (int) $v; }
            if ($tip === 'baglanti' && $v !== '') { $v = ltrim($v, '/'); if (!bag_gecerli($v)) { $bad[] = "$ad geçerli bir adres değil"; continue; } }
            if ($tip === 'bolge' && !val('SELECT 1 FROM regions WHERE slug=?', [$v])) continue;
            set_setting($k, $v); }
        logla("{$me['username']} " . ['icerik' => 'sayfa içeriklerini', 'vitrin' => 'ana sayfa araçlarını', 'ayarlar' => 'ayarları'][$sec] . ' güncelledi');
        flash($bad ? 'Kaydedilmeyen alanlar: ' . implode(', ', $bad) : 'Kaydedildi ve yayında.', $bad ? 'hata' : 'ok'); redirect("/yonetim/$sec");
    }
    panel('ayar', ['baslik' => ['icerik' => 'Sayfa içerikleri', 'vitrin' => 'Ana sayfa araçları', 'ayarlar' => 'Ayarlar'][$sec], 'gr' => $gr]); break;

case 'kullanicilar':
    yetki($admin);
    if ($isPost) {
        $u = $id ? row('SELECT * FROM users WHERE id=?', [$id]) : null; $pw = (string) ($_POST['parola'] ?? '');
        if (post('islem') === 'sil') { if ($u && $id !== (int) $me['id']) { q('DELETE FROM users WHERE id=?', [$id]); flash('Kullanıcı silindi.'); } else flash('Kendi hesabınızı silemezsiniz.', 'hata'); redirect('/yonetim/kullanicilar'); }
        $un = strtolower(post('username', 40)); $err = '';
        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $un)) $err = 'Kullanıcı adı en az 3 karakter olmalı; harf, rakam, nokta ve tire kullanılabilir.';
        elseif (val('SELECT 1 FROM users WHERE username=? AND id<>?', [$un, $id])) $err = 'Bu kullanıcı adı alınmış.';
        elseif ((!$u || $pw !== '') && strlen($pw) < 10) $err = 'Parola en az 10 karakter olmalı.';
        if ($err) { flash($err, 'hata'); redirect('/yonetim/kullanicilar'); }
        $d = ['username' => $un, 'name' => post('name', 80) ?: $un, 'role' => $id === (int) $me['id'] ? 'yonetici' : (post('role') === 'yonetici' ? 'yonetici' : 'editor')]; if ($pw !== '') $d['pass'] = password_hash($pw, PASSWORD_DEFAULT);
        if ($u) update('users', $d, $id); elseif (!$id) insert('users', $d);
        if ($id === (int) $me['id'] && $pw !== '') $_SESSION['pv'] = substr($d['pass'], -12);
        flash('Kullanıcı kaydedildi.'); redirect('/yonetim/kullanicilar');
    }
    panel('kullanicilar', ['baslik' => 'Kullanıcılar', 'us' => rows('SELECT * FROM users ORDER BY id')]); break;

case 'kayitlar': panel('kayitlar', ['baslik' => 'İşlem kayıtları', 'ls' => rows('SELECT * FROM logs ORDER BY id DESC LIMIT 200')]); break;
case 'yedek':
    yetki($admin); if (!$isPost) redirect('/yonetim/ayarlar');
    $tmp = ROOT . '/data/yedek-' . bin2hex(random_bytes(6)) . '.db'; q('VACUUM INTO ?', [$tmp]);
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="turkcelik-yedek-' . date('Ymd-Hi') . '.db"'); header('Content-Length: ' . filesize($tmp)); readfile($tmp); unlink($tmp); exit;
default: http_response_code(404); panel('mesaj', ['baslik' => 'Sayfa bulunamadı', 'metin' => 'Soldaki menüden devam edin.']);
}
