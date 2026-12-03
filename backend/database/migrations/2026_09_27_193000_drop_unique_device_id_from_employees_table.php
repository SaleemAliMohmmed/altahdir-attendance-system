<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop the old unique constraint on device_id so a device can be
     * reassigned without "Duplicate entry" errors.
     *
     * Fresh installs already create device_id as a plain index, so only drop
     * the unique index when it actually exists. (A try/catch inside the
     * Schema::table closure cannot catch this: the SQL runs after the closure.)
     */
    public function up(): void
    {
        if (Schema::hasIndex('employees', 'employees_device_id_unique')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropUnique('employees_device_id_unique');
            });
        }
    }

    /**
     * Intentionally a no-op: restoring the unique constraint would fail as soon
     * as two employees share a device, which is the case this migration fixes.
     */
    public function down(): void
    {
    }
};
