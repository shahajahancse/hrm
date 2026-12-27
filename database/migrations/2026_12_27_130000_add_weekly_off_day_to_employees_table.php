<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('weekly_off_day', 10)->nullable()->default('Fri')->after('shift_id');
        });

        DB::table('employees')->whereNull('weekly_off_day')->update(['weekly_off_day' => 'Fri']);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('weekly_off_day');
        });
    }
};
