<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Gemini now runs in the background (ai:classify-pending, every minute) so
// residents never wait on it. gemini_status tracks each report's place in
// that queue: null = not needed, pending = waiting, done, failed.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('incident_reports', 'gemini_status')) {
                $table->string('gemini_status')->nullable()->index()->after('ml_confidence');
            }

            if (! Schema::hasColumn('incident_reports', 'gemini_attempts')) {
                $table->unsignedTinyInteger('gemini_attempts')->default(0)->after('gemini_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('incident_reports', 'gemini_attempts') ? 'gemini_attempts' : null,
                Schema::hasColumn('incident_reports', 'gemini_status') ? 'gemini_status' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
