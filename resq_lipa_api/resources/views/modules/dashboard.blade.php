@extends('layouts.app')

@section('content')

<div class="page-heading">
    <div>
        <h1>Dashboard</h1>
        <p>Operational overview for ResQ-Lipa administrators and officials</p>
    </div>
</div>

<div class="row">

    <div class="col-md-4 mb-3">
        <div class="metric-card">
            <div class="card-body">
                <span>Total Incidents</span>
                <strong>--</strong>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="metric-card">
            <div class="card-body">
                <span>Total Residents</span>
                <strong>--</strong>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="metric-card">
            <div class="card-body">
                <span>Total Officials</span>
                <strong>--</strong>
            </div>
        </div>
    </div>

</div>

@endsection
