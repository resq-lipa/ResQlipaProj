<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Whether the local NLP model itself answered (ok) or could not run
// (failed / timeout / invalid_output). Kept separate from ai_source, which
// the keyword and Gemini fallbacks overwrite.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->string('ml_status', 20)->nullable()->after('ml_confidence');
        });

        // The model never answers "Other", so "Other" with 0 confidence means it failed.
        DB::table('incident_reports')
            ->where('ml_category', 'Other')
            ->where('ml_confidence', 0)
            ->update(['ml_status' => 'failed', 'ml_category' => null, 'ml_confidence' => null]);

        DB::table('incident_reports')
            ->whereNull('ml_status')
            ->whereNotNull('ml_category')
            ->where('ml_confidence', '>', 0)
            ->update(['ml_status' => 'ok']);
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropColumn('ml_status');
        });
    }
};
