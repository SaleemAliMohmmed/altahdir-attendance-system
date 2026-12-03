<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create work_schedules table
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('type')->default('single')->index(); // 'single', 'split', 'flexible'
            $table->decimal('total_working_hours', 4, 2)->default(8.00);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // 2. Create shift_periods table
        Schema::create('shift_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained('work_schedules')->cascadeOnDelete();
            $table->string('name'); // e.g. "الفترة الأولى (صباحية)", "الفترة الثانية (مسائية)"
            $table->unsignedInteger('period_order')->default(1);
            $table->time('start_time');
            $table->time('end_time');
            $table->time('check_in_start_time');
            $table->time('check_in_end_time');
            $table->time('check_out_start_time');
            $table->time('check_out_end_time');
            $table->unsignedInteger('grace_period_minutes')->default(15);
            $table->decimal('working_hours', 4, 2)->default(4.00);
            $table->boolean('is_attendance_open')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // 3. Add work_schedule_id to employees table
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('work_schedule_id')->nullable()->after('user_id')->constrained('work_schedules')->nullOnDelete();
        });

        // 4. Add work_schedule_id and shift_period_id to attendances table
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('work_schedule_id')->nullable()->after('employee_id')->constrained('work_schedules')->nullOnDelete();
            $table->foreignId('shift_period_id')->nullable()->after('work_schedule_id')->constrained('shift_periods')->nullOnDelete();
        });

        // 5. Migrate existing shifts data into work_schedules & shift_periods safely
        if (Schema::hasTable('shifts')) {
            $shifts = DB::table('shifts')->get();
            foreach ($shifts as $shift) {
                $now = now();
                $scheduleId = DB::table('work_schedules')->insertGetId([
                    'name' => $shift->name,
                    'code' => $shift->code ?? ('SCH_' . $shift->id),
                    'type' => 'single',
                    'total_working_hours' => $shift->working_hours ?? 8.00,
                    'is_active' => $shift->is_active ?? 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $periodId = DB::table('shift_periods')->insertGetId([
                    'work_schedule_id' => $scheduleId,
                    'name' => 'الفترة الأساسية',
                    'period_order' => 1,
                    'start_time' => $shift->start_time,
                    'end_time' => $shift->end_time,
                    'check_in_start_time' => $shift->check_in_start_time,
                    'check_in_end_time' => $shift->check_in_end_time,
                    'check_out_start_time' => $shift->check_out_start_time,
                    'check_out_end_time' => $shift->check_out_end_time,
                    'grace_period_minutes' => $shift->grace_period_minutes ?? 15,
                    'working_hours' => $shift->working_hours ?? 8.00,
                    'is_attendance_open' => $shift->is_attendance_open ?? 1,
                    'is_active' => $shift->is_active ?? 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Update linked employees
                DB::table('employees')->where('shift_id', $shift->id)->update([
                    'work_schedule_id' => $scheduleId,
                ]);

                // Update linked attendances
                DB::table('attendances')->where('shift_id', $shift->id)->update([
                    'work_schedule_id' => $scheduleId,
                    'shift_period_id' => $periodId,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['shift_period_id']);
            $table->dropForeign(['work_schedule_id']);
            $table->dropColumn(['shift_period_id', 'work_schedule_id']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['work_schedule_id']);
            $table->dropColumn(['work_schedule_id']);
        });

        Schema::dropIfExists('shift_periods');
        Schema::dropIfExists('work_schedules');
    }
};
