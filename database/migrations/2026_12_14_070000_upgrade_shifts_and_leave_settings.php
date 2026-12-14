<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('company_id')->constrained('units')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->after('unit_id')->constrained('branches')->nullOnDelete();
            $table->time('in_start')->nullable()->after('code');
            $table->time('late_start')->nullable()->after('start_time');
            $table->time('in_end')->nullable()->after('late_start');
            $table->time('lunch_time')->nullable()->after('in_end');
            $table->unsignedInteger('lunch_minute')->default(60)->after('lunch_time');
            $table->time('out_start')->nullable()->after('lunch_minute');
            $table->time('out_end')->nullable()->after('end_time');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('shift_id')->nullable()->after('salary_grade_id')->constrained('shifts')->nullOnDelete();
        });

        Schema::create('leave_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->unsignedInteger('late_days_threshold')->default(3); // e.g. 3 Lates = 1 Day Deduct
            $table->decimal('deduct_days', 4, 2)->default(1.00);
            $table->string('deduct_from', 20)->default('leave'); // leave, salary
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_settings');

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shift_id');
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['in_start', 'late_start', 'in_end', 'lunch_time', 'lunch_minute', 'out_start', 'out_end']);
        });
    }
};
