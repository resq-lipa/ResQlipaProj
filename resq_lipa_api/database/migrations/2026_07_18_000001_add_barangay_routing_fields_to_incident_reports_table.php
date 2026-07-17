<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('incident_reports', 'barangay')) {
                $table->string('barangay')->nullable()->after('manual_location');
            }

            if (! Schema::hasColumn('incident_reports', 'assigned_barangay')) {
                $table->string('assigned_barangay')->nullable()->after('barangay');
            }

            if (! Schema::hasColumn('incident_reports', 'priority')) {
                $table->enum('priority', ['Low', 'Medium', 'High'])->default('Medium')->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('incident_reports', 'priority') ? 'priority' : null,
                Schema::hasColumn('incident_reports', 'assigned_barangay') ? 'assigned_barangay' : null,
                Schema::hasColumn('incident_reports', 'barangay') ? 'barangay' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
