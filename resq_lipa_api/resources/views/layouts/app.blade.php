<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa {{ session('user_role') === 'official' ? 'Official' : 'Admin' }} Portal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/resq-lipa-logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script src="https://unpkg.com/feather-icons"></script>
</head>

<body class="portal bg-slate-100">

<div class="flex h-screen overflow-hidden">

    <!-- ================= Sidebar ================= -->
    <aside id="sidebar" class="flex h-screen w-72 shrink-0 flex-col bg-[#6B0013] text-white transition-all duration-300">

        <div class="border-b border-white/10 p-6">
            <div id="sidebar-header" class="flex items-center gap-4 transition-all duration-300">

                <img src="{{ asset('images/resq-lipa-logo.png') }}" alt="ResQ-Lipa" class="h-14 w-14 shrink-0 rounded-xl object-cover shadow-md ring-2 ring-white/20">
                <div id="sidebar-brand">
                    <h1 class="text-xl font-bold">ResQ-Lipa</h1>
                    <p class="text-sm text-white/70">{{ session('user_role') === 'official' ? 'Official' : 'Admin' }} Portal</p>
                </div>

            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-4 py-6">
            <div class="space-y-2">
                <a href="/dashboard" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('dashboard') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="home" class="h-5 w-5"></i>
                    <span class="sidebar-text">Dashboard</span>
                </a>

                @if(session('user_role') === 'admin')
                <a href="/users" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('users') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="users"></i>
                    <span class="sidebar-text">User Accounts</span>
                </a>
                @endif

                <a href="/incidents" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('incidents') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="alert-triangle"></i>
                    <span class="sidebar-text">Incident Reports</span>
                </a>

                <a href="/dismissed-reports" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('dismissed-reports') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="slash"></i>
                    <span class="sidebar-text">Dismissed Reports</span>
                </a>

                <a href="/map" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('map') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="map"></i>
                    <span class="sidebar-text">Interactive Map</span>
                </a>

                @if(session('user_role') === 'admin')
                <a href="/analytics" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('analytics') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="cpu"></i>
                    <span class="sidebar-text">AI Performance</span>
                </a>

                <a href="/activity-logs" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('activity-logs') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="activity"></i>
                    <span class="sidebar-text">Activity Logs</span>
                </a>
                @endif
            </div>
        </nav>

        <div class="mt-auto border-t border-white/10 p-6">
            <button id="logout-open" type="button" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-white/10 py-3 font-medium transition hover:bg-white/20">
                <i data-feather="log-out"></i>
                <span class="sidebar-text">Logout</span>
            </button>
        </div>

    </aside>

    <!-- ================= Main ================= -->
    <div class="flex h-screen flex-1 flex-col overflow-hidden">

        <!-- Topbar -->
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-8 shadow-sm backdrop-blur-md">
            <div class="flex items-center gap-4">
                <button id="sidebar-toggle" class="rounded-lg cursor-pointer p-2 text-gray-600 transition hover:bg-slate-100">
                    <i data-feather="menu"></i>
                </button>
                <div>
                    <h2 id="current-date" class="text-xl font-bold text-gray-800"></h2>
                    <p id="current-time" class="text-sm text-gray-500"></p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <div class="font-semibold text-gray-800">
                        {{ session('user_name', 'Administrator') }}
                    </div>
                    <div class="text-sm text-gray-500">
                        {{ ucfirst(session('user_role', 'Admin')) }}
                    </div>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#6B0013] text-lg font-bold text-white">
                    {{ strtoupper(substr(session('user_name', 'A'),0,1)) }}
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto px-8 pb-8"> <!-- No padding on top on purpose -->

            @if(session('success') && !request()->is('users'))
            <div id="flash-success" class="mb-6 rounded-lg border border-green-200 bg-green-50 px-5 py-4 text-green-700 transition-all duration-500">
                {{ session('success') }}
            </div>
            @endif

            @if(session('warning'))
            <div id="flash-warning" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-5 py-4 text-amber-700 transition-all duration-500">
                {{ session('warning') }}
            </div>
            @endif

            @if(session('error'))
            <div id="flash-error" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-red-700 transition-all duration-500">
                {{ session('error') }}
            </div>
            @endif

            @yield('content')

        </main>
    </div>
