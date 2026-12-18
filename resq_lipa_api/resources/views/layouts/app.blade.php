<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ResQ-Lipa {{ session('user_role') === 'official' ? 'Official' : 'Admin' }} Portal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/resq-lipa-logo.png') }}">

    <script>
        // Before anything is drawn, so dark mode never flashes white.
        try { document.documentElement.classList.toggle('dark', localStorage.getItem('portal-theme') === 'dark'); } catch (e) {}
    </script>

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
    <!-- Phones and tablets: the sidebar slides in over the page. -->
    <div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-900/40 lg:hidden"></div>

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex h-screen w-72 shrink-0 -translate-x-full flex-col bg-[#6B0013] text-white transition-all duration-300 lg:static lg:translate-x-0">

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

                @php
                    // Registrations waiting for this user (admins: all, officials: their barangay).
                    $pendingRegistrations = \App\Http\Controllers\RegistrationController::reviewable(app(\App\Services\ReportScope::class)->user())->count();
                @endphp
                <a href="/registrations" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('registrations') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="user-check"></i>
                    <span class="sidebar-text">Registrations</span>
                    @if($pendingRegistrations)
                        <span class="sidebar-text ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-xs font-black text-[#4d000f]">{{ $pendingRegistrations }}</span>
                    @endif
                </a>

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
                @if(config('features.ai_performance'))
                <a href="/analytics" class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('analytics') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">
                    <i data-feather="cpu"></i>
                    <span class="sidebar-text">AI Performance</span>
                </a>
                @endif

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
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-2 border-b border-slate-200 bg-white/95 px-3 shadow-sm backdrop-blur-md sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                <button id="sidebar-toggle" class="rounded-lg cursor-pointer p-2 text-gray-600 transition hover:bg-slate-100">
                    <i data-feather="menu"></i>
                </button>
                <div class="min-w-0">
                    <h2 id="current-date" class="truncate text-base font-bold text-gray-800 sm:text-xl"></h2>
                    <p id="current-time" class="text-xs text-gray-500 sm:text-sm"></p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <button id="theme-toggle" type="button" aria-label="Switch between light and dark mode" title="Light / dark mode"
                        class="cursor-pointer rounded-full p-2.5 text-gray-600 transition hover:bg-slate-100">
                    <svg class="theme-moon h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <svg class="theme-sun h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>

                <!-- Notification bell (script at the bottom of this file) -->
                <div id="notif" class="relative">
                    <button id="notif-button" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Notifications"
                            class="relative cursor-pointer rounded-full p-2.5 text-gray-600 transition hover:bg-slate-100">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        <span id="notif-badge" class="absolute -right-0.5 -top-0.5 hidden min-w-5 rounded-full bg-[#B42336] px-1.5 text-center text-[11px] font-bold leading-5 text-white ring-2 ring-white"></span>
                    </button>
                    <div id="notif-panel" data-live-busy class="absolute -right-14 top-full z-40 mt-2 hidden w-96 max-w-[calc(100vw-1.5rem)] sm:right-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <span class="font-bold text-gray-800">Notifications</span>
                            <button id="notif-read-all" type="button" class="cursor-pointer text-sm font-semibold text-[#6B0013] hover:underline">Mark all as read</button>
                        </div>
                        <div id="notif-list" class="max-h-[26rem] overflow-y-auto">
                            <p class="px-4 py-8 text-center text-sm text-gray-500">Loading...</p>
                        </div>
                        <button id="notif-desktop" type="button" class="hidden w-full cursor-pointer border-t border-slate-100 px-4 py-3 text-sm font-semibold text-[#6B0013] hover:bg-slate-50">
                            Also show alerts on this computer's desktop
                        </button>
                    </div>
                </div>

                <div class="hidden text-right sm:block">
                    <div class="font-semibold text-gray-800">
                        {{ session('user_name', 'Administrator') }}
                    </div>
                    <div class="text-sm text-gray-500">
                        {{ ucfirst(session('user_role', 'Admin')) }}
                    </div>
                </div>
                @php $me = app(\App\Services\ReportScope::class)->user(); @endphp
                <button id="photo-open" type="button" aria-label="Change your profile picture" title="Change your profile picture"
                        class="shrink-0 cursor-pointer rounded-full transition hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#B42336]">
                    <x-avatar :user="$me" class="h-10 w-10 rounded-full text-base sm:h-12 sm:w-12 sm:text-lg" />
                </button>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto px-4 pb-4 lg:px-8 lg:pb-8"> <!-- No padding on top on purpose -->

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

            {{-- The Users page shows its own validation errors. --}}
            @if($errors->has('profile_photo') && !request()->is('users'))
            <div id="flash-error" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-red-700 transition-all duration-500">
                {{ $errors->first('profile_photo') }}
            </div>
            @endif

            @yield('content')

        </main>
    </div>
</div>

<!-- Own profile picture -->
<div id="photo-modal" data-live-busy class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
    <form action="{{ route('profile.photo') }}" method="POST" enctype="multipart/form-data" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        @csrf
        <h2 class="text-xl font-bold text-gray-900">Profile picture</h2>
        <p class="mb-5 text-sm text-gray-500">{{ $me?->full_name }}</p>
        <x-photo-field :user="$me" />
        <div class="mt-6 flex justify-end gap-3">
            <button id="photo-cancel" type="button" class="cursor-pointer rounded-lg border border-gray-300 px-5 py-2.5 font-medium text-gray-700 transition hover:bg-slate-50">Cancel</button>
            <button type="submit" id="photo-save" disabled class="rounded-lg bg-[#6B0013] px-5 py-2.5 font-semibold text-white transition hover:bg-[#50000f] disabled:opacity-50">Save</button>
        </div>
    </form>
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

    // Below lg the menu button opens the sidebar as a drawer; on desktop it
    // collapses the sidebar to icons.
    const backdrop = document.getElementById("sidebar-backdrop");
    const isDrawer = () => window.matchMedia("(max-width: 1023.98px)").matches;
    function setDrawer(open) {
        sidebar.classList.toggle("-translate-x-full", !open);
        backdrop.classList.toggle("hidden", !open);
    }
    backdrop.addEventListener("click", () => setDrawer(false));
    document.addEventListener("keydown", (e) => { if (e.key === "Escape" && isDrawer()) setDrawer(false); });
    window.addEventListener("resize", () => { if (!isDrawer()) setDrawer(false); });

    toggle.addEventListener("click", () => {
        if (isDrawer()) {
            setDrawer(sidebar.classList.contains("-translate-x-full"));
            return;
        }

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

        // Shorter on phones: "Wed, Oct 7, 2026".
        const narrow = window.innerWidth < 640;
        const dateOptions = {
            weekday: narrow ? "short" : "long",
            year: "numeric",
            month: narrow ? "short" : "long",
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

    // Light / dark mode, remembered in this browser.
    document.getElementById("theme-toggle").addEventListener("click", () => {
        const dark = document.documentElement.classList.toggle("dark");
        try { localStorage.setItem("portal-theme", dark ? "dark" : "light"); } catch (e) {}
    });

    // Profile picture fields (own picture here, other accounts in Users).
    // The chosen image is cropped to a small square before it is sent, so big
    // camera photos stay under the server's upload limit and load fast.
    document.querySelectorAll("[data-photo-field]").forEach((field) => {
        const input = field.querySelector("[data-photo-input]");
        const preview = field.querySelector("[data-photo-preview]");
        const remove = field.querySelector("[data-photo-remove]");
        const note = field.querySelector("[data-photo-note]");
        const save = field.closest("form").querySelector("#photo-save");
        const idleNote = note.textContent;
        const ready = () => { if (save) save.disabled = !input.files.length && !(remove && remove.checked); };
        const clear = (message) => {
            input.value = "";
            preview.classList.add("hidden");
            note.textContent = message || idleNote;
            ready();
        };

        field.querySelector("[data-photo-choose]").addEventListener("click", () => input.click());
        input.addEventListener("change", async () => {
            const file = input.files[0];
            if (!file) { clear(); return; }
            try {
                const image = await createImageBitmap(file);
                const side = Math.min(image.width, image.height);
                const size = Math.min(side, 512);
                const canvas = document.createElement("canvas");
                canvas.width = canvas.height = size;
                const ctx = canvas.getContext("2d");
                ctx.fillStyle = "#fff"; // behind transparent PNGs
                ctx.fillRect(0, 0, size, size);
                ctx.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, size, size);
                const blob = await new Promise((done) => canvas.toBlob(done, "image/jpeg", 0.9));
                const files = new DataTransfer();
                files.items.add(new File([blob], "profile.jpg", { type: "image/jpeg" }));
                input.files = files.files;
                preview.src = canvas.toDataURL("image/jpeg", 0.9);
                preview.classList.remove("hidden");
                note.textContent = "New photo selected. Save to apply it.";
                if (remove) remove.checked = false;
                ready();
            } catch (e) {
                clear("That file is not an image this browser can open. Choose a JPG or PNG.");
            }
        });
        if (remove) remove.addEventListener("change", () => remove.checked ? clear("The photo will be removed when you save.") : clear());
    });

    const photoModal = document.getElementById("photo-modal");
    const showPhotoModal = (open) => {
        photoModal.classList.toggle("hidden", !open);
        photoModal.classList.toggle("flex", open);
    };
    document.getElementById("photo-open").addEventListener("click", () => showPhotoModal(true));
    document.getElementById("photo-cancel").addEventListener("click", () => showPhotoModal(false));
    photoModal.addEventListener("click", (e) => { if (e.target === photoModal) showPhotoModal(false); });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") showPhotoModal(false); });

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

        window.showBusy();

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
            window.showBusy();
        });
    });

    // A page restored from the back/forward cache (e.g. Back after logging
    // out) is fetched again, so the server can send you to the login page.
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

    // Busy feedback: the loading cursor shows while a page loads (links, forms,
    // filters that reload the page) or an action runs. It clears itself after
    // a while in case the "page load" was a file download that never left.
    let busyTimer = null;
    window.showBusy = function (on = true, ms = 15000) {
        document.documentElement.classList.toggle('is-busy', on);
        clearTimeout(busyTimer);
        if (on && ms) busyTimer = setTimeout(() => window.showBusy(false), ms);
    };
    window.addEventListener('beforeunload', () => window.showBusy(true, 8000));
    window.addEventListener('pageshow', () => window.showBusy(false));

    // Forms also lock their submit buttons, and links marked data-busy-label
    // (downloads) show a "Preparing..." label.
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        window.showBusy();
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
        window.showBusy(true, ms || 30000);
        const done = () => {
            el.innerHTML = el.dataset.idleHtml;
            el.dataset.busy = '';
            el.style.pointerEvents = '';
            el.style.opacity = '';
            window.showBusy(false);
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
            return !!document.querySelector('dialog[open], [data-live-busy]:not(.hidden), .modal-backdrop.flex');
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
                // Signed out (e.g. the account was deactivated): show the login page and its message.
                if (res.redirected && new URL(res.url).pathname === '/login') { window.location.href = '/login'; return; }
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

    // ── Notification bell ─────────────────────────────────────────────────
    // Polls /notifications/feed. Anything newer than the last one this
    // browser has seen pops up as a toast (and a desktop alert if allowed),
    // including after the live update above reloads the page.
    (function () {
        const POLL_MS = 10000;
        const SEEN_KEY = 'notif-last-seen:{{ session('user_id') }}';
        const button = document.getElementById('notif-button');
        const panel = document.getElementById('notif-panel');
        const list = document.getElementById('notif-list');
        const badge = document.getElementById('notif-badge');
        const desktopBtn = document.getElementById('notif-desktop');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const getSeen = () => { try { return parseInt(localStorage.getItem(SEEN_KEY) || '', 10); } catch (e) { return NaN; } };
        const setSeen = (id) => { try { localStorage.setItem(SEEN_KEY, String(id)); } catch (e) {} };

        function render(data) {
            badge.textContent = data.unread > 99 ? '99+' : data.unread;
            badge.classList.toggle('hidden', data.unread === 0);
            if (!data.items.length) {
                list.innerHTML = '<p class="px-4 py-8 text-center text-sm text-gray-500">No notifications yet.</p>';
                return;
            }
            list.innerHTML = data.items.map(n => `
                <a href="${esc(n.url)}" class="flex gap-3 border-b border-slate-50 px-4 py-3 transition hover:bg-slate-50 ${n.is_read ? '' : 'bg-red-50/60'}">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full ${n.is_read ? 'bg-transparent' : 'bg-[#B42336]'}"></span>
                    <span class="min-w-0">
                        <span class="block text-sm ${n.is_read ? 'font-medium text-gray-700' : 'font-bold text-gray-900'}">${esc(n.title)}</span>
                        <span class="block text-sm text-gray-600">${esc(n.message)}</span>
                        <span class="mt-0.5 block text-xs text-gray-400">${esc(n.time)}</span>
                    </span>
                </a>`).join('');
        }

        function toast(n) {
            const box = document.createElement('a');
            box.href = n.url;
            box.className = 'fixed bottom-6 right-6 z-50 flex w-80 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl transition-all duration-500';
            box.innerHTML = `<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#6B0013] text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></span>
                <span class="min-w-0"><span class="block font-bold text-gray-900">${esc(n.title)}</span>
                <span class="block text-sm text-gray-600">${esc(n.message)}</span></span>`;
            document.body.appendChild(box);
            setTimeout(() => { box.classList.add('opacity-0', 'translate-y-2'); setTimeout(() => box.remove(), 500); }, 8000);

            if ('Notification' in window && Notification.permission === 'granted') {
                try {
                    const alert = new Notification(n.title, { body: n.message, icon: '{{ asset('images/resq-lipa-logo.png') }}', tag: 'resq-' + n.id });
                    alert.onclick = () => { window.focus(); location.href = n.url; };
                } catch (e) {}
            }
        }

        async function load() {
            try {
                const res = await fetch('{{ route('notifications.feed') }}', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                render(data);

                const newest = data.items.length ? data.items[0].id : 0;
                const seen = getSeen();
                if (Number.isNaN(seen)) { setSeen(newest); return; } // first visit: no pop-ups for old ones
                data.items.filter(n => n.id > seen && !n.is_read).slice(0, 3).reverse().forEach(toast);
                if (newest > seen) setSeen(newest);
            } catch (e) {}
        }

        function setOpen(open) {
            panel.classList.toggle('hidden', !open);
            button.setAttribute('aria-expanded', String(open));
            desktopBtn.classList.toggle('hidden', !('Notification' in window) || Notification.permission !== 'default');
        }

        button.addEventListener('click', (e) => { e.stopPropagation(); setOpen(panel.classList.contains('hidden')); });
        panel.addEventListener('click', (e) => e.stopPropagation());
        document.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });

        document.getElementById('notif-read-all').addEventListener('click', async () => {
            await fetch('{{ route('notifications.read-all') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
            load();
        });
        desktopBtn.addEventListener('click', async () => {
            await Notification.requestPermission();
            setOpen(true);
        });

        load();
        setInterval(() => { if (!document.hidden) load(); }, POLL_MS);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
    })();
</script>

</body>
</html>
