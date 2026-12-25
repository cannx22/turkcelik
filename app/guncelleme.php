<?php
/* Veritabanı güncellemeleri. Panelden değiştirilmiş içeriklerin üzerine yazmaz. */
function guncelle(PDO $db): void { guncelle_1($db); guncelle_2($db); guncelle_3($db); }
function guncelle_1(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 1) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 1) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("CREATE TABLE areas (id INTEGER PRIMARY KEY, title TEXT NOT NULL, body TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);
            CREATE TABLE faqs (id INTEGER PRIMARY KEY, title TEXT NOT NULL, body TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);
            CREATE TABLE visits (day TEXT NOT NULL, who TEXT NOT NULL, PRIMARY KEY(day, who)) WITHOUT ROWID;
            CREATE TABLE visit_days (day TEXT PRIMARY KEY, n INTEGER NOT NULL) WITHOUT ROWID;");
        $s = $db->prepare('INSERT INTO areas(title,body,image,sort) VALUES(?,?,?,?)');
        foreach ([
            ['Demir çelik tedariği', 'Ø8’den Ø32’ye nervürlü inşaat demiri, çelik hasır, filmaşin, etriye, çiroz, bağlama teli ve tel örgü.', 'urun-1.jpg'],
            ['Sevkiyat ve lojistik', 'Kantarlı depolarımızdan kendi araçlarımızla yükleme ve şantiyeye teslim.', 'filo.jpg'],
            ['Proje ve şantiye çözümleri', 'Ticari, kamu, askeri ve sosyal projelere başlangıç aşamasından itibaren programlı malzeme temini.', 'santiye.jpg'],
        ] as $i => $r) $s->execute([...$r, $i + 1]);
        $s = $db->prepare('INSERT INTO faqs(title,body,sort) VALUES(?,?,?)');
        foreach ([
            ['Demir çubuğun ağırlığı nasıl hesaplanır?', "Çubuk adedi, o çapın 12 metrelik teorik ağırlığıyla çarpılır. Örneğin 8 adet Ø16 için 8 × 18,96 = **151,68 kg**.\n\nAynı hesabı Hesaplama sayfasında tüm çaplar için tek listede yapabilirsiniz."],
            ['1 ton demirde kaç çubuk var?', 'Çapa göre değişir: 1.000 kg, bir çubuğun ağırlığına bölünür. 12 metrelik çubukta yaklaşık olarak Ø8’de 211, Ø12’de 94, Ø16’da 53 adet eder. Tüm çaplar yukarıdaki cetvelde.'],
            ['Kantar ağırlığı neden teorik ağırlıktan farklı çıkıyor?', 'Cetveldeki değerler nominal çapa göre hesaplanan teorik ağırlıklardır. Üretimdeki ölçü toleransı nedeniyle gerçek ağırlık bir miktar farklı olabilir. Teslimatta kantar fişi esas alınır.'],
            ['Demir alımında KDV tevkifatı nasıl uygulanır?', "Demir çelik ürünlerinde alıcı KDV’nin 5/10’unu satıcıya ödemez, kendisi beyan eder. KDV dahil tutarı yıllık alt sınırı aşmayan işlemlerde tevkifat uygulanmaz.\n\nHesaplama sayfasındaki maliyet aracı bu ayrımı gösterir. Faturadan önce mali müşavirinize danışın."],
            ['Sitedeki fiyatlar ne sıklıkla güncelleniyor?', 'Piyasa verisi gün içinde otomatik kontrol edilir ve son veri tarihi tablonun yanında yazar. Fiyatlar referanstır; kesin fiyat miktar, teslim yeri ve ödeme koşuluna göre satış ekibimizden alınır.'],
        ] as $i => $r) $s->execute([...$r, $i + 1]);
        $s = $db->prepare('INSERT OR IGNORE INTO settings(k,v) VALUES(?,?)');
        foreach (['sayac_goster' => '1', 'sayac_taban' => '235000', 'b_arac' => '1', 'b_faaliyet' => '1', 'b_guven' => '1', 'faaliyet_baslik' => 'Faaliyet alanlarımız'] as $k => $v) $s->execute([$k, $v]);
        /* Yalnızca ilk kurulum değeri duruyorsa değiştir */
        $s = $db->prepare('UPDATE settings SET v=? WHERE k=? AND v=?');
        foreach ([
            ['telefon', '0 352 231 11 02', '+90 537 912 16 57'],
            ['hero_baslik', "Demirin fiyatı da\nhesabı da burada.", "Çeyrek asırdır\nsağlam temellerde."],
            ['hero_metin', 'Çapı ve tonajı seçin, bugünün piyasa fiyatıyla tutarı görün. Kesin fiyatı tek dokunuşla satış ekibimizden alın.', 'Kayseri merkezli demir çelik tedariği. Demirinizin ağırlığını hesaplayın, bölge fiyatlarını izleyin, satış ekibimize doğrudan ulaşın.'],
        ] as [$k, $eski, $yeni]) $s->execute([$yeni, $k, $eski]);
        $db->exec("UPDATE reps SET whatsapp='+90 537 912 16 57', phone='+90 537 912 16 57' WHERE whatsapp='0530 345 08 87'");
        $db->exec("UPDATE pages SET body=replace(body, '- Talep içeriği: ürün, miktar ve teslim koşullarını belirlemek', '- Talep içeriği: ürün, miktar ve teslim koşullarını belirlemek' || char(10) || '- Ziyaret sayımı: IP adresi ve tarayıcı bilgisinden üretilen geri döndürülemeyen günlük özet, aynı kişiyi iki kez saymamak için en fazla iki gün tutulur') WHERE slug='kvkk'");
        $db->exec('PRAGMA user_version=1');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}

