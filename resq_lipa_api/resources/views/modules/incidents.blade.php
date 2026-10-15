@extends('layouts.app')

@section('content')


<div class="sticky top-0 z-20 -mx-4 bg-slate-100 px-4 pt-5 pb-4 max-lg:static lg:-mx-8 lg:px-8 lg:pt-8 lg:pb-5">

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Incident Monitoring</h1>
            <p class="text-slate-500">Citywide incident reports monitoring</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <form method="GET" action="/incidents" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-70 flex-3">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input
                    type="text"
                    name="search"
                    class="w-full rounded-xl border border-slate-300 py-2.5 pl-11 pr-4 text-sm text-slate-700 shadow-sm transition focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                    placeholder="Search by reference no., type, location, or reporter..."
                    value="{{ request('search') }}"
                >
            </div>

            @include('partials.report-list-filters', ['filters' => $filters, 'withStatus' => true])

            <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
                Filter
            </button>
            @if($filters->active() || request()->filled('search'))
                <a href="{{ url('/incidents') }}" class="text-sm font-semibold text-slate-500 hover:text-[#6B0013]">Clear</a>
            @endif
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-5 text-sm text-slate-700">
            <span>Total: <strong class="font-extrabold">{{ $incidents->total() }}</strong> incidents</span>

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
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Location</th>
                    <th class="px-5 py-3">Reporter</th>
                    <th class="px-5 py-3">Time</th>
                    <th class="px-5 py-3">AI Score</th>
                    <th class="w-px whitespace-nowrap px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($incidents as $incident)
                    @php
                        $barangay = $incident->barangay ?: $incident->assigned_barangay;
                        $handledBy = $incident->assigned_barangay && $barangay && strcasecmp($incident->assigned_barangay, $barangay) !== 0
                            ? $incident->assigned_barangay : null;
                        $placeName = $incident->place_name ?: $incident->manual_location;
                        $statusStyles = ['pending' => 'bg-amber-100 text-amber-800', 'reviewing' => 'bg-blue-100 text-blue-800', 'resolved' => 'bg-emerald-100 text-emerald-800', 'dismissed' => 'bg-slate-200 text-slate-700'];
                        $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
                        $reportId = $incident->reference_number ?: 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
                    @endphp
                    <tr class="divide-x divide-slate-100 hover:bg-slate-50">
                        <td class="px-5 py-4">
                            <a href="{{ route('incidents.show', $incident) }}" class="whitespace-nowrap font-semibold text-[#B42336] hover:text-[#6B0013] hover:underline">{{ $reportId }}</a>
                        </td>
                        <td class="px-5 py-4 font-semibold text-slate-800">{{ $incident->category ?: $incident->ai_category }}</td>
                        <td class="px-5 py-4">
                            <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-black {{ $statusStyles[$incident->status ?: 'pending'] ?? 'bg-slate-100 text-slate-700' }}">{{ \App\Services\ReportStatusService::LABELS[$incident->status ?: 'pending'] ?? ucfirst($incident->status) }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-start gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400">
                                    <path fill-rule="evenodd" d="M9.69 18.933a.75.75 0 0 0 .62 0c.317-.144.68-.324 1.075-.542C13.075 17.16 16 14.394 16 10a6 6 0 1 0-12 0c0 4.394 2.925 7.16 4.615 8.391.394.218.758.398 1.075.542ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                </svg>
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-800">{{ $barangay ? 'Barangay ' . $barangay : 'Barangay not identified' }}</div>
                                    @if($handledBy)
                                        <small class="block text-[#B42336]">Sent to Barangay {{ $handledBy }}</small>
                                    @endif
                                    @if($placeName)
                                        <small class="block max-w-xs truncate text-slate-400" title="{{ $placeName }}">{{ $placeName }}</small>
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
                        <td class="px-5 py-4 font-bold text-emerald-600">{{ $score }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('incidents.show', $incident) }}" style="border-radius: 0.5rem;" class="appearance-none inline-block rounded-xl bg-[#6B0013] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#50000f]">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-16 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No incident reports yet</h5>
                            <p class="text-slate-500">Incoming mobile app reports will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($incidents->hasPages())
    <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        {{ $incidents->links('vendor.pagination.resq-lipa') }}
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
