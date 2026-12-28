<?php
/* Veritabanı güncellemeleri. Panelden değiştirilmiş içeriklerin üzerine yazmaz. */
function guncelle(PDO $db): void { guncelle_1($db); guncelle_2($db); guncelle_3($db); guncelle_4($db); guncelle_5($db); guncelle_6($db); guncelle_7($db); guncelle_8($db); guncelle_9($db); guncelle_10($db); }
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
/* Endeks terminali: fiyatlar gizlenir, dil Türkiye ölçeğine çekilir. Panelden değiştirilmiş yazılara dokunulmaz. */
function guncelle_4(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 4) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 4) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("UPDATE settings SET v='0' WHERE k='fiyat_goster'; INSERT INTO settings(k,v) VALUES('kote_goster','0') ON CONFLICT(k) DO UPDATE SET v='0'");
        $s = $db->prepare('UPDATE settings SET v=? WHERE k=? AND v=?');
        foreach ([
            ['hero_baslik', "Çeyrek asırdır\nsağlam temellerde.", 'Türkçelik Terminal'],
            ['hero_metin', 'Kayseri merkezli demir çelik tedariği. Demirinizin ağırlığını hesaplayın, bölge fiyatlarını izleyin, satış ekibimize doğrudan ulaşın.', 'Türkiye demir çelik piyasası tek ekranda: günlük endeks, bölgesel hareket, hammadde ve kur.'],
            ['seo_baslik', 'Türkçelik Metal Market | Güncel demir fiyatları ve inşaat demiri', 'Türkçelik Terminal | Türkiye demir endeksi ve demir fiyatları'],
            ['seo_aciklama', 'Kayseri ve Payas depolarından nervürlü inşaat demiri, çelik hasır ve filmaşin. Bölgelere göre güncel demir fiyatları, tonaj, KDV ve tevkifat hesaplama.', 'Türkiye inşaat demiri endeksi, bölgesel piyasa hareketleri, hammadde ve kur. Nervürlü demir, çelik hasır ve filmaşin için Türkiye geneline fiyat teklifi.'],
            ['urun_metin', 'Kayseri, Ankara, Yozgat, Sivas ve İskenderun Payas’taki depolarımızdan Türkiye’nin her yerine.', 'Beş ildeki depolarımızdan Türkiye’nin her yerine.'],
            ['fiyat_notu', 'Fiyatlar piyasa referansıdır, bağlayıcı teklif değildir. Nakliye hariç, fabrika/depo teslim. Kesin fiyat miktar, teslim yeri ve ödeme koşuluna göre belirlenir.', 'Endeks, referans piyasa verisinin baz gününe göre değişimini gösterir; satış fiyatı değildir. Kesin fiyat miktar, teslim yeri ve ödeme koşuluna göre belirlenir.'],
            ['hak_vizyon', 'Kayseri merkezli firmamız, İç Anadolu başta olmak üzere tüm Türkiye’de kaliteden ödün vermeden demir çelik, inşaat ve lojistikte sektör liderliğini sürdürmeyi; ilerleyen yıllarda Türkiye sınırlarını aşarak dünya çapında sağlam temellere dayanan bir firma olmayı hedefler.', 'Firmamız, tüm Türkiye’de kaliteden ödün vermeden demir çelik, inşaat ve lojistikte sektör liderliğini sürdürmeyi; ilerleyen yıllarda Türkiye sınırlarını aşarak dünya çapında sağlam temellere dayanan bir firma olmayı hedefler.'],
            /* Ana sayfa araçları formu kaydedildiyse eski varsayılanlar da saklanmıştır */
            ['ust_dugme', 'Fiyat sor', 'Teklif al'], ['hero_d1', 'Bugünün fiyatları', 'Kişiye özel teklif al'], ['hero_d1u', '#fiyatlar', 'teklif-iste'], ['hero_d2', 'Firmamızı tanıyın', 'Terminali aç'], ['hero_d2u', 'hakkimizda', 'terminal'], ['harita_baslik', 'Fiyat haritası', 'Türkiye demir haritası'],
        ] as [$k, $eski, $yeni]) $s->execute([$yeni, $k, $eski]);
        $s = $db->prepare('UPDATE links SET title=?, body=? WHERE grup=? AND title=? AND url=?');
        foreach ([['Terminal', '', 'ust', 'Fiyatlar ve Araçlar', 'terminal'], ['Türkçelik Terminal', '', 'fiyat', 'Fiyat terminali', 'terminal'], ['Bölge endeksleri', 'Günlük hareket, geçmiş ve karşılaştırma.', 'arac', 'Bölge fiyatları', 'terminal']] as $x) $s->execute($x);
        $db->prepare('UPDATE facts SET label=? WHERE label=?')->execute(['ilde depo, Türkiye’nin her yerine sevkiyat', 'ilde depo: Kayseri, Ankara, Yozgat, Sivas, Hatay']);
        $db->prepare('UPDATE views SET body=replace(body,?,?)')->execute(['Kayseri, Ankara, Yozgat, Sivas ve Hatay’daki depolarımızdan', 'Beş ildeki depolarımızdan']);
        $db->prepare('UPDATE faqs SET title=?, body=? WHERE title=?')->execute(['Türkçelik Endeksi nedir, ne sıklıkla güncellenir?', 'Endeks, demirin baz gününe göre ne kadar değiştiğini gösterir: baz günü 100 kabul edilir, 125 değeri o günden bu yana %25 artış demektir. TL/ton fiyatı değildir. Piyasa verisi gün içinde otomatik kontrol edilir. Kesin fiyatı miktar, teslim yeri ve ödeme koşuluna göre satış ekibimizden alabilirsiniz.', 'Sitedeki fiyatlar ne sıklıkla güncelleniyor?']);
        $db->exec("UPDATE pages SET body=replace(replace(body,'## Fiyatların niteliği','## Endeks ve fiyatların niteliği'),'Sitedeki demir, çelik ve hammadde fiyatları piyasayı izlemeniz için yayımlanan referans değerlerdir.','Sitedeki endeks, demir, çelik ve hammadde referans fiyatlarının baz gününe göre değişimini gösterir; piyasayı izlemeniz için yayımlanır.') WHERE slug='yasal-uyari'");
        $db->exec("UPDATE areas SET image='urun-8.jpg' WHERE image='santiye.jpg'"); // vinç fotoğrafı artık tanıtım bölümünde
        /* Bölge sırası hiç değiştirilmediyse büyük pazarlardan başla */
        $sira = ['kayseri', 'payas', 'iskenderun', 'ankara', 'istanbul', 'izmir', 'karabuk', 'kirikkale', 'samsun', 'sivas', 'gebze', 'biga', 'tekirdag', 'bilecik'];
        if ($db->query('SELECT slug FROM regions ORDER BY sort,id')->fetchAll(PDO::FETCH_COLUMN) === $sira) {
            $s = $db->prepare('UPDATE regions SET sort=? WHERE slug=?');
            foreach (['istanbul', 'ankara', 'izmir', 'iskenderun', 'karabuk', 'samsun', 'gebze', 'tekirdag', 'biga', 'bilecik', 'kirikkale', 'sivas', 'kayseri', 'payas'] as $i => $x) $s->execute([$i + 1, $x]);
        }
        $db->exec('PRAGMA user_version=4');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* 27.12.2026: taahhüt edilen ve ödenmiş sermaye 100 milyon TL, Türkçelik Demir Endeksi (TCD). Yalnızca değiştirilmemiş kayıtlar güncellenir. */
