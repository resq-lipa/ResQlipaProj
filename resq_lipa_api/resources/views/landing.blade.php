<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa · Incident Reporting for Lipa City</title>
    <meta name="description" content="Report emergencies and incidents in Lipa City from your phone. ResQ-Lipa pins the exact location, routes the report to the right barangay, and tracks it until it is resolved.">
    <meta name="theme-color" content="#6B0013">
    <link rel="icon" type="image/png" href="{{ asset('images/resq-lipa-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif; }
        .font-display { font-family: "Bricolage Grotesque", "Plus Jakarta Sans", ui-sans-serif, sans-serif; letter-spacing: -0.02em; }

        /* Phone frame around the real app screenshots */
        .phone { border-radius: 2.6rem; padding: 0.55rem; background: #0f0f14; box-shadow: 0 40px 80px -30px rgba(40, 0, 10, .55), inset 0 0 0 2px #2a2a33; }
        .phone img { display: block; width: 100%; border-radius: 2.1rem; }

        /* Scroll-in animation; skipped for people who prefer reduced motion */
        .reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s ease, transform .7s ease; }
        .reveal.in { opacity: 1; transform: none; }
        .float-slow { animation: float 6s ease-in-out infinite; }
        .float-slower { animation: float 8s ease-in-out infinite reverse; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            .float-slow, .float-slower { animation: none; }
        }

        /* Header sits on the maroon hero (white text) until the page scrolls. */
        #site-header:not(.is-solid) .hdr-brand { color: #fff; }
        #site-header:not(.is-solid) .hdr-pill { background: rgba(255,255,255,.1); color: rgba(255,255,255,.9); --tw-ring-color: rgba(255,255,255,.2); }
        #site-header:not(.is-solid) .hdr-pill a:hover { background: rgba(255,255,255,.15); color: #fff; }
        #site-header:not(.is-solid) .hdr-getapp { color: #fff; }
        #site-header:not(.is-solid) .hdr-getapp:hover { background: rgba(255,255,255,.12); }
        #site-header:not(.is-solid) .hdr-login { background: #fff; color: #6B0013; }
        #site-header:not(.is-solid) .hdr-menu { color: #fff; --tw-ring-color: rgba(255,255,255,.35); }
        #site-header.is-solid { background: rgba(255,255,255,.88); backdrop-filter: blur(16px); box-shadow: 0 1px 2px rgba(15,23,42,.06); }

        .tab-btn[aria-selected="true"] { background: #6B0013; color: #fff; box-shadow: 0 10px 25px -10px rgba(107, 0, 19, .6); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { scrollbar-width: none; }
    </style>
</head>
<body class="bg-[#fbf8f7] text-slate-800 antialiased">

@php
    /*
    |--------------------------------------------------------------------------
    | APP DOWNLOAD LINK
    |--------------------------------------------------------------------------
    | Points at public/downloads/resq-lipa.apk once it has been uploaded (see
    | AppReleaseService / `php artisan app:release`). Until then, every
    | "Download the app" button shows "Coming soon" instead of downloading.
    */
    $appDownloadUrl = app(\App\Services\AppReleaseService::class)->downloadUrl() ?? '#';
    $appDownloadReady = $appDownloadUrl !== '#';

    // Images are cached by browsers for a week; the ?v= stamp changes when a
    // file is replaced, so new screenshots show up right away.
    $img = fn (string $path) => asset($path) . '?v=' . (@filemtime(public_path($path)) ?: 1);

    $loggedIn = session()->has('user_id');
    $portalUrl = $loggedIn ? '/dashboard' : '/login';
    $portalLabel = $loggedIn ? 'Dashboard' : 'Log in';

    // Small inline icon set (stroke icons) so the page needs no icon library.
    $icon = fn (string $name, string $class = 'h-6 w-6') => match ($name) {
        'bolt'   => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>',
        'pin'    => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
        'route'  => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/></svg>',
        'bell'   => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>',
        'map'    => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/></svg>',
        'shield' => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
        'phone'  => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>',
        'download' => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/></svg>',
        'check'  => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>',
        'id'     => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M15 9h3M15 13h3M6 16c.5-1.5 1.7-2 3-2s2.5.5 3 2"/></svg>',
        'lock'   => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>',
        'arrow'  => '<svg class="'.$class.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>',
        default  => '',
    };
@endphp

<!-- ================= Header ================= -->
<header id="site-header" class="fixed inset-x-0 top-0 z-50 transition-all duration-300">
    <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-3.5 sm:px-8">
        <a href="#top" class="flex shrink-0 items-center gap-2.5">
            <img src="{{ asset('images/resq-lipa-logo.png') }}" alt="" class="h-10 w-10 rounded-xl shadow-md">
            <span class="hdr-brand font-display text-xl font-extrabold text-[#2a0009] transition-colors">ResQ-Lipa</span>
        </a>

        <div class="hdr-pill hidden items-center gap-1 rounded-full bg-white/70 p-1 text-sm font-semibold text-slate-600 shadow-sm ring-1 ring-slate-200/70 backdrop-blur lg:flex">
            <a href="#features" class="rounded-full px-4 py-2 transition hover:bg-white hover:text-[#6B0013]">Features</a>
            <a href="#tour" class="rounded-full px-4 py-2 transition hover:bg-white hover:text-[#6B0013]">App tour</a>
            <a href="#how" class="rounded-full px-4 py-2 transition hover:bg-white hover:text-[#6B0013]">How it works</a>
            <a href="#about" class="rounded-full px-4 py-2 transition hover:bg-white hover:text-[#6B0013]">About</a>
        </div>

        <div class="flex items-center gap-2">
            <a href="#download" class="hdr-getapp hidden rounded-full px-4 py-2.5 text-sm font-bold text-[#6B0013] transition hover:bg-red-50 sm:inline-flex">Get the app</a>
            <a href="{{ $portalUrl }}" class="hdr-login rounded-full bg-[#6B0013] px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-red-900/20 transition hover:-translate-y-0.5 hover:bg-[#50000f]">{{ $portalLabel }}</a>
            <button id="menu-toggle" type="button" class="hdr-menu inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-700 ring-1 ring-slate-200 lg:hidden" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </nav>

    <!-- Mobile menu -->
    <div id="mobile-menu" class="hidden border-t border-slate-100 bg-white px-5 pb-5 pt-2 shadow-xl lg:hidden">
        <div class="flex flex-col text-base font-semibold text-slate-700">
            <a href="#features" class="rounded-xl px-3 py-3 hover:bg-slate-50">Features</a>
            <a href="#tour" class="rounded-xl px-3 py-3 hover:bg-slate-50">App tour</a>
            <a href="#how" class="rounded-xl px-3 py-3 hover:bg-slate-50">How it works</a>
            <a href="#about" class="rounded-xl px-3 py-3 hover:bg-slate-50">About</a>
            <a href="#download" class="mt-2 rounded-xl bg-red-50 px-3 py-3 text-[#6B0013]">Get the app</a>
        </div>
    </div>
</header>

<main id="top">

<!-- ================= Hero ================= -->
<section class="relative overflow-hidden bg-linear-to-br from-[#3d000d] via-[#6B0013] to-[#a3162f] pt-28 text-white sm:pt-32">
    <div class="pointer-events-none absolute inset-0">
        <img src="{{ asset('images/lipa-city.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-[0.12] mix-blend-luminosity">
        <div class="absolute -top-40 right-[-10%] h-[36rem] w-[36rem] rounded-full bg-[#ff5a6e]/25 blur-3xl"></div>
        <div class="absolute bottom-[-10rem] left-[-15%] h-[28rem] w-[28rem] rounded-full bg-orange-400/20 blur-3xl"></div>
        <div class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] opacity-[0.06] [background-size:22px_22px]"></div>
    </div>

    <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 pb-20 sm:px-8 lg:grid-cols-[1.05fr_0.95fr] lg:gap-8 lg:pb-28">
        <div class="reveal text-center lg:text-left">
            <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-white/90 ring-1 ring-white/20 backdrop-blur">
                <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span></span>
                Serving Lipa City, Batangas
            </p>
            <h1 class="font-display mb-6 text-[2.5rem] font-extrabold leading-[1.05] text-white sm:text-[3.4rem] lg:text-[3.9rem]">
                Report emergencies in seconds.
                <span class="block bg-linear-to-r from-[#ffc2cb] to-[#ffb07a] bg-clip-text text-transparent">Help knows exactly where.</span>
            </h1>
            <p class="mx-auto mb-9 max-w-xl text-lg leading-8 text-white/75 lg:mx-0">
                ResQ-Lipa lets residents report emergencies and incidents from their phone with photos and an exact map pin. Each report goes straight to the barangay where it happened, officials track it until it is resolved, and the city sees every incident on one live map.
            </p>
            <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-start">
                <a href="#download" class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-white px-7 py-4 font-bold text-[#6B0013] shadow-xl shadow-black/20 transition hover:-translate-y-0.5 hover:bg-[#fff1f3] sm:w-auto">
                    {!! $icon('download', 'h-5 w-5') !!} Download the app
                </a>
                <a href="{{ $portalUrl }}" class="inline-flex w-full items-center justify-center gap-2 rounded-2xl px-7 py-4 font-bold text-white ring-1 ring-white/40 transition hover:-translate-y-0.5 hover:bg-white/10 sm:w-auto">
                    {{ $loggedIn ? 'Go to dashboard' : 'Staff portal log in' }} {!! $icon('arrow', 'h-4 w-4') !!}
                </a>
            </div>
            <ul class="mt-8 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-semibold text-white/70 lg:justify-start">
                <li class="flex items-center gap-1.5"><span class="text-emerald-300">{!! $icon('check', 'h-4 w-4') !!}</span>Free for residents</li>
                <li class="flex items-center gap-1.5"><span class="text-emerald-300">{!! $icon('check', 'h-4 w-4') !!}</span>No approval wait</li>
                <li class="flex items-center gap-1.5"><span class="text-emerald-300">{!! $icon('check', 'h-4 w-4') !!}</span>Covers all of Lipa City</li>
            </ul>
        </div>

        <!-- Real app screenshots -->
        <div class="reveal relative mx-auto h-[30rem] w-full max-w-[26rem] sm:h-[36rem] lg:h-[40rem]">
            <div class="phone float-slower absolute left-0 top-10 w-[56%] rotate-[-6deg] sm:top-14">
                <img src="{{ $img('images/screens/report.webp') }}" alt="ResQ-Lipa report incident screen" loading="eager">
            </div>
            <div class="phone float-slow absolute right-0 top-0 w-[60%] rotate-[4deg]">
                <img src="{{ $img('images/screens/home.webp') }}" alt="ResQ-Lipa resident home screen" loading="eager">
            </div>
            <!-- Floating status chips -->
            <div class="absolute -left-2 bottom-16 flex items-center gap-3 rounded-2xl bg-white/95 px-4 py-3 shadow-xl ring-1 ring-slate-100 backdrop-blur sm:-left-8">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-red-50 text-[#B42336]">{!! $icon('route', 'h-5 w-5') !!}</span>
                <div class="text-left">
                    <div class="text-xs font-semibold text-slate-400">Routed to</div>
                    <div class="text-sm font-bold text-slate-800">The barangay where it happened</div>
                </div>
            </div>
            <div class="absolute -right-2 bottom-4 flex items-center gap-3 rounded-2xl bg-white/95 px-4 py-3 shadow-xl ring-1 ring-slate-100 backdrop-blur sm:-right-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">{!! $icon('check', 'h-5 w-5') !!}</span>
                <div class="text-left">
                    <div class="text-xs font-semibold text-slate-400">Status</div>
                    <div class="text-sm font-bold text-emerald-700">Resolved</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= Live numbers ================= -->
@if($stats['reports'] > 0)
<section class="relative z-10 -mt-10 px-5 sm:-mt-12 sm:px-8">
    <div class="reveal mx-auto grid max-w-5xl grid-cols-3 overflow-hidden rounded-3xl bg-[#2a0009] ring-4 ring-[#fbf8f7] text-white shadow-2xl shadow-red-950/20">
        @foreach([
            [$stats['reports'], 'Incidents reported'],
            [$stats['resolved'], 'Resolved'],
            [$stats['barangays'], 'Barangays reached'],
        ] as [$value, $label])
            <div class="border-white/10 px-3 py-7 text-center sm:py-9 [&:not(:first-child)]:border-l">
                <div class="font-display text-3xl font-extrabold sm:text-5xl">{{ number_format($value) }}</div>
                <div class="mt-1 text-xs font-semibold text-white/60 sm:text-sm">{{ $label }}</div>
            </div>
        @endforeach
    </div>
</section>
@endif

<!-- ================= Features ================= -->
<section id="features" class="scroll-mt-24 px-5 py-24 sm:px-8 sm:py-28">
    <div class="mx-auto max-w-7xl">
        <div class="reveal mx-auto mb-14 max-w-2xl text-center">
            <p class="mb-3 text-sm font-bold uppercase tracking-widest text-[#B42336]">What it does</p>
            <h2 class="font-display text-4xl font-extrabold text-[#2a0009] sm:text-5xl">Everything a report needs to reach the right people</h2>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['bolt', 'Report in seconds', 'Tap a category (fire, accident, medical, crime, traffic or disaster), describe what is happening and send. Photos are optional.', 'bg-red-50 text-[#B42336]'],
                ['pin', 'Exact location', 'GPS fills in where you are, or drop a pin on the map. Locations are kept within Lipa City so every report is actionable.', 'bg-orange-50 text-orange-600'],
                ['route', 'Routed automatically', 'The report goes to the barangay where the incident is, not where the reporter lives, and its officials are notified right away.', 'bg-amber-50 text-amber-600'],
                ['bell', 'Live status updates', 'Pending, Reviewing, Resolved: residents get a notification each time officials move their report forward.', 'bg-blue-50 text-blue-600'],
                ['map', 'Citywide picture', 'Officials and city staff see incidents on a live map with filters, analytics and exportable reports.', 'bg-emerald-50 text-emerald-600'],
                ['shield', 'Built-in screening', 'Reports are categorized automatically and possible false reports are flagged for an official to review.', 'bg-violet-50 text-violet-600'],
            ] as $i => [$ic, $title, $body, $tint])
                <div class="reveal group rounded-3xl bg-white p-7 shadow-sm ring-1 ring-slate-100 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-red-900/5" style="transition-delay: {{ $i * 60 }}ms">
                    <div class="mb-5 inline-flex h-12 w-12 items-center justify-center rounded-2xl {{ $tint }} transition group-hover:scale-110">{!! $icon($ic) !!}</div>
                    <h3 class="font-display mb-2 text-xl font-bold text-[#2a0009]">{{ $title }}</h3>
                    <p class="leading-7 text-slate-600">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ================= App tour (real screenshots) ================= -->
