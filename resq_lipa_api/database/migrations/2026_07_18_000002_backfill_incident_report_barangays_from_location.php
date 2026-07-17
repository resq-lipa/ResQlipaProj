<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('incident_reports')
            || ! Schema::hasTable('barangays')
            || ! Schema::hasColumn('incident_reports', 'manual_location')
            || ! Schema::hasColumn('incident_reports', 'barangay')
            || ! Schema::hasColumn('incident_reports', 'assigned_barangay')
        ) {
            return;
        }

        $barangays = DB::table('barangays')
            ->orderByRaw('LENGTH(name) DESC')
            ->pluck('name');

        DB::table('incident_reports')
            ->whereNotNull('manual_location')
            ->orderBy('id')
            ->chunkById(100, function ($reports) use ($barangays) {
                foreach ($reports as $report) {
                    $matchedBarangay = $this->matchBarangay($report->manual_location, $barangays);

                    if ($matchedBarangay === null) {
                        continue;
                    }

                    DB::table('incident_reports')
                        ->where('id', $report->id)
                        ->update([
                            'barangay' => $matchedBarangay,
                            'assigned_barangay' => $matchedBarangay,
                        ]);
                }
            });
    }

    public function down(): void
    {
        //
    }

    private function matchBarangay(?string $location, $barangays): ?string
    {
        $locationKey = $this->normalizeBarangayName($location);
        if ($locationKey === '') {
            return null;
        }

        foreach ($barangays as $barangay) {
            $barangayKey = $this->normalizeBarangayName($barangay);
            if ($barangayKey !== '' && str_contains($locationKey, $barangayKey)) {
                return $barangay;
            }
        }

        return null;
    }

    private function normalizeBarangayName(?string $barangay): string
    {
        $normalized = strtolower(trim((string) $barangay));
        $normalized = preg_replace('/\b(barangay|brgy|bgy)\b\.?/i', '', $normalized);
        $normalized = preg_replace('/[^a-z0-9]+/', '', $normalized);

        return $normalized ?? '';
    }
};
