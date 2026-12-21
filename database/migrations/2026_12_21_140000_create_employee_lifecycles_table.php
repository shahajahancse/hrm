<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_lifecycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('event_type', ['increment', 'promotion', 'transfer', 'confirmation'])->index();
            $table->date('effective_date')->index();

            // Increment fields
            $table->decimal('previous_gross', 12, 2)->nullable();
            $table->decimal('increment_amount', 12, 2)->nullable();
            $table->decimal('new_gross', 12, 2)->nullable();

            // Promotion / Designation fields
            $table->foreignId('from_designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->foreignId('to_designation_id')->nullable()->constrained('designations')->nullOnDelete();

            // Transfer / Org tracking fields (shared across Promotion & Transfer)
            $table->string('transfer_type', 30)->nullable();
            $table->foreignId('from_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('to_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('from_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('to_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('from_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('to_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('from_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('to_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('from_line_id')->nullable()->constrained('lines')->nullOnDelete();
            $table->foreignId('to_line_id')->nullable()->constrained('lines')->nullOnDelete();

            $table->string('reason')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();
        });

        // Migrate existing records if legacy tables exist
        if (Schema::hasTable('employee_increments')) {
            foreach (DB::table('employee_increments')->get() as $row) {
                DB::table('employee_lifecycles')->insert([
                    'company_id' => $row->company_id,
                    'employee_id' => $row->employee_id,
                    'event_type' => 'increment',
                    'effective_date' => $row->effective_date,
                    'previous_gross' => $row->previous_gross,
                    'increment_amount' => $row->increment_amount,
                    'new_gross' => $row->new_gross,
                    'reason' => $row->reason,
                    'approved_by' => $row->approved_by,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
            Schema::dropIfExists('employee_increments');
        }

        if (Schema::hasTable('employee_promotions')) {
            foreach (DB::table('employee_promotions')->get() as $row) {
                DB::table('employee_lifecycles')->insert([
                    'company_id' => $row->company_id,
                    'employee_id' => $row->employee_id,
                    'event_type' => 'promotion',
                    'effective_date' => $row->effective_date,
                    'from_designation_id' => $row->from_designation_id,
                    'to_designation_id' => $row->to_designation_id,
                    'from_department_id' => $row->from_department_id ?? null,
                    'to_department_id' => $row->to_department_id ?? null,
                    'from_section_id' => $row->from_section_id ?? null,
                    'to_section_id' => $row->to_section_id ?? null,
                    'from_line_id' => $row->from_line_id ?? null,
                    'to_line_id' => $row->to_line_id ?? null,
                    'reason' => $row->remarks,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
            Schema::dropIfExists('employee_promotions');
        }

        if (Schema::hasTable('employee_transfers')) {
            foreach (DB::table('employee_transfers')->get() as $row) {
                DB::table('employee_lifecycles')->insert([
                    'company_id' => $row->company_id,
                    'employee_id' => $row->employee_id,
                    'event_type' => 'transfer',
                    'effective_date' => $row->effective_date,
                    'transfer_type' => $row->transfer_type,
                    'from_unit_id' => $row->from_unit_id,
                    'to_unit_id' => $row->to_unit_id,
                    'from_branch_id' => $row->from_branch_id,
                    'to_branch_id' => $row->to_branch_id,
                    'from_department_id' => $row->from_department_id,
                    'to_department_id' => $row->to_department_id,
                    'reason' => $row->reason,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
            Schema::dropIfExists('employee_transfers');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_lifecycles');
    }
};
