@extends('layouts.web')

@section('title', 'UGS Clínica — Serviços & Insumos')
@section('page', 'produtos')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/shared/css/tables.css') }}" />
@endpush

@section('content')
  <section id="view-products" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Serviços Clínicos &amp; Insumos</h1>
        <p class="page-sub">Gestão de consultas, exames, procedimentos e materiais clínicos da Universidade Gregório Semedo.</p>
      </div>
      <button type="button" class="btn-primary" id="openAddProductBtn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
        <span>Novo Serviço / Insumo</span>
      </button>
    </div>

    <article class="glass-card">
      <div class="table-toolbar">
        <h2 class="card-title">Catálogo Clínico &amp; Materiais</h2>
        <div class="toolbar-controls">
          <input id="tableSearchInput" class="toolbar-input" type="search" placeholder="Filtrar na lista..." />

          <select id="categoryFilter" class="toolbar-select" aria-label="Filtrar por categoria">
            <option value="all">Todas Especialidades</option>
          </select>

          <select id="typeFilter" class="toolbar-select" aria-label="Filtrar por tipo">
            <option value="all">Todos Tipos</option>
            <option value="Medicamento">Medicamento</option>
            <option value="Material">Material</option>
            <option value="Procedimento">Procedimento</option>
          </select>

          <select id="statusFilter" class="toolbar-select" aria-label="Filtrar por estado">
            <option value="all">Todos Estados</option>
            <option value="Activo">Activo</option>
            <option value="Descarte">Descarte / Expirado</option>
            <option value="Avariado">Avariado</option>
          </select>

          <select id="sortBySelect" class="toolbar-select" aria-label="Ordenar por">
            <option value="name">Ordenar: Serviço/Item (A-Z)</option>
            <option value="qtyDesc">Ordenar: Maior Disponib.</option>
            <option value="qtyAsc">Ordenar: Menor Disponib.</option>
            <option value="expiryAsc">Ordenar: Validade / Vigência</option>
          </select>

          <button type="button" class="btn-secondary" id="exportCsvBtn">Exportar CSV</button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Profissional Resp.</th>
              <th>Medicamento / Material</th>
              <th>Categoria</th>
              <th>Stock (Qtd)</th>
              <th>Origem / Estado</th>
              <th>Validade (FEFO)</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody id="productsTableBody"></tbody>
        </table>
      </div>

      <div class="table-footer">
        <div class="pagination" id="paginationControls"></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <span id="entriesSummary">Mostrando 0 registros</span>
          <select id="pageSizeSelect" class="toolbar-select" aria-label="Itens por página">
            <option value="4">Mostrar 4</option>
            <option value="6">Mostrar 6</option>
            <option value="10" selected>Mostrar 10</option>
          </select>
        </div>
      </div>
    </article>
  </section>
@endsection

@push('modals')
  <div class="modal-backdrop" id="productModal" role="dialog" aria-modal="true" aria-labelledby="productModalTitle">
    <div class="modal-card">
      <button type="button" class="modal-close" id="closeProductModal" aria-label="Fechar">&times;</button>
      <h2 class="card-title" id="productModalTitle" style="font-size:18px;">Novo Serviço / Insumo</h2>
      <form id="productForm" style="display:flex;flex-direction:column;gap:11px;">
        <input type="hidden" id="prodId" />
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="prodName">Nome do Serviço / Insumo</label>
            <input id="prodName" class="field-input" type="text" placeholder="Ex: Consulta de Clínica Geral" required />
          </div>
          <div class="field-group">
            <label class="field-label" for="prodSku">Código Clínico</label>
            <input id="prodSku" class="field-input" type="text" placeholder="CLN-9012" required />
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="prodCategory">Especialidade</label>
            <select id="prodCategory" class="field-input" required></select>
          </div>
          <div class="field-group">
            <label class="field-label" for="prodResp">Profissional Responsável</label>
            <input id="prodResp" class="field-input" type="text" placeholder="Dr(a). Ana Mendes" required />
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="prodItemType">Tipo</label>
            <select id="prodItemType" class="field-input">
              <option value="Medicamento">Medicamento (Primeiros Socorros)</option>
              <option value="Material">Material Clínico</option>
              <option value="Procedimento">Procedimento</option>
            </select>
          </div>
          <div class="field-group">
            <label class="field-label" for="prodOrigin">Origem</label>
            <select id="prodOrigin" class="field-input">
              <option value="Compra">Compra</option>
              <option value="Doação">Doação</option>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="prodQty">Quantidade em Stock</label>
            <input id="prodQty" class="field-input" type="number" min="0" step="1" required />
          </div>
          <div class="field-group">
            <label class="field-label" for="prodConservation">Conservação (Materiais)</label>
            <select id="prodConservation" class="field-input">
              <option value="Bom">Bom</option>
              <option value="Razoável">Razoável</option>
              <option value="Avariado">Avariado</option>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="prodBatch">Lote / Património</label>
            <input id="prodBatch" class="field-input" type="text" placeholder="Ex: LT-2026A" />
          </div>
          <div class="field-group">
            <label class="field-label" for="prodExpiry">Validade</label>
            <input id="prodExpiry" class="field-input" type="date" required />
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
          <button type="button" class="btn-secondary" id="cancelProductModal">Cancelar</button>
          <button type="submit" class="btn-primary">Guardar Registo</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-backdrop" id="discardModal" role="dialog" aria-modal="true" aria-labelledby="discardModalTitle">
    <div class="modal-card" style="max-width:420px;">
      <h2 class="card-title" id="discardModalTitle" style="font-size:17px;">Confirmar Descarte</h2>
      <p class="page-sub" id="discardModalMsg" style="font-size:13px;">
        Tem a certeza de que deseja separar este registo para descarte?
      </p>

      <div class="field-group" style="margin-top:12px;">
        <label class="field-label" for="discardReason">Motivo do descarte (opcional)</label>
        <textarea id="discardReason" class="field-input" rows="3" placeholder="Indique o motivo, se aplicável."></textarea>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:14px;">
        <button type="button" class="btn-secondary" id="cancelDiscardBtn">Cancelar</button>
        <button type="button" class="btn-primary" id="confirmDiscardBtn" style="background:#dc2626;">Confirmar Descarte</button>
      </div>
    </div>
  </div>

  <div class="modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-card" style="max-width:380px;">
      <h2 class="card-title" id="deleteModalTitle" style="font-size:17px;">Confirmar Exclusão</h2>
      <p class="page-sub" id="deleteModalMsg" style="font-size:13px;">Tem certeza que deseja remover este serviço/insumo do catálogo clínico?</p>
      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
        <button type="button" class="btn-secondary" id="cancelDeleteBtn">Cancelar</button>
        <button type="button" class="btn-primary" id="confirmDeleteBtn" style="background:#dc2626;">Excluir</button>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/web/js/produtos.js') }}"></script>
@endpush