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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->string('employee_code')->unique()->index();
            $table->string('national_id')->nullable()->unique();
            $table->string('nationality')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('iqama_expiry_date')->nullable();
            $table->string('phone')->nullable();
            $table->string('job_title');
            $table->string('department')->nullable()->index();
            $table->string('salary_type')->default('monthly')->index();
            $table->decimal('base_salary', 12, 2);
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('work_hours_per_day', 4, 2)->default(8.00);
            $table->date('date_of_joining');
            $table->string('status')->default('active')->index();
            $table->string('device_id')->nullable()->index();
            $table->string('device_model')->nullable();
            $table->string('device_name')->nullable();
            $table->boolean('is_device_locked')->default(true);
            $table->string('pin_code')->nullable();
            $table->text('biometric_public_key')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
