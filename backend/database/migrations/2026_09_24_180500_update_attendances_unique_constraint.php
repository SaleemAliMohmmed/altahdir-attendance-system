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
        Schema::table('attendances', function (Blueprint $table) {
            // Drop old unique constraint allowing only one attendance per day
            $table->dropUnique(['employee_id', 'date']);
            // Add new unique constraint allowing one attendance per day per shift period
            $table->unique(['employee_id', 'date', 'shift_period_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['employee_id', 'date', 'shift_period_id']);
            $table->unique(['employee_id', 'date']);
        });
    }
};
