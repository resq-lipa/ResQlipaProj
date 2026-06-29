@extends('layouts.app')

@section('content')

<div class="page-heading">
    <div>
        <h1>Dashboard Overview</h1>
        <p>Real-time emergency incident monitoring and analytics</p>
    </div>
    <div class="dashboard-date-pill">Today • Live UI Preview</div>
</div>

<div class="dashboard-metric-grid">
    <div class="dashboard-stat-card">
        <div class="stat-icon stat-blue"></div>
        <span class="stat-trend trend-up">+12%</span>
        <strong>47</strong>
        <p>Total Reports Today</p>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon stat-red"></div>
        <span class="stat-trend trend-down">-3</span>
        <strong>12</strong>
        <p>Active Incidents</p>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon stat-dark"></div>
        <span class="stat-trend trend-down">-15%</span>
        <strong>4.2m</strong>
        <p>Avg Response Time</p>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon stat-green"></div>
        <span class="stat-trend trend-up">+8%</span>
        <strong>35</strong>
        <p>Resolved Today</p>
    </div>
</div>

<div class="dashboard-grid">
    <section class="dashboard-panel">
        <h2>Incident Trends (24 Hours)</h2>
        <div class="line-chart-shell">
            <svg viewBox="0 0 760 220" role="img" aria-label="Dummy incident trend line chart">
                <g class="chart-grid-lines">
                    <line x1="40" y1="20" x2="740" y2="20"></line>
                    <line x1="40" y1="70" x2="740" y2="70"></line>
                    <line x1="40" y1="120" x2="740" y2="120"></line>
                    <line x1="40" y1="170" x2="740" y2="170"></line>
                    <line x1="40" y1="20" x2="40" y2="190"></line>
                    <line x1="160" y1="20" x2="160" y2="190"></line>
                    <line x1="280" y1="20" x2="280" y2="190"></line>
                    <line x1="400" y1="20" x2="400" y2="190"></line>
                    <line x1="520" y1="20" x2="520" y2="190"></line>
                    <line x1="640" y1="20" x2="640" y2="190"></line>
                    <line x1="740" y1="20" x2="740" y2="190"></line>
                </g>
                <polyline class="trend-line" points="40,150 120,168 160,176 220,152 280,104 340,58 400,32 460,40 520,62 580,96 640,132 700,160 740,176"></polyline>
                <g class="chart-labels">
                    <text x="40" y="210">00:00</text>
                    <text x="160" y="210">04:00</text>
                    <text x="280" y="210">08:00</text>
                    <text x="400" y="210">12:00</text>
                    <text x="520" y="210">16:00</text>
                    <text x="640" y="210">20:00</text>
                    <text x="720" y="210">24:00</text>
                </g>
            </svg>
            <div class="chart-legend"><span></span> Incidents</div>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Incidents by Type</h2>
        <div class="donut-layout">
            <div class="donut-chart"></div>
            <div class="donut-legend">
                <span><i class="legend-fire"></i> Fire • 15</span>
                <span><i class="legend-traffic"></i> Traffic • 16</span>
                <span><i class="legend-medical"></i> Medical • 8</span>
                <span><i class="legend-crime"></i> Crime • 5</span>
            </div>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Reports by Barangay</h2>
        <div class="bar-chart">
            <div style="--bar: 100%"><span></span><strong>Poblacion</strong><small>12</small></div>
            <div style="--bar: 75%"><span></span><strong>Balete</strong><small>9</small></div>
            <div style="--bar: 58%"><span></span><strong>Tambo</strong><small>7</small></div>
            <div style="--bar: 50%"><span></span><strong>Banaybanay</strong><small>6</small></div>
            <div style="--bar: 42%"><span></span><strong>Tibig</strong><small>5</small></div>
        </div>
    </section>

    <section class="dashboard-panel">
        <div class="panel-title-row">
            <h2>Recent Incidents</h2>
            <a href="/incidents">View All</a>
        </div>
        <div class="recent-incident-list">
            <div>
                <div>
                    <strong>RQL-2026-0547</strong>
                    <span>Fire • Balete</span>
                    <small>2 mins ago</small>
                </div>
                <div class="recent-tags">
                    <span class="status-pill status-pending">Active</span>
                    <span class="priority-pill priority-high">High</span>
                </div>
            </div>
            <div>
                <div>
                    <strong>RQL-2026-0546</strong>
                    <span>Accident • Poblacion</span>
                    <small>15 mins ago</small>
                </div>
                <div class="recent-tags">
                    <span class="status-pill status-reviewing">Responding</span>
                    <span class="priority-pill priority-medium">Medium</span>
                </div>
            </div>
            <div>
                <div>
                    <strong>RQL-2026-0545</strong>
                    <span>Medical • Tambo</span>
                    <small>1 hour ago</small>
                </div>
                <div class="recent-tags">
                    <span class="status-pill status-resolved">Resolved</span>
                    <span class="priority-pill priority-high">High</span>
                </div>
            </div>
            <div>
                <div>
                    <strong>RQL-2026-0544</strong>
                    <span>Traffic • Banaybanay</span>
                    <small>2 hours ago</small>
                </div>
                <div class="recent-tags">
                    <span class="status-pill status-resolved">Resolved</span>
                    <span class="priority-pill priority-low">Low</span>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="emergency-type-grid">
    <div class="emergency-type-card fire-card">
        <span class="category-icon"></span>
        <strong>15</strong>
        <p>Fire Incidents</p>
    </div>
    <div class="emergency-type-card traffic-card">
        <span class="category-icon"></span>
        <strong>16</strong>
        <p>Traffic & Accidents</p>
    </div>
    <div class="emergency-type-card medical-card">
        <span class="category-icon"></span>
        <strong>8</strong>
        <p>Medical Emergencies</p>
    </div>
</div>

@endsection