/* Kurumsal sayfalar, çözüm ortakları, banka hesapları, açık pozisyonlar */
function guncelle_2(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 2) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 2) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("CREATE TABLE partners (id INTEGER PRIMARY KEY, name TEXT NOT NULL, image TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', url TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);
            CREATE TABLE banks (id INTEGER PRIMARY KEY, name TEXT NOT NULL, branch TEXT NOT NULL DEFAULT '', iban TEXT NOT NULL, currency TEXT NOT NULL DEFAULT 'TL', image TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);
            CREATE TABLE jobs (id INTEGER PRIMARY KEY, title TEXT NOT NULL, place TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);
            CREATE TABLE views (id INTEGER PRIMARY KEY, title TEXT NOT NULL, body TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);");
        $s = $db->prepare('INSERT INTO views(title,body,image,sort) VALUES(?,?,?,?)');
        foreach ([
            ['Söz verdiğimizi yapan ekip', "Müşterilerimize yalnızca yapabileceğimiz sözü veriyoruz. Çıkabilecek sorunlara hemen çözüm buluyor, süreç boyunca yanlarında oluyoruz.\n\n- Satış ekibine telefonla ve WhatsApp’tan doğrudan ulaşım\n- Şeffaf, uzun süreli ve kalıcı iş ilişkisi", 'kayseri-merkez.jpg'],
            ['Depodan şantiyeye kendi araçlarımızla', "Kayseri, Ankara, Yozgat, Sivas ve Hatay’daki depolarımızdan yükleme yapıyoruz.\n\n- Kantarlı depolarda tartılı yükleme\n- Kendi araçlarımızla şantiyeye teslim", 'filo.jpg'],
            ['Projenin başından itibaren planlı tedarik', "Ticari, kamu, askeri ve sosyal projelere başlangıç aşamasından itibaren programa bağlı malzeme temin ediyoruz.\n\n- Doğru malzeme, doğru zamanda\n- Projeye göre programlanan sevkiyat", 'santiye.jpg'],
            ['Üreticiyle inşaat arasında güçlü bağ', "Üretici ile inşaat sanayicisi arasında prensipli bir çalışma sistemi yürütüyor, projeleri finans yapımızla destekliyoruz.\n\n- 60 milyon TL ödenmiş sermaye\n- Ø8’den Ø32’ye tüm çaplarda nervürlü demir", 'urun-4.jpg'],
        ] as $i => $r) $s->execute([...$r, $i + 1]);
        $s = $db->prepare('INSERT OR IGNORE INTO settings(k,v) VALUES(?,?)');
        foreach (['b_harita' => '1', 'b_tir' => '1', 'b_ortak' => '1', 'per_baslik' => 'İşimiz demir, ölçümüz verdiğimiz söz.', 'per_metin' => 'Demiri doğru çapta, doğru tonajda ve söz verdiğimiz günde şantiyeye ulaştırıyoruz. Bunu ekibimiz, depolarımız ve araçlarımızla yapıyoruz.',
            'ortak_metin' => 'Birlikte çalıştığımız üreticiler ve finans kuruluşları.', 'kariyer_metin' => 'Demir çelik, lojistik ve satış alanlarında başvurunuzu bırakabilirsiniz.',
            'sir_baskan' => 'Dilek Kurnaz', 'sir_taahhut' => '60.000.000,00 TL', 'sir_odenmis' => '60.000.000,00 TL', 'sir_oda' => '', 'sir_sicil' => '', 'sir_mersis' => '', 'sir_vd' => '', 'sir_vno' => '', 'sir_kep' => ''] as $k => $v) $s->execute([$k, $v]);
        $db->prepare('INSERT OR IGNORE INTO pages(title,slug,body,footer,visible) VALUES(?,?,?,1,1)')->execute(['Yasal Uyarı', 'yasal-uyari', "## Fiyatların niteliği\n\nSitedeki demir, çelik ve hammadde fiyatları piyasayı izlemeniz için yayımlanan referans değerlerdir. Satış teklifi değildir. Bağlayıcı fiyat; miktar, teslim yeri ve ödeme koşuluna göre satış ekibimizin vereceği tekliftir.\n\n## Verilerin kaynağı\n\n- Demir, kangal, hasır ve hammadde fiyatları: demirfiyatlari.com\n- Döviz: T.C. Merkez Bankası döviz satış kuru\n- Elle girilen bölge fiyatları: Türkçelik satış ekibi\n\nVeriler otomatik alınır; kaynaktaki gecikme veya hata siteye yansıyabilir.\n\n## Hesaplama araçları\n\nAğırlıklar 12 metrelik çubuğun teorik değerlerine göre hesaplanır. Teslimatta kantar fişi esas alınır. KDV ve tevkifat sonuçları bilgi amaçlıdır; faturadan önce mali müşavirinize danışın.\n\n## Yatırım tavsiyesi değildir\n\nGrafikler, karşılaştırmalar ve bülten yazıları genel bilgilendirme içindir; alım satım tavsiyesi olarak değerlendirilmemelidir."]);
        $db->exec('PRAGMA user_version=2');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* Panelden yönetilen menüler, kısayollar ve harita konumları */
function guncelle_3(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 3) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 3) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("CREATE TABLE links (id INTEGER PRIMARY KEY, grup TEXT NOT NULL DEFAULT 'ust', title TEXT NOT NULL, url TEXT NOT NULL, alt TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1);
            ALTER TABLE regions ADD COLUMN lat REAL; ALTER TABLE regions ADD COLUMN lon REAL; ALTER TABLE regions ADD COLUMN etiket TEXT NOT NULL DEFAULT 's'; ALTER TABLE regions ADD COLUMN harita INTEGER NOT NULL DEFAULT 1;");
        $s = $db->prepare('INSERT INTO links(grup,title,url,alt,body,sort) VALUES(?,?,?,?,?,?)');
        foreach ([
            'ust' => [['Kurumsal', 'hakkimizda', 'kurumsal'], ['Fiyatlar ve Araçlar', 'terminal', 'fiyat'], ['Ürünler', 'urunler'], ['Çözüm Ortakları', 'cozum-ortaklari'], ['Bülten', 'bulten'], ['İletişim', 'iletisim']],
            'kurumsal' => [['Hakkımızda', 'hakkimizda'], ['Perspektif', 'perspektif'], ['Şirket Bilgileri', 'sirket-bilgileri'], ['Banka Hesapları', 'banka-hesaplari'], ['İnsan Kaynakları', 'insan-kaynaklari'], ['Galeri', 'galeri'], ['KVKK', 'sayfa/kvkk']],
            'fiyat' => [['Fiyat terminali', 'terminal'], ['Çubuk ağırlığı', 'hesaplama#cubuk'], ['Metraj ve tutar', 'hesaplama#metraj'], ['KDV ve tevkifat', 'hesaplama#maliyet'], ['Çelik hasır', 'hesaplama#hasir'], ['Ağırlık cetveli ve sorular', 'rehber']],
            'arac' => [['Çubuk ağırlığı', 'hesaplama#cubuk', '', 'Adet girin, toplam kilogramı alın.'], ['Bölge fiyatları', 'terminal', '', 'Günlük fiyat, geçmiş ve karşılaştırma.'], ['KDV ve tevkifat', 'hesaplama#maliyet', '', 'Faturanın kime ne ödeneceğini görün.'], ['Çelik hasır', 'hesaplama#hasir', '', 'Tel çapı ve aralıktan ağırlık bulun.'], ['Ağırlık cetveli', 'rehber', '', 'Yazdırılabilir tablo ve sık sorulanlar.']],
        ] as $g => $l) foreach ($l as $i => $x) $s->execute([$g, $x[0], $x[1], $x[2] ?? '', $x[3] ?? '', $i + 1]);
        $s = $db->prepare('UPDATE regions SET lon=?, lat=?, etiket=? WHERE slug=?');
        foreach (SEHIR as $k => $x) $s->execute([$x[0], $x[1], $x[2], $k]);
        $db->exec('PRAGMA user_version=3');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
