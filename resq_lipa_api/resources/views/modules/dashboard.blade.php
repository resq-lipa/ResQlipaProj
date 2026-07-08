@extends('layouts.app')

@section('content')

<div class="mb-6 flex items-start justify-between gap-4">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Dashboard Overview</h1>
        <p class="text-slate-500">Real-time emergency incident monitoring and analytics</p>
    </div>
    <div class="inline-flex items-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-extrabold text-slate-600 shadow-sm">
        Today • Live UI Preview
    </div>
</div>

<!-- Stat cards -->
<div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-blue-500 text-blue-500">
                <i data-feather="file-text" class="h-5 w-5"></i>
            </div>
            <span class="flex items-center gap-1 text-sm font-extrabold text-emerald-500">
                <i data-feather="trending-up" class="h-4 w-4"></i> +12%
            </span>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">47</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Total Reports Today</p>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-rose-500 text-rose-500">
                <i data-feather="alert-octagon" class="h-5 w-5"></i>
            </div>
            <span class="flex items-center gap-1 text-sm font-extrabold text-rose-500">
                <i data-feather="trending-down" class="h-4 w-4"></i> -3
            </span>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">12</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Active Incidents</p>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-slate-500 text-slate-500">
                <i data-feather="clock" class="h-5 w-5"></i>
            </div>
            <span class="flex items-center gap-1 text-sm font-extrabold text-rose-500">
                <i data-feather="trending-down" class="h-4 w-4"></i> -15%
            </span>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">4.2m</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Avg Response Time</p>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-6 flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-full border-[3px] border-emerald-500 text-emerald-500">
                <i data-feather="check-circle" class="h-5 w-5"></i>
            </div>
            <span class="flex items-center gap-1 text-sm font-extrabold text-emerald-500">
                <i data-feather="trending-up" class="h-4 w-4"></i> +8%
            </span>
        </div>
        <strong class="block text-3xl font-black leading-none text-slate-900">35</strong>
        <p class="mt-1.5 font-semibold text-slate-500">Resolved Today</p>
    </div>

</div>

