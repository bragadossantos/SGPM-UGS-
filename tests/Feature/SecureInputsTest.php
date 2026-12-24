<?php

namespace Tests\Feature;

use App\Models\ClinicalService;
use App\Models\User;
use App\Rules\ImagemBase64;
use App\Support\CsvSanitizer;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecureInputsTest extends TestCase
{
    use RefreshDatabase;

    private User $nurse;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicSeeder::class);
        $this->nurse = User::where('email', 'clinica@ugs.edu.ao')->firstOrFail();
        $this->admin = User::where('email', 'admin@ugs.edu.ao')->firstOrFail();
    }

    public function test_image_data_uris_reject_non_image_content_on_all_write_routes(): void
    {
        $invalidImage = 'data:text/html;base64,PGgxPkV4ZmlsdHJhdGlvbjwvaDE+';
        $this->actingAs($this->nurse);

        $this->postJson('/api/v1/services', [
            'code' => 'CLN-IMAGE-1',
            'name' => 'Imagem Inválida',
            'category' => 'Clínica Geral',
            'resp' => 'Enfermagem',
            'qty' => 1,
            'expiry' => '2027-12-31',
            'image' => $invalidImage,
        ])->assertStatus(422);

        $service = ClinicalService::where('code', 'MED-1001')->firstOrFail();
        $this->putJson('/api/v1/services/MED-1001', [
            'name' => $service->name,
            'category' => $service->specialty->name,
            'resp' => $service->responsible,
            'qty' => $service->quantity,
            'expiry' => $service->expiry_date->format('Y-m-d'),
            'image' => $invalidImage,
        ])->assertStatus(422);

        $this->actingAs($this->admin);
        $email = Str::lower(Str::random(16)).'@ugs.edu.ao';
        $this->postJson('/api/v1/admin/users', [
            'name' => 'Avatar Inválido',
            'email' => $email,
            'role' => 'WEB',
            'password' => Str::random(24),
            'avatar' => $invalidImage,
        ])->assertStatus(422);

        $this->putJson('/api/v1/admin/users/'.$this->nurse->code, [
            'name' => $this->nurse->name,
            'email' => $this->nurse->email,
            'role' => $this->nurse->role,
            'avatar' => $invalidImage,
        ])->assertStatus(422);

        $this->actingAs($this->nurse);
        $this->putJson('/api/v1/profile', [
            'name' => $this->nurse->name,
            'email' => $this->nurse->email,
            'avatar' => $invalidImage,
        ])->assertStatus(422);
    }

    public function test_small_png_data_uri_is_accepted_for_service_image_and_profile_avatar(): void
    {
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rQ8AAAAASUVORK5CYII=';
        $this->actingAs($this->nurse);

        $this->postJson('/api/v1/services', [
            'code' => 'CLN-IMAGE-2',
            'name' => 'Serviço com imagem',
            'category' => 'Clínica Geral',
            'resp' => 'Enfermagem',
            'qty' => 1,
            'expiry' => '2027-12-31',
            'image' => $png,
        ])->assertCreated();

        $this->assertDatabaseHas('clinical_services', [
            'code' => 'CLN-IMAGE-2',
            'image' => $png,
        ]);

        $this->putJson('/api/v1/profile', [
            'name' => $this->nurse->name,
            'email' => $this->nurse->email,
            'avatar' => $png,
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $this->nurse->id,
            'avatar' => $png,
        ]);
    }

    public function test_image_rule_enforces_the_decoded_two_megabyte_limit(): void
    {
        $atLimit = 'data:image/png;base64,'.base64_encode(str_repeat('a', 2 * 1024 * 1024));
        $this->assertFalse(Validator::make(
            ['image' => $atLimit],
            ['image' => [new ImagemBase64]],
        )->fails());

        $overLimit = 'data:image/png;base64,'.base64_encode(str_repeat('a', 2 * 1024 * 1024 + 1));
        $this->assertTrue(Validator::make(
            ['image' => $overLimit],
            ['image' => [new ImagemBase64]],
        )->fails());
    }

    public function test_image_rule_requires_a_supported_image_data_uri_and_valid_base64(): void
    {
        $validPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rQ8AAAAASUVORK5CYII=';
        $this->assertFalse(Validator::make(
            ['image' => $validPng],
            ['image' => [new ImagemBase64]],
        )->fails());

        foreach ([
            'data:text/html;base64,PGgxPkV4ZmlsdHJhdGlvbjwvaDE+',
            'data:image/png;base64,%%%invalid%%%',
        ] as $invalidImage) {
            $this->assertTrue(Validator::make(
                ['image' => $invalidImage],
                ['image' => [new ImagemBase64]],
            )->fails());
        }
    }

    public function test_csv_sanitizer_escapes_formula_trigger_prefixes(): void
    {
        foreach ([
            '=1+1' => "'=1+1",
            '+1+1' => "'+1+1",
            '-1+1' => "'-1+1",
            '@SUM(1,1)' => "'@SUM(1,1)",
            "\t=1+1" => "'\t=1+1",
            "\r=1+1" => "'\r=1+1",
        ] as $value => $expected) {
            $this->assertSame($expected, CsvSanitizer::sanitize($value));
        }
    }

    public function test_csv_export_escapes_formula_prefixes_in_text_cells(): void
    {
        $service = ClinicalService::where('code', 'MED-1001')->firstOrFail();
        $service->name = '=1+1';
        $service->origin = '+SUM(1,1)';
        $service->batch_number = '-cmd';
        $service->responsible = '@SUM(1,1)';
        $service->save();

        $this->actingAs($this->nurse);
        $content = $this->get('/api/v1/reports/export-csv')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=1+1", $content);
        $this->assertStringContainsString("'+SUM(1,1)", $content);
        $this->assertStringContainsString("'-cmd", $content);
        $this->assertStringContainsString("'@SUM(1,1)", $content);
        $this->assertSame("'\r=1+1", CsvSanitizer::sanitize("\r=1+1"));
        $this->assertSame("'\t=1+1", CsvSanitizer::sanitize("\t=1+1"));
    }
}