<section id="tour" class="scroll-mt-24 overflow-hidden bg-white px-5 py-24 sm:px-8 sm:py-28">
    <div class="mx-auto max-w-7xl">
        <div class="reveal mx-auto mb-10 max-w-2xl text-center">
            <p class="mb-3 text-sm font-bold uppercase tracking-widest text-[#B42336]">App tour</p>
            <h2 class="font-display text-4xl font-extrabold text-[#2a0009] sm:text-5xl">One app, built for both sides of a report</h2>
        </div>

        <div class="reveal mb-12 flex justify-center">
            <div role="tablist" class="inline-flex rounded-2xl bg-slate-100 p-1.5 text-sm font-bold text-slate-600">
                <button type="button" role="tab" class="tab-btn rounded-xl px-5 py-2.5 transition sm:px-7" aria-selected="true" data-tab="residents">For residents</button>
                <button type="button" role="tab" class="tab-btn rounded-xl px-5 py-2.5 transition sm:px-7" aria-selected="false" data-tab="officials">For barangay officials</button>
            </div>
        </div>

        @foreach([
            'residents' => [
                ['home', 'Home', 'Your location, the six emergency categories and your latest reports on one screen.'],
                ['report', 'Report an incident', 'Category, description, GPS or map pin, and photos from the camera or gallery, with a 911 shortcut at the top.'],
                ['notifications', 'Stay updated', 'Get notified the moment officials start reviewing or resolve your report.'],
            ],
            'officials' => [
                ['official', 'Barangay dashboard', 'Pending, reviewing and resolved counts, plus every report routed to your barangay.'],
                ['map', 'Live map', 'Color-coded pins inside your barangay’s boundary, your location, and road directions to any incident.'],
                ['detail', 'Respond and update', 'Full report details, directions to the scene, and one-tap status updates.'],
            ],
        ] as $tab => $screens)
            <div class="tab-panel {{ $tab === 'residents' ? '' : 'hidden' }}" data-panel="{{ $tab }}" role="tabpanel">
                <div class="no-scrollbar -mx-5 flex snap-x snap-mandatory gap-6 overflow-x-auto px-5 pb-4 md:mx-0 md:grid md:grid-cols-3 md:gap-8 md:overflow-visible md:px-0">
                    @foreach($screens as [$shot, $title, $body])
                        <figure class="w-[72%] shrink-0 snap-center sm:w-[46%] md:w-auto">
                            <div class="phone mx-auto max-w-[17rem] transition duration-500 hover:-translate-y-2">
                                <img src="{{ $img('images/screens/'.$shot.'.webp') }}" alt="ResQ-Lipa {{ strtolower($title) }} screen" loading="lazy">
                            </div>
                            <figcaption class="mx-auto mt-6 max-w-[17rem] text-center">
                                <div class="font-display text-lg font-bold text-[#2a0009]">{{ $title }}</div>
                                <p class="mt-1 text-sm leading-6 text-slate-500">{{ $body }}</p>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
                <p class="mt-4 text-center text-xs font-semibold text-slate-400 md:hidden">Swipe to see more &rarr;</p>
            </div>
        @endforeach
    </div>
