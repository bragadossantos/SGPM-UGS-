<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>UGS — Serviço de Psicologia (Acesso Separado)</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/shared/img/logo-ugs-transparent.png') }}?v=2" />
  <link rel="apple-touch-icon" href="{{ asset('assets/shared/img/logo-ugs.png') }}?v=2" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
  <link rel="stylesheet" href="{{ asset('assets/admin/css/admin.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/shared/css/motion.css') }}" />
  <script>window.__UGS_BOOTSTRAP__ = @json($bootstrap);</script>
  <script src="{{ asset('assets/shared/js/core.js') }}"></script>
  <script src="{{ asset('assets/shared/js/loader.js') }}"></script>
</head>
<body>
  <div class="admin-stage">
    <aside class="admin-sidebar">
      <img class="admin-sidebar-bg" src="{{ asset('assets/shared/img/campus-ugs-sm.jpg') }}" alt="" aria-hidden="true" onerror="this.style.display='none'" />
      <div class="admin-sidebar-overlay" aria-hidden="true"></div>
      <div class="admin-brand">
        <img src="{{ asset('assets/shared/img/logo-ugs.png') }}" alt="UGS" style="background:transparent;" onerror="this.style.display='none'" />
        <div>
          <strong>Psicologia UGS</strong>
          <span>Acesso Confidencial</span>
        </div>
      </div>
      <nav class="admin-nav">
        <button type="button" class="admin-nav-btn is-active">Notificações de Reincidência</button>
      </nav>
      <div class="admin-footer">
        <button type="button" class="btn-danger" id="btnPsicoLogout">Terminar Sessão</button>
      </div>
    </aside>

    <main class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <div class="admin-avatar-sm">PS</div>
          <div>
            <h1>Serviço de Psicologia &amp; Apoio ao Estudante — UGS</h1>
            <p>Acesso isolado por confidencialidade clínica. Recebe apenas notificações autorizadas de reincidência.</p>
          </div>
        </div>
      </header>

      <section class="panel-card">
        <h2>Notificações de Reincidência e Encaminhamento</h2>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Data</th>
                <th>Utente</th>
                <th>Registo</th>
                <th>Mensagem</th>
                <th>Enviado por</th>
              </tr>
            </thead>
            <tbody id="psicoNotificationsBody"></tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <script src="{{ asset('assets/shared/js/ui.js') }}"></script>
  <script>
    (function () {
      UGS.loader.expectReady();
      var list = (window.__UGS_BOOTSTRAP__ && window.__UGS_BOOTSTRAP__.notifications) || [];
      var tbody = document.getElementById("psicoNotificationsBody");
      tbody.innerHTML = list.length ? list.map(function (n) {
        return "<tr><td>" + UGS.esc(n.notifiedAt || "—") + "</td><td><strong>" + UGS.esc(n.patientName || "Utente") + "</strong> (" + UGS.esc(n.patientCode || "—") + ")</td><td>" +
          UGS.esc(n.attendanceCode || "—") + "</td><td>" + UGS.esc(n.message) + "</td><td>" + UGS.esc(n.notifiedBy || "Enfermaria") + "</td></tr>";
      }).join("") : '<tr><td colspan="5" style="text-align:center;color:#64748b;">Sem notificações de reincidência pendentes.</td></tr>';
      document.getElementById("btnPsicoLogout").addEventListener("click", function () { UGS.logout(); });
      requestAnimationFrame(function () { UGS.loader.ready(); });
    })();
  </script>
</body>
</html>
