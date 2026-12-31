<p align="center"><img src="modules/security/email2fa/logo.png" width="72" alt=""></p>

# WHMCS için E-posta ile İki Aşamalı Doğrulama

Şifre doğru girildikten sonra kullanıcının e-posta adresine tek kullanımlık bir kod gönderir. Kod girilmeden oturum açılmaz.

WHMCS'in kendi iki aşamalı doğrulama sistemine eklenen bir güvenlik modülüdür. Müşteriler ve yöneticiler için ayrı ayrı açılır, yedek kod gibi WHMCS özellikleriyle birlikte çalışır. WHMCS dosyalarında değişiklik gerektirmez.

| Giriş ekranı | Gelen e-posta |
|---|---|
| <img src="docs/img/giris.png" width="350" alt="Şifreden sonra 6 haneli kodu isteyen giriş ekranı"> | <img src="docs/img/eposta.png" width="400" alt="Doğrulama kodunu ve isteğin geldiği IP adresini içeren e-posta"> |

<sub>Renkler kullandığınız temaya göre değişir.</sub>

## İçindekiler

- [Gereksinimler](#gereksinimler)
- [Kurulum](#kurulum)
- [Kullanım](#kullanım)
- [Ayarlar](#ayarlar)
- [E-posta metnini değiştirme](#e-posta-metnini-değiştirme)
- [Güvenlik](#güvenlik)
- [Sorun giderme](#sorun-giderme)
- [Test ortamında deneme](#test-ortamında-deneme)
- [Güncelleme ve kaldırma](#güncelleme-ve-kaldırma)
- [Geliştirme](#geliştirme)
- [Lisans](#lisans)

## Gereksinimler

- WHMCS 9.1.2 ve PHP 8.4 üzerinde geliştirildi ve denendi. Başka sürümlerde denenmedi.
- WHMCS'in e-posta gönderebiliyor olması gerekir. **Modülü açmadan önce bunu kontrol edin**, yoksa kodlar kullanıcılara ulaşmaz.

Müşteri ve yönetici girişi baştan sona denendi: yanlış, süresi dolmuş ve eski kod, yeniden gönderme, yedek kod, ayarları değiştirme ve doğrulamayı kapatma.

## Kurulum

Aşağıdaki örneklerde WHMCS `/var/www/whmcs` klasöründe ve dosyaların sahibi `whmcs` kullanıcısı. İkisini de kendi sunucunuza göre değiştirin.

**1. Modülü kopyalayın.** Bu deponun içindeyken:

```bash
cp -r modules/security/email2fa /var/www/whmcs/modules/security/
chown -R whmcs:whmcs /var/www/whmcs/modules/security/email2fa
```

SELinux açıksa (AlmaLinux, Rocky, RHEL) dosya etiketlerini de düzeltin:

```bash
restorecon -R /var/www/whmcs/modules/security/email2fa
```

**2. WHMCS'te açın.** Yönetici panelinde **Yapılandırma > Sistem Ayarları > İki Aşamalı Doğrulama** sayfasına gidin (İngilizce panelde *Configuration > System Settings > Two-Factor Authentication*).

1. **E-posta ile Kod** satırındaki **Activate** düğmesine basın.
2. Kimlerin kullanabileceğini işaretleyin: **Enable for use by Clients** müşteriler, **Enable for use by Administrative Users** yöneticiler içindir.
3. **Save** ile kaydedin. Bu pencereye sonradan aynı satırdaki **Configure** düğmesiyle dönebilirsiniz.

<img src="docs/img/ayarlar.png" width="480" alt="Modülün ayar penceresi: kimlerin kullanacağı, kod uzunluğu, geçerlilik süresi ve yeniden gönderme aralığı">

<sub>WHMCS bu sayfadaki bazı düğmeleri Türkçe panelde de İngilizce gösterir.</sub>

Veritabanı tablosu ve e-posta şablonları ilk kod istendiğinde kendiliğinden oluşur.

## Kullanım

### Müşteri olarak

1. Müşteri panelinde sağ üstteki **Hoş geldiniz** menüsünden **Güvenlik Ayarları**'nı açın.
2. İki Aşamalı Doğrulama bölümünde **Aktif Et**'e basın.
3. **E-posta ile Kod**'u seçip **Hemen Başla**'ya basın.
4. E-postanıza gelen kodu yazıp onaylayın. Bu adım, adresin gerçekten size ulaştığını doğrular.
5. Ekranda çıkan **yedek kodu** güvenli bir yere kaydedin. E-postanıza ulaşamazsanız bununla girersiniz.

<img src="docs/img/secim.png" width="480" alt="Doğrulama yöntemi seçim penceresi, E-posta ile Kod seçili">

Sonraki girişlerde şifreden sonra kod sorulur. Kod gelmezse **Yeniden gönder** bağlantısı yeni bir kod yollar, eski kod o anda geçersiz olur.

### Yönetici olarak

1. Yönetici panelinde **Hesabım** sayfasını açın.
2. **İki Aşamalı Doğrulama** satırında **Aktif etmek için tıklayın** bağlantısına basın.
3. **E-posta ile Kod**'u seçin, gelen kodu onaylayın ve yedek kodunuzu saklayın.

<img src="docs/img/yonetici-giris.png" width="320" alt="Yönetici giriş ekranında kod kutusu, yeniden gönderme ve yedek kod bağlantısı">

> [!TIP]
> Birden fazla yönetici varsa önce tek bir hesapta açın. E-posta ayarı sonradan bozulursa kod gelmez, bu yüzden yedek kodu saklayın ve [kurtarma adımını](#yönetici-panele-giremiyor) bilin.

### Yalnızca müşteriler için kullanmak

Ayrı bir modül gerekmez. Ayar penceresinde **Enable for use by Administrative Users** kutusunu boş bırakın: yönetici girişi eskisi gibi yalnızca şifreyle çalışır, kod sorulmaz.

- Kutu işaretliyken de kod yalnızca doğrulamayı kendi hesabında açmış yöneticiye sorulur.
- Kutuyu sonradan kaldıracaksanız, doğrulamayı açmış yöneticiler önce **Hesabım** sayfasından kapatsın.

### Herkese zorunlu kılmak

Aynı ayar sayfasının altındaki **Global Two-Factor Authentication Settings** bölümünde iki seçenek vardır:

- **Force Client Users to enable Two Factor Authentication on Next Login**: müşteriler için
- **Force Administrative Users to enable Two Factor Authentication on Next Login**: yöneticiler için

İşaretlediğiniz gruptakiler bir sonraki girişlerinde kurulum yapmak zorunda kalır. Bu seçenekler WHMCS'e aittir, ayrıntısı [WHMCS belgelerinde](https://docs.whmcs.com/9-1/system/authentication/authentication-tutorials/require-2fa/).

## Ayarlar

**Configure** penceresindeki üç alan boş bırakılabilir. Sınırların dışındaki sayılar en yakın sınıra çekilir.

| Ayar | Varsayılan | En az | En çok |
|---|---|---|---|
| Kod uzunluğu (hane) | 6 | 6 | 8 |
| Geçerlilik süresi (dakika) | 10 | 2 | 30 |
| Yeniden gönderme aralığı (saniye) | 60 | 30 | 600 |

## E-posta metnini değiştirme

Metinler **Yapılandırma > Sistem Ayarları > E-Posta Şablonları** altındadır:

| Şablon | Kime gider |
|---|---|
| `Email Two-Factor Code` | Müşteri tarafındaki kullanıcılar |
| `Admin Email Two-Factor Code` | Yöneticiler |

Şablonlar ilk kod istendikten sonra listede görünür. Kullanabileceğiniz alanlar:

| Alan | İçerik |
|---|---|
| `{$twofactor_code}` | Kod. **Zorunludur**, silinirse e-posta gönderilmez ve giriş yapılamaz |
| `{$twofactor_minutes}` | Kodun kaç dakika geçerli olduğu |
| `{$twofactor_ip}` | Girişi deneyen IP adresi |

Şablonların adını değiştirmeyin, modül onları adından bulur.

## Güvenlik

- Kod veritabanında açık hâliyle değil, özet (hash) olarak tutulur. E-posta geçmişine de kaydedilmez.
- Kod yalnızca istendiği tarayıcı oturumunda ve tek bir kez çalışır.
- E-posta yalnızca hesabın kendi adresine gider. Şablona eklenen kopya (CC, BCC) alıcıları yok sayılır.
- Ekranda adresin yalnızca ilk harfi ve alan adı görünür.

| Sınır | Değer |
|---|---|
| Bir kod için deneme | 5 |
| Bir hesap için saatte yanlış kod | 15 |
| Bir hesap için saatte e-posta | 10 |

Bunlara ek olarak WHMCS'in kendi koruması da çalışır: üst üste yanlış kod giren IP adresi geçici olarak yasaklanır.

### Neyi korumaz?

- **E-posta kutusu ele geçirilmişse** bu yöntem korumaz, çünkü saldırgan hem şifreyi sıfırlayabilir hem de kodu okuyabilir. Yöneticiler gibi kritik hesaplarda WHMCS'in uygulama tabanlı yöntemi (*Zamana Dayalı Belirteçler*) daha güçlüdür. İki yöntem aynı anda açık olabilir, kullanıcı birini seçer.
- WHMCS API'sindeki `CreateSsoToken` ile üretilen giriş bağlantıları kod sormaz. API anahtarlarınızı buna göre koruyun.

## Sorun giderme

### Kod gelmiyor

1. Spam klasörüne bakın.
2. WHMCS'in etkinlik günlüğünde (Activity Log) `Email 2FA:` ile başlayan satırları arayın. Gönderim hatasının sebebi orada yazar.
3. `the e-mail template does not contain {$twofactor_code}` yazıyorsa şablondan kod alanı silinmiştir, geri ekleyin.
4. Hata yoksa e-posta ayarlarını kontrol edin: **Yapılandırma > Sistem Ayarları > Genel Ayarlar > E-posta**.

### "Son bir saatte çok fazla deneme yapıldı"

Saatlik sınırlardan biri dolmuştur. En fazla bir saat sonra kendiliğinden açılır.

### Müşteri hesabına giremiyor

Önce giriş ekranındaki **Yedek Kodu kullanarak Giriş yap** bağlantısını denesin. Yedek kodu yoksa yönetici panelinde **Müşteriler > Kullanıcıları Yönet** bölümünden o kullanıcının iki aşamalı doğrulamasını kapatabilirsiniz.

### Yönetici panele giremiyor

Yedek kodunuz varsa giriş ekranındaki **Login using Backup Code** bağlantısını kullanın. Yedek kod tek kullanımlıktır, girince ekranda yenisi verilir, onu da kaydedin.

Yedek kodunuz yoksa önce veritabanını yedekleyin, sonra bu komutla yalnızca o yöneticinin iki aşamalı doğrulamasını kapatın:

```sql
UPDATE tbladmins SET authmodule = '', authdata = '' WHERE username = 'yonetici_adi';
```

Hesap yeniden yalnızca şifreyle açılır. Bu, [WHMCS'in kendi önerdiği](https://docs.whmcs.com/9-1/system/authentication/authentication-tutorials/log-in-without-a-backup-code/) yoldur. Girdikten sonra doğrulamayı yeniden kurun.

## Test ortamında deneme

Gerçek adreslere e-posta göndermeden denemek için [Mailpit](https://mailpit.axllent.org/) kullanabilirsiniz. Gelen her e-postayı yakalar ve tarayıcıda gösterir:

```bash
docker run -d --name mailpit --restart unless-stopped \
  -p 127.0.0.1:8025:8025 -p 127.0.0.1:1025:1025 axllent/mailpit
```

WHMCS'te posta sağlayıcısını SMTP yapın: sunucu `127.0.0.1`, port `1025`, şifreleme yok, kullanıcı adı ve şifre boş. E-postalar `http://localhost:8025` adresinde görünür.

- WHMCS başka bir makinedeyse `1025` için `127.0.0.1` yerine o makinenin ulaşabildiği yerel ağ adresini yazın. Mailpit'i internete açmayın, kodlar dahil bütün e-postalar şifresiz görünür.
- SELinux bağlantıyı engelliyorsa: `setsebool -P httpd_can_network_connect 1`

> [!WARNING]
> Bu ayar açıkken WHMCS'in **bütün** e-postaları Mailpit'e gider. Canlı sistemde kullanmayın.

## Güncelleme ve kaldırma

**Güncelleme:** Yeni dosyaları [kurulumdaki](#kurulum) komutlarla üstüne kopyalayın. Ayarlar, şablonlar ve kullanıcıların seçimi veritabanında olduğu için korunur.

**Kaldırma:** Sıra önemlidir.

1. **Önce modülü WHMCS'in İki Aşamalı Doğrulama sayfasından kapatın.** Modülü kullanan hesaplar artık yalnızca şifreyle girer.
2. Sonra klasörü silin: `modules/security/email2fa`

> [!CAUTION]
> Modül açıkken klasörü silerseniz bu yöntemi kullananlar giriş yapamaz: WHMCS kod sormaya devam eder ama kod kutusu çıkmaz. Klasörü geri koymak sorunu çözer.

İz kalmasın isterseniz iki e-posta şablonunu ve `mod_email2fa_codes` tablosunu da silebilirsiniz. Tabloda yalnızca kısa ömürlü kod kayıtları bulunur.

## Geliştirme

```
modules/security/email2fa/
├── email2fa.php        WHMCS'in çağırdığı fonksiyonlar
├── lib/EmailCode.php   Kod üretme, gönderme, doğrulama ve sınırlar
├── lang/               Türkçe ve İngilizce metinler
├── whmcs.json          Modül bilgisi
└── logo.png
```

- WHMCS dili Türkçe ise metinler Türkçe, diğer bütün dillerde İngilizce görünür. Yeni dil için `lang/` içine dosya ekleyin ve `EmailCode::words()` içindeki dil seçimini genişletin.
- Deneme ve e-posta sınırları `EmailCode` sınıfının başındaki sabitlerdedir.

## Lisans

[MIT + Commons Clause](LICENSE). Kısaca:

- **Serbest:** Ücretsiz kullanmak, değiştirmek ve ücretsiz paylaşmak. Müşterilerine ücretli hizmet veren firmalar da kendi WHMCS'lerinde kullanabilir.
- **Yasak:** Modülü ya da değerini esas olarak bu modülden alan bir ürün veya hizmeti satmak.
- **Koşul:** Paylaşırken lisans metni ve telif satırı korunmalıdır.

Bu özet bilgi içindir, bağlayıcı olan [LICENSE](LICENSE) dosyasındaki metindir.
