@extends('layouts.app')

@section('content')

<div class="page-heading">
    <div>
        <h1>User Accounts</h1>
        <p>Manage administrator, official, and resident access for ResQ-Lipa</p>
    </div>
    <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#userModal">
        Add User
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="toolbar-card mb-4">
    <form method="GET" action="/users" id="filterForm" class="row g-3 align-items-center">
        <div class="col-lg-7">
            <div class="search-field">
                <span class="search-icon"></span>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search by name, username, or email..."
                    value="{{ request('search') }}"
                >
            </div>
        </div>
        <div class="col-lg-2 col-md-4">
            <select class="form-select" name="role" onchange="document.getElementById('filterForm').submit()">
                <option value="">All Roles</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="official" {{ request('role') == 'official' ? 'selected' : '' }}>Official</option>
                <option value="resident" {{ request('role') == 'resident' ? 'selected' : '' }}>Resident</option>
            </select>
        </div>
        <div class="col-lg-2 col-md-4">
            <select class="form-select" name="status" onchange="document.getElementById('filterForm').submit()">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
        </div>
        <div class="col-lg-1 col-md-4">
            <a href="/users" class="btn btn-outline-secondary w-100 {{ request('role') || request('status') || request('search') ? '' : 'disabled' }}">Clear</a>
        </div>
    </form>

    <div class="summary-strip mt-3">
        <span>Total: <strong>{{ $users->count() }}</strong> users</span>
        <span class="text-success">Active: <strong>{{ $users->where('account_status', 'active')->count() }}</strong></span>
        <span class="text-primary">Officials: <strong>{{ $users->where('role', 'official')->count() }}</strong></span>
        <span class="text-danger">Rejected: <strong>{{ $users->where('account_status', 'rejected')->count() }}</strong></span>
    </div>
</div>

<script>
let searchTimeout;
document.querySelector('input[name="search"]').addEventListener('keyup', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => document.getElementById('filterForm').submit(), 500);
});
</script>

<div class="user-card-grid">
    @forelse($users as $user)
        @php
            $displayUsername = $user->account_status == 'rejected' ? ($user->original_username ?: $user->username) : $user->username;
            $displayEmail = $user->account_status == 'rejected' ? ($user->original_email ?: $user->email) : $user->email;
        @endphp
        <div class="user-account-card">
            <div class="user-card-top">
                <div class="user-card-identity">
                    <div class="user-avatar">{{ strtoupper(substr($user->full_name, 0, 1)) }}</div>
                    <div>
                        <h2>{{ $user->full_name }}</h2>
                        <div class="user-role">{{ ucfirst($user->role) }}</div>
                        <div class="user-username {{ $user->account_status == 'rejected' ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ '@' . $displayUsername }}
                        </div>
                    </div>
                </div>
                <span class="status-pill status-{{ $user->account_status }}">{{ ucfirst($user->account_status) }}</span>
            </div>

            <div class="user-detail-list">
                <div>
                    <span>Email</span>
                    <strong class="{{ $user->account_status == 'rejected' ? 'text-decoration-line-through text-muted' : '' }}">{{ $displayEmail }}</strong>
                </div>
                <div>
                    <span>Phone</span>
                    <strong>{{ $user->phone_number ?: 'N/A' }}</strong>
                </div>
                <div>
                    <span>Barangay</span>
                    <strong>{{ $user->barangay ?: 'N/A' }}</strong>
                </div>
            </div>

            <div class="user-card-actions">
                @if($user->role !== 'resident')
                    <button
                        class="btn btn-outline-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#editUserModal{{ $user->id }}"
                    >Edit</button>
                @endif

                <button
                    type="button"
                    class="btn btn-outline-danger"
                    data-bs-toggle="modal"
                    data-bs-target="#confirmActionModal"
                    data-action="/users/{{ $user->id }}"
                    data-title="Delete user"
                    data-message="Delete this user?"
                    data-method="DELETE"
                    data-confirm-class="btn-danger"
                >Delete</button>
            </div>
        </div>

        <div class="modal fade" id="editUserModal{{ $user->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form action="/users/{{ $user->id }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title">Edit User</h5>
                                <p class="text-muted mb-0">{{ $user->full_name }}</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" value="{{ $user->full_name }}" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" value="{{ $user->username }}" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone_number" value="{{ $user->phone_number }}" class="form-control">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Assigned Barangay</label>
                                    <select name="barangay" class="form-select">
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
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Role</label>
                                    <select name="role" class="form-select">
                                        <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                                        <option value="official" {{ $user->role == 'official' ? 'selected' : '' }}>Official</option>
                                        <option value="resident" {{ $user->role == 'resident' ? 'selected' : '' }}>Resident</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Account Status</label>
                                    <select name="account_status" class="form-select">
                                        <option value="active" {{ $user->account_status == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $user->account_status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                        <option value="suspended" {{ $user->account_status == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                        <option value="rejected" {{ $user->account_status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                    </select>
                                </div>

                                <div class="col-12"><hr><p class="text-muted small mb-2">Leave blank to keep current password</p></div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="password" class="form-control" placeholder="Min. 8 characters">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-brand">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="data-panel">
            <div class="empty-state">
                <h5>No users found</h5>
                <p>Try adjusting your filters or add a new user account.</p>
            </div>
        </div>
    @endforelse
</div>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Add User Account</h5>
                    <p class="text-muted mb-0">Create a web or resident account record</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/users">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone_number" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Assigned Barangay</label>
                            <select name="barangay" class="form-select">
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role">
                                <option value="official" selected>Official</option>
                                <option value="admin">Admin</option>
                                <option value="resident">Resident</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Account Status</label>
                            <select class="form-select" name="account_status">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmActionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="confirmActionForm" method="POST" action="">
                @csrf
                <input type="hidden" name="_method" id="confirmActionMethod" value="POST">

                <div class="modal-header">
                    <h5 class="modal-title" id="confirmActionTitle">Confirm action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmActionMessage">Are you sure?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="confirmActionSubmit">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('confirmActionModal');
        const form = document.getElementById('confirmActionForm');
        const title = document.getElementById('confirmActionTitle');
        const message = document.getElementById('confirmActionMessage');
        const methodInput = document.getElementById('confirmActionMethod');
        const submitButton = document.getElementById('confirmActionSubmit');

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const action = button.getAttribute('data-action');
            const modalTitle = button.getAttribute('data-title');
            const modalMessage = button.getAttribute('data-message');
            const modalMethod = button.getAttribute('data-method') || 'POST';
            const confirmClass = button.getAttribute('data-confirm-class') || 'btn-danger';

            form.action = action;
            title.textContent = modalTitle;
            message.textContent = modalMessage;
            methodInput.value = modalMethod;

            submitButton.className = 'btn ' + confirmClass;
        });
    });
</script>

@endsection