function guncelle_5(PDO $db): void {
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 5) { $db->exec('COMMIT'); return; }
    try {
        $s = $db->prepare('UPDATE settings SET v=? WHERE k=? AND v=?');
        foreach ([['sir_odenmis', '60.000.000,00 TL', '100.000.000,00 TL'], ['sir_taahhut', '60.000.000,00 TL', '100.000.000,00 TL'], ['endeks_ad', 'Türkçelik İnşaat Demiri Endeksi', 'Türkçelik Demir Endeksi (TCD)']] as [$k, $eski, $yeni]) $s->execute([$yeni, $k, $eski]);
        foreach (['Taahhüt edilen', 'Ödenmiş'] as $x) $db->prepare("UPDATE settings SET v=replace(v,?,?) WHERE k='hak_yasal'")->execute(["$x sermaye: 60.000.000,00 TL", "$x sermaye: 100.000.000,00 TL"]);
        $db->prepare('UPDATE facts SET value=? WHERE value=? AND label=?')->execute(['100 milyon TL', '60 milyon TL', 'ödenmiş sermaye']);
        $db->prepare('UPDATE views SET body=replace(body,?,?)')->execute(['60 milyon TL ödenmiş sermaye', '100 milyon TL ödenmiş sermaye']);
        $db->prepare('UPDATE faqs SET title=?, body=replace(body,?,?) WHERE title=?')->execute(['TCD nedir, ne sıklıkla güncellenir?', 'Endeks, demirin baz gününe göre', 'Türkçelik Demir Endeksi (TCD), demirin baz gününe göre', 'Türkçelik Endeksi nedir, ne sıklıkla güncellenir?']);
        if (!$db->query("SELECT 1 FROM links WHERE url='tcd'")->fetchColumn()) {
            $db->exec("UPDATE links SET sort=sort+1 WHERE grup='fiyat' AND sort>1");
            $db->exec("INSERT INTO links(grup,title,url,alt,sort,visible) VALUES('fiyat','TCD Nedir?','tcd','',2,1)");
        }
        $db->exec('PRAGMA user_version=5');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* 27.12.2026: Kayseri merkez binasının yeni dış fotoğrafı. Eski dış çekimler silinmez, galeride gizlenir. */
function guncelle_6(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 6) return;
    /* Coolify'da uploads kalıcı alandadır; yeni görsel imajdaki ilk kopyadan alınır */
    $yeni = 'firma-merkez.jpg'; $yer = ROOT . '/uploads/' . $yeni; $kaynak = '/opt/ilk-uploads/' . $yeni;
    if (!is_file($yer) && @is_file($kaynak)) @copy($kaynak, $yer);
    if (!is_file($yer)) return; // görsel gelmeden bağlantılar değişmez, sonraki açılışta yeniden denenir
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 6) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("UPDATE settings SET v='$yeni' WHERE v='kayseri-merkez.jpg'");
        foreach (['branches', 'gallery', 'views', 'areas'] as $t) $db->exec("UPDATE $t SET image='$yeni' WHERE image='kayseri-merkez.jpg'");
        $db->exec("UPDATE gallery SET visible=0 WHERE image IN ('depo-dis-1.jpg','depo-dis-2.jpg')");
        $db->exec('PRAGMA user_version=6');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* Müşteri kararı: Kayseri, Bilecik kaynağının (13) endeksini kullanır; Bilecik sitede gizlenir. Panelden kaynağa bağlanmış Kayseri'ye dokunulmaz. */
