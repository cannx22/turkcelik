<?php
/* Teklif ve iletişim formları */
$teklif = $path === '/teklif-iste'; $err = []; $old = $isPost ? $_POST : ['subject' => get('konu', 60), 'message' => get('mesaj', 300)];
if ($isPost) {
    $d = ['name' => post('name', 120), 'company' => post('company', 160), 'phone' => post('phone', 40), 'email' => post('email', 160), 'address' => post('address', 400), 'tax_office' => post('tax_office', 120), 'tax_no' => post('tax_no', 20), 'subject' => post('subject', 60), 'message' => post('message', 3000)];
    if (post('website') !== '') redirect($path . '?tamam=1'); // bot tuzağı
    if (!csrf_ok()) $err[] = 'Oturum süresi doldu, formu yeniden gönderin.';
    if ($d['name'] === '') $err[] = 'Ad soyad yazın.';
    if (strlen(preg_replace('/\D/', '', $d['phone'])) < 10) $err[] = 'Telefon numarasını alan koduyla yazın.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'E-posta adresini kontrol edin.';
    $kalem = [];
    if ($teklif) {
        foreach (array_slice((array) ($_POST['urun'] ?? []), 0, 40) as $i => $u) {
            $t = num((string) ($_POST['ton'][$i] ?? ''), true);
            if (is_string($u) && trim($u) !== '' && $t > 0) $kalem[] = ['urun' => mb_substr(trim($u), 0, 120), 'ton' => round($t, 3)];
        }
        if (!$kalem) $err[] = 'En az bir ürün ve tonaj girin.';
        if ($d['address'] === '') $err[] = 'Teslimat adresini yazın.';
    } elseif ($d['message'] === '') $err[] = 'Mesajınızı yazın.';
    if (!$err && throttled('form', 6, 3600)) $err[] = 'Kısa sürede çok fazla form gönderildi. Lütfen telefon veya WhatsApp ile ulaşın.';
    if (!$err) {
        $code = ($teklif ? 'T' : 'M') . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        insert('requests', $d + ['code' => $code, 'type' => $teklif ? 'teklif' : 'iletisim', 'items' => json_encode($kalem, JSON_UNESCAPED_UNICODE), 'created' => date('Y-m-d H:i:s')]);
        if ($to = setting('bildirim_eposta')) @mail($to, "Yeni talep $code", "Yönetim panelinde görüntüleyin:\n" . origin() . url('/yonetim/talepler'), "Content-Type: text/plain; charset=utf-8\r\nFrom: " . setting('eposta'));
        $_SESSION['talep'] = ['code' => $code, 'kalem' => $kalem, 'adres' => $d['address']];
        redirect($path . '?tamam=1', 303);
    }
}
start_session();
view($teklif ? 'teklif' : 'iletisim', ['title' => $teklif ? 'Teklif iste' : 'İletişim', 'nav' => $teklif ? '' : 'iletisim', 'err' => $err, 'old' => $old, 'done' => get('tamam') ? ($_SESSION['talep'] ?? ['code' => '']) : null]);
