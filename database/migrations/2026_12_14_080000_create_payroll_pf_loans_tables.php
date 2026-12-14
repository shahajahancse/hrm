<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add compliance gross & religion to employees for dual payroll & festival bonus
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('com_gross_salary', 12, 2)->default(0)->after('gross_salary');
            $table->boolean('com_ot_eligible')->default(false)->after('eot_eligible');
            $table->string('religion', 30)->default('islam')->after('gender');
        });

        // Bank/Corporate Allowance Settings (from hrm-laravel)
        Schema::create('allowance_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20)->default('percentage'); // percentage, fixed
            $table->decimal('value', 10, 2)->default(0);
            $table->decimal('tax_free_limit', 12, 2)->nullable(); // annual limit / 12
            $table->boolean('city_specific')->default(false);
            $table->string('city_name', 60)->nullable();
            $table->decimal('city_value', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_allowances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('allowance_setting_id')->constrained('allowance_settings')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->decimal('custom_value', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'allowance_setting_id']);
        });

        // Garments Attendance Bonus & Production Piece-Rate
        Schema::create('attendance_bonus_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 100)->default('Standard Attendance Bonus');
            $table->decimal('amount', 10, 2)->default(0);
            $table->unsignedInteger('max_absent')->default(0);
            $table->unsignedInteger('max_late_days')->default(0);
            $table->unsignedInteger('max_late_minutes')->default(0);
            $table->unsignedInteger('max_leave_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('production_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('operation_id')->constrained('operations')->cascadeOnDelete();
            $table->date('production_date');
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('rate', 10, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamps();
        });

        // Provident Fund & Gratuity
        Schema::create('pf_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->decimal('employee_contribution', 5, 2)->default(5.00); // %
            $table->decimal('employer_contribution', 5, 2)->default(5.00); // %
            $table->decimal('bank_interest_rate', 5, 2)->default(0.00); // %
            $table->string('salary_basis', 20)->default('basic'); // basic, gross
            $table->unsignedInteger('min_service_months')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pf_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('salary_month', 7); // YYYY-MM
            $table->decimal('employee_amount', 12, 2)->default(0);
            $table->decimal('employer_amount', 12, 2)->default(0);
            $table->decimal('interest_amount', 12, 2)->default(0);
            $table->decimal('total_added', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'salary_month']);
        });

        Schema::create('gratuity_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('salary_month', 7);
            $table->decimal('accrued_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'salary_month']);
        });

        // Loans & Advance / Due
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('loan_type', 40)->default('advance'); // advance, personal, due, pf_loan
            $table->decimal('amount', 12, 2);
            $table->decimal('monthly_installment', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->date('disbursement_date');
            $table->string('status', 20)->default('active'); // active, settled
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('salary_month', 7);
            $table->decimal('amount', 12, 2);
            $table->date('repayment_date');
            $table->timestamps();
        });

        // Payroll Runs, Dual Salary Sheets & Festival Bonus
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('salary_month', 7); // YYYY-MM
            $table->boolean('is_locked')->default(false); // Final block
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'salary_month']);
        });

        Schema::create('salary_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('salary_month', 7);
            $table->string('sheet_type', 20)->default('actual'); // actual, compliance

            // Breakup
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('house_rent', 12, 2)->default(0);
            $table->decimal('medical_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('food_allowance', 12, 2)->default(0);
            $table->decimal('other_allowances', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2)->default(0);

            // Attendance Summary
            $table->unsignedInteger('days_in_month')->default(30);
            $table->decimal('present_days', 5, 2)->default(0);
            $table->decimal('absent_days', 5, 2)->default(0);
            $table->unsignedInteger('late_days')->default(0);
            $table->decimal('leave_days', 5, 2)->default(0);
            $table->unsignedInteger('before_after_absent')->default(0);

            // Earnings
            $table->decimal('ot_hours', 8, 2)->default(0);
            $table->decimal('ot_rate', 8, 2)->default(0);
            $table->decimal('ot_amount', 12, 2)->default(0);
            $table->decimal('eot_hours', 8, 2)->default(0);
            $table->decimal('eot_amount', 12, 2)->default(0);
            $table->decimal('attendance_bonus', 12, 2)->default(0);
            $table->decimal('piece_rate_amount', 12, 2)->default(0);

            // Deductions
            $table->decimal('absent_deduction', 12, 2)->default(0);
            $table->decimal('late_deduction', 12, 2)->default(0);
            $table->decimal('aba_deduction', 12, 2)->default(0);
            $table->decimal('pf_deduction', 12, 2)->default(0);
            $table->decimal('welfare_deduction', 12, 2)->default(0);
            $table->decimal('loan_deduction', 12, 2)->default(0);
            $table->decimal('stamp_deduction', 12, 2)->default(0);
            $table->decimal('tax_deduction', 12, 2)->default(0);
            $table->decimal('prev_deduct', 12, 2)->default(0);
            $table->decimal('total_deduction', 12, 2)->default(0);

            $table->decimal('net_payable', 12, 2)->default(0);
            $table->boolean('is_stopped')->default(false);
            $table->timestamps();

            $table->unique(['employee_id', 'salary_month', 'sheet_type']);
        });

        Schema::create('festival_bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('festival_name', 100);
            $table->date('effective_date');
            $table->string('religion', 30)->nullable();
            $table->unsignedInteger('service_days')->default(0);
            $table->decimal('bonus_percentage', 5, 2)->default(50.00);
            $table->string('basis', 20)->default('basic'); // basic, gross
            $table->decimal('bonus_amount', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('festival_bonuses');
        Schema::dropIfExists('salary_sheets');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('gratuity_ledgers');
        Schema::dropIfExists('pf_contributions');
        Schema::dropIfExists('pf_settings');
        Schema::dropIfExists('production_logs');
        Schema::dropIfExists('attendance_bonus_rules');
        Schema::dropIfExists('employee_allowances');
        Schema::dropIfExists('allowance_settings');

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['com_gross_salary', 'com_ot_eligible', 'religion']);
        });
    }
};
