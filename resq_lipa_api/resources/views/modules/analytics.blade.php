@extends('layouts.app')

@section('content')

<div class="page-heading">
    <div>
        <h1>Analytics</h1>
        <p>Incident trends, response patterns, and barangay activity</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="metric-card">
            <div class="card-body">
                <span>High Priority Cases</span>
                <strong>--</strong>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="metric-card">
            <div class="card-body">
                <span>Resolved Reports</span>
                <strong>--</strong>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="metric-card">
            <div class="card-body">
                <span>Pending Reviews</span>
                <strong>--</strong>
            </div>
        </div>
    </div>
</div>

<div class="data-panel p-4">
    <h5 class="fw-bold mb-2">Analytics Workspace</h5>
    <p class="text-muted mb-0">Charts and response insights can be connected here as incident data grows.</p>
</div>

@endsection
