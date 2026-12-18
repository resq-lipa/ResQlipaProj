@extends('layouts.app')

@section('content')

@php
    $reportId = $incident->reference_number ?: 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
    $confidence = $incident->ai_confidence !== null ? (float) $incident->ai_confidence : null;
    $score = $confidence !== null ? number_format($confidence * 100, 1) . '%' : 'N/A';
    $placeName = $incident->place_name ?: $incident->manual_location;
    $barangay = $incident->barangay ?: $incident->assigned_barangay;
    $handledBy = $incident->assigned_barangay && $barangay && strcasecmp($incident->assigned_barangay, $barangay) !== 0
        ? $incident->assigned_barangay : null;
    $hasPin = $incident->latitude !== null && $incident->longitude !== null;
    $photos = $incident->photos ?: [];
    $status = $incident->status ?: 'pending';
    $statusStyles = [
        'pending' => 'bg-amber-100 text-amber-800',
        'reviewing' => 'bg-blue-100 text-blue-800',
        'resolved' => 'bg-emerald-100 text-emerald-800',
        'dismissed' => 'bg-slate-200 text-slate-700',
    ];
    $statusLabels = \App\Services\ReportStatusService::LABELS;
    $history = $incident->statusLogs->sortByDesc('created_at');
    $source = match (true) {
        $incident->gemini_status === 'pending' => 'Being re-checked by the AI fallback',
        $incident->ai_source === 'gemini_fallback' => 'AI fallback (Google Gemini)',
        str_starts_with((string) $incident->ai_source, 'keyword') => 'Keyword rules',
        $incident->ai_source === 'ml' => 'NLP model (Naive Bayes)',
        default => 'Not recorded',
    };
    $card = 'rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60';
    $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-400';
@endphp

