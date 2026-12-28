<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClinicalService;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicSeeder::class);
        $this->staff = User::where('email', 'clinica@ugs.edu.ao')->firstOrFail();
    }

    public function test_staff_can_create_update_adjust_and_delete_clinical_service(): void
    {
        $this->actingAs($this->staff);

        $this->postJson('/api/v1/services', [
            'code' => 'CLN-2001',
            'name' => 'Electrocardiograma',
            'category' => 'Clínica Geral',
            'resp' => 'Dr. António Silva',
            'qty' => 10,
            'unitPrice' => 6000,
            'expiry' => '2027-12-31',
        ])->assertCreated()->assertJsonPath('service.id', 'CLN-2001');

        $this->patchJson('/api/v1/services/CLN-2001/quantity', ['delta' => 5])
            ->assertOk()
            ->assertJsonPath('service.qty', 15);

        $this->putJson('/api/v1/services/CLN-2001', [
            'name' => 'Electrocardiograma Digital',
            'category' => 'Clínica Geral',
            'resp' => 'Dr. António Silva',
            'qty' => 15,
            'unitPrice' => 6500,
            'expiry' => '2027-12-31',
        ])->assertOk()->assertJsonPath('service.name', 'Electrocardiograma Digital');

        $this->deleteJson('/api/v1/services/CLN-2001')->assertOk();
        $this->assertSoftDeleted('clinical_services', ['code' => 'CLN-2001']);
    }

    public function test_be_u4_discarded_or_expired_lot_cannot_adjust_stock_and_soft_delete_preserves_history(): void
    {
        $this->actingAs($this->staff);

        // MED-1006 está expirado / em descarte -> ajuste de stock bloqueado com 422
        $discarded = ClinicalService::where('code', 'MED-1006')->firstOrFail();
        $initialDiscardedQty = $discarded->quantity;

        $this->patchJson('/api/v1/services/MED-1006/quantity', ['delta' => 5])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['delta']);

        $this->assertSame($initialDiscardedQty, $discarded->fresh()->quantity);

        // Registar atendimento com lote activo e depois remover (soft delete)
        $attRes = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 1,
            'requester' => 'Utente Histórico',
        ])->assertCreated();

        $attendanceCode = $attRes->json('order.id');

        $this->deleteJson('/api/v1/services/MED-1001')->assertOk();
        $this->assertSoftDeleted('clinical_services', ['code' => 'MED-1001']);

        // Listagem e CSV não mostram o lote apagado
        $codes = collect($this->getJson('/api/v1/services')->assertOk()->json('services'))->pluck('id')->all();
        $this->assertNotContains('MED-1001', $codes);

        $csv = $this->get('/api/v1/reports/export-csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('MED-1001', $csv);

        // Histórico de atendimento continua a ligar ao lote via withTrashed()
        $attendance = Attendance::with('clinicalService')->where('code', $attendanceCode)->firstOrFail();
        $this->assertNotNull($attendance->clinicalService);
        $this->assertSame('MED-1001', $attendance->clinicalService->code);
    }

    public function test_dispensing_attendance_decrements_stock_and_validates_availability(): void
    {
        $this->actingAs($this->staff);

        $service = ClinicalService::where('code', 'MED-1001')->firstOrFail();
        $initialQty = $service->quantity;
        $initialSales = $service->sales_count;

        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 2,
            'requester' => 'Consultório 01 — Bloco A',
        ])->assertCreated()
            ->assertJsonPath('product.qty', $initialQty - 2)
            ->assertJsonPath('product.sales', $initialSales + 2);

        // Exceeding available quantity must fail with 422
        $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 9999,
            'requester' => 'Consultório 01 — Bloco A',
        ])->assertStatus(422);
    }

    public function test_csv_report_export_downloads_valid_csv(): void
    {
        $this->actingAs($this->staff);

        $response = $this->get('/api/v1/reports/export-csv');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('MED-1001', $content);
    }

    public function test_be_p1_sequential_code_generation_is_unique_and_keeps_format(): void
    {
        $admin = User::where('email', 'admin@ugs.edu.ao')->firstOrFail();
        $this->actingAs($admin);

        // Utilizadores consecutivos (seeder cria USR-01..USR-03)
        $u1 = $this->postJson('/api/v1/admin/users', [
            'name' => 'Enfermeira Um',
            'email' => 'enf1@ugs.edu.ao',
            'role' => 'WEB',
            'password' => 'segredo123',
        ])->assertCreated()->json('user.id');

        $u2 = $this->postJson('/api/v1/admin/users', [
            'name' => 'Enfermeira Dois',
            'email' => 'enf2@ugs.edu.ao',
            'role' => 'WEB',
            'password' => 'segredo123',
        ])->assertCreated()->json('user.id');

        $this->assertSame('USR-04', $u1);
        $this->assertSame('USR-05', $u2);

        // Utentes consecutivos (seeder cria PAC-001..PAC-005)
        $p1 = $this->postJson('/api/v1/patients', [
            'name' => 'Utente Um',
            'category' => 'Discente',
            'sex' => 'F',
        ])->assertCreated()->json('patient.id');

        $p2 = $this->postJson('/api/v1/patients', [
            'name' => 'Utente Dois',
            'category' => 'Discente',
            'sex' => 'M',
        ])->assertCreated()->json('patient.id');

        $this->assertSame('PAC-006', $p1);
        $this->assertSame('PAC-007', $p2);

        // Atendimentos consecutivos (seeder cria #ATD-401..#ATD-407)
        $a1 = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 1,
            'requester' => 'Utente Um',
        ])->assertCreated()->json('order.id');

        $a2 = $this->postJson('/api/v1/attendances', [
            'productId' => 'MED-1001',
            'qty' => 1,
            'requester' => 'Utente Dois',
        ])->assertCreated()->json('order.id');

        $this->assertSame('#ATD-408', $a1);
        $this->assertSame('#ATD-409', $a2);
    }

    public function test_be_p4_attendances_csv_export_filters_by_period_and_enforces_access(): void
    {
        $this->actingAs($this->staff);

        $service = ClinicalService::where('code', 'MED-1001')->firstOrFail();

        Attendance::create([
            'code' => '#ATD-950',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'requester' => 'Utente Antigo',
            'chief_complaint' => '=SUM(A1:A2)',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Pouco Urgente',
            'destination' => 'Sala de Aula',
            'attended_at' => now()->subDays(45)->toDateString(),
            'user_id' => $this->staff->id,
        ]);

        Attendance::create([
            'code' => '#ATD-951',
            'clinical_service_id' => $service->id,
            'service_name' => $service->name,
            'requester' => 'Utente Hoje',
            'chief_complaint' => '=CMD|calc',
            'quantity' => 1,
            'status' => 'Concluído',
            'manchester_level' => 'Urgente',
            'glasgow_score' => 15,
            'destination' => 'Sala de Aula',
            'attended_at' => now()->toDateString(),
            'user_id' => $this->staff->id,
        ]);

        // (a) e (c) Período válido devolve text/csv com cabeçalho e só atendimentos do período
        $res = $this->get('/api/v1/reports/attendances-csv?period=daily')->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('content-type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Código', $csv);
        $this->assertStringContainsString('#ATD-951', $csv);
        $this->assertStringNotContainsString('#ATD-950', $csv);
        $this->assertStringContainsString("'=CMD|calc", $csv);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->staff->id,
            'action' => 'report.attendances_csv_exported',
            'entity_code' => 'daily',
        ]);

        // (b) Período inválido devolve 422
        $this->getJson('/api/v1/reports/attendances-csv?period=yearly')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['period']);

        // (d) Perfil sem permissão (PSICOLOGIA) não acede
        $psych = User::where('email', 'psicologia@ugs.edu.ao')->firstOrFail();
        $this->actingAs($psych);
        $this->getJson('/api/v1/reports/attendances-csv?period=monthly')->assertStatus(403);
    }
}
