<?php

namespace App\Console\Commands;

use App\Models\Barangay;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GeocodeBarangays extends Command
{
    protected $signature = 'barangays:geocode {--force : Re-geocode barangays that already have coordinates}';
    protected $description = 'Fetch lat/lng for Lipa City barangays via OpenStreetMap Nominatim';

    public function handle(): int
    {
        $query = Barangay::query();
        if (! $this->option('force')) {
            $query->whereNull('latitude')->orWhereNull('longitude');
        }

        $barangays = $query->get();

        if ($barangays->isEmpty()) {
            $this->info('Nothing to geocode.');
            return self::SUCCESS;
        }

        foreach ($barangays as $barangay) {
            $this->line("Geocoding: {$barangay->name}...");

            $response = Http::withHeaders([
                // Nominatim requires a descriptive User-Agent per their usage policy
                'User-Agent' => 'ResQ-Lipa/1.0 (barangay geocoding script)',
            ])->get('https://nominatim.openstreetmap.org/search', [
                'q'              => "Barangay {$barangay->name}, Lipa City, Batangas, Philippines",
                'format'         => 'json',
                'limit'          => 1,
                'countrycodes'   => 'ph',
            ]);

            $results = $response->json();

            if (! empty($results)) {
                $barangay->update([
                    'latitude'  => $results[0]['lat'],
                    'longitude' => $results[0]['lon'],
                ]);
                $this->info("  → {$results[0]['lat']}, {$results[0]['lon']}");
            } else {
                $this->warn("  → No result found. You may need to set this one manually.");
            }

            // Nominatim's usage policy caps requests at 1/sec.
            sleep(1);
        }

        $this->info('Done. Review any barangays that failed to geocode with: 
            php artisan tinker --execute="dump(App\Models\Barangay::whereNull(\'latitude\')->pluck(\'name\'))"');

        return self::SUCCESS;
    }
}