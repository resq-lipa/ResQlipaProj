<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Lipa City barangay polygons from public/geo/lipa-barangays.geojson
 * (PSA/PSGC boundaries, see the commit that added the file).
 *
 * Answers "which barangay is this point in?" so reports are routed by where
 * the pin actually is, not by whatever the phone's address lookup returned.
 */
class BarangayBoundaryService
{
    /** @var array<int, array{name: string, rings: array<int, array<int, array{0: float, 1: float}>>, center: array{0: float, 1: float}}>|null */
    private ?array $shapes = null;

    public function barangayAt(float $lat, float $lng): ?string
    {
        foreach ($this->shapes() as $shape) {
            foreach ($shape['rings'] as $ring) {
                if ($this->inRing($lng, $lat, $ring)) {
                    return $shape['name'];
                }
            }
        }

        return null;
    }

    /**
     * A center point per barangay (middle of its bounding box), used when a
     * report must go to the nearest barangay that has an active official.
     *
     * @return array<int, array{name: string, latitude: float, longitude: float}>
     */
    public function centers(): array
    {
        return array_map(fn ($shape) => [
            'name' => $shape['name'],
            'latitude' => $shape['center'][1],
            'longitude' => $shape['center'][0],
        ], $this->shapes());
    }

    private function shapes(): array
    {
        if ($this->shapes !== null) {
            return $this->shapes;
        }

        $path = public_path('geo/lipa-barangays.geojson');
        if (! is_file($path)) {
            return $this->shapes = [];
        }

        $key = 'barangays:boundaries:' . md5_file($path);

        return $this->shapes = Cache::rememberForever($key, function () use ($path) {
            $geojson = json_decode((string) file_get_contents($path), true);
            $shapes = [];

            foreach ($geojson['features'] ?? [] as $feature) {
                $geometry = $feature['geometry'] ?? [];
                $polygons = ($geometry['type'] ?? '') === 'MultiPolygon'
                    ? $geometry['coordinates']
                    : [$geometry['coordinates'] ?? []];

                // Outer ring of each polygon part is enough for Lipa's data.
                $rings = array_values(array_filter(array_map(fn ($polygon) => $polygon[0] ?? null, $polygons)));
                if (! $rings) {
                    continue;
                }

                $lngs = array_merge(...array_map(fn ($ring) => array_column($ring, 0), $rings));
                $lats = array_merge(...array_map(fn ($ring) => array_column($ring, 1), $rings));

                $shapes[] = [
                    'name' => (string) ($feature['properties']['name'] ?? ''),
                    'rings' => $rings,
                    'center' => $this->interiorPoint($rings, min($lngs), max($lngs), min($lats), max($lats)),
                ];
            }

            return $shapes;
        });
    }

    /**
     * The middle of the bounding box, or (for odd shapes where that falls
     * outside) the closest point to it on a grid that is inside.
     */
    private function interiorPoint(array $rings, float $minLng, float $maxLng, float $minLat, float $maxLat): array
    {
        $mid = [($minLng + $maxLng) / 2, ($minLat + $maxLat) / 2];
        $inside = fn (array $p) => (bool) array_filter($rings, fn ($ring) => $this->inRing($p[0], $p[1], $ring));

        if ($inside($mid)) {
            return $mid;
        }

        $best = null;
        $bestDistance = INF;
        for ($i = 1; $i < 20; $i++) {
            for ($j = 1; $j < 20; $j++) {
                $p = [$minLng + ($maxLng - $minLng) * $i / 20, $minLat + ($maxLat - $minLat) * $j / 20];
                $distance = ($p[0] - $mid[0]) ** 2 + ($p[1] - $mid[1]) ** 2;
                if ($distance < $bestDistance && $inside($p)) {
                    [$best, $bestDistance] = [$p, $distance];
                }
            }
        }

        return $best ?? $mid;
    }

    /** Ray casting; $ring is a list of [lng, lat] points. */
    private function inRing(float $x, float $y, array $ring): bool
    {
        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];

            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
