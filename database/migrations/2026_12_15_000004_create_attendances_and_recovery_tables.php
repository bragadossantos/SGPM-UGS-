<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('clinical_service_id')->nullable()->constrained('clinical_services')->nullOnDelete();
            $table->string('service_name');
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('requester');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status', 40)->default('Concluído');
            $table->string('manchester_level', 40)->nullable();
            $table->string('destination', 60)->nullable();
            $table->date('attended_at');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['attended_at', 'status']);
        });

        Schema::create('password_recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 10);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_recovery_codes');
        Schema::dropIfExists('attendances');
    }
};
