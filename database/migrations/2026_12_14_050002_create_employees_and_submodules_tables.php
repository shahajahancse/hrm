<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Core Identity
            $table->string('employee_code', 50);
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('nid_no', 50)->nullable();
            $table->text('present_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->string('photo')->nullable();

            // Streamlined Org Hierarchy
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('lines')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->foreignId('salary_grade_id')->nullable()->constrained('salary_grades')->nullOnDelete();

            // Domain-Specific Fields (shown/validated via employee_field_configs)
            $table->foreignId('operation_id')->nullable()->constrained('operations')->nullOnDelete();
            $table->foreignId('work_process_id')->nullable()->constrained('work_processes')->nullOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->string('proximity_card_no', 50)->nullable();
            $table->string('biometric_id', 50)->nullable();
            $table->string('desk_no', 30)->nullable();
            $table->string('tin_no', 50)->nullable();

            // Employment & Dates
            $table->date('join_date');
            $table->date('probation_end_date')->nullable();
            $table->date('confirmation_date')->nullable();
            $table->string('employment_type', 30)->default('permanent'); // permanent, contractual, probation, daily
            $table->string('status', 30)->default('active'); // active, inactive, resigned, terminated, left

            // Payroll & Benefits Flags
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2)->default(0);
            $table->boolean('ot_eligible')->default(false);
            $table->boolean('eot_eligible')->default(false);
            $table->boolean('piece_rate_eligible')->default(false);
            $table->boolean('maternity_eligible')->default(false);
            $table->boolean('is_pf_member')->default(false);
            $table->decimal('welfare_fund_deduction', 10, 2)->default(0);
            $table->boolean('ta_applicable')->default(false);

            $table->timestamps();

            $table->unique(['company_id', 'employee_code']);
        });

        Schema::create('employee_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('degree', 120);
            $table->string('institution');
            $table->string('passing_year', 10)->nullable();
            $table->string('result', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('employee_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('company_name');
            $table->string('designation', 120);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->text('responsibilities')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->date('completion_date')->nullable();
            $table->string('duration', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('employee_nominees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('name');
            $table->string('relation', 60);
            $table->string('phone', 30)->nullable();
            $table->string('nid_no', 50)->nullable();
            $table->decimal('share_percentage', 5, 2)->default(100);
            $table->timestamps();
        });

        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('document_type', 60)->nullable();
            $table->string('file_path');
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });

        Schema::create('employee_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('bank_name');
            $table->string('branch_name')->nullable();
            $table->string('account_name');
            $table->string('account_number', 60);
            $table->string('routing_number', 30)->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_bank_accounts');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_nominees');
        Schema::dropIfExists('employee_trainings');
        Schema::dropIfExists('employee_experiences');
        Schema::dropIfExists('employee_educations');
        Schema::dropIfExists('employees');
    }
};
