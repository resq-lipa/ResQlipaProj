@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">

    <h2 class="fw-bold mb-0">
        User Accounts
    </h2>

    <button
        class="btn text-white"
        style="background:#6B0013;"
        data-bs-toggle="modal"
        data-bs-target="#userModal"
    >
        + Add User
    </button>

</div>

<div class="row mb-4">

    <div class="col-md-6">
        <input
            type="text"
            class="form-control"
            placeholder="Search users..."
        >
    </div>

    <div class="col-md-3">
        <select class="form-select">
            <option>All Roles</option>
            <option>Admin</option>
            <option>Official</option>
            <option>Resident</option>
        </select>
    </div>

    <div class="col-md-3">
        <select class="form-select">
            <option>All Status</option>
            <option>Active</option>
            <option>Inactive</option>
        </select>
    </div>

</div>

<div class="row">

    @foreach($users as $user)

    <div class="col-lg-6 mb-4">

        <div class="card shadow-sm border-0">

            <div class="card-body">

                <div class="d-flex justify-content-between">

                    <div class="d-flex">

                        <div
                            class="rounded-circle d-flex justify-content-center align-items-center me-3"
                            style="
                                width:60px;
                                height:60px;
                                background:#F2F4F7;
                                color:#6B0013;
                                font-size:24px;
                            "
                        >
                            👤
                        </div>

                        <div>

                            <h5 class="fw-bold mb-1">
                                {{ $user->full_name }}
                            </h5>

                            <div class="text-muted">
                                {{ $user->role }}
                            </div>

                            <div class="small mt-2">
                                {{ $user->email }}
                            </div>

                            <div class="small">
                                {{ $user->phone_number }}
                            </div>

                            <div class="small">
                                {{ $user->barangay }}
                            </div>

                        </div>

                    </div>

                    <div>

                        <span class="badge bg-success">
                            {{ ucfirst($user->account_status) }}
                        </span>

                    </div>

                </div>

                <hr>

                <div class="d-flex gap-2">

                    <button
                        class="btn btn-outline-primary flex-fill"
                        data-bs-toggle="modal"
                        data-bs-target="#userModal"
                    >
                        Edit
                    </button>

                    <button
                        class="btn btn-outline-danger"
                    >
                        Delete
                    </button>

                </div>

            </div>

        </div>

    </div>

    @endforeach

</div>

@endsection

<div
    class="modal fade"
    id="userModal"
    tabindex="-1"
>

<div class="modal-dialog modal-lg">

<div class="modal-content">

<div class="modal-header">

    <h5 class="modal-title">
        User Account
    </h5>

    <button
        type="button"
        class="btn-close"
        data-bs-dismiss="modal"
    ></button>

</div>

<form method="POST" action="/users">

    @csrf

    <div class="modal-body">

        <div class="row">

            <div class="col-md-6 mb-3">
                <label>Full Name</label>
                <input
                    type="text"
                    name="full_name"
                    class="form-control"
                    required
                >
            </div>

            <div class="col-md-6 mb-3">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    class="form-control"
                    required
                >
            </div>

            <div class="col-md-6 mb-3">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    class="form-control"
                    required
                >
            </div>

            <div class="col-md-6 mb-3">
                <label>Phone Number</label>
                <input
                    type="text"
                    name="phone_number"
                    class="form-control"
                    required
                >
            </div>

            <div class="col-md-6 mb-3">
                <label>Assigned Barangay</label>
                <select
                    class="form-select"
                    name="barangay"
                >
                    <option>Barangay 1</option>
                    <option>Barangay 2</option>
                    <option>Barangay 3</option>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label>Role</label>
                <select
                    class="form-select"
                    name="role"
                >
                    <option value="official" selected>Official</option>
                    <option value="admin">Admin</option>
                    <option value="resident">Resident</option>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label>Account Status</label>
                <select
                    class="form-select"
                    name="account_status"
                >
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    class="form-control"
                    required
                >
            </div>

            <div class="col-md-6 mb-3">
                <label>Confirm Password</label>
                <input
                    type="password"
                    name="confirm_password"
                    class="form-control"
                    required
                >
            </div>

        </div>

    </div>

    <div class="modal-footer">

        <button
            type="button"
            class="btn btn-secondary"
            data-bs-dismiss="modal"
        >
            Cancel
        </button>

        <button
            type="submit"
            class="btn text-white"
            style="background:#6B0013;"
        >
            Save
        </button>

    </div>

</form>

</div>
</div>
</div>