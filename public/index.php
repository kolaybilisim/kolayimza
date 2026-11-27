<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>e-İmza Kurulum Yardımcısı | Kolay Bilişim</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <h1>e-İmza Kurulum Yardımcısı</h1>
    <p>ÜTS, MBYS, Reçetem gibi Sağlık Bakanlığı sistemlerine e-imza ile giriş yapamıyor musunuz?
       Sağlayıcınızı ve kartınızı seçin, gerekli bileşenleri (sürücü + imzalayıcı) sizin için
       otomatik kuran bir betik hazırlayalım.</p>
</header>

<main id="app">
    <p id="status">Yükleniyor...</p>

    <div id="wizard" hidden>
        <section class="step">
            <label for="provider">1. E-imza sağlayıcınız</label>
            <select id="provider"></select>
        </section>

        <section class="step">
            <label for="card">2. Akıllı kartınız</label>
            <select id="card"></select>
        </section>

        <section class="step">
            <label for="os">3. İşletim sisteminiz</label>
            <select id="os">
                <option value="windows">Windows</option>
                <option value="macos">macOS</option>
            </select>
        </section>

        <section class="step" id="components-preview"></section>

        <section class="step actions" id="os-windows-actions">
            <a class="btn btn-primary" id="dl-bat">.bat indir (çift tıkla çalıştır)</a>
            <a class="btn" id="dl-ps1">.ps1 indir</a>
            <button class="btn btn-ghost" id="copy-cmd-windows">PowerShell komutunu kopyala</button>
        </section>

        <section class="step actions" id="os-macos-actions" hidden>
            <a class="btn btn-primary" id="dl-sh">.sh indir</a>
            <button class="btn btn-ghost" id="copy-cmd-macos">Terminal komutunu kopyala</button>
        </section>

        <section class="step">
            <p class="hint">Betik, bileşenleri her zaman üreticinin <strong>resmi</strong> adresinden indirir;
               hiçbir kurulum dosyası bizim sunucumuzda barındırılmaz.</p>
        </section>
    </div>
</main>

<footer>
    <p>Kolay Bilişim — <a href="https://kolaybilisim.com">kolaybilisim.com</a></p>
</footer>

<script src="/assets/app.js"></script>
</body>
</html>
