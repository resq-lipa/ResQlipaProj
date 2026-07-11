@extends('layouts.app')

@section('content')

@php
    $statusPill = function ($status) {
        return match ($status) {
            'active' => 'bg-emerald-100 text-emerald-700',
            'rejected' => 'bg-red-100 text-red-700',
            'pending' => 'bg-amber-100 text-amber-700',
            default => 'bg-slate-200 text-slate-600',
        };
    };
@endphp

<!-- Sticky Header -->
<div class="sticky top-0 z-20 -mx-8 bg-slate-100 px-8 pt-8 pb-5">

    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Resident Verification</h1>
            <p class="text-slate-500">Pending resident accounts awaiting document review</p>
        </div>
    </div>

    @if(session('success'))
        <div id="success-alert" class="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="document.getElementById('success-alert').remove()" class="text-emerald-500 transition hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <div class="flex flex-wrap items-center gap-5 text-sm text-slate-700">
            <span class="text-amber-600">Pending: <strong class="font-extrabold">{{ $stats['pending'] }}</strong></span>
            <span class="text-emerald-600">Approved: <strong class="font-extrabold">{{ $stats['approved'] }}</strong></span>
            <span class="text-red-600">Rejected: <strong class="font-extrabold">{{ $stats['rejected'] }}</strong></span>

            <div class="ml-auto flex items-center gap-4">
                <label class="flex cursor-pointer select-none items-center gap-2 whitespace-nowrap rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">
                    <input type="checkbox"  onchange="toggleShowVerified(this)" {{ $showVerified ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-[#6B0013] focus:ring-red-100">
                    Show Verified
                </label>

                <div class="flex items-center gap-2">
                    <label for="perPageSelect" class="text-xs font-semibold text-slate-500">Show</label>
                    <select id="perPageSelect" onchange="changePerPage(this.value)" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-semibold text-slate-600 focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <option value="5" {{ request('per_page', 10) == 5 ? 'selected' : '' }}>5</option>
                        <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-lg shadow-slate-200/60">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50 text-xs font-bold uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Resident</th>
                    <th class="px-5 py-3">Username</th>
                    <th class="px-5 py-3">Contact</th>
                    <th class="px-5 py-3">Barangay</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($pendingResidents as $resident)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 font-bold text-[#6B0013]">
                                    {{ strtoupper(substr($resident->full_name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-900">{{ $resident->full_name }}</div>
                                    <small class="text-slate-400">{{ $resident->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-slate-700">{{ $resident->username }}</td>
                        <td class="px-5 py-4">
                            <div class="text-slate-700">{{ $resident->email }}</div>
                            <small class="text-slate-400">{{ $resident->phone_number }}</small>
                        </td>
                        <td class="px-5 py-4 text-slate-700">{{ $resident->barangay }}</td>
                        <td class="px-5 py-4">
                            <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $statusPill($resident->account_status) }}">{{ ucfirst($resident->account_status) }}</span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if($resident->account_status === 'pending')
                                <button type="button" onclick="openModal('verifyResidentModal{{ $resident->id }}')" title="Verify resident" aria-label="Verify {{ $resident->full_name }}" class="ml-auto flex h-10 w-10 items-center justify-center rounded-xl bg-[#6B0013] text-white shadow-sm transition hover:bg-[#50000f]">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.82a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-16 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No residents found</h5>
                            <p class="text-slate-500">{{ $showVerified ? 'No verified or pending residents match this view.' : 'New resident registrations with pending status will appear here.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($pendingResidents->hasPages())
    <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        {{ $pendingResidents->links('vendor.pagination.resq-lipa') }}
    </div>
@endif

@foreach($pendingResidents as $resident)
    @php
        $rejectUrl = route('verification.reject', $resident);
        $approveUrl = route('verification.approve', $resident);
        $isPending = $resident->account_status === 'pending';
    @endphp
    <div id="verifyResidentModal{{ $resident->id }}" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
        <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">

            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-6">
                <div>
                    <h2 class="text-xl font-black text-slate-900">{{ $isPending ? 'Verify Resident' : 'Resident Details' }}</h2>
                    <p class="text-slate-500">{{ $resident->full_name }}</p>
                </div>
            </div>

            <div class="p-6">
                <div class="mb-6 grid grid-cols-2 gap-4">
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Full Name</span>
                        <strong class="block text-slate-900">{{ $resident->full_name }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Username</span>
                        <strong class="block text-slate-900">{{ $resident->username }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Email</span>
                        <strong class="block text-slate-900">{{ $resident->email }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Phone Number</span>
                        <strong class="block text-slate-900">{{ $resident->phone_number }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Barangay</span>
                        <strong class="block text-slate-900">{{ $resident->barangay }}</strong>
                    </div>
                    <div>
                        <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Account Status</span>
                        <span class="mt-0.5 inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $statusPill($resident->account_status) }}">{{ ucfirst($resident->account_status) }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">
                            <span>Selfie</span>
                        </div>
                        @if($resident->selfie_path)
                            <img src="{{ route('verification.document', [$resident, 'selfie']) }}" alt="Selfie of {{ $resident->full_name }}" onclick="openImageLightbox(this.src, 'Selfie — {{ $resident->full_name }}')" class="block h-80 w-full cursor-zoom-in bg-slate-50 object-contain transition hover:opacity-90">
                        @else
                            <div class="flex h-80 items-center justify-center font-semibold text-slate-400">No selfie uploaded</div>
                        @endif
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">
                            <span>Valid ID Front</span>
                        </div>
                        @if($resident->valid_id_front_path)
                            <img src="{{ route('verification.document', [$resident, 'id-front']) }}" alt="Valid ID front of {{ $resident->full_name }}" onclick="openImageLightbox(this.src, 'Valid ID Front — {{ $resident->full_name }}')" class="block h-80 w-full cursor-zoom-in bg-slate-50 object-contain transition hover:opacity-90">
                        @else
                            <div class="flex h-80 items-center justify-center font-semibold text-slate-400">No front ID uploaded</div>
                        @endif
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">
                            <span>Valid ID Back</span>
                        </div>
                        @if($resident->valid_id_back_path)
                            <img src="{{ route('verification.document', [$resident, 'id-back']) }}" alt="Valid ID back of {{ $resident->full_name }}" onclick="openImageLightbox(this.src, 'Valid ID Back — {{ $resident->full_name }}')" class="block h-80 w-full cursor-zoom-in bg-slate-50 object-contain transition hover:opacity-90">
                        @else
                            <div class="flex h-80 items-center justify-center font-semibold text-slate-400">No back ID uploaded</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 p-6">
                <button type="button" style="border-radius: 0.5rem;" onclick="closeModal('verifyResidentModal{{ $resident->id }}')" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Close
                </button>

                @if($isPending)
                    <button type="button" data-action="{{ $rejectUrl }}" data-title="Reject resident" data-message="Reject this resident registration?" data-method="POST" data-confirm-class="bg-red-600 hover:bg-red-700" data-loading-text="Rejecting..." style="border-radius: 0.5rem;"
                        onclick="openConfirmModalFromButton(this)" class="rounded-xl border border-red-200 px-5 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50" >
                        Reject
                    </button>
                    <button type="button" data-action="{{ $approveUrl }}" data-title="Approve resident" data-message="Approve this resident account?" data-method="POST" data-confirm-class="bg-[#6B0013] hover:bg-[#50000f]" data-loading-text="Approving..." style="border-radius: 0.5rem;"
                        onclick="openConfirmModalFromButton(this)" class="appearance-none rounded-xl bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]">
                        Approve
                    </button>
                @endif
            </div>
        </div>
    </div>
@endforeach

<!-- Shared confirm-action modal (used for Approve / Reject) -->
<div id="confirmActionModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
        <form id="confirmActionForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="confirmActionMethod" value="POST">

            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 id="confirmActionTitle" class="text-lg font-black text-slate-900">Confirm action</h2>
                <button type="button" onclick="closeModal('confirmActionModal')" class="text-slate-400 transition hover:text-slate-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>
            <p id="confirmActionMessage" class="mb-6 text-slate-500">Are you sure?</p>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal('confirmActionModal')" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" id="confirmActionSubmit" data-loading-text="Processing..." class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                    <span class="inline-flex items-center gap-2">
                        <svg class="confirm-spinner hidden h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span class="confirm-text">Confirm</span>
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Shared image lightbox modal -->
<div id="imageLightboxModal" class="modal-backdrop fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm">
    <button type="button" onclick="closeModal('imageLightboxModal')" class="absolute right-6 top-6 text-white/80 transition hover:text-white">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-8 w-8">
            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
        </svg>
    </button>

    <div class="max-h-[90vh] w-full max-w-5xl">
        <p id="imageLightboxLabel" class="mb-3 text-center text-sm font-semibold text-white/80"></p>
        <img id="imageLightboxImg" src="" alt="" class="mx-auto block max-h-[85vh] w-auto rounded-xl object-contain shadow-2xl">
    </div>
</div>

<script>
    function openModal(id) {
        const modal = document.getElementById(id);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        modal.classList.remove('flex');
        modal.classList.add('hidden');
    }

    function openConfirmModal(action, title, message, method, confirmClass, loadingText) {
        document.getElementById('confirmActionForm').action = action;
        document.getElementById('confirmActionTitle').textContent = title;
        document.getElementById('confirmActionMessage').textContent = message;
        document.getElementById('confirmActionMethod').value = method;
        document.getElementById('confirmActionSubmit').className =
            'rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition ' + confirmClass;
        document.getElementById('confirmActionSubmit').dataset.loadingText = loadingText || 'Processing...';
        openModal('confirmActionModal');
    }

    function openConfirmModalFromButton(button) {
        openConfirmModal(
            button.getAttribute('data-action'),
            button.getAttribute('data-title'),
            button.getAttribute('data-message'),
            button.getAttribute('data-method'),
            button.getAttribute('data-confirm-class'),
            button.getAttribute('data-loading-text')
        );
    }

    document.getElementById('confirmActionForm').addEventListener('submit', function () {
        const btn = document.getElementById('confirmActionSubmit');

        btn.disabled = true;
        btn.style.cursor = 'wait';

        document.documentElement.style.cursor = 'wait';
        document.body.style.cursor = 'wait';

        btn.querySelector('.confirm-spinner').classList.remove('hidden');
        btn.querySelector('.confirm-text').textContent = btn.dataset.loadingText;
    });

    function openImageLightbox(src, label) {
        document.getElementById('imageLightboxImg').src = src;
        document.getElementById('imageLightboxImg').alt = label;
        document.getElementById('imageLightboxLabel').textContent = label;
        openModal('imageLightboxModal');
    }

    function toggleShowVerified(checkbox) {
        const url = new URL(window.location.href);
        if (checkbox.checked) {
            url.searchParams.set('show_verified', '1');
        } else {
            url.searchParams.delete('show_verified');
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    function changePerPage(value) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', value);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    document.querySelectorAll('.modal-backdrop').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal(modal.id);
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.flex').forEach(function (modal) {
                closeModal(modal.id);
            });
        }
    });
</script>

@endsection