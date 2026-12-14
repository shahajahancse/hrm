<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('active_lunch')->default(false)->after('ta_applicable');
        });

        // 1. Lunch Management Tables (smart_hrm)
        Schema::create('lunch_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lunch_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lunch_vendor_id')->nullable()->constrained('lunch_vendors')->nullOnDelete();
            $table->string('name', 120);
            $table->text('menu_items')->nullable();
            $table->decimal('total_price', 8, 2)->default(0);
            $table->decimal('company_subsidy', 8, 2)->default(0);
            $table->decimal('employee_payable', 8, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('lunch_daily_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('lunch_package_id')->nullable()->constrained('lunch_packages')->nullOnDelete();
            $table->date('lunch_date');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('employee_amount', 10, 2)->default(0);
            $table->decimal('company_amount', 10, 2)->default(0);
            $table->boolean('is_manual')->default(false);
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'lunch_date']);
        });

        Schema::create('lunch_off_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('request_date');
            $table->string('request_type', 20)->default('off'); // off, extra
            $table->unsignedInteger('extra_qty')->default(0);
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->timestamps();
        });

        Schema::create('lunch_vendor_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lunch_vendor_id')->constrained('lunch_vendors')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        // 2. Snacks / Curd Management Tables (smart_hrm)
        Schema::create('snack_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('snack_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('snack_vendor_id')->nullable()->constrained('snack_vendors')->nullOnDelete();
            $table->string('name');
            $table->string('category', 60)->default('Snack'); // Snack, Curd, Beverage
            $table->string('unit', 30)->default('pcs');
            $table->decimal('in_qty', 10, 2)->default(0);
            $table->decimal('out_qty', 10, 2)->default(0);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->date('entry_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('snack_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('snack_item_id')->constrained('snack_items')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('snack_date');
            $table->decimal('qty', 8, 2)->default(1);
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('snack_vendor_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('snack_vendor_id')->constrained('snack_vendors')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->string('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snack_vendor_payments');
        Schema::dropIfExists('snack_distributions');
        Schema::dropIfExists('snack_items');
        Schema::dropIfExists('snack_vendors');
        Schema::dropIfExists('lunch_vendor_payments');
        Schema::dropIfExists('lunch_off_requests');
        Schema::dropIfExists('lunch_daily_entries');
        Schema::dropIfExists('lunch_packages');
        Schema::dropIfExists('lunch_vendors');

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('active_lunch');
        });
    }
};
