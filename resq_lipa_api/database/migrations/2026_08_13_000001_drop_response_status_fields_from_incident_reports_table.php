<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('incident_reports', 'priority')) {
                $table->dropColumn('priority');
            }

            if (Schema::hasColumn('incident_reports', 'status')) {
                $table->dropColumn('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('incident_reports', 'status')) {
                $table->enum('status', ['pending', 'reviewing', 'resolved', 'dismissed'])
                    ->default('pending')
                    ->after('photos');
            }

            if (! Schema::hasColumn('incident_reports', 'priority')) {
                $table->enum('priority', ['Low', 'Medium', 'High'])
                    ->default('Medium')
                    ->after('status');
            }
        });
    }
};
