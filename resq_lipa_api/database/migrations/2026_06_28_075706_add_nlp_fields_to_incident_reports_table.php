<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->string('ai_category')->nullable()->after('category');
            $table->decimal('ai_confidence', 5, 4)->nullable()->after('ai_category');
            $table->boolean('is_flagged_false')->default(false)->after('ai_confidence');
            $table->string('place_name')->nullable()->after('manual_location');
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropColumn(['ai_category', 'ai_confidence', 'is_flagged_false', 'place_name']);
        });
    }
};