<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_sheets', function (Blueprint $table) {
            if (! Schema::hasColumn('salary_sheets', 'night_allowance')) {
                $table->decimal('night_allowance', 12, 2)->default(0)->after('piece_rate_amount');
                $table->decimal('tiffin_allowance', 12, 2)->default(0)->after('night_allowance');
                $table->decimal('iftar_allowance', 12, 2)->default(0)->after('tiffin_allowance');
                $table->decimal('holiday_allowance', 12, 2)->default(0)->after('iftar_allowance');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salary_sheets', function (Blueprint $table) {
            foreach (['night_allowance', 'tiffin_allowance', 'iftar_allowance', 'holiday_allowance'] as $col) {
                if (Schema::hasColumn('salary_sheets', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
