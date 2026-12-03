<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->time('check_in_start_time');
            $table->time('check_in_end_time');
            $table->time('check_out_start_time');
            $table->time('check_out_end_time');
            $table->unsignedInteger('grace_period_minutes')->default(15);
            $table->boolean('is_attendance_open')->default(true);
            $table->decimal('working_hours', 4, 2)->default(8.00);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
