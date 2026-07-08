@extends('layouts.app')

@section('content')

@php
    $statusPill = function ($status) {
        return match ($status) {
            'active' => 'bg-emerald-100 text-emerald-700',
            'inactive' => 'bg-slate-200 text-slate-600',
            'suspended' => 'bg-amber-100 text-amber-700',
            'rejected' => 'bg-red-100 text-red-700',
            default => 'bg-slate-200 text-slate-600',
        };
    };
@endphp

<div class="mb-6 flex items-start justify-between gap-4">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">User Accounts</h1>
        <p class="text-slate-500">Manage administrator, official, and resident access for ResQ-Lipa</p>
    </div>
    <button
        type="button"
        onclick="openModal('userModal')"
        style="border-radius: 0.5rem;"
        class="appearance-none rounded-xl bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]"
    >
        Add User
    </button>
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

<div class="mb-5 rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
    <form method="GET" action="/users" id="filterForm" class="flex flex-wrap items-center gap-3">
        <div class="relative min-w-[240px] flex-[2]">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
            </svg>
            <input
                type="text"
                name="search"
                class="w-full rounded-xl border border-slate-300 py-2.5 pl-11 pr-4 text-sm text-slate-700 shadow-sm transition focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                placeholder="Search by name, username, or email..."
                value="{{ request('search') }}"
            >
        </div>

        <select name="role" onchange="document.getElementById('filterForm').submit()" class="min-w-[150px] flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            <option value="">All Roles</option>
            <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
            <option value="official" {{ request('role') == 'official' ? 'selected' : '' }}>Official</option>
            <option value="resident" {{ request('role') == 'resident' ? 'selected' : '' }}>Resident</option>
        </select>

        <select name="status" onchange="document.getElementById('filterForm').submit()" class="min-w-[150px] flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            <option value="">All Status</option>
            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
            <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
        </select>

        <a href="/users" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 {{ request('role') || request('status') || request('search') ? '' : 'pointer-events-none opacity-40' }}">
            Clear
        </a>
    </form>

    <div class="mt-4 flex flex-wrap gap-5 text-sm text-slate-700">
        <span>Total: <strong class="font-extrabold">{{ $users->count() }}</strong> users</span>
        <span class="text-emerald-600">Active: <strong class="font-extrabold">{{ $users->where('account_status', 'active')->count() }}</strong></span>
        <span class="text-blue-600">Officials: <strong class="font-extrabold">{{ $users->where('role', 'official')->count() }}</strong></span>
        <span class="text-red-600">Rejected: <strong class="font-extrabold">{{ $users->where('account_status', 'rejected')->count() }}</strong></span>
    </div>
</div>

<script>
    let searchTimeout;
    document.querySelector('input[name="search"]').addEventListener('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => document.getElementById('filterForm').submit(), 500);
    });
</script>

