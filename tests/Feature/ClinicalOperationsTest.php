<?php

namespace Tests\Feature;

use App\Models\Attendance;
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
}
