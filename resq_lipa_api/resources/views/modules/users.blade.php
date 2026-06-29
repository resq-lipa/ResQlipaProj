@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">User Accounts</h2>
    <button
        class="btn text-white"
        style="background:#6B0013;"
        data-bs-toggle="modal"
        data-bs-target="#userModal"
    >
        + Add User
    </button>
</div>

{{-- Success message --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form method="GET" action="/users" id="filterForm">
    <div class="row mb-4">
        <div class="col-md-5">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search users..."
                value="{{ request('search') }}"
            >
        </div>
        <div class="col-md-2">
            <select class="form-select" name="role" onchange="document.getElementById('filterForm').submit()">
                <option value="">All Roles</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="official" {{ request('role') == 'official' ? 'selected' : '' }}>Official</option>
                <option value="resident" {{ request('role') == 'resident' ? 'selected' : '' }}>Resident</option>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="status" onchange="document.getElementById('filterForm').submit()">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
        </div>
        @if(request('role') || request('status'))
        <div class="col-md-1">
            <a href="/users" class="btn btn-outline-secondary w-100">Clear</a>
        </div>
        @endif
    </div>
</form>

<script>
let searchTimeout;
document.querySelector('input[name="search"]').addEventListener('keyup', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => document.getElementById('filterForm').submit(), 500);
});
</script>

<div class="row">
    @foreach($users as $user)
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="d-flex">
                        <div
                            class="rounded-circle d-flex justify-content-center align-items-center me-3"
                            style="width:60px; height:60px; background:#F2F4F7; color:#6B0013; font-size:24px;"
                        >👤</div>
                        <div>
                            <h5 class="fw-bold mb-1">{{ $user->full_name }}</h5>
                            <div class="text-muted">{{ $user->role }}</div>
                            <div class="small {{ $user->account_status == 'rejected' ? 'text-decoration-line-through text-muted' : 'text-muted' }}">
                                {{ $user->account_status == 'rejected' ? ($user->original_username ?: $user->username) : $user->username }}
                            </div>
                            <div class="small mt-2 {{ $user->account_status == 'rejected' ? 'text-decoration-line-through text-muted' : '' }}">
                                {{ $user->account_status == 'rejected' ? ($user->original_email ?: $user->email) : $user->email }}
                            </div>
                            <div class="small">{{ $user->phone_number }}</div>
                            <div class="small">{{ $user->barangay }}</div>
                        </div>
                    </div>
                    <div>
                        <span class="badge bg-{{ $user->account_status == 'active' ? 'success' : ($user->account_status == 'suspended' ? 'warning' : ($user->account_status == 'rejected' ? 'danger' : 'secondary')) }}">
                            {{ ucfirst($user->account_status) }}
                        </span>
                    </div>
                </div>

                <hr>

                <div class="d-flex gap-2">
                    <button
                        class="btn btn-outline-primary flex-fill"
                        data-bs-toggle="modal"
                        data-bs-target="#editUserModal{{ $user->id }}"
                    >Edit</button>

                    <form action="/users/{{ $user->id }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger" onclick="return confirm('Delete this user?')">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit Modal --}}
    <div class="modal fade" id="editUserModal{{ $user->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg">
    <div class="modal-content">
    <form action="/users/{{ $user->id }}" method="POST">
        @csrf
        @method('PUT')

        <div class="modal-header">
            <h5>Edit User</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="{{ $user->full_name }}" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Username</label>
                    <input type="text" name="username" value="{{ $user->username }}" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Email</label>
                    <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Phone Number</label>
                    <input type="text" name="phone_number" value="{{ $user->phone_number }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Assigned Barangay</label>
                    <input type="text" name="barangay" value="{{ $user->barangay }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Role</label>
                    <select name="role" class="form-select">
                        <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="official" {{ $user->role == 'official' ? 'selected' : '' }}>Official</option>
                        <option value="resident" {{ $user->role == 'resident' ? 'selected' : '' }}>Resident</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Account Status</label>
                    <select name="account_status" class="form-select">
                        <option value="active" {{ $user->account_status == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $user->account_status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ $user->account_status == 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="rejected" {{ $user->account_status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>

                {{-- Password change (optional) --}}
                <div class="col-12"><hr><p class="text-muted small mb-2">Leave blank to keep current password</p></div>
                <div class="col-md-6 mb-3">
                    <label>New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 8 characters">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn text-white" style="background:#6B0013;">Update</button>
        </div>
    </form>
    </div>
    </div>
    </div>
    @endforeach
</div>

{{-- Add User Modal --}}
<div class="modal fade" id="userModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header">
    <h5 class="modal-title">Add User Account</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="/users">
    @csrf
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Phone Number</label>
                <input type="text" name="phone_number" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label>Assigned Barangay</label>
                <input type="text" name="barangay" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label>Role</label>
                <select class="form-select" name="role">
                    <option value="official" selected>Official</option>
                    <option value="admin">Admin</option>
                    <option value="resident">Resident</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label>Account Status</label>
                <select class="form-select" name="account_status">
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn text-white" style="background:#6B0013;">Save</button>
    </div>
</form>
</div>
</div>
</div>

@endsection
