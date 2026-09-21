@extends('layouts.app')

@section('content')

@php
    $fallbackIncidents = collect([
        (object) ['id' => 9001, 'category' => 'Fire', 'ai_category' => 'Fire', 'manual_location' => 'Barangay Balete, Lipa City', 'reporter_name' => 'Juan Dela Cruz', 'created_at' => now()->subMinutes(8), 'latitude' => 13.9490, 'longitude' => 121.1580],
        (object) ['id' => 9002, 'category' => 'Accident', 'ai_category' => 'Accident', 'manual_location' => 'Barangay Poblacion, Lipa City', 'reporter_name' => 'Maria Santos', 'created_at' => now()->subMinutes(18), 'latitude' => 13.9411, 'longitude' => 121.1622],
        (object) ['id' => 9003, 'category' => 'Medical', 'ai_category' => 'Medical Emergency', 'manual_location' => 'Barangay Tambo, Lipa City', 'reporter_name' => 'Pedro Reyes', 'created_at' => now()->subHour(), 'latitude' => 13.9330, 'longitude' => 121.1700],
        (object) ['id' => 9004, 'category' => 'Traffic', 'ai_category' => 'Traffic', 'manual_location' => 'Barangay Banaybanay, Lipa City', 'reporter_name' => 'Ana Garcia', 'created_at' => now()->subHours(2), 'latitude' => 13.9520, 'longitude' => 121.1490],
        (object) ['id' => 9005, 'category' => 'Crime', 'ai_category' => 'Crime', 'manual_location' => 'Barangay Tibig, Lipa City', 'reporter_name' => 'Carlos Mendoza', 'created_at' => now()->subHours(3), 'latitude' => 13.9270, 'longitude' => 121.1550],
    ]);

    $mapIncidents = $incidents->count() ? $incidents : $fallbackIncidents;

    $barangayOptions = $mapIncidents
        ->map(fn ($incident) => $incident->manual_location ?: $incident->place_name ?? 'GPS location')
        ->map(function ($location) {
            preg_match('/Barangay\s+([^,]+)/i', $location, $matches);
            return $matches[1] ?? $location;
        })
        ->unique()
        ->values();

    $categoryOptions = $mapIncidents
        ->map(fn ($incident) => $incident->category ?: $incident->ai_category)
        ->unique()
        ->values();

    $filteredIncidents = $mapIncidents;

    if (request('barangay')) {
        $filteredIncidents = $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->manual_location ?: $incident->place_name ?? ''), strtolower(request('barangay'))));
    }

    if (request('category')) {
        $filteredIncidents = $filteredIncidents->filter(fn ($incident) => strtolower($incident->category ?: $incident->ai_category) === strtolower(request('category')));
    }

    $mapIncidentsData = $filteredIncidents->values()->map(function ($incident) {
        return [
            'id' => $incident->id,
            'category' => $incident->category ?: $incident->ai_category,
            'location' => $incident->manual_location ?: ($incident->place_name ?? 'GPS location'),
            'lat' => (float) $incident->latitude,
            'lng' => (float) $incident->longitude,
            'reportId' => $incident->reference_number ?: 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT),
            'url' => route('incidents.show', $incident->id),
        ];
    });

    $categoryClass = function ($category) {
        $key = strtolower($category);
        if (str_contains($key, 'fire')) return ['bg' => 'bg-red-600', 'text' => 'text-red-600'];
        if (str_contains($key, 'medical')) return ['bg' => 'bg-pink-500', 'text' => 'text-pink-500'];
        if (str_contains($key, 'traffic') || str_contains($key, 'accident')) return ['bg' => 'bg-amber-500', 'text' => 'text-amber-500'];
        if (str_contains($key, 'crime')) return ['bg' => 'bg-violet-500', 'text' => 'text-violet-500'];
        return ['bg' => 'bg-blue-600', 'text' => 'text-blue-600'];
    };
@endphp

