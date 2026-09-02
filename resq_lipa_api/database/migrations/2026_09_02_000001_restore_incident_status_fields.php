<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('incident_reports', 'status')) {
                $table->enum('status', ['pending', 'reviewing', 'resolved', 'dismissed'])
                    ->default('pending')
                    ->after('photos');
            }

            if (! Schema::hasColumn('incident_reports', 'status_updated_at')) {
                $table->timestamp('status_updated_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('incident_reports', 'status_updated_by')) {
                $table->foreignId('status_updated_by')
                    ->nullable()
                    ->after('status_updated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('incident_reports', 'resolution_note')) {
                $table->text('resolution_note')->nullable()->after('status_updated_by');
            }

            if (! Schema::hasColumn('incident_reports', 'dismissal_reason')) {
                $table->text('dismissal_reason')->nullable()->after('resolution_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('incident_reports', 'status_updated_by')) {
                $table->dropConstrainedForeignId('status_updated_by');
            }

            $columns = array_values(array_filter([
                Schema::hasColumn('incident_reports', 'dismissal_reason') ? 'dismissal_reason' : null,
                Schema::hasColumn('incident_reports', 'resolution_note') ? 'resolution_note' : null,
                Schema::hasColumn('incident_reports', 'status_updated_at') ? 'status_updated_at' : null,
                Schema::hasColumn('incident_reports', 'status') ? 'status' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
