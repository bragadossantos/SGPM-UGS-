<?php

namespace Tests\Feature;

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
        $this->assertDatabaseMissing('clinical_services', ['code' => 'CLN-2001']);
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
