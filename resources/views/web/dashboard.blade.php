@extends('layouts.web')

@section('title', 'UGS Clínica — Painel Clínico')
@section('page', 'dashboard')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/web/css/dashboard.css') }}" />
@endpush

@section('content')
  <section id="view-dashboard" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Resumo da Clínica Universitária UGS</h1>
        <p class="page-sub">Indicadores em tempo real calculados a partir dos serviços clínicos e atendimentos.</p>
      </div>
      <a class="btn-primary" href="{{ route('services.index') }}" style="text-decoration:none;">Gerir Serviços &amp; Insumos</a>
    </div>
    <div class="kpi-grid" id="kpiGrid"></div>

    <div class="analytics-grid">
      <article class="glass-card">
        <div class="card-head">
          <h2 class="card-title">Distribuição por Especialidade</h2>
          <span class="card-tag">Agenda</span>
        </div>
        <div class="chart-box" id="radarChartBox"></div>
      </article>

      <article class="glass-card">
        <div class="card-head">
          <h2 class="card-title">Serviços Mais Solicitados</h2>
          <span class="card-tag">Campus</span>
        </div>
        <div class="top-products-row" id="topProductsGallery"></div>
        <span class="mini-stock-title">Vagas / Insumos em Alerta</span>
        <table class="mini-stock-table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Serviço / Insumo</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="lowStockBody"></tbody>
        </table>
      </article>

      <article class="glass-card">
        <div class="card-head">
          <h2 class="card-title">Total de Atendimentos</h2>
          <span class="card-tag" id="weeklyTotalTag">Semanal</span>
        </div>
        <div class="chart-box" id="lineChartBox"></div>
      </article>
    </div>

    <div class="analytics-grid" style="grid-template-columns:1fr 1fr;">
      <article class="glass-card">
        <div class="card-head">
          <h2 class="card-title">Atividade Recente</h2>
          <a class="card-tag" href="{{ route('attendances.index') }}" style="text-decoration:none;">Ver atendimentos</a>
        </div>
        <ul class="activity-list" id="dashActivity"></ul>
      </article>
      <article class="glass-card">
        <div class="card-head">
          <h2 class="card-title">Atenção Necessária</h2>
          <a class="card-tag" href="{{ route('reports.index') }}" style="text-decoration:none;">Ver relatórios</a>
        </div>
        <ul class="activity-list" id="dashAttention"></ul>
      </article>
    </div>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('assets/web/js/dashboard.js') }}"></script>
@endpush