<!-- Main grid -->
<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

    <!-- Incident trend line chart -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Incident Trends (24 Hours)</h2>
        <div class="min-h-[250px]">
            <svg viewBox="0 0 760 220" role="img" aria-label="Dummy incident trend line chart" class="h-[240px] w-full">
                <g style="stroke:#d9dee8; stroke-width:1; stroke-dasharray:3 3;">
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
                <polyline
                    points="40,150 120,168 160,176 220,152 280,104 340,58 400,32 460,40 520,62 580,96 640,132 700,160 740,176"
                    style="fill:none; stroke:#4f8cff; stroke-width:3; stroke-linecap:round; stroke-linejoin:round;">
                </polyline>
                <g style="fill:#667085; font-size:13px;">
                    <text x="40" y="210">00:00</text>
                    <text x="160" y="210">04:00</text>
                    <text x="280" y="210">08:00</text>
                    <text x="400" y="210">12:00</text>
                    <text x="520" y="210">16:00</text>
                    <text x="640" y="210">20:00</text>
                    <text x="720" y="210">24:00</text>
                </g>
            </svg>
            <div class="mt-2 flex items-center justify-center gap-2 font-bold text-blue-500">
                <span class="h-3 w-3 bg-blue-500"></span> Incidents
            </div>
        </div>
    </section>

    <!-- Incidents by type donut -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Incidents by Type</h2>
        <div class="flex min-h-[240px] flex-col items-center justify-center gap-6 sm:flex-row">
            <div
                class="relative h-[170px] w-[170px] rounded-full"
                style="background: conic-gradient(#ef4444 0 34%, #f59e0b 34% 58%, #ec4899 58% 76%, #8b5cf6 76% 90%, #f97316 90% 100%);"
            >
                <div class="absolute inset-[46px] rounded-full bg-white"></div>
            </div>
            <div class="grid gap-2.5">
                <span class="flex items-center gap-2 font-bold text-slate-500"><i class="h-3 w-3 rounded-full bg-red-500"></i> Fire • 15</span>
                <span class="flex items-center gap-2 font-bold text-slate-500"><i class="h-3 w-3 rounded-full bg-amber-500"></i> Traffic • 16</span>
                <span class="flex items-center gap-2 font-bold text-slate-500"><i class="h-3 w-3 rounded-full bg-pink-500"></i> Medical • 8</span>
                <span class="flex items-center gap-2 font-bold text-slate-500"><i class="h-3 w-3 rounded-full bg-violet-500"></i> Crime • 5</span>
            </div>
        </div>
    </section>

    <!-- Reports by barangay bar chart -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Reports by Barangay</h2>
        <div class="grid min-h-[260px] grid-cols-5 items-end gap-5 border-b-2 border-l-2 border-slate-300 px-6 pb-2 pt-5">
            <div class="grid items-end justify-items-center gap-2 text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-blue-500" style="height: 190px;"></span>
                <strong>Poblacion</strong>
                <small class="font-black text-blue-500">12</small>
            </div>
            <div class="grid items-end justify-items-center gap-2 text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-blue-500" style="height: 142.5px;"></span>
                <strong>Balete</strong>
                <small class="font-black text-blue-500">9</small>
            </div>
            <div class="grid items-end justify-items-center gap-2 text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-blue-500" style="height: 110px;"></span>
                <strong>Tambo</strong>
                <small class="font-black text-blue-500">7</small>
            </div>
            <div class="grid items-end justify-items-center gap-2 text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-blue-500" style="height: 95px;"></span>
                <strong>Banaybanay</strong>
                <small class="font-black text-blue-500">6</small>
            </div>
            <div class="grid items-end justify-items-center gap-2 text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-blue-500" style="height: 80px;"></span>
                <strong>Tibig</strong>
                <small class="font-black text-blue-500">5</small>
            </div>
        </div>
    </section>

    <!-- Recent incidents -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-black text-slate-900">Recent Incidents</h2>
            <a href="/incidents" class="text-sm font-extrabold text-blue-600 hover:text-blue-700">View All</a>
        </div>
        <div class="grid gap-3">

            <div class="flex items-start justify-between gap-3.5 rounded-xl bg-slate-50 p-4">
                <div>
                    <strong class="mb-2 block text-slate-700">RQL-2026-0547</strong>
                    <span class="block font-bold text-slate-500">Fire • Balete</span>
                    <small class="block text-slate-400">2 mins ago</small>
                </div>
                <div class="grid justify-items-end gap-1.5">
                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">Active</span>
                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">High</span>
                </div>
            </div>

            <div class="flex items-start justify-between gap-3.5 rounded-xl bg-slate-50 p-4">
                <div>
                    <strong class="mb-2 block text-slate-700">RQL-2026-0546</strong>
                    <span class="block font-bold text-slate-500">Accident • Poblacion</span>
                    <small class="block text-slate-400">15 mins ago</small>
                </div>
                <div class="grid justify-items-end gap-1.5">
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700">Responding</span>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Medium</span>
                </div>
            </div>

            <div class="flex items-start justify-between gap-3.5 rounded-xl bg-slate-50 p-4">
                <div>
                    <strong class="mb-2 block text-slate-700">RQL-2026-0545</strong>
                    <span class="block font-bold text-slate-500">Medical • Tambo</span>
                    <small class="block text-slate-400">1 hour ago</small>
                </div>
                <div class="grid justify-items-end gap-1.5">
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">Resolved</span>
                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">High</span>
                </div>
            </div>

            <div class="flex items-start justify-between gap-3.5 rounded-xl bg-slate-50 p-4">
                <div>
                    <strong class="mb-2 block text-slate-700">RQL-2026-0544</strong>
                    <span class="block font-bold text-slate-500">Traffic • Banaybanay</span>
                    <small class="block text-slate-400">2 hours ago</small>
                </div>
                <div class="grid justify-items-end gap-1.5">
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">Resolved</span>
                    <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-bold text-slate-600">Low</span>
                </div>
            </div>

        </div>
    </section>

</div>

<!-- Emergency type summary cards -->
<div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-3">

    <div class="min-h-[150px] rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #ef001e, #ff1744);">
        <span class="block h-8 w-8 rounded-full border-4 border-white/90"></span>
        <strong class="mt-5 block text-3xl">15</strong>
        <p class="mt-1 font-bold">Fire Incidents</p>
    </div>

    <div class="min-h-[150px] rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #f5b400, #d98d00);">
        <span class="block h-8 w-8 rounded-full border-4 border-white/90"></span>
        <strong class="mt-5 block text-3xl">16</strong>
        <p class="mt-1 font-bold">Traffic &amp; Accidents</p>
    </div>

    <div class="min-h-[150px] rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #ec4899, #e6007a);">
        <span class="block h-8 w-8 rounded-full border-4 border-white/90"></span>
        <strong class="mt-5 block text-3xl">8</strong>
        <p class="mt-1 font-bold">Medical Emergencies</p>
    </div>

</div>

@endsection