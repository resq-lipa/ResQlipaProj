@extends('layouts.app')

@section('content')

<div class="mb-6 flex items-start justify-between gap-4 pt-8">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Dashboard Overview</h1>
        <p class="text-slate-500">Real-time emergency incident monitoring and analytics</p>
    </div>
    <div class="inline-flex items-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-extrabold text-slate-600 shadow-sm">
        Live • {{ $dashboardStats['last_updated'] }}
    </div>
</div>

@if ($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-700">
        {{ $errors->first() }}
    </div>
@endif

<form method="GET" action="/dashboard" class="mb-3 rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-6">
        <label class="grid gap-1.5 text-sm font-extrabold text-slate-600">
            From
            <input
                type="date"
                name="date_from"
                value="{{ $selectedFilters['date_from'] }}"
                max="{{ $selectedFilters['date_to'] }}"
                class="rounded-xl border border-slate-200 px-3 py-2.5 font-bold text-slate-700 outline-none focus:border-[#B42336] focus:ring-2 focus:ring-red-100"
            >
        </label>

        <label class="grid gap-1.5 text-sm font-extrabold text-slate-600">
            To
            <input
                type="date"
                name="date_to"
                value="{{ $selectedFilters['date_to'] }}"
                min="{{ $selectedFilters['date_from'] }}"
                class="rounded-xl border border-slate-200 px-3 py-2.5 font-bold text-slate-700 outline-none focus:border-[#B42336] focus:ring-2 focus:ring-red-100"
            >
        </label>

        <label class="grid gap-1.5 text-sm font-extrabold text-slate-600">
            Category
            <select name="category" class="rounded-xl border border-slate-200 px-3 py-2.5 font-bold text-slate-700 outline-none focus:border-[#B42336] focus:ring-2 focus:ring-red-100">
                <option value="">All categories</option>
                @foreach ($filterOptions['categories'] as $category)
                    <option value="{{ $category }}" @selected($selectedFilters['category'] === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </label>

        <label class="grid gap-1.5 text-sm font-extrabold text-slate-600">
            Barangay
            @if ($selectedFilters['official_barangay'] !== null)
                {{-- Officials only ever see their own barangay's reports. --}}
                <span class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-bold text-slate-700">{{ $selectedFilters['official_barangay'] ?: 'No barangay assigned' }}</span>
            @else
                <select name="barangay" class="rounded-xl border border-slate-200 px-3 py-2.5 font-bold text-slate-700 outline-none focus:border-[#B42336] focus:ring-2 focus:ring-red-100">
                    <option value="">All barangays</option>
                    @foreach ($filterOptions['barangays'] as $barangay)
                        <option value="{{ $barangay }}" @selected($selectedFilters['barangay'] === $barangay)>{{ $barangay }}</option>
                    @endforeach
                </select>
            @endif
        </label>

        <label class="grid gap-1.5 text-sm font-extrabold text-slate-600">
            Status
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2.5 font-bold text-slate-700 outline-none focus:border-[#B42336] focus:ring-2 focus:ring-red-100">
                <option value="">All statuses</option>
                @foreach ($filterOptions['statuses'] as $status)
                    <option value="{{ $status }}" @selected($selectedFilters['status'] === $status)>{{ ucwords($status) }}</option>
                @endforeach
            </select>
        </label>

        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-[#6B0013] px-4 text-sm font-black text-white shadow-sm transition hover:bg-[#50000f]">
                <i data-feather="filter" class="h-4 w-4"></i>
                Apply
            </button>
            <a href="/dashboard" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 px-3 text-slate-500 transition hover:bg-slate-50" title="Reset filters">
                <i data-feather="rotate-ccw" class="h-4 w-4"></i>
            </a>
        </div>
    </div>
</form>

@php
    // Quick date ranges keep the other filters.
    $keep = array_filter(request()->only(['category', 'barangay', 'status']));
    $today = now()->toDateString();
    $quickRanges = [
        'All dates' => ['url' => url('/dashboard') . ($keep ? '?' . http_build_query($keep) : ''), 'active' => $selectedFilters['all_dates']],
        'Today' => ['from' => $today, 'to' => $today],
        'Last 7 days' => ['from' => now()->subDays(6)->toDateString(), 'to' => $today],
        'Last 30 days' => ['from' => now()->subDays(29)->toDateString(), 'to' => $today],
    ];
@endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($quickRanges as $label => $range)
            @php
                $url = $range['url'] ?? url('/dashboard') . '?' . http_build_query($keep + ['date_from' => $range['from'], 'date_to' => $range['to']]);
                $active = $range['active'] ?? ($selectedFilters['date_from'] === $range['from'] && $selectedFilters['date_to'] === $range['to']);
            @endphp
            <a href="{{ $url }}" class="rounded-full px-3.5 py-1.5 text-xs font-black transition {{ $active ? 'bg-[#6B0013] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
        <span class="ml-1 text-xs font-bold text-slate-500">Showing {{ $dashboardStats['range_label'] }}</span>
    </div>
    <div class="flex flex-wrap gap-2">
    <a
        data-busy-label="Preparing PDF..."
        href="{{ route('dashboard.export.pdf', request()->query()) }}"
        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 text-sm font-black text-white shadow-sm transition hover:bg-rose-700"
    >
        <i data-feather="file-text" class="h-4 w-4"></i>
        Export PDF
    </a>
    <a
        data-busy-label="Preparing Excel..."
        href="{{ route('dashboard.export.excel', request()->query()) }}"
        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-black text-white shadow-sm transition hover:bg-emerald-700"
    >
        <i data-feather="download" class="h-4 w-4"></i>
        Export Excel
    </a>
    </div>
</div>

<!-- Stat cards -->
<div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-[#B42336] text-[#B42336]">
                <i data-feather="file-text" class="h-5 w-5"></i>
            </div>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">{{ number_format($dashboardStats['total_reports']) }}</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Total Reports</p>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-rose-500 text-rose-500">
                <i data-feather="alert-octagon" class="h-5 w-5"></i>
            </div>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">{{ number_format($dashboardStats['active_incidents']) }}</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Active Incidents</p>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-slate-500 text-slate-500">
                <i data-feather="clock" class="h-5 w-5"></i>
            </div>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">{{ $dashboardStats['avg_resolution_time'] }}</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Avg Resolution Time</p>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-emerald-500 text-emerald-500">
                <i data-feather="check-circle" class="h-5 w-5"></i>
            </div>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">{{ number_format($dashboardStats['resolved_reports']) }}</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Resolved Reports</p>
    </div>

</div>

<!-- Main grid -->
<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

    <!-- Incident trend line chart -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-5 flex items-start justify-between gap-3">
            <h2 class="text-lg font-black text-slate-900">{{ $dashboardStats['trend_title'] }}</h2>
            <span class="text-sm font-bold text-slate-500">{{ $dashboardStats['range_label'] }}</span>
        </div>
        <div class="min-h-62.5">
            <svg viewBox="0 0 760 220" role="img" aria-label="Incident trend line chart" class="h-60 w-full">
                <g style="stroke:#d9dee8; stroke-width:1; stroke-dasharray:3 3;">
                    <line x1="40" y1="20" x2="740" y2="20"></line>
                    <line x1="40" y1="70" x2="740" y2="70"></line>
                    <line x1="40" y1="120" x2="740" y2="120"></line>
                    <line x1="40" y1="170" x2="740" y2="170"></line>
                    <line x1="40" y1="20" x2="40" y2="190"></line>
                    <line x1="160" y1="20" x2="160" y2="190"></line>
                    <line x1="280" y1="20" x2="280" y2="190"></line>
                    <line x1="400" y1="20" x2="400" y2="190"></line>
                    <line x1="520" y1="20" x2="520" y2="190"></line>
                    <line x1="640" y1="20" x2="640" y2="190"></line>
                    <line x1="740" y1="20" x2="740" y2="190"></line>
                </g>
                <polyline
                    points="{{ $dashboardStats['trend_points'] }}"
                    style="fill:none; stroke:#B42336; stroke-width:3; stroke-linecap:round; stroke-linejoin:round;">
                </polyline>
                @foreach ($dashboardStats['trend_markers'] as $marker)
                    <circle cx="{{ $marker['x'] }}" cy="{{ $marker['y'] }}" r="3.5" style="fill:#B42336;"></circle>
                @endforeach
                <g style="fill:#667085; font-size:13px;">
                    @foreach ($dashboardStats['trend_labels'] as $label)
                        <text x="{{ $label['x'] }}" y="210">{{ $label['label'] }}</text>
                    @endforeach
                </g>
            </svg>
            <div class="mt-2 flex items-center justify-center gap-2 font-bold text-[#B42336]">
                <span class="h-3 w-3 rounded-sm bg-[#B42336]"></span> Incidents
            </div>
        </div>
    </section>

    <!-- Incidents by type donut -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Incidents by Type</h2>
        <div class="flex min-h-60 flex-col items-center justify-center gap-6 sm:flex-row">
            <div
                class="relative h-42.5 w-42.5 rounded-full"
                style="background: conic-gradient({{ $dashboardStats['category_gradient'] }});"
            >
                <div class="absolute inset-11.5 rounded-full bg-white"></div>
            </div>
            <div class="grid gap-2.5">
                @forelse ($dashboardStats['category_chart'] as $category)
                    <span class="flex items-center gap-2 font-bold text-slate-500">
                        <i class="h-3 w-3 rounded-full" style="background: {{ $category['color'] }};"></i>
                        {{ $category['label'] }} • {{ number_format($category['count']) }}
                    </span>
                @empty
                    <span class="font-bold text-slate-500">No reports in this period</span>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Reports by barangay bar chart -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Reports by Barangay</h2>
        <div class="grid min-h-65 grid-cols-5 items-end gap-5 border-b-2 border-l-2 border-slate-300 px-6 pb-2 pt-5">
            @forelse ($dashboardStats['barangay_chart'] as $barangay)
                <div class="grid items-end justify-items-center gap-2 text-center font-bold text-slate-500">
                    <span class="w-full rounded-t bg-linear-to-t from-[#7F1024] to-[#d0404f]" style="height: {{ $barangay['height'] }}px;"></span>
                    <strong class="max-w-full truncate">{{ $barangay['label'] }}</strong>
                    <small class="font-black text-[#B42336]">{{ number_format($barangay['count']) }}</small>
                </div>
            @empty
                <div class="col-span-5 flex min-h-52 items-center justify-center text-center font-bold text-slate-500">
                    No barangay reports in this period
                </div>
            @endforelse
        </div>
    </section>

    <!-- Recent incidents -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-black text-slate-900">Recent Incidents</h2>
            <a href="/incidents" class="text-sm font-extrabold text-[#B42336] hover:text-[#6B0013]">View All</a>
        </div>
        <div class="grid gap-3">

            @php
                $statusClasses = [
                    'pending' => 'bg-amber-100 text-amber-700',
                    'reviewing' => 'bg-blue-100 text-blue-700',
                    'resolved' => 'bg-emerald-100 text-emerald-700',
                    'dismissed' => 'bg-slate-200 text-slate-600',
                ];

                $priorityClasses = [
                    'High' => 'bg-red-100 text-red-700',
                    'Medium' => 'bg-amber-100 text-amber-700',
                    'Low' => 'bg-slate-200 text-slate-600',
                ];
            @endphp

            @forelse ($dashboardStats['recent_incidents'] as $incident)
                @php
                    $status = strtolower($incident->status ?? 'pending');
                    $priority = $incident->priority ?? 'Medium';
                    $location = $incident->assigned_barangay ?: $incident->barangay ?: 'Unspecified';
                @endphp
                <a href="{{ route('incidents.show', $incident) }}" class="flex items-start justify-between gap-3.5 rounded-xl bg-slate-50 p-4 transition hover:bg-slate-100">
                    <div>
                        <strong class="mb-2 block text-slate-700">{{ $incident->reference_number }}</strong>
                        <span class="block font-bold text-slate-500">{{ $incident->category }} • {{ $location }}</span>
                        <small class="block text-slate-400">{{ $incident->created_at->diffForHumans() }}</small>
                    </div>
                    <div class="grid justify-items-end gap-1.5">
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$status] ?? 'bg-slate-200 text-slate-600' }}">{{ ucwords($status) }}</span>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $priorityClasses[$priority] ?? 'bg-slate-200 text-slate-600' }}">{{ $priority }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-xl bg-slate-50 p-4 text-center font-bold text-slate-500">
                    No incident reports yet
                </div>
            @endforelse

        </div>
    </section>

</div>

<!-- Emergency type summary cards -->
<div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-3">

    @foreach ($dashboardStats['emergency_summary'] as $summary)
        <div class="min-h-37.5 rounded-2xl p-6 text-white shadow-lg" style="background: {{ $summary['gradient'] }};">
            <span class="block h-8 w-8 rounded-full border-4 border-white/90"></span>
            <strong class="mt-5 block text-3xl">{{ number_format($summary['count']) }}</strong>
            <p class="mt-1 font-bold">{{ $summary['label'] }}</p>
        </div>
    @endforeach

</div>

@endsection
