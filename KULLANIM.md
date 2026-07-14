# ZOOM RENT A CAR — Kullanım Kılavuzu

## Hostinger'a Yükleme (Adım Adım)

1. Hostinger hesabında **hPanel → Web Sitesi → Dosya Yöneticisi**'ni aç (veya FTP kullan).
2. `public_html` klasörünün içine bu projedeki **TÜM dosya ve klasörleri** yükle — `admin`, `assets`, `data`, `templates`, `uploads` klasörleri ve kökteki tüm `.php` dosyaları ile `.htaccess` dahil. **Evet, admin paneli de sitenin parçasıdır ve birlikte yüklenir.**
   - İpucu: Tüm klasörü bilgisayarında ZIP yap → Dosya Yöneticisi'nde yükle → sağ tık "Extract" ile aç. Çok daha hızlıdır.
3. **hPanel → Gelişmiş → PHP Yapılandırması**'ndan PHP sürümünü **8.1 veya üzeri** seç ve `pdo_sqlite` ile `gd` eklentilerinin açık olduğundan emin ol (Hostinger'da varsayılan olarak açıktır).
4. Siteni tarayıcıda aç — veritabanı otomatik kurulur.
5. **hPanel → Güvenlik → SSL**'den ücretsiz SSL kur, sonra `.htaccess` içindeki HTTPS yönlendirme satırlarının başındaki `#` işaretlerini kaldır (aşağıda anlatılıyor).

> Not: `data` ve `uploads` klasörlerinin yazılabilir olması gerekir. Hostinger'da otomatiktir; sorun olursa Dosya Yöneticisi'nden bu iki klasöre 755 izni ver.

## Admin Paneli — Özel Giriş Linki 🔐

Güvenlik için giriş sayfası yalnızca **özel linkle** açılır. `siteadresin.com/admin/` adresini deneyen herkes 404 (sayfa yok) görür.

- **Özel link:** `siteadresin.com/admin/?key=XXXXXXXX` — anahtar ilk açılışta otomatik oluşturulur.
- Linki panelde **Ayarlar → رابط الدخول الخاص** bölümünde görebilir, kopyalayabilir ve yenileyebilirsin. **Yer imlerine (favorilere) ekle!**
- Anahtarı kaybedersen: `data/site.db` içindeki `settings` tablosunda `admin_key` satırında yazar (SQLite görüntüleyici ile açılır) — ya da bana sorarsın.
- **Kullanıcı adı:** `admin` / **Şifre:** `zoom2026`

⚠️ **İlk girişten sonra mutlaka Ayarlar > Giriş Bilgileri bölümünden şifreni değiştir!**

## İlk Yapılacaklar

1. **Ayarlar** → WhatsApp numaranı gir (ülke koduyla, örn: `905321234567`)
2. **Ayarlar** → Telefon, e-posta, adres bilgilerini güncelle
3. **Araçlar** → Örnek araçları düzenle veya sil, kendi araçlarını ekle
4. Araç görsellerini yükle (ideal 1792×2390 px, farklı ölçüler de otomatik uyar)

## Panelden Yapabileceklerin

| Bölüm | Ne yapar |
|---|---|
| Araçlar | Araç ekle/düzenle/sil, durumu değiştir (Müsait / Kiralandı / Gizli) |
| Kampanyalar | Ana sayfadaki banner alanını yönet (görsel + başlık + açıklama) |
| Güven Alanları | "Neden Biz" kutucuklarını düzenle |
| SEO Sayfaları | Google için özel sayfalar (başlık, meta, içerik) |
| Kategoriler | Filtre çiplerini yönet (Ekonomik, SUV, Lüks...) |
| Ayarlar | WhatsApp, iletişim, para birimi, footer yazısı, şifre |

## Araç Durumları

- **Müsait** → sitede yeşil "Available" etiketiyle görünür
- **Kiralandı** → sitede kalır ama kırmızı "Currently Unavailable" etiketi alır
- **Gizli** → sitede hiç görünmez

## Intro Video (Açılış Videosu)

Ana sayfada tam ekran açılış videosu oynatmak için video dosyanı `assets` klasörüne şu adlardan biriyle koy (öncelik sırası): `intro.mp4` → `intro.webm` → `intro.mov`

- Video otomatik, sessiz başlar; **6.51. saniyede** durur ve "انطلق الآن" butonu çıkar. Butona basınca devam eder, bitince site açılır.
- Durma saniyesini değiştirmek için: `index.php` içinde `PAUSE_TIME = 6.51` değerini düzenle.
- iPhone videoları (.MOV) Safari'de çalışır ama Chrome/Android'de çalışmayabilir. En garantisi videoyu **MP4 (H.264)**'e çevirmek — ücretsiz: cloudconvert.com veya handbrake.fr
- Videoyu kaldırmak istersen dosyayı assets klasöründen silmen yeterli; site normal açılır.

## Diller

Site İngilizce ve Arapça'dır (Arapça sağdan sola otomatik). Panelde her içerik için EN ve AR alanları yan yanadır. AR alanını boş bırakırsan o içerik Arapça sayfada İngilizce gösterilir. Tarayıcısı Arapça olan ziyaretçilere site otomatik Arapça açılır.

## Görsel Yükleme (Otomatik Kırpma + Sıkıştırma)

- Panelde herhangi bir görsel seçtiğinde **kırpma editörü** otomatik açılır: araç fotoğrafları dikey (3:4), banner geniş, rozet kare kırpılır. "استخدام بدون قصّ" ile kırpmadan da geçebilirsin.
- Sunucu her görseli otomatik **WebP'ye çevirir ve 1600px'e küçültür** — 6MB'lık telefon fotoğrafı ~100-200KB olur. Hiçbir şey yapmana gerek yok.

## SEO

- `siteadresin.com/sitemap.xml` ve `robots.txt` otomatik oluşur. Site yayına girince sitemap'i [Google Search Console](https://search.google.com/search-console)'a ekle.
- Araç sayfalarında fiyatlı ürün verisi, SSS sayfasında FAQ verisi (Google zengin sonuçları) otomatik eklidir.
- WhatsApp'ta paylaşılan linklerde araç fotoğrafı önizlemesi otomatik çıkar.

## Analitik (İsteğe Bağlı)

Ayarlar → **Google Analytics (GA4)** alanına `G-XXXXXXXXXX` ölçüm kimliğini girersen ziyaretçi takibi başlar; WhatsApp butonuna her tıklama `whatsapp_click` olayı olarak kaydedilir (hangi aracın müşteri getirdiğini görürsün).

## Yedekleme

Ayarlar sayfasının altındaki **"Yedek İndir"** butonu tüm veritabanını tek dosya olarak indirir. Düzenli olarak indirip sakla. `uploads` klasörünü de arada FTP ile yedekle.

## HTTPS (SSL)

Hosting panelinden ücretsiz SSL (Let's Encrypt) kur, sonra `.htaccess` dosyasındaki şu iki satırın başındaki `#` işaretlerini kaldır:

```
# RewriteCond %{HTTPS} !=on
# RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
```

## Açılış Videosu Tekrarı

Intro videosu aynı ziyaretçiye **30 dakikada bir** gösterilir (her sayfa yenilemede değil). Süreyi değiştirmek için `index.php` içindeki `REPLAY_AFTER_MIN = 30` değerini düzenle.
