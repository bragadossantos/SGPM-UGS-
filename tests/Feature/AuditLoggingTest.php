<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PasswordRecoveryCode;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicSeeder::class);
    }

    public function test_authentication_and_recovery_actions_are_audited_without_secrets(): void
    {
        $loginPassword = Str::random(24);
        $loginUser = User::factory()->create([
            'password' => Hash::make($loginPassword),
        ]);

        $this->postJson('/auth/login', [
            'email' => $loginUser->email,
            'password' => $loginPassword,
        ])->assertOk();
        $this->assertAuditEvent('auth.login', $loginUser);

        $this->postJson('/auth/logout')->assertOk();
        $this->assertAuditEvent('auth.logout', $loginUser);

        $registeredPassword = Str::random(24);
        $registeredEmail = Str::lower(Str::random(16)).'@ugs.edu.ao';
        $this->postJson('/auth/register', [
            'name' => 'Utilizador Registado',
            'email' => $registeredEmail,
            'role' => 'WEB',
            'password' => $registeredPassword,
        ])->assertCreated();

        $registeredUser = User::where('email', $registeredEmail)->firstOrFail();
        $this->assertAuditEvent('auth.register', $registeredUser);

        $this->postJson('/auth/logout')->assertOk();

        $recoveryCode = (string) random_int(100000, 999999);
        PasswordRecoveryCode::create([
            'user_id' => $registeredUser->id,
            'code' => Hash::make($recoveryCode),
            'expires_at' => now()->addMinutes(15),
        ]);

        $resetPassword = Str::random(24);
        $this->postJson('/auth/forgot/reset', [
            'email' => $registeredEmail,
            'code' => $recoveryCode,
            'password' => $resetPassword,
        ])->assertOk();
        $this->assertAuditEvent('auth.password_reset', $registeredUser);
    }

    public function test_admin_profile_and_csv_actions_are_audited(): void
    {
        $admin = User::where('email', 'admin@ugs.edu.ao')->firstOrFail();
        $this->actingAs($admin);

        $email = Str::lower(Str::random(16)).'@ugs.edu.ao';
        $created = $this->postJson('/api/v1/admin/users', [
            'name' => 'Colaborador de Auditoria',
            'email' => $email,
            'role' => 'WEB',
            'password' => Str::random(24),
        ])->assertCreated();
        $targetCode = $created->json('user.id');

        $this->assertAuditEvent('admin_user.created', $admin, $targetCode);

        $this->putJson("/api/v1/admin/users/{$targetCode}", [
            'name' => 'Colaborador Atualizado',
            'email' => $email,
            'role' => 'WEB',
        ])->assertOk();
        $this->assertAuditEvent('admin_user.updated', $admin, $targetCode);

        $this->deleteJson("/api/v1/admin/users/{$targetCode}")->assertOk();
        $this->assertAuditEvent('admin_user.deleted', $admin, $targetCode);

        $this->putJson('/api/v1/profile', [
            'name' => 'Direcção Atualizada',
            'email' => $admin->email,
            'phone' => '',
            'role' => $admin->job_title,
            'license' => '',
            'dept' => $admin->department,
        ])->assertOk();
        $this->assertAuditEvent('profile.updated', $admin, $admin->code);

        $this->get('/api/v1/reports/export-csv')->assertOk();
        $this->assertAuditEvent('report.exported', $admin, 'services_csv');
    }

    private function assertAuditEvent(string $action, User $actor, ?string $entityCode = null): void
    {
        $entityCode ??= $actor->code;

        $log = AuditLog::query()
            ->where('action', $action)
            ->where('user_id', $actor->id)
            ->where('entity_code', $entityCode)
            ->latest('id')
            ->firstOrFail();

        $this->assertNotEmpty($log->ip_address);
        $this->assertSame([], $log->details);
    }
}
