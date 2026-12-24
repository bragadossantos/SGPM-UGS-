<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('password_recovery_codes')->delete();

        Schema::table('password_recovery_codes', function (Blueprint $table) {
            $table->string('code', 255)->change();
        });
    }

    public function down(): void
    {
        DB::table('password_recovery_codes')->delete();

        Schema::table('password_recovery_codes', function (Blueprint $table) {
            $table->string('code', 10)->change();
        });
    }
};