<div class="relative -mx-8 -mb-8 h-[calc(100vh-4rem)] overflow-hidden">

    <!-- Fullscreen map -->
    <div id="leafletMap" class="absolute inset-0 z-0"></div>

    <!-- Floating title + filters (top-left) -->
    <div class="pointer-events-none absolute left-6 right-6 top-6 z-10 flex items-start justify-between gap-4 lg:right-auto lg:w-80">
        <div class="pointer-events-auto w-full">
            <div class="mb-4 p-2">
                <h1 class="mb-1 text-2xl font-extrabold text-slate-900" style="text-shadow: 0 1px 3px rgba(255,255,255,0.8), 0 0px 8px rgba(255,255,255,0.6);">Interactive Map</h1>
                <p class="text-slate-500" style="text-shadow: 0 1px 3px rgba(255,255,255,0.8), 0 0px 8px rgba(255,255,255,0.6);">Incident monitoring across Lipa City</p>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white/95 p-5 shadow-lg shadow-slate-200/60 backdrop-blur-md">
                <button type="button" onclick="toggleFloatingPanel('filtersPanel')" class="mb-3 flex w-full cursor-pointer items-center justify-between text-left">
                    <span class="text-sm font-extrabold text-slate-700">Filters</span>
                    <svg id="filtersPanel-chevron" class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200" style="transform: rotate(-90deg)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div id="filtersPanel-content" class="hidden">
                    <form method="GET" action="/map" class="flex flex-col gap-3">
                        <select name="barangay" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                            <option value="">All Barangays</option>
                            @foreach($barangayOptions as $barangay)
                                <option value="{{ $barangay }}" {{ request('barangay') == $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
                            @endforeach
                        </select>

                        <select name="category" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                            <option value="">All Categories</option>
                            @foreach($categoryOptions as $category)
                                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>{{ $category }}</option>
                            @endforeach
                        </select>

                        <div class="flex gap-2">
                            <button type="submit" style="border-radius: 0.5rem;" class="flex-1 appearance-none rounded-lg cursor-pointer bg-[#6B0013] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
                                Apply
                            </button>
                            <a href="/map" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                Clear
                            </a>
                        </div>
                    </form>

                    <div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-700">
                        <span>Visible: <strong class="font-extrabold">{{ $filteredIncidents->count() }}</strong></span>
                        <span class="text-red-600">Fire: <strong class="font-extrabold">{{ $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->category ?: $incident->ai_category), 'fire'))->count() }}</strong></span>
                        <span class="text-blue-600">Traffic/Accident: <strong class="font-extrabold">{{ $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->category ?: $incident->ai_category), 'traffic') || str_contains(strtolower($incident->category ?: $incident->ai_category), 'accident'))->count() }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating side panel (top-right) -->
    <div id="incidentsPanel-wrapper" class="pointer-events-none absolute right-6 top-6 z-10 hidden w-80 lg:block">
        <div id="incidentsPanel-card" class="pointer-events-auto flex flex-col rounded-2xl border border-slate-100 bg-white/95 p-4 shadow-lg shadow-slate-200/60 backdrop-blur-md">
            <button type="button" onclick="toggleFloatingPanel('incidentsPanel')" class="mb-4 flex w-full cursor-pointer items-center justify-between gap-3 text-left">
                <span class="flex items-center gap-2">
                    <h2 class="text-base font-black text-slate-900">Mapped Incidents</h2>
                    <svg id="incidentsPanel-chevron" class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200" style="transform: rotate(-90deg)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </span>
                <a href="/incidents" onclick="event.stopPropagation()" class="text-xs font-extrabold text-[#B42336] hover:text-[#6B0013]">View List</a>
            </button>

            <div id="incidentsPanel-content" class="hidden flex min-h-0 flex-1 flex-col">
                <div class="grid gap-3 overflow-y-auto pr-1">
                    @forelse($filteredIncidents as $incident)
                        @php
                            $category = $incident->category ?: $incident->ai_category;
                            $location = $incident->manual_location ?: $incident->place_name ?? 'GPS location';
                            $reportId = $incident->reference_number ?: 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
                            $pinColor = $categoryClass($category);
                        @endphp
                        <div class="grid grid-cols-[auto_1fr_auto] items-start gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                            <div class="mt-1 h-3.5 w-3.5 rounded-full {{ $pinColor['bg'] }}"></div>
                            <div class="min-w-0">
                                <strong class="mb-1 block truncate text-sm text-slate-900">{{ $reportId }}</strong>
                                <span class="block truncate text-xs font-extrabold text-slate-500">{{ $category }}</span>
                                <small class="mt-0.5 block truncate leading-snug text-slate-400">{{ $location }}</small>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl bg-slate-50 py-8 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No mapped incidents</h5>
                            <p class="text-sm text-slate-500">Try clearing the filters.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Floating legend (bottom-left) -->
    <div class="pointer-events-none absolute bottom-6 left-6 z-10">
        <div class="pointer-events-auto flex flex-wrap gap-3 rounded-2xl border border-slate-100 bg-white/95 p-4 shadow-lg shadow-slate-200/60 backdrop-blur-md">
            <span class="flex items-center gap-2 text-xs font-extrabold text-slate-600"><i class="h-3 w-3 rounded-full bg-red-600"></i> Fire</span>
            <span class="flex items-center gap-2 text-xs font-extrabold text-slate-600"><i class="h-3 w-3 rounded-full bg-amber-500"></i> Traffic / Accident</span>
            <span class="flex items-center gap-2 text-xs font-extrabold text-slate-600"><i class="h-3 w-3 rounded-full bg-pink-500"></i> Medical</span>
            <span class="flex items-center gap-2 text-xs font-extrabold text-slate-600"><i class="h-3 w-3 rounded-full bg-violet-500"></i> Crime</span>
            <span class="flex items-center gap-2 text-xs font-extrabold text-slate-600"><i class="h-3 w-3 rounded-full bg-blue-600"></i> Other</span>
        </div>
    </div>

