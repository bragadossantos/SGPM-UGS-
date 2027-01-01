<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="author" content="Alunos da UGS do 3º Ano no Curso de Engenharia Informática" />
  <meta name="description" content="Direção Clínica e Auditoria - Sistema de Gestão da Clínica Universitária UGS" />
  <title>UGS Clínica — Direção &amp; Auditoria</title>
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
          <strong>UGS Direção Clínica</strong>
          <span>Administração &amp; Auditoria</span>
        </div>
      </div>

      <nav class="admin-nav">
        <button type="button" class="admin-nav-btn is-active" data-tab="equipa">Turnos &amp; Colaboradores</button>
        <button type="button" class="admin-nav-btn" data-tab="produtos">Serviços &amp; Insumos</button>
        <button type="button" class="admin-nav-btn" data-tab="perfis">Perfis &amp; Confidencialidade</button>
        <button type="button" class="admin-nav-btn" data-tab="relatorios">Relatórios Mensais</button>
        <button type="button" class="admin-nav-btn" data-tab="auditoria">Auditoria</button>
      </nav>

      <div class="admin-footer">
        <button type="button" class="btn-outline" id="btnGoWebApp">Abrir Painel Clínico</button>
        <button type="button" class="btn-danger" id="btnAdminLogout">Terminar Sessão</button>
      </div>
    </aside>

    <main class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <div class="admin-avatar-sm" id="adminTopAvatar">AD</div>
          <div>
            <h1>Direção da Clínica Universitária — UGS</h1>
            <p id="adminWelcome">Gestão de turnos, controlo de permissões e estatísticas institucionais</p>
          </div>
        </div>
        <div class="admin-topbar-actions">
          <button type="button" class="btn-secondary-accent" id="btnOpenProdModal">+ Novo Serviço</button>
          <button type="button" class="btn-primary" id="btnOpenColabModal">+ Novo Colaborador</button>
        </div>
      </header>

      <section class="admin-kpis">
        <div class="kpi-box">
          <span>Colaboradores Activos</span>
          <strong id="kpiColabs">0</strong>
          <small>Escala por turnos</small>
        </div>
        <div class="kpi-box">
          <span>Serviços &amp; Insumos</span>
          <strong id="kpiTotalProdutos">0</strong>
          <small>Catálogo clínico UGS</small>
        </div>
        <div class="kpi-box">
          <span>Pacientes Registados</span>
          <strong id="kpiTotalUtentes">0</strong>
          <small>Comunidade Gregoriana</small>
        </div>
        <div class="kpi-box kpi-box--orange">
          <span>Encaminhamentos Hospital</span>
          <strong id="kpiHospital">0</strong>
          <small>Casos graves / emergência</small>
        </div>
      </section>

      <section id="tab-equipa" class="admin-tab is-active">
        <div class="panel-card">
          <h2>Gestão de Colaboradores e Escala de Turnos</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Colaborador</th>
                  <th>E-mail Institucional</th>
                  <th>Perfil</th>
                  <th>Turno</th>
                  <th>Acções</th>
                </tr>
              </thead>
              <tbody id="colabsTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section id="tab-produtos" class="admin-tab">
        <div class="panel-card">
          <div class="panel-card-header">
            <h2>Gestão de Serviços Clínicos &amp; Insumos</h2>
            <button type="button" class="btn-primary" id="btnOpenProdModalTab">+ Adicionar Serviço</button>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Imagem</th>
                  <th>Código</th>
                  <th>Serviço / Insumo</th>
                  <th>Especialidade</th>
                  <th>Vagas / Qtd</th>
                  <th>Origem / Estado</th>
                  <th>Validade</th>
                  <th>Acções</th>
                </tr>
              </thead>
              <tbody id="adminProductsTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section id="tab-perfis" class="admin-tab">
        <div class="panel-card">
          <h2>Imagem de Perfil da Direção Clínica</h2>
          <div class="profile-photo-card">
            <div class="profile-photo-preview" id="adminProfilePhotoPreview">AD</div>
            <div style="display:flex;flex-direction:column;gap:8px;flex:1;min-width:220px;">
              <label for="adminProfileImgInput" style="font-size:12.5px;font-weight:600;">Adicionar ou alterar imagem de perfil</label>
              <input type="file" id="adminProfileImgInput" accept="image/*" />
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn-outline-dark" id="btnRemoveAdminProfileImg">Remover Foto</button>
              </div>
            </div>
          </div>
        </div>

        <div class="panel-card">
          <h2>Segurança, Nuvem e Separação de Perfis Clínicos</h2>
          <div class="policy-grid">
            <div class="policy-item">
              <h3>Corpo Clínico (Consultas &amp; Enfermagem)</h3>
              <p>Acesso ao cadastro de pacientes, triagem de Manchester, Escala de Glasgow, prontuário clínico e prescrições na Clínica UGS.</p>
            </div>
            <div class="policy-item">
              <h3>Serviço de Psicologia (Acesso Separado)</h3>
              <p>Registos psicológicos isolados por confidencialidade clínica; recebe apenas notificações de reincidência quando autorizado pela coordenação.</p>
            </div>
            <div class="policy-item">
              <h3>Direção Clínica &amp; Administração</h3>
              <p>Gestão de credenciais, auditoria de stock/descarte, relatórios diários, semanais e mensais e cópias de segurança na nuvem.</p>
            </div>
          </div>
        </div>
      </section>

      <section id="tab-relatorios" class="admin-tab">
        <div class="panel-card">
          <h2>Consolidado de Atendimentos &amp; Reincidências</h2>
          <div id="adminReportSummary" class="report-list"></div>
        </div>
      </section>

      <section id="tab-auditoria" class="admin-tab">
        <div class="panel-card">
          <h2>Registos de Auditoria</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Data/Hora</th>
                  <th>Utilizador</th>
                  <th>Acção</th>
                  <th>Entidade</th>
                  <th>Código</th>
                </tr>
              </thead>
              <tbody id="adminAuditTableBody">
                <tr>
                  <td colspan="5">A carregar registos de auditoria...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- Modal Colaborador -->
  <div class="modal-backdrop" id="modalColab">
    <div class="modal-card">
      <h3 id="modalColabTitle">Novo Colaborador</h3>
      <form id="formColab">
        <input type="hidden" id="colabId" />
        <label>Imagem de Perfil</label>
        <div class="img-upload-row">
          <div class="img-upload-preview img-upload-preview--circle" id="colabAvatarPreview">IMG</div>
          <div class="img-upload-controls">
            <input type="file" id="colabAvatarInput" accept="image/*" />
            <button type="button" class="btn-outline-dark" id="btnClearColabAvatar" style="align-self:flex-start;padding:4px 8px;font-size:11px;">Limpar Imagem</button>
          </div>
        </div>
        <label>Nome Completo</label>
        <input type="text" id="colabNome" required />
        <label>E-mail Institucional</label>
        <input type="email" id="colabEmail" required />
        <label>Perfil de Acesso</label>
        <select id="colabRole">
          <option value="WEB">Enfermeiro(a) — Turno</option>
          <option value="PSICOLOGIA">Psicólogo(a) — Acesso Separado</option>
          <option value="ADMIN">Direção / Administração</option>
        </select>
        <label>Turno de Trabalho</label>
        <select id="colabTurno">
          <option value="Manhã (07h30 - 15h00)">Manhã (07h30 - 15h00)</option>
          <option value="Tarde/Noite (15h00 - 22h00)">Tarde/Noite (15h00 - 22h00)</option>
          <option value="Integral">Integral</option>
        </select>
        <label>Palavra-passe</label>
        <input type="password" id="colabPass" autocomplete="new-password" required />
        <div class="modal-actions">
          <button type="button" class="btn-outline-dark" id="btnCloseColab">Cancelar</button>
          <button type="submit" class="btn-primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Serviço -->
  <div class="modal-backdrop" id="modalProduto">
    <div class="modal-card">
      <h3 id="modalProdutoTitle">Novo Serviço / Insumo</h3>
      <form id="formProduto">
        <input type="hidden" id="adminProdOriginalId" />
        <label>Imagem do Serviço / Insumo</label>
        <div class="img-upload-row">
          <div class="img-upload-preview" id="adminProdImgPreview">PROD</div>
          <div class="img-upload-controls">
            <input type="file" id="adminProdImgInput" accept="image/*" />
            <button type="button" class="btn-outline-dark" id="btnClearProdImg" style="align-self:flex-start;padding:4px 8px;font-size:11px;">Limpar Imagem</button>
          </div>
        </div>

        <div class="form-row-2">
          <div>
            <label for="adminProdNome">Nome do Serviço / Insumo</label>
            <input type="text" id="adminProdNome" placeholder="Ex: Consulta de Clínica Geral" required />
          </div>
          <div>
            <label for="adminProdSku">Código Clínico</label>
            <input type="text" id="adminProdSku" placeholder="CLN-1200" required />
          </div>
        </div>

        <div class="form-row-2">
          <div>
            <label for="adminProdCat">Especialidade / Categoria</label>
            <select id="adminProdCat" required>
              <option value="">A carregar categorias...</option>
            </select>
          </div>
          <div>
            <label for="adminProdType">Tipo</label>
            <select id="adminProdType" required>
              <option value="Medicamento">Medicamento</option>
              <option value="Material">Material</option>
              <option value="Procedimento">Procedimento</option>
            </select>
          </div>
        </div>

        <div class="form-row-2">
          <div>
            <label for="adminProdOrigin">Origem</label>
            <select id="adminProdOrigin" required>
              <option value="Compra">Compra</option>
              <option value="Doação">Doação</option>
            </select>
          </div>
          <div>
            <label for="adminProdBatch">Número do Lote</label>
            <input type="text" id="adminProdBatch" placeholder="Ex: LOT-2026-001" />
          </div>
        </div>

        <div class="form-row-2">
          <div>
            <label for="adminProdResp">Responsável</label>
            <input type="text" id="adminProdResp" placeholder="Dra. Ana Mendes" required />
          </div>
          <div>
            <label for="adminProdQty">Vagas / Quantidade</label>
            <input type="number" id="adminProdQty" min="0" step="1" required />
          </div>
        </div>

        <div class="form-row-2">
          <div>
            <label for="adminProdConservation">Estado de Conservação</label>
            <select id="adminProdConservation" required>
              <option value="Bom">Bom</option>
              <option value="Razoável">Razoável</option>
              <option value="Avariado">Avariado</option>
            </select>
          </div>
          <div>
            <label for="adminProdExpiry">Data de Validade</label>
            <input type="date" id="adminProdExpiry" required />
          </div>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn-outline-dark" id="btnCloseProduto">Cancelar</button>
          <button type="submit" class="btn-primary">Guardar Registo</button>
        </div>
      </form>
    </div>
  </div>

  <script src="{{ asset('assets/shared/js/ui.js') }}"></script>
  <script src="{{ asset('assets/admin/js/admin.js') }}"></script>
</body>
</html>
