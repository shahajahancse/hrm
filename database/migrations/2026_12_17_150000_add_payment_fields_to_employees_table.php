<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'payment_type')) {
                $table->string('payment_type', 20)->default('cash')->after('tin_no');
                $table->string('bank_name', 100)->nullable()->after('payment_type');
                $table->string('bank_account_no', 60)->nullable()->after('bank_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            foreach (['payment_type', 'bank_name', 'bank_account_no'] as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
