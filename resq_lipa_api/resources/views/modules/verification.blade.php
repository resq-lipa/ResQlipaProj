@extends('layouts.app')

@section('content')

<div class="mb-6 flex items-start justify-between gap-4 pt-8">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Resident Verification</h1>
        <p class="text-slate-500">Pending resident accounts awaiting document review</p>
    </div>
    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-red-50 px-4 py-2 text-sm font-bold text-[#6B0013]">{{ $pendingResidents->count() }} Pending</span>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-lg shadow-slate-200/60">

    @if(session('success'))
        <div id="success-alert" class="m-4 mb-0 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="document.getElementById('success-alert').remove()" class="text-emerald-500 transition hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-slate-100">
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Resident</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Username</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Contact</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Barangay</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Status</th>
                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendingResidents as $resident)
                    <tr class="border-b border-slate-100 last:border-b-0">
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
                            <span class="whitespace-nowrap rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">{{ ucfirst($resident->account_status) }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <button
                                type="button"
                                onclick="openModal('verifyResidentModal{{ $resident->id }}')"
                                title="Verify resident"
                                aria-label="Verify {{ $resident->full_name }}"
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#6B0013] text-white shadow-sm transition hover:bg-[#50000f]"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.82a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-16 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No pending residents</h5>
                            <p class="text-slate-500">New resident registrations with pending status will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($pendingResidents as $resident)
    @php
        $rejectUrl = route('verification.reject', $resident);
        $approveUrl = route('verification.approve', $resident);
    @endphp
    <div id="verifyResidentModal{{ $resident->id }}" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
        <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">

            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-6">
                <div>
                    <h2 class="text-xl font-black text-slate-900">Verify Resident</h2>
                    <p class="text-slate-500">{{ $resident->full_name }}</p>
                </div>
                <button type="button" onclick="closeModal('verifyResidentModal{{ $resident->id }}')" class="text-slate-400 transition hover:text-slate-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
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
                        <strong class="block text-slate-900">{{ ucfirst($resident->account_status) }}</strong>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">
                            <span>Selfie</span>
                        </div>
                        @if($resident->selfie_path)
                            <img src="{{ route('verification.document', [$resident, 'selfie']) }}" alt="Selfie of {{ $resident->full_name }}" class="block h-80 w-full bg-slate-50 object-contain">
                        @else
                            <div class="flex h-80 items-center justify-center font-semibold text-slate-400">No selfie uploaded</div>
                        @endif
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">
                            <span>Valid ID Front</span>
                        </div>
                        @if($resident->valid_id_front_path)
                            <img src="{{ route('verification.document', [$resident, 'id-front']) }}" alt="Valid ID front of {{ $resident->full_name }}" class="block h-80 w-full bg-slate-50 object-contain">
                        @else
                            <div class="flex h-80 items-center justify-center font-semibold text-slate-400">No front ID uploaded</div>
                        @endif
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">
                            <span>Valid ID Back</span>
                        </div>
                        @if($resident->valid_id_back_path)
                            <img src="{{ route('verification.document', [$resident, 'id-back']) }}" alt="Valid ID back of {{ $resident->full_name }}" class="block h-80 w-full bg-slate-50 object-contain">
                        @else
                            <div class="flex h-80 items-center justify-center font-semibold text-slate-400">No back ID uploaded</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 p-6">
                <button type="button" onclick="closeModal('verifyResidentModal{{ $resident->id }}')" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Close
                </button>
                <button
                    type="button"
                    data-action="{{ $rejectUrl }}"
                    data-title="Reject resident"
                    data-message="Reject this resident registration?"
                    data-method="POST"
                    data-confirm-class="bg-red-600 hover:bg-red-700"
                    onclick="openConfirmModalFromButton(this)"
                    class="rounded-xl border border-red-200 px-5 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                >
                    Reject
                </button>
                <button
                    type="button"
                    data-action="{{ $approveUrl }}"
                    data-title="Approve resident"
                    data-message="Approve this resident account?"
                    data-method="POST"
                    data-confirm-class="bg-[#6B0013] hover:bg-[#50000f]"
                    style="border-radius: 0.5rem;"
                    onclick="openConfirmModalFromButton(this)"
                    class="appearance-none rounded-xl bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]"
                >
                    Approve
                </button>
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
                <button type="submit" id="confirmActionSubmit" class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">Confirm</button>
            </div>
        </form>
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

    function openConfirmModal(action, title, message, method, confirmClass) {
        document.getElementById('confirmActionForm').action = action;
        document.getElementById('confirmActionTitle').textContent = title;
        document.getElementById('confirmActionMessage').textContent = message;
        document.getElementById('confirmActionMethod').value = method;
        document.getElementById('confirmActionSubmit').className =
            'rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition ' + confirmClass;
        openModal('confirmActionModal');
    }

    function openConfirmModalFromButton(button) {
        openConfirmModal(
            button.getAttribute('data-action'),
            button.getAttribute('data-title'),
            button.getAttribute('data-message'),
            button.getAttribute('data-method'),
            button.getAttribute('data-confirm-class')
        );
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