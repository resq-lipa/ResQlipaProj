@extends('layouts.app')

@section('content')

@php
    $card = 'rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60';
    $label = 'block text-xs font-bold uppercase tracking-wide text-slate-400';
    $docs = ['selfie' => 'Selfie', 'id-front' => 'ID (front)', 'id-back' => 'ID (back)'];
    $hasDoc = fn ($user, $type) => match ($type) {
        'selfie' => (bool) $user->selfie_path,
        'id-front' => (bool) $user->valid_id_front_path,
        default => (bool) $user->valid_id_back_path,
    };
@endphp

<div class="pt-5 lg:pt-8">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Registrations</h1>
            <p class="text-slate-500">
                {{ $barangay ? "New residents of Barangay {$barangay} waiting for your approval" : 'New residents waiting for approval, from every barangay' }}
            </p>
        </div>

        @if($isAdmin)
            <form method="POST" action="/settings/resident-approval" class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3.5 py-2 shadow-sm"
                  title="When on, new residents can sign in only after an official of their barangay (or an admin) approves them. Turn off to let them sign in right after verifying their email, e.g. for testing.">
                @csrf
                <input type="hidden" name="required" value="{{ $approvalRequired ? 0 : 1 }}">
                <span class="text-sm">
                    <span class="block font-bold text-slate-700">Require barangay approval</span>
                    <span class="block text-xs {{ $approvalRequired ? 'text-emerald-600' : 'text-amber-600' }}">{{ $approvalRequired ? 'On: new residents wait for approval' : 'Off: new residents can sign in right away' }}</span>
                </span>
                <button type="submit" role="switch" aria-checked="{{ $approvalRequired ? 'true' : 'false' }}" aria-label="Require barangay approval"
                        class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition {{ $approvalRequired ? 'bg-emerald-500' : 'bg-slate-300' }}">
                    <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $approvalRequired ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                </button>
            </form>
        @endif
    </div>

    @error('reason')
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-700">{{ $message }}</div>
    @enderror

    @if(! $approvalRequired)
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Barangay approval is off, so new residents can sign in right after verifying their email. Residents who registered while it was on are still listed here until they are approved or rejected.
        </div>
    @endif

    @if(count($withoutOfficial))
        <div class="mb-5 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            <strong class="text-slate-800">No official yet:</strong>
            {{ collect($withoutOfficial)->map(fn ($b) => "Barangay {$b}")->join(', ') }}.
            Only admins can approve these residents until an official account is created there.
        </div>
    @endif

    @forelse($pending as $resident)
        <section class="{{ $card }} mb-4">
            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_auto]">
                <div class="min-w-0">
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-black text-slate-900">{{ $resident->full_name }}</h2>
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-black text-amber-800">Waiting</span>
                        <span class="text-sm text-slate-400">registered {{ $resident->created_at?->diffForHumans() }}</span>
                    </div>
                    <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div><dt class="{{ $label }}">Barangay</dt><dd class="font-bold text-slate-800">Barangay {{ $resident->barangay ?: '—' }}</dd></div>
                        <div><dt class="{{ $label }}">Username</dt><dd class="text-slate-700">{{ '@' . $resident->username }}</dd></div>
                        <div class="min-w-0"><dt class="{{ $label }}">Email</dt><dd class="truncate text-slate-700" title="{{ $resident->email }}">{{ $resident->email }}</dd></div>
                        <div><dt class="{{ $label }}">Phone</dt><dd class="text-slate-700">{{ $resident->phone_number ?: '—' }}</dd></div>
                        <div><dt class="{{ $label }}">ID presented</dt><dd class="text-slate-700">{{ $resident->valid_id_type ?: 'Not recorded' }}</dd></div>
                    </dl>

                    <div class="mt-4 grid grid-cols-3 gap-3 sm:max-w-md">
                        @foreach($docs as $type => $docLabel)
                            @if($hasDoc($resident, $type))
                                <a href="{{ route('users.document', [$resident, $type]) }}" target="_blank" rel="noopener" class="group block overflow-hidden rounded-xl border border-slate-200 bg-slate-50" title="Open {{ strtolower($docLabel) }}">
                                    <img src="{{ route('users.document', [$resident, $type]) }}" alt="{{ $docLabel }} of {{ $resident->full_name }}" loading="lazy" class="block h-24 w-full object-cover transition group-hover:scale-105">
                                    <span class="block px-2 py-1 text-center text-xs font-semibold text-slate-600">{{ $docLabel }}</span>
                                </a>
                            @else
                                <div class="flex h-full min-h-24 items-center justify-center rounded-xl border border-dashed border-slate-200 text-center text-xs text-slate-400">No {{ strtolower($docLabel) }}</div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col gap-2 lg:w-64">
                    <form method="POST" action="{{ route('registrations.approve', $resident) }}"
                          onsubmit="return confirm('Approve {{ addslashes($resident->full_name) }}? They will be able to sign in and report incidents.');">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">Approve</button>
                    </form>
                    <details class="rounded-lg border border-slate-200 [&[open]]:bg-slate-50">
                        <summary class="cursor-pointer list-none px-4 py-2.5 text-center text-sm font-bold text-rose-700">Reject…</summary>
                        <form method="POST" action="{{ route('registrations.reject', $resident) }}" class="grid gap-2 px-3 pb-3"
                              onsubmit="return confirm('Reject and remove this registration? The resident will be emailed the reason and can register again.');">
                            @csrf
                            <label for="reason-{{ $resident->id }}" class="text-xs font-semibold text-slate-500">Reason (sent to the resident)</label>
                            <textarea id="reason-{{ $resident->id }}" name="reason" rows="3" minlength="5" maxlength="500" required
                                      placeholder="e.g. We could not confirm that you live in this barangay."
                                      class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"></textarea>
                            <button type="submit" class="rounded-lg bg-rose-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-rose-800">Reject and remove</button>
                        </form>
                    </details>
                </div>
            </div>
        </section>
    @empty
        <div class="{{ $card }} py-14 text-center">
            <p class="font-extrabold text-slate-700">No registrations waiting</p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $approvalRequired ? 'New residents will appear here after they verify their email.' : 'Barangay approval is off, so new residents can sign in right away.' }}
            </p>
        </div>
    @endforelse
</div>

@endsection
