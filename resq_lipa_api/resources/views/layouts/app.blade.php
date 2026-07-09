<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Admin Portal</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://unpkg.com/feather-icons"></script>
</head>

<body class="bg-slate-100">

<div class="flex h-screen overflow-hidden">

    <!-- ================= Sidebar ================= -->

    <aside id="sidebar" class="flex h-screen w-72 shrink-0 flex-col bg-[#6B0013] text-white transition-all duration-300">

        <div class="border-b border-white/10 p-6">

            <div id="sidebar-header" class="flex items-center gap-4 transition-all duration-300">

                <img
                    src="{{ asset('images/LC_logo.jpg') }}"
                    class="h-14 w-14 shrink-0 rounded-full object-cover ring-2 ring-white/20">

                <div id="sidebar-brand">

                    <h1 class="text-xl font-bold">
                        ResQ-Lipa
                    </h1>

                    <p class="text-sm text-white/70">
                        Admin Portal
                    </p>

                </div>

            </div>

        </div>

        <nav class="flex-1 overflow-y-auto px-4 py-6">

            <div class="space-y-2">

                <a href="/dashboard"
                    class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('dashboard') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">

                    <i data-feather="home" class="h-5 w-5"></i>

                    <span class="sidebar-text">
                        Dashboard
                    </span>

                </a>

                <a href="/users"
                    class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('users') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">

                    <i data-feather="users"></i>

                    <span class="sidebar-text">
                        User Accounts
                    </span>

                </a>

                <a href="/verification"
                    class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('verification') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">

                    <i data-feather="check-circle"></i>

                    <span class="sidebar-text">
                        Verification
                    </span>

                </a>

                <a href="/incidents"
                    class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('incidents') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">

                    <i data-feather="alert-triangle"></i>

                    <span class="sidebar-text">
                        Incident Reports
                    </span>

                </a>

                <a href="/map"
                    class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('map') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">

                    <i data-feather="map"></i>

                    <span class="sidebar-text">
                        Interactive Map
                    </span>

                </a>

                <a href="/analytics"
                    class="sidebar-link flex items-center gap-3 rounded-lg px-4 py-3 transition
                    {{ request()->is('analytics') ? 'bg-white text-[#6B0013] shadow-lg font-semibold' : 'hover:bg-white/10' }}">

                    <i data-feather="cpu"></i>

                    <span class="sidebar-text">
                        AI Performance
                    </span>

                </a>

            </div>

        </nav>

        <div class="mt-auto border-t border-white/10 p-6">

            <button
                id="logout-open"
                type="button"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-white/10 py-3 font-medium transition hover:bg-white/20">

                <i data-feather="log-out"></i>

                <span class="sidebar-text">
                    Logout
                </span>

            </button>

        </div>

    </aside>

    <!-- ================= Main ================= -->

    <div class="flex h-screen flex-1 flex-col overflow-hidden">

        <!-- Topbar -->

        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-8 shadow-sm backdrop-blur-md">

            <div class="flex items-center gap-4">

                <button
                    id="sidebar-toggle"
                    class="rounded-lg p-2 text-gray-600 transition hover:bg-slate-100">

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
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-5 py-4 text-green-700">
                {{ session('success') }}
            </div>
            @endif

            @if(session('warning'))
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-5 py-4 text-amber-700">
                {{ session('warning') }}
            </div>
            @endif

            @if(session('error'))
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-red-700">
                {{ session('error') }}
            </div>
            @endif

            @yield('content')

        </main>

    </div>

</div>

<div
    id="logout-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">

    <div id="logout-dialog" class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">

        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-[#6B0013]">

            <i data-feather="log-out"></i>

        </div>

        <h2 class="mb-2 text-xl font-bold text-gray-900">
            Sign out?
        </h2>

        <p class="mb-6 text-gray-500">
            Are you sure you want to sign out of the
            <strong>ResQ-Lipa Admin Portal</strong>?
        </p>

        <div class="flex justify-end gap-3">

            <button
                id="logout-cancel"
                class="rounded-lg border border-gray-300 px-5 py-2.5 font-medium transition hover:bg-gray-100">

                Cancel

            </button>

            <form
                action="/"
                method="GET"
                id="logout-form">

                <button
                    id="logout-confirm"
                    type="submit"
                    class="group flex items-center gap-2 rounded-lg bg-[#6B0013] px-4 py-2.5 font-semibold text-white transition hover:bg-[#50000f]">

                    <svg
                        class="logout-spinner hidden h-4 w-4 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24">

                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4">
                        </circle>

                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z">
                        </path>

                    </svg>

                    <span class="logout-text">
                        Logout
                    </span>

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
    
</script>

</body>
</html>