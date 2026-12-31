<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pf_contributions', function (Blueprint $table) {
            $table->boolean('is_disbursed')->default(false)->after('total_added');
            $table->date('disbursed_at')->nullable()->after('is_disbursed');
        });

        Schema::table('gratuity_ledgers', function (Blueprint $table) {
            $table->boolean('is_disbursed')->default(false)->after('accrued_amount');
            $table->date('disbursed_at')->nullable()->after('is_disbursed');
        });
    }

    public function down(): void
    {
        Schema::table('pf_contributions', function (Blueprint $table) {
            $table->dropColumn(['is_disbursed', 'disbursed_at']);
        });

        Schema::table('gratuity_ledgers', function (Blueprint $table) {
            $table->dropColumn(['is_disbursed', 'disbursed_at']);
        });
    }
};
