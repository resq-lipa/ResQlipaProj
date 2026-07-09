@extends('layouts.app')

@section('content')

@php
    $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
    $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
    $locationName = $incident->place_name ?: $incident->manual_location ?: 'GPS location';
    $category = strtolower($incident->category);
    $priority = in_array($category, ['fire', 'medical emergency', 'crime']) ? 'High' : ($incident->status === 'pending' ? 'Medium' : 'Low');
    $photos = $incident->photos ?: [];

    $priorityText = match (strtolower($priority)) {
        'high' => 'text-red-100',
        'medium' => 'text-amber-100',
        default => 'text-white/70',
    };
@endphp

<div class="pt-8">
    <a href="{{ route('incidents.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-bold text-blue-600 transition hover:text-blue-700">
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
                    <h1 class="mb-1 text-3xl font-black">{{ $reportId }}</h1>
                    <p class="font-semibold text-white/85">{{ $incident->ai_category ?: $incident->category }}</p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center rounded-full bg-white/20 px-4 py-2 font-bold">{{ ucfirst($incident->status) }}</span>
                <div class="mt-2 font-semibold text-white/80">Priority: {{ $priority }}</div>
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
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="rounded-xl bg-violet-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">AI Category</span>
                        <strong class="text-slate-900">{{ $incident->ai_category ?: 'N/A' }}</strong>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">Confidence Score</span>
                        <strong class="text-slate-900">{{ $score }}</strong>
                    </div>
                    <div class="rounded-xl bg-blue-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">Severity Level</span>
                        <strong class="text-slate-900">{{ $priority }}</strong>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-4">
                        <span class="mb-2 block text-sm font-semibold text-slate-600">False Report Flag</span>
                        <strong class="text-slate-900">{{ $incident->is_flagged_false ? 'Flagged' : 'Clear' }}</strong>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
                <h2 class="mb-5 text-lg font-black text-slate-900">Incident Timeline</h2>
                <div class="grid gap-0">
                    <div class="relative grid min-h-14.5 grid-cols-[34px_1fr] gap-2.5">
                        <span class="h-7.5 w-7.5 rounded-full border-[7px] border-emerald-200 bg-emerald-100"></span>
                        <div>
                            <strong class="block text-slate-900">Report submitted</strong>
                            <small class="mt-0.5 block text-slate-400">{{ $incident->created_at?->format('H:i:s') }}</small>
                        </div>
                        <div class="absolute left-3.5 top-7 bottom-0 w-0.5 bg-emerald-100"></div>
                    </div>
                    <div class="relative grid min-h-14.5 grid-cols-[34px_1fr] gap-2.5">
                        <span class="h-7.5 w-7.5 rounded-full border-[7px] border-emerald-200 bg-emerald-100"></span>
                        <div>
                            <strong class="block text-slate-900">AI classification complete</strong>
                            <small class="mt-0.5 block text-slate-400">{{ $incident->created_at?->addSeconds(5)?->format('H:i:s') }}</small>
                        </div>
                        <div class="absolute left-3.5 top-7 bottom-0 w-0.5 bg-emerald-100"></div>
                    </div>
                    <div class="relative grid min-h-14.5 grid-cols-[34px_1fr] gap-2.5">
                        <span class="h-7.5 w-7.5 rounded-full border-[7px] {{ $incident->status !== 'pending' ? 'border-emerald-200 bg-emerald-100' : 'border-blue-200 bg-blue-100' }}"></span>
                        <div>
                            <strong class="block text-slate-900">Status: {{ ucfirst($incident->status) }}</strong>
                            <small class="mt-0.5 block text-slate-400">{{ $incident->updated_at?->format('H:i:s') }}</small>
                        </div>
                        <div class="absolute left-3.5 top-7 bottom-0 w-0.5 bg-emerald-100"></div>
                    </div>
                    <div class="relative grid min-h-14.5 grid-cols-[34px_1fr] gap-2.5">
                        <span class="h-7.5 w-7.5 rounded-full border-[7px] {{ $incident->status === 'resolved' ? 'border-emerald-200 bg-emerald-100' : 'border-slate-200 bg-slate-100' }}"></span>
                        <div>
                            <strong class="block text-slate-900">Incident resolved</strong>
                            <small class="mt-0.5 block text-slate-400">{{ $incident->status === 'resolved' ? $incident->updated_at?->format('H:i:s') : 'Pending' }}</small>
                        </div>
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
                    <div class="border-b border-slate-100 pb-3.5">
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Status</span>
                        <strong class="block text-slate-900">{{ ucfirst($incident->status) }}</strong>
                    </div>
                    <div class="border-b border-slate-100 pb-3.5">
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Priority</span>
                        <strong class="block text-slate-900">{{ $priority }}</strong>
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