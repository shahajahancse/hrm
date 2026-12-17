<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('employees', 'proximity_card_no')) {
            DB::statement("UPDATE employees SET biometric_id = proximity_card_no WHERE (biometric_id IS NULL OR biometric_id = '') AND proximity_card_no IS NOT NULL");

            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('proximity_card_no');
            });
        }

        if (Schema::hasTable('employee_field_configs')) {
            DB::table('employee_field_configs')->where('field_key', 'proximity_card_no')->delete();
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('employees', 'proximity_card_no')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('proximity_card_no')->nullable()->after('skill_id');
            });
        }
    }
};
