<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>e-İmza Kurulum Yardımcısı | Kolay Bilişim</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="shell">
  <header class="hero">
      <h1>e-İmza Kurulum Yardımcısı</h1>
      <p>ÜTS, MBYS, Reçetem gibi Sağlık Bakanlığı sistemlerine e-imza ile giriş
         yapamıyor musunuz? Sağlayıcınızı, kartınızı ve bilgisayarınızın türünü
         seçin — gerekli sürücü ve imzalama yazılımını kuran bir betik hazırlayalım.</p>
  </header>

  <main id="app">
    <p id="status" class="status">Yükleniyor...</p>

    <div id="wizard" hidden>

      <section class="step" data-step="provider">
        <h2><span class="step-num">1</span> E-imza sağlayıcınız</h2>
        <div id="provider-grid" class="card-grid"></div>
      </section>

      <section class="step" data-step="card" hidden>
        <h2><span class="step-num">2</span> Kartınız / yazılımınız</h2>
        <div id="card-grid" class="pill-grid"></div>
      </section>

      <section class="step" data-step="platform" hidden>
        <h2><span class="step-num">3</span> Bilgisayarınızın türü</h2>
        <div class="platform-group">
          <p class="platform-group-label">Windows</p>
          <div class="pill-grid" data-group="windows"></div>
        </div>
        <div class="platform-group">
          <p class="platform-group-label">macOS</p>
          <div class="pill-grid" data-group="macos"></div>
        </div>
        <button class="link-btn" id="toggle-help" type="button">Hangisini seçeceğimi bilmiyorum</button>
        <div class="help-box" id="platform-help" hidden>
          <p><strong>Windows:</strong> Başlat menüsü → Ayarlar → Sistem → Hakkında sayfasında
             "Sistem türü" yazısına bakın: "64 bit işletim sistemi" veya "32 bit işletim sistemi" yazar.</p>
          <p><strong>macOS:</strong> Elma menüsü → Bu Mac Hakkında'da işlemci olarak
             "Apple M1/M2/M3/M4..." yazıyorsa Apple Silicon, "Intel" yazıyorsa Intel'i seçin.</p>
        </div>
      </section>

      <section class="step" data-step="result" hidden>
        <h2><span class="step-num">4</span> Kurulum</h2>
        <div id="components-preview"></div>

        <div class="actions" id="os-windows-actions" hidden>
          <a class="btn btn-primary" id="dl-bat">.bat indir (çift tıkla çalıştır)</a>
          <a class="btn" id="dl-ps1">.ps1 indir</a>
          <button class="btn btn-ghost" id="copy-cmd-windows" type="button">PowerShell komutunu kopyala</button>
        </div>

        <div class="actions" id="os-macos-actions" hidden>
          <a class="btn btn-primary" id="dl-sh">.sh indir</a>
          <button class="btn btn-ghost" id="copy-cmd-macos" type="button">Terminal komutunu kopyala</button>
        </div>

        <p class="hint">Betik, bileşenleri her zaman üreticinin <strong>resmi</strong> adresinden indirir;
           hiçbir kurulum dosyası bizim sunucumuzda barındırılmaz.</p>
      </section>

    </div>
  </main>

  <footer class="site-footer">
      <p>Kolay Bilişim — <a href="https://kolaybilisim.com">kolaybilisim.com</a></p>
  </footer>
</div>

<script src="/assets/app.js"></script>
</body>
</html>
