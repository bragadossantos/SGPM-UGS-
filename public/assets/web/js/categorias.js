/* Página: Especialidades — resumo por especialidade; clicar abre Serviços & Insumos já filtrado. */
UGS.page(function () {
  var grid = document.getElementById("categoriesGrid");

  function render() {
    var products = UGS.products.all();
    var cats = Array.from(new Set(products.map(function (p) { return p.category; }))).sort();
    var totalUnits = products.reduce(function (a, p) { return a + p.qty; }, 0) || 1;

    grid.innerHTML = cats.map(function (c) {
      var items = products.filter(function (p) { return p.category === c; });
      var qty = items.reduce(function (a, p) { return a + p.qty; }, 0);
      var low = items.filter(UGS.products.isLow).length;
      var pct = Math.round(qty / totalUnits * 100);
      return '<a class="glass-card" style="cursor:pointer;text-decoration:none;color:inherit;display:block;" href="/servicos?cat=' + encodeURIComponent(c) + '">' +
        '<div class="card-head"><h2 class="card-title">' + UGS.esc(c) + '</h2><span class="card-tag">' + items.length + " serviços</span></div>" +
        '<p class="page-sub">' + qty + " vagas/recursos disponíveis na clínica." + (low ? ' <strong style="color:var(--danger);">' + low + " em alerta.</strong>" : "") + "</p>" +
        '<div class="bar-track" title="' + pct + '% do estoque total"><span class="bar-fill" data-w="' + pct + '"></span></div></a>';
    }).join("") || '<p class="empty-state">Sem especialidades para mostrar.</p>';

    UGS.ui.reveal(grid, ".glass-card");
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        grid.querySelectorAll(".bar-fill").forEach(function (b) { b.style.width = b.getAttribute("data-w") + "%"; });
      });
    });
  }

  UGS.onChange(function (key) { if (key === UGS.KEYS.products) render(); });
  render();
});
