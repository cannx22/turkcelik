<?php
/* MODUL tanımından üretilen liste / form / kaydet / sil */
$m = MODUL[$sec]; if (!empty($m['yonetici'])) yetki($admin); $t = $m['t']; $yeniMi = ($seg[2] ?? '') === 'yeni';
$k = $id ? (row("SELECT * FROM $t WHERE id=?", [$id]) ?? redirect("/yonetim/$sec")) : null;
if ($isPost && post('islem') === 'sil' && $k) {
    if ($sec === 'bolgeler' && val('SELECT COUNT(*) FROM manual WHERE region_id=?', [$id]) && !isset($_POST['onay'])) { flash('Bu bölgede elle girilmiş fiyatlar var. Silmek yerine sitede gizleyin veya silme kutusunu işaretleyin.', 'hata'); redirect("/yonetim/$sec/$id"); }
    q("DELETE FROM $t WHERE id=?", [$id]); logla("{$me['username']}: {$m['tek']} silindi (" . ($k['name'] ?? $k['title'] ?? $id) . ')'); flash(ucfirst($m['tek']) . ' silindi.'); redirect("/yonetim/$sec");
}
if ($isPost && ($k || $yeniMi)) {
    $d = []; $err = [];
    foreach ($m['f'] as $a => $f) { $zor = $f[0][0] === '*'; $ad = ltrim($f[0], '*');
        try { $v = match ($f[1]) { 'evet' => isset($_POST[$a]) ? 1 : 0, 'gorsel' => gorsel_alani($a), 'tam' => (int) post($a, 9), 'sayi' => num(post($a, 20)) ?? 0, 'ondalik' => num(post($a, 20), true), 'baglanti' => ltrim(post($a, 300), '/'), default => post($a, 30000) }; } catch (RuntimeException $x) { $err[] = $x->getMessage(); $v = $k[$a] ?? ''; }
        if ($f[1] === 'sec' && !isset($f[3][$v])) $v = array_key_first($f[3]);
        if ($f[1] === 'kaynak') $v = isset(KAYNAK_BOLGE[(int) $v]) ? (int) $v : null;
        if ($f[1] === 'tarih' && !preg_match('/^\d{4}-\d\d-\d\d$/', $v)) $v = date('Y-m-d');
        if ($f[1] === 'telefon' && $v !== '' && !preg_match('/^\d{11,15}$/', phone_intl($v))) $err[] = "$ad geçerli değil. Örnek: 0532 000 00 00";
        if ($f[1] === 'url' && $v !== '' && !preg_match('#^https?://[^\s"<>]+$#i', $v)) $err[] = "$ad https:// ile başlamalı.";
        if ($f[1] === 'baglanti' && $v !== '' && !bag_gecerli($v)) $err[] = "$ad geçerli değil. Örnek: urunler veya https://ornek.com";
        if ($f[1] === 'ondalik' && $v !== null && ($v < $f[3][0] || $v > $f[3][1])) $err[] = "$ad " . tl($f[3][0], 1) . ' ile ' . tl($f[3][1], 1) . ' arasında olmalı.';
        if ($f[1] === 'iban' && $v !== '') { $v = strtoupper(preg_replace('/\s+/', '', $v)); if (!iban_gecerli($v)) $err[] = 'IBAN hatalı görünüyor. TR ile başlayan 26 karakteri kontrol edin.'; }
        if ($zor && $v === '') $err[] = "$ad boş bırakılamaz.";
        $d[$a] = $v; }
    if ($t === 'regions' && $d['mode'] === 'oto' && !$d['source_id']) $err[] = 'Otomatik yöntem için kaynak bölge seçin.';
    if (!$err) {
        if (isset($m['slug']) && (!$k || $t === 'regions' && $k['name'] !== $d['name'])) $d['slug'] = unique_slug($t, $d[$m['slug']], $id);
        if ($t === 'regions' && $k && isset($d['slug']) && setting('varsayilan_bolge') === $k['slug']) set_setting('varsayilan_bolge', $d['slug']);
        if ($k) update($t, $d, $id); else $id = insert($t, $d);
        if ($t === 'reps' && $d['is_default']) q('UPDATE reps SET is_default=0 WHERE id<>?', [$id]);
        logla("{$me['username']}: {$m['tek']} " . ($k ? 'güncellendi' : 'eklendi') . ' (' . ($d['name'] ?? $d['title'] ?? $d['caption'] ?? $id) . ')');
        flash('Kaydedildi ve yayında.'); redirect("/yonetim/$sec");
    }
    flash(implode(' ', $err), 'hata'); $k = $d + ($k ?? []);
}
if ($k || $yeniMi) {
    $k ??= ['visible' => 1, 'harita' => 1, 'sale' => 1, 'footer' => 1, 'date' => date('Y-m-d'), 'sort' => isset($m['f']['sort']) ? 1 + (int) val("SELECT MAX(sort) FROM $t") : 0];
    panel('form', ['baslik' => $id ? ($k['name'] ?? $k['title'] ?? $k['caption'] ?? $k['value'] ?? '') ?: ucfirst($m['tek']) : "Yeni {$m['tek']}", 'm' => $m, 'k' => $k, 'id' => $id]);
} else panel('liste', ['baslik' => $m['ad'], 'm' => $m, 'rs' => rows("SELECT * FROM $t ORDER BY " . ($m['sirala'] ?? (isset($m['f']['sort']) ? 'sort,id' : (isset($m['f']['date']) ? 'date DESC,id DESC' : 'id'))))]);
