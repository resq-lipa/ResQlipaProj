@extends('layouts.app')

@section('content')

@php
    $statusPill = function ($status) {
        return match ($status) {
            'active' => 'bg-emerald-100 text-emerald-700',
            'inactive' => 'bg-slate-200 text-slate-600',
            'suspended' => 'bg-amber-100 text-amber-700',
            'pending' => 'bg-sky-100 text-sky-700',
            'rejected' => 'bg-red-100 text-red-700',
            default => 'bg-slate-200 text-slate-600',
        };
    };
@endphp

<!-- Sticky Header -->
<div class="sticky top-0 z-20 -mx-4 bg-slate-100 px-4 pt-5 pb-4 max-lg:static lg:-mx-8 lg:px-8 lg:pt-8 lg:pb-5">

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">User Accounts</h1>
            <p class="text-slate-500">Manage and monitor User Accounts for ResQ-Lipa</p>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-3">
            @php $idChecks = \App\Models\AppSetting::bool(\App\Models\AppSetting::ID_VERIFICATION, true); @endphp
            <form method="POST" action="/settings/id-verification" class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3.5 py-2 shadow-sm"
                  title="When on, the app checks each new resident's selfie (one face, eyes open, facing the camera) and ID (a face, ID text, the typed name) before they can register. Turn off to test with any photos.">
                @csrf
                <input type="hidden" name="enabled" value="{{ $idChecks ? 0 : 1 }}">
                <span class="text-sm">
                    <span class="block font-bold text-slate-700">Verify IDs automatically</span>
                    <span class="block text-xs {{ $idChecks ? 'text-emerald-600' : 'text-amber-600' }}">{{ $idChecks ? 'On: selfie and ID are checked' : 'Off: any photos accepted (testing)' }}</span>
                </span>
                <button type="submit" role="switch" aria-checked="{{ $idChecks ? 'true' : 'false' }}" aria-label="Verify IDs automatically"
                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition {{ $idChecks ? 'bg-emerald-500' : 'bg-slate-300' }}">
                    <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $idChecks ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                </button>
            </form>
            <button type="button" onclick="openModal('userModal')" style="border-radius: 0.5rem;" class="appearance-none rounded-lg cursor-pointer bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
                Add User
            </button>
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

    @if($errors->any())
        <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <!-- Filters -->
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <form method="GET" action="/users" id="filterForm" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="relative min-w-60 flex-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input
                    type="text"
                    name="search"
                    class="w-full rounded-lg border border-slate-300 py-2.5 pl-11 pr-4 text-sm text-slate-700 shadow-sm transition focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                    placeholder="Search by name, username, or email..."
                    value="{{ request('search') }}"
                >
            </div>

            <select name="role" onchange="document.getElementById('filterForm').submit()" class="min-w-37.5 flex-1 rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                <option value="">All Roles</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="official" {{ request('role') == 'official' ? 'selected' : '' }}>Govt. Official</option>
                <option value="resident" {{ request('role') == 'resident' ? 'selected' : '' }}>Resident</option>
            </select>

            <select name="status" onchange="document.getElementById('filterForm').submit()" class="min-w-37.5 flex-1 rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending approval</option>
                <!-- <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option> -->
            </select>

            <label class="flex cursor-pointer select-none items-center gap-2 whitespace-nowrap rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">
                <input type="checkbox" name="include_residents" value="1" onchange="document.getElementById('filterForm').submit()" {{ $includeResidents ? 'checked' : '' }} class="h-4 w-4 rounded cursor-pointer border-slate-300 text-[#6B0013] focus:ring-red-100">
                Show Residents
            </label>

            <a href="/users" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 {{ request('role') || request('status') || request('search') ? '' : 'pointer-events-none opacity-40' }}">
                Clear
            </a>
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-5 text-sm text-slate-700">
            <span>Total: <strong class="font-extrabold">{{ $stats['total'] }}</strong> users</span>
            <span class="text-emerald-600">Active: <strong class="font-extrabold">{{ $stats['active'] }}</strong></span>
            <span class="text-violet-600">Admins: <strong class="font-extrabold">{{ $stats['admins'] }}</strong></span>
            <span class="text-blue-600">Officials: <strong class="font-extrabold">{{ $stats['officials'] }}</strong></span>
            {{-- <span class="text-red-600">Rejected: <strong class="font-extrabold">{{ $stats['rejected'] }}</strong></span> --}} <!-- Removed rejected count display -->

            <div class="ml-auto flex items-center gap-4">
                <div class="flex items-center gap-2">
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

                <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-100 p-1">
                    <button type="button" id="cardViewBtn" onclick="switchView('card')" class="view-toggle-btn rounded-md px-3 py-1.5 text-xs font-bold transition">
                        <span class="inline-flex cursor-pointer items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                <path d="M4 4h5v5H4V4zm7 0h5v5h-5V4zM4 11h5v5H4v-5zm7 0h5v5h-5v-5z" />
                            </svg>
                            Cards
                        </span>
                    </button>
                    <button type="button" id="tableViewBtn" onclick="switchView('table')" class="view-toggle-btn rounded-md px-3 py-1.5 text-xs font-bold transition">
                        <span class="inline-flex cursor-pointer items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75z" clip-rule="evenodd" />
                            </svg>
                            Table
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- JavaScript for search input debounce -->
<script>
    let searchTimeout;
    document.querySelector('input[name="search"]').addEventListener('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => document.getElementById('filterForm').submit(), 500);
    });
