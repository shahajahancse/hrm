<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->unsignedInteger('total_installments')->nullable()->after('monthly_installment');
            $table->string('deduct_from_month', 7)->nullable()->after('disbursement_date');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['total_installments', 'deduct_from_month']);
        });
    }
};
