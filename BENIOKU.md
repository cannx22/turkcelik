# Türkçelik Metal Market

PHP 8 + SQLite. Ek paket veya derleme adımı yoktur.

## Bilgisayarda çalıştırma
`baslat.bat` dosyasına çift tıklayın. Site http://localhost:8080, yönetim http://localhost:8080/yonetim

## Coolify ile yayınlama
1. New Resource > Public Repository, repo adresi, dal `main`, Build Pack: **Docker Compose** (dosya `/docker-compose.yaml`).
2. Deploy. İlk açılışta içerik kurulur, fiyat geçmişi arka planda iner (birkaç dakika sürebilir).
3. Adres Domains alanında, ilk yönetici parolası Environment Variables içindeki `SERVICE_PASSWORD_ADMIN` değerindedir. Kullanıcı adı `admin`. Girince parolayı panelden değiştirin; değişkeni sonradan değiştirmek parolayı değiştirmez.
4. Veritabanı ve görseller `veri` ve `gorseller` kalıcı alanlarında durur, yeni sürümde silinmez. Fiyatlar saat başı kendiliğinden güncellenir.
5. turkcelik.com.tr bağlanana kadar site arama motorlarına kapalıdır.

## Klasik hostinge taşıma
1. PHP 8.0 veya üzeri; `pdo_sqlite`, `curl`, `mbstring`, `simplexml`, `fileinfo` eklentileri açık olmalı.
2. Eski sitenin yedeğini alın, ardından bu klasörün tamamını (gizli `.htaccess` dosyalarıyla) `public_html` içine yükleyin. `data/site.db` fiyat geçmişini, içerikleri ve kullanıcıları taşır.
3. `data` ve `uploads` klasörlerine yazma izni verin (755 veya 775).
4. `https://alanadi/data/site.db` adresinin **açılmadığını** doğrulayın (403 veya 404 vermeli).
5. Saatlik zamanlanmış görev ekleyin: `0 * * * * php /home/KULLANICI/public_html/cron.php`. Eklenmezse fiyatlar ziyaret geldikçe güncellenir.
6. Yönetim > Kullanıcılar bölümünden parolayı değiştirin.

Boş veritabanıyla sıfırdan kurulum: `php kur.php` (1 yıllık bölgesel, 2014'ten bugüne ortalama fiyatı indirir ve yönetici hesabı açar).

## Klasörler
- `app/market.php` fiyat motoru ve kaynaktan çekme, `app/views` sayfalar, `app/admin` yönetim paneli
- `data` veritabanı ve kayıtlar, `uploads` görseller

## TCD ve misafir ekranı

- `/tcd`: Türkçelik Demir Endeksi (TCD) tanıtımı ve hesaplama yöntemi. Metin panelde Ana sayfa araçları > TCD sayfası ve misafir ekranı bölümündedir.
- `/ekran`: televizyon ve projeksiyon için tam ekran TCD. F tuşu tam ekran, ok tuşları bölüm değiştirir. Karşılama yazısı ekranın kendi düğmelerinden girilir ve yalnızca o cihazda saklanır.
- Terminal ve misafir ekranı açık kaldıkça veriyi 5 dakikada bir kendileri tazeler.

## Çubuk istifi
- Ana sayfadaki istif `assets/js/istif.js` içinde WebGL2 ile çizilir, hazır görsel değildir; adet ve çapa göre anında dizilir (görselde en çok 700 çubuk). WebGL2 olmayan cihazda kesit görünümü açılır.
- Açma/kapama, başlık, ilk çap ve adet: Ana sayfa araçları.
