<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // e.g. General Schedule, Ramadan Schedule, Night Schedule
            $table->time('in_start')->nullable();
            $table->time('in_time');
            $table->time('late_start')->nullable();
            $table->time('in_end')->nullable();
            $table->time('out_start')->nullable();
            $table->time('out_time');
            $table->time('out_end')->nullable();
            $table->time('ot_start')->nullable();
            $table->unsignedSmallInteger('ot_minute')->default(0);
            $table->time('one_hour_ot_time')->nullable();
            $table->time('two_hour_ot_time')->nullable();
            $table->time('lunch_start')->nullable();
            $table->unsignedSmallInteger('lunch_minute')->default(60);
            $table->time('tiffin_break')->nullable();
            $table->unsignedSmallInteger('tiffin_minute')->default(0);
            $table->time('tiffin_break_2')->nullable();
            $table->unsignedSmallInteger('tiffin_minute_2')->default(0);
            $table->unsignedSmallInteger('random_minute')->default(0);
            $table->json('off_days')->nullable(); // e.g. ["Fri"]
            $table->unsignedSmallInteger('grace_minutes')->default(15);
            $table->unsignedSmallInteger('half_day_minutes')->default(120);
            $table->boolean('is_night_shift')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->foreignId('shift_schedule_id')->nullable()->after('branch_id')->constrained('shift_schedules')->nullOnDelete();
            $table->time('ot_start')->nullable()->after('out_end');
            $table->unsignedSmallInteger('ot_minute')->default(0)->after('ot_start');
            $table->time('one_hour_ot_time')->nullable()->after('ot_minute');
            $table->time('two_hour_ot_time')->nullable()->after('one_hour_ot_time');
            $table->time('tiffin_break')->nullable()->after('lunch_minute');
            $table->unsignedSmallInteger('tiffin_minute')->default(0)->after('tiffin_break');
            $table->time('tiffin_break_2')->nullable()->after('tiffin_minute');
            $table->unsignedSmallInteger('tiffin_minute_2')->default(0)->after('tiffin_break_2');
            $table->unsignedSmallInteger('random_minute')->default(0)->after('tiffin_minute_2');
            $table->json('off_days')->nullable()->after('random_minute');
        });

        // Backfill existing shifts into shift_schedules so Shift Management immediately links to Schedules
        $existingShifts = DB::table('shifts')->get();
        $now = now();
        foreach ($existingShifts as $shift) {
            $scheduleId = DB::table('shift_schedules')->insertGetId([
                'company_id' => $shift->company_id,
                'unit_id' => $shift->unit_id,
                'branch_id' => $shift->branch_id,
                'name' => $shift->name . ' Schedule',
                'in_start' => $shift->in_start,
                'in_time' => $shift->start_time ?? '09:00:00',
                'late_start' => $shift->late_start,
                'in_end' => $shift->in_end,
                'out_start' => $shift->out_start,
                'out_time' => $shift->end_time ?? '18:00:00',
                'out_end' => $shift->out_end,
                'lunch_start' => $shift->lunch_time,
                'lunch_minute' => $shift->lunch_minute ?? 60,
                'grace_minutes' => $shift->grace_minutes ?? 15,
                'half_day_minutes' => $shift->half_day_minutes ?? 120,
                'is_night_shift' => (bool) $shift->is_night_shift,
                'is_active' => (bool) $shift->is_active,
                'off_days' => json_encode(['Fri']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('shifts')->where('id', $shift->id)->update([
                'shift_schedule_id' => $scheduleId,
                'off_days' => json_encode(['Fri']),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shift_schedule_id');
            $table->dropColumn([
                'ot_start', 'ot_minute', 'one_hour_ot_time', 'two_hour_ot_time',
                'tiffin_break', 'tiffin_minute', 'tiffin_break_2', 'tiffin_minute_2',
                'random_minute', 'off_days',
            ]);
        });
        Schema::dropIfExists('shift_schedules');
    }
};
