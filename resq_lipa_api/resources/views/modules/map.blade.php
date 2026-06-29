@extends('layouts.app')

@section('content')

@php
    $fallbackIncidents = collect([
        (object) ['id' => 9001, 'category' => 'Fire', 'ai_category' => 'Fire', 'status' => 'pending', 'manual_location' => 'Barangay Balete, Lipa City', 'reporter_name' => 'Juan Dela Cruz', 'created_at' => now()->subMinutes(8), 'pin_x' => 58, 'pin_y' => 38],
        (object) ['id' => 9002, 'category' => 'Accident', 'ai_category' => 'Accident', 'status' => 'reviewing', 'manual_location' => 'Barangay Poblacion, Lipa City', 'reporter_name' => 'Maria Santos', 'created_at' => now()->subMinutes(18), 'pin_x' => 48, 'pin_y' => 52],
        (object) ['id' => 9003, 'category' => 'Medical', 'ai_category' => 'Medical Emergency', 'status' => 'resolved', 'manual_location' => 'Barangay Tambo, Lipa City', 'reporter_name' => 'Pedro Reyes', 'created_at' => now()->subHour(), 'pin_x' => 66, 'pin_y' => 62],
        (object) ['id' => 9004, 'category' => 'Traffic', 'ai_category' => 'Traffic', 'status' => 'resolved', 'manual_location' => 'Barangay Banaybanay, Lipa City', 'reporter_name' => 'Ana Garcia', 'created_at' => now()->subHours(2), 'pin_x' => 35, 'pin_y' => 46],
        (object) ['id' => 9005, 'category' => 'Crime', 'ai_category' => 'Crime', 'status' => 'pending', 'manual_location' => 'Barangay Tibig, Lipa City', 'reporter_name' => 'Carlos Mendoza', 'created_at' => now()->subHours(3), 'pin_x' => 43, 'pin_y' => 70],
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
        ->map(fn ($incident) => $incident->ai_category ?: $incident->category)
        ->unique()
        ->values();

    $filteredIncidents = $mapIncidents;

    if (request('barangay')) {
        $filteredIncidents = $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->manual_location ?: $incident->place_name ?? ''), strtolower(request('barangay'))));
    }

    if (request('category')) {
        $filteredIncidents = $filteredIncidents->filter(fn ($incident) => strtolower($incident->ai_category ?: $incident->category) === strtolower(request('category')));
    }

    if (request('status')) {
        $filteredIncidents = $filteredIncidents->where('status', request('status'));
    }

    $pinPositions = [
        [58, 38], [48, 52], [66, 62], [35, 46], [43, 70], [72, 45], [28, 58], [52, 76], [61, 51], [39, 35],
    ];

    $categoryClass = function ($category) {
        $key = strtolower($category);
        if (str_contains($key, 'fire')) return 'pin-fire';
        if (str_contains($key, 'medical')) return 'pin-medical';
        if (str_contains($key, 'traffic') || str_contains($key, 'accident')) return 'pin-traffic';
        if (str_contains($key, 'crime')) return 'pin-crime';
        return 'pin-other';
    };
@endphp

<div class="page-heading">
    <div>
        <h1>Interactive Map</h1>
        <p>Map-ready incident monitoring across Lipa City with category-coded pins</p>
    </div>
    <div class="dashboard-date-pill">Google Maps Placeholder</div>
</div>

