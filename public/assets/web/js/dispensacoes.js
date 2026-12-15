/* Página: Atendimentos — histórico e registo de novas saídas (abate o stock). */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = UGS.esc, ui = UGS.ui, modal = $("dispenseModal");

  function dateLabel(iso) {
    var d = UGS.daysUntil(iso);
    return d === 0 ? "Hoje" : d === -1 ? "Ontem" : iso ? iso.split("-").reverse().join("/") : "—";
  }

  function render(flashId) {
    var orders = UGS.orders.all();
    $("ordersTableBody").innerHTML = orders.length ? orders.map(function (o) {
      return '<tr data-row="' + esc(o.id) + '"><td><strong>' + esc(o.id) + '</strong><br><span class="prod-sku">' + dateLabel(o.date) + "</span></td><td>" + esc(o.requester) + "</td><td>" + esc(o.item) +
        "</td><td>" + o.qty + ' un.</td><td><span class="cat-pill">' + esc(o.status) + "</span></td></tr>";
    }).join("") : '<tr><td colspan="5" class="empty-state">Ainda sem atendimentos registados.</td></tr>';
    if (flashId) { var r = document.querySelector('[data-row="' + flashId + '"]'); if (r) { r.style.animation = "none"; r.classList.add("row-flash"); } }
  }

  function fillForm() {
    var products = UGS.products.all();
    var sel = $("dispProduct"), prev = sel.value;
    sel.innerHTML = products.map(function (p) {
      return '<option value="' + esc(p.id) + '"' + (p.qty === 0 ? " disabled" : "") + ">" + esc(p.name) + " — " + (p.qty === 0 ? "indisponível" : p.qty + " un.") + "</option>";
    }).join("");
    if (prev) sel.value = prev;
    if (sel.selectedOptions[0] && sel.selectedOptions[0].disabled) {
      var first = Array.from(sel.options).filter(function (o) { return !o.disabled; })[0];
      if (first) sel.value = first.value;
    }
    var names = Array.from(new Set(UGS.orders.all().map(function (o) { return o.requester; })));
    $("dispRequesters").innerHTML = names.map(function (n) { return '<option value="' + esc(n) + '">'; }).join("");
    hint();
  }

  function hint() {
    var p = UGS.products.all().filter(function (x) { return x.id === $("dispProduct").value; })[0];
    $("dispStockHint").textContent = p ? "Disponível: " + p.qty + " un." : "";
    if (p) $("dispQty").max = p.qty;
  }
  $("dispProduct").addEventListener("change", hint);

  $("openDispenseBtn").addEventListener("click", function () {
    $("dispenseForm").reset(); fillForm(); $("dispQty").value = 1; ui.openModal(modal);
  });
  function close() { ui.closeModal(modal); }
  $("closeDispenseModal").addEventListener("click", close);
  $("cancelDispenseModal").addEventListener("click", close);

  $("dispenseForm").addEventListener("submit", function (e) {
    e.preventDefault();
    UGS.dispense({
      productId: $("dispProduct").value,
      qty: Number($("dispQty").value),
      requester: $("dispRequester").value.trim()
    }).then(function (res) {
      if (!res.ok) { ui.toast(res.error, true); return; }
      close();
      render(res.order.id);
      ui.toast("Atendimento " + res.order.id + " registado. Restam " + res.product.qty + " un. de " + res.product.name + ".");
    });
  });

  UGS.onChange(function (key) { if (key === UGS.KEYS.orders) render(); });
  render();
});