function guncelle_7(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 6) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 6) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("UPDATE regions SET mode='oto', source_id=13 WHERE slug='kayseri' AND mode='manuel'");
        $db->exec("UPDATE regions SET visible=0 WHERE slug='bilecik'");
        $db->exec("UPDATE settings SET v='kayseri' WHERE k='varsayilan_bolge' AND v='bilecik'");
        $db->exec('PRAGMA user_version=7');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* Müşteri kararı: Payas sitede hiç görünmez (bölge, şube, galeri). Kayıtlar silinmez, panelden açılabilir. */
function guncelle_8(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 7) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 7) { $db->exec('COMMIT'); return; }
    try {
        $db->exec("UPDATE regions SET visible=0 WHERE slug='payas'");
        $db->exec("UPDATE branches SET visible=0 WHERE name LIKE '%Payas%' OR address LIKE '%Payas%'");
        $db->exec("UPDATE gallery SET visible=0 WHERE image='payas-depo.jpg' OR caption LIKE '%Payas%'");
        $db->exec("UPDATE settings SET v='iskenderun' WHERE k='varsayilan_bolge' AND v='payas'");
        $db->exec('PRAGMA user_version=8');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* Galeri yenilemesi: firmanın yeni depo fotoğrafları öne gelir, karanlık eski iç çekimler gizlenir (silinmez). */
function guncelle_9(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 8) return;
    $yeni = ['depo-genel.jpg' => 'Kapalı depo ve vinçli yükleme alanı', 'depo-sevkiyat.jpg' => 'Depoda yükleme ve sevkiyat', 'depo-kangal.jpg' => 'Kangal demir stoğu', 'depo-yukleme.jpg' => 'Nervürlü demir ve tır yükleme'];
    foreach ($yeni as $f => $_) {
        $yer = ROOT . '/uploads/' . $f; $kaynak = '/opt/ilk-uploads/' . $f;
        if (!is_file($yer) && @is_file($kaynak)) @copy($kaynak, $yer);
        if (!is_file($yer)) return; // görsel gelmeden kayıt açılmaz, sonraki açılışta yeniden denenir
    }
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 8) { $db->exec('COMMIT'); return; }
    try {
        $db->exec('UPDATE gallery SET sort=sort+4');
        $db->exec("UPDATE gallery SET visible=0 WHERE image IN ('depo-ic.jpg','kantar-1.jpg','kantar-2.jpg')");
        $s = $db->prepare('INSERT INTO gallery(image,caption,sort,visible) VALUES(?,?,?,1)'); $n = 0;
        foreach ($yeni as $f => $ad) $s->execute([$f, $ad, ++$n]);
        $db->exec('PRAGMA user_version=9');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
/* Firmanın yenilenmiş görselleri. Sunucudaki uploads kalıcı olduğu için yeni adla gelir, kullanıldığı her yerde eskisinin yerine geçer. */
function guncelle_10(PDO $db): void {
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 9) return;
    $ad = ['depo-genel', 'depo-sevkiyat', 'depo-yukleme', 'depo-kangal', 'filo', 'kivilcim', 'santiye'];
    foreach ($ad as $f) {
        $yer = ROOT . "/uploads/$f-2.jpg"; $kaynak = "/opt/ilk-uploads/$f-2.jpg";
        if (!is_file($yer) && @is_file($kaynak)) @copy($kaynak, $yer);
        if (!is_file($yer)) return; // görsel gelmeden bağlantılar değişmez, sonraki açılışta yeniden denenir
    }
    $db->exec('BEGIN IMMEDIATE');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 9) { $db->exec('COMMIT'); return; }
    try {
        foreach ($ad as $f) {
            foreach (['products', 'branches', 'gallery', 'areas', 'views', 'posts'] as $t) $db->exec("UPDATE $t SET image='$f-2.jpg' WHERE image='$f.jpg'");
            $db->exec("UPDATE settings SET v='$f-2.jpg' WHERE v='$f.jpg'");
        }
        $db->exec('PRAGMA user_version=10');
        $db->exec('COMMIT');
    } catch (Throwable $t) { $db->exec('ROLLBACK'); throw $t; }
}
