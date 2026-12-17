<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('employees', 'eot_eligible')) {
            DB::statement('UPDATE employees SET ot_eligible = 1 WHERE eot_eligible = 1 AND ot_eligible = 0');

            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('eot_eligible');
            });
        }

        if (Schema::hasTable('employee_field_configs')) {
            DB::table('employee_field_configs')->where('field_key', 'eot_eligible')->delete();
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('employees', 'eot_eligible')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->boolean('eot_eligible')->default(false)->after('ot_eligible');
            });
        }
    }
};