<div class="grid grid-cols-1 gap-5 md:grid-cols-2">
    @forelse($users as $user)
        @php
            $displayUsername = $user->account_status == 'rejected' ? ($user->original_username ?: $user->username) : $user->username;
            $displayEmail = $user->account_status == 'rejected' ? ($user->original_email ?: $user->email) : $user->email;
        @endphp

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

            <div class="mt-4 grid grid-cols-[1fr_auto] gap-2">
                @if($user->role !== 'resident')
                    <button
                        type="button"
                        onclick="openModal('editUserModal{{ $user->id }}')"
                        class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Edit
                    </button>
                @endif

                <button
                    type="button"
                    onclick="openConfirmModal('/users/{{ $user->id }}', 'Delete user', 'Delete this user?', 'DELETE', 'bg-red-600 hover:bg-red-700')"
                    class="rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                >
                    Delete
                </button>
            </div>
        </div>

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
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Full Name</label>
                            <input type="text" name="full_name" value="{{ $user->full_name }}" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                            <input type="text" name="username" value="{{ $user->username }}" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                            <input type="email" name="email" value="{{ $user->email }}" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Phone Number</label>
                            <input type="text" name="phone_number" value="{{ $user->phone_number }}" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Assigned Barangay</label>
                            <select name="barangay" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                                <option value="">Select barangay</option>
                                @foreach([
                                    'Bagong Pook','Balintawak','Banaybanay','Barangay 1 (Poblacion)',
                                    'Barangay 2 (Poblacion)','Barangay 3 (Poblacion)','Barangay 4 (Poblacion)',
                                    'Barangay 5 (Poblacion)','Barangay 6 (Poblacion)','Barangay 7 (Poblacion)', 'Barangay 8 (Poblacion)',
                                    'Bolbok','Bukal','Bulacnin','Calamias','Cumba','Dagatan','Halang',
                                    'Inosluban','Kayumanggi','Lipa City Proper','Lodlod','Lumbang','Mabini',
                                    'Malagonlong','Marawoy','Mataas na Lupa','Munting Pulo','Pagolingin Bata',
                                    'Pagolingin Malaki','Pangao','Pinagkawitan','Pinagtongulan','Plaridel',
                                    'Pusil','Quezon','Sampaguita','San Benito',
                                    'San Carlos','San Celestino','San Francisco','San Guillermo','San Jose',
                                    'San Lucas','San Salvador','San Sebastian','Santo Niño','Santo Toribio',
                                    'Sapac','Sico','Talisay','Tambo','Tangob','Tanguay','Tibig','Tipacan',
                                ] as $barangay)
                                    <option value="{{ $barangay }}" {{ $user->barangay === $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Role</label>
                            <select name="role" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                                <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="official" {{ $user->role == 'official' ? 'selected' : '' }}>Official</option>
                                <option value="resident" {{ $user->role == 'resident' ? 'selected' : '' }}>Resident</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Account Status</label>
                            <select name="account_status" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                                <option value="active" {{ $user->account_status == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ $user->account_status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="suspended" {{ $user->account_status == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                <option value="rejected" {{ $user->account_status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <hr class="mb-3 border-slate-100">
                            <p class="mb-2 text-sm text-slate-400">Leave blank to keep current password</p>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">New Password</label>
                            <input type="password" name="password" placeholder="Min. 8 characters" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Repeat new password" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 p-6">
                        <button type="button" onclick="closeModal('editUserModal{{ $user->id }}')" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                        <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]">Update</button>
                    </div>
                </form>
            </div>
        </div>
    @empty
        <div class="col-span-full rounded-2xl border border-slate-100 bg-white p-12 text-center shadow-lg shadow-slate-200/60">
            <h5 class="mb-1 font-extrabold text-slate-700">No users found</h5>
            <p class="text-slate-500">Try adjusting your filters or add a new user account.</p>
        </div>
    @endforelse
</div>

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
            <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Full Name</label>
                    <input type="text" name="full_name" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                    <input type="text" name="username" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                    <input type="email" name="email" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Phone Number</label>
                    <input type="text" name="phone_number" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Assigned Barangay</label>
                    <select name="barangay" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <option value="">Select barangay</option>
                        @foreach([
                            'Bagong Pook','Balintawak','Banaybanay','Barangay I (Poblacion)',
                            'Barangay II (Poblacion)','Barangay III (Poblacion)','Barangay IV (Poblacion)',
                            'Bolbok','Bukal','Bulacnin','Calamias','Cumba','Dagatan','Halang',
                            'Inosluban','Kayumanggi','Lipa City Proper','Lodlod','Lumbang','Mabini',
                            'Malagonlong','Marawoy','Mataas na Lupa','Munting Pulo','Pagolingin Bata',
                            'Pagolingin Malaki','Pangao','Pinagkawitan','Pinagtongulan','Plaridel',
                            'Poblacion Barangay 5','Poblacion Barangay 6','Poblacion Barangay 7',
                            'Poblacion Barangay 8','Pusil','Quezon','Sampaguita','San Benito',
                            'San Carlos','San Celestino','San Francisco','San Guillermo','San Jose',
                            'San Lucas','San Salvador','San Sebastian','Santo Niño','Santo Toribio',
                            'Sapac','Sico','Talisay','Tambo','Tangob','Tanguay','Tibig','Tipacan',
                        ] as $barangay)
                            <option value="{{ $barangay }}" {{ old('barangay') === $barangay ? 'selected' : '' }}>{{ $barangay }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Role</label>
                    <select name="role" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <option value="official" selected>Official</option>
                        <option value="admin">Admin</option>
                        <option value="resident">Resident</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Account Status</label>
                    <select name="account_status" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input type="password" name="password" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Confirm Password</label>
                    <input type="password" name="confirm_password" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100" required>
                </div>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 p-6">
                <button type="button" onclick="closeModal('userModal')" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#50000f]">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Shared confirm-action modal (used for Delete) -->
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
</script>

@endsection