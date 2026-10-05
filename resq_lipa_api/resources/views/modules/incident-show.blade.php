@extends('layouts.app')

@section('content')

@php
    $reportId = $incident->reference_number ?: 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
    $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
    $locationName = $incident->place_name ?: $incident->manual_location ?: 'GPS location';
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
@endphp

<div class="pt-8">
    <a href="{{ route('incidents.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-bold text-[#B42336] transition hover:text-[#6B0013]">
        <span aria-hidden="true">&larr;</span>
        Back to Incidents
    </a>

    <section class="mb-5 rounded-2xl p-7 text-white shadow-lg" style="background: linear-gradient(135deg, #b80016 0%, #df001b 55%, #a40016 100%);">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white/20 text-2xl font-black">
                    {{ strtoupper(substr($incident->category, 0, 1)) }}
                </div>
                <div>
                    <h1 class="mb-1 text-3xl font-black text-white" style="color:#fff">{{ $reportId }}</h1>
                    <p class="font-semibold text-white/85">
                        {{ $incident->category ?: $incident->ai_category }}
                        <span class="ml-2 inline-block rounded-full px-2.5 py-0.5 align-middle text-xs font-black {{ $statusStyles[$status] ?? 'bg-white/20' }}">{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-white/10 bg-white/10 p-4">
                <span class="mb-2 block text-xs font-bold uppercase tracking-wide text-white/75">Location</span>
                <strong class="mb-1 block">{{ $locationName }}</strong>
                @if($incident->latitude && $incident->longitude)
                    <small class="text-white/75">{{ $incident->latitude }} N, {{ $incident->longitude }} E</small>
                @else
                    <small class="text-white/75">{{ $incident->location_mode }} location</small>
                @endif
            </div>
            <div class="rounded-xl border border-white/10 bg-white/10 p-4">
                <span class="mb-2 block text-xs font-bold uppercase tracking-wide text-white/75">Reported At</span>
                <strong class="mb-1 block">{{ $incident->created_at?->format('Y-m-d H:i:s') }}</strong>
                <small class="text-white/75">Updated: {{ $incident->updated_at?->format('Y-m-d H:i:s') }}</small>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/10 p-4">
                <span class="mb-2 block text-xs font-bold uppercase tracking-wide text-white/75">Reporter</span>
                <strong class="mb-1 block">{{ $incident->reporter_name ?: 'Anonymous reporter' }}</strong>
                <small class="text-white/75">{{ $incident->reporter_contact ?: 'No contact provided' }}</small>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[2fr_0.9fr]">
        <main class="grid gap-5">
            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
                <h2 class="mb-4 text-lg font-black text-slate-900">Incident Description</h2>
                <p class="text-slate-700">{{ $incident->description }}</p>
            </section>

            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
                <h2 class="mb-4 text-lg font-black text-slate-900">AI Classification Analysis</h2>
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                    <div class="rounded-xl bg-violet-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">AI Category</span>
                        <strong class="text-slate-900">{{ $incident->ai_category ?: 'N/A' }}</strong>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">Confidence Score</span>
                        <strong class="text-slate-900">{{ $score }}</strong>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">False Report Flag</span>
                        <strong class="text-slate-900">{{ $incident->is_flagged_false ? 'Flagged' : 'Clear' }}</strong>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
                <h2 class="mb-4 text-lg font-black text-slate-900">Uploaded Photos</h2>
                @if(count($photos))
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        @foreach($photos as $index => $photo)
                            <a href="{{ route('incidents.photo', [$incident, $index]) }}" target="_blank" class="block overflow-hidden rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-700 no-underline">
                                <img src="{{ route('incidents.photo', [$incident, $index]) }}" alt="Incident photo {{ $index + 1 }}" class="block h-62.5 w-full bg-slate-50 object-cover">
                                <span class="block px-3.5 py-3">Photo {{ $index + 1 }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-xl bg-slate-50 py-8 text-center">
                        <h5 class="mb-1 font-extrabold text-slate-700">No photos uploaded</h5>
                        <p class="text-slate-500">This report was submitted without photo attachments.</p>
                    </div>
                @endif
            </section>
        </main>

        <aside class="grid gap-5 content-start">
            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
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

                <h3 class="mb-2 mt-5 text-sm font-black uppercase tracking-wide text-slate-400">History</h3>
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

            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
                <h2 class="mb-4 text-lg font-black text-slate-900">Reporter Information</h2>
                <div class="grid gap-3.5">
                    <div class="border-b border-slate-100 pb-3.5">
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Name</span>
                        <strong class="block text-slate-900">{{ $incident->reporter_name ?: 'Anonymous reporter' }}</strong>
                    </div>
                    <div class="border-b border-slate-100 pb-3.5">
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Contact</span>
                        <strong class="block text-slate-900">{{ $incident->reporter_contact ?: 'N/A' }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Location Mode</span>
                        <strong class="block text-slate-900">{{ $incident->location_mode }}</strong>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
                <h2 class="mb-4 text-lg font-black text-slate-900">Report Summary</h2>
                <div class="grid gap-3.5">
                    <div class="border-b border-slate-100 pb-3.5">
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Category</span>
                        <strong class="block text-slate-900">{{ $incident->category }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Photos</span>
                        <strong class="block text-slate-900">{{ count($photos) }}</strong>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</div>

@endsection
