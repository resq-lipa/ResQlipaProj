@extends('layouts.app')

@section('content')

<div class="page-heading">
    <div>
        <h1>Resident Verification</h1>
        <p>Pending resident accounts awaiting document review</p>
    </div>
    <span class="count-badge">{{ $pendingResidents->count() }} Pending</span>
</div>

<div class="data-panel">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show m-3 mb-0">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table align-middle mb-0 data-table verification-table">
            <thead>
                <tr>
                    <th>Resident</th>
                    <th>Username</th>
                    <th>Contact</th>
                    <th>Barangay</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendingResidents as $resident)
                    <tr>
                        <td>
                            <div class="resident-name">
                                <div class="avatar-initials">{{ strtoupper(substr($resident->full_name, 0, 1)) }}</div>
                                <div>
                                    <div class="fw-semibold">{{ $resident->full_name }}</div>
                                    <small>{{ $resident->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>{{ $resident->username }}</td>
                        <td>
                            <div>{{ $resident->email }}</div>
                            <small>{{ $resident->phone_number }}</small>
                        </td>
                        <td>{{ $resident->barangay }}</td>
                        <td><span class="status-pill status-pending">{{ ucfirst($resident->account_status) }}</span></td>
                        <td>
                            <button
                                type="button"
                                class="icon-action-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#verifyResidentModal{{ $resident->id }}"
                                title="Verify resident"
                                aria-label="Verify {{ $resident->full_name }}"
                            >
                                <span class="verify-icon"></span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <h5>No pending residents</h5>
                                <p>New resident registrations with pending status will appear here.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($pendingResidents as $resident)
    <div class="modal fade" id="verifyResidentModal{{ $resident->id }}" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content verification-modal">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Verify Resident</h5>
                        <p class="text-muted mb-0">{{ $resident->full_name }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-grid mb-4">
                        <div><span>Full Name</span><strong>{{ $resident->full_name }}</strong></div>
                        <div><span>Username</span><strong>{{ $resident->username }}</strong></div>
                        <div><span>Email</span><strong>{{ $resident->email }}</strong></div>
                        <div><span>Phone Number</span><strong>{{ $resident->phone_number }}</strong></div>
                        <div><span>Barangay</span><strong>{{ $resident->barangay }}</strong></div>
                        <div><span>Account Status</span><strong>{{ ucfirst($resident->account_status) }}</strong></div>
                    </div>

                    <div class="verification-doc-grid">
                        <div class="document-preview">
                            <div class="document-preview-header">
                                <span>Selfie</span>
                            </div>
                            @if($resident->selfie_path)
                                <img src="{{ route('verification.document', [$resident, 'selfie']) }}" alt="Selfie of {{ $resident->full_name }}">
                            @else
                                <div class="document-missing">No selfie uploaded</div>
                            @endif
                        </div>

                        <div class="document-preview">
                            <div class="document-preview-header">
                                <span>Valid ID Front</span>
                            </div>
                            @if($resident->valid_id_front_path)
                                <img src="{{ route('verification.document', [$resident, 'id-front']) }}" alt="Valid ID front of {{ $resident->full_name }}">
                            @else
                                <div class="document-missing">No front ID uploaded</div>
                            @endif
                        </div>

                        <div class="document-preview">
                            <div class="document-preview-header">
                                <span>Valid ID Back</span>
                            </div>
                            @if($resident->valid_id_back_path)
                                <img src="{{ route('verification.document', [$resident, 'id-back']) }}" alt="Valid ID back of {{ $resident->full_name }}">
                            @else
                                <div class="document-missing">No back ID uploaded</div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button
                        type="button"
                        class="btn btn-outline-danger"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmActionModal"
                        data-action="{{ route('verification.reject', $resident) }}"
                        data-title="Reject resident"
                        data-message="Reject this resident registration?"
                        data-method="POST"
                        data-confirm-class="btn-danger"
                    >Reject</button>
                    <button
                        type="button"
                        class="btn btn-brand"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmActionModal"
                        data-action="{{ route('verification.approve', $resident) }}"
                        data-title="Approve resident"
                        data-message="Approve this resident account?"
                        data-method="POST"
                        data-confirm-class="btn-brand"
                    >Approve</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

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
