<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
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
}
