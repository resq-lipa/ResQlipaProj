@extends('layouts.app')

@section('content')

@php
    $filteredIncidents = $incidents;

    if (request('search')) {
        $search = strtolower(request('search'));
        $filteredIncidents = $filteredIncidents->filter(function ($incident) use ($search) {
            $reportId = 'rql-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
            $location = strtolower($incident->place_name ?: $incident->manual_location ?: '');

            return str_contains($reportId, $search)
                || str_contains(strtolower($incident->category), $search)
                || str_contains(strtolower($incident->ai_category ?: ''), $search)
                || str_contains($location, $search);
        });
    }

    if (request('status')) {
        $filteredIncidents = $filteredIncidents->where('status', request('status'));
    }

    $totalIncidents = $filteredIncidents->count();
    $pendingCount = $filteredIncidents->where('status', 'pending')->count();
    $reviewingCount = $filteredIncidents->where('status', 'reviewing')->count();
    $resolvedCount = $filteredIncidents->where('status', 'resolved')->count();
@endphp

<div class="page-heading">
    <div>
        <h1>Incident Monitoring</h1>
        <p>Real-time incident tracking and management</p>
    </div>
</div>

<div class="toolbar-card mb-4">
    <form method="GET" action="/incidents" class="row g-3 align-items-center">
        <div class="col-lg-9">
            <div class="search-field">
                <span class="search-icon"></span>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search by ID, type, or location..."
                    value="{{ request('search') }}"
                >
            </div>
        </div>
        <div class="col-lg-2 col-md-6">
            <select class="form-select" name="status">
                <option value="">All Status</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="reviewing" {{ request('status') == 'reviewing' ? 'selected' : '' }}>Reviewing</option>
                <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                <option value="dismissed" {{ request('status') == 'dismissed' ? 'selected' : '' }}>Dismissed</option>
            </select>
        </div>
        <div class="col-lg-1 col-md-6">
            <button class="btn btn-brand w-100" type="submit">Filter</button>
        </div>
    </form>

    <div class="summary-strip mt-3">
        <span>Total: <strong>{{ $totalIncidents }}</strong> incidents</span>
        <span class="text-danger">Pending: <strong>{{ $pendingCount }}</strong></span>
        <span class="text-primary">Reviewing: <strong>{{ $reviewingCount }}</strong></span>
        <span class="text-success">Resolved: <strong>{{ $resolvedCount }}</strong></span>
    </div>
</div>

<div class="data-panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0 data-table">
            <thead>
                <tr>
                    <th>Report ID</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Reporter</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>AI Score</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($filteredIncidents as $incident)
                    @php
                        $locationName = $incident->place_name ?: $incident->manual_location ?: 'GPS location';
                        $category = strtolower($incident->category);
                        $priority = in_array($category, ['fire', 'medical emergency', 'crime']) ? 'High' : ($incident->status === 'pending' ? 'Medium' : 'Low');
                        $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
                        $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
                    @endphp
                    <tr>
                        <td><a class="report-link" href="#">{{ $reportId }}</a></td>
                        <td class="fw-semibold">{{ $incident->ai_category ?: $incident->category }}</td>
                        <td>
                            <div class="location-cell">
                                <span class="cell-icon">P</span>
                                <div>
                                    <div>{{ $locationName }}</div>
                                    @if($incident->latitude && $incident->longitude)
                                        <small>{{ $incident->latitude }} N, {{ $incident->longitude }} E</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="person-cell">
                                <span class="cell-icon">U</span>
                                <span>{{ $incident->reporter_name ?: 'Anonymous reporter' }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="person-cell">
                                <span class="cell-icon">T</span>
                                <span>{{ $incident->created_at?->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </td>
                        <td><span class="status-pill status-{{ $incident->status }}">{{ ucfirst($incident->status) }}</span></td>
                        <td><span class="priority-pill priority-{{ strtolower($priority) }}">{{ $priority }}</span></td>
                        <td><span class="ai-score">{{ $score }}</span></td>
                        <td>
                            <button class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#incidentModal{{ $incident->id }}">View</button>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <h5>No incident reports yet</h5>
                                <p>Incoming mobile app reports will appear here.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($filteredIncidents as $incident)
    @php
        $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
        $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
    @endphp
    <div class="modal fade" id="incidentModal{{ $incident->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Incident Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-grid">
                        <div><span>Report ID</span><strong>{{ $reportId }}</strong></div>
                        <div><span>Type</span><strong>{{ $incident->category }}</strong></div>
                        <div><span>AI Category</span><strong>{{ $incident->ai_category ?: 'N/A' }}</strong></div>
                        <div><span>AI Confidence</span><strong>{{ $score }}</strong></div>
                        <div><span>Reporter</span><strong>{{ $incident->reporter_name ?: 'Anonymous reporter' }}</strong></div>
                        <div><span>Contact</span><strong>{{ $incident->reporter_contact ?: 'N/A' }}</strong></div>
                        <div><span>Status</span><strong>{{ ucfirst($incident->status) }}</strong></div>
                        <div><span>Location Mode</span><strong>{{ $incident->location_mode }}</strong></div>
                    </div>
                    <hr>
                    <p class="text-muted mb-1">Description</p>
                    <p class="mb-0">{{ $incident->description }}</p>
                </div>
            </div>
        </div>
    </div>
@endforeach

@endsection
