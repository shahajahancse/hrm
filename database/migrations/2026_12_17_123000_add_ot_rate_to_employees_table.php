<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'ot_rate')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->decimal('ot_rate', 10, 2)->default(0)->after('com_gross_salary');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'ot_rate')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('ot_rate');
            });
        }
    }
};
