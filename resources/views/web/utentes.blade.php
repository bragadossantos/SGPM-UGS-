@extends('layouts.web')

@section('title', 'UGS Enfermaria — Utentes')
@section('page', 'utentes')

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/shared/css/tables.css') }}" />
@endpush

@section('content')
  <section id="view-patients" class="view-section is-active">
    <div class="page-header">
      <div>
        <h1 class="page-title">Gestão de Utentes</h1>
        <p class="page-sub">
          Consulte os dados dos utentes, identifique alergias e acompanhe o histórico clínico.
        </p>
      </div>
    </div>

    <article class="glass-card">
      <div class="table-toolbar">
        <h2 class="card-title">Lista de Utentes</h2>

        <div class="toolbar-controls">
          <input
            id="utentesSearchInput"
            class="toolbar-input"
            type="search"
            placeholder="Pesquisar utente pelo nome ou código..."
            aria-label="Pesquisar utentes"
          />
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Categoria</th>
              <th>Alergias</th>
              <th>Encarregado</th>
              <th>Acções</th>
            </tr>
          </thead>

          <tbody id="utentesTableBody"></tbody>
        </table>
      </div>
    </article>
  </section>
@endsection

@push('modals')
  <!-- Modal de edição do utente -->
  <div
    class="modal-backdrop"
    id="editPatientModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="editPatientTitle"
  >
    <div class="modal-card" style="max-width:640px;max-height:90vh;overflow-y:auto;">
      <button
        type="button"
        class="modal-close"
        id="closeEditPatientModal"
        aria-label="Fechar"
      >&times;</button>

      <h2 class="card-title" id="editPatientTitle" style="font-size:18px;">
        Editar Utente
      </h2>

      <form id="editPatientForm" style="display:flex;flex-direction:column;gap:10px;">
        <input type="hidden" id="editPatientCode" />

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="editPatientName">Nome Completo</label>
            <input id="editPatientName" class="field-input" type="text" required maxlength="150" />
          </div>

          <div class="field-group">
            <label class="field-label" for="editPatientCategory">Categoria</label>
            <select id="editPatientCategory" class="field-input" required>
              <option value="Discente">Discente</option>
              <option value="Docente">Docente</option>
              <option value="PTA">PTA</option>
              <option value="Caso Extra">Caso Extra</option>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="editPatientSex">Sexo</label>
            <select id="editPatientSex" class="field-input" required>
              <option value="F">Feminino</option>
              <option value="M">Masculino</option>
            </select>
          </div>

          <div class="field-group">
            <label class="field-label" for="editPatientAcademicId">N.º Estudante / Funcionário</label>
            <input id="editPatientAcademicId" class="field-input" type="text" maxlength="64" />
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="editPatientPhone">Contacto</label>
            <input id="editPatientPhone" class="field-input" type="text" maxlength="40" />
          </div>

          <div class="field-group">
            <label class="field-label" for="editPatientAllergies">Alergias</label>
            <input id="editPatientAllergies" class="field-input" type="text" maxlength="1000" />
          </div>
        </div>

        <div class="field-group">
          <label class="field-label" for="editPatientAntecedents">Antecedentes Clínicos</label>
          <textarea id="editPatientAntecedents" class="field-input" rows="2" maxlength="1000"></textarea>
        </div>

        <div class="form-grid-2">
          <div class="field-group">
            <label class="field-label" for="editPatientGuardianName">Encarregado / Familiar</label>
            <input id="editPatientGuardianName" class="field-input" type="text" maxlength="150" />
          </div>

          <div class="field-group">
            <label class="field-label" for="editPatientGuardianPhone">Contacto do Encarregado</label>
            <input id="editPatientGuardianPhone" class="field-input" type="text" maxlength="40" />
          </div>
        </div>

        <div class="field-group">
          <label class="field-label" for="editPatientNotes">Observações</label>
          <textarea id="editPatientNotes" class="field-input" rows="2" maxlength="1000"></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
          <button type="button" class="btn-secondary" id="cancelEditPatientModal">
            Cancelar
          </button>
          <button type="submit" class="btn-primary">
            Guardar Alterações
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de histórico clínico -->
  <div
    class="modal-backdrop"
    id="patientHistoryModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="patientHistoryTitle"
  >
    <div class="modal-card" style="max-width:720px;max-height:90vh;overflow-y:auto;">
      <button
        type="button"
        class="modal-close"
        id="closePatientHistoryModal"
        aria-label="Fechar"
      >&times;</button>

      <h2 class="card-title" id="patientHistoryTitle" style="font-size:18px;">
        Histórico de Atendimentos
      </h2>

      <div id="patientHistoryContent"></div>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/web/js/utentes.js') }}"></script>
@endpush
