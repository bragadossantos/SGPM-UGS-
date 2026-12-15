@extends('layouts.web')

@section('title', 'UGS Clínica — Especialidades')
@section('page', 'categorias')

@section('content')
  <section id="view-categories" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Especialidades Clínicas UGS</h1>
        <p class="page-sub">Clique numa especialidade para filtrar automaticamente os serviços e recursos clínicos.</p>
      </div>
    </div>
    <div class="analytics-grid" id="categoriesGrid"></div>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('assets/web/js/categorias.js') }}"></script>
@endpush
