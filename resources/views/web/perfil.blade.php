@extends('layouts.web')

@section('title', 'UGS Clínica — Perfil do Profissional')
@section('page', 'perfil')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/web/css/perfil.css') }}" />
@endpush

@section('content')
  <section id="view-profile" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Perfil do Profissional Clínico</h1>
        <p class="page-sub">Gerencie os seus dados institucionais e credenciais de acesso na Clínica Universitária UGS.</p>
      </div>
    </div>

    <div class="profile-grid">
      <article class="glass-card profile-summary-card">
        <div class="profile-big-avatar" id="profileBigAvatar">UG</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">
          <label class="btn-secondary" for="profileAvatarInput" style="cursor:pointer;">Alterar foto</label>
          <button type="button" class="btn-secondary" id="removeAvatarBtn">Remover</button>
          <input type="file" id="profileAvatarInput" accept="image/*" hidden />
        </div>
        <div>
          <h2 class="card-title" id="profileDisplayName" style="font-size:17px;"></h2>
          <p class="page-sub" id="profileDisplayEmail"></p>
        </div>
        <span class="profile-role-badge" id="profileDisplayRole"></span>
        <p class="page-sub" id="profileDisplayDept">Clínica Universitária • Universidade Gregório Semedo</p>
      </article>

      <article class="glass-card">
        <h2 class="card-title">Informações Pessoais &amp; Institucionais</h2>
        <form id="profileForm" style="display:flex;flex-direction:column;gap:12px;">
          <div class="form-grid-2">
            <div class="field-group">
              <label class="field-label" for="profName">Nome completo</label>
              <input id="profName" class="field-input" type="text" required />
            </div>
            <div class="field-group">
              <label class="field-label" for="profEmail">E-mail institucional</label>
              <input id="profEmail" class="field-input" type="email" required />
            </div>
            <div class="field-group">
              <label class="field-label" for="profPhone">Telefone / Ramal</label>
              <input id="profPhone" class="field-input" type="tel" />
            </div>
            <div class="field-group">
              <label class="field-label" for="profRole">Cargo / Função</label>
              <input id="profRole" class="field-input" type="text" required />
            </div>
            <div class="field-group">
              <label class="field-label" for="profLicense">Cédula / Ordem Profissional (ORMED / ORDENFA)</label>
              <input id="profLicense" class="field-input" type="text" placeholder="Ex: ORMED-AO 4582" />
            </div>
            <div class="field-group">
              <label class="field-label" for="profDept">Unidade / Setor</label>
              <input id="profDept" class="field-input" type="text" />
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
            <button type="submit" class="btn-primary">Salvar Alterações</button>
          </div>
        </form>
      </article>
    </div>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('assets/web/js/perfil.js') }}"></script>
@endpush
