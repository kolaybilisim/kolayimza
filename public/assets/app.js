(function () {
  "use strict";

  var state = {
    manifest: null,
    providerId: null,
    cardId: null,
    platformId: null
  };

  var el = {
    status: document.getElementById("status"),
    wizard: document.getElementById("wizard"),
    providerGrid: document.getElementById("provider-grid"),
    cardStep: document.querySelector('[data-step="card"]'),
    cardGrid: document.getElementById("card-grid"),
    platformStep: document.querySelector('[data-step="platform"]'),
    resultStep: document.querySelector('[data-step="result"]'),
    preview: document.getElementById("components-preview"),
    winActions: document.getElementById("os-windows-actions"),
    macActions: document.getElementById("os-macos-actions"),
    toggleHelp: document.getElementById("toggle-help"),
    platformHelp: document.getElementById("platform-help")
  };

  function provider(id) {
    return state.manifest.providers.find(function (p) { return p.id === id; });
  }

  function card(providerObj, cardId) {
    return (providerObj ? providerObj.cards : []).find(function (c) { return c.id === cardId; });
  }

  function platformDef(id) {
    return state.manifest.platforms.find(function (p) { return p.id === id; });
  }

  // --- Step 1: sağlayıcı ---

  function renderProviders() {
    el.providerGrid.innerHTML = "";
    state.manifest.providers.forEach(function (p) {
      var card = document.createElement("button");
      card.type = "button";
      card.className = "provider-card";
      card.style.setProperty("--accent", p.color || "#0b5fff");
      card.innerHTML =
        '<img src="' + p.logo + '" alt="' + p.name + '" loading="lazy">' +
        '<span class="provider-card-name">' + p.name + "</span>" +
        (p.description ? '<span class="provider-card-desc">' + p.description + "</span>" : "");
      card.addEventListener("click", function () { selectProvider(p.id); });
      if (p.id === state.providerId) card.classList.add("selected");
      el.providerGrid.appendChild(card);
    });
  }

  function selectProvider(id) {
    state.providerId = id;
    state.cardId = null;
    state.platformId = null;
    renderProviders();
    renderCards();
    renderPlatforms();
    renderResult();
  }

  // --- Step 2: kart ---

  function renderCards() {
    var p = provider(state.providerId);
    if (!p) { el.cardStep.hidden = true; return; }

    if (p.cards.length <= 1) {
      // Tek seçenek varsa adımı gizle, otomatik seç.
      state.cardId = p.cards[0] ? p.cards[0].id : null;
      el.cardStep.hidden = true;
      return;
    }

    el.cardStep.hidden = false;
    el.cardGrid.innerHTML = "";
    p.cards.forEach(function (c) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "pill";
      btn.textContent = c.name;
      if (c.id === state.cardId) btn.classList.add("selected");
      btn.addEventListener("click", function () {
        state.cardId = c.id;
        state.platformId = null;
        renderCards();
        renderPlatforms();
        renderResult();
      });
      el.cardGrid.appendChild(btn);
    });

    if (!state.cardId) {
      state.cardId = p.cards[0].id;
      renderCards();
    }
  }

  // --- Step 3: platform ---

  function renderPlatforms() {
    var p = provider(state.providerId);
    var c = card(p, state.cardId);
    if (!p || !c) { el.platformStep.hidden = true; return; }

    el.platformStep.hidden = false;
    ["windows", "macos"].forEach(function (group) {
      var container = el.platformStep.querySelector('[data-group="' + group + '"]');
      container.innerHTML = "";
      state.manifest.platforms
        .filter(function (pl) { return pl.group === group; })
        .forEach(function (pl) {
          var supported = Array.isArray(c.components[pl.id]) && c.components[pl.id].length > 0;
          var btn = document.createElement("button");
          btn.type = "button";
          btn.className = "pill" + (supported ? "" : " pill-disabled");
          btn.textContent = pl.label;
          btn.disabled = !supported;
          if (pl.id === state.platformId) btn.classList.add("selected");
          btn.addEventListener("click", function () {
            state.platformId = pl.id;
            renderPlatforms();
            renderResult();
          });
          container.appendChild(btn);
        });
    });
  }

  el.toggleHelp.addEventListener("click", function () {
    el.platformHelp.hidden = !el.platformHelp.hidden;
  });

  // --- Step 4: sonuç ---

  function buildUrl(format) {
    var params = new URLSearchParams({
      provider: state.providerId,
      card: state.cardId,
      platform: state.platformId,
      format: format
    });
    return "/generate.php?" + params.toString();
  }

  function renderResult() {
    var p = provider(state.providerId);
    var c = card(p, state.cardId);
    if (!p || !c || !state.platformId) { el.resultStep.hidden = true; return; }

    var components = c.components[state.platformId] || [];
    el.resultStep.hidden = false;

    if (components.length === 0) {
      el.preview.innerHTML = '<p class="hint">Bu kombinasyon için henüz bilgi tanımlı değil.</p>';
      el.winActions.hidden = true;
      el.macActions.hidden = true;
      return;
    }

    el.preview.innerHTML = '<p class="preview-title">Kurulacak bileşenler:</p><ul class="preview-list">' +
      components.map(function (comp) {
        var tag = comp.optional ? '<span class="tag tag-optional">opsiyonel</span>' : "";
        var manual = comp.installerType === "page" ? '<span class="tag tag-manual">manuel sayfa açılır</span>' : "";
        var note = comp.notes ? '<p class="preview-note">' + comp.notes + "</p>" : "";
        return "<li><span class=\"preview-name\">" + comp.name + "</span> " + tag + manual + note + "</li>";
      }).join("") + "</ul>";

    var def = platformDef(state.platformId);
    var isWindows = def && def.group === "windows";
    el.winActions.hidden = !isWindows;
    el.macActions.hidden = isWindows;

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

  fetch("/api/manifest.php")
    .then(function (r) {
      if (!r.ok) { throw new Error("manifest " + r.status); }
      return r.json();
    })
    .then(function (data) {
      state.manifest = data;
      renderProviders();
      el.status.hidden = true;
      el.wizard.hidden = false;
    })
    .catch(function (err) {
      el.status.textContent = "Yüklenemedi, lütfen sayfayı yenileyin. (" + err.message + ")";
    });
})();
