<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('report_id')
                ->constrained('incident_reports')
                ->onDelete('cascade');

            $table->string('barangay');
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->default(false);

            $table->timestamps();

            // Speeds up the two queries the API actually runs:
            // "give me this barangay's unread notifications" and
            // "give me this barangay's notifications, newest first".
            $table->index(['barangay', 'is_read']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};