<div class="toolbar-card mb-4">
    <form method="GET" action="/map" class="row g-3 align-items-center">
        <div class="col-lg-4 col-md-6">
            <select name="barangay" class="form-select">
                <option value="">All Barangays</option>
                @foreach($barangayOptions as $barangay)
                    <option value="{{ $barangay }}" {{ request('barangay') == $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-md-6">
            <select name="category" class="form-select">
                <option value="">All AI Categories</option>
                @foreach($categoryOptions as $category)
                    <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-md-6">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="reviewing" {{ request('status') == 'reviewing' ? 'selected' : '' }}>Reviewing</option>
                <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                <option value="dismissed" {{ request('status') == 'dismissed' ? 'selected' : '' }}>Dismissed</option>
            </select>
        </div>
        <div class="col-lg-1 col-md-3">
            <button type="submit" class="btn btn-brand w-100">Apply</button>
        </div>
        <div class="col-lg-1 col-md-3">
            <a href="/map" class="btn btn-outline-secondary w-100">Clear</a>
        </div>
    </form>

    <div class="summary-strip mt-3">
        <span>Visible: <strong>{{ $filteredIncidents->count() }}</strong> incidents</span>
        <span class="text-danger">Fire: <strong>{{ $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->ai_category ?: $incident->category), 'fire'))->count() }}</strong></span>
        <span class="text-primary">Traffic/Accident: <strong>{{ $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->ai_category ?: $incident->category), 'traffic') || str_contains(strtolower($incident->ai_category ?: $incident->category), 'accident'))->count() }}</strong></span>
        <span class="text-success">Resolved: <strong>{{ $filteredIncidents->where('status', 'resolved')->count() }}</strong></span>
    </div>
</div>

<div class="map-layout">
    <section class="map-panel">
        <div class="map-placeholder">
            <div class="map-watermark">Lipa City Map</div>
            <div class="map-grid-overlay"></div>
            <div class="map-road road-one"></div>
            <div class="map-road road-two"></div>
            <div class="map-road road-three"></div>
            <div class="map-zone zone-north">North District</div>
            <div class="map-zone zone-central">City Center</div>
            <div class="map-zone zone-south">South District</div>

            @forelse($filteredIncidents->values() as $index => $incident)
                @php
                    $category = $incident->ai_category ?: $incident->category;
                    $location = $incident->manual_location ?: $incident->place_name ?? 'GPS location';
                    $coords = isset($incident->pin_x) ? [$incident->pin_x, $incident->pin_y] : $pinPositions[$index % count($pinPositions)];
                @endphp
                <a
                    class="map-pin {{ $categoryClass($category) }}"
                    href="{{ isset($incident->pin_x) ? '#' : route('incidents.show', $incident->id) }}"
                    style="left: {{ $coords[0] }}%; top: {{ $coords[1] }}%;"
                    title="{{ $category }} • {{ $location }}"
                >
                    <span></span>
                </a>
            @empty
                <div class="map-empty-message">No incidents match the selected filters.</div>
            @endforelse
        </div>

        <div class="map-legend">
            <span><i class="pin-fire"></i> Fire</span>
            <span><i class="pin-traffic"></i> Traffic / Accident</span>
            <span><i class="pin-medical"></i> Medical</span>
            <span><i class="pin-crime"></i> Crime</span>
            <span><i class="pin-other"></i> Other</span>
        </div>
    </section>

    <aside class="map-side-panel">
        <div class="panel-title-row">
            <h2>Mapped Incidents</h2>
            <a href="/incidents">View List</a>
        </div>

        <div class="map-incident-list">
            @forelse($filteredIncidents as $incident)
                @php
                    $category = $incident->ai_category ?: $incident->category;
                    $location = $incident->manual_location ?: $incident->place_name ?? 'GPS location';
                    $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
                @endphp
                <div class="map-incident-item">
                    <div class="map-incident-color {{ $categoryClass($category) }}"></div>
                    <div>
                        <strong>{{ $reportId }}</strong>
                        <span>{{ $category }}</span>
                        <small>{{ $location }}</small>
                    </div>
                    <span class="status-pill status-{{ $incident->status }}">{{ ucfirst($incident->status) }}</span>
                </div>
            @empty
                <div class="empty-state compact">
                    <h5>No mapped incidents</h5>
                    <p>Try clearing the filters.</p>
                </div>
            @endforelse
        </div>
    </aside>
</div>

@endsection
