<?php
/* Yalnızca komut satırı: php kur.php [yonetici-parolasi]  — geçmiş veriyi indirir, yönetici hesabını açar.
   --hesap yalnızca hesabı açar, --gecmis yalnızca fiyatları indirir. Parola ADMIN_PAROLA ortam değişkeninden de okunur. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/app/boot.php';
$a = $argv[1] ?? '';
if ($a !== '--gecmis' && !val('SELECT COUNT(*) FROM users')) {
    $verilen = $a !== '' && $a[0] !== '-' ? $a : (string) getenv('ADMIN_PAROLA');
    $p = $verilen !== '' ? $verilen : rtrim(strtr(base64_encode(random_bytes(9)), '+/', 'xy'), '=');
    insert('users', ['username' => 'admin', 'name' => 'Yönetici', 'pass' => password_hash($p, PASSWORD_DEFAULT), 'role' => 'yonetici']);
    echo getenv('ADMIN_PAROLA') === $p ? "Yönetici hesabı açıldı: admin, parola ADMIN_PAROLA değeri\n" : "Yönetici hesabı: admin / $p\n";
}
if ($a === '--hesap') exit;
echo 'Uzun dönem ortalama: ', $uzun = import_long_history(), " kayıt\n";
$r = fetch_prices(min(date('Y-m-d', strtotime('-1 year')), date('Y-m-d', strtotime(endeks_baz() . ' -7 days'))));
echo "Bölgesel geçmiş (1 yıl): {$r['n']} kayıt\n", implode("\n", array_slice($r['warn'], 0, 20)), "\n";
echo 'Döviz: ', fetch_fx(45), " kayıt\n";
set_setting('son_deneme', (string) time());
if (!$r['n']) { echo "Kaynaktan fiyat alınamadı, sonra yeniden denenecek.\n"; exit(1); }
set_setting('son_guncelleme', date('Y-m-d H:i:s'));
