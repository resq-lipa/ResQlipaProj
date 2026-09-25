<?php

use App\Services\BarangayRoutingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The old registration and user forms used their own barangay list
 * ("Barangay 1 (Poblacion)", "Marawoy", "Inosluban", ...), which never
 * matched the official PSA names that reports are routed to. Rewrite every
 * stored barangay to the official spelling. Names that aren't Lipa
 * barangays at all ("Lipa City Proper", "Bukal", "Pagolingin Malaki") are
 * left alone for an admin to correct.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'users' => ['barangay'],
        'incident_reports' => ['barangay', 'assigned_barangay'],
        'device_tokens' => ['barangay'],
        'notifications' => ['barangay'],
    ];

    public function up(): void
    {
        $routing = app(BarangayRoutingService::class);
        $official = DB::table('barangays')->pluck('name')->all();

        if (! $official) {
            return; // BarangaySeeder hasn't run; nothing to map against.
        }

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $values = DB::table($table)->whereNotNull($column)->distinct()->pluck($column);

                foreach ($values as $value) {
                    $canonical = $routing->canonicalBarangayName($value);
                    if ($canonical !== $value && in_array($canonical, $official, true)) {
                        DB::table($table)->where($column, $value)->update([$column => $canonical]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // The old spellings were wrong; nothing to restore.
    }
};
