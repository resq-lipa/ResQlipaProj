<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_training_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_report_id')
                ->nullable()
                ->constrained('incident_reports')
                ->nullOnDelete();
            $table->text('report_text');
            $table->string('ml_category')->nullable();
            $table->decimal('ml_confidence', 5, 4)->nullable();
            $table->string('ai_category');
            $table->decimal('ai_confidence', 5, 4)->nullable();
            $table->text('ai_reason')->nullable();
            $table->string('status')->default('pending_review');
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('exported_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'ai_category']);
            $table->index('incident_report_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_training_samples');
    }
};
