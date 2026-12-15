/* Página: Relatórios — stock crítico, validades e exportação CSV. */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = UGS.esc, ui = UGS.ui;

  function item(dotCls, html, meta, i) {
    return '<li class="activity-item" style="--r:' + i + '"><span class="activity-dot ' + dotCls + '"></span><span class="activity-main">' + html + '</span><span class="activity-meta">' + meta + "</span></li>";
  }

  function render(first) {
    var products = UGS.products.all();
    var low = products.filter(UGS.products.isLow).sort(function (a, b) { return a.qty - b.qty; });
    var exp = products.filter(function (p) { return UGS.daysUntil(p.expiry) <= 120; }).sort(function (a, b) { return new Date(a.expiry) - new Date(b.expiry); });
    var value = products.reduce(function (a, p) { return a + p.qty * p.unitPrice; }, 0);
    var data = [
      ["Serviços ativos", products.length, "No catálogo clínico", null],
      ["Disponib. baixa", low.length, "≤ 5 vagas/un.", null],
      ["Vigência próxima", exp.length, "Até 120 dias", null],
      ["Valor estimado", value, "Tarifa × quantidade", UGS.money]
    ];
    $("reportKpis").innerHTML = data.map(function (k) { return '<article class="glass-card"><span class="card-title">' + k[0] + '</span><span class="kpi-val">0</span><span class="kpi-sub">' + k[2] + "</span></article>"; }).join("");
    $("reportKpis").querySelectorAll(".kpi-val").forEach(function (el, i) {
      var fmt = data[i][3] ? function (n) { return data[i][3](Math.round(n)); } : null;
      if (first === true) ui.countUp(el, data[i][1], { format: fmt }); else el.textContent = fmt ? fmt(data[i][1]) : data[i][1];
    });

    $("lowTag").textContent = low.length;
    $("reportLow").innerHTML = low.length ? low.map(function (p, i) {
      return item(p.qty === 0 ? "activity-dot--danger" : "activity-dot--warn", "<strong>" + esc(p.name) + "</strong> · " + esc(p.id), p.qty === 0 ? "Esgotado" : p.qty + " un.", i);
    }).join("") : '<li class="empty-state">Nenhum serviço ou insumo com disponibilidade crítica.</li>';

    $("expTag").textContent = exp.length;
    $("reportExpiry").innerHTML = exp.length ? exp.map(function (p, i) {
      var d = UGS.daysUntil(p.expiry);
      return item(d <= 30 ? "activity-dot--danger" : "activity-dot--warn", "<strong>" + esc(p.name) + "</strong> · " + esc(p.expiry), d < 0 ? "Vencido" : d + " dias", i);
    }).join("") : '<li class="empty-state">Nenhum item próximo da validade.</li>';
  }

  $("reportExportBtn").addEventListener("click", function () {
    window.location.href = "/api/v1/reports/export-csv";
    ui.toast("Relatório CSV exportado!");
  });

  UGS.onChange(function (key) { if (key === UGS.KEYS.products) render(false); });
  render(true);
});