</section>

<!-- ================= How it works ================= -->
<section id="how" class="scroll-mt-24 px-5 py-24 sm:px-8 sm:py-28">
    <div class="mx-auto max-w-6xl">
        <div class="reveal mx-auto mb-14 max-w-2xl text-center">
            <p class="mb-3 text-sm font-bold uppercase tracking-widest text-[#B42336]">How it works</p>
            <h2 class="font-display text-4xl font-extrabold text-[#2a0009] sm:text-5xl">From report to resolved</h2>
        </div>
        <div class="relative">
        <div class="absolute left-0 right-0 top-7 hidden h-0.5 bg-linear-to-r from-transparent via-[#B42336]/30 to-transparent md:block" aria-hidden="true"></div>
        <ol class="relative grid gap-6 md:grid-cols-4">
            @foreach([
                ['Sign up', 'Create an account in the app and confirm your email. You can report right away.'],
                ['Send a report', 'Choose a category, describe what is happening, add photos and pin the spot.'],
                ['Officials respond', 'The barangay where it happened is notified and starts reviewing.'],
                ['Track to the end', 'Follow the status until the incident is marked resolved.'],
            ] as $i => [$title, $body])
                <li class="reveal relative rounded-3xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-100 md:bg-transparent md:p-0 md:shadow-none md:ring-0" style="transition-delay: {{ $i * 80 }}ms">
                    <div class="font-display relative mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-linear-to-br from-[#7F1024] to-[#B42336] text-xl font-extrabold text-white shadow-lg shadow-red-900/25 ring-8 ring-[#fbf8f7]">{{ $i + 1 }}</div>
                    <h3 class="font-display mb-2 text-lg font-bold text-[#2a0009]">{{ $title }}</h3>
                    <p class="text-sm leading-6 text-slate-600">{{ $body }}</p>
                </li>
            @endforeach
        </ol>
        </div>
    </div>
