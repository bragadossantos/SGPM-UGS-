/* ==========================================================================
   UGS Shell — barra lateral, barra superior e ciclo de vida das páginas WEB.
   ========================================================================== */
(function (w, d) {
  "use strict";
  var ICONS = {
    dashboard: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
    products: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>',
    categories: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
    orders: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
    reports: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>',
    profile: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
  };
  var SVG = function (p) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' + p + "</svg>"; };
  var ICON_ADMIN = SVG('<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>');
  var ICON_OUT = SVG('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>');
  var ICON_SEARCH = '<svg class="global-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
  var ICON_MENU = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>';

  var NAV = [
    { section: "Menu Principal", items: [
      { page: "dashboard", href: "/dashboard", label: "Dashboard", icon: "dashboard" },
      { page: "produtos", href: "/servicos", label: "Serviços & Insumos", icon: "products", badge: "navProductsCount" },
      { page: "categorias", href: "/especialidades", label: "Especialidades", icon: "categories" }
    ]},
    { section: "Gestão", items: [
      { page: "dispensacoes", href: "/atendimentos", label: "Atendimentos", icon: "orders" },
      { page: "utentes", href: "/utentes", label: "Utentes", icon: "profile" },
      { page: "relatorios", href: "/relatorios", label: "Relatórios", icon: "reports" }
    ]},
    { section: "Conta", items: [
      { page: "perfil", href: "/perfil", label: "Perfil Clínico", icon: "profile" }
    ]}
  ];

  var searchHandler = null;
  var shell = { user: null, mounted: false };

  function navHtml(active, user) {
    return NAV.map(function (sec) {
      var items = sec.items.slice();
      if (sec.section === "Conta" && user.role === "ADMIN") {
        items.push({ page: "admin", href: "/admin", label: "Painel Admin", rawIcon: ICON_ADMIN });
      }
      return '<div class="nav-section"><span class="nav-label">' + sec.section + "</span>" + items.map(function (it) {
        return '<a class="nav-btn' + (it.page === active ? " is-active" : "") + '" href="' + it.href + '"' +
          (it.page === active ? ' aria-current="page"' : "") + ">" + (it.rawIcon || ICONS[it.icon]) +
          "<span>" + it.label + "</span>" + (it.badge ? '<span class="nav-badge" id="' + it.badge + '">0</span>' : "") + "</a>";
      }).join("") + "</div>";
    }).join("");
  }

  function build(active, user) {
    var content = d.getElementById("pageContent");
    var wrap = d.createElement("div");
    wrap.innerHTML =
      '<div class="bg-orb bg-orb--1" aria-hidden="true"></div><div class="bg-orb bg-orb--2" aria-hidden="true"></div>' +
      '<div class="bg-orb bg-orb--3" aria-hidden="true"></div><div class="bg-orb bg-orb--4" aria-hidden="true"></div>' +
      '<div class="sidebar-backdrop" id="sidebarBackdrop"></div>' +
      '<div class="bg-stage"><div class="app-shell">' +
      '<aside class="sidebar" id="sidebar" aria-label="Menu Lateral">' +
      '<img class="sidebar-bg-photo" src="/assets/shared/img/campus-ugs-sm.jpg" alt="Interior da Universidade Gregório Semedo" />' +
      '<div class="sidebar-overlay" aria-hidden="true"></div><div class="sidebar-inner">' +
      '<div class="sidebar-brand"><div class="sidebar-logo-wrap"><img class="sidebar-logo" src="/assets/shared/img/logo-ugs.png" alt="Logotipo UGS" /></div>' +
      '<div class="sidebar-brand-text"><span class="sidebar-brand-title">UGS Clínica</span><span class="sidebar-brand-sub">Gestão Clínica</span></div></div>' +
      navHtml(active, user) +
      '<div class="sidebar-profile-card"><div class="profile-card-top"><div class="progress-ring-wrap">' +
      '<svg width="42" height="42" viewBox="0 0 42 42"><circle cx="21" cy="21" r="17" fill="none" stroke="rgba(230,238,247,0.22)" stroke-width="4"/>' +
      '<circle id="profileRingCircle" cx="21" cy="21" r="17" fill="none" stroke="#f37021" stroke-width="4" stroke-linecap="round" stroke-dasharray="106.8" stroke-dashoffset="106.8" transform="rotate(-90 21 21)" style="transition:stroke-dashoffset 1s ease"/></svg>' +
      '<span class="progress-ring-text" id="profileRingPct">0%</span></div>' +
      '<div class="profile-card-info"><span class="profile-card-title">Perfil UGS</span><span class="profile-card-desc">Complete o seu registo clínico.</span></div></div>' +
      '<a class="btn-sidebar-profile" href="/perfil">Editar Perfil</a></div></div></aside>' +
      '<div class="main-area"><header class="topbar"><div class="topbar-left">' +
      '<button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Abrir menu">' + ICON_MENU + "</button>" +
      '<div class="global-search-wrap">' + ICON_SEARCH +
      '<input id="globalSearchInput" class="global-search-input" type="search" placeholder="Pesquisar consulta, código ou médico..." /></div></div>' +
      '<div class="topbar-right"><button type="button" class="icon-pill-btn" id="alertsBtn" title="Alertas de Stock, Validade e Avarias"><span class="notif-dot" aria-hidden="true"></span><span id="alertsCountText">0 Alertas</span></button>' +
      '<button type="button" class="icon-pill-btn" id="logoutBtn" title="Terminar sessão">' + ICON_OUT.replace("<svg ", '<svg width="15" height="15" ') + "<span>Sair</span></button>" +
      '<a class="user-chip" id="topProfileBtn" href="/perfil" title="Abrir Perfil Clínico"><div class="user-avatar" id="topAvatar">UG</div>' +
      '<div class="user-chip-info"><span class="user-chip-name" id="topUserName"></span><span class="user-chip-email" id="topUserEmail"></span></div></a>' +
      "</div></header></div></div></div>";
    var frag = d.createDocumentFragment();
    while (wrap.firstChild) frag.appendChild(wrap.firstChild);
    var main = frag.querySelector(".main-area");
    main.appendChild(content);
    d.body.insertBefore(frag, d.body.firstChild);
  }

  function isDiscard(product) {
    return product.isForDiscard === true;
  }

  function isLowActive(product) {
    return !isDiscard(product) && UGS.products.isLow(product);
  }

  function isDamagedMaterial(product) {
    return product.itemType === "Material" &&
      product.conservationState === "Avariado";
  }

  function isAlert(product) {
    return isDiscard(product) ||
      isLowActive(product) ||
      isDamagedMaterial(product);
  }

  function refresh() {
    var list = UGS.products.all();
    var alertCount = list.filter(isAlert).length;

    var badge = d.getElementById("navProductsCount");
    if (badge) badge.textContent = list.length;

    var alertsText = d.getElementById("alertsCountText");
    if (alertsText) {
      alertsText.textContent = alertCount +
        (alertCount === 1 ? " Alerta" : " Alertas");
    }

    var dot = d.querySelector(".notif-dot");
    if (dot) dot.style.display = alertCount ? "" : "none";

    var p = UGS.profile.get();
    var av = d.getElementById("topAvatar");
    if (p.avatar) av.innerHTML = '<img src="' + UGS.esc(p.avatar) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;" />';
    else av.textContent = UGS.initials(p.name);
    d.getElementById("topUserName").textContent = p.name;
    d.getElementById("topUserEmail").textContent = p.email;

    var filled = [p.name, p.email, p.phone, p.role, p.license, p.dept].filter(Boolean).length;
    var pct = Math.round(filled / 6 * 100);
    d.getElementById("profileRingPct").textContent = pct + "%";
    setTimeout(function () { d.getElementById("profileRingCircle").setAttribute("stroke-dashoffset", (106.8 - 106.8 * pct / 100).toFixed(1)); }, 120);
  }

  function wire() {
    var sidebar = d.getElementById("sidebar"), backdrop = d.getElementById("sidebarBackdrop");
    function closeMenu() { sidebar.classList.remove("is-open"); backdrop.classList.remove("is-open"); }
    d.getElementById("mobileMenuBtn").addEventListener("click", function () { sidebar.classList.add("is-open"); backdrop.classList.add("is-open"); });
    backdrop.addEventListener("click", closeMenu);
    d.addEventListener("keydown", function (e) { if (e.key === "Escape") closeMenu(); });

    d.getElementById("logoutBtn").addEventListener("click", function () { UGS.logout(); });
    d.getElementById("alertsBtn").addEventListener("click", function () {
      w.location.href = "/servicos?sort=qtyAsc&alerts=1";
    });

    var input = d.getElementById("globalSearchInput");
    var q = new URLSearchParams(w.location.search).get("q");
    if (q) input.value = q;
    input.addEventListener("input", UGS.debounce(function () { if (searchHandler) searchHandler(input.value); }, 120));
    input.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && !searchHandler) {
        e.preventDefault();
        var v = input.value.trim();
        if (v) w.location.href = "/servicos?q=" + encodeURIComponent(v);
      }
    });

    UGS.onChange(function (key) {
      if (key === UGS.KEYS.products || key === UGS.KEYS.profile || key === UGS.KEYS.session) refresh();
    });
  }

  function mount(user) {
    var active = d.body.getAttribute("data-page") || "";
    build(active, user);
    wire();
    refresh();
    shell.user = user; shell.mounted = true;
  }

  w.UGS = w.UGS || {};
  w.UGS.shell = shell;
  shell.onSearch = function (cb) { searchHandler = cb; };
  shell.searchValue = function () { var i = d.getElementById("globalSearchInput"); return i ? i.value : ""; };
  shell.setSearch = function (v) { var i = d.getElementById("globalSearchInput"); if (i) i.value = v; };

  w.UGS.page = function (init) {
    UGS.loader.expectReady();
    function run() {
      var user = UGS.guard(["WEB", "ADMIN"]);
      if (!user) return;
      mount(user);
      try { init(user); }
      catch (e) { console.error(e); UGS.ui.toast("Ocorreu um erro ao carregar esta página.", true); }
      UGS.ui.reveal(d.getElementById("pageContent"));
      requestAnimationFrame(function () { UGS.loader.ready(); });
    }
    if (d.readyState === "loading") d.addEventListener("DOMContentLoaded", run); else run();
  };
})(window, document);
