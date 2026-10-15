@extends('layouts.app')

@section('content')

@php
    $tabs = [
        'all' => ['label' => 'All', 'count' => $counts->total],
        'false' => ['label' => 'Flagged as False', 'count' => $counts->flagged_false],
        'dismissed' => ['label' => 'Dismissed', 'count' => $counts->dismissed],
    ];
    $tabUrl = fn (string $key) => url('/dismissed-reports') . '?' . http_build_query(array_filter([
        'type' => $key === 'all' ? null : $key,
        'search' => request('search'),
        'category' => $filters->selected['category'],
        'barangay' => $filters->selected['barangay'],
        'per_page' => request('per_page'),
    ]));
@endphp

<div class="sticky top-0 z-20 -mx-4 bg-slate-100 px-4 pt-5 pb-4 max-lg:static lg:-mx-8 lg:px-8 lg:pt-8 lg:pb-5">

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Dismissed Reports</h1>
            <p class="text-slate-500">Reports flagged as false by the AI or dismissed by authorized personnel</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <form method="GET" action="/dismissed-reports" class="flex flex-wrap items-center gap-3">
            @if($type !== 'all')
                <input type="hidden" name="type" value="{{ $type }}">
            @endif
            <div class="relative min-w-70 flex-3">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input
                    type="text"
                    name="search"
                    class="w-full rounded-xl border border-slate-300 py-2.5 pl-11 pr-4 text-sm text-slate-700 shadow-sm transition focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                    placeholder="Search by reference no., description, location, reporter, username, or reason..."
                    value="{{ request('search') }}"
                >
            </div>

            @include('partials.report-list-filters', ['filters' => $filters, 'withStatus' => false])

            <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
                Filter
            </button>
            @if($filters->active() || request()->filled('search'))
                <a href="{{ url('/dismissed-reports') . ($type !== 'all' ? '?type=' . $type : '') }}" class="text-sm font-semibold text-slate-500 hover:text-[#6B0013]">Clear</a>
            @endif
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
            @foreach($tabs as $key => $tab)
                <a href="{{ $tabUrl($key) }}"
                   class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 font-semibold transition
                        {{ $type === $key ? 'bg-[#6B0013] text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $tab['label'] }}
                    <span class="rounded-full px-2 py-0.5 text-xs font-extrabold {{ $type === $key ? 'bg-white/20' : 'bg-white text-slate-700' }}">{{ number_format($tab['count']) }}</span>
                </a>
            @endforeach

            <div class="ml-auto flex items-center gap-2">
                <label for="perPageSelect" class="text-xs font-semibold text-slate-500">Show</label>
                <select
                    id="perPageSelect"
                    onchange="changePerPage(this.value)"
                    class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-semibold text-slate-600 focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                >
                    <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                    <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                </select>
            </div>
        </div>
    </div>

</div>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-lg shadow-slate-200/60">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-200 text-xs font-bold uppercase text-slate-500">
                <tr class="divide-x divide-slate-100">
                    <th class="px-5 py-3">Report ID</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3">Reporter</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Reason</th>
                    <th class="px-5 py-3">Submitted</th>
                    <th class="w-px whitespace-nowrap px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($reports as $report)
                    @php
                        $reportId = $report->reference_number ?: 'RQL-' . ($report->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($report->id, 4, '0', STR_PAD_LEFT);
                        $isDismissed = $report->status === 'dismissed';
                        $location = $report->manual_location ?: $report->place_name ?: ($report->assigned_barangay ?: $report->barangay);
                    @endphp
                    <tr class="divide-x divide-slate-100 align-top hover:bg-slate-50">
                        <td class="px-5 py-4">
                            <a href="{{ route('incidents.show', $report) }}" class="whitespace-nowrap font-semibold text-[#B42336] hover:text-[#6B0013] hover:underline">{{ $reportId }}</a>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-800">{{ $report->category ?: $report->ai_category ?: 'Unspecified' }}</div>
                            @if($report->is_flagged_false)
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">
                                    <i data-feather="alert-circle" class="h-3 w-3"></i> AI: False report
                                    @if($report->ai_confidence)
                                        ({{ number_format($report->ai_confidence * 100, 0) }}%)
                                    @endif
                                </span>
                            @endif
                        </td>
                        <td class="max-w-xs px-5 py-4">
                            <p class="line-clamp-2 text-slate-700" title="{{ $report->description }}">{{ $report->description }}</p>
                            @if($location)
                                <small class="mt-1 block text-slate-400">{{ $location }}</small>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-slate-700">{{ $report->reporter_name ?: 'Anonymous reporter' }}</div>
                            @if($report->user?->username)
                                <small class="block font-semibold text-slate-400">&#64;{{ $report->user->username }}</small>
                            @elseif($report->user_id === null)
                                <small class="block text-slate-400">Account deleted</small>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold
                                {{ $isDismissed ? 'bg-slate-200 text-slate-700' : 'bg-amber-50 text-amber-800' }}">
                                {{ $isDismissed ? 'Dismissed' : ucfirst($report->status ?: 'pending') }}
                            </span>
                        </td>
                        <td class="max-w-xs px-5 py-4 text-slate-600">
                            {{ $report->dismissal_reason ?: ($isDismissed ? 'No reason given' : 'Awaiting review by officials') }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $report->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('incidents.show', $report) }}" style="border-radius: 0.5rem;" class="appearance-none inline-block rounded-xl bg-[#6B0013] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#50000f]">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-16 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No dismissed or false reports</h5>
                            <p class="text-slate-500">Reports that are dismissed or flagged as false will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($reports->hasPages())
    <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        {{ $reports->links('vendor.pagination.resq-lipa') }}
    </div>
@endif

<script>
    function changePerPage(value) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', value);
        url.searchParams.delete('page'); // reset to first page when page size changes
        window.location.href = url.toString();
    }
</script>

@endsection
