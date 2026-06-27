<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->text('description');

            // Location
            $table->enum('location_mode', ['GPS', 'Manual'])->default('GPS');
            $table->decimal('latitude', 10, 7)->nullable();  // GPS
            $table->decimal('longitude', 10, 7)->nullable(); // GPS
            $table->text('manual_location')->nullable();     // Manual

            // Reporter info (optional / future auth)
            $table->string('reporter_name')->nullable();
            $table->string('reporter_contact')->nullable();

            // Photos stored as JSON array of file paths
            $table->json('photos')->nullable();

            // Status tracking
            $table->enum('status', ['pending', 'reviewing', 'resolved', 'dismissed'])
                  ->default('pending');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_reports');
    }
};
