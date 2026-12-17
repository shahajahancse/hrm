<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_grades', function (Blueprint $table) {
            if (! Schema::hasColumn('salary_grades', 'basic_percent')) {
                $table->decimal('basic_percent', 5, 2)->default(0)->after('max_salary');
                $table->decimal('house_rent_percent', 5, 2)->default(50.00)->after('basic_percent');
                $table->decimal('medical_allowance', 10, 2)->default(750.00)->after('house_rent_percent');
                $table->decimal('food_allowance', 10, 2)->default(1250.00)->after('medical_allowance');
                $table->decimal('transport_allowance', 10, 2)->default(450.00)->after('food_allowance');
                $table->decimal('ot_multiplier', 5, 2)->default(2.00)->after('transport_allowance');
                $table->decimal('ot_divisor', 8, 2)->default(208.00)->after('ot_multiplier');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salary_grades', function (Blueprint $table) {
            $cols = ['basic_percent', 'house_rent_percent', 'medical_allowance', 'food_allowance', 'transport_allowance', 'ot_multiplier', 'ot_divisor'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('salary_grades', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
