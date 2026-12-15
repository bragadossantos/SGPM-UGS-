@extends('layouts.web')

@section('title', 'UGS Enfermaria — Relatórios & Estatísticas')
@section('page', 'relatorios')

@section('content')
  <section id="view-reports" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Estatísticas &amp; Relatórios da Enfermaria (RF13)</h1>
        <p class="page-sub">Relatórios automáticos diários, semanais e mensais (sexo, categoria, queixas frequentes e alertas de validade/descarte).</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <select id="reportPeriodSelect" class="toolbar-select" aria-label="Período do relatório">
          <option value="daily">Relatório Diário</option>
          <option value="weekly">Relatório Semanal</option>
          <option value="monthly" selected>Relatório Mensal</option>
        </select>
        <button type="button" class="btn-primary" id="reportExportBtn">Baixar CSV (Gratuito)</button>
      </div>
    </div>

    <div class="kpi-grid" id="reportKpis"></div>

    <div class="analytics-grid" style="grid-template-columns:1fr 1fr;margin-bottom:16px;">
      <article class="glass-card">
        <div class="card-head"><h2 class="card-title">Distribuição por Sexo &amp; Categoria</h2><span class="card-tag" id="periodBadge">Mensal</span></div>
        <ul class="activity-list" id="reportDemographics"></ul>
      </article>
      <article class="glass-card">
        <div class="card-head"><h2 class="card-title">Queixas / Casos Mais Frequentes</h2><span class="card-tag">Top 5</span></div>
        <ul class="activity-list" id="reportComplaints"></ul>
      </article>
    </div>

    <div class="analytics-grid" style="grid-template-columns:1fr 1fr;">
      <article class="glass-card">
        <div class="card-head"><h2 class="card-title">Stock Crítico / Materiais Avariados</h2><span class="card-tag" id="lowTag">0</span></div>
        <ul class="activity-list" id="reportLow"></ul>
      </article>
      <article class="glass-card">
        <div class="card-head"><h2 class="card-title">Validade Próxima ou Descarte Próprio</h2><span class="card-tag" id="expTag">0</span></div>
        <ul class="activity-list" id="reportExpiry"></ul>
      </article>
    </div>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('assets/web/js/relatorios.js') }}"></script>
@endpush
