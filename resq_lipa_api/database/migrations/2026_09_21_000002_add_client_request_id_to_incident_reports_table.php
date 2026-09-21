<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The mobile app sends one random ID per report form. If a slow connection
// makes it resend, the unique index lets the API return the report it
// already saved instead of creating a duplicate.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('incident_reports', 'client_request_id')) {
                $table->string('client_request_id', 64)->nullable()->after('user_id');
                $table->unique(['user_id', 'client_request_id']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('incident_reports', 'client_request_id')) {
                $table->dropUnique(['user_id', 'client_request_id']);
                $table->dropColumn('client_request_id');
            }
        });
    }
};
