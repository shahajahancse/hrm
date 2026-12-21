<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_promotions', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_promotions', 'from_department_id')) {
                $table->foreignId('from_department_id')->nullable()->after('to_designation_id')->constrained('departments')->nullOnDelete();
                $table->foreignId('to_department_id')->nullable()->after('from_department_id')->constrained('departments')->nullOnDelete();
                $table->foreignId('from_section_id')->nullable()->after('to_department_id')->constrained('sections')->nullOnDelete();
                $table->foreignId('to_section_id')->nullable()->after('from_section_id')->constrained('sections')->nullOnDelete();
                $table->foreignId('from_line_id')->nullable()->after('to_section_id')->constrained('lines')->nullOnDelete();
                $table->foreignId('to_line_id')->nullable()->after('from_line_id')->constrained('lines')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('employee_promotions', function (Blueprint $table) {
            foreach (['from_department_id', 'to_department_id', 'from_section_id', 'to_section_id', 'from_line_id', 'to_line_id'] as $col) {
                if (Schema::hasColumn('employee_promotions', $col)) {
                    $table->dropConstrainedForeignId($col);
                }
            }
        });
    }
};
