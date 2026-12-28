<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maternity_records', function (Blueprint $table) {
            $table->date('inform_date')->nullable()->after('employee_id');
            $table->unsignedInteger('pay_day')->default(0)->after('second_installment_date');
            $table->unsignedInteger('total_pay_day')->default(0)->after('pay_day');
            $table->decimal('prev_month_salary', 12, 2)->default(0)->after('total_pay_day');
            $table->decimal('attn_bonus', 12, 2)->default(0)->after('prev_month_salary');
            $table->decimal('festival_bonus', 12, 2)->default(0)->after('attn_bonus');
            $table->string('festival_month', 20)->nullable()->after('festival_bonus');
            $table->decimal('other_benefit', 12, 2)->default(0)->after('festival_month');
            $table->string('benefit_month', 20)->nullable()->after('other_benefit');
            $table->foreignId('leave_application_id')->nullable()->after('benefit_month')->constrained('leave_applications')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maternity_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leave_application_id');
            $table->dropColumn([
                'inform_date',
                'pay_day',
                'total_pay_day',
                'prev_month_salary',
                'attn_bonus',
                'festival_bonus',
                'festival_month',
                'other_benefit',
                'benefit_month',
            ]);
        });
    }
};
