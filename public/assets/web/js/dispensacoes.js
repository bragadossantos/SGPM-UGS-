/* Página: Atendimentos & Triagem — Manchester, Glasgow, Sinais Vitais, Alergias, Reincidência e FEFO. */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = UGS.esc, ui = UGS.ui;
  var modal = $("dispenseModal"), patientModal = $("patientModal");
  var searchQuery = "";

  function dateLabel(iso) {
    var d = UGS.daysUntil(iso);
    return d === 0 ? "Hoje" : d === -1 ? "Ontem" : iso ? iso.split("-").reverse().join("/") : "—";
  }

  function manchesterColor(level) {
    switch (level) {
      case "Emergência": return "background:#fee2e2;color:#b91c1c;";
      case "Muito Urgente": return "background:#ffedd5;color:#c2410c;";
      case "Urgente": return "background:#fef3c7;color:#92400e;";
      case "Pouco Urgente": return "background:#dcfce7;color:#166534;";
      default: return "background:#dbeafe;color:#1d4ed8;";
    }
  }

  function render(flashId) {
    var q = searchQuery.trim().toLowerCase();
    var orders = UGS.orders.all().filter(function (o) {
      if (!q) return true;
      return [o.requester, o.chiefComplaint, o.id, o.attendedBy, o.item].some(function (v) {
        return String(v || "").toLowerCase().indexOf(q) !== -1;
      });
    });

    $("ordersTableBody").innerHTML = orders.length ? orders.map(function (o) {
      var recBadge = o.isRecurrent ? ' <span class="cat-pill" style="background:#fee2e2;color:#b91c1c;">Reincidente (' + o.recurrenceCount + 'x)</span>' : "";
      var vitBadge = o.vitals && o.vitals.abnormal ? ' <span class="cat-pill" style="background:#fef3c7;color:#92400e;">Sinais Alterados</span>' : "";
      var glasgowText = o.glasgowScore ? " · Glasgow " + o.glasgowScore + " (" + esc(o.glasgowClass || "") + ")" : "";
      return '<tr data-row="' + esc(o.id) + '">' +
        '<td><strong>' + esc(o.id) + '</strong><br><span class="prod-sku">' + dateLabel(o.date) + "</span></td>" +
        '<td><strong>' + esc(o.requester) + '</strong>' + recBadge + '<br><span class="prod-sku">' + esc(o.chiefComplaint || o.item) + "</span>" + vitBadge + "</td>" +
        '<td><span class="cat-pill" style="' + manchesterColor(o.manchester) + '">' + esc(o.manchester || "Não Urgente") + '</span><br><span class="prod-sku">' + glasgowText + "</span></td>" +
        "<td>" + esc(o.item) + " (" + o.qty + " un.)</td>" +
        '<td><strong>' + esc(o.destino || "Sala de Aula") + '</strong><br><span class="prod-sku">Atendido por: ' + esc(o.attendedBy || "Enfermagem") + "</span></td></tr>";
    }).join("") : '<tr><td colspan="5" class="empty-state">Nenhum atendimento encontrado.</td></tr>';

    if (flashId) {
      var r = document.querySelector('[data-row="' + flashId + '"]');
      if (r) { r.style.animation = "none"; r.classList.add("row-flash"); }
    }
  }

  function updateAllergyBanner() {
    var code = $("dispPatient").value;
    var p = UGS.patients.all().filter(function (x) { return x.id === code; })[0];
    var banner = $("allergyAlertBanner");
    if (p) {
      $("dispRequester").value = p.name;
      if (p.hasAllergies) {
        banner.style.display = "block";
        banner.innerHTML = "<strong>ALERTA DE ALERGIA (RF04):</strong> " + esc(p.allergies) +
          (p.antecedents ? " · <strong>Antecedentes:</strong> " + esc(p.antecedents) : "") +
          " — Confirme a verificação antes de administrar qualquer fármaco.";
      } else {
        banner.style.display = "none";
      }
    } else {
      banner.style.display = "none";
    }
  }

  function fillForm() {
    var patients = UGS.patients.all();
    $("dispPatient").innerHTML = '<option value="">— Caso Extra / Digitar nome —</option>' +
      patients.map(function (p) {
        return '<option value="' + esc(p.id) + '">' + esc(p.name) + " (" + esc(p.category) + " · " + esc(p.sex) + ")" + (p.hasAllergies ? " [ALERGIA!]" : "") + "</option>";
      }).join("");

    var products = UGS.products.all();
    var sel = $("dispProduct");
    sel.innerHTML = products.map(function (p) {
      var disabled = p.qty === 0 || p.isForDiscard;
      var suffix = p.isForDiscard ? "EXPIRADO / DESCARTE" : (p.qty === 0 ? "esgotado" : p.qty + " un. · val. " + p.expiry);
      return '<option value="' + esc(p.id) + '"' + (disabled ? " disabled" : "") + ">" + esc(p.name) + " — " + suffix + "</option>";
    }).join("");

    var firstValid = Array.from(sel.options).filter(function (o) { return !o.disabled; })[0];
    if (firstValid) sel.value = firstValid.value;
    hint();
    updateAllergyBanner();
  }

  function hint() {
    var p = UGS.products.all().filter(function (x) { return x.id === $("dispProduct").value; })[0];
    $("dispStockHint").textContent = p ? "Disponível: " + p.qty + " un. (FEFO · val. " + p.expiry + ")" : "";
    if (p) $("dispQty").max = p.qty;
  }

  $("dispPatient").addEventListener("change", updateAllergyBanner);
  $("dispProduct").addEventListener("change", hint);
  $("dispGlasgow").addEventListener("input", function () {
    var v = Number(this.value);
    if (v && v <= 8) {
      $("dispDestination").value = "Hospital";
      $("dispManchester").value = "Emergência";
      $("glasgowHint").textContent = "GRAVE (≤8): Exige encaminhamento hospitalar imediato e contacto ao encarregado!";
    } else if (v <= 12) {
      $("glasgowHint").textContent = "Moderado (9–12): Vigilância clínica apertada.";
    } else {
      $("glasgowHint").textContent = "Leve (13–15): Consciência preservada.";
    }
  });

  $("attendanceSearchInput").addEventListener("input", function (e) { searchQuery = e.target.value; render(); });
  UGS.shell.onSearch(function (v) { searchQuery = v; $("attendanceSearchInput").value = v; render(); });

  $("openDispenseBtn").addEventListener("click", function () {
    $("dispenseForm").reset(); fillForm(); $("dispQty").value = 1; $("dispGlasgow").value = 15; ui.openModal(modal);
  });
  $("closeDispenseModal").addEventListener("click", function () { ui.closeModal(modal); });
  $("cancelDispenseModal").addEventListener("click", function () { ui.closeModal(modal); });

  $("dispenseForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var payload = {
      productId: $("dispProduct").value,
      qty: Number($("dispQty").value),
      patientCode: $("dispPatient").value || null,
      requester: $("dispRequester").value.trim(),
      chiefComplaint: $("dispComplaint").value.trim(),
      manchester_level: $("dispManchester").value,
      glasgow_score: $("dispGlasgow").value ? Number($("dispGlasgow").value) : null,
      temperature: $("dispTemp").value ? Number($("dispTemp").value) : null,
      bp_systolic: $("dispBpSys").value ? Number($("dispBpSys").value) : null,
      bp_diastolic: $("dispBpDia").value ? Number($("dispBpDia").value) : null,
      heart_rate: $("dispHr").value ? Number($("dispHr").value) : null,
      spo2: $("dispSpo2").value ? Number($("dispSpo2").value) : null,
      destination: $("dispDestination").value,
      nursing_diary: $("dispDiary").value.trim(),
      allergy_checked: $("dispAllergyChecked").checked,
      guardian_contacted: $("dispGuardianContacted").checked,
      shows_resistance: $("dispResistance").checked
    };

    UGS.dispense(payload).then(function (res) {
      if (!res.ok) { ui.toast(res.error, true); return; }
      ui.closeModal(modal);
      render(res.order.id);
      var extra = res.order.isRecurrent ? " ALERTA: Reincidência notificada ao Apoio ao Estudante!" : "";
      ui.toast("Atendimento " + res.order.id + " registado." + extra);
    });
  });

  $("openPatientBtn").addEventListener("click", function () {
    $("patientForm").reset(); ui.openModal(patientModal);
  });
  $("closePatientModal").addEventListener("click", function () { ui.closeModal(patientModal); });
  $("cancelPatientModal").addEventListener("click", function () { ui.closeModal(patientModal); });

  $("patientForm").addEventListener("submit", function (e) {
    e.preventDefault();
    UGS.patients.create({
      name: $("patName").value.trim(),
      category: $("patCategory").value,
      sex: $("patSex").value,
      academicId: $("patAcademicId").value.trim() || null,
      antecedents: $("patAntecedents").value.trim() || null,
      allergies: $("patAllergies").value.trim() || null,
      guardianName: $("patGuardianName").value.trim() || null,
      guardianPhone: $("patGuardianPhone").value.trim() || null
    }).then(function (pat) {
      ui.closeModal(patientModal);
      ui.toast("Utente " + pat.name + " (" + pat.id + ") cadastrado!");
    }).catch(function (err) { ui.toast(err.message, true); });
  });

  UGS.onChange(function (key) { if (key === UGS.KEYS.orders) render(); });
  render();
});
