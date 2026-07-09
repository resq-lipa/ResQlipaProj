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
        if (str_contains($key, 'fire')) return ['bg' => 'bg-red-600', 'text' => 'text-red-600'];
        if (str_contains($key, 'medical')) return ['bg' => 'bg-pink-500', 'text' => 'text-pink-500'];
        if (str_contains($key, 'traffic') || str_contains($key, 'accident')) return ['bg' => 'bg-amber-500', 'text' => 'text-amber-500'];
        if (str_contains($key, 'crime')) return ['bg' => 'bg-violet-500', 'text' => 'text-violet-500'];
        return ['bg' => 'bg-blue-600', 'text' => 'text-blue-600'];
    };

    $statusPill = function ($status) {
        return match ($status) {
            'pending' => 'bg-red-100 text-red-700',
            'reviewing' => 'bg-blue-100 text-blue-700',
            'resolved' => 'bg-emerald-100 text-emerald-700',
            'dismissed' => 'bg-slate-200 text-slate-600',
            default => 'bg-slate-200 text-slate-600',
        };
    };
@endphp

<div class="mb-6 flex items-start justify-between gap-4 pt-8">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Interactive Map</h1>
        <p class="text-slate-500">Map-ready incident monitoring across Lipa City with category-coded pins</p>
    </div>
    <div class="inline-flex items-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-extrabold text-slate-600 shadow-sm">
        Google Maps Placeholder
    </div>
</div>

<div class="mb-5 rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
    <form method="GET" action="/map" class="flex flex-wrap items-center gap-3">
        <select name="barangay" class="min-w-45 flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            <option value="">All Barangays</option>
            @foreach($barangayOptions as $barangay)
                <option value="{{ $barangay }}" {{ request('barangay') == $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
            @endforeach
        </select>

        <select name="category" class="min-w-40 flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            <option value="">All AI Categories</option>
            @foreach($categoryOptions as $category)
                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>{{ $category }}</option>
            @endforeach
        </select>

        <select name="status" class="min-w-37.5 flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            <option value="">All Status</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="reviewing" {{ request('status') == 'reviewing' ? 'selected' : '' }}>Reviewing</option>
            <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
            <option value="dismissed" {{ request('status') == 'dismissed' ? 'selected' : '' }}>Dismissed</option>
        </select>

        <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
            Apply
        </button>
        <a href="/map" class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            Clear
        </a>
    </form>

    <div class="mt-4 flex flex-wrap gap-5 text-sm text-slate-700">
        <span>Visible: <strong class="font-extrabold">{{ $filteredIncidents->count() }}</strong> incidents</span>
        <span class="text-red-600">Fire: <strong class="font-extrabold">{{ $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->ai_category ?: $incident->category), 'fire'))->count() }}</strong></span>
        <span class="text-blue-600">Traffic/Accident: <strong class="font-extrabold">{{ $filteredIncidents->filter(fn ($incident) => str_contains(strtolower($incident->ai_category ?: $incident->category), 'traffic') || str_contains(strtolower($incident->ai_category ?: $incident->category), 'accident'))->count() }}</strong></span>
        <span class="text-emerald-600">Resolved: <strong class="font-extrabold">{{ $filteredIncidents->where('status', 'resolved')->count() }}</strong></span>
    </div>
