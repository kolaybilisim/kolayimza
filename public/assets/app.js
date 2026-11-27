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
    stepper: document.getElementById("stepper"),
    providerGrid: document.getElementById("provider-grid"),
    cardStep: document.getElementById("card-step"),
    cardGrid: document.getElementById("card-grid"),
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

  function goToPage(n) {
    document.querySelectorAll(".page").forEach(function (p) {
      p.classList.toggle("active", p.dataset.page === String(n));
    });
    document.querySelectorAll("#stepper li").forEach(function (li) {
      var step = Number(li.dataset.step);
      li.classList.toggle("active", step === n);
      li.classList.toggle("done", step < n);
    });
    window.scrollTo(0, 0);
  }

  document.querySelectorAll(".back-btn").forEach(function (btn) {
    btn.addEventListener("click", function () { goToPage(Number(btn.dataset.back)); });
  });

  // --- Sayfa 1: platform ---

  function renderPlatforms() {
    ["windows", "macos"].forEach(function (group) {
      var container = document.querySelector('[data-group="' + group + '"]');
      container.innerHTML = "";
      state.manifest.platforms
        .filter(function (pl) { return pl.group === group; })
        .forEach(function (pl) {
          var btn = document.createElement("button");
          btn.type = "button";
          btn.className = "pill pill-lg";
          btn.textContent = pl.label;
          if (pl.id === state.platformId) btn.classList.add("selected");
          btn.addEventListener("click", function () {
            state.platformId = pl.id;
            state.providerId = null;
            state.cardId = null;
            renderPlatforms();
            renderProviders();
            goToPage(2);
          });
          container.appendChild(btn);
        });
    });
  }

  el.toggleHelp.addEventListener("click", function () {
    el.platformHelp.hidden = !el.platformHelp.hidden;
  });

  // --- Sayfa 2: sağlayıcı + kart ---

  function renderProviders() {
    el.providerGrid.innerHTML = "";
    state.manifest.providers.forEach(function (p) {
      var hasSupport = p.cards.some(function (c) {
        return Array.isArray(c.components[state.platformId]) && c.components[state.platformId].length > 0;
      });
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "provider-card" + (hasSupport ? "" : " provider-card-disabled");
      btn.disabled = !hasSupport;
      btn.style.setProperty("--accent", p.color || "#0b5fff");
      btn.innerHTML =
        '<img src="' + p.logo + '" alt="' + p.name + '" loading="lazy">' +
        '<span class="provider-card-name">' + p.name + "</span>" +
        (p.description ? '<span class="provider-card-desc">' + p.description + "</span>" : "");
      if (p.id === state.providerId) btn.classList.add("selected");
      btn.addEventListener("click", function () { selectProvider(p.id); });
      el.providerGrid.appendChild(btn);
    });
  }

  function selectProvider(id) {
    state.providerId = id;
    state.cardId = null;
    renderProviders();

    var p = provider(id);
    var usable = p.cards.filter(function (c) {
      return Array.isArray(c.components[state.platformId]) && c.components[state.platformId].length > 0;
    });

    if (usable.length <= 1) {
      state.cardId = usable[0] ? usable[0].id : null;
      el.cardStep.hidden = true;
      renderResult();
      goToPage(3);
      return;
    }

    el.cardStep.hidden = false;
    el.cardGrid.innerHTML = "";
    usable.forEach(function (c) {
      var pill = document.createElement("button");
      pill.type = "button";
      pill.className = "pill";
      pill.textContent = c.name;
      pill.addEventListener("click", function () {
        state.cardId = c.id;
        renderResult();
        goToPage(3);
      });
      el.cardGrid.appendChild(pill);
    });
  }

  // --- Sayfa 3: sonuç ---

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
    if (!p || !c) { return; }

    var components = c.components[state.platformId] || [];

    if (components.length === 0) {
      el.preview.innerHTML = '<p class="hint">Bu kombinasyon için henüz bilgi tanımlı değil.</p>';
      el.winActions.hidden = true;
      el.macActions.hidden = true;
      return;
    }

    el.preview.innerHTML = '<p class="preview-title">Kurulacak / güncellenecek bileşenler:</p><ul class="preview-list">' +
      components.map(function (comp) {
        var tag = comp.optional ? '<span class="tag tag-optional">opsiyonel</span>' : "";
        var manual = comp.installerType === "page" ? '<span class="tag tag-manual">tarayıcıda açılır</span>' : "";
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
      renderPlatforms();
      el.status.hidden = true;
      el.wizard.hidden = false;
    })
    .catch(function (err) {
      el.status.textContent = "Yüklenemedi, lütfen sayfayı yenileyin. (" + err.message + ")";
    });
})();
