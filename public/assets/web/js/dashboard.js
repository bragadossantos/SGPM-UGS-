/* Página: Dashboard — KPIs, gráficos animados e actividade recente. */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = UGS.esc, ui = UGS.ui;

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

  function kpis(products, animate) {
    var units = products.filter(function (p) {
      return !isDiscard(p);
    }).reduce(function (a, p) {
      return a + p.qty;
    }, 0);

    var orders = UGS.orders.all();

    var discardCount = products.filter(isDiscard).length;
    var low = products.filter(isLowActive).length;
    var damaged = products.filter(isDamagedMaterial).length;
    var alertCount = products.filter(isAlert).length;

    var data = [
      ["Medicamentos & Materiais", products.length, "Posto de primeiros socorros", null, false],
      ["Unidades Disponíveis", units, "Lotes activos (FEFO)", null, false],
      ["Atendimentos Gratuitos", orders.length, "Sem facturação • UGS", null, false],
      [
        "Alertas & Descarte",
        alertCount,
        discardCount + " p/ descarte · " + low + " baixo · " + damaged + " avariados",
        null,
        true
      ]
    ];

    $("kpiGrid").innerHTML = data.map(function (k) {
      return '<article class="glass-card"><span class="card-title">' +
        k[0] + '</span><span class="kpi-val"' +
        (k[4] ? ' style="color:var(--danger);"' : "") +
        '>0</span><span class="kpi-sub">' + k[2] +
        "</span></article>";
    }).join("");

    $("kpiGrid").querySelectorAll(".kpi-val").forEach(function (el, i) {
      var fmt = data[i][3]
        ? function (n) { return data[i][3](Math.round(n)); }
        : null;

      if (animate) {
        ui.countUp(el, data[i][1], { format: fmt });
      } else {
        el.textContent = fmt ? fmt(data[i][1]) : data[i][1];
      }
    });
  }

  function radar(products) {
    var cats = UGS.products.categories().slice(0, 8);
    var sums = cats.map(function (c) {
      return products.filter(function (p) {
        return p.category === c;
      }).reduce(function (a, p) {
        return a + p.qty;
      }, 0);
    });

    var maxVal = Math.max(40, Math.max.apply(null, sums));
    var cx = 130, cy = 88, rMax = 58, grid = "", axes = "", labels = "";

    [0.33, 0.66, 1].forEach(function (sc) {
      var pts = cats.map(function (_, i) {
        var a = Math.PI * 2 * i / cats.length - Math.PI / 2;
        return (cx + Math.cos(a) * rMax * sc).toFixed(1) + "," +
          (cy + Math.sin(a) * rMax * sc).toFixed(1);
      }).join(" ");

      grid += '<polygon points="' + pts +
        '" fill="none" stroke="rgba(22,82,150,0.22)" stroke-width="1"/>';
    });

    var data = cats.map(function (c, i) {
      var a = Math.PI * 2 * i / cats.length - Math.PI / 2;

      axes += '<line x1="' + cx + '" y1="' + cy +
        '" x2="' + (cx + Math.cos(a) * rMax).toFixed(1) +
        '" y2="' + (cy + Math.sin(a) * rMax).toFixed(1) +
        '" stroke="rgba(22,82,150,0.2)" stroke-width="1"/>';

      labels += '<text x="' +
        (cx + Math.cos(a) * (rMax + 16)).toFixed(1) +
        '" y="' +
        (cy + Math.sin(a) * (rMax + 12) + 3).toFixed(1) +
        '" text-anchor="middle" font-size="9.5" font-weight="600" fill="#39516b">' +
        esc(c.split(" ")[0]) + "</text>";

      var s = Math.max(0.15, sums[i] / maxVal);

      return (cx + Math.cos(a) * rMax * s).toFixed(1) + "," +
        (cy + Math.sin(a) * rMax * s).toFixed(1);
    }).join(" ");

    $("radarChartBox").innerHTML =
      '<svg viewBox="0 0 260 176">' + grid + axes +
      '<polygon class="radar-poly" points="' + data +
      '" fill="rgba(243,112,33,0.28)" stroke="#165296" stroke-width="2"/>' +
      '<g class="fade-in-late">' + labels + "</g></svg>";
  }

  function topAndLow(products) {
    var top = products.slice().sort(function (a, b) {
      return b.sales - a.sales;
    }).slice(0, 4);

    var icon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/></svg>';

    $("topProductsGallery").innerHTML = top.map(function (p) {
      return '<div class="top-prod-tile" title="' +
        esc(p.name) + " (" + p.sales +
        ' atendimentos)"><div class="top-prod-icon" style="overflow:hidden;">' +
        (p.image
          ? '<img src="' + esc(p.image) +
            '" alt="" style="width:100%;height:100%;object-fit:cover;" />'
          : icon) +
        '</div><span class="top-prod-name">' +
        esc(p.name.split(" ")[0]) + "</span></div>";
    }).join("");

    var low = products.filter(isLowActive).slice(0, 4);

    $("lowStockBody").innerHTML = low.length
      ? low.map(function (p) {
          return "<tr><td><strong>" + esc(p.id) +
            "</strong></td><td>" + esc(p.name) +
            '</td><td class="mini-stock-badge">' +
            (p.qty === 0 ? "Esgotado" : p.qty + " un.") +
            "</td></tr>";
        }).join("")
      : '<tr><td colspan="3" style="color:var(--teal-800);padding-top:6px;">Disponibilidade regular em todos os serviços.</td></tr>';
  }

  function line(orders) {
    var names = ["Dom", "Seg", "Ter", "Qua", "Qui", "Sex", "Sáb"];
    var series = [], total = 0;

    for (var i = 5; i >= 0; i--) {
      var iso = UGS.addDays(-i);
      var sum = orders.filter(function (o) {
        return o.date === iso;
      }).reduce(function (a, o) {
        return a + o.qty;
      }, 0);

      series.push({
        v: sum,
        d: names[new Date(iso + "T00:00:00").getDay()]
      });

      total += sum;
    }

    $("weeklyTotalTag").textContent = total + " un.";

    var maxS = Math.max(10, Math.max.apply(null, series.map(function (s) {
      return s.v;
    })));

    var w = 260, h = 140, padX = 22, padY = 16;

    var pts = series.map(function (s, i) {
      return {
        x: padX + i * (w - padX * 2) / (series.length - 1),
        y: h - padY - s.v / maxS * (h - padY * 2),
        v: s.v,
        d: s.d
      };
    });

    var path = pts.map(function (p, i) {
      return (i ? "L " : "M ") +
        p.x.toFixed(1) + " " + p.y.toFixed(1);
    }).join(" ");

    var area = path + " L " + pts[pts.length - 1].x +
      " " + (h - padY) + " L " + pts[0].x +
      " " + (h - padY) + " Z";

    $("lineChartBox").innerHTML =
      '<svg viewBox="0 0 260 165"><defs><linearGradient id="lineAreaGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#f37021" stop-opacity="0.45"/><stop offset="100%" stop-color="#f37021" stop-opacity="0.02"/></linearGradient></defs>' +
      '<path class="fade-in-late" d="' + area +
      '" fill="url(#lineAreaGrad)"/>' +
      '<path class="draw-path" pathLength="600" style="--len:600" d="' +
      path +
      '" fill="none" stroke="#0d2f54" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>' +
      pts.map(function (p, i) {
        return '<circle class="chart-dot" style="--d:' + i +
          '" cx="' + p.x.toFixed(1) +
          '" cy="' + p.y.toFixed(1) +
          '" r="3.6" fill="#081e36" stroke="#ff9248" stroke-width="1.5"><title>' +
          p.v + ' un.</title></circle>' +
          '<text x="' + p.x.toFixed(1) +
          '" y="156" text-anchor="middle" font-size="9.5" font-weight="600" fill="#657d96">' +
          p.d + "</text>";
      }).join("") + "</svg>";
  }

  function lists(products, orders) {
    var recent = orders.slice(0, 5);

    $("dashActivity").innerHTML = recent.length
      ? recent.map(function (o, i) {
          var cls = o.status === "Concluído"
            ? "activity-dot--ok"
            : o.status === "Em Triagem"
              ? ""
              : "activity-dot--warn";

          return '<li class="activity-item" style="--r:' + i +
            '"><span class="activity-dot ' + cls +
            '"></span><span class="activity-main"><strong>' +
            esc(o.item) + "</strong> · " + o.qty +
            " un. para " + esc(o.requester) +
            '</span><span class="activity-meta">' +
            esc(o.id) + "</span></li>";
        }).join("")
      : '<li class="empty-state">Ainda sem atendimentos registados.</li>';

    var alerts = [];

    products.forEach(function (p) {
      var days = p.expiry ? UGS.daysUntil(p.expiry) : null;

      if (p.status === "Descarte") {
        alerts.push({
          c: "activity-dot--danger",
          t: "<strong>" + esc(p.name) + "</strong> Em descarte (separado)",
          m: "Descarte"
        });
      } else if (p.isExpired || p.isForDiscard) {
        alerts.push({
          c: "activity-dot--danger",
          t: "<strong>" + esc(p.name) + "</strong> EXPIRADO ainda activo!",
          m: "Verificar"
        });
      }

      if (isDamagedMaterial(p)) {
        alerts.push({
          c: "activity-dot--danger",
          t: "<strong>" + esc(p.name) + "</strong> Material avariado",
          m: "Verificar"
        });
      }

      if (isLowActive(p)) {
        alerts.push({
          c: p.qty === 0 ? "activity-dot--danger" : "activity-dot--warn",
          t: "<strong>" + esc(p.name) + "</strong> com apenas " + p.qty + " un.",
          m: p.qty === 0 ? "Esgotado" : "Nível baixo"
        });
      }

      if (!isDiscard(p) && days !== null && days >= 0 && days <= 30) {
        alerts.push({
          c: "activity-dot--warn",
          t: "<strong>" + esc(p.name) + "</strong> vence em breve",
          m: days + " d"
        });
      }
    });

    $("dashAttention").innerHTML = alerts.length
      ? alerts.slice(0, 6).map(function (a, i) {
          return '<li class="activity-item" style="--r:' + i +
            '"><span class="activity-dot ' + a.c +
            '"></span><span class="activity-main">' + a.t +
            '</span><span class="activity-meta">' +
            a.m + "</span></li>";
        }).join("")
      : '<li class="empty-state">Tudo em ordem: sem alertas de disponibilidade ou validade.</li>';
  }

  function renderAll(first) {
    var products = UGS.products.all();
    var orders = UGS.orders.all();

    kpis(products, first === true);
    radar(products);
    topAndLow(products);
    line(orders);
    lists(products, orders);
  }

  UGS.onChange(function (key) {
    if (key === UGS.KEYS.products || key === UGS.KEYS.orders) {
      renderAll(false);
    }
  });

  renderAll(true);
});