</div>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.65fr_0.75fr]">

    <!-- Map panel -->
    <section class="rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        <div
            class="relative min-h-162.5 overflow-hidden rounded-2xl border border-slate-200"
            style="background:
                radial-gradient(circle at 30% 30%, rgba(24, 88, 245, 0.12), transparent 22%),
                radial-gradient(circle at 70% 58%, rgba(34, 197, 94, 0.14), transparent 25%),
                linear-gradient(135deg, #eaf2ff 0%, #f5fbf7 48%, #fff7ed 100%);"
        >
            <div
                class="pointer-events-none absolute inset-0"
                style="background-image:
                    linear-gradient(rgba(71, 84, 103, 0.08) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(71, 84, 103, 0.08) 1px, transparent 1px);
                    background-size: 58px 58px;"
            ></div>

            <div class="pointer-events-none absolute left-6 top-6 z-2 select-none text-[54px] font-black text-slate-900/20">
                Lipa City Map
            </div>

            <div class="absolute z-1 h-3.5 rounded-full bg-white/80 shadow-[0_0_0_1px_rgba(208,213,221,0.9)]" style="width: 78%; left: 10%; top: 45%; transform: rotate(-14deg);"></div>
            <div class="absolute z-1 h-3.5 rounded-full bg-white/80 shadow-[0_0_0_1px_rgba(208,213,221,0.9)]" style="width: 65%; left: 20%; top: 62%; transform: rotate(22deg);"></div>
            <div class="absolute z-1 h-3.5 rounded-full bg-white/80 shadow-[0_0_0_1px_rgba(208,213,221,0.9)]" style="width: 54%; left: 30%; top: 30%; transform: rotate(44deg);"></div>

            <div class="absolute z-1 text-xs font-black uppercase text-slate-600/50" style="left: 64%; top: 18%;">North District</div>
            <div class="absolute z-1 text-xs font-black uppercase text-slate-600/50" style="left: 42%; top: 49%;">City Center</div>
            <div class="absolute z-1 text-xs font-black uppercase text-slate-600/50" style="left: 18%; top: 77%;">South District</div>

            @forelse($filteredIncidents->values() as $index => $incident)
                @php
                    $category = $incident->ai_category ?: $incident->category;
                    $location = $incident->manual_location ?: $incident->place_name ?? 'GPS location';
                    $coords = isset($incident->pin_x) ? [$incident->pin_x, $incident->pin_y] : $pinPositions[$index % count($pinPositions)];
                    $pinColor = $categoryClass($category);
                @endphp
                <a class="absolute z-5 h-7 w-7 rounded-[50%_50%_50%_0] border-[3px] border-white shadow-[0_10px_22px_rgba(16,24,40,0.25)] transition hover:z-6 hover:shadow-[0_14px_28px_rgba(16,24,40,0.34)] {{ $pinColor['bg'] }}"
                href="{{ isset($incident->pin_x) ? '#' : route('incidents.show', $incident->id) }}"
                style="left: {{ $coords[0] }}%; top: {{ $coords[1] }}%; transform: translate(-50%, -100%) rotate(-45deg);"
                title="{{ $category }} &bull; {{ $location }}">
                    <span class="absolute inset-1.5 rounded-full bg-white"></span>
                </a>
            @empty
                <div class="absolute left-1/2 top-1/2 z-4 -translate-x-1/2 -translate-y-1/2 rounded-xl border border-slate-200 bg-white/95 px-4.5 py-3.5 font-extrabold text-slate-500">
                    No incidents match the selected filters.
                </div>
            @endforelse
        </div>

        <div class="flex flex-wrap gap-3 pt-4">
            <span class="flex items-center gap-2 text-sm font-extrabold text-slate-600"><i class="h-3.5 w-3.5 rounded-full bg-red-600"></i> Fire</span>
            <span class="flex items-center gap-2 text-sm font-extrabold text-slate-600"><i class="h-3.5 w-3.5 rounded-full bg-amber-500"></i> Traffic / Accident</span>
            <span class="flex items-center gap-2 text-sm font-extrabold text-slate-600"><i class="h-3.5 w-3.5 rounded-full bg-pink-500"></i> Medical</span>
            <span class="flex items-center gap-2 text-sm font-extrabold text-slate-600"><i class="h-3.5 w-3.5 rounded-full bg-violet-500"></i> Crime</span>
            <span class="flex items-center gap-2 text-sm font-extrabold text-slate-600"><i class="h-3.5 w-3.5 rounded-full bg-blue-600"></i> Other</span>
        </div>
    </section>

    <!-- Side panel -->
    <aside class="flex flex-col rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-black text-slate-900">Mapped Incidents</h2>
            <a href="/incidents" class="text-sm font-extrabold text-blue-600 hover:text-blue-700">View List</a>
        </div>

        <div class="grid gap-3 overflow-auto pr-1">
            @forelse($filteredIncidents as $incident)
                @php
                    $category = $incident->ai_category ?: $incident->category;
                    $location = $incident->manual_location ?: $incident->place_name ?? 'GPS location';
                    $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
                    $pinColor = $categoryClass($category);
                @endphp
                <div class="grid grid-cols-[auto_1fr_auto] items-start gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                    <div class="mt-1 h-3.5 w-3.5 rounded-full {{ $pinColor['bg'] }}"></div>
                    <div>
                        <strong class="mb-1 block text-slate-900">{{ $reportId }}</strong>
                        <span class="block font-extrabold text-slate-500">{{ $category }}</span>
                        <small class="mt-0.5 block leading-snug text-slate-400">{{ $location }}</small>
                    </div>
                    <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $statusPill($incident->status) }}">{{ ucfirst($incident->status) }}</span>
                </div>
            @empty
                <div class="rounded-xl bg-slate-50 py-8 text-center">
                    <h5 class="mb-1 font-extrabold text-slate-700">No mapped incidents</h5>
                    <p class="text-slate-500">Try clearing the filters.</p>
                </div>
            @endforelse
        </div>
    </aside>
</div>

@endsection