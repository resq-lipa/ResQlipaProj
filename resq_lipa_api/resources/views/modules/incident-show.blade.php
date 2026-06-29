@extends('layouts.app')

@section('content')

@php
    $reportId = 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($incident->id, 4, '0', STR_PAD_LEFT);
    $score = $incident->ai_confidence ? number_format($incident->ai_confidence * 100, 1) . '%' : 'N/A';
    $locationName = $incident->place_name ?: $incident->manual_location ?: 'GPS location';
    $category = strtolower($incident->category);
    $priority = in_array($category, ['fire', 'medical emergency', 'crime']) ? 'High' : ($incident->status === 'pending' ? 'Medium' : 'Low');
    $photos = $incident->photos ?: [];
@endphp

<div class="incident-detail-page">
    <a href="{{ route('incidents.index') }}" class="back-link mb-3">
        <span aria-hidden="true">&larr;</span>
        Back to Incidents
    </a>

    <section class="incident-hero">
        <div class="incident-hero-top">
            <div class="d-flex align-items-center gap-3">
                <div class="incident-type-icon">{{ strtoupper(substr($incident->category, 0, 1)) }}</div>
                <div>
                    <h1>{{ $reportId }}</h1>
                    <p>{{ $incident->ai_category ?: $incident->category }}</p>
                </div>
            </div>
            <div class="text-end">
                <span class="hero-status">{{ ucfirst($incident->status) }}</span>
                <div class="hero-priority mt-2">Priority: {{ $priority }}</div>
            </div>
        </div>

        <div class="incident-hero-grid">
            <div>
                <span>Location</span>
                <strong>{{ $locationName }}</strong>
                @if($incident->latitude && $incident->longitude)
                    <small>{{ $incident->latitude }} N, {{ $incident->longitude }} E</small>
                @else
                    <small>{{ $incident->location_mode }} location</small>
                @endif
            </div>
            <div>
                <span>Reported At</span>
                <strong>{{ $incident->created_at?->format('Y-m-d H:i:s') }}</strong>
                <small>Updated: {{ $incident->updated_at?->format('Y-m-d H:i:s') }}</small>
            </div>
            <div>
                <span>Reporter</span>
                <strong>{{ $incident->reporter_name ?: 'Anonymous reporter' }}</strong>
                <small>{{ $incident->reporter_contact ?: 'No contact provided' }}</small>
            </div>
        </div>
    </section>

    <div class="incident-detail-layout">
        <main class="incident-main-column">
            <section class="detail-card">
                <h2>Incident Description</h2>
                <p class="mb-0">{{ $incident->description }}</p>
            </section>

            <section class="detail-card">
                <h2>AI Classification Analysis</h2>
                <div class="analysis-grid">
                    <div class="analysis-item analysis-purple">
                        <span>AI Category</span>
                        <strong>{{ $incident->ai_category ?: 'N/A' }}</strong>
                    </div>
                    <div class="analysis-item analysis-green">
                        <span>Confidence Score</span>
                        <strong>{{ $score }}</strong>
                    </div>
                    <div class="analysis-item analysis-blue">
                        <span>Severity Level</span>
                        <strong>{{ $priority }}</strong>
                    </div>
                    <div class="analysis-item analysis-amber">
                        <span>False Report Flag</span>
                        <strong>{{ $incident->is_flagged_false ? 'Flagged' : 'Clear' }}</strong>
                    </div>
                </div>
            </section>

            <section class="detail-card">
                <h2>Incident Timeline</h2>
                <div class="timeline-list">
                    <div class="timeline-item complete">
                        <span></span>
                        <div>
                            <strong>Report submitted</strong>
                            <small>{{ $incident->created_at?->format('H:i:s') }}</small>
                        </div>
                    </div>
                    <div class="timeline-item complete">
                        <span></span>
                        <div>
                            <strong>AI classification complete</strong>
                            <small>{{ $incident->created_at?->addSeconds(5)?->format('H:i:s') }}</small>
                        </div>
                    </div>
                    <div class="timeline-item {{ $incident->status !== 'pending' ? 'complete' : 'current' }}">
                        <span></span>
                        <div>
                            <strong>Status: {{ ucfirst($incident->status) }}</strong>
                            <small>{{ $incident->updated_at?->format('H:i:s') }}</small>
                        </div>
                    </div>
                    <div class="timeline-item {{ $incident->status === 'resolved' ? 'complete' : 'muted' }}">
                        <span></span>
                        <div>
                            <strong>Incident resolved</strong>
                            <small>{{ $incident->status === 'resolved' ? $incident->updated_at?->format('H:i:s') : 'Pending' }}</small>
                        </div>
                    </div>
                </div>
            </section>

            <section class="detail-card">
                <h2>Uploaded Photos</h2>
                @if(count($photos))
                    <div class="incident-photo-grid">
                        @foreach($photos as $index => $photo)
                            <a href="{{ route('incidents.photo', [$incident, $index]) }}" target="_blank" class="incident-photo-card">
                                <img src="{{ route('incidents.photo', [$incident, $index]) }}" alt="Incident photo {{ $index + 1 }}">
                                <span>Photo {{ $index + 1 }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state compact">
                        <h5>No photos uploaded</h5>
                        <p>This report was submitted without photo attachments.</p>
                    </div>
                @endif
            </section>
        </main>

        <aside class="incident-side-column">
            <section class="detail-card">
                <h2>Reporter Information</h2>
                <div class="side-info-list">
                    <div><span>Name</span><strong>{{ $incident->reporter_name ?: 'Anonymous reporter' }}</strong></div>
                    <div><span>Contact</span><strong>{{ $incident->reporter_contact ?: 'N/A' }}</strong></div>
                    <div><span>Location Mode</span><strong>{{ $incident->location_mode }}</strong></div>
                </div>
            </section>

            <section class="detail-card">
                <h2>Report Summary</h2>
                <div class="side-info-list">
                    <div><span>Category</span><strong>{{ $incident->category }}</strong></div>
                    <div><span>Status</span><strong>{{ ucfirst($incident->status) }}</strong></div>
                    <div><span>Priority</span><strong>{{ $priority }}</strong></div>
                    <div><span>Photos</span><strong>{{ count($photos) }}</strong></div>
                </div>
            </section>
        </aside>
    </div>
</div>

@endsection
