(function () {
  "use strict";

  var ICONS = {
    windows: '<svg viewBox="0 0 24 24" fill="#00adef"><rect x="2" y="2" width="9.3" height="9.3"/><rect x="12.7" y="2" width="9.3" height="9.3"/><rect x="2" y="12.7" width="9.3" height="9.3"/><rect x="12.7" y="12.7" width="9.3" height="9.3"/></svg>',
    apple: '<svg viewBox="0 0 24 24" fill="#000000"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>',
    java: '<svg viewBox="0 0 24 24"><rect x="5" y="9" width="11" height="9" rx="1" fill="#5382a1"/><rect x="16" y="11" width="3" height="5" fill="#5382a1"/><rect x="3" y="19" width="15" height="1.5" fill="#5382a1"/><polygon points="8,7 9,7 8,3 7,3.5" fill="#5382a1"/><polygon points="12,7 13,7 12,3 11,3.5" fill="#5382a1"/></svg>',
    driver: '<svg viewBox="0 0 24 24"><rect x="7" y="7" width="10" height="10" rx="1" fill="#65707d"/><rect x="3" y="9" width="3" height="2" fill="#65707d"/><rect x="3" y="13" width="3" height="2" fill="#65707d"/><rect x="18" y="9" width="3" height="2" fill="#65707d"/><rect x="18" y="13" width="3" height="2" fill="#65707d"/><rect x="9" y="3" width="2" height="3" fill="#65707d"/><rect x="13" y="3" width="2" height="3" fill="#65707d"/><rect x="9" y="18" width="2" height="3" fill="#65707d"/><rect x="13" y="18" width="2" height="3" fill="#65707d"/></svg>',
    signer: '<svg viewBox="0 0 24 24"><polygon points="15,3 21,9 9,21 3,21 3,15" fill="#65707d"/><polygon points="3,21 6,21 3,18" fill="#9aa3ad"/></svg>',
    page: '<svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="1.5" fill="#c98a2e"/><rect x="3.2" y="8.5" width="17.6" height="10.3" fill="#fff6ea"/><circle cx="5" cy="6.2" r="0.9" fill="#fff6ea"/><circle cx="7.6" cy="6.2" r="0.9" fill="#fff6ea"/><circle cx="10.2" cy="6.2" r="0.9" fill="#fff6ea"/></svg>',
    info: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="#8a94a6"/><rect x="10.8" y="10" width="2.4" height="7" rx="1" fill="#ffffff"/><circle cx="12" cy="7" r="1.5" fill="#ffffff"/></svg>',
    download: '<svg viewBox="0 0 24 24"><rect x="11" y="3" width="2" height="10" fill="currentColor"/><polygon points="6,11 18,11 12,17" fill="currentColor"/><rect x="4" y="19" width="16" height="2" fill="currentColor"/></svg>',
    copy: '<svg viewBox="0 0 24 24"><rect x="3" y="7" width="12" height="14" rx="1.5" fill="currentColor" opacity="0.55"/><rect x="8" y="3" width="13" height="14" rx="1.5" fill="currentColor"/></svg>'
  };

  function componentIcon(comp) {
    if (comp.installerType === "page") return ICONS.page;
    if (comp.key === "java") return ICONS.java;
    if (/driver/.test(comp.key)) return ICONS.driver;
    return ICONS.signer;
  }

  function detectPlatform() {
    var ua = navigator.userAgent || "";
    var platform = navigator.platform || "";
    if (/Mac/i.test(platform) || /Macintosh/i.test(ua)) {
      // Tarayıcıdan Intel/Apple Silicon ayrımı güvenilir yapılamıyor; 2026 itibariyle
      // satılan Mac'lerin büyük çoğunluğu Apple Silicon olduğu için varsayılan budur.
      return "mac_arm";
    }
    if (/Win/i.test(platform) || /Windows/i.test(ua)) {
      return /WOW64|Win64|x64/i.test(ua) ? "win64" : "win32";
    }
    return null;
  }

  var state = {
    manifest: null,
    providerId: null,
    cardId: null,
    platformId: null,
    detected: detectPlatform(),
    page: 1,
    codes: {}
  };

  var el = {
    status: document.getElementById("status"),
    wizard: document.getElementById("wizard"),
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

  function reachableMax() {
    if (!state.platformId) { return 1; }
    if (!state.providerId || !state.cardId) { return 2; }
    return 3;
  }

  function updateNav() {
    document.getElementById("wizard-nav").hidden = state.page === 1;
  }

  function goToPage(n) {
    state.page = n;
    var max = reachableMax();
    document.querySelectorAll(".page").forEach(function (p) {
      p.classList.toggle("active", p.dataset.page === String(n));
    });
    document.querySelectorAll("#stepper li").forEach(function (li) {
      var step = Number(li.dataset.step);
      li.classList.toggle("active", step === n);
      li.classList.toggle("done", step < n);
      li.classList.toggle("reachable", step <= max);
    });
    updateNav();
  }

  document.getElementById("nav-back").addEventListener("click", function () {
    if (state.page > 1) { goToPage(state.page - 1); }
  });

  // --- Modal ---

  var modal = document.getElementById("modal");
  var modalSubmit = null;
  var modalInput = document.getElementById("modal-input");
  var modalError = document.getElementById("modal-error");

  function showModal(title, text, code, warn, submit) {
    modalSubmit = submit || null;
    document.getElementById("modal-title").textContent = title;
    document.getElementById("modal-text").textContent = text;
    var c = document.getElementById("modal-code");
    c.hidden = !code;
    c.textContent = code || "";
    modalInput.hidden = !submit;
    modalInput.value = "";
    modalError.hidden = true;
    var ic = document.getElementById("modal-icon");
    ic.className = "modal-icon" + (warn ? " warn" : "");
    ic.innerHTML = warn
      ? '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2 1 21h22L12 2zm1 15h-2v-2h2v2zm0-4h-2V9h2v4z"/></svg>'
      : '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm-2 15-5-5 1.4-1.4L10 14.2l7.6-7.6L19 8l-9 9z"/></svg>';
    document.getElementById("modal-ok").textContent = submit ? "Devam" : "Tamam";
    modal.hidden = false;
    (submit ? modalInput : document.getElementById("modal-ok")).focus();
  }
  function closeModal() { modal.hidden = true; modalSubmit = null; }
  function submitModal() {
    if (!modalSubmit) { closeModal(); return; }
    var fn = modalSubmit;
    fn(modalInput.value, function (msg) {
      if (msg) { modalError.textContent = msg; modalError.hidden = false; } else { closeModal(); }
    });
  }
  document.getElementById("modal-ok").addEventListener("click", submitModal);
  modalInput.addEventListener("keydown", function (ev) { if (ev.key === "Enter") { submitModal(); } });
  modal.addEventListener("click", function (ev) { if (ev.target === modal) { closeModal(); } });
  document.addEventListener("keydown", function (ev) { if (ev.key === "Escape") { closeModal(); } });

  document.querySelectorAll("#stepper li").forEach(function (li) {
    li.addEventListener("click", function () {
      var step = Number(li.dataset.step);
      if (step > reachableMax()) { return; }
      if (step === 2) { renderProviders(); }
      if (step === 3) { renderResult(); }
      goToPage(step);
    });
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
          btn.innerHTML = '<span class="pill-icon">' + ICONS[group === "windows" ? "windows" : "apple"] + "</span>" + pl.label +
            (pl.id === state.detected ? '<span class="pill-badge">bu bilgisayar</span>' : "");
          if (pl.id === state.platformId) btn.classList.add("selected");
          btn.addEventListener("click", function () {
            state.platformId = pl.id;
            state.providerId = null;
            state.cardId = null;
            el.cardStep.hidden = true;
            el.cardGrid.innerHTML = "";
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
    renderCardPills(usable);
    goToPage(2);
  }

  function renderCardPills(usable) {
    el.cardGrid.innerHTML = "";
    usable.forEach(function (c) {
      var pill = document.createElement("button");
      pill.type = "button";
      pill.className = "pill" + (c.id === state.cardId ? " selected" : "");
      pill.textContent = c.name;
      pill.addEventListener("click", function () {
        state.cardId = c.id;
        renderCardPills(usable);
        renderResult();
        goToPage(3);
      });
      el.cardGrid.appendChild(pill);
    });
  }

  // --- Sayfa 3: sonuç ---

  function selectionKey() {
    return [state.platformId, state.providerId, state.cardId].join("|");
  }

  function buildUrl(format) {
    var params = new URLSearchParams({
      provider: state.providerId,
      card: state.cardId,
      platform: state.platformId,
      format: format
    });
    var code = state.codes[selectionKey()];
    if (code) { params.set("kod", code.code); }
    return "/generate.php?" + params.toString();
  }

  // Seçim için destek kodu ister (başarısız olursa kodsuz devam edilir).
  function ensureCode() {
    var key = selectionKey();
    if (state.codes[key] || !state.providerId || !state.cardId) { return; }
    fetch("/api/session.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ platform: state.platformId, provider: state.providerId, card: state.cardId })
    })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (d && d.code) {
          state.codes[key] = { code: d.code, display: d.display };
          if (key === selectionKey()) { refreshLinks(); }
        }
      })
      .catch(function () {});
  }

  function refreshLinks() {
    var box = document.getElementById("code-box");
    var code = state.codes[selectionKey()];
    box.hidden = !code;
    if (code) { document.getElementById("code-value").textContent = code.display; }
    var def = platformDef(state.platformId);
    if (!def) { return; }
    if (def.group === "windows") {
      document.getElementById("dl-bat").href = buildUrl("bat");
    } else {
      document.getElementById("dl-sh").href = buildUrl("sh");
    }
  }

  document.getElementById("code-copy").addEventListener("click", function () {
    var code = state.codes[selectionKey()];
    var btn = this;
    if (code && navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code.display).then(function () {
        btn.textContent = "kopyalandı";
        setTimeout(function () { btn.textContent = "kopyala"; }, 1500);
      });
    }
  });

  function renderResult() {
    var p = provider(state.providerId);
    var c = card(p, state.cardId);
    if (!p || !c) {
      el.winActions.hidden = true;
      el.macActions.hidden = true;
      return;
    }

    var components = c.components[state.platformId] || [];

    if (components.length === 0) {
      el.preview.innerHTML = '<p class="hint">Bu kombinasyon için henüz bilgi tanımlı değil.</p>';
      el.winActions.hidden = true;
      el.macActions.hidden = true;
      return;
    }

    function infoHtml(comp) {
      return comp.notes
        ? '<span class="info-wrap"><button type="button" class="info-btn" aria-label="Bilgi">' + ICONS.info +
          '</button><span class="info-tooltip">' + comp.notes + "</span></span>"
        : "";
    }

    function singleRow(comp) {
      var tag = comp.optional ? '<span class="tag tag-optional">opsiyonel</span>' : "";
      var manual = comp.installerType === "page" ? '<span class="tag tag-manual">manuel adım gerekli</span>' : "";
      return '<li><span class="preview-icon">' + componentIcon(comp) + '</span><span class="preview-body">' +
        "<span class=\"preview-name\">" + comp.name + "</span> " + tag + manual + infoHtml(comp) + "</span></li>";
    }

    function choiceGroupRow(items) {
      var rows = items.map(function (comp) {
        return '<div class="choice-item"><span class="preview-icon">' + componentIcon(comp) + '</span><span class="preview-body">' +
          "<span class=\"preview-name\">" + comp.name + "</span>" + infoHtml(comp) + "</span></div>";
      }).join('<div class="choice-or">veya</div>');
      return '<li class="preview-group"><p class="group-label">Hangisine sahip olduğunuzu bilmiyorsanız ikisi de güvenle kurulur:</p>' + rows + "</li>";
    }

    var groups = [];
    components.forEach(function (comp) {
      var last = groups[groups.length - 1];
      if (comp.choiceGroup && last && last.choiceGroup === comp.choiceGroup) {
        last.items.push(comp);
      } else {
        groups.push({ choiceGroup: comp.choiceGroup || null, items: [comp] });
      }
    });

    el.preview.innerHTML = '<p class="preview-title">Kurulacak / güncellenecek bileşenler:</p><ul class="preview-list">' +
      groups.map(function (g) {
        return g.items.length > 1 ? choiceGroupRow(g.items) : singleRow(g.items[0]);
      }).join("") + "</ul>";

    el.preview.querySelectorAll(".info-btn").forEach(function (btn) {
      btn.addEventListener("click", function (ev) {
        ev.stopPropagation();
        var wrap = btn.closest(".info-wrap");
        var wasOpen = wrap.classList.contains("open");
        el.preview.querySelectorAll(".info-wrap.open").forEach(function (w) { w.classList.remove("open"); });
        if (!wasOpen) { wrap.classList.add("open"); }
      });
    });

    var def = platformDef(state.platformId);
    var isWindows = def && def.group === "windows";
    el.winActions.hidden = !isWindows;
    el.macActions.hidden = isWindows;

    if (isWindows) {
      var dlBat = document.getElementById("dl-bat");
      dlBat.innerHTML = '<span class="btn-icon">' + ICONS.download + '</span>.bat indir <span class="btn-sub">(çift tıkla çalıştır)</span>';
      var copyWin = document.getElementById("copy-cmd-windows");
      copyWin.innerHTML = '<span class="btn-icon">' + ICONS.copy + "</span>PowerShell komutu";
    } else {
      var dlSh = document.getElementById("dl-sh");
      dlSh.innerHTML = '<span class="btn-icon">' + ICONS.download + "</span>.sh indir";
      var copyMac = document.getElementById("copy-cmd-macos");
      copyMac.innerHTML = '<span class="btn-icon">' + ICONS.copy + "</span>Terminal komutu";
    }
    refreshLinks();
    ensureCode();
  }

  // Destek koduyla kayıtlı seçimi geri yükler. cb(hataMesaji|null)
  function restoreByCode(input, cb) {
    fetch("/api/session.php?kod=" + encodeURIComponent(input.trim()))
      .then(function (r) {
        if (r.status === 429) { throw new Error("Çok fazla deneme, lütfen biraz sonra tekrar deneyin."); }
        if (!r.ok) { throw new Error("Bu kod bulunamadı. Lütfen kontrol edin."); }
        return r.json();
      })
      .then(function (d) {
        var p = provider(d.provider);
        var c = card(p, d.card);
        if (!platformDef(d.platform) || !p || !c) { throw new Error("Bu kodun seçimi artık desteklenmiyor."); }
        state.platformId = d.platform;
        state.providerId = d.provider;
        state.cardId = d.card;
        state.codes[selectionKey()] = { code: d.code, display: d.display };
        var usable = p.cards.filter(function (x) {
          return Array.isArray(x.components[d.platform]) && x.components[d.platform].length > 0;
        });
        if (usable.length > 1) { el.cardStep.hidden = false; renderCardPills(usable); } else { el.cardStep.hidden = true; }
        renderPlatforms();
        renderProviders();
        renderResult();
        goToPage(3);
        cb(null);
      })
      .catch(function (err) { cb(err.message || "Kod doğrulanamadı."); });
  }

  document.getElementById("have-code").addEventListener("click", function () {
    showModal("Destek kodum var", "Size verilen 8 haneli kodu girin; seçimleriniz aynen geri gelsin.", null, false, restoreByCode);
  });

  function copyToClipboard(text, where) {
    function ok() {
      showModal("Komut kopyalandı", "Şimdi " + where + " açıp yapıştırın (Ctrl+V / ⌘V) ve Enter'a basın.", text);
    }
    function manual() {
      showModal("Otomatik kopyalanamadı", "Aşağıdaki komutu seçip elle kopyalayın.", text, true);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(ok, manual);
    } else {
      manual();
    }
  }

  document.getElementById("copy-cmd-windows").addEventListener("click", function () {
    var url = location.origin + buildUrl("raw");
    copyToClipboard("irm '" + url + "' | iex", "PowerShell'i yönetici olarak");
  });

  document.getElementById("copy-cmd-macos").addEventListener("click", function () {
    var url = location.origin + buildUrl("raw");
    copyToClipboard("curl -fsSL '" + url + "' | bash", "Terminal'i");
  });

  document.addEventListener("click", function (ev) {
    if (ev.target.closest(".info-wrap")) { return; }
    document.querySelectorAll(".info-wrap.open").forEach(function (w) { w.classList.remove("open"); });
  });

  fetch("/api/manifest.php")
    .then(function (r) {
      if (!r.ok) { throw new Error("manifest " + r.status); }
      return r.json();
    })
    .then(function (data) {
      state.manifest = data;
      if (state.detected) { state.platformId = state.detected; }
      renderPlatforms();
      goToPage(1);
      el.status.hidden = true;
      el.wizard.hidden = false;
      var deep = new URLSearchParams(location.search).get("kod");
      if (deep) {
        restoreByCode(deep, function (msg) {
          if (msg) { showModal("Kod geçersiz", msg, null, true); }
        });
      }
    })
    .catch(function (err) {
      el.status.textContent = "Yüklenemedi, lütfen sayfayı yenileyin. (" + err.message + ")";
    });
})();
