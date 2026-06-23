@extends('layouts.app')

@section('content')

<h2 class="fw-bold mb-4">
    Dashboard
</h2>

<div class="row">

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                Total Incidents
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                Total Residents
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                Total Officials
            </div>
        </div>
    </div>

</div>

@endsection