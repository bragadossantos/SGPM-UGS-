<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('code', 32)->unique()->after('id');
            $table->string('role', 20)->default('WEB')->after('password');
            $table->string('turno', 80)->default('Manhã (07h30 - 15h00)')->after('role');
            $table->string('phone', 40)->nullable()->after('turno');
            $table->string('job_title', 120)->nullable()->after('phone');
            $table->string('license', 80)->nullable()->after('job_title');
            $table->string('department', 180)->default('Clínica Universitária • Universidade Gregório Semedo')->after('license');
            $table->longText('avatar')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['code', 'role', 'turno', 'phone', 'job_title', 'license', 'department', 'avatar']);
        });
    }
};
