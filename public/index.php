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
      <img class="hero-logo" src="/assets/kolaybilisim-logo.png" alt="Kolay Bilişim">
      <p>ÜTS, MBYS, Reçetem gibi Sağlık Bakanlığı sistemlerine e-imza ile giriş
         yapamıyor musunuz? 3 adımda gerekli her şeyi kuran bir betik hazırlayalım.</p>
  </header>

  <main id="app">
    <p id="status" class="status">Yükleniyor...</p>

    <div id="wizard" hidden>

      <ol class="stepper" id="stepper">
        <li data-step="1" class="active">Bilgisayar</li>
        <li data-step="2">Sağlayıcı</li>
        <li data-step="3">Kurulum</li>
      </ol>

      <!-- SAYFA 1: Platform -->
      <section class="page active" data-page="1">
        <h2>Bilgisayarınızın türü nedir?</h2>
        <div class="platform-group">
          <p class="platform-group-label">Windows</p>
          <div class="pill-grid pill-grid-lg" data-group="windows"></div>
        </div>
        <div class="platform-group">
          <p class="platform-group-label">macOS</p>
          <div class="pill-grid pill-grid-lg" data-group="macos"></div>
        </div>
        <button class="link-btn" id="toggle-help" type="button">Hangisini seçeceğimi bilmiyorum</button>
        <div class="help-box" id="platform-help" hidden>
          <p><strong>Windows:</strong> Başlat → Ayarlar → Sistem → Hakkında sayfasında
             "Sistem türü" yazısına bakın: "64 bit işletim sistemi" veya "32 bit işletim sistemi" yazar.
             Bilmiyorsanız 64-bit'i deneyin, çoğu güncel bilgisayar 64-bit'tir.</p>
          <p><strong>macOS:</strong> Elma menüsü → Bu Mac Hakkında'da işlemci olarak
             "Apple M1/M2/M3/M4..." yazıyorsa Apple Silicon, "Intel" yazıyorsa Intel'i seçin.</p>
        </div>
      </section>

      <!-- SAYFA 2: Sağlayıcı -->
      <section class="page" data-page="2">
        <button class="back-btn" data-back="1" type="button">&larr; Geri</button>
        <h2>E-imza sağlayıcınız hangisi?</h2>
        <div id="provider-grid" class="card-grid"></div>
        <div id="card-step" hidden>
          <p class="platform-group-label">Kartınız / yazılımınız</p>
          <div id="card-grid" class="pill-grid"></div>
        </div>
      </section>

      <!-- SAYFA 3: Sonuç -->
      <section class="page" data-page="3">
        <button class="back-btn" data-back="2" type="button">&larr; Geri</button>
        <h2>Kurulum</h2>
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

        <p class="hint">Betik, listedeki her bileşeni kurmaya/güncellemeye çalışır ve
           bunları her zaman üreticinin <strong>resmi</strong> adresinden indirir;
           hiçbir kurulum dosyası bizim sunucumuzda barındırılmaz.</p>
      </section>

    </div>
  </main>

  <footer class="site-footer">
      <a href="https://kolaybilisim.com">kolaybilisim.com</a> · © 2026 Kolay Bilişim
  </footer>
</div>

<script src="/assets/app.js"></script>
</body>
</html>
