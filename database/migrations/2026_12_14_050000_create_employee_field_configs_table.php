<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_field_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('field_key', 80);
            $table->string('label', 120);
            $table->string('tab_key', 50)->default('basic'); // basic, org, payroll, garments, bank, compliance
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_required')->default(false);
            $table->string('permission_name', 100)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_field_configs');
    }
};
