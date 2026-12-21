@extends('layouts.web')

@section('title', 'UGS Enfermaria — Atendimentos & Triagem')
@section('page', 'dispensacoes')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/shared/css/tables.css') }}" />
@endpush

@section('content')
  <section id="view-orders" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Atendimentos &amp; Triagem de Primeiros Socorros</h1>
        <p class="page-sub">Atendimento gratuito (sem facturação). Prioridade Manchester, Escala de Glasgow, sinais vitais e acompanhamento de reincidências.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" class="btn-secondary" id="openPatientBtn">+ Novo Utente</button>
        <button type="button" class="btn-primary" id="openDispenseBtn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
          <span>Novo Atendimento</span>
        </button>
      </div>
    </div>

    <article class="glass-card">
      <div class="table-toolbar">
        <h2 class="card-title">Registo de Atendimentos (Urgentes Primeiro)</h2>
        <div class="toolbar-controls">
          <input id="attendanceSearchInput" class="toolbar-input" type="search" placeholder="Pesquisar utente pelo nome..." />
        </div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Registo / Data</th>
              <th>Utente &amp; Queixa</th>
              <th>Triagem / Glasgow</th>
              <th>Fármaco / Material</th>
              <th>Destino &amp; Profissional</th>
            </tr>
          </thead>
          <tbody id="ordersTableBody"></tbody>
        </table>
      </div>
    </article>
  </section>
@endsection

