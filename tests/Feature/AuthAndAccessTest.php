<?php

namespace Tests\Feature;

use App\Mail\PasswordRecoveryCodeMail;
use App\Models\PasswordRecoveryCode;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/servicos')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_login_page_renders_successfully(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Acesso Clínico e Gestão')
            ->assertSee('Universidade Gregório Semedo');
    }

    public function test_clinical_staff_can_login_and_access_web_pages_but_not_admin(): void
    {
        $response = $this->postJson('/auth/login', [
            'email' => 'clinica@ugs.edu.ao',
            'password' => 'ugs2026',
            'remember' => true,
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'user' => ['email' => 'clinica@ugs.edu.ao', 'role' => 'WEB'],
            ]);

        $this->get('/dashboard')->assertOk()->assertSee('Resumo da Clínica Universitária UGS');
        $this->get('/servicos')->assertOk()->assertSee('Serviços Clínicos');
        $this->get('/especialidades')->assertOk()->assertSee('Especialidades Clínicas UGS');
        $this->get('/atendimentos')->assertOk()->assertSee('Atendimentos');
        $this->get('/relatorios')->assertOk()->assertSee('Relatórios da Enfermaria');
        $this->get('/perfil')->assertOk()->assertSee('Perfil do Profissional Clínico');

        // WEB role cannot access ADMIN panel
        $this->get('/admin')->assertRedirect('/dashboard');
        $this->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_admin_can_login_and_manage_collaborators(): void
    {
        $this->postJson('/auth/login', [
            'email' => 'admin@ugs.edu.ao',
            'password' => 'admin2026',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->get('/admin')->assertOk()->assertSee('Direção da Clínica Universitária');

        $create = $this->postJson('/api/v1/admin/users', [
            'name' => 'Enf. Helena Mateus',
            'email' => 'helena@ugs.edu.ao',
            'role' => 'WEB',
            'turno' => 'Tarde/Noite (15h00 - 22h00)',
            'password' => 'secret123',
        ]);

        $create->assertCreated()->assertJsonPath('user.email', 'helena@ugs.edu.ao');
        $code = $create->json('user.id');

        $this->putJson("/api/v1/admin/users/{$code}", [
            'name' => 'Enf. Helena Mateus Silva',
            'email' => 'helena@ugs.edu.ao',
            'role' => 'WEB',
            'turno' => 'Integral',
        ])->assertOk()->assertJsonPath('user.name', 'Enf. Helena Mateus Silva');

        $this->deleteJson("/api/v1/admin/users/{$code}")->assertOk();
        $this->assertDatabaseMissing('users', ['email' => 'helena@ugs.edu.ao']);
    }

    public function test_admin_creates_psychology_user_with_correct_job_title_and_department(): void
    {
        $this->actingAs(User::where('email', 'admin@ugs.edu.ao')->firstOrFail());
        $password = bin2hex(random_bytes(8));

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Dra. Ana Psicologia',
            'email' => 'ana.psicologia@ugs.edu.ao',
            'role' => 'PSICOLOGIA',
            'password' => $password,
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'ana.psicologia@ugs.edu.ao',
            'role' => 'PSICOLOGIA',
            'job_title' => "Servi\u{00E7}o de Psicologia",
            'department' => "Servi\u{00E7}o de Apoio ao Estudante & Psicologia \u{2022} UGS",
        ]);
    }

    public function test_invalid_login_returns_validation_error(): void
    {
        $this->postJson('/auth/login', [
            'email' => 'clinica@ugs.edu.ao',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_authentication_and_recovery_routes_are_throttled(): void
    {
        $routes = [
            ['/auth/login', ['email' => 'clinica@ugs.edu.ao', 'password' => 'wrong-password'], 422],
            ['/auth/forgot/find', ['email' => 'clinica@ugs.edu.ao'], 200],
            ['/auth/forgot/verify', ['email' => 'clinica@ugs.edu.ao', 'code' => '123456'], 422],
            ['/auth/forgot/reset', [
                'email' => 'clinica@ugs.edu.ao',
                'code' => '123456',
                'password' => Str::random(16),
            ], 422],
        ];

        foreach ($routes as $index => [$uri, $payload, $expectedStatus]) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.' . ($index + 10)]);

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->postJson($uri, $payload)->assertStatus($expectedStatus);
            }

            $this->postJson($uri, $payload)->assertStatus(429);
        }
    }

    public function test_user_can_register_and_recover_password(): void
    {
        Mail::fake();
        $password = Str::random(16);
        $newPassword = Str::random(16);

        $this->postJson('/auth/register', [
            'name' => 'Dr. Pedro Manuel',
            'email' => 'pedro@ugs.edu.ao',
            'password' => $password,
        ])->assertCreated();

        $this->postJson('/auth/logout')->assertOk();

        $find = $this->postJson('/auth/forgot/find', ['email' => 'pedro@ugs.edu.ao'])
            ->assertOk()
            ->assertExactJson([
                'ok' => true,
                'message' => 'Se o e-mail existir, enviaremos um código de recuperação.',
            ])
            ->assertJsonMissingPath('code');
        $this->postJson('/auth/forgot/find', ['email' => 'unknown@ugs.edu.ao'])
            ->assertOk()
            ->assertExactJson($find->json());

        $mails = Mail::sent(PasswordRecoveryCodeMail::class);
        $this->assertCount(1, $mails);
        $mail = $mails->first();
        $this->assertNotNull($mail);
        $this->assertSame('pedro@ugs.edu.ao', $mail->to[0]['address']);
        $code = $mail->code;
        $recoveryCode = PasswordRecoveryCode::firstOrFail();
        $this->assertTrue(Hash::check($code, $recoveryCode->code));

        $this->postJson('/auth/forgot/verify', ['email' => 'pedro@ugs.edu.ao', 'code' => $code])->assertOk();
        $this->postJson('/auth/forgot/reset', [
            'email' => 'pedro@ugs.edu.ao',
            'code' => $code,
            'password' => $newPassword,
        ])->assertOk();
        $this->assertDatabaseMissing('password_recovery_codes', ['id' => $recoveryCode->id]);
        $this->postJson('/auth/forgot/verify', [
            'email' => 'pedro@ugs.edu.ao',
            'code' => $code,
        ])->assertStatus(422);

        $this->postJson('/auth/logout')->assertOk();

        $this->postJson('/auth/login', [
            'email' => 'pedro@ugs.edu.ao',
            'password' => $newPassword,
        ])->assertOk();
    }

    public function test_public_registration_never_creates_privileged_roles(): void
    {
        foreach (['ADMIN', 'PSICOLOGIA'] as $role) {
            $email = Str::lower(Str::random(12)) . '@ugs.edu.ao';

            $this->postJson('/auth/register', [
                'name' => 'Conta de teste',
                'email' => $email,
                'role' => $role,
                'password' => Str::random(16),
            ])->assertCreated();

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => 'WEB',
            ]);
        }
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = User::where('email', 'clinica@ugs.edu.ao')->firstOrFail();
        $this->actingAs($user);

        $this->putJson('/api/v1/profile', [
            'name' => 'Dr.ª Carla Neto',
            'email' => 'clinica@ugs.edu.ao',
            'phone' => '+244 923 999 000',
            'role' => 'Médica Coordenadora',
            'license' => 'ORMED-AO 9999',
            'dept' => 'Clínica Universitária UGS',
        ])->assertOk()->assertJsonPath('profile.license', 'ORMED-AO 9999');

        $this->assertDatabaseHas('users', [
            'email' => 'clinica@ugs.edu.ao',
            'license' => 'ORMED-AO 9999',
        ]);
    }
}
