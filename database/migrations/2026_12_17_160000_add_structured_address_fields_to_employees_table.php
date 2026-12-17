<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'present_division')) {
                $table->string('present_division', 60)->nullable()->after('present_address');
                $table->string('present_district', 60)->nullable()->after('present_division');
                $table->string('present_thana', 80)->nullable()->after('present_district');
                $table->string('present_post_office', 80)->nullable()->after('present_thana');
                $table->string('present_village', 150)->nullable()->after('present_post_office');

                $table->string('permanent_division', 60)->nullable()->after('permanent_address');
                $table->string('permanent_district', 60)->nullable()->after('permanent_division');
                $table->string('permanent_thana', 80)->nullable()->after('permanent_district');
                $table->string('permanent_post_office', 80)->nullable()->after('permanent_thana');
                $table->string('permanent_village', 150)->nullable()->after('permanent_post_office');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = [
                'present_division', 'present_district', 'present_thana', 'present_post_office', 'present_village',
                'permanent_division', 'permanent_district', 'permanent_thana', 'permanent_post_office', 'permanent_village',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
