<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RF01, RF02, RF04, Sec. 3.7: Cadastro completo de utentes (sexo, antecedentes, alergias, encarregado)
        Schema::table('patients', function (Blueprint $table) {
            $table->enum('sex', ['F', 'M'])->default('F')->after('category');
            $table->text('antecedents')->nullable()->after('phone');
            $table->text('allergies')->nullable()->after('antecedents');
            $table->string('guardian_name', 150)->nullable()->after('allergies');
            $table->string('guardian_phone', 40)->nullable()->after('guardian_name');
        });

        // RF11, RF12: Medicamentos (origem compra/doação, lote, descarte FEFO) e Materiais (conservação, avarias)
        Schema::table('clinical_services', function (Blueprint $table) {
            $table->string('item_type', 24)->default('Medicamento')->after('specialty_id'); // Medicamento | Material | Procedimento
            $table->string('origin', 24)->default('Compra')->after('item_type'); // Compra | Doação
            $table->string('batch_number', 60)->nullable()->after('origin');
            $table->string('status', 24)->default('Activo')->after('expiry_date'); // Activo | Descarte
            $table->string('conservation_state', 32)->nullable()->after('status'); // Bom | Razoável | Avariado
            $table->text('observations')->nullable()->after('conservation_state');
            $table->timestamp('discarded_at')->nullable()->after('observations');
        });

        // RF03, RF05, RF06, RF07, RF08, RF09, RF10, Regra 5.3: Triagem Manchester, Glasgow, Sinais Vitais, Diário, Reincidência, Acompanhamento
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('chief_complaint', 200)->nullable()->after('requester');
            $table->decimal('temperature', 4, 1)->nullable()->after('chief_complaint');
            $table->unsignedSmallInteger('bp_systolic')->nullable()->after('temperature');
            $table->unsignedSmallInteger('bp_diastolic')->nullable()->after('bp_systolic');
            $table->unsignedSmallInteger('heart_rate')->nullable()->after('bp_diastolic');
            $table->unsignedTinyInteger('spo2')->nullable()->after('heart_rate');
            $table->boolean('vitals_abnormal')->default(false)->after('spo2');
            $table->json('vitals_alerts')->nullable()->after('vitals_abnormal');

            $table->unsignedTinyInteger('glasgow_score')->nullable()->after('manchester_level');
            $table->string('glasgow_class', 24)->nullable()->after('glasgow_score'); // Leve | Moderado | Grave
            $table->text('nursing_diary')->nullable()->after('glasgow_class');

            $table->boolean('allergy_checked')->default(false)->after('nursing_diary');
            $table->boolean('vital_emergency_override')->default(false)->after('allergy_checked');

            $table->boolean('is_recurrent')->default(false)->after('vital_emergency_override');
            $table->unsignedSmallInteger('recurrence_count')->default(1)->after('is_recurrent');
            $table->boolean('follows_guidance')->default(true)->after('recurrence_count');
            $table->boolean('shows_resistance')->default(false)->after('follows_guidance');
            $table->boolean('missed_followup')->default(false)->after('shows_resistance');
        });

        // RF14: Registo de comunicações (encarregados em transferência + apoio ao estudante / psicologia)
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40); // transferencia_encarregado | apoio_estudante_reincidencia | psicologia
            $table->string('recipient', 160);
            $table->text('message');
            $table->timestamp('notified_at');
            $table->timestamps();

            $table->index(['type', 'notified_at']);
        });

        // Sec. 6: Auditoria — todas as acções associadas ao utilizador que as executou
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 80);
            $table->string('entity_code', 60)->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('communications');

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'chief_complaint', 'temperature', 'bp_systolic', 'bp_diastolic',
                'heart_rate', 'spo2', 'vitals_abnormal', 'vitals_alerts',
                'glasgow_score', 'glasgow_class', 'nursing_diary',
                'allergy_checked', 'vital_emergency_override',
                'is_recurrent', 'recurrence_count',
                'follows_guidance', 'shows_resistance', 'missed_followup',
            ]);
        });

        Schema::table('clinical_services', function (Blueprint $table) {
            $table->dropColumn([
                'item_type', 'origin', 'batch_number', 'status',
                'conservation_state', 'observations', 'discarded_at',
            ]);
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn([
                'sex', 'antecedents', 'allergies', 'guardian_name', 'guardian_phone',
            ]);
        });
    }
};