</script>

<!-- Loading Spinner for Records -->
<div id="recordsLoading" class="hidden items-center justify-center py-16">
    <svg class="h-8 w-8 animate-spin text-[#6B0013]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
    </svg>
</div>

<!-- Card View -->
<div id="cardView" class="grid grid-cols-1 gap-5 md:grid-cols-2">
    @forelse($users as $user)
        @php
            $displayUsername = $user->account_status == 'rejected' ? ($user->original_username ?: $user->username) : $user->username;
            $displayEmail = $user->account_status == 'rejected' ? ($user->original_email ?: $user->email) : $user->email;
        @endphp

        <!-- Card for each user -->
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
            <div class="mb-4 flex items-start justify-between gap-4">
                <div class="flex min-w-0 gap-3.5">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-xl font-black text-[#6B0013]">
                        {{ strtoupper(substr($user->full_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="truncate text-lg font-black text-slate-900">{{ $user->full_name }}</h2>
                        <div class="font-semibold text-slate-500">{{ ucfirst($user->role) }}</div>
                        <div class="truncate text-sm text-slate-400 {{ $user->account_status == 'rejected' ? 'text-slate-300 line-through' : '' }}">
                            {{ '@' . $displayUsername }}
                        </div>
                    </div>
                </div>
                <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $statusPill($user->account_status) }}">{{ ucfirst($user->account_status) }}</span>
            </div>

            <div class="grid grid-cols-[1.3fr_0.8fr_0.9fr] gap-3 border-y border-slate-100 py-4 text-sm">
                <div class="min-w-0">
                    <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Email</span>
                    <strong class="block truncate font-semibold text-slate-900 {{ $user->account_status == 'rejected' ? 'text-slate-400 line-through' : '' }}">{{ $displayEmail }}</strong>
                </div>
                <div class="min-w-0">
                    <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Phone</span>
                    <strong class="block truncate font-semibold text-slate-900">{{ $user->phone_number ?: 'N/A' }}</strong>
                </div>
                <div class="min-w-0">
                    <span class="mb-1 block text-xs font-bold uppercase text-slate-400">Barangay</span>
                    <strong class="block truncate font-semibold text-slate-900">{{ $user->barangay ?: 'N/A' }}</strong>
                </div>
            </div>

            @if($user->role !== 'resident')
                <div class="mt-4 grid grid-cols-3 gap-2">
                    <button type="button" onclick="openModal('editUserModal{{ $user->id }}')" class="rounded-lg border cursor-pointer border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        Edit
                    </button>
                    @if($user->id !== session('user_id'))
                        <button type="button" onclick="openStatusModal('{{ $user->id }}', '{{ $user->account_status }}')" class="rounded-lg border cursor-pointer border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                            Status
                        </button>
                        <button type="button" onclick="openConfirmModal('/users/{{ $user->id }}', 'Delete user', 'Delete this user?', 'DELETE', 'bg-red-600 hover:bg-red-700')"  class="rounded-lg border cursor-pointer border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100">
                            Delete
                        </button>
                    @endif
                </div>
            @else
                <div class="mt-4 grid {{ $user->account_status === 'rejected' ? 'grid-cols-2' : 'grid-cols-3' }} gap-2">
                    <button type="button" onclick="openIdModal(this)" data-name="{{ $user->full_name }}" data-id-type="{{ $user->valid_id_type ?: 'Not specified' }}" data-selfie="{{ $user->selfie_path ? route('users.document', [$user, 'selfie']) : '' }}" data-front="{{ $user->valid_id_front_path ? route('users.document', [$user, 'id-front']) : '' }}" data-back="{{ $user->valid_id_back_path ? route('users.document', [$user, 'id-back']) : '' }}" class="rounded-lg border cursor-pointer border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        View ID
                    </button>
                    @if($user->account_status !== 'rejected')
                        <button type="button" onclick="openStatusModal('{{ $user->id }}', '{{ $user->account_status }}')" class="rounded-lg border cursor-pointer border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                            Status
                        </button>
                    @endif
                    <button type="button" onclick="openConfirmModal('/users/{{ $user->id }}', 'Delete resident account', 'Permanently delete this resident? Their ID photos are removed. Their reports stay on record without their name or contact.', 'DELETE', 'bg-red-600 hover:bg-red-700')" class="rounded-lg border cursor-pointer border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100">
                        Delete
                    </button>
                </div>
            @endif
        </div>
    @empty
        <!-- No records message -->
        <div class="col-span-full rounded-2xl border border-slate-100 bg-white p-12 text-center shadow-lg shadow-slate-200/60">
            <h5 class="mb-1 font-extrabold text-slate-700">No users found</h5>
            <p class="text-slate-500">Try adjusting your filters or add a new user account.</p>
        </div>
    @endforelse
</div>

<!-- Table View -->
<div id="tableView" class="hidden overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-lg shadow-slate-200/60">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-200 text-xs font-bold uppercase text-slate-500">
                <tr class="divide-x divide-slate-100">
                    <th class="px-5 py-3">Name</th>
                    <th class="px-5 py-3">Role</th>
                    <th class="px-5 py-3">Email</th>
                    <th class="px-5 py-3">Phone</th>
                    <th class="px-5 py-3">Barangay</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="w-px whitespace-nowrap px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $user)
                    @php
                        $displayUsername = $user->account_status == 'rejected' ? ($user->original_username ?: $user->username) : $user->username;
                        $displayEmail = $user->account_status == 'rejected' ? ($user->original_email ?: $user->email) : $user->email;
                    @endphp
                    <tr class="divide-x divide-slate-100 hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-sm font-black text-[#6B0013]">
                                    {{ strtoupper(substr($user->full_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-900">{{ $user->full_name }}</div>
                                    <div class="truncate text-xs text-slate-400 {{ $user->account_status == 'rejected' ? 'line-through' : '' }}">{{ '@' . $displayUsername }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-slate-600">{{ ucfirst($user->role) }}</td>
                        <td class="px-5 py-3 text-slate-600 {{ $user->account_status == 'rejected' ? 'text-slate-400 line-through' : '' }}">{{ $displayEmail }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $user->phone_number ?: 'N/A' }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $user->barangay ?: 'N/A' }}</td>
                        <td class="px-5 py-3">
                            <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $statusPill($user->account_status) }}">{{ ucfirst($user->account_status) }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3">
                            <div class="flex justify-end gap-2">
                                @if($user->role !== 'resident')
                                    <button type="button" onclick="openModal('editUserModal{{ $user->id }}')" class="rounded-lg border cursor-pointer border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                        Edit
                                    </button>
                                    @if($user->id !== session('user_id'))
                                        <button type="button" onclick="openStatusModal('{{ $user->id }}', '{{ $user->account_status }}')" class="rounded-lg border cursor-pointer border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100">
                                            Status
                                        </button>
                                        <button type="button" onclick="openConfirmModal('/users/{{ $user->id }}', 'Delete user', 'Delete this user?', 'DELETE', 'bg-red-600 hover:bg-red-700')" class="rounded-lg border cursor-pointer border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">Delete</button>
                                    @endif
                                @else
                                    <button type="button" onclick="openIdModal(this)" data-name="{{ $user->full_name }}" data-id-type="{{ $user->valid_id_type ?: 'Not specified' }}" data-selfie="{{ $user->selfie_path ? route('users.document', [$user, 'selfie']) : '' }}" data-front="{{ $user->valid_id_front_path ? route('users.document', [$user, 'id-front']) : '' }}" data-back="{{ $user->valid_id_back_path ? route('users.document', [$user, 'id-back']) : '' }}" class="rounded-lg border cursor-pointer border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">View ID</button>
                                    @if($user->account_status !== 'rejected')
                                        <button type="button" onclick="openStatusModal('{{ $user->id }}', '{{ $user->account_status }}')" class="rounded-lg border cursor-pointer border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100">Status</button>
                                    @endif
                                    <button type="button" onclick="openConfirmModal('/users/{{ $user->id }}', 'Delete resident account', 'Permanently delete this resident? Their ID photos are removed. Their reports stay on record without their name or contact.', 'DELETE', 'bg-red-600 hover:bg-red-700')" class="rounded-lg border cursor-pointer border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">Delete</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-500">No users found. Try adjusting your filters or add a new user account.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($users->hasPages())
    <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        {{ $users->links('vendor.pagination.resq-lipa') }}
    </div>
@endif

<!-- Add user modal -->
<div id="userModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-6">
            <div>
                <h2 class="text-xl font-black text-slate-900">Add User Account</h2>
                <p class="text-slate-500">Create a web or resident account record</p>
            </div>
            <button type="button" onclick="closeModal('userModal')" class="text-slate-400 transition hover:text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>

        <form method="POST" action="/users">
            @csrf

            <!-- Hidden input to set account status to 'active' for new users -->
            <input type="hidden" name="account_status" value="active"> 

            <!-- Form fields for user details -->
            <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="full_name" placeholder="e.g. Juan Dela Cruz" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Username <span class="text-red-500">*</span></label>
                    <input type="text" name="username" placeholder="e.g. juandelacruz" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Email <span class="text-red-500">*</span></label>
                    <input type="email" name="email" placeholder="e.g. juandelacruz@example.com" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Phone Number</label>
                    <input type="tel" name="phone_number" inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" title="11-digit mobile number starting with 09, numbers only (e.g. 09123456789)" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 11)" placeholder="e.g. 09123456789" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Assigned Barangay</span></label>
                    <select name="barangay" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <option value="">Select barangay</option>
                        @foreach(\App\Services\BarangayRoutingService::namesForSelect() as $barangay)
                            <option value="{{ $barangay }}" {{ old('barangay') === $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Role <span class="text-red-500">*</span></label>
                    <select name="role" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <option value="official" selected>Govt. Official</option>
                        <option value="admin">Admin</option>
                        <!-- <option value="resident">Resident</option> Admins don't add residents--> 
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">
                        Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" placeholder="Min. 8 characters" required class="w-full rounded-lg border border-slate-300 px-4 py-2.5 pr-11 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <button type="button" onclick="togglePassword(this)" class="absolute cursor-pointer inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5 eye-closed" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.477 10.488A3 3 0 0012 15a3 3 0 002.512-1.477M9.88 5.09A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.293 5.135M6.228 6.228A9.956 9.956 0 002.458 12a9.966 9.966 0 003.087 4.568"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">
                        Confirm Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="confirmPassword" name="confirm_password" placeholder="Re-enter password" required class="w-full rounded-lg border border-slate-300 px-4 py-2.5 pr-11 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <button type="button" onclick="togglePassword(this)" class="absolute cursor-pointer inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5 eye-closed" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.477 10.488A3 3 0 0012 15a3 3 0 002.512-1.477M9.88 5.09A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.293 5.135M6.228 6.228A9.956 9.956 0 002.458 12a9.966 9.966 0 003.087 4.568"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 p-6">
                <button type="button" onclick="closeModal('userModal')" class="rounded-lg border cursor-pointer border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button id="saveUserBtn" type="submit" data-loading-text="Creating..." style="border-radius: 0.5rem;" class="appearance-none rounded-lg cursor-pointer bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]">Save</button>
            </div>
        </form>
    </div>
</div>

@foreach($users as $user)
    <!-- Edit user modal -->
    <div id="editUserModal{{ $user->id }}" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
        <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
            <form action="/users/{{ $user->id }}" method="POST">
                @csrf
                @method('PUT')

                <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-6">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">Edit User</h2>
                        <p class="text-slate-500">{{ $user->full_name }}</p>
                    </div>
                    <button type="button" onclick="closeModal('editUserModal{{ $user->id }}')" class="text-slate-400 transition hover:text-slate-600">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" name="full_name" value="{{ $user->full_name }}" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Username <span class="text-red-500">*</span></label>
                        <input type="text" name="username" value="{{ $user->username }}" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" value="{{ $user->email }}" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Phone Number</label>
                        <input type="tel" name="phone_number" inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" title="11-digit mobile number starting with 09, numbers only (e.g. 09123456789)" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 11)" placeholder="e.g. 09123456789" value="{{ preg_replace('/^\+63/', '0', (string) $user->phone_number) }}" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Assigned Barangay</label>
                        <select name="barangay" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                            <option value="">Select barangay</option>
                            @foreach(\App\Services\BarangayRoutingService::namesForSelect() as $barangay)
                                <option value="{{ $barangay }}" {{ $user->barangay === $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Role</label>
                        @php $roleLocked = $user->role === 'official' || $user->id === session('user_id'); @endphp
                        <select
                            name="role"
                            @if($roleLocked) disabled @endif
                            class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100 {{ $roleLocked ? 'cursor-not-allowed bg-slate-50 text-slate-400' : '' }}"
                        >
                            <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="official" {{ $user->role == 'official' ? 'selected' : '' }}>Govt. Official</option>
                            <!-- <option value="resident" {{ $user->role == 'resident' ? 'selected' : '' }}>Resident</option> -->
                        </select>
                        @if($roleLocked)
                            <input type="hidden" name="role" value="{{ $user->role }}">
                            <p class="mt-1 text-xs text-slate-400">Role cannot be changed for this account.</p>
                        @endif
                    </div>
                    <div class="sm:col-span-2">
                        <hr class="mb-3 border-slate-100">
                        <p class="mb-2 text-sm text-slate-400">Leave blank to keep current password</p>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">New Password</label>
                        <div class="relative">
                            <input type="password" id="newPassword" name="password" placeholder="Min. 8 characters" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 pr-11 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                            <button type="button" onclick="togglePassword(this)" class="absolute cursor-pointer inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5 eye-closed" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.477 10.488A3 3 0 0012 15a3 3 0 002.512-1.477M9.88 5.09A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.293 5.135M6.228 6.228A9.956 9.956 0 002.458 12a9.966 9.966 0 003.087 4.568"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Confirm New Password</label>
                        <div class="relative">
                            <input type="password" id="confirmPassword" name="confirm_password" placeholder="Repeat new password" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 pr-11 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                            <button type="button" onclick="togglePassword(this)" class="absolute cursor-pointer inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5 eye-closed" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.477 10.488A3 3 0 0012 15a3 3 0 002.512-1.477M9.88 5.09A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.293 5.135M6.228 6.228A9.956 9.956 0 002.458 12a9.966 9.966 0 003.087 4.568"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 border-t border-slate-100 p-6">
                    <button type="button" onclick="closeModal('editUserModal{{ $user->id }}')" class="rounded-lg border cursor-pointer border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                    <button type="submit" data-loading-text="Updating..." style="border-radius: 0.5rem;" class="updateUserBtn appearance-none rounded-lg cursor-pointer bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]">Update</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<!-- Shared confirm-action modal (used for Delete) -->
<div id="confirmActionModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
        <form id="confirmActionForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="confirmActionMethod" value="POST">

            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 id="confirmActionTitle" class="text-lg font-black text-slate-900">Confirm action</h2>
                <button type="button" onclick="closeModal('confirmActionModal')" class="text-slate-400 cursor-pointer transition hover:text-slate-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>
            <p id="confirmActionMessage" class="mb-6 text-slate-500">Are you sure?</p>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal('confirmActionModal')" class="rounded-lg border cursor-pointer border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" id="confirmActionSubmit" data-loading-text="Deleting..." class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                    <span class="inline-flex items-center gap-2 cursor-pointer">
                        <svg class="confirm-spinner hidden h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"> </circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"> </path> 
                        </svg> 
                        <span class="confirm-text">Confirm</span>
                    </span> 
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Status change modal -->
<!-- Resident ID documents (images load only when the modal is opened) -->
<div id="residentIdModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 p-6">
            <div>
                <h2 class="text-xl font-black text-slate-900">Resident ID</h2>
                <p class="text-sm text-slate-500"><span id="residentIdName"></span> &middot; <span id="residentIdType"></span></p>
            </div>
            <button type="button" onclick="closeIdModal()" class="cursor-pointer text-slate-400 transition hover:text-slate-600" aria-label="Close">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-3">
            @foreach(['selfie' => 'Selfie', 'front' => 'Valid ID Front', 'back' => 'Valid ID Back'] as $slot => $label)
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    <div class="border-b border-slate-200 bg-white px-3.5 py-3 text-sm font-bold text-slate-700">{{ $label }}</div>
                    <a id="residentIdLink-{{ $slot }}" href="#" target="_blank" rel="noopener" class="hidden" title="Open full size">
                        <img id="residentIdImg-{{ $slot }}" src="" alt="{{ $label }}" class="block h-72 w-full cursor-zoom-in bg-slate-50 object-contain transition hover:opacity-90">
                    </a>
                    <div id="residentIdEmpty-{{ $slot }}" class="flex h-72 items-center justify-center font-semibold text-slate-400">Not uploaded</div>
                </div>
            @endforeach
        </div>
        <div class="flex justify-end border-t border-slate-100 p-6">
            <button type="button" onclick="closeIdModal()" class="rounded-lg border cursor-pointer border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Close</button>
        </div>
    </div>
</div>

<div id="statusModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
        <form id="statusForm" method="POST" action="">
            @csrf
            @method('PATCH')

            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-lg font-black text-slate-900">Change Account Status</h2>
                <button type="button" onclick="closeModal('statusModal')" class="text-slate-400 cursor-pointer transition hover:text-slate-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <label class="mb-3 block text-sm font-semibold text-slate-700">
                Select New Status
            </label>

            <input type="hidden" name="account_status" id="statusSelect">

            <div class="mb-6 space-y-3">

                <button type="button" data-status="active" class="status-option cursor-pointer flex w-full items-start gap-3 rounded-xl border border-slate-200 p-4 text-left transition hover:border-emerald-400">
                    <div class="mt-0.5 h-3 w-3 rounded-full bg-emerald-500"></div>
                    <div>
                        <div class="font-bold text-slate-900">Active</div>
                        <div class="text-sm text-slate-500">
                            User can sign in and access the application.
                        </div>
                    </div>
                </button>

                <button type="button" data-status="inactive" class="status-option cursor-pointer flex w-full items-start gap-3 rounded-xl border border-slate-200 p-4 text-left transition hover:border-slate-400">
                    <div class="mt-0.5 h-3 w-3 rounded-full bg-slate-400"></div>
                    <div>
                        <div class="font-bold text-slate-900">Inactive</div>
                        <div class="text-sm text-slate-500">
                            User cannot sign in until reactivated.
                        </div>
                    </div>
                </button>

                <button type="button" data-status="suspended" class="status-option cursor-pointer flex w-full items-start gap-3 rounded-xl border border-slate-200 p-4 text-left transition hover:border-amber-400">
                    <div class="mt-0.5 h-3 w-3 rounded-full bg-amber-500"></div>
                    <div>
                        <div class="font-bold text-slate-900">Suspended</div>
                        <div class="text-sm text-slate-500">
                            Temporarily blocks the account from signing in.
                        </div>
                    </div>
                </button>

            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal('statusModal')" class="rounded-lg border cursor-pointer border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button id="statusSubmitBtn" type="submit" data-loading-text="Updating..." class="appearance-none rounded-lg cursor-pointer bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]">
                    <span class="inline-flex items-center gap-2">
                        <svg class="status-spinner hidden h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"> </circle>
                            <path class="opacity-75" ill="currentColor" d="M4 12a8 8 0 018-8v8H4z"> </path>
                        </svg>
                        <span class="status-text">Update Status</span>
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openIdModal(button) {
        const data = button.dataset;
        document.getElementById('residentIdName').textContent = data.name;
        document.getElementById('residentIdType').textContent = data.idType;
        ['selfie', 'front', 'back'].forEach(slot => {
            const url = data[slot];
            const link = document.getElementById('residentIdLink-' + slot);
            document.getElementById('residentIdImg-' + slot).src = url || '';
            link.href = url || '#';
            link.classList.toggle('hidden', !url);
            document.getElementById('residentIdEmpty-' + slot).classList.toggle('hidden', !!url);
        });
        openModal('residentIdModal');
    }

    function closeIdModal() {
        closeModal('residentIdModal');
        ['selfie', 'front', 'back'].forEach(slot => document.getElementById('residentIdImg-' + slot).src = '');
    }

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
            'rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition ' + confirmClass;
        openModal('confirmActionModal');
    }

    // Status change modal
    function openStatusModal(userId, currentStatus) {
        document.getElementById('statusForm').action = '/users/' + userId + '/status';
        document.getElementById('statusSelect').value = currentStatus;
        document.querySelectorAll('.status-option').forEach(option => {
            option.classList.remove('border-[#6B0013]', 'bg-red-50', 'ring-2', 'ring-red-100' );
            if (option.dataset.status === currentStatus) {
                option.classList.add( 'border-[#6B0013]', 'bg-red-50', 'ring-2', 'ring-red-100' );
            }
        });
        openModal('statusModal');
    }

    // Handle status change modal interactions
    document.querySelectorAll('.status-option').forEach(option => {
        option.addEventListener('click', function () {
            document.getElementById('statusSelect').value =
                this.dataset.status;
            document.querySelectorAll('.status-option').forEach(btn => {
                btn.classList.remove('border-[#6B0013]', 'bg-red-50', 'ring-2', 'ring-red-100');
            });
            this.classList.add('border-[#6B0013]', 'bg-red-50', 'ring-2', 'ring-red-100');
        });
    });

    // Handle status change form submission
    document.getElementById('statusForm').addEventListener('submit', function () {
        const btn = document.getElementById('statusSubmitBtn');
        btn.disabled = true;
        btn.style.cursor = 'wait';

        window.showBusy();

        btn.querySelector('.status-spinner').classList.remove('hidden');
        btn.querySelector('.status-text').textContent =
            btn.dataset.loadingText || 'Updating...';
    });

    // Form validation and submission handling (password matching, password strength, and disabling submit button)
    document.querySelectorAll('form').forEach(function (form) {
        const pw = form.querySelector('[name="password"]');
        const cpw = form.querySelector('[name="confirm_password"]');
        if (!pw || !cpw) return;

        const isAddForm = form.closest('#userModal') !== null;

        form.addEventListener('submit', function (e) {
            if (!isAddForm && pw.value === '' && cpw.value === '') {
                cpw.setCustomValidity('');
            } else {

                const passwordPattern = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/;

                if (!passwordPattern.test(pw.value)) {
                    pw.setCustomValidity(
                        'Password must be at least 8 characters long and include both letters and numbers.'
                    );
                    pw.reportValidity();
                    e.preventDefault();
                    return;
                } else {
                    pw.setCustomValidity('');
                }
                if (pw.value !== cpw.value) {
                    cpw.setCustomValidity('Passwords do not match.');
                    cpw.reportValidity();
                    e.preventDefault();
                    return;
                }
                cpw.setCustomValidity('');
            }
            // Let the browser handle required/email/etc.
            if (!form.checkValidity()) {
                return;
            }
            if (e.defaultPrevented) {
                return;
            }
            const submitButton = form.querySelector('button[type="submit"]');

            if (!submitButton) return;

            submitButton.disabled = true;
            submitButton.style.cursor = 'wait';

            const loadingText = submitButton.dataset.loadingText || 'Saving...';

            submitButton.innerHTML = `
                <span class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24">
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4">
                        </circle>

                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8v8H4z">
                        </path>
                    </svg>

                    ${loadingText}
                </span>
            `;
        });
        cpw.addEventListener('input', () => cpw.setCustomValidity(''));
        pw.addEventListener('input', () => pw.setCustomValidity(''));
    });

    function togglePassword(button) {
        const input = button.parentElement.querySelector('input');

        const eyeOpen = button.querySelector('.eye-open');
        const eyeClosed = button.querySelector('.eye-closed');

        if (input.type === 'password') {
            input.type = 'text';
            eyeOpen.classList.add('hidden');
            eyeClosed.classList.remove('hidden');
        } else {
            input.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
        }
    }

    // Close any modal when clicking its backdrop
    document.querySelectorAll('.modal-backdrop').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal(modal.id);
        });
    });

    // Close any open modal on Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.flex').forEach(function (modal) {
                closeModal(modal.id);
            });
        }
    });

    // Handle confirm action form submission (Delete)
    document.getElementById('confirmActionForm').addEventListener('submit', function () {

        const btn = document.getElementById('confirmActionSubmit');

        btn.disabled = true;
        btn.style.cursor = 'wait';

        window.showBusy();

        btn.querySelector('.confirm-spinner').classList.remove('hidden');

        btn.querySelector('.confirm-text').textContent =
            btn.dataset.loadingText || 'Deleting...';

    });

    // Switch between card and table view
    function switchView(view) {
        const cardBtn = document.getElementById('cardViewBtn');
        const tableBtn = document.getElementById('tableViewBtn');
        const cardView = document.getElementById('cardView');
        const tableView = document.getElementById('tableView');
        const loading = document.getElementById('recordsLoading');

        localStorage.setItem('usersViewPreference', view);

        cardView.classList.add('hidden');
        tableView.classList.add('hidden');
        loading.classList.remove('hidden');
        loading.classList.add('flex');

        setTimeout(() => {
            loading.classList.add('hidden');
            loading.classList.remove('flex');

            if (view === 'card') {
                cardView.classList.remove('hidden');
                cardBtn.classList.add('bg-white', 'text-[#6B0013]', 'shadow-sm');
                tableBtn.classList.remove('bg-white', 'text-[#6B0013]', 'shadow-sm');
            } else {
                tableView.classList.remove('hidden');
                tableBtn.classList.add('bg-white', 'text-[#6B0013]', 'shadow-sm');
                cardBtn.classList.remove('bg-white', 'text-[#6B0013]', 'shadow-sm');
            }
        }, 150);
    }

    // Set initial view based on localStorage preference
    document.addEventListener('DOMContentLoaded', function () {
        switchView(localStorage.getItem('usersViewPreference') || 'card');
    });

    function changePerPage(value) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', value);
        url.searchParams.delete('page'); // reset to first page when page size changes
        window.location.href = url.toString();
    }

</script>

@endsection