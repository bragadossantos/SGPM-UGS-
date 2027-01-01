/* Página: Serviços & Insumos — inventário, filtros e CRUD via Laravel API. */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = UGS.esc, ui = UGS.ui;
  var params = new URLSearchParams(location.search);

  var state = {
    search: params.get("q") || "",
    category: params.get("cat") || "all",
    type: "all",
    status: "all",
    sortBy: params.get("sort") || "name",
    page: 1,
    pageSize: 10,
    pendingDeleteId: null,
    pendingDiscardId: null
  };

  var body = $("productsTableBody"), pagination = $("paginationControls"), summary = $("entriesSummary");
  var categoryFilter = $("categoryFilter"), typeFilter = $("typeFilter");
  var statusFilter = $("statusFilter"), tableSearch = $("tableSearchInput"), sortSel = $("sortBySelect");
  var productModal = $("productModal"), deleteModal = $("deleteModal");
  var discardModal = $("discardModal");

  function filtered() {
    var products = UGS.products.all();
    var q = state.search.trim().toLowerCase();

    var list = products.filter(function (p) {
      var okCat = state.category === "all" || p.category === state.category;
      var okType = state.type === "all" || p.itemType === state.type;

      var isDiscarded = !!p.isForDiscard;
      var isDamaged = p.itemType === "Material" && p.conservationState === "Avariado";

      var okStatus = state.status === "all" ||
        (state.status === "Activo" && !isDiscarded && !isDamaged) ||
        (state.status === "Descarte" && isDiscarded) ||
        (state.status === "Avariado" && isDamaged);

      var okQ = !q || [p.name, p.id, p.category, p.resp].some(function (v) {
        return String(v || "").toLowerCase().indexOf(q) !== -1;
      });

      return okCat && okType && okStatus && okQ;
    });

    list.sort(function (a, b) {
      switch (state.sortBy) {
        case "qtyDesc": return b.qty - a.qty;
        case "qtyAsc": return a.qty - b.qty;
        case "expiryAsc": return new Date(a.expiry) - new Date(b.expiry);
        default: return a.name.localeCompare(b.name);
      }
    });

    return list;
  }

  function fillCategories() {
    var products = UGS.products.all();
    var cats = Array.from(new Set(products.map(function (p) { return p.category; }))).sort();

    categoryFilter.innerHTML = '<option value="all">Todas Especialidades</option>' +
      cats.map(function (c) {
        return '<option value="' + esc(c) + '">' + esc(c) + "</option>";
      }).join("");

    if (state.category !== "all" && cats.indexOf(state.category) === -1) {
      state.category = "all";
    }

    categoryFilter.value = state.category;

    $("prodCategory").innerHTML = UGS.products.categories().map(function (c) {
      return '<option value="' + esc(c) + '">' + esc(c) + "</option>";
    }).join("");
  }

  function expiryInfo(iso) {
    var days = UGS.daysUntil(iso);
    var cls = days <= 30 ? "expiry-danger" : days <= 120 ? "expiry-warn" : "expiry-ok";
    var tip = days < 0
      ? "Vencido há " + Math.abs(days) + " dia(s)"
      : days === 0 ? "Vence hoje" : "Vence em " + days + " dia(s)";

    return { cls: cls, tip: tip };
  }

  function render(flashId) {
    var list = filtered(), total = list.length;
    var pages = Math.max(1, Math.ceil(total / state.pageSize));

    if (state.page > pages) state.page = pages;

    var start = (state.page - 1) * state.pageSize;
    var slice = list.slice(start, start + state.pageSize);

    if (!slice.length) {
      body.innerHTML = '<tr><td colspan="7" class="empty-state">Nenhum serviço ou insumo encontrado.</td></tr>';
    } else {
      body.innerHTML = slice.map(function (p) {
        var ex = expiryInfo(p.expiry);

        var stateBadge = p.isForDiscard
          ? '<span class="cat-pill" style="background:#fee2e2;color:#b91c1c;">Descarte / Expirado</span>'
          : (p.itemType === "Material" && p.conservationState === "Avariado"
            ? '<span class="cat-pill" style="background:#fef3c7;color:#92400e;">Avariado</span>'
            : '<span class="cat-pill">' + esc(p.origin || "Compra") + " · " + esc(p.conservationState || "Bom") + "</span>");

        return '<tr data-row="' + esc(p.id) + '">' +
          '<td><div class="resp-cell"><span class="resp-avatar">' + esc(UGS.initials(p.resp)) + "</span><span>" + esc(p.resp) + "</span></div></td>" +
          '<td><div style="display:flex;align-items:center;gap:9px;">' +
          (p.image ? '<img src="' + esc(p.image) + '" alt="" style="width:32px;height:32px;border-radius:8px;object-fit:cover;border:1px solid #cbd5e1;flex-shrink:0;" />' : "") +
          '<div><div class="prod-name-main">' + esc(p.name) + '</div><div class="prod-sku">' + esc(p.id) + (p.batchNumber ? " · Lote " + esc(p.batchNumber) : "") + "</div></div></div></td>" +
          '<td><span class="cat-pill">' + esc(p.category) + "</span></td>" +
          '<td><div class="qty-stepper"><button type="button" class="qty-btn qty-btn--minus" data-action="dec" data-id="' + esc(p.id) + '" aria-label="Diminuir quantidade">-</button>' +
          '<span class="qty-val">' + p.qty + '</span><button type="button" class="qty-btn qty-btn--plus" data-action="inc" data-id="' + esc(p.id) + '" aria-label="Aumentar quantidade">+</button></div></td>' +
          "<td>" + stateBadge + "</td>" +
          '<td class="' + ex.cls + '" title="' + esc(ex.tip) + '">' + esc(p.expiry) + "</td>" +
          '<td><div class="action-btns">' +
          (!p.isForDiscard && p.itemType === "Medicamento"
            ? '<button type="button" class="action-icon-btn" data-action="discard" data-id="' + esc(p.id) + '" title="Separar medicamento para descarte" aria-label="Separar medicamento para descarte" style="color:#b91c1c;font-weight:700;font-size:11px;width:auto;padding:0 8px;">DESCARTE</button>'
            : "") +
          '<button type="button" class="action-icon-btn" data-action="edit" data-id="' + esc(p.id) + '" title="Editar" aria-label="Editar registo"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>' +
          '<button type="button" class="action-icon-btn action-icon-btn--delete" data-action="delete" data-id="' + esc(p.id) + '" title="Excluir" aria-label="Excluir registo"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg></button>' +
          "</div></td></tr>";
      }).join("");
    }

    if (flashId) {
      var row = body.querySelector('[data-row="' + flashId + '"]');
      if (row) {
        row.style.animation = "none";
        row.classList.add("row-flash");
      }
    }

    summary.textContent = "Mostrando " + (total ? start + 1 : 0) + "-" +
      Math.min(total, start + slice.length) + " de " + total + " registos";

    var html = '<button type="button" class="page-btn" data-page="' + (state.page - 1) + '"' +
      (state.page <= 1 ? " disabled" : "") + ">Ant</button>";

    for (var i = 1; i <= pages; i++) {
      html += '<button type="button" class="page-btn' +
        (i === state.page ? " is-active" : "") +
        '" data-page="' + i + '">' + i + "</button>";
    }

    html += '<button type="button" class="page-btn" data-page="' + (state.page + 1) + '"' +
      (state.page >= pages ? " disabled" : "") + ">Próx</button>";

    pagination.innerHTML = html;
  }

  function setSearch(v) {
    state.search = v;
    tableSearch.value = v;
    UGS.shell.setSearch(v);
    state.page = 1;
    render();
  }

  function getCodePrefix(itemType) {
    if (itemType === "Medicamento") return "MED-";
    if (itemType === "Material") return "MAT-";
    return "PRC-";
  }

  function generateCode() {
    var prefix = getCodePrefix($("prodItemType").value);
    var products = UGS.products.all();
    var code;

    do {
      code = prefix + Math.floor(1120 + Math.random() * 8800);
    } while (products.some(function (p) { return p.id === code; }));

    $("prodSku").value = code;
  }

  UGS.shell.onSearch(setSearch);

  tableSearch.addEventListener("input", function (e) {
    setSearch(e.target.value);
  });

  categoryFilter.addEventListener("change", function (e) {
    state.category = e.target.value;
    state.page = 1;
    render();
  });

  typeFilter.addEventListener("change", function (e) {
    state.type = e.target.value;
    state.page = 1;
    render();
  });

  statusFilter.addEventListener("change", function (e) {
    state.status = e.target.value;
    state.page = 1;
    render();
  });

  sortSel.addEventListener("change", function (e) {
    state.sortBy = e.target.value;
    state.page = 1;
    render();
  });

  $("pageSizeSelect").addEventListener("change", function (e) {
    state.pageSize = Number(e.target.value);
    state.page = 1;
    render();
  });

  pagination.addEventListener("click", function (e) {
    var b = e.target.closest("button[data-page]");
    if (!b || b.disabled) return;

    state.page = Number(b.getAttribute("data-page"));
    render();
  });

  body.addEventListener("click", function (e) {
    var btn = e.target.closest("button[data-action]");
    if (!btn) return;

    var action = btn.getAttribute("data-action");
    var id = btn.getAttribute("data-id");
    var item = UGS.products.all().filter(function (p) {
      return p.id === id;
    })[0];

    if (!item) return;

    if (action === "inc") {
      UGS.products.adjustQty(id, 1).then(function () {
        render(id);
      }).catch(function (err) {
        ui.toast(err.message, true);
      });

    } else if (action === "dec") {
      if (item.qty <= 0) return;

      UGS.products.adjustQty(id, -1).then(function () {
        render(id);
      }).catch(function (err) {
        ui.toast(err.message, true);
      });

    } else if (action === "discard") {
      state.pendingDiscardId = id;
      $("discardReason").value = "";
      $("discardModalMsg").textContent =
        'Confirma a separação de "' + item.name + '" (' + item.id + ") para descarte?";
      ui.openModal(discardModal);

    } else if (action === "edit") {
      $("productModalTitle").textContent = "Editar Medicamento / Material";
      $("prodId").value = item.id;
      $("prodName").value = item.name;
      $("prodSku").value = item.id;
      $("prodSku").readOnly = true;
      $("prodCategory").value = item.category;
      $("prodResp").value = item.resp;
      $("prodItemType").value = item.itemType || "Medicamento";
      $("prodOrigin").value = item.origin || "Compra";
      $("prodConservation").value = item.conservationState || "Bom";
      $("prodBatch").value = item.batchNumber || "";
      $("prodQty").value = item.qty;
      $("prodExpiry").value = item.expiry;
      ui.openModal(productModal);

    } else if (action === "delete") {
      state.pendingDeleteId = item.id;
      $("deleteModalMsg").textContent =
        'Remover "' + item.name + '" (' + item.id + ") do catálogo clínico?";
      ui.openModal(deleteModal);
    }
  });

  $("openAddProductBtn").addEventListener("click", function () {
    $("productModalTitle").textContent = "Novo Serviço / Insumo";
    $("productForm").reset();
    $("prodId").value = "";
    $("prodSku").readOnly = false;

    generateCode();

    $("prodResp").value = UGS.profile.get().name.replace(/^Dr\(a\)\.\s*/i, "");
    $("prodExpiry").value = UGS.addDays(365);

    ui.openModal(productModal);
  });

  $("prodItemType").addEventListener("change", function () {
    if (!$("prodId").value) {
      generateCode();
    }
  });

  function closeProd() {
    ui.closeModal(productModal);
  }

  $("closeProductModal").addEventListener("click", closeProd);
  $("cancelProductModal").addEventListener("click", closeProd);

  $("productForm").addEventListener("submit", function (e) {
    e.preventDefault();

    var existingId = $("prodId").value;
    var sku = $("prodSku").value.trim();

    var payload = {
      code: sku,
      name: $("prodName").value.trim(),
      category: $("prodCategory").value,
      itemType: $("prodItemType").value,
      origin: $("prodOrigin").value,
      conservationState: $("prodConservation").value,
      batchNumber: $("prodBatch").value.trim(),
      resp: $("prodResp").value.trim(),
      qty: Number($("prodQty").value),
      expiry: $("prodExpiry").value
    };

    var req = existingId
      ? UGS.products.update(existingId, payload)
      : UGS.products.create(payload);

    req.then(function (saved) {
      closeProd();
      fillCategories();
      render(saved.id);

      ui.toast(existingId
        ? 'Registo "' + saved.name + '" atualizado!'
        : 'Registo "' + saved.name + '" adicionado ao catálogo clínico!');
    }).catch(function (err) {
      ui.toast(err.message, true);
    });
  });

  $("cancelDiscardBtn").addEventListener("click", function () {
    state.pendingDiscardId = null;
    $("discardReason").value = "";
    ui.closeModal(discardModal);
  });

  $("confirmDiscardBtn").addEventListener("click", function () {
    if (!state.pendingDiscardId) return;

    var targetId = state.pendingDiscardId;
    var reason = $("discardReason").value.trim();

    $("confirmDiscardBtn").disabled = true;

    UGS.products.discard(targetId, reason).then(function () {
      state.pendingDiscardId = null;
      $("discardReason").value = "";
      ui.closeModal(discardModal);
      render(targetId);
      ui.toast("Lote separado para descarte em local próprio.");
    }).catch(function (err) {
      ui.toast(err.message, true);
    }).finally(function () {
      $("confirmDiscardBtn").disabled = false;
    });
  });

  $("cancelDeleteBtn").addEventListener("click", function () {
    state.pendingDeleteId = null;
    ui.closeModal(deleteModal);
  });

  $("confirmDeleteBtn").addEventListener("click", function () {
    if (!state.pendingDeleteId) return;

    var targetId = state.pendingDeleteId;

    UGS.products.remove(targetId).then(function () {
      state.pendingDeleteId = null;
      ui.closeModal(deleteModal);
      fillCategories();
      render();
      ui.toast("Registo removido do catálogo clínico.");
    }).catch(function (err) {
      ui.toast(err.message, true);
    });
  });

  $("exportCsvBtn").addEventListener("click", function () {
    window.location.href = "/api/v1/reports/export-csv";
    ui.toast("Relatório CSV exportado!");
  });

  tableSearch.value = state.search;
  sortSel.value = state.sortBy;

  fillCategories();
  render();

  if (params.get("alerts")) {
    ui.toast("Exibindo serviços e insumos com menor disponibilidade primeiro.");
  }
});