/* Página: Gestão de Utentes — FE-U3 */
UGS.page(function () {
  var $ = function (id) {
    return document.getElementById(id);
  };

  var esc = UGS.esc;
  var ui = UGS.ui;

  var editModal = $("editPatientModal");
  var historyModal = $("patientHistoryModal");

  var tableBody = $("utentesTableBody");
  var searchInput = $("utentesSearchInput");

  var searchQuery = "";

  // Formata a data para DD/MM/AAAA
  function dateLabel(date) {
    if (!date) return "—";

    var parts = date.split("-");
    return parts.length === 3
      ? parts[2] + "/" + parts[1] + "/" + parts[0]
      : date;
  }

  // Apresenta a lista de utentes
  function render() {
    var q = searchQuery.trim().toLowerCase();

    var patients = UGS.patients.all().filter(function (p) {
      return [
        p.name,
        p.id,
        p.academicId,
        p.category,
        p.guardianName
      ].some(function (value) {
        return String(value || "").toLowerCase().indexOf(q) !== -1;
      });
    });

    tableBody.innerHTML = patients.length
      ? patients.map(function (p) {
          var allergyBadge = p.hasAllergies
            ? '<span class="cat-pill" style="background:#fee2e2;color:#b91c1c;">Alergia: ' +
              esc(p.allergies || "Sim") + '</span>'
            : '<span class="cat-pill" style="background:#dcfce7;color:#166534;">Sem alergias</span>';

          return '<tr data-row="' + esc(p.id) + '">' +
            '<td><strong>' + esc(p.name) + '</strong>' +
            '<br><span class="prod-sku">' + esc(p.id) + '</span></td>' +

            '<td>' + esc(p.category || "—") + '</td>' +

            '<td>' + allergyBadge + '</td>' +

            '<td>' +
              esc(p.guardianName || "—") +
              (p.guardianPhone
                ? '<br><span class="prod-sku">' + esc(p.guardianPhone) + '</span>'
                : '') +
            '</td>' +

            '<td>' +
              '<button type="button" class="btn-secondary" data-action="edit" data-id="' +
              esc(p.id) + '">Editar</button> ' +

              '<button type="button" class="btn-secondary" data-action="history" data-id="' +
              esc(p.id) + '">Histórico</button>' +
            '</td>' +
          '</tr>';
        }).join("")
      : '<tr><td colspan="5" class="empty-state">Nenhum utente encontrado.</td></tr>';
  }

  // Pesquisa local
  function setSearch(value) {
    searchQuery = value;
    searchInput.value = value;
    render();
  }

  searchInput.addEventListener("input", function (e) {
    setSearch(e.target.value);
  });

  UGS.shell.onSearch(setSearch);

  // Preenche o formulário de edição
  function openEdit(patient) {
    $("editPatientCode").value = patient.id;
    $("editPatientName").value = patient.name || "";
    $("editPatientCategory").value = patient.category || "Discente";
    $("editPatientSex").value = patient.sex || "M";
    $("editPatientAcademicId").value = patient.academicId || "";
    $("editPatientPhone").value = patient.phone || "";
    $("editPatientAllergies").value = patient.allergies || "";
    $("editPatientAntecedents").value = patient.antecedents || "";
    $("editPatientGuardianName").value = patient.guardianName || "";
    $("editPatientGuardianPhone").value = patient.guardianPhone || "";
    $("editPatientNotes").value = patient.notes || "";

    ui.openModal(editModal);
  }

  // Eventos dos botões da tabela
  tableBody.addEventListener("click", function (e) {
    var btn = e.target.closest("button[data-action]");

    if (!btn) return;

    var action = btn.getAttribute("data-action");
    var id = btn.getAttribute("data-id");

    var patient = UGS.patients.all().filter(function (p) {
      return p.id === id;
    })[0];

    if (!patient) return;

    if (action === "edit") {
      openEdit(patient);
    }

    if (action === "history") {
      showHistory(patient);
    }
  });

  // Fecha o modal de edição
  function closeEdit() {
    ui.closeModal(editModal);
  }

  $("closeEditPatientModal").addEventListener("click", closeEdit);
  $("cancelEditPatientModal").addEventListener("click", closeEdit);

  // Guarda alterações do utente
  $("editPatientForm").addEventListener("submit", function (e) {
    e.preventDefault();

    var code = $("editPatientCode").value;

    var payload = {
      name: $("editPatientName").value.trim(),
      category: $("editPatientCategory").value,
      sex: $("editPatientSex").value,
      academicId: $("editPatientAcademicId").value.trim() || null,
      phone: $("editPatientPhone").value.trim() || null,
      allergies: $("editPatientAllergies").value.trim() || null,
      antecedents: $("editPatientAntecedents").value.trim() || null,
      guardianName: $("editPatientGuardianName").value.trim() || null,
      guardianPhone: $("editPatientGuardianPhone").value.trim() || null,
      notes: $("editPatientNotes").value.trim() || null
    };

    UGS.patients.update(code, payload)
      .then(function (patient) {
        ui.closeModal(editModal);
        render();
        ui.toast("Utente " + patient.name + " actualizado com sucesso.");
      })
      .catch(function (err) {
        ui.toast(err.message || "Erro ao actualizar o utente.", true);
      });
  });

  // Consulta e apresenta o histórico clínico
  function showHistory(patient) {
    $("patientHistoryTitle").textContent =
      "Histórico de " + patient.name;

    $("patientHistoryContent").innerHTML =
      '<p class="prod-sku">A carregar histórico...</p>';

    ui.openModal(historyModal);

    UGS.patients.history(patient.id)
      .then(function (result) {
        var attendances = result.attendances || [];

        $("patientHistoryContent").innerHTML = attendances.length
          ? attendances.map(function (a) {
              return '<article class="glass-card" style="margin-top:12px;padding:16px;">' +

                '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">' +
                  '<strong>' + esc(dateLabel(a.date)) + '</strong>' +
                  '<span class="cat-pill">' + esc(a.manchester || "Não classificado") + '</span>' +
                '</div>' +

                '<p><strong>Motivo:</strong> ' +
                  esc(a.chiefComplaint || "Não indicado") + '</p>' +

                '<p><strong>Serviço:</strong> ' +
                  esc(a.item || "—") + '</p>' +

                '<p><strong>Atendido por:</strong> ' +
                  esc(a.attendedBy || "Equipa de Enfermagem") + '</p>' +

                '<p><strong>Destino:</strong> ' +
                  esc(a.destino || "—") + '</p>' +

                '<p><strong>Observações:</strong> ' +
                  esc(a.nursingDiary || "Sem observações") + '</p>' +

                (a.isRecurrent
                  ? '<p><span class="cat-pill" style="background:#fee2e2;color:#b91c1c;">Reincidente (' +
                    esc(a.recurrenceCount) + 'x)</span></p>'
                  : '') +

              '</article>';
            }).join("")
          : '<p class="empty-state">Nenhum atendimento encontrado para este utente.</p>';
      })
      .catch(function (err) {
        $("patientHistoryContent").innerHTML =
          '<p class="empty-state">Não foi possível carregar o histórico.</p>';

        ui.toast(err.message || "Erro ao consultar histórico.", true);
      });
  }

  // Fecha o modal do histórico
  $("closePatientHistoryModal").addEventListener("click", function () {
    ui.closeModal(historyModal);
  });

  // Actualiza a tabela quando os dados dos utentes mudam
  UGS.onChange(function (key) {
    if (key === UGS.KEYS.utentes) {
      render();
    }
  });

  // Primeira apresentação
  render();
});
