<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClinicalService;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use App\Services\BootstrapService;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfirmaryRequirementsTest extends TestCase
{
    use RefreshDatabase;

    private User $nurse;
    private User $psychologist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicSeeder::class);
        $this->nurse = User::where('email', 'clinica@ugs.edu.ao')->firstOrFail();
        $this->psychologist = User::where('email', 'psicologia@ugs.edu.ao')->firstOrFail();
    }

    public function test_rf01_rf02_rf04_patient_registration_and_allergy_enforcement(): void
    {
        $this->actingAs($this->nurse);

        $create = $this->postJson('/api/v1/patients', [
            'name' => 'Beatriz Nogueira',
            'category' => 'Discente',
            'sex' => 'F',
            'academicId' => 'UGS-2026-0099',
            'antecedents' => 'Rinite alérgica',
            'allergies' => 'Dipirona',
            'guardianName' => 'João Nogueira',
            'guardianPhone' => '+244 923 555 000',
        ])->assertCreated();

        $patCode = $create->json('patient.id');

        $this->postJson('/api/v1/patients', [
            'name' => 'Utente Sem Alergias Conhecidas',
            'category' => 'Discente',
            'sex' => 'F',
            'allergies' => 'Nenhuma conhecida',
        ])->assertCreated()
            ->assertJsonPath('patient.hasAllergies', false);

        // Regra 5.3: sem confirmação de alergias, deve bloquear administração de medicamento
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 1,
            'patientCode' => $patCode,
            'requester' => 'Beatriz Nogueira',
            'chiefComplaint' => 'Dor de cabeça',
            'allergy_checked' => false,
        ])->assertStatus(422);

        // Com confirmação de alergias, deve permitir
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 1,
            'patientCode' => $patCode,
            'requester' => 'Beatriz Nogueira',
            'chiefComplaint' => 'Dor de cabeça',
            'allergy_checked' => true,
        ])->assertCreated();
    }

    public function test_rf05_rf06_vitals_alerts_and_glasgow_grave_forces_hospital(): void
    {
        $this->actingAs($this->nurse);

        $res = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Perda de consciência',
            'temperature' => 39.2,
            'bp_systolic' => 82,
            'bp_diastolic' => 54,
            'heart_rate' => 122,
            'spo2' => 91,
            'glasgow_score' => 7,
            'manchester_level' => 'Pouco Urgente',
            'destination' => 'Sala de Aula',
            'guardian_contacted' => true,
            'nursing_diary' => 'Paciente deu entrada inconsciente.',
        ])->assertCreated();

        $res->assertJsonPath('order.glasgowClass', 'Grave')
            ->assertJsonPath('order.manchester', 'Emergência')
            ->assertJsonPath('order.destino', 'Hospital')
            ->assertJsonPath('order.vitals.abnormal', true);

        $this->assertDatabaseHas('communications', [
            'type' => 'transferencia_encarregado',
        ]);
    }

    public function test_be_c4_hospital_transfer_requires_guardian_contact_or_justified_life_risk_exception(): void
    {
        $this->actingAs($this->nurse);

        // (a) Hospital sem contacto (e sem excepção) devolve 422
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Suspeita de fractura',
            'destination' => 'Hospital',
            'guardian_contacted' => false,
        ])->assertStatus(422)->assertJsonValidationErrors(['guardian_contacted']);

        // Glasgow <= 8 força Hospital e também exige contacto ao encarregado
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Perda de consciência',
            'glasgow_score' => 8,
            'destination' => 'Sala de Aula',
        ])->assertStatus(422)->assertJsonValidationErrors(['guardian_contacted']);

        // (b) Hospital com contacto passa
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Suspeita de fractura',
            'destination' => 'Hospital',
            'guardian_contacted' => true,
        ])->assertCreated()->assertJsonPath('order.destino', 'Hospital');

        // (c) Excepção por risco de vida com justificação passa e fica auditada
        $justification = 'Risco de vida imediato; encarregado incontactável após 2 chamadas.';
        $exceptionRes = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Insuficiência respiratória aguda',
            'destination' => 'Hospital',
            'guardian_contacted' => false,
            'life_risk_exception' => true,
            'guardian_contact_notes' => $justification,
        ])->assertCreated()->assertJsonPath('order.destino', 'Hospital');

        $attendanceCode = $exceptionRes->json('order.id');
        $audit = AuditLog::where('action', 'attendance.life_risk_exception')
            ->where('entity_code', $attendanceCode)
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($this->nurse->id, $audit->user_id);
        $this->assertSame($justification, $audit->details['justification'] ?? null);

        // (d) Excepção por risco de vida sem justificação devolve 422
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Insuficiência respiratória aguda',
            'destination' => 'Hospital',
            'guardian_contacted' => false,
            'life_risk_exception' => true,
        ])->assertStatus(422)->assertJsonValidationErrors(['guardian_contact_notes']);

        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Insuficiência respiratória aguda',
            'destination' => 'Hospital',
            'guardian_contacted' => false,
            'life_risk_exception' => true,
            'guardian_contact_notes' => '   ',
        ])->assertStatus(422)->assertJsonValidationErrors(['guardian_contact_notes']);
    }

    public function test_rf11_expired_or_discarded_medication_cannot_be_dispensed_and_fefo_works(): void
    {
        $this->actingAs($this->nurse);

        // MED-1006 está expirado / em descarte -> bloqueado
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1006',
            'qty' => 1,
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Cefaleia',
        ])->assertStatus(422);

        // FEFO: criar um segundo lote de Paracetamol 500mg com validade mais próxima
        $cat = Specialty::firstOrFail();
        $earlierLot = ClinicalService::create([
            'code' => 'MED-FEFO',
            'name' => 'Paracetamol 500mg (Blister)',
            'specialty_id' => $cat->id,
            'item_type' => 'Medicamento',
            'origin' => 'Doação',
            'batch_number' => 'LT-FEFO',
            'responsible' => 'Enf.ª Carla Neto',
            'quantity' => 10,
            'unit_price' => 0,
            'expiry_date' => now()->addDays(20)->toDateString(),
            'status' => 'Activo',
            'conservation_state' => 'Bom',
        ]);

        // Ao pedir MED-1001 (validade 2027), o FEFO deve abater automaticamente do lote MED-FEFO (validade +20 dias)
        $res = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 1,
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Febre ligeira',
        ])->assertCreated();

        $res->assertJsonPath('product.id', 'MED-FEFO')
            ->assertJsonPath('product.qty', 9);

        // Descarte explícito
        $this->postJson('/api/v1/services/MED-FEFO/discard', ['reason' => 'Validade curta'])
            ->assertOk()
            ->assertJsonPath('service.status', 'Descarte');
    }

    public function test_be_u3_fefo_splits_across_multiple_lots_and_reports_lot_switched(): void
    {
        $this->actingAs($this->nurse);

        $cat = Specialty::firstOrFail();
        $firstLot = ClinicalService::create([
            'code' => 'MED-SPLIT-A',
            'name' => 'Amoxicilina Teste 500mg',
            'specialty_id' => $cat->id,
            'item_type' => 'Medicamento',
            'origin' => 'Compra',
            'batch_number' => 'LT-A',
            'responsible' => 'Enf.ª Carla Neto',
            'quantity' => 3,
            'unit_price' => 0,
            'expiry_date' => now()->addDays(15)->toDateString(),
            'status' => 'Activo',
            'conservation_state' => 'Bom',
        ]);

        $secondLot = ClinicalService::create([
            'code' => 'MED-SPLIT-B',
            'name' => 'Amoxicilina Teste 500mg',
            'specialty_id' => $cat->id,
            'item_type' => 'Medicamento',
            'origin' => 'Compra',
            'batch_number' => 'LT-B',
            'responsible' => 'Enf.ª Carla Neto',
            'quantity' => 5,
            'unit_price' => 0,
            'expiry_date' => now()->addDays(60)->toDateString(),
            'status' => 'Activo',
            'conservation_state' => 'Bom',
        ]);

        // (b) Pedido maior que o stock total (8) devolve 422 e não altera nenhum lote
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-SPLIT-B',
            'qty' => 9,
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Infecção bacteriana',
        ])->assertStatus(422)->assertJsonValidationErrors(['qty']);

        $this->assertSame(3, $firstLot->fresh()->quantity);
        $this->assertSame(5, $secondLot->fresh()->quantity);

        // (a) Pedido de 5 un. no lote B divide: 3 do lote A (expira primeiro) + 2 do lote B
        // (c) lotSwitched deve ser true porque houve troca/divisão de lote
        $res = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-SPLIT-B',
            'qty' => 5,
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Infecção bacteriana',
        ])->assertCreated();

        $res->assertJsonPath('product.id', 'MED-SPLIT-A')
            ->assertJsonPath('product.qty', 0)
            ->assertJsonPath('lotSwitched', true)
            ->assertJsonPath('fefoLots', [
                ['code' => 'MED-SPLIT-A', 'qty' => 3],
                ['code' => 'MED-SPLIT-B', 'qty' => 2],
            ]);

        $this->assertSame(0, $firstLot->fresh()->quantity);
        $this->assertSame(3, $firstLot->fresh()->sales_count);
        $this->assertSame(3, $secondLot->fresh()->quantity);
        $this->assertSame(2, $secondLot->fresh()->sales_count);

        // Pedido subsequente no único lote restante (B) tem lotSwitched = false
        $singleRes = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-SPLIT-B',
            'qty' => 1,
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Continuação',
        ])->assertCreated();

        $singleRes->assertJsonPath('lotSwitched', false)
            ->assertJsonPath('fefoLots', [
                ['code' => 'MED-SPLIT-B', 'qty' => 1],
            ]);
    }

    public function test_rf09_rf14_recurrence_triggers_automatic_support_notification(): void
    {
        $this->actingAs($this->nurse);

        // 3 atendimentos consecutivos pelo mesmo motivo para PAC-002
        for ($i = 1; $i <= 3; $i++) {
            $res = $this->postJson('/api/v1/attendances', [
                'productId' => 'MED-1002',
                'qty' => 1,
                'patientCode' => 'PAC-002',
                'requester' => 'Mateus Manuel',
                'chiefComplaint' => 'Crise asmática ligeira',
            ])->assertCreated();

            if ($i === 3) {
                $res->assertJsonPath('order.isRecurrent', true)
                    ->assertJsonPath('order.recurrenceCount', 3);
            }
        }

        $this->assertDatabaseHas('communications', [
            'type' => 'apoio_estudante_reincidencia',
        ]);
    }

    public function test_be_u5_recurrence_normalizes_accents_spaces_and_respects_time_window(): void
    {
        $this->actingAs($this->nurse);

        $patient = Patient::where('code', 'PAC-002')->firstOrFail();
        $service = ClinicalService::where('code', 'MED-1002')->firstOrFail();

        // Atendimento antigo fora da janela de 30 dias não deve contar
        Attendance::create([
            'code' => '#ATD-900',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'patient_id' => $patient->id,
            'requester' => $patient->name,
            'chief_complaint' => 'Dor de cabeça',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Pouco Urgente',
            'destination' => 'Sala de Aula',
            'attended_at' => now()->subDays(45)->toDateString(),
            'user_id' => $this->nurse->id,
        ]);

        // Variações de acentos, maiúsculas e espaços dentro da janela
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'dor de cabeça',
        ])->assertCreated()
            ->assertJsonPath('order.isRecurrent', false)
            ->assertJsonPath('order.recurrenceCount', 1);

        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => 'Dor de cabeca',
        ])->assertCreated()
            ->assertJsonPath('order.isRecurrent', false)
            ->assertJsonPath('order.recurrenceCount', 2);

        $third = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1002',
            'qty' => 1,
            'patientCode' => 'PAC-002',
            'requester' => 'Mateus Manuel',
            'chiefComplaint' => '  dor   de  cabeça ',
        ])->assertCreated();

        $third->assertJsonPath('order.isRecurrent', true)
            ->assertJsonPath('order.recurrenceCount', 3);

        $this->assertDatabaseHas('communications', [
            'type' => 'apoio_estudante_reincidencia',
            'patient_id' => $patient->id,
        ]);
    }

    public function test_psychology_role_has_isolated_access_and_sees_only_recurrence_notifications(): void
    {
        $this->actingAs($this->psychologist);

        $this->get('/psicologia')->assertOk()->assertSee('Serviço de Psicologia');
        $this->getJson('/api/v1/psychology/notifications')->assertOk();

        // Psicologia NÃO pode aceder à enfermaria, stock nem admin
        $this->get('/dashboard')->assertRedirect('/psicologia');
        $this->get('/servicos')->assertRedirect('/psicologia');
        $this->get('/admin')->assertRedirect('/psicologia');
        $this->getJson('/api/v1/services')->assertStatus(403);
    }

    public function test_rf13_statistics_and_audit_logs(): void
    {
        $this->actingAs($this->nurse);

        $this->getJson('/api/v1/reports/statistics?period=monthly')
            ->assertOk()
            ->assertJsonStructure([
                'period',
                'totalAttendances',
                'bySex',
                'byCategory',
                'topComplaints',
                'recurrentCases',
                'hospitalReferrals',
                'expiredOrDiscardMeds',
                'damagedMaterials',
            ]);

        // Verificar que auditoria regista o utilizador executor
        $this->postJson('/api/v1/patients', [
            'name' => 'Utente Auditoria',
            'category' => 'Caso Extra',
            'sex' => 'M',
        ])->assertCreated();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->nurse->id,
            'action' => 'patient.created',
            'entity_type' => 'Patient',
        ]);
    }

    public function test_be_p2_p3_bootstrap_loads_only_page_data_and_sorts_attendances_deterministically(): void
    {
        $this->actingAs($this->nurse);

        // Perfil inclui products (para contador/alertas da barra), mas não utentes nem atendimentos
        $this->get('/perfil')
            ->assertOk()
            ->assertSee('"products":', false)
            ->assertDontSee('PAC-001')
            ->assertDontSee('Esperança Domingos')
            ->assertDontSee('"patients":', false)
            ->assertDontSee('"orders":', false);

        // Especialidades não deve conter utentes nem atendimentos
        $this->get('/especialidades')
            ->assertOk()
            ->assertDontSee('PAC-001')
            ->assertDontSee('"patients":', false)
            ->assertDontSee('"orders":', false);

        // Atendimentos continua a conter a lista de utentes e atendimentos
        $this->get('/atendimentos')
            ->assertOk()
            ->assertSee('PAC-001')
            ->assertSee('"patients":', false)
            ->assertSee('"orders":', false);

        // Relatórios contém estatísticas e produtos, mas não utentes
        $this->get('/relatorios')
            ->assertOk()
            ->assertSee('"statistics":', false)
            ->assertDontSee('"patients":', false);

        // Ordenação determinista: data desc, prioridade Manchester asc, id desc
        $service = ClinicalService::where('code', 'MED-1001')->firstOrFail();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        Attendance::query()->delete();

        $oldEmergency = Attendance::create([
            'code' => '#ATD-801',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'requester' => 'Ontem Emergência',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Emergência',
            'destination' => 'Hospital',
            'attended_at' => $yesterday,
            'user_id' => $this->nurse->id,
        ]);

        $todayLowOlder = Attendance::create([
            'code' => '#ATD-802',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'requester' => 'Hoje Pouco Urgente 1',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Pouco Urgente',
            'destination' => 'Sala de Aula',
            'attended_at' => $today,
            'user_id' => $this->nurse->id,
        ]);

        $todayLowNewer = Attendance::create([
            'code' => '#ATD-803',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'requester' => 'Hoje Pouco Urgente 2',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Pouco Urgente',
            'destination' => 'Sala de Aula',
            'attended_at' => $today,
            'user_id' => $this->nurse->id,
        ]);

        $todayEmergency = Attendance::create([
            'code' => '#ATD-804',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'requester' => 'Hoje Emergência',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Emergência',
            'destination' => 'Hospital',
            'attended_at' => $today,
            'user_id' => $this->nurse->id,
        ]);

        $payload = app(BootstrapService::class)->forUser($this->nurse, 'dashboard');
        $sortedIds = array_column($payload['orders'], 'id');

        $this->assertSame([
            $todayEmergency->code,
            $todayLowNewer->code,
            $todayLowOlder->code,
            $oldEmergency->code,
        ], $sortedIds);
    }
}