</div>

<div id="logout-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div id="logout-dialog" class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-[#6B0013]">
            <i data-feather="log-out"></i>
        </div>
        <h2 class="mb-2 text-xl font-bold text-gray-900">Sign out?</h2>
        <p class="mb-6 text-gray-500">Are you sure you want to sign out of the
            <strong>ResQ-Lipa {{ session('user_role') === 'official' ? 'Official' : 'Admin' }} Portal</strong>?
        </p>
        <div class="flex justify-end gap-3">
            <button id="logout-cancel" class="rounded-lg border cursor-pointer border-gray-300 px-5 py-2.5 font-medium transition hover:bg-gray-100">Cancel</button>
            <form action="/logout" method="POST" id="logout-form">
                @csrf

                <button id="logout-confirm" type="submit" class="group flex cursor-pointer items-center gap-2 rounded-lg bg-[#6B0013] px-4 py-2.5 font-semibold text-white transition hover:bg-[#50000f]">
                    <svg class="logout-spinner hidden h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span class="logout-text">Logout</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    feather.replace();

    const sidebar = document.getElementById("sidebar");
    const header = document.getElementById("sidebar-header");
    const toggle = document.getElementById("sidebar-toggle");

    toggle.addEventListener("click", () => {

        sidebar.classList.toggle("w-72");
        sidebar.classList.toggle("w-28");

        document.querySelectorAll(".sidebar-text")
            .forEach(el => el.classList.toggle("hidden"));

        document.getElementById("sidebar-brand")
            .classList.toggle("hidden");

        header.classList.toggle("justify-center");
        header.classList.toggle("gap-0");
        header.classList.toggle("gap-4");
    });

    function updateDateTime() {

        const now = new Date();

        const dateOptions = {
            weekday: "long",
            year: "numeric",
            month: "long",
            day: "numeric"
        };

        const timeOptions = {
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        };

        document.getElementById("current-date").textContent =
            now.toLocaleDateString("en-PH", dateOptions);

        document.getElementById("current-time").textContent =
            now.toLocaleTimeString("en-PH", timeOptions);
    }

    updateDateTime();

    setInterval(updateDateTime, 1000);

    const logoutModal = document.getElementById("logout-modal");

    document.getElementById("logout-open").addEventListener("click", () => {
        logoutModal.classList.remove("hidden");
        logoutModal.classList.add("flex");
    });

    document.getElementById("logout-cancel").addEventListener("click", () => {
        logoutModal.classList.remove("flex");
        logoutModal.classList.add("hidden");
    });

    document.getElementById("logout-form").addEventListener("submit", function () {
        const btn = document.getElementById("logout-confirm");

        btn.disabled = true;

        document.documentElement.style.cursor = "wait";

        btn.querySelector(".logout-spinner").classList.remove("hidden");
        btn.querySelector(".logout-text").textContent = "Signing out...";
    });


    logoutModal.addEventListener("click", function (e) {
        if (e.target === logoutModal) {
            logoutModal.classList.remove("flex");
            logoutModal.classList.add("hidden");
        }
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            logoutModal.classList.remove("flex");
            logoutModal.classList.add("hidden");
        }
    });

    // Prevent multiple page navigations
    document.querySelectorAll(".sidebar-link").forEach(link => {
        link.addEventListener("click", function (e) {
            // Don't interfere if clicking the current page
            if (this.getAttribute("href") === window.location.pathname) {
                return;
            }
            // Disable all sidebar links
            document.querySelectorAll(".sidebar-link").forEach(item => {
                item.style.pointerEvents = "none";
                item.style.opacity = "0.7";
            });
            // Loading cursor
            document.documentElement.style.cursor = "wait";
            document.body.style.cursor = "wait";
        });
    });

    // A page restored from the back/forward cache (e.g. Back after logging
    // out) is fetched again, so the server can send you to the login page.
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

    // Busy feedback: forms show a wait cursor and lock their submit buttons,
    // and links marked data-busy-label (downloads) show a "Preparing..." label.
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        document.documentElement.style.cursor = 'wait';
        const buttons = e.target.querySelectorAll('button[type="submit"], button:not([type])');
        setTimeout(() => buttons.forEach((b) => { b.disabled = true; b.style.opacity = '0.7'; }), 0);
    });
    window.setBusy = function (el, busyLabel, ms) {
        if (!el || el.dataset.busy === '1') return false;
        el.dataset.busy = '1';
        el.dataset.idleHtml = el.innerHTML;
        el.innerHTML = '<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>' + (busyLabel ? '<span>' + busyLabel + '</span>' : '');
        el.style.pointerEvents = 'none';
        el.style.opacity = '0.8';
        document.documentElement.style.cursor = 'progress';
        const done = () => {
            el.innerHTML = el.dataset.idleHtml;
            el.dataset.busy = '';
            el.style.pointerEvents = '';
            el.style.opacity = '';
            document.documentElement.style.cursor = '';
        };
        if (ms) setTimeout(done, ms);
        return done;
    };
    document.querySelectorAll('[data-busy-label]').forEach((link) => {
        // Downloads don't leave the page, so the label clears after a moment.
        link.addEventListener('click', () => window.setBusy(link, link.dataset.busyLabel, 6000));
    });

    // Auto-hide flash messages after 5 seconds
    ['flash-success', 'flash-warning', 'flash-error'].forEach(id => {
        const alert = document.getElementById(id);

        if (!alert) return;

        setTimeout(() => {
            alert.classList.add('opacity-0');
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // ── Live updates ──────────────────────────────────────────────────────
    // Polls /live/stamp and reloads the page when reports or accounts change,
    // keeping the scroll position. Waits while someone is typing or has a
    // dialog open, and pauses while the tab is hidden. A page can opt out
    // with `window.liveReload = false`, or handle updates itself by setting
    // `window.onLiveUpdate = function () { ... }`.
    (function () {
        const POLL_MS = 10000;
        const SCROLL_KEY = 'live-scroll:' + location.pathname + location.search;
        const main = document.querySelector('main');
        let baseline = null;
        let pending = false;

        try {
            const saved = sessionStorage.getItem(SCROLL_KEY);
            if (saved !== null && main) main.scrollTop = parseInt(saved, 10) || 0;
            sessionStorage.removeItem(SCROLL_KEY);
        } catch (e) {}

        function userIsBusy() {
            const el = document.activeElement;
            if (el && (el.matches('input, textarea, select') || el.isContentEditable)) return true;
            return !!document.querySelector('dialog[open], [data-live-busy]:not(.hidden)');
        }

        function applyUpdate() {
            if (window.liveReload === false) return;
            if (userIsBusy()) { pending = true; return; }
            pending = false;
            if (typeof window.onLiveUpdate === 'function') { window.onLiveUpdate(); return; }
            try { if (main) sessionStorage.setItem(SCROLL_KEY, String(main.scrollTop)); } catch (e) {}
            location.reload();
        }

        async function check() {
            if (document.hidden) return;
            if (pending) { applyUpdate(); return; }
            try {
                const res = await fetch('/live/stamp', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (!res.ok) return;
                const { stamp } = await res.json();
                if (baseline === null) { baseline = stamp; return; }
                if (stamp !== baseline) { baseline = stamp; applyUpdate(); }
            } catch (e) {}
        }

        check();
        setInterval(check, POLL_MS);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
    })();
</script>

</body>
</html>