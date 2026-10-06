<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class BarangayRoutingService
{
    /**
     * Other spellings people (and the old form lists) use, keyed by the
     * normalized form (see normalizeBarangayName) => official PSA name.
     */
    public const ALIASES = [
        'marawoy' => 'Marauoy',
        'inosluban' => 'Inosloban',
        'sansebastian' => 'San Sebastian (Balagbag)',
        'balagbag' => 'San Sebastian (Balagbag)',
        '12poblacion' => 'Barangay 12 (Pob.)',
        'poblacion12' => 'Barangay 12 (Pob.)',
        '1poblacion' => 'Poblacion Barangay 1',
        '2poblacion' => 'Poblacion Barangay 2',
        '3poblacion' => 'Poblacion Barangay 3',
        '4poblacion' => 'Poblacion Barangay 4',
        '5poblacion' => 'Poblacion Barangay 5',
        '6poblacion' => 'Poblacion Barangay 6',
        '7poblacion' => 'Poblacion Barangay 7',
        '8poblacion' => 'Poblacion Barangay 8',
        '9poblacion' => 'Poblacion Barangay 9',
        '9apoblacion' => 'Poblacion Barangay 9-A',
        '10poblacion' => 'Poblacion Barangay 10',
        '11poblacion' => 'Poblacion Barangay 11',
    ];

    /** The 72 official names in natural order, for dropdowns. */
    public static function namesForSelect(): array
    {
        $names = Barangay::pluck('name')->all();
        natcasesort($names);

        return array_values($names);
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    protected function barangayNames()
    {
        return collect(Cache::remember('barangays:names:v2', now()->addDay(), function () {
            return Barangay::orderByDesc(DB::raw('LENGTH(name)'))->pluck('name')->all();
        }));
    }

    /** @return \Illuminate\Support\Collection<int, Barangay> */
    protected function allBarangays()
    {
        // Cache for a day — this table changes rarely.
        $fromTable = collect(Cache::remember('barangays:coordinates:v2', now()->addDay(), function () {
            return Barangay::whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get(['name', 'latitude', 'longitude'])
                ->map(fn (Barangay $barangay) => [
                    'name' => $barangay->name,
                    'latitude' => (float) $barangay->latitude,
                    'longitude' => (float) $barangay->longitude,
                ])
                ->all();
        }));

        // The table's coordinates were never reliable; the boundary file's
        // centers are used whenever the table has none.
        return $fromTable->isNotEmpty() ? $fromTable : collect(app(BarangayBoundaryService::class)->centers());
    }

    public function resolveReportBarangay(?string $submittedBarangay, ?string $manualLocation, ?float $lat, ?float $lng): ?string
    {
        // Where the pin actually is wins over any address text.
        if ($lat !== null && $lng !== null) {
            $fromPin = app(BarangayBoundaryService::class)->barangayAt($lat, $lng);
            if ($fromPin) {
                return $this->canonicalBarangayName($fromPin);
            }
        }

        $fromLocation = $this->extractBarangayFromText($manualLocation);
        if ($fromLocation) {
            return $fromLocation;
        }

        $submitted = $this->canonicalBarangayName($submittedBarangay);
        if ($submitted) {
            return $submitted;
        }

        if ($lat !== null && $lng !== null) {
            return $this->nearestBarangayName($lat, $lng);
        }

        return null;
    }

    public function extractBarangayFromText(?string $location): ?string
    {
        $locationKey = $this->normalizeBarangayName($location);
        if ($locationKey === '') {
            return null;
        }

        foreach ($this->barangayNames() as $barangay) {
            $barangayName = $this->barangayNameValue($barangay);
            $barangayKey = $this->normalizeBarangayName($barangayName);
            if ($barangayKey !== '' && str_contains($locationKey, $barangayKey)) {
                return $barangayName;
            }
        }

        foreach (self::ALIASES as $alias => $name) {
            if (strlen($alias) > 4 && str_contains($locationKey, $alias)) {
                return $name;
            }
        }

        return null;
    }

    public function canonicalBarangayName(?string $barangay): ?string
    {
        $barangayKey = $this->normalizeBarangayName($barangay);
        if ($barangayKey === '') {
            return null;
        }

        if (isset(self::ALIASES[$barangayKey])) {
            return self::ALIASES[$barangayKey];
        }

        foreach ($this->barangayNames() as $knownBarangay) {
            $knownBarangayName = $this->barangayNameValue($knownBarangay);
            if ($this->normalizeBarangayName($knownBarangayName) === $barangayKey) {
                return $knownBarangayName;
            }
        }

        return trim((string) $barangay);
    }

    public function nearestBarangayName(float $lat, float $lng): ?string
    {
        $best = null;
        $bestDist = null;

        foreach ($this->allBarangays() as $b) {
            $dist = $this->haversine($lat, $lng, $b['latitude'], $b['longitude']);
            if ($bestDist === null || $dist < $bestDist) {
                $bestDist = $dist;
                $best = $b['name'];
            }
        }

        return $best;
    }

    public function resolveAssignedBarangay(?string $reportBarangay, ?float $lat, ?float $lng): ?string
    {
        if ($reportBarangay && $this->hasActiveOfficial($reportBarangay)) {
            return $reportBarangay;
        }

        if ($lat === null || $lng === null) {
            return $reportBarangay;
        }

        $ordered = $this->allBarangays()
            ->map(fn ($b) => [
                'name' => $b['name'],
                'dist' => $this->haversine($lat, $lng, $b['latitude'], $b['longitude']),
            ])
            ->sortBy('dist');

        foreach ($ordered as $b) {
            if ($this->hasActiveOfficial($b['name'])) {
                return $b['name'];
            }
        }

        return $reportBarangay;
    }

    /** Answers kept for this instance, since re-routing many reports asks about the same barangays. */
    private array $hasOfficial = [];

    protected function hasActiveOfficial(string $barangay): bool
    {
        $key = mb_strtolower(trim($this->canonicalBarangayName($barangay) ?? $barangay));

        return $this->hasOfficial[$key] ??= User::where('role', 'official')
            ->where('account_status', 'active')
            ->whereRaw('LOWER(TRIM(barangay)) = ?', [$key])
            ->exists();
    }

    protected function normalizeBarangayName(?string $barangay): string
    {
        $normalized = str_replace(['ñ', 'Ñ'], 'n', strtolower(trim((string) $barangay)));
        $normalized = preg_replace('/\b(barangay|brgy|bgy)\b\.?/i', '', $normalized);
        $normalized = preg_replace('/[^a-z0-9]+/', '', $normalized);

        return $normalized ?? '';
    }

    protected function barangayNameValue($barangay): string
    {
        if ($barangay instanceof Barangay) {
            return (string) $barangay->name;
        }

        if (is_object($barangay) && isset($barangay->name)) {
            return (string) $barangay->name;
        }

        if (is_array($barangay) && isset($barangay['name'])) {
            return (string) $barangay['name'];
        }

        if (is_array($barangay)) {
            $first = reset($barangay);
            return $this->barangayNameValue($first);
        }

        return (string) $barangay;
    }

    protected function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
