@extends('layouts.web')

@section('title', 'UGS Clínica — Relatórios Clínicos')
@section('page', 'relatorios')

@section('content')
  <section id="view-reports" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Relatórios Clínicos &amp; Operacionais</h1>
        <p class="page-sub">Exporte indicadores actualizados da Clínica UGS ou reveja alertas de disponibilidade.</p>
      </div>
      <button type="button" class="btn-primary" id="reportExportBtn">Baixar Relatório CSV</button>
    </div>
    <div class="kpi-grid" id="reportKpis"></div>
    <div class="analytics-grid" style="grid-template-columns:1fr 1fr;">
      <article class="glass-card">
        <div class="card-head"><h2 class="card-title">Disponibilidade Crítica ou Esgotada</h2><span class="card-tag" id="lowTag">0</span></div>
        <ul class="activity-list" id="reportLow"></ul>
      </article>
      <article class="glass-card">
        <div class="card-head"><h2 class="card-title">Vigência / Validade Próxima (120 dias)</h2><span class="card-tag" id="expTag">0</span></div>
        <ul class="activity-list" id="reportExpiry"></ul>
      </article>
    </div>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('assets/web/js/relatorios.js') }}"></script>
@endpush
