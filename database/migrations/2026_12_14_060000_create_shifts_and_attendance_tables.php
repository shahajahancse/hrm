<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 30)->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('grace_minutes')->default(15);
            $table->unsignedInteger('half_day_minutes')->default(240);
            $table->boolean('is_night_shift')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shift_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->date('roster_date');
            $table->boolean('is_off_day')->default(false);
            $table->timestamps();

            $table->unique(['employee_id', 'roster_date']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title');
            $table->date('holiday_date');
            $table->string('type', 30)->default('general'); // general, government, work_off
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('serial_number', 100)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->unsignedInteger('port')->default(4370);
            $table->string('protocol', 30)->default('zkteco_adms'); // zkteco_adms, zkteco_tcp, file_import
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::create('raw_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('biometric_id', 60);
            $table->dateTime('punched_at');
            $table->string('source', 30)->default('device'); // zkteco_adms, zkteco_tcp, file_upload, remote_gps, manual
            $table->string('device_sn', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_processed')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'biometric_id', 'punched_at']);
        });

        Schema::create('daily_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->date('attendance_date');
            $table->dateTime('in_time')->nullable();
            $table->dateTime('out_time')->nullable();
            $table->string('status', 20)->default('absent'); // present, late, half_day, absent, leave, holiday, weekend
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_out_minutes')->default(0);
            $table->unsignedInteger('ot_minutes')->default(0);
            $table->unsignedInteger('eot_minutes')->default(0);
            $table->boolean('is_manual')->default(false);
            $table->text('remarks')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_attendances');
        Schema::dropIfExists('raw_attendance_logs');
        Schema::dropIfExists('biometric_devices');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('shift_rosters');
        Schema::dropIfExists('shifts');
    }
};
