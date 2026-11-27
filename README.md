# e-İmza Kurulum Yardımcısı

`eimza.kolaybilisim.com` üzerinde yayınlanan, Sağlık Bakanlığı sistemlerine
(ÜTS, MBYS, Reçetem) e-imza ile giriş için gereken bileşenleri (kart sürücüsü +
imzalayıcı) kullanıcının seçimine göre kuran bir kurulum betiği üreten site.

## Dizin yapısı

```
public/            -> web/ docroot'una rsync edilen her şey
  index.php         sihirbaz arayüzü
  generate.php      seçimlere göre betik üretir (ps1/bat/sh/raw)
  api/manifest.php  providers.json'u JSON olarak servis eder
  assets/           css/js + logos/ (sağlayıcı logoları, yerel barındırılır)
  templates/        *.tpl betik şablonları (nginx tarafında doğrudan erişime kapalı)
  data/providers.json  TEK kaynak: sağlayıcı × kart × platform × resmi indirme URL'si
scripts/
  deploy.sh         public/ içeriğini web/ köküne rsync eder
  pull-release.sh   GitHub'dan en son release tag'ini çeker, değiştiyse deploy.sh'i çalıştırır
```

`public/data/providers.json` ve `public/templates/*` nginx tarafında
`.json`/`.tpl` uzantılarına doğrudan erişim engellendiği için güvenlidir;
sadece `generate.php` ve `api/manifest.php` üzerinden okunur.

## Sihirbaz akışı

3 ayrı sayfa (kaydırma gerekmeden): (1) platform — Windows 32/64-bit veya
macOS Intel/Apple Silicon, (2) sağlayıcı — kart/yazılım seçimi sağlayıcıya
göre otomatik belirlenir (bir sağlayıcının birden fazla kart/çip seçeneği
varsa — örn. eskiden E-Tuğra'da AKİS/SafeSign — ayrı sorulmak yerine ikisi de
listeye eklenip `optional: true` ile işaretlenir, kullanıcı hangisine
sahipse çalışır), (3) sonuç — indirilebilir dosya veya kopyala-yapıştır komut.

## Platformlar

Gerçek dünyadaki ayrım Windows 7/8/10/11 sürümleri arasında değil, **32-bit/
64-bit** arasında; macOS'ta ise **Intel/Apple Silicon** arasında (bkz.
`manifest.platforms`). Her `cards[].components` nesnesi dört sabit platform
anahtarı kullanır: `win32`, `win64`, `mac_intel`, `mac_arm`.

## Bileşen `installerType` değerleri

- `exe` / `msi` — doğrudan indirilip çalıştırılır; `silentArgs` varsa sessiz kurulur.
- `zip` — indirilip açılır, içindeki `.exe`/`.msi` (Windows) veya `.pkg`/`.app`
  (macOS) otomatik bulunup kurulur.
- `dmg` (sadece macOS) — bağlanır (`hdiutil attach`), içindeki `.pkg`/`.app`
  kurulur/`  /Applications`'a kopyalanır, sonra ayrılır.
- `page` — sağlayıcının indirme sayfası **JavaScript ile dolduruluyorsa** veya
  kart okuyucu modeline göre değişen çoklu seçenek varsa kullanılır; betik
  otomatik indirme yapmaz, sayfayı tarayıcıda açar ve kullanıcıyı manuel
  adıma yönlendirir.

## Yeni sağlayıcı/kart eklemek

`public/data/providers.json` içine yeni bir `providers[]` (logo için
`public/assets/logos/<id>.png` eklenmeli) veya `cards[]` girdisi eklemek
yeterli — kod değişikliği gerekmez. Her bileşen için **resmi** indirme URL'si,
kurulum tipi ve varsa sessiz kurulum parametresi (`silentArgs`) belirtilir.
Dinamik/JS-render edilen indirme sayfaları için `installerType: "page"`
kullanılıp kullanıcı manuel adıma yönlendirilir — kırılgan/geçici asset ID'li
URL'leri doğrudan bağlamaktan kaçınılır.

## Yayınlama akışı

1. Değişiklikler GitHub'a push edilir, bir release tag'i oluşturulur (örn. `v1.1.0`).
2. ISPConfig cron job'u (bu site için, kullanıcı `web23`):
   ```
   */30 * * * * /var/www/clients/client1/web23/private/eimza-repo/scripts/pull-release.sh >> /var/www/clients/client1/web23/log/eimza-deploy.log 2>&1
   ```
3. `pull-release.sh` yeni tag varsa `deploy.sh`'i çağırır, `web/` güncellenir.

Manuel dağıtım: `scripts/deploy.sh` doğrudan çalıştırılabilir (mevcut git
checkout'u, tag'den bağımsız olarak yayınlar).

## Güvenlik notları

- `generate.php` tüm girdileri (`provider`, `card`, `platform`, `format`) manifestteki
  id'lere karşı whitelist ile doğrular; serbest metin asla üretilen betiğe
  gömülmez (komut enjeksiyonu riski yok).
- Hiçbir kurulum dosyası (ArkSigner, AKİS sürücüsü vb.) bu sunucuda
  barındırılmaz; betikler her zaman üreticinin resmi adresinden indirir.
