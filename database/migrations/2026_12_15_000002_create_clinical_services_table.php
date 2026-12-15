<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->foreignId('specialty_id')->constrained('specialties')->cascadeOnDelete();
            $table->string('responsible');
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('unit_price')->default(0);
            $table->date('expiry_date');
            $table->unsignedInteger('sales_count')->default(0);
            $table->longText('image')->nullable();
            $table->timestamps();

            $table->index(['specialty_id', 'quantity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_services');
    }
};
