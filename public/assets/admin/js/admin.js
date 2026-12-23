/* Página: Direção Clínica & Auditoria — ligada à API Laravel. */
(function () {
  UGS.loader.expectReady();

  const session = UGS.guard(["ADMIN"]);
  if (!session) return;

  let pendingColabAvatar = "";
  let pendingProdImage = "";

  function esc(v) {
    return UGS.esc(v);
  }

  function initials(name) {
    return UGS.initials(name || "AD");
  }

  function getRoleLabel(role) {
    const labels = {
      ADMIN: "Direção / Admin",
      PSICOLOGIA: "Psicologia",
      WEB: "Enfermagem"
    };

    return labels[role] || role || "—";
  }

  function syncAdminAvatarUI() {
    const prof = UGS.profile.get();
    const avatar = prof.avatar || session.avatar || "";
    const ini = initials(prof.name || session.name);

    const topEl = document.getElementById("adminTopAvatar");
    const prevEl = document.getElementById("adminProfilePhotoPreview");

    if (avatar) {
      topEl.innerHTML = `<img src="${esc(avatar)}" alt="${esc(session.name)}" />`;
      prevEl.innerHTML = `<img src="${esc(avatar)}" alt="${esc(session.name)}" />`;
    } else {
      topEl.textContent = ini;
      prevEl.textContent = ini;
    }
  }

  function setColabAvatarPreview(dataUrl, fallbackName) {
    const prev = document.getElementById("colabAvatarPreview");

    if (dataUrl) {
      prev.innerHTML = `<img src="${esc(dataUrl)}" alt="Perfil" />`;
    } else {
      prev.textContent = initials(fallbackName || "IMG");
    }
  }

  function setProdImgPreview(dataUrl) {
    const prev = document.getElementById("adminProdImgPreview");

    if (dataUrl) {
      prev.innerHTML = `<img src="${esc(dataUrl)}" alt="Serviço" />`;
    } else {
      prev.textContent = "CLN";
    }
  }

  /*
   * Carrega as categorias disponíveis através do core.js.
   */
  function getCategoryName(category) {
    if (typeof category === "string") {
      return category.trim();
    }

    if (category && typeof category === "object") {
      return String(
        category.name ||
        category.label ||
        category.value ||
        ""
      ).trim();
    }

    return "";
  }

  function populateProductCategories(selectedCategory = "") {
    const select = document.getElementById("adminProdCat");
    const currentValue = selectedCategory || select.value;

    const categories = UGS.products.categories();
    const normalized = Array.isArray(categories)
      ? categories.map(getCategoryName).filter(Boolean)
      : [];

    const uniqueCategories = [...new Set(normalized)];

    if (currentValue && !uniqueCategories.includes(currentValue)) {
      uniqueCategories.push(currentValue);
    }

    select.innerHTML = "";

    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = uniqueCategories.length
      ? "Seleccione uma categoria"
      : "Nenhuma categoria disponível";

    select.appendChild(placeholder);

    uniqueCategories.forEach((category) => {
      const option = document.createElement("option");
      option.value = category;
      option.textContent = category;
      select.appendChild(option);
    });

    select.value = currentValue || "";
  }

  /*
   * Identifica o estado do produto.
   */
  function getProductStatus(product) {
    if (product.status === "Descarte") {
      return "Descarte";
    }

    if (
      product.isExpired ||
      (product.isForDiscard && product.status !== "Descarte")
    ) {
      return "Expirado";
    }

    if (product.conservationState === "Avariado") {
      return "Avariado";
    }

    if (product.conservationState === "Razoável") {
      return "Razoável";
    }

    return product.status || "Activo";
  }

  function getStatusBadge(status) {
    const styles = {
      "Descarte": "background:#fee2e2;color:#991b1b;",
      "Expirado": "background:#ffedd5;color:#9a3412;",
      "Avariado": "background:#fef3c7;color:#92400e;",
      "Razoável": "background:#e0f2fe;color:#075985;",
      "Activo": "background:#dcfce7;color:#166534;"
    };

    const style = styles[status] || "background:#e2e8f0;color:#334155;";

    return `<span style="display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;${style}">${esc(status)}</span>`;
  }

  /*
   * Apresenta os registos de auditoria recebidos do backend.
   */
  function renderAuditLogs() {
    const tbody = document.getElementById("adminAuditTableBody");

    if (!tbody) return;

    const auditLogs = Array.isArray(UGS.state.auditLogs)
      ? UGS.state.auditLogs
      : [];

    if (!auditLogs.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="5" style="text-align:center;color:#64748b;">
            Ainda não existem registos de auditoria.
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = auditLogs.map((log) => `
      <tr>
        <td>${esc(log.at || "—")}</td>
        <td>${esc(log.user || "Sistema")}</td>
        <td>${esc(log.action || "—")}</td>
        <td>${esc(log.entity || "—")}</td>
        <td>${esc(log.code || "—")}</td>
      </tr>
    `).join("");
  }

  document.getElementById("adminWelcome").textContent =
    `Sessão activa: ${session.name} (${session.email})`;

  document.getElementById("btnGoWebApp").addEventListener("click", () => {
    window.location.href = UGS.PATHS.web;
  });

  document.getElementById("btnAdminLogout").addEventListener("click", () => {
    UGS.logout();
  });

  function renderAdmin() {
    const users = UGS.users.all();
    const products = UGS.products.all();
    const orders = UGS.orders.all();
    const stats = UGS.state.adminStats || {};

    document.getElementById("kpiColabs").textContent = users.length;
    document.getElementById("kpiTotalProdutos").textContent = products.length;
    document.getElementById("kpiTotalUtentes").textContent =
      stats.patientsCount || 0;
    document.getElementById("kpiHospital").textContent =
      stats.hospitalReferrals || 0;

    syncAdminAvatarUI();

    const tbody = document.getElementById("colabsTableBody");

    tbody.innerHTML = users.map((u) => `
      <tr>
        <td>${esc(u.id)}</td>
        <td>
          <div class="table-user-cell">
            <span class="table-avatar">
              ${u.avatar
                ? `<img src="${esc(u.avatar)}" alt="${esc(u.name)}" />`
                : initials(u.name)}
            </span>
            <strong>${esc(u.name)}</strong>
          </div>
        </td>
        <td>${esc(u.email)}</td>
        <td>${esc(getRoleLabel(u.role))}</td>
        <td>${esc(u.turno || "Turno Regular")}</td>
        <td>
          <button type="button" class="btn-outline-dark" onclick="editColab('${esc(u.id)}')">Editar</button>
          <button type="button" class="btn-outline-dark" onclick="removeColab('${esc(u.id)}')">Remover</button>
        </td>
      </tr>
    `).join("");

    const prodTbody = document.getElementById("adminProductsTableBody");

    prodTbody.innerHTML = products.length
      ? products.map((p) => {
          const status = getProductStatus(p);

          return `
            <tr>
              <td>
                <div class="table-prod-thumb">
                  ${p.image
                    ? `<img src="${esc(p.image)}" alt="${esc(p.name)}" />`
                    : "CLN"}
                </div>
              </td>
              <td><strong>${esc(p.id)}</strong></td>
              <td>
                <strong>${esc(p.name)}</strong>
                <div style="font-size:11px;color:#64748b;margin-top:3px;">
                  ${esc(p.itemType || "Medicamento")}
                  ${p.batchNumber ? " · Lote: " + esc(p.batchNumber) : ""}
                </div>
              </td>
              <td>${esc(p.category)}</td>
              <td>${p.qty} un.</td>
              <td>
                <div style="display:flex;flex-direction:column;align-items:flex-start;gap:5px;">
                  <span style="font-size:12px;">${esc(p.origin || "Compra")}</span>
                  ${getStatusBadge(status)}
                </div>
              </td>
              <td>${esc(p.expiry || "—")}</td>
              <td>
                <button type="button" class="btn-outline-dark" onclick="editAdminProd('${esc(p.id)}')">Editar</button>
                ${p.status !== "Descarte"
                  ? `<button type="button" class="btn-outline-dark" onclick="discardAdminProd('${esc(p.id)}')">Registar descarte</button>`
                  : ""}
                <button type="button" class="btn-outline-dark" onclick="removeAdminProd('${esc(p.id)}')">Remover</button>
              </td>
            </tr>
          `;
        }).join("")
      : '<tr><td colspan="8" style="text-align:center;color:#64748b;">Nenhum serviço ou insumo registado.</td></tr>';

    const summary = document.getElementById("adminReportSummary");

    summary.innerHTML = `
      <p><strong>Total de atendimentos registados:</strong> ${orders.length}</p>
      <p><strong>Casos de Emergência / Muito Urgente:</strong> ${stats.emergencyCount || 0}</p>
      <p><strong>Retornos imediatos à sala de aula:</strong> ${stats.classroomReturns || 0}</p>
      <p><strong>Total de serviços e insumos no catálogo:</strong> ${products.length}</p>
    `;

    renderAuditLogs();
  }

  function activateTab(name) {
    const btn = document.querySelector(
      '.admin-nav-btn[data-tab="' + name + '"]'
    );

    if (!btn) return;

    const tab = document.getElementById("tab-" + name);

    if (!tab) return;

    document.querySelectorAll(".admin-nav-btn").forEach((b) => {
      b.classList.remove("is-active");
    });

    btn.classList.add("is-active");

    document.querySelectorAll(".admin-tab").forEach((t) => {
      t.classList.remove("is-active");
    });

    tab.classList.add("is-active");

    try {
      history.replaceState(null, "", "#" + name);
    } catch (e) {}
  }

  document.querySelectorAll(".admin-nav-btn").forEach((btn) => {
    btn.addEventListener("click", () => activateTab(btn.dataset.tab));
  });

  if (location.hash) {
    activateTab(location.hash.slice(1));
  }

  document.getElementById("adminProfileImgInput").addEventListener("change", (e) => {
    const file = e.target.files[0];
    if (!file) return;

    UGS.compressImage(file, 240, (dataUrl) => {
      const prof = UGS.profile.get();
      prof.avatar = dataUrl;

      UGS.profile.save(prof)
        .then(() => {
          renderAdmin();
          UGS.ui.toast("Foto de perfil da Direção Clínica actualizada!");
        })
        .catch((err) => UGS.ui.toast(err.message, true));
    });
  });

  document.getElementById("btnRemoveAdminProfileImg").addEventListener("click", () => {
    const prof = UGS.profile.get();
    prof.avatar = "";

    UGS.profile.save(prof)
      .then(() => {
        document.getElementById("adminProfileImgInput").value = "";
        renderAdmin();
        UGS.ui.toast("Foto removida.");
      })
      .catch((err) => UGS.ui.toast(err.message, true));
  });

  document.getElementById("colabAvatarInput").addEventListener("change", (e) => {
    const file = e.target.files[0];
    if (!file) return;

    UGS.compressImage(file, 240, (dataUrl) => {
      pendingColabAvatar = dataUrl;
      setColabAvatarPreview(dataUrl);
    });
  });

  document.getElementById("btnClearColabAvatar").addEventListener("click", () => {
    pendingColabAvatar = "";
    document.getElementById("colabAvatarInput").value = "";
    setColabAvatarPreview("", document.getElementById("colabNome").value);
  });

  document.getElementById("btnOpenColabModal").addEventListener("click", () => {
    document.getElementById("formColab").reset();
    document.getElementById("colabId").value = "";

    const passwordInput = document.getElementById("colabPass");
    passwordInput.value = "";
    passwordInput.required = true;
    passwordInput.placeholder = "";

    pendingColabAvatar = "";
    setColabAvatarPreview("", "IMG");

    document.getElementById("modalColabTitle").textContent = "Novo Colaborador";
    document.getElementById("modalColab").classList.add("is-open");
  });

  document.getElementById("btnCloseColab").addEventListener("click", () => {
    document.getElementById("modalColab").classList.remove("is-open");
  });

  document.getElementById("formColab").addEventListener("submit", (e) => {
    e.preventDefault();

    const id = document.getElementById("colabId").value;

    const payload = {
      name: document.getElementById("colabNome").value.trim(),
      email: document.getElementById("colabEmail").value.trim().toLowerCase(),
      role: document.getElementById("colabRole").value,
      turno: document.getElementById("colabTurno").value,
      password: document.getElementById("colabPass").value,
      avatar: pendingColabAvatar
    };

    const req = id
      ? UGS.users.update(id, payload)
      : UGS.users.create(payload);

    req.then(() => {
      document.getElementById("modalColab").classList.remove("is-open");
      renderAdmin();
      UGS.ui.toast(id ? "Colaborador actualizado!" : "Colaborador registado!");
    }).catch((err) => UGS.ui.toast(err.message, true));
  });

  window.editColab = function (id) {
    const u = UGS.users.all().find((x) => x.id === id);
    if (!u) return;

    document.getElementById("colabId").value = u.id;
    document.getElementById("colabNome").value = u.name;
    document.getElementById("colabEmail").value = u.email;
    document.getElementById("colabRole").value = u.role;
    document.getElementById("colabTurno").value = u.turno || "Integral";
    document.getElementById("colabPass").value = "";
    document.getElementById("colabPass").required = false;
    document.getElementById("colabPass").placeholder =
      "Deixar em branco para manter";

    document.getElementById("colabAvatarInput").value = "";
    pendingColabAvatar = u.avatar || "";

    setColabAvatarPreview(pendingColabAvatar, u.name);

    document.getElementById("modalColabTitle").textContent = "Editar Colaborador";
    document.getElementById("modalColab").classList.add("is-open");
  };

  window.removeColab = function (id) {
    const user = UGS.users.all().find((u) => u.id === id);
    if (!user) return;

    const confirmed = window.confirm(
      `Tem a certeza de que pretende remover o colaborador "${user.name}"?`
    );

    if (!confirmed) return;

    UGS.users.remove(id)
      .then(() => {
        renderAdmin();
        UGS.ui.toast("Colaborador removido.");
      })
      .catch((err) => UGS.ui.toast(err.message, true));
  };

  document.getElementById("adminProdImgInput").addEventListener("change", (e) => {
    const file = e.target.files[0];
    if (!file) return;

    UGS.compressImage(file, 320, (dataUrl) => {
      pendingProdImage = dataUrl;
      setProdImgPreview(dataUrl);
    });
  });

  document.getElementById("btnClearProdImg").addEventListener("click", () => {
    pendingProdImage = "";
    document.getElementById("adminProdImgInput").value = "";
    setProdImgPreview("");
  });

  function openNewProdutoModal() {
    document.getElementById("formProduto").reset();
    document.getElementById("adminProdOriginalId").value = "";
    document.getElementById("adminProdSku").readOnly = false;

    document.getElementById("adminProdSku").value =
      "CLN-" + Math.floor(1120 + Math.random() * 880);

    document.getElementById("adminProdResp").value =
      session.name || "Dra. Ana Mendes";

    document.getElementById("adminProdExpiry").value = UGS.addDays(365);

    populateProductCategories("");

    pendingProdImage = "";
    setProdImgPreview("");

    document.getElementById("modalProdutoTitle").textContent =
      "Novo Serviço / Insumo";

    document.getElementById("modalProduto").classList.add("is-open");
  }

  document.getElementById("btnOpenProdModal").addEventListener(
    "click",
    openNewProdutoModal
  );

  document.getElementById("btnOpenProdModalTab").addEventListener(
    "click",
    openNewProdutoModal
  );

  document.getElementById("btnCloseProduto").addEventListener("click", () => {
    document.getElementById("modalProduto").classList.remove("is-open");
  });

  document.getElementById("formProduto").addEventListener("submit", (e) => {
    e.preventDefault();

    const origId = document.getElementById("adminProdOriginalId").value;

    const payload = {
      code: document.getElementById("adminProdSku").value.trim(),
      name: document.getElementById("adminProdNome").value.trim(),
      category: document.getElementById("adminProdCat").value,
      itemType: document.getElementById("adminProdType").value,
      origin: document.getElementById("adminProdOrigin").value,
      batchNumber: document.getElementById("adminProdBatch").value.trim(),
      resp: document.getElementById("adminProdResp").value.trim(),
      qty: Number(document.getElementById("adminProdQty").value),
      conservationState: document.getElementById("adminProdConservation").value,
      expiry: document.getElementById("adminProdExpiry").value,
      image: pendingProdImage
    };

    const req = origId
      ? UGS.products.update(origId, payload)
      : UGS.products.create(payload);

    req.then(() => {
      document.getElementById("modalProduto").classList.remove("is-open");
      activateTab("produtos");
      renderAdmin();

      UGS.ui.toast(
        origId ? "Serviço actualizado!" : "Serviço adicionado!"
      );
    }).catch((err) => UGS.ui.toast(err.message, true));
  });

  window.editAdminProd = function (id) {
    const p = UGS.products.all().find((x) => x.id === id);
    if (!p) return;

    document.getElementById("adminProdOriginalId").value = p.id;
    document.getElementById("adminProdNome").value = p.name;
    document.getElementById("adminProdSku").value = p.id;
    document.getElementById("adminProdSku").readOnly = true;

    populateProductCategories(p.category || "");

    document.getElementById("adminProdType").value =
      p.itemType || "Medicamento";

    document.getElementById("adminProdOrigin").value =
      p.origin || "Compra";

    document.getElementById("adminProdBatch").value =
      p.batchNumber || "";

    document.getElementById("adminProdResp").value = p.resp || "";
    document.getElementById("adminProdQty").value = p.qty ?? 0;

    document.getElementById("adminProdConservation").value =
      p.conservationState || "Bom";

    document.getElementById("adminProdExpiry").value = p.expiry || "";

    document.getElementById("adminProdImgInput").value = "";
    pendingProdImage = p.image || "";

    setProdImgPreview(pendingProdImage);

    document.getElementById("modalProdutoTitle").textContent =
      "Editar Serviço / Insumo";

    document.getElementById("modalProduto").classList.add("is-open");
  };

  /*
   * Regista o descarte através da API já existente no core.js.
   */
  window.discardAdminProd = function (id) {
    const product = UGS.products.all().find((p) => p.id === id);
    if (!product) return;

    const reason = window.prompt(
      `Indique o motivo do descarte de "${product.name}":`
    );

    if (reason === null) return;

    if (!reason.trim()) {
      UGS.ui.toast("É obrigatório indicar o motivo do descarte.", true);
      return;
    }

    const confirmed = window.confirm(
      `Confirma o registo do descarte de "${product.name}"?`
    );

    if (!confirmed) return;

    UGS.products.discard(id, reason.trim())
      .then(() => {
        renderAdmin();
        UGS.ui.toast("Descarte registado com sucesso!");
      })
      .catch((err) => UGS.ui.toast(err.message, true));
  };

  window.removeAdminProd = function (id) {
    const product = UGS.products.all().find((p) => p.id === id);
    if (!product) return;

    const confirmed = window.confirm(
      `Tem a certeza de que pretende remover o serviço ou insumo "${product.name}"?`
    );

    if (!confirmed) return;

    UGS.products.remove(id)
      .then(() => {
        renderAdmin();
        UGS.ui.toast("Serviço removido.");
      })
      .catch((err) => UGS.ui.toast(err.message, true));
  };

  renderAdmin();

  UGS.onChange(() => renderAdmin());

  UGS.ui.countUpAll(".kpi-box strong");
  UGS.ui.reveal(document, ".kpi-box, .panel-card");

  requestAnimationFrame(() => UGS.loader.ready());
})();