<div class="pt-5 lg:pt-8">
    <a href="{{ route('incidents.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-bold text-[#B42336] transition hover:text-[#6B0013]">
        <span aria-hidden="true">&larr;</span>
        Back to Incidents
    </a>

    {{-- Header: what this report is, and the facts people look for first. --}}
    <section class="mb-5 overflow-hidden rounded-2xl text-white shadow-lg" style="background: linear-gradient(135deg, #b80016 0%, #df001b 55%, #a40016 100%);">
        <div class="flex flex-wrap items-center justify-between gap-4 p-6">
            <div class="flex min-w-0 items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-white/20 text-2xl font-black">
                    {{ strtoupper(substr($incident->category ?: 'I', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h1 class="text-2xl font-black text-white sm:text-3xl" style="color:#fff">{{ $reportId }}</h1>
                    <p class="mt-1 flex flex-wrap items-center gap-2 font-semibold text-white/90">
                        {{ $incident->category ?: $incident->ai_category }}
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-black {{ $statusStyles[$status] ?? 'bg-white/20' }}">{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
                        @if($incident->is_flagged_false)
                            <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-black">Possible false report</span>
                        @endif
                    </p>
                </div>
            </div>
            <div class="text-left sm:text-right">
                <span class="block text-xs font-bold uppercase tracking-wide text-white/70">Reported</span>
                <strong class="block">{{ $incident->created_at?->format('M d, Y h:i A') }}</strong>
                <small class="text-white/75">{{ $incident->created_at?->diffForHumans() }}</small>
            </div>
        </div>

        <dl class="grid grid-cols-2 border-t border-white/15 bg-black/10 lg:grid-cols-4">
            <div class="border-b border-r border-white/15 p-4 lg:border-b-0">
                <dt class="text-xs font-bold uppercase tracking-wide text-white/70">Barangay</dt>
                <dd class="mt-1 font-bold">{{ $barangay ? 'Barangay ' . $barangay : 'Not identified' }}</dd>
                @if($handledBy)
                    <dd class="text-xs text-white/80">Sent to Barangay {{ $handledBy }}</dd>
                @endif
            </div>
            <div class="border-b border-white/15 p-4 lg:border-b-0 lg:border-r">
                <dt class="text-xs font-bold uppercase tracking-wide text-white/70">Reporter</dt>
                <dd class="mt-1 truncate font-bold">{{ $incident->reporter_name ?: 'Anonymous reporter' }}</dd>
                <dd class="truncate text-xs text-white/80">{{ $incident->reporter_contact ?: 'No contact provided' }}</dd>
            </div>
            <div class="border-r border-white/15 p-4">
                <dt class="text-xs font-bold uppercase tracking-wide text-white/70">AI confidence</dt>
                <dd class="mt-1 font-bold">{{ $score }}</dd>
                <dd class="text-xs text-white/80">{{ $source }}</dd>
            </div>
            <div class="p-4">
                <dt class="text-xs font-bold uppercase tracking-wide text-white/70">Last updated</dt>
                <dd class="mt-1 font-bold">{{ ($incident->status_updated_at ?? $incident->updated_at)?->format('M d, Y h:i A') }}</dd>
                <dd class="text-xs text-white/80">{{ $history->count() }} status {{ \Illuminate\Support\Str::plural('change', $history->count()) }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">

        {{-- Left: the report itself. --}}
        <div class="flex flex-col gap-5 lg:col-span-2">
            <section class="{{ $card }}">
                <h2 class="mb-3 text-lg font-black text-slate-900">Incident Description</h2>
                <p class="text-base leading-relaxed text-slate-700">{{ $incident->description }}</p>

                @if(count($photos))
                    <h3 class="mb-2 mt-5 text-xs font-bold uppercase tracking-wide text-slate-400">Photos ({{ count($photos) }})</h3>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($photos as $index => $photo)
                            <a href="{{ route('incidents.photo', [$incident, $index]) }}" target="_blank" rel="noopener" class="group block overflow-hidden rounded-xl border border-slate-200 bg-slate-50" title="Open photo {{ $index + 1 }}">
                                <img src="{{ route('incidents.photo', [$incident, $index]) }}" alt="Incident photo {{ $index + 1 }}" class="block h-40 w-full object-cover transition group-hover:scale-105">
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2.5 text-sm text-slate-500">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                        No photos were attached to this report.
                    </p>
                @endif
            </section>

            <section class="{{ $card }}">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-black text-slate-900">Location</h2>
                    @if($hasPin)
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $incident->latitude }},{{ $incident->longitude }}" target="_blank" rel="noopener" class="text-sm font-bold text-[#B42336] hover:text-[#6B0013]">Directions in Google Maps &rarr;</a>
                    @endif
                </div>
                <div class="grid gap-5 {{ $hasPin ? 'md:grid-cols-5' : '' }}">
                    @if($hasPin)
                        <div id="incidentMap" class="z-0 h-64 overflow-hidden rounded-xl border border-slate-200 md:col-span-3"
                             data-lat="{{ $incident->latitude }}" data-lng="{{ $incident->longitude }}" data-barangay="{{ $barangay }}"></div>
                    @endif
                    <dl class="grid content-start gap-3.5 {{ $hasPin ? 'md:col-span-2' : 'sm:grid-cols-2' }}">
                        <div>
                            <dt class="{{ $label }}">Barangay</dt>
                            <dd class="font-bold text-slate-900">{{ $barangay ? 'Barangay ' . $barangay : 'Not identified' }}</dd>
                            @if($handledBy)
                                <dd class="text-sm text-slate-500">Sent to Barangay {{ $handledBy }}, the nearest barangay with an active official.</dd>
                            @endif
                        </div>
                        <div>
                            <dt class="{{ $label }}">Address</dt>
                            <dd class="text-slate-700">{{ $placeName ?: 'No address recorded' }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $label }}">Pinned using</dt>
                            <dd class="text-slate-700">{{ $incident->location_mode === 'GPS' ? 'Phone GPS' : 'Pin on the map' }}</dd>
                        </div>
                        @if($hasPin)
                            <div>
                                <dt class="{{ $label }}">Coordinates</dt>
                                <dd class="font-mono text-sm text-slate-700">{{ number_format((float) $incident->latitude, 6) }}, {{ number_format((float) $incident->longitude, 6) }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            <section class="{{ $card }}">
                <h2 class="mb-4 text-lg font-black text-slate-900">AI Classification</h2>
                <div class="grid grid-cols-2 gap-3.5 xl:grid-cols-4">
                    <div class="rounded-xl bg-violet-50 p-4">
                        <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Predicted</span>
                        <strong class="text-slate-900">{{ $incident->ai_category ?: 'N/A' }}</strong>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Confidence</span>
                        <strong class="text-slate-900">{{ $score }}</strong>
                        @if($confidence !== null)
                            <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-emerald-100">
                                <span class="block h-full rounded-full {{ $confidence >= (float) config('services.nlp.gemini_fallback_threshold', 0.75) ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ max(2, min(100, round($confidence * 100))) }}%"></span>
                            </span>
                        @endif
                    </div>
                    <div class="rounded-xl bg-sky-50 p-4">
                        <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Classified by</span>
                        <strong class="text-slate-900">{{ $source }}</strong>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-4">
                        <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">False report check</span>
                        <strong class="text-slate-900">{{ $incident->is_flagged_false ? 'Flagged' : 'Clear' }}</strong>
                    </div>
                </div>
                @if($incident->ai_category && $incident->category && strcasecmp($incident->ai_category, $incident->category) !== 0)
                    <p class="mt-4 text-sm text-slate-500">The AI was not confident enough, so the category chosen by the resident (<strong class="text-slate-700">{{ $incident->category }}</strong>) is used.</p>
                @endif
                @if($incident->ai_reason)
                    <blockquote class="mt-4 rounded-lg border-l-4 border-sky-300 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-400">AI fallback's reason</span>
                        {{ $incident->ai_reason }}
                    </blockquote>
                @endif
            </section>
        </div>

        {{-- Right: what to do with it. --}}
        <aside class="flex flex-col gap-5">
            <section class="{{ $card }}">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-black text-slate-900">Status</h2>
                    <span class="rounded-full px-3 py-1 text-xs font-black {{ $statusStyles[$status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
                </div>

                @if($canUpdateStatus && count($nextStatuses) && $awaitingClassification)
                    <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <span>{{ \App\Services\ReportStatusService::AWAITING_CLASSIFICATION_MESSAGE }} This page updates by itself.</span>
                    </div>
                @elseif($canUpdateStatus && count($nextStatuses))
                    <form method="POST" action="{{ route('incidents.status', $incident) }}" class="grid gap-3"
                          onsubmit="const s = this.querySelector('input[name=status]:checked'); return !s || s.value === 'reviewing' || confirm('Mark this report as ' + s.dataset.label + '? This is final and the resident will be notified.');">
                        @csrf
                        <span class="text-sm font-bold text-slate-600">Change to</span>
                        <div class="grid gap-2">
                            @foreach($nextStatuses as $next)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-slate-700 has-[:checked]:border-[#B42336] has-[:checked]:bg-red-50">
                                    <input type="radio" name="status" value="{{ $next }}" data-label="{{ $statusLabels[$next] }}" required class="accent-[#B42336]">
                                    {{ $statusLabels[$next] }}
                                    <span class="ml-auto text-xs font-semibold text-slate-400">
                                        {{ $next === 'reviewing' ? 'Being checked' : ($next === 'resolved' ? 'Handled (final)' : 'Not valid (final)') }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <label class="grid gap-1.5 text-sm font-bold text-slate-600">
                            Remarks <span class="text-xs font-semibold text-slate-400">Optional. Shown in the history; used as the resolution note or dismissal reason.</span>
                            <textarea name="remarks" rows="3" maxlength="1000" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700 focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"></textarea>
                        </label>
                        <button type="submit" class="rounded-lg bg-[#6B0013] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#50000f]">Update status</button>
                        <p class="text-xs text-slate-400">The resident gets a notification in the app.</p>
                    </form>
                @elseif(! count($nextStatuses))
                    <p class="text-sm text-slate-500">This report is closed{{ $incident->status_updated_at ? ' since ' . $incident->status_updated_at->format('M d, Y h:i A') : '' }}.</p>
                @else
                    <p class="text-sm text-slate-500">Only admins and the officials of Barangay {{ $incident->assigned_barangay ?: $incident->barangay ?: '(unassigned)' }} can change this report's status.</p>
                @endif

                @if($incident->resolution_note || $incident->dismissal_reason)
                    <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                        <span class="block text-xs font-bold uppercase text-slate-400">{{ $incident->resolution_note ? 'Resolution note' : 'Dismissal reason' }}</span>
                        {{ $incident->resolution_note ?: $incident->dismissal_reason }}
                    </div>
                @endif
            </section>

            <section class="{{ $card }}">
                <h2 class="mb-4 text-lg font-black text-slate-900">History</h2>
                <ol class="grid gap-3 border-l-2 border-slate-100 pl-4">
                    @foreach($history as $log)
                        <li class="text-sm">
                            <strong class="text-slate-800">{{ $statusLabels[$log->new_status] ?? ucfirst($log->new_status) }}</strong>
                            <span class="text-slate-400">&middot; {{ $log->created_at?->format('M d, Y h:i A') }}</span>
                            <span class="block text-xs text-slate-500">
                                by {{ $log->updater?->full_name ?? 'the system' }}{{ $log->updater ? ' (' . ucfirst($log->updater->role) . ')' : '' }}
                            </span>
                            @if($log->remarks)
                                <span class="mt-1 block rounded bg-slate-50 px-2 py-1 text-xs text-slate-600">{{ $log->remarks }}</span>
                            @endif
                        </li>
                    @endforeach
                    <li class="text-sm">
                        <strong class="text-slate-800">Submitted</strong>
                        <span class="text-slate-400">&middot; {{ $incident->created_at?->format('M d, Y h:i A') }}</span>
                    </li>
                </ol>
            </section>

            <section class="{{ $card }}">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-black text-slate-900">Reporter</h2>
                    @if($incident->user)
                        <x-avatar :user="$incident->user" class="h-12 w-12 rounded-full text-base" />
                    @endif
                </div>
                <dl class="grid gap-3.5">
                    <div>
                        <dt class="{{ $label }}">Name</dt>
                        <dd class="font-bold text-slate-900">{{ $incident->reporter_name ?: 'Anonymous reporter' }}</dd>
                    </div>
                    <div>
                        <dt class="{{ $label }}">Contact</dt>
                        <dd class="text-slate-700">{{ $incident->reporter_contact ?: 'No contact provided' }}</dd>
                    </div>
                    @if($incident->user)
                        <div>
                            <dt class="{{ $label }}">App account</dt>
                            <dd class="text-slate-700">{{ '@' . $incident->user->username }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </aside>
    </div>
</div>

@if($hasPin)
@include('partials.lipa-shade')
<script>
(function () {
    const el = document.getElementById('incidentMap');
    if (!el || !window.L) return;
    const point = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
    const barangay = (el.dataset.barangay || '').toLowerCase();
    const map = L.map(el, { scrollWheelZoom: false, minZoom: 12, maxZoom: 18 }).setView(point, 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);
    window.shadeOutsideLipa(map);
    // Outline the barangay the pin falls in.
    fetch(@json(asset('geo/lipa-barangays.geojson') . '?v=' . @filemtime(public_path('geo/lipa-barangays.geojson'))))
        .then((res) => (res.ok ? res.json() : null))
        .then((geojson) => {
            if (!geojson || !barangay) return;
            L.geoJSON(geojson, {
                filter: (f) => String(f.properties.name || '').toLowerCase() === barangay,
                style: { color: '#B42336', weight: 2.5, fillColor: '#B42336', fillOpacity: 0.08 },
                interactive: false,
            }).addTo(map).bringToBack();
        })
        .catch(() => {});
    L.circleMarker(point, { radius: 9, color: '#fff', weight: 3, fillColor: '#B42336', fillOpacity: 1 }).addTo(map);
    document.getElementById('sidebar-toggle')?.addEventListener('click', () => setTimeout(() => map.invalidateSize(), 350));
})();
</script>
@endif

@endsection
