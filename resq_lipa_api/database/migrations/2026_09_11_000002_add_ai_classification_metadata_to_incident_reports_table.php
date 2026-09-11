<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('incident_reports', 'ai_source')) {
                $table->string('ai_source')->nullable()->after('ai_confidence');
            }

            if (! Schema::hasColumn('incident_reports', 'ai_reason')) {
                $table->text('ai_reason')->nullable()->after('ai_source');
            }

            if (! Schema::hasColumn('incident_reports', 'ml_category')) {
                $table->string('ml_category')->nullable()->after('ai_reason');
            }

            if (! Schema::hasColumn('incident_reports', 'ml_confidence')) {
                $table->decimal('ml_confidence', 5, 4)->nullable()->after('ml_category');
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('incident_reports', 'ml_confidence') ? 'ml_confidence' : null,
                Schema::hasColumn('incident_reports', 'ml_category') ? 'ml_category' : null,
                Schema::hasColumn('incident_reports', 'ai_reason') ? 'ai_reason' : null,
                Schema::hasColumn('incident_reports', 'ai_source') ? 'ai_source' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