@push('modals')
  <!-- Novo Atendimento Clínico (RF03-RF10, RF14) -->
  <div class="modal-backdrop" id="dispenseModal" role="dialog" aria-modal="true" aria-labelledby="dispenseTitle">
    <div class="modal-card" style="max-width:640px;max-height:90vh;overflow-y:auto;">
      <button type="button" class="modal-close" id="closeDispenseModal" aria-label="Fechar">&times;</button>
      <h2 class="card-title" id="dispenseTitle" style="font-size:18px;">Registar Atendimento — Primeiros Socorros (Gratuito)</h2>
      <p class="page-sub" style="font-size:12.5px;">Saída FEFO automática (lotes expirados bloqueados). Sem emissão de factura.</p>

      <div id="allergyAlertBanner" style="display:none;background:#fee2e2;border:1px solid #ef4444;color:#991b1b;padding:10px 12px;border-radius:10px;font-size:12.5px;margin-bottom:8px;"></div>

      <form id="dispenseForm" style="display:flex;flex-direction:column;gap:10px;">
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="dispPatient">Utente Cadastrado (RF01)</label>
            <select id="dispPatient" class="field-input"></select>
          </div>
          <div class="field-group">
            <label class="field-label" for="dispRequester">Nome do Utente / Caso Extra</label>
            <input id="dispRequester" class="field-input" type="text" placeholder="Nome completo ou Caso Extra" required />
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="dispComplaint">Motivo / Queixa Principal (RF03)</label>
            <input id="dispComplaint" class="field-input" type="text" placeholder="Ex: Cefaleia, Corte, Tontura" required />
          </div>
          <div class="field-group">
            <label class="field-label" for="dispProduct">Medicamento / Material (FEFO)</label>
            <select id="dispProduct" class="field-input" required></select>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="dispManchester">Triagem de Manchester (RF06)</label>
            <select id="dispManchester" class="field-input">
              <option value="Emergência">Emergência (Imediato)</option>
              <option value="Muito Urgente">Muito Urgente</option>
              <option value="Urgente">Urgente</option>
              <option value="Pouco Urgente" selected>Pouco Urgente</option>
              <option value="Não Urgente">Não Urgente</option>
            </select>
          </div>
          <div class="field-group">
            <label class="field-label" for="dispGlasgow">Escala de Glasgow (3–15)</label>
            <input id="dispGlasgow" class="field-input" type="number" min="3" max="15" value="15" />
            <span class="page-sub" id="glasgowHint" style="font-size:11px;">13–15: Leve · 9–12: Moderado · ≤8: Grave (Hospital)</span>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="dispTemp">Temp (°C) / FC (bpm)</label>
            <div style="display:flex;gap:6px;">
              <input id="dispTemp" class="field-input" type="number" step="0.1" placeholder="36.6" />
              <input id="dispHr" class="field-input" type="number" placeholder="78" />
            </div>
          </div>
          <div class="field-group">
            <label class="field-label" for="dispBpSys">PA (Sist/Diast) / SpO₂ (%)</label>
            <div style="display:flex;gap:6px;">
              <input id="dispBpSys" class="field-input" type="number" placeholder="120" />
              <input id="dispBpDia" class="field-input" type="number" placeholder="80" />
              <input id="dispSpo2" class="field-input" type="number" placeholder="98" />
            </div>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="dispQty">Quantidade</label>
            <input id="dispQty" class="field-input" type="number" min="1" step="1" value="1" required />
            <span class="page-sub" id="dispStockHint" style="font-size:11.5px;"></span>
          </div>
          <div class="field-group">
            <label class="field-label" for="dispDestination">Destino do Utente (RF08)</label>
            <select id="dispDestination" class="field-input">
              <option value="Sala de Aula">Retorno à Sala de Aula</option>
              <option value="Domicílio">Ida a Domicílio</option>
              <option value="Observação">Observação na Enfermaria</option>
              <option value="Hospital">Encaminhamento Hospitalar</option>
            </select>
          </div>
        </div>

        <div class="field-group">
          <label class="field-label" for="dispDiary">Diário de Enfermagem (RF07)</label>
          <textarea id="dispDiary" class="field-input" rows="2" placeholder="Como o utente entrou, estado actual e evolução..."></textarea>
        </div>

        <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;">
          <label style="display:flex;align-items:center;gap:6px;">
            <input type="checkbox" id="dispAllergyChecked" /> Antecedentes/alergias verificados
          </label>
          <label style="display:flex;align-items:center;gap:6px;">
            <input type="checkbox" id="dispGuardianContacted" /> Encarregado contactado (transferência)
          </label>
          <label style="display:flex;align-items:center;gap:6px;">
            <input type="checkbox" id="dispResistance" /> Resistência às orientações (RF10)
          </label>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
          <button type="button" class="btn-secondary" id="cancelDispenseModal">Cancelar</button>
          <button type="submit" class="btn-primary">Confirmar Atendimento</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Novo Utente (RF01, RF02, RF04) -->
  <div class="modal-backdrop" id="patientModal" role="dialog" aria-modal="true">
    <div class="modal-card" style="max-width:540px;">
      <button type="button" class="modal-close" id="closePatientModal" aria-label="Fechar">&times;</button>
      <h2 class="card-title" style="font-size:18px;">Cadastrar Utente — Comunidade UGS</h2>
      <form id="patientForm" style="display:flex;flex-direction:column;gap:10px;">
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="patName">Nome Completo</label>
            <input id="patName" class="field-input" type="text" required />
          </div>
          <div class="field-group">
            <label class="field-label" for="patCategory">Categoria (RF01)</label>
            <select id="patCategory" class="field-input">
              <option value="Discente">Discente</option>
              <option value="Docente">Docente</option>
              <option value="PTA">PTA</option>
              <option value="Caso Extra">Caso Extra (Externo)</option>
            </select>
          </div>
        </div>
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="patSex">Sexo (RF02)</label>
            <select id="patSex" class="field-input">
              <option value="F">Feminino</option>
              <option value="M">Masculino</option>
            </select>
          </div>
          <div class="field-group">
            <label class="field-label" for="patAcademicId">Nº Estudante / Funcionário</label>
            <input id="patAcademicId" class="field-input" type="text" placeholder="Opcional em Caso Extra" />
          </div>
        </div>
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="patAntecedents">Antecedentes Clínicos (RF04)</label>
            <input id="patAntecedents" class="field-input" type="text" placeholder="Ex: Asma, Hipertensão" />
          </div>
          <div class="field-group">
            <label class="field-label" for="patAllergies">Alergias Medicamentosas (RF04)</label>
            <input id="patAllergies" class="field-input" type="text" placeholder="Ex: Penicilina (ou Nenhuma)" />
          </div>
        </div>
        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="patGuardianName">Encarregado / Familiar</label>
            <input id="patGuardianName" class="field-input" type="text" />
          </div>
          <div class="field-group">
            <label class="field-label" for="patGuardianPhone">Contacto do Encarregado</label>
            <input id="patGuardianPhone" class="field-input" type="text" placeholder="+244 9xx xxx xxx" />
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
          <button type="button" class="btn-secondary" id="cancelPatientModal">Cancelar</button>
          <button type="submit" class="btn-primary">Guardar Utente</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/web/js/dispensacoes.js') }}"></script>
@endpush
