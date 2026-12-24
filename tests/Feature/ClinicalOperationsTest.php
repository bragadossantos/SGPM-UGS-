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
}
