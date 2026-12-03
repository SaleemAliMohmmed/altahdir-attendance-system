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
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('payroll_period_start');
            $table->date('payroll_period_end');
            $table->decimal('base_salary', 12, 2);
            $table->unsignedSmallInteger('total_working_days')->default(0);
            $table->unsignedSmallInteger('actual_attended_days')->default(0);
            $table->unsignedSmallInteger('absent_days')->default(0);
            $table->unsignedSmallInteger('late_days')->default(0);
            $table->unsignedInteger('total_late_minutes')->default(0);
            $table->decimal('total_working_hours', 6, 2)->default(0.00);
            $table->decimal('total_deductions', 12, 2)->default(0.00);
            $table->decimal('total_bonuses', 12, 2)->default(0.00);
            $table->decimal('net_salary', 12, 2);
            $table->string('status')->default('draft')->index(); // draft, approved, paid
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'payroll_period_start', 'payroll_period_end'], 'emp_payroll_period_unique');
            $table->index(['status', 'payroll_period_start']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
