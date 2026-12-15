@extends('layouts.web')

@section('title', 'UGS Clínica — Atendimentos')
@section('page', 'dispensacoes')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/shared/css/tables.css') }}" />
@endpush

@section('content')
  <section id="view-orders" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Atendimentos &amp; Requisições Clínicas</h1>
        <p class="page-sub">Registos de consultas, triagens, exames e procedimentos realizados na Clínica UGS.</p>
      </div>
      <button type="button" class="btn-primary" id="openDispenseBtn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
        <span>Novo Atendimento</span>
      </button>
    </div>
    <article class="glass-card">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Registo</th>
              <th>Paciente / Sector</th>
              <th>Serviço / Procedimento</th>
              <th>Qtd</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="ordersTableBody"></tbody>
        </table>
      </div>
    </article>
  </section>
@endsection

@push('modals')
  <div class="modal-backdrop" id="dispenseModal" role="dialog" aria-modal="true" aria-labelledby="dispenseTitle">
    <div class="modal-card">
      <button type="button" class="modal-close" id="closeDispenseModal" aria-label="Fechar">&times;</button>
      <h2 class="card-title" id="dispenseTitle" style="font-size:18px;">Registar Atendimento Clínico</h2>
      <p class="page-sub" style="font-size:12.5px;">A disponibilidade de vagas/insumos é actualizada automaticamente ao confirmar.</p>
      <form id="dispenseForm" style="display:flex;flex-direction:column;gap:11px;">
        <div class="field-group">
          <label class="field-label" for="dispProduct">Serviço / Procedimento</label>
          <select id="dispProduct" class="field-input" required></select>
        </div>
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="dispQty">Quantidade</label>
            <input id="dispQty" class="field-input" type="number" min="1" step="1" value="1" required />
            <span class="page-sub" id="dispStockHint" style="font-size:11.5px;"></span>
          </div>
          <div class="field-group">
            <label class="field-label" for="dispRequester">Paciente / Sector</label>
            <input id="dispRequester" class="field-input" type="text" list="dispRequesters" placeholder="Ex: Consultório 01 / Estudante" required />
            <datalist id="dispRequesters"></datalist>
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
          <button type="button" class="btn-secondary" id="cancelDispenseModal">Cancelar</button>
          <button type="submit" class="btn-primary">Confirmar Atendimento</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/web/js/dispensacoes.js') }}"></script>
@endpush
