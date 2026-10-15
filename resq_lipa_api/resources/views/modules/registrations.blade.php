@extends('layouts.app')

@section('content')

@php
    $input = 'rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100';
    $closeIcon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" /></svg>';
    $docUrl = fn ($user, string $type, ?string $path) => $path ? route('users.document', [$user, $type]) : '';
@endphp

<div class="sticky top-0 z-20 -mx-4 bg-slate-100 px-4 pt-5 pb-4 max-lg:static lg:-mx-8 lg:px-8 lg:pt-8 lg:pb-5">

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

    @if($errors->any())
        <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    @if(! $approvalRequired)
        <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Barangay approval is off, so new residents can sign in right after verifying their email. Residents who registered while it was on are still listed here until they are approved or rejected.
        </div>
    @endif

    @if(count($withoutOfficial))
        <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-600">
            <strong class="text-slate-800">No official yet:</strong>
            {{ collect($withoutOfficial)->map(fn ($b) => "Barangay {$b}")->join(', ') }}.
            Only admins can approve these residents until an official account is created there.
        </div>
    @endif

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <form method="GET" action="/registrations" id="filterForm" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="relative min-w-60 flex-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, username, email, or phone..."
                       class="w-full {{ $input }} pl-11">
            </div>
            @if($isAdmin)
                <select name="barangay" aria-label="Barangay" onchange="this.form.submit()" class="min-w-0 flex-1 basis-44 {{ $input }} sm:flex-none">
                    <option value="">All barangays</option>
                    @foreach($barangayOptions as $option)
                        <option value="{{ $option }}" @selected($selectedBarangay === $option)>Barangay {{ $option }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-lg bg-[#6B0013] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">Filter</button>
            @if(request()->filled('search') || $selectedBarangay)
                <a href="{{ url('/registrations') }}" class="text-sm font-semibold text-slate-500 hover:text-[#6B0013]">Clear</a>
            @endif
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-5 text-sm text-slate-700">
            <span>Waiting: <strong class="font-extrabold">{{ $totalWaiting }}</strong>{{ $pending->total() !== $totalWaiting ? " · showing {$pending->total()} that match" : '' }}</span>
            <div class="ml-auto flex items-center gap-2">
                <label for="perPageSelect" class="text-xs font-semibold text-slate-500">Show</label>
                <select id="perPageSelect" onchange="const f = document.getElementById('filterForm'); f.per_page.value = this.value; f.submit();"
                        class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-semibold text-slate-600 focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>{{ $size }}</option>
                    @endforeach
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
                    <th class="px-5 py-3">Resident</th>
                    <th class="px-5 py-3">Barangay</th>
                    <th class="px-5 py-3">Contact</th>
                    <th class="px-5 py-3">ID presented</th>
                    <th class="px-5 py-3">Registered</th>
                    <th class="w-px whitespace-nowrap px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($pending as $resident)
                    @php
                        $data = [
                            'id' => $resident->id,
                            'name' => $resident->full_name,
                            'username' => '@' . $resident->username,
                            'barangay' => 'Barangay ' . ($resident->barangay ?: '—'),
                            'email' => $resident->email,
                            'phone' => $resident->phone_number ?: '—',
                            'idType' => $resident->valid_id_type ?: 'Not recorded',
                            'registered' => $resident->created_at?->format('M d, Y h:i A') . ' (' . $resident->created_at?->diffForHumans() . ')',
                            'selfie' => $docUrl($resident, 'selfie', $resident->selfie_path),
                            'front' => $docUrl($resident, 'id-front', $resident->valid_id_front_path),
                            'back' => $docUrl($resident, 'id-back', $resident->valid_id_back_path),
                            'approve' => route('registrations.approve', $resident),
                            'reject' => route('registrations.reject', $resident),
                        ];
                    @endphp
                    <tr class="divide-x divide-slate-100 hover:bg-slate-50">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-900">{{ $resident->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ '@' . $resident->username }}</div>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-slate-700">Barangay {{ $resident->barangay ?: '—' }}</td>
                        <td class="px-5 py-4">
                            <div class="max-w-56 truncate text-slate-700" title="{{ $resident->email }}">{{ $resident->email }}</div>
                            <div class="text-xs text-slate-500">{{ $resident->phone_number ?: '—' }}</div>
                        </td>
                        <td class="px-5 py-4 text-slate-700">{{ $resident->valid_id_type ?: 'Not recorded' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="text-slate-700">{{ $resident->created_at?->format('M d, Y') }}</div>
                            <div class="text-xs text-slate-500">{{ $resident->created_at?->diffForHumans() }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2 whitespace-nowrap">
                                <button type="button" onclick='openReview(@json($data))'
                                        class="rounded-lg bg-[#6B0013] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#50000f]">Review</button>
                                <button type="button" onclick='openApprove(@json($data))'
                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">Approve</button>
                                <button type="button" onclick='openReject(@json($data))'
                                        class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">Reject</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center">
                            <p class="font-extrabold text-slate-700">{{ $totalWaiting ? 'No registrations match these filters' : 'No registrations waiting' }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $totalWaiting ? 'Try another search or barangay.' : ($approvalRequired ? 'New residents will appear here after they verify their email.' : 'Barangay approval is off, so new residents can sign in right away.') }}
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($pending->hasPages())
    <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        {{ $pending->links('vendor.pagination.resq-lipa') }}
    </div>
@endif

{{-- Review: details and photos. Photos load only when this opens. --}}
<div id="reviewModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 p-6">
            <div>
                <h2 class="text-xl font-black text-slate-900" id="reviewName"></h2>
                <p class="text-sm text-slate-500"><span id="reviewUsername"></span> &middot; <span id="reviewBarangay"></span></p>
            </div>
            <button type="button" onclick="closeReview()" class="cursor-pointer text-slate-400 transition hover:text-slate-600" aria-label="Close">{!! $closeIcon !!}</button>
        </div>
        <dl class="grid grid-cols-1 gap-4 border-b border-slate-100 p-6 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Email</dt><dd class="break-all text-slate-700" id="reviewEmail"></dd></div>
            <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Phone</dt><dd class="text-slate-700" id="reviewPhone"></dd></div>
            <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">ID presented</dt><dd class="text-slate-700" id="reviewIdType"></dd></div>
            <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Registered</dt><dd class="text-slate-700" id="reviewRegistered"></dd></div>
        </dl>
        <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-3">
            @foreach(['selfie' => 'Selfie', 'front' => 'Valid ID Front', 'back' => 'Valid ID Back'] as $slot => $label)
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">{{ $label }}</div>
                    <a id="reviewLink-{{ $slot }}" href="#" target="_blank" rel="noopener" class="hidden" title="Open full size">
                        <img id="reviewImg-{{ $slot }}" src="" alt="{{ $label }}" class="block h-64 w-full cursor-zoom-in bg-slate-50 object-contain transition hover:opacity-90">
                    </a>
                    <div id="reviewEmpty-{{ $slot }}" class="flex h-64 items-center justify-center font-semibold text-slate-400">Not uploaded</div>
                </div>
            @endforeach
        </div>
        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 p-6">
            <button type="button" onclick="closeReview()" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Close</button>
            <button type="button" onclick="closeReview(); openReject(current)" class="rounded-lg border border-red-200 bg-red-50 px-5 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100">Reject</button>
            <button type="button" onclick="closeReview(); openApprove(current)" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">Approve</button>
        </div>
    </div>
</div>

{{-- Approve confirmation --}}
<div id="approveModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
        <form id="approveForm" method="POST" action="" class="decision-form">
            @csrf
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-lg font-black text-slate-900">Approve registration</h2>
                <button type="button" onclick="closeModal('approveModal')" class="cursor-pointer text-slate-400 transition hover:text-slate-600" aria-label="Close">{!! $closeIcon !!}</button>
            </div>
            <p class="mb-6 text-slate-500">Approve <strong class="text-slate-800" id="approveName"></strong>? They will be emailed and can then sign in and report incidents.</p>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal('approveModal')" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" data-loading-text="Approving..." class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">Approve</button>
            </div>
        </form>
    </div>
</div>

{{-- Reject confirmation with the reason sent to the resident --}}
<div id="rejectModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <form id="rejectForm" method="POST" action="" class="decision-form">
            @csrf
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-lg font-black text-slate-900">Reject registration</h2>
                <button type="button" onclick="closeModal('rejectModal')" class="cursor-pointer text-slate-400 transition hover:text-slate-600" aria-label="Close">{!! $closeIcon !!}</button>
            </div>
            <p class="mb-4 text-slate-500">Reject and remove the registration of <strong class="text-slate-800" id="rejectName"></strong>? Their ID photos are deleted, and they can register again.</p>
            <label for="rejectReason" class="mb-2 block text-sm font-semibold text-slate-700">Reason <span class="text-red-500">*</span> <span class="font-normal text-slate-400">(emailed to the resident)</span></label>
            <textarea id="rejectReason" name="reason" rows="3" minlength="5" maxlength="500" required
                      placeholder="e.g. We could not confirm that you live in this barangay."
                      class="mb-6 w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"></textarea>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal('rejectModal')" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" data-loading-text="Rejecting..." class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">Reject and remove</button>
            </div>
        </form>
    </div>
</div>

<script>
    let current = null;

    function openModal(id) {
        const modal = document.getElementById(id);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        modal.classList.remove('flex');
        modal.classList.add('hidden');
        if (id === 'reviewModal') clearPhotos();
    }

    function openReview(data) {
        current = data;
        for (const [key, el] of Object.entries({ Name: 'name', Username: 'username', Barangay: 'barangay', Email: 'email', Phone: 'phone', IdType: 'idType', Registered: 'registered' })) {
            document.getElementById('review' + key).textContent = data[el];
        }
        ['selfie', 'front', 'back'].forEach((slot) => {
            const url = data[slot];
            document.getElementById('reviewImg-' + slot).src = url || '';
            const link = document.getElementById('reviewLink-' + slot);
            link.href = url || '#';
            link.classList.toggle('hidden', !url);
            document.getElementById('reviewEmpty-' + slot).classList.toggle('hidden', !!url);
        });
        openModal('reviewModal');
    }

    // Stop loading the photos once the modal closes.
    function clearPhotos() {
        ['selfie', 'front', 'back'].forEach((slot) => document.getElementById('reviewImg-' + slot).src = '');
    }

    function closeReview() {
        closeModal('reviewModal');
    }

    function openApprove(data) {
        current = data;
        document.getElementById('approveForm').action = data.approve;
        document.getElementById('approveName').textContent = data.name;
        openModal('approveModal');
    }

    function openReject(data) {
        current = data;
        document.getElementById('rejectForm').action = data.reject;
        document.getElementById('rejectName').textContent = data.name;
        document.getElementById('rejectReason').value = '';
        openModal('rejectModal');
        setTimeout(() => document.getElementById('rejectReason').focus(), 50);
    }

    // Spinner on the confirm button while the decision is saved.
    document.querySelectorAll('.decision-form').forEach((form) => {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) return;
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            button.innerHTML = '<span class="inline-flex items-center gap-2"><svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>' + button.dataset.loadingText + '</span>';
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach((modal) => {
        modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(modal.id); });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.flex').forEach((modal) => closeModal(modal.id));
    });
</script>

@endsection
