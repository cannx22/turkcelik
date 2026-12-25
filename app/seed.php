<?php
/* Başlangıç içeriği: metinler turkcelik.com.tr'nin mevcut sayfalarından taşındı. */
function seed(PDO $db): void {
    $ins = function (string $t, array $cols, array $rows) use ($db) {
        $s = $db->prepare("INSERT INTO $t (" . implode(',', $cols) . ') VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')');
        foreach ($rows as $r) $s->execute($r);
    };
    $set = [
        'tuz' => bin2hex(random_bytes(16)),
        'firma' => 'Türkçelik Metal Market', 'unvan' => 'Türkçelik Metal Market Sanayi ve Ticaret A.Ş.',
        'telefon' => '0 352 231 11 02', 'eposta' => 'satis@turkcelik.com.tr',
        'seo_baslik' => 'Türkçelik Metal Market | Güncel demir fiyatları ve inşaat demiri', 'seo_aciklama' => 'Kayseri ve Payas depolarından nervürlü inşaat demiri, çelik hasır ve filmaşin. Bölgelere göre güncel demir fiyatları, tonaj, KDV ve tevkifat hesaplama.',
        'facebook' => '', 'instagram' => '', 'linkedin' => '', 'x' => '', 'duyuru' => '',
        'hero_baslik' => "Demirin fiyatı da\nhesabı da burada.", 'hero_metin' => 'Çapı ve tonajı seçin, bugünün piyasa fiyatıyla tutarı görün. Kesin fiyatı tek dokunuşla satış ekibimizden alın.', 'hero_gorsel' => 'kivilcim.jpg',
        'urun_baslik' => 'Depodan şantiyeye', 'urun_metin' => 'Kayseri, Ankara, Yozgat, Sivas ve İskenderun Payas’taki depolarımızdan Türkiye’nin her yerine.',
        'cta_baslik' => 'Fiyatı doğrudan satıştan alın', 'cta_metin' => 'Çap, tonaj ve teslim yerini yazın; satış ekibimiz WhatsApp üzerinden dönsün.',
        'b_fiyat' => '1', 'b_grafik' => '1', 'b_urun' => '1', 'b_hakkimizda' => '1', 'b_bulten' => '1', 'b_referans' => '1',
        'hak_baslik' => 'Türkiye’nin sağlam temellerinde biz varız', 'hak_gorsel' => 'kayseri-merkez.jpg',
        'hak_ozet' => 'Çeyrek asırdır demir çelik temin ediyor, zamanında teslim ediyor ve üretici ile inşaat sanayicisi arasında güçlü bir bağ kuruyoruz.',
        'hak_metin' => "Türkçelik; ticari, kamu, askeri, sosyal ve prestijli projelerin başlamasında önemli rol oynadı. Mamul temini ile doğru ve zamanında transferde temel lojistik güç oluşturdu.\n\nÜretici ile inşaat sanayicisi arasında güçlü bir bağ kurarak prensipli ve programa bağlı bir çalışma sistemi yürütüyoruz. Projelere başlangıç aşamasından itibaren güçlü finans yapımızla destek veriyoruz.",
        'hak_vizyon' => 'Kayseri merkezli firmamız, İç Anadolu başta olmak üzere tüm Türkiye’de kaliteden ödün vermeden demir çelik, inşaat ve lojistikte sektör liderliğini sürdürmeyi; ilerleyen yıllarda Türkiye sınırlarını aşarak dünya çapında sağlam temellere dayanan bir firma olmayı hedefler.',
        'hak_misyon' => "- Müşterilerimize yalnızca yapabileceğimiz sözü vermek\n- Beklentilere en uygun çözümü üretmek\n- Sürekli yüksek kalitede ve organize hizmet sunmak\n- İnsanlığa, çevreye ve evrensel değerlere karşı sorumluluğumuzu yerine getirmek",
        'hak_yasal' => "Yönetim Kurulu Başkanı: Dilek Kurnaz\nTaahhüt edilen sermaye: 60.000.000,00 TL\nÖdenmiş sermaye: 60.000.000,00 TL",
        'hak_filo' => 'filo.jpg',
        'fiyat_goster' => '1', 'fiyat_notu' => 'Fiyatlar piyasa referansıdır, bağlayıcı teklif değildir. Nakliye hariç, fabrika/depo teslim. Kesin fiyat miktar, teslim yeri ve ödeme koşuluna göre belirlenir.',
        'kaynak_notu' => 'Piyasa verisi: demirfiyatlari.com. Döviz: TCMB döviz satış kuru.',
        'varsayilan_bolge' => 'iskenderun', 'oto_cekim' => '1', 'cekim_araligi' => '60', 'sapma_siniri' => '25', 'son_deneme' => '0', 'son_guncelleme' => '',
        'kdv' => '20', 'tevkifat' => '5', 'tevkifat_sinir' => '12000', 'tir_ton' => '26', 'boy' => '12',
        'wa_mesaj' => 'Merhaba, web sitenizden ulaşıyorum. Güncel demir fiyatı almak istiyorum.', 'bildirim_eposta' => '',
        'kurulum' => date('Y-m-d H:i:s'),
    ];
    $ins('settings', ['k', 'v'], array_map(null, array_keys($set), array_values($set)));
    $ins('items', ['key', 'name', 'short', 'grp', 'unit', 'kdv', 'src_mt', 'src_tur', 'src_col', 'sort'], [
        ['d12', 'Nervürlü demir Ø12–Ø32', 'Ø12–Ø32', 'cubuk', 'TL', 'dahil', 1, '', 'Q12 mm ve Q32 mm arası', 1],
        ['d10', 'Nervürlü demir Ø10', 'Ø10', 'cubuk', 'TL', 'dahil', 1, '', 'Q10 mm', 2],
        ['d8', 'Nervürlü demir Ø8', 'Ø8', 'cubuk', 'TL', 'dahil', 1, '', 'Q8 mm', 3],
        ['kangal_n', 'Nervürlü kangal', 'Nerv. kangal', 'kangal', 'TL', 'dahil', 7, '', 'Fiyatı', 4],
        ['kangal_d', 'Düz kangal', 'Düz kangal', 'kangal', 'TL', 'dahil', 6, '', 'Fiyatı', 5],
        ['hasir', 'Çelik hasır', 'Çelik hasır', 'hasir', 'TL', 'hariç', 4, '', 'Fiyatı', 6],
        ['kutuk', 'Kütük', 'Kütük', 'hammadde', '$', 'hariç', 2, '', 'Fiyatı', 7],
        ['hurda_i', 'İthal hurda', 'İthal hurda', 'hammadde', '$', '', 3, 'İthal', 'İthal', 8],
        ['hurda_y', 'Yerli hurda', 'Yerli hurda', 'hammadde', 'TL', '', 3, 'Yerli', 'Yerli', 9],
        ['cevher', 'Demir cevheri', 'Cevher', 'hammadde', '$', '', 5, '', 'Fiyatı', 10],
        ['usd', 'Dolar', 'USD', 'doviz', '₺', '', null, '', '', 11],
        ['eur', 'Euro', 'EUR', 'doviz', '₺', '', null, '', '', 12],
    ]);
    $reg = [['Kayseri', 'manuel', null, 'Şantiye teslim'], ['Payas', 'manuel', null, 'Depo teslim'], ['İskenderun', 'oto', 5, ''], ['Ankara', 'oto', 1, ''], ['İstanbul', 'oto', 2, ''], ['İzmir', 'oto', 6, ''], ['Karabük', 'oto', 3, ''], ['Kırıkkale', 'oto', 10, ''], ['Samsun', 'oto', 9, ''], ['Sivas', 'oto', 7, ''], ['Gebze', 'oto', 4, ''], ['Biga', 'oto', 8, ''], ['Tekirdağ', 'oto', 11, ''], ['Bilecik', 'oto', 13, '']];
    $ins('regions', ['name', 'slug', 'mode', 'source_id', 'note', 'sort'], array_map(fn($r, $i) => [$r[0], slugify($r[0]), $r[1], $r[2], $r[3], $i + 1], $reg, array_keys($reg)));
    $ins('products', ['name', 'slug', 'summary', 'body', 'specs', 'image', 'item_key', 'sort'], [
        ['Nervürlü inşaat demiri', 'nervurlu-insaat-demiri', 'Ø8’den Ø32’ye kadar tüm çaplarda, boy demir.', "Betonarme yapıların ana donatısı olan nervürlü inşaat demirini Ø8 mm’den Ø32 mm’ye kadar tüm çaplarda depolarımızdan sevk ediyoruz.\n\nTonajı bilmiyorsanız metraj aracıyla adet ve metreden hesaplayabilir, çıkan listeyi doğrudan satış ekibimize gönderebilirsiniz.", "Çap aralığı: Ø8 – Ø32 mm\nStandart boy: 12 m\nSatış birimi: Ton", 'urun-4.jpg', 'd12', 1],
        ['Çelik hasır', 'celik-hasir', 'İstenilen ebatlarda, döşeme ve perde donatısı.', "Döşeme, perde ve saha betonlarında işçiliği azaltan çelik hasırı istenilen ebatlarda temin ediyoruz.\n\nHasırın ağırlığını tel çapı ve göz aralığından hesaplama aracımızla bulabilirsiniz.", "Ebat: Projeye göre\nTip: Q ve R tipi\nSatış birimi: Ton veya adet", 'urun-6.jpg', 'hasir', 2],
        ['Filmaşin (kangal) demir', 'filmasin-kangal-demir', 'Düz ve nervürlü kangal, etriye üretimine uygun.', 'Etriye, çiroz ve hasır üretiminde kullanılan düz ve nervürlü kangal demiri rulo halinde sevk ediyoruz.', "Tip: Düz ve nervürlü\nSatış şekli: Kangal\nSatış birimi: Ton", 'urun-2.jpg', 'kangal_n', 3],
        ['Etriye ve çiroz', 'etriye-ciroz', 'Kolon ve kiriş donatısı için hazır bükümlü.', 'Kolon, kiriş ve perde donatılarında kullanılan etriye ve çirozu projenizdeki ölçülere göre hazırlatıyoruz.', "Ölçü: Projeye göre\nSatış birimi: Ton", 'urun-5.jpg', '', 4],
        ['İnşaat (bağlama) teli', 'insaat-baglama-teli', 'Donatı bağlama işleri için tavlı tel.', 'Donatının şantiyede bağlanmasında kullanılan inşaat telini kangal halinde temin ediyoruz.', "Satış şekli: Kangal", 'urun-3.jpg', '', 5],
        ['Tel örgü', 'tel-orgu', 'Saha ve çevre güvenliği için.', 'Şantiye, arsa ve tesis çevrelerinin kapatılmasında kullanılan tel örgü ürünlerini istenen ölçülerde temin ediyoruz.', "Ebat: Talebe göre", 'urun-7.jpg', '', 6],
    ]);
    $ins('gallery', ['image', 'caption', 'sort'], [['kayseri-merkez.jpg', 'Kayseri merkez ve depo', 1], ['payas-depo.jpg', 'Payas depo', 2], ['filo.jpg', 'Sevkiyat araçlarımız', 3], ['depo-dis-1.jpg', 'Kayseri depo girişi', 4], ['kantar-1.jpg', 'Depo içi araç kantarı', 5], ['depo-dis-2.jpg', 'Kayseri depo, yan cephe', 6], ['depo-ic.jpg', 'Depo içi', 7], ['kantar-2.jpg', 'Kantar ve yükleme alanı', 8]]);
    $ins('refs', ['name', 'image', 'sort'], [['Ziraat Bankası', 'ref-ziraat.jpg', 1], ['Türkiye İş Bankası', 'ref-isbank.jpg', 2], ['Halkbank', 'ref-halkbank.jpg', 3], ['Aktif Bank', 'ref-aktifbank.jpg', 4]]);
    $a = 'Yeşilyurt Mahallesi İnşaat Malzemecileri Sitesi 2751 Sk. No:19/A Melikgazi / Kayseri';
    $ins('branches', ['name', 'address', 'phone', 'fax', 'email', 'map', 'image', 'sort'], [
        ['Merkez ve Kayseri Depo', $a, '0 352 231 11 02', '0 352 222 90 59', 'satis@turkcelik.com.tr', '38.8010412,35.6037503', 'kayseri-merkez.jpg', 1],
        ['Payas Depo', 'Yıldırım Beyazıt Mahallesi 305. Cadde No:5 Payas / Hatay', '0 352 231 11 03', '', 'payas@turkcelik.com.tr', 'Yıldırım Beyazıt Mahallesi 305. Cadde No:5 Payas Hatay', 'payas-depo.jpg', 2]]);
    $ins('reps', ['name', 'title', 'whatsapp', 'phone', 'is_default', 'sort'], [['Satış ve Pazarlama', 'Fiyat ve sipariş', '0530 345 08 87', '0 352 231 11 02', 1, 1]]);
    $ins('principles', ['title', 'body', 'sort'], [
        ['Başarma azmi', 'Demir çelik, lojistik ve inşaatta kalite standardını belirleyen, hep en iyi olmayı hedefleyen bir ekibiz. Bu noktaya gelmemizdeki en büyük güvencemiz bu azimdir.', 1],
        ['Müşteri odaklılık', 'Büyümenin yolu müşteri memnuniyetinden geçer. Müşterilerimizle yakın ilişki kurar, çıkabilecek sorunlara hemen çözüm bulur ve yanlarında oluruz.', 2],
        ['Dürüstlük', 'Çalışanlarımız, müşterilerimiz ve iş ortaklarımızla ilişkilerimizi şeffaf, uzun süreli ve kalıcı biçimde yürütürüz.', 3],
        ['Çevre ve iş güvenliği', 'İşi planlarken çevreye etkimizi en aza indirir, çalışanlarımızın sağlığını ve güvenliğini ilgili mevzuata uygun şekilde koruruz.', 4]]);
    $ins('facts', ['value', 'label', 'sort'], [['5', 'ilde depo: Kayseri, Ankara, Yozgat, Sivas, Hatay', 1], ['Ø8–Ø32', 'tüm çaplarda nervürlü demir', 2], ['60 milyon TL', 'ödenmiş sermaye', 3]]);
    $ins('pages', ['title', 'slug', 'body'], [['KVKK Aydınlatma Metni', 'kvkk', "Bu metin, web sitemizdeki teklif ve iletişim formları aracılığıyla paylaştığınız kişisel verilerin işlenmesine ilişkin olarak 6698 sayılı Kanun’un 10. maddesi kapsamında hazırlanmıştır.\n\n## Veri sorumlusu\n\nTürkçelik Metal Market Sanayi ve Ticaret A.Ş., $a\n\n## İşlenen veriler ve amaç\n\n- Ad soyad, firma, telefon, e-posta ve adres: talebinizi yanıtlamak ve teklif hazırlamak\n- Vergi dairesi ve numarası (isteğe bağlı): teklif ve fatura hazırlığı\n- Talep içeriği: ürün, miktar ve teslim koşullarını belirlemek\n\n## Hukuki sebep ve aktarım\n\nVerileriniz, bir sözleşmenin kurulması veya ifasıyla doğrudan ilgili olması ve meşru menfaat hukuki sebeplerine dayanarak işlenir. Yasal zorunluluklar dışında üçüncü kişilerle paylaşılmaz. WhatsApp bağlantısını kullandığınızda görüşme WhatsApp’ın kendi koşullarına tabidir.\n\n## Haklarınız\n\nKanun’un 11. maddesindeki haklarınıza ilişkin başvurularınızı satis@turkcelik.com.tr adresine veya posta adresimize iletebilirsiniz."]]);
}