</div>

<script>
    const mapIncidentsData = @json($mapIncidentsData);
    let leafletMapInstance;

    function pinColorForCategory(category) {
        const key = category.toLowerCase();
        if (key.includes('fire')) return '#dc2626';
        if (key.includes('medical')) return '#ec4899';
        if (key.includes('traffic') || key.includes('accident')) return '#f59e0b';
        if (key.includes('crime')) return '#8b5cf6';
        return '#2563eb';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const lipaBounds = L.latLngBounds(
            [13.8750, 121.0950],
            [14.0200, 121.2450]
        );

        leafletMapInstance = L.map('leafletMap', {
            zoomControl: false,
            maxBounds: lipaBounds,
            maxBoundsViscosity: 1.0,
            minZoom: 12,
            maxZoom: 18
        }).setView([13.9411, 121.1622], 13);

        L.control.zoom({
            position: 'bottomright'
        }).addTo(leafletMapInstance);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(leafletMapInstance);

        leafletMapInstance.fitBounds(lipaBounds, { padding: [20, 20] });

        const visibleIncidents = mapIncidentsData.filter(function (incident) {
            return lipaBounds.contains([incident.lat, incident.lng]);
        });

        if (visibleIncidents.length > 0) {
            const bounds = [];

            visibleIncidents.forEach(function (incident) {
                const color = pinColorForCategory(incident.category);

                const marker = L.circleMarker([incident.lat, incident.lng], {
                    radius: 9,
                    fillColor: color,
                    color: '#ffffff',
                    weight: 2,
                    fillOpacity: 0.9
                }).addTo(leafletMapInstance);

                marker.bindPopup(
                    '<strong>' + incident.reportId + '</strong><br>' +
                    incident.category + '<br>' +
                    incident.location + '<br>' +
                    '<a href="' + incident.url + '" style="color:#6B0013;font-weight:600;">View report &rarr;</a>'
                );

                bounds.push([incident.lat, incident.lng]);
            });

            if (bounds.length > 1) {
                leafletMapInstance.fitBounds(bounds, { padding: [30, 30] });
            } else if (bounds.length === 1) {
                leafletMapInstance.setView(bounds[0], 15);
            }
        }

        document.getElementById('sidebar-toggle')?.addEventListener('click', function () {
            setTimeout(() => leafletMapInstance.invalidateSize(), 350);
        });
    });

    function toggleFloatingPanel(name) {
        const content = document.getElementById(name + '-content');
        if (!content) return;

        const collapsing = !content.classList.contains('hidden');
        const chevron = document.getElementById(name + '-chevron');
        const wrapper = document.getElementById(name + '-wrapper');
        const card = document.getElementById(name + '-card');

        content.classList.toggle('hidden');
        if (chevron) chevron.style.transform = collapsing ? 'rotate(-90deg)' : 'rotate(0deg)';
        if (wrapper) wrapper.classList.toggle('bottom-6', !collapsing);
        if (card) card.classList.toggle('h-full', !collapsing);
    }
</script>

@endsection