</section>

<!-- ================= About / why ================= -->
<section id="about" class="scroll-mt-24 px-5 pb-24 sm:px-8 sm:pb-28">
    <div class="mx-auto grid max-w-7xl items-center gap-12 overflow-hidden rounded-[2.5rem] bg-[#2a0009] p-8 text-white sm:p-12 lg:grid-cols-2 lg:p-16">
        <div class="reveal">
            <p class="mb-3 text-sm font-bold uppercase tracking-widest text-white/50">Why ResQ-Lipa</p>
            <h2 class="font-display mb-6 text-4xl font-extrabold leading-tight sm:text-5xl">One place for every incident in the city</h2>
            <p class="mb-5 text-lg leading-8 text-white/75">
                Incidents in Lipa City reach responders through many different channels: phone calls, walk-ins, messages and public social media posts. Reports end up scattered, often without an exact location, and there is no single record of what happened, where, and whether it was handled.
            </p>
            <p class="text-lg leading-8 text-white/75">
                ResQ-Lipa brings reporting into one system. Every report arrives with a pinned location and a clear category, goes to the barangay that can act on it, and is tracked from start to finish, giving the city the data it needs to spot patterns and plan ahead.
            </p>
            <div class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach(['Exact location on every report', 'Routed to the right barangay', 'Tracked until resolved', 'Citywide data for planning'] as $point)
                    <div class="flex items-center gap-3 rounded-2xl bg-white/5 px-4 py-3 ring-1 ring-white/10">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300">{!! $icon('check', 'h-4 w-4') !!}</span>
                        <span class="text-sm font-semibold">{{ $point }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="reveal relative">
            <div class="relative overflow-hidden rounded-3xl">
                <img src="{{ asset('images/lipa-city.jpg') }}" alt="Lipa City skyline" class="h-72 w-full object-cover sm:h-96" loading="lazy">
                <div class="absolute inset-0 bg-linear-to-t from-[#2a0009] via-transparent to-transparent"></div>
            </div>
            <div class="phone absolute -bottom-6 right-4 w-32 rotate-[5deg] sm:w-40">
                <img src="{{ $img('images/screens/map.webp') }}" alt="ResQ-Lipa live map of incidents" loading="lazy">
            </div>
        </div>
    </div>
</section>

<!-- ================= Trust ================= -->
<section class="px-5 pb-24 sm:px-8 sm:pb-28">
    <div class="mx-auto max-w-7xl">
        <div class="reveal mx-auto mb-12 max-w-2xl text-center">
            <p class="mb-3 text-sm font-bold uppercase tracking-widest text-[#B42336]">Built for trust</p>
            <h2 class="font-display text-4xl font-extrabold text-[#2a0009] sm:text-5xl">Open to everyone, accountable for every report</h2>
        </div>
        <div class="grid gap-5 md:grid-cols-3">
            @foreach([
                ['id', 'Accountable accounts', 'Every resident account has a confirmed email and a valid ID on file, so misuse can be traced back to its source.'],
                ['shield', 'Screened reports', 'Each report is checked automatically. Suspicious ones are flagged, and an official always makes the final call.'],
                ['lock', 'Privacy first', 'Reporter details are only visible to the officials handling the report, in line with the Data Privacy Act (RA 10173).'],
            ] as $i => [$ic, $title, $body])
                <div class="reveal rounded-3xl border border-slate-200/70 bg-white p-7" style="transition-delay: {{ $i * 80 }}ms">
                    <div class="mb-4 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#6B0013] text-white">{!! $icon($ic, 'h-5 w-5') !!}</div>
                    <h3 class="font-display mb-2 text-lg font-bold text-[#2a0009]">{{ $title }}</h3>
                    <p class="leading-7 text-slate-600">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ================= Download ================= -->
<section id="download" class="scroll-mt-24 px-5 pb-16 sm:px-8">
    <div class="reveal relative mx-auto max-w-7xl overflow-hidden rounded-[2.5rem] bg-linear-to-br from-[#7F1024] via-[#9d1830] to-[#B42336] px-8 py-14 text-white sm:px-14 lg:py-16">
        <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-32 left-10 h-72 w-72 rounded-full bg-orange-300/20 blur-3xl"></div>
        <div class="relative grid items-center gap-10 lg:grid-cols-[1.3fr_0.7fr]">
            <div>
                <h2 class="font-display mb-4 text-4xl font-extrabold leading-tight sm:text-5xl">Get ResQ-Lipa on your phone</h2>
                <p class="mb-8 max-w-xl text-lg leading-8 text-white/80">Sign up in minutes and keep emergency reporting and hotlines one tap away. Free for everyone in Lipa City.</p>
                <div class="flex flex-col gap-3 sm:flex-row">
                    {{-- Uses $appDownloadUrl from the top of this file. --}}
                    <a href="{{ $appDownloadReady ? $appDownloadUrl : '#download' }}"
                       @if($appDownloadReady) download @else aria-disabled="true" data-coming-soon @endif
                       class="inline-flex items-center justify-center gap-3 rounded-2xl bg-white px-7 py-4 text-[#6B0013] shadow-xl transition hover:-translate-y-0.5">
                        {!! $icon('download', 'h-6 w-6') !!}
                        <span class="text-left leading-tight">
                            <span class="block text-xs font-semibold text-slate-500">{{ $appDownloadReady ? 'Download for' : 'Coming soon for' }}</span>
                            <span class="block text-lg font-extrabold">Android</span>
                        </span>
                    </a>
                    <a href="{{ $portalUrl }}" class="inline-flex items-center justify-center gap-2 rounded-2xl px-7 py-4 font-bold text-white ring-1 ring-white/40 transition hover:bg-white/10">
                        Barangay or city staff? {{ $loggedIn ? 'Open dashboard' : 'Log in' }} {!! $icon('arrow', 'h-4 w-4') !!}
                    </a>
                </div>
                <p id="coming-soon-note" class="mt-4 hidden text-sm font-semibold text-white/85">The app download link is coming soon. Check back here.</p>
            </div>
            <div class="relative mx-auto hidden w-52 lg:block">
                <div class="phone rotate-[6deg]"><img src="{{ $img('images/screens/login.webp') }}" alt="ResQ-Lipa sign in screen" loading="lazy"></div>
            </div>
        </div>
    </div>
</section>

<!-- ================= Emergency ================= -->
<section id="hotlines" class="px-5 pb-20 sm:px-8">
    <div class="reveal mx-auto flex max-w-7xl flex-col items-center gap-6 rounded-3xl bg-amber-50 px-8 py-8 ring-1 ring-amber-200 sm:flex-row sm:justify-between">
        <div class="flex items-center gap-4 text-center sm:text-left">
            <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-100 text-orange-700 sm:flex">{!! $icon('phone') !!}</span>
            <div>
                <h2 class="font-display text-xl font-bold text-amber-950">In immediate danger? Call first.</h2>
                <p class="text-amber-900/80">Call 911 right away, then send a report once you are safe.</p>
            </div>
        </div>
        <a href="tel:911" class="inline-flex shrink-0 items-center gap-2 rounded-2xl bg-[#E65100] px-8 py-3.5 text-lg font-extrabold text-white shadow-lg shadow-orange-900/20 transition hover:-translate-y-0.5 hover:bg-[#c64600]">
            {!! $icon('phone', 'h-5 w-5') !!} Call 911
        </a>
    </div>
</section>

</main>

<!-- ================= Footer ================= -->
<footer class="bg-[#1a0006] px-5 pb-8 pt-16 text-white/70 sm:px-8">
    <div class="mx-auto grid max-w-7xl gap-10 border-b border-white/10 pb-12 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
        <div>
            <div class="mb-4 flex items-center gap-3">
                <img src="{{ asset('images/resq-lipa-logo.png') }}" alt="" class="h-11 w-11 rounded-xl">
                <img src="{{ asset('images/LC_logo.jpg') }}" alt="City of Lipa seal" class="h-11 w-11 rounded-full bg-white object-cover">
            </div>
            <div class="font-display text-xl font-extrabold text-white">ResQ-Lipa</div>
            <p class="mt-2 max-w-xs text-sm leading-6">Incident reporting and monitoring system for Lipa City, Batangas.</p>
        </div>
        <div>
            <h3 class="mb-4 text-sm font-bold uppercase tracking-widest text-white">Explore</h3>
            <ul class="space-y-2.5 text-sm">
                <li><a href="#features" class="transition hover:text-white">Features</a></li>
                <li><a href="#tour" class="transition hover:text-white">App tour</a></li>
                <li><a href="#how" class="transition hover:text-white">How it works</a></li>
                <li><a href="#about" class="transition hover:text-white">About</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-4 text-sm font-bold uppercase tracking-widest text-white">Get started</h3>
            <ul class="space-y-2.5 text-sm">
                <li><a href="#download" class="transition hover:text-white">Download the app</a></li>
                <li><a href="{{ $portalUrl }}" class="transition hover:text-white">Staff portal {{ $loggedIn ? '(dashboard)' : 'log in' }}</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-4 text-sm font-bold uppercase tracking-widest text-white">Emergency</h3>
            <a href="tel:911" class="font-display text-3xl font-extrabold text-white transition hover:text-orange-300">911</a>
            <p class="mt-1 text-sm">More local hotlines are in the app, even before you sign in.</p>
        </div>
    </div>
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 pt-6 text-xs sm:flex-row">
        <span>&copy; {{ date('Y') }} ResQ-Lipa. All rights reserved.</span>
        <a href="#top" class="font-semibold transition hover:text-white">Back to top &uarr;</a>
    </div>
</footer>

<script>
    (function () {
        // Header gets a solid background after scrolling a little.
        const header = document.getElementById('site-header');
        const onScroll = () => {
            // Solid white once scrolled, or while the mobile menu is open.
            const solid = window.scrollY > 10 || !document.getElementById('mobile-menu').classList.contains('hidden');
            header.classList.toggle('is-solid', solid);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // Mobile menu
        const toggle = document.getElementById('menu-toggle');
        const menu = document.getElementById('mobile-menu');
        toggle.addEventListener('click', () => {
            const open = menu.classList.toggle('hidden') === false;
            toggle.setAttribute('aria-expanded', String(open));
            onScroll();
        });
        menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
            menu.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }));

        // App tour tabs
        document.querySelectorAll('.tab-btn').forEach(btn => btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach(b => b.setAttribute('aria-selected', String(b === btn)));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('hidden', p.dataset.panel !== btn.dataset.tab));
        }));

        // Download placeholder: explain instead of doing nothing.
        document.querySelectorAll('[data-coming-soon]').forEach(el => el.addEventListener('click', e => {
            e.preventDefault();
            document.getElementById('coming-soon-note').classList.remove('hidden');
        }));

        // Reveal sections as they scroll into view.
        const items = document.querySelectorAll('.reveal');
        if (!('IntersectionObserver' in window)) { items.forEach(el => el.classList.add('in')); return; }
        const io = new IntersectionObserver(entries => entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('in'); io.unobserve(entry.target); }
        }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach(el => io.observe(el));
    })();
</script>
</body>
</html>
