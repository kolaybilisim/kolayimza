<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>e-İmza Kurulum Yardımcısı | Kolay Bilişim</title>
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body>
<div class="shell">
  <header class="hero">
      <img class="hero-logo" src="/assets/kolaybilisim-logo.png" alt="Kolay Bilişim">
  </header>

  <main id="app">
    <p id="status" class="status">Yükleniyor...</p>

    <div id="wizard" hidden>

      <ol class="stepper" id="stepper">
        <li data-step="1" class="active"><span class="step-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 4h18a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1h-7v2h3v2H7v-2h3v-2H3a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z"/></svg></span>Bilgisayar</li>
        <li data-step="2"><span class="step-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 9.7 8 11 4.6-1.3 8-6 8-11V5l-8-3zm-1 14-4-4 1.4-1.4L11 13.2l4.6-4.6L17 10l-6 6z"/></svg></span>Sağlayıcı</li>
        <li data-step="3"><span class="step-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 20h14v-2H5v2zm7-18v10.2L8.4 8.6 7 10l5 5 5-5-1.4-1.4L13 12.2V2h-2z"/></svg></span>Kurulum</li>
      </ol>

      <!-- SAYFA 1: Platform -->
      <section class="page active" data-page="1">
        <p class="intro">ÜTS, MBYS, Reçetem gibi Sağlık Bakanlığı sistemlerine e-imza ile giriş
           yapamıyor musunuz? 3 adımda gerekli her şeyi kuran bir betik hazırlayalım.</p>
        <div class="platform-group">
          <p class="platform-group-label">Windows</p>
          <div class="pill-grid pill-grid-lg" data-group="windows"></div>
        </div>
        <div class="platform-group">
          <p class="platform-group-label">macOS</p>
          <div class="pill-grid pill-grid-lg" data-group="macos"></div>
        </div>
        <button class="link-btn" id="toggle-help" type="button">Hangisini seçeceğimi bilmiyorum</button>
        <button class="link-btn" id="have-code" type="button">Destek kodum var</button>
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
        <div id="provider-grid" class="card-grid"></div>
        <div id="card-step" hidden>
          <p class="platform-group-label">Kartınız / yazılımınız</p>
          <div id="card-grid" class="pill-grid"></div>
        </div>
      </section>

      <!-- SAYFA 3: Sonuç -->
      <section class="page" data-page="3">
        <div class="code-box" id="code-box" hidden>
          <span>Destek kodunuz: <strong id="code-value"></strong></span>
          <button type="button" class="code-copy" id="code-copy">kopyala</button>
        </div>
        <div id="components-preview"></div>

        <div class="actions" id="os-windows-actions" hidden>
          <a class="btn btn-primary btn-block" id="dl-bat"></a>
          <div class="actions-row">
            <a class="btn btn-outline" id="dl-ps1">.ps1 indir</a>
            <button class="btn btn-outline" id="copy-cmd-windows" type="button"></button>
          </div>
        </div>

        <div class="actions" id="os-macos-actions" hidden>
          <a class="btn btn-primary btn-block" id="dl-sh"></a>
          <div class="actions-row">
            <button class="btn btn-outline" id="copy-cmd-macos" type="button"></button>
          </div>
        </div>

        <p class="hint">Betik, listedeki her bileşeni kurmaya/güncellemeye çalışır ve
           bunları her zaman üreticinin <strong>resmi</strong> adresinden indirir;
           hiçbir kurulum dosyası bizim sunucumuzda barındırılmaz.</p>
      </section>

      <nav class="wizard-nav" id="wizard-nav">
        <button type="button" class="btn btn-outline" id="nav-back">&larr; Geri</button>
      </nav>

    </div>
  </main>

  <footer class="site-footer">
      <a href="https://kolaybilisim.com">kolaybilisim.com</a> · © 2026 Kolay Bilişim
      <span class="privacy">· Destek için seçimleriniz ve kurulum sonucu 90 gün saklanır; kişisel veri tutulmaz.</span>
  </footer>
</div>

<div class="modal-backdrop" id="modal" hidden>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="modal-icon" id="modal-icon"></div>
    <h2 id="modal-title"></h2>
    <p id="modal-text"></p>
    <input type="text" class="modal-input" id="modal-input" maxlength="12" autocomplete="off" placeholder="XXXX-XXXX" hidden>
    <p class="modal-error" id="modal-error" hidden></p>
    <pre class="modal-code" id="modal-code" hidden></pre>
    <button type="button" class="btn btn-primary btn-block" id="modal-ok">Tamam</button>
  </div>
</div>

<script src="/assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</body>
</html>
