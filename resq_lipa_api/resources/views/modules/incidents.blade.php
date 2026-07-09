@extends('layouts.app')

@section('content')

@php
    $filteredIncidents = $incidents;

    if (request('search')) {
        $search = strtolower(request('search'));
        $filteredIncidents = $filteredIncidents->filter(function ($incident) use ($search) {
            $reportId = 'rql-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
            $location = strtolower($incident->place_name ?: $incident->manual_location ?: '');

            return str_contains($reportId, $search)
                || str_contains(strtolower($incident->category), $search)
                || str_contains(strtolower($incident->ai_category ?: ''), $search)
                || str_contains($location, $search);
        });
    }

    if (request('status')) {
        $filteredIncidents = $filteredIncidents->where('status', request('status'));
    }

    $totalIncidents = $filteredIncidents->count();
    $pendingCount = $filteredIncidents->where('status', 'pending')->count();
    $reviewingCount = $filteredIncidents->where('status', 'reviewing')->count();
    $resolvedCount = $filteredIncidents->where('status', 'resolved')->count();

    $statusPill = function ($status) {
        return match ($status) {
            'pending' => 'bg-red-100 text-red-700',
            'reviewing' => 'bg-blue-100 text-blue-700',
            'resolved' => 'bg-emerald-100 text-emerald-700',
            'dismissed' => 'bg-slate-200 text-slate-600',
            default => 'bg-slate-200 text-slate-600',
        };
    };

    $priorityPill = function ($priority) {
        return match (strtolower($priority)) {
            'high' => 'bg-red-100 text-red-700',
            'medium' => 'bg-amber-100 text-amber-700',
            'low' => 'bg-slate-200 text-slate-600',
            default => 'bg-slate-200 text-slate-600',
        };
    };
@endphp

<div class="mb-6 flex items-start justify-between gap-4 pt-8">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Incident Monitoring</h1>
        <p class="text-slate-500">Real-time incident tracking and management</p>
    </div>
</div>

<div class="mb-5 rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
    <form method="GET" action="/incidents" class="flex flex-wrap items-center gap-3">
        <div class="relative min-w-70 flex-3">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
            </svg>
            <input
                type="text"
                name="search"
                class="w-full rounded-xl border border-slate-300 py-2.5 pl-11 pr-4 text-sm text-slate-700 shadow-sm transition focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                placeholder="Search by ID, type, or location..."
                value="{{ request('search') }}"
            >
        </div>

        <select name="status" class="min-w-40 flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            <option value="">All Status</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="reviewing" {{ request('status') == 'reviewing' ? 'selected' : '' }}>Reviewing</option>
            <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
            <option value="dismissed" {{ request('status') == 'dismissed' ? 'selected' : '' }}>Dismissed</option>
        </select>

        <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
            Filter
        </button>
    </form>

    <div class="mt-4 flex flex-wrap gap-5 text-sm text-slate-700">
        <span>Total: <strong class="font-extrabold">{{ $totalIncidents }}</strong> incidents</span>
        <span class="text-red-600">Pending: <strong class="font-extrabold">{{ $pendingCount }}</strong></span>
        <span class="text-blue-600">Reviewing: <strong class="font-extrabold">{{ $reviewingCount }}</strong></span>
        <span class="text-emerald-600">Resolved: <strong class="font-extrabold">{{ $resolvedCount }}</strong></span>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-lg shadow-slate-200/60">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-slate-100">
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Report ID</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Type</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Location</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Reporter</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Time</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Status</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Priority</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">AI Score</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($filteredIncidents as $incident)
                    @php
                        $locationName = $incident->place_name ?: $incident->manual_location ?: 'GPS location';
                        $category = strtolower($incident->category);
                        $priority = in_array($category, ['fire', 'medical emergency', 'crime']) ? 'High' : ($incident->status === 'pending' ? 'Medium' : 'Low');
                        $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
                        $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
                    @endphp
                    <tr class="border-b border-slate-100 last:border-b-0">
                        <td class="px-5 py-4">
                            <a href="{{ route('incidents.show', $incident) }}" class="font-semibold text-blue-600 hover:text-blue-700 hover:underline">{{ $reportId }}</a>
                        </td>
                        <td class="px-5 py-4 font-semibold text-slate-800">{{ $incident->ai_category ?: $incident->category }}</td>
                        <td class="px-5 py-4">
                            <div class="flex items-start gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400">
                                    <path fill-rule="evenodd" d="M9.69 18.933a.75.75 0 0 0 .62 0c.317-.144.68-.324 1.075-.542C13.075 17.16 16 14.394 16 10a6 6 0 1 0-12 0c0 4.394 2.925 7.16 4.615 8.391.394.218.758.398 1.075.542ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                </svg>
                                <div>
                                    <div class="text-slate-700">{{ $locationName }}</div>
                                    @if($incident->latitude && $incident->longitude)
                                        <small class="text-slate-400">{{ $incident->latitude }} N, {{ $incident->longitude }} E</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 shrink-0 text-slate-400">
                                    <path fill-rule="evenodd" d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" clip-rule="evenodd" />
                                </svg>
                                <span class="text-slate-700">{{ $incident->reporter_name ?: 'Anonymous reporter' }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 shrink-0 text-slate-400">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                                </svg>
                                <span class="text-slate-700">{{ $incident->created_at?->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $statusPill($incident->status) }}">{{ ucfirst($incident->status) }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $priorityPill($priority) }}">{{ $priority }}</span>
                        </td>
                        <td class="px-5 py-4 font-bold text-emerald-600">{{ $score }}</td>
                        <td class="px-5 py-4">
                            <a href="{{ route('incidents.show', $incident) }}" style="border-radius: 0.5rem;" class="appearance-none inline-block rounded-xl bg-[#6B0013] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#50000f]">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-5 py-16 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No incident reports yet</h5>
                            <p class="text-slate-500">Incoming mobile app reports will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection