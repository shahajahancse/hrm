<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_rosters', function (Blueprint $table) {
            $table->string('roster_name')->nullable()->after('company_id');
            $table->unsignedSmallInteger('duration_days')->nullable()->after('roster_name');
        });
    }

    public function down(): void
    {
        Schema::table('shift_rosters', function (Blueprint $table) {
            $table->dropColumn(['roster_name', 'duration_days']);
        });
    }
};
