<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('employees', ['company_id', 'status', 'employee_code'], 'idx_emp_comp_status_code');
        $this->addIndexIfMissing('employees', ['company_id', 'first_name', 'last_name'], 'idx_emp_comp_name');
        $this->addIndexIfMissing('users', ['company_id', 'is_active', 'name'], 'idx_usr_comp_active_name');
        $this->addIndexIfMissing('daily_attendances', ['company_id', 'attendance_date', 'status'], 'idx_att_comp_date_status');
        $this->addIndexIfMissing('salary_sheets', ['payroll_run_id', 'employee_id'], 'idx_sal_run_emp');
        $this->addIndexIfMissing('activity_logs', ['company_id', 'created_at'], 'idx_act_comp_created');
        $this->addIndexIfMissing('login_histories', ['company_id', 'logged_in_at'], 'idx_log_comp_time');
    }

    public function down(): void
    {
        // Non-destructive
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->index($columns, $indexName);
        });
    }
};
