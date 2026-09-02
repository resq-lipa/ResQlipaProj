<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_report_id')
                ->constrained('incident_reports')
                ->cascadeOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['incident_report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_status_logs');
    }
};
