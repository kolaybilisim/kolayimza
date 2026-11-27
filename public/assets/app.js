(function () {
  "use strict";

  var state = { manifest: null };

  var elStatus = document.getElementById("status");
  var elWizard = document.getElementById("wizard");
  var elProvider = document.getElementById("provider");
  var elCard = document.getElementById("card");
  var elOs = document.getElementById("os");
  var elPreview = document.getElementById("components-preview");
  var elWinActions = document.getElementById("os-windows-actions");
  var elMacActions = document.getElementById("os-macos-actions");

  function currentCards() {
    var provider = state.manifest.providers.find(function (p) { return p.id === elProvider.value; });
    return provider ? provider.cards : [];
  }

  function currentCard() {
    return currentCards().find(function (c) { return c.id === elCard.value; });
  }

  function renderProviders() {
    elProvider.innerHTML = "";
    state.manifest.providers.forEach(function (p) {
      var opt = document.createElement("option");
      opt.value = p.id;
      opt.textContent = p.name;
      elProvider.appendChild(opt);
    });
  }

  function renderCards() {
    elCard.innerHTML = "";
    currentCards().forEach(function (c) {
      var opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = c.name;
      elCard.appendChild(opt);
    });
  }

  function renderPreview() {
    var card = currentCard();
    if (!card) { elPreview.innerHTML = ""; return; }
    var components = (card.components && card.components[elOs.value]) || [];
    if (components.length === 0) {
      elPreview.innerHTML = "<p class=\"hint\">Bu kart için " + elOs.value + " desteği henüz tanımlı değil.</p>";
      return;
    }
    var items = components.map(function (c) {
      var opt = c.optional ? " (opsiyonel)" : "";
      return "<li>" + c.name + opt + "</li>";
    }).join("");
    elPreview.innerHTML = "<p>Kurulacak bileşenler:</p><ul>" + items + "</ul>";
  }

  function buildUrl(format) {
    var params = new URLSearchParams({
      provider: elProvider.value,
      card: elCard.value,
      os: elOs.value,
      format: format
    });
    return "/generate.php?" + params.toString();
  }

  function updateLinks() {
    var isWindows = elOs.value === "windows";
    elWinActions.hidden = !isWindows;
    elMacActions.hidden = isWindows;

    if (isWindows) {
      document.getElementById("dl-bat").href = buildUrl("bat");
      document.getElementById("dl-ps1").href = buildUrl("ps1");
    } else {
      document.getElementById("dl-sh").href = buildUrl("sh");
    }
  }

  function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function () {
      alert("Komut kopyalandı. Terminale/PowerShell'e yapıştırıp çalıştırabilirsiniz.");
    });
  }

  document.getElementById("copy-cmd-windows").addEventListener("click", function () {
    var url = location.origin + buildUrl("raw");
    copyToClipboard("irm '" + url + "' | iex");
  });

  document.getElementById("copy-cmd-macos").addEventListener("click", function () {
    var url = location.origin + buildUrl("raw");
    copyToClipboard("curl -fsSL '" + url + "' | bash");
  });

  elProvider.addEventListener("change", function () { renderCards(); renderPreview(); updateLinks(); });
  elCard.addEventListener("change", function () { renderPreview(); updateLinks(); });
  elOs.addEventListener("change", function () { renderPreview(); updateLinks(); });

  fetch("/api/manifest.php")
    .then(function (r) {
      if (!r.ok) { throw new Error("manifest " + r.status); }
      return r.json();
    })
    .then(function (data) {
      state.manifest = data;
      renderProviders();
      renderCards();
      renderPreview();
      updateLinks();
      elStatus.hidden = true;
      elWizard.hidden = false;
    })
    .catch(function (err) {
      elStatus.textContent = "Yüklenemedi, lütfen sayfayı yenileyin. (" + err.message + ")";
    });
})();
