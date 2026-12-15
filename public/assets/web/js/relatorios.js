/* Página: Relatórios — RF13 (diário/semanal/mensal), sexo, categoria, queixas, stock e descarte. */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = UGS.esc, ui = UGS.ui;
  var currentPeriod = "monthly";
  var PERIOD_LABELS = { daily: "Diário", weekly: "Semanal", monthly: "Mensal" };

  function item(dotCls, html, meta, i) {
    return '<li class="activity-item" style="--r:' + i + '"><span class="activity-dot ' + dotCls + '"></span><span class="activity-main">' + html + '</span><span class="activity-meta">' + meta + "</span></li>";
  }

  function renderStats(stats, first) {
    $("periodBadge").textContent = PERIOD_LABELS[currentPeriod] || "Mensal";
    var data = [
      ["Atendimentos (" + PERIOD_LABELS[currentPeriod] + ")", stats.totalAttendances || 0, "Serviço gratuito UGS"],
      ["Casos Reincidentes", stats.recurrentCases || 0, "Notificados ao Apoio"],
      ["Encaminhamentos Hospital", stats.hospitalReferrals || 0, "Urgências / Glasgow ≤ 8"],
      ["Expirados / Descarte", stats.expiredOrDiscardMeds || 0, "Separados p/ descarte"]
    ];
    $("reportKpis").innerHTML = data.map(function (k) {
      return '<article class="glass-card"><span class="card-title">' + k[0] + '</span><span class="kpi-val">0</span><span class="kpi-sub">' + k[2] + "</span></article>";
    }).join("");
    $("reportKpis").querySelectorAll(".kpi-val").forEach(function (el, i) {
      if (first) ui.countUp(el, data[i][1]); else el.textContent = data[i][1];
    });

    var sex = stats.bySex || {};
    var cat = stats.byCategory || {};
    var demoRows = [
      item("activity-dot--ok", "<strong>Sexo Feminino (F)</strong>", (sex.F || 0) + " atend.", 0),
      item("", "<strong>Sexo Masculino (M)</strong>", (sex.M || 0) + " atend.", 1),
      item("", "<strong>Discentes</strong>", (cat.Discente || 0) + " atend.", 2),
      item("", "<strong>Docentes</strong>", (cat.Docente || 0) + " atend.", 3),
      item("", "<strong>PTA</strong> · <strong>Casos Extra</strong>", (cat.PTA || 0) + " / " + (cat["Caso Extra"] || 0), 4)
    ];
    $("reportDemographics").innerHTML = demoRows.join("");

    var comps = stats.topComplaints || [];
    $("reportComplaints").innerHTML = comps.length ? comps.map(function (c, i) {
      return item("activity-dot--warn", "<strong>" + esc(c.complaint) + "</strong>", c.count + " caso(s)", i);
    }).join("") : '<li class="empty-state">Sem queixas registadas neste período.</li>';
  }

  function renderInventoryAlerts() {
    var products = UGS.products.all();
    var low = products.filter(function (p) { return UGS.products.isLow(p) || p.conservationState === "Avariado"; }).sort(function (a, b) { return a.qty - b.qty; });
    var exp = products.filter(function (p) { return p.isForDiscard || UGS.daysUntil(p.expiry) <= 120; }).sort(function (a, b) { return new Date(a.expiry) - new Date(b.expiry); });

    $("lowTag").textContent = low.length;
    $("reportLow").innerHTML = low.length ? low.map(function (p, i) {
      var label = p.conservationState === "Avariado" ? "Avariado" : (p.qty === 0 ? "Esgotado" : p.qty + " un.");
      return item(p.qty === 0 || p.conservationState === "Avariado" ? "activity-dot--danger" : "activity-dot--warn",
        "<strong>" + esc(p.name) + "</strong> · " + esc(p.id), label, i);
    }).join("") : '<li class="empty-state">Sem alertas de stock ou materiais avariados.</li>';

    $("expTag").textContent = exp.length;
    $("reportExpiry").innerHTML = exp.length ? exp.map(function (p, i) {
      var d = UGS.daysUntil(p.expiry);
      var meta = p.status === "Descarte" ? "Descarte" : (d < 0 ? "EXPIRADO" : d + " dias");
      return item(d <= 30 || p.isForDiscard ? "activity-dot--danger" : "activity-dot--warn",
        "<strong>" + esc(p.name) + "</strong> · " + esc(p.expiry), meta, i);
    }).join("") : '<li class="empty-state">Nenhum item próximo da validade.</li>';
  }

  function loadPeriod(period, first) {
    currentPeriod = period;
    var cached = UGS.state.statistics && UGS.state.statistics[period];
    if (cached && first) {
      renderStats(cached, true);
      return;
    }
    UGS.api("/api/v1/reports/statistics?period=" + encodeURIComponent(period))
      .then(function (stats) { renderStats(stats, first); })
      .catch(function (err) { ui.toast(err.message, true); });
  }

  $("reportPeriodSelect").addEventListener("change", function (e) { loadPeriod(e.target.value, false); });
  $("reportExportBtn").addEventListener("click", function () {
    window.location.href = "/api/v1/reports/export-csv";
    ui.toast("Relatório CSV exportado!");
  });

  renderInventoryAlerts();
  loadPeriod("monthly", true);
});
