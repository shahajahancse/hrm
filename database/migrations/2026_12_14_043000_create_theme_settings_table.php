<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('app_title', 100)->default('Unified HRM');
            $table->string('primary_color', 20)->default('#0177bc'); // Smart HRM signature blue
            $table->string('sidebar_bg', 20)->default('#1a2226');
            $table->string('sidebar_text', 20)->default('#b8c7ce');
            $table->string('topbar_bg', 20)->default('#ffffff');
            $table->string('layout_mode', 20)->default('expanded'); // expanded, compact
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_settings');
    }
};
