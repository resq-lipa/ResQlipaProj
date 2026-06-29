<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">

    <!-- Header -->
    <div class="app-header">

        <div class="container-fluid">

            <div class="d-flex justify-content-between align-items-center py-3">

                <div class="d-flex align-items-center">

                    <div class="brand-mark me-3">RL</div>

                    <div>
                        <h4 class="mb-0 fw-bold text-white">
                            ResQ-Lipa
                        </h4>

                        <small class="text-white-50">
                            Emergency Reporting System
                        </small>
                    </div>

                </div>

                <div class="text-end text-white">

                    <div class="fw-semibold">
                        {{ session('user_name', 'Administrator') }}
                    </div>

                    <small class="text-white-50">
                        {{ ucfirst(session('user_role', 'Admin')) }}
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg bg-white app-nav">

        <div class="container-fluid">

            <ul class="navbar-nav flex-wrap">

                <li class="nav-item">
                    <a href="/dashboard" class="nav-link fw-semibold px-3 {{ request()->is('dashboard') ? 'nav-active' : 'text-dark' }}">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a href="/users" class="nav-link fw-semibold px-3 {{ request()->is('users') ? 'nav-active' : 'text-dark' }}">
                        User Accounts
                    </a>
                </li>

                <li class="nav-item">
                    <a href="/verification" class="nav-link fw-semibold px-3 {{ request()->is('verification') ? 'nav-active' : 'text-dark' }}">
                        Verification
                    </a>
                </li>

                <li class="nav-item">
                    <a href="/incidents" class="nav-link fw-semibold px-3 {{ request()->is('incidents') ? 'nav-active' : 'text-dark' }}">
                        Incident Reports
                    </a>
                </li>

                <li class="nav-item">
                    <a href="/map" class="nav-link fw-semibold px-3 {{ request()->is('map') ? 'nav-active' : 'text-dark' }}">
                        Interactive Map
                    </a>
                </li>

                <li class="nav-item">
                    <a href="/analytics" class="nav-link fw-semibold px-3 {{ request()->is('analytics') ? 'nav-active' : 'text-dark' }}">
                        AI Performance
                    </a>
                </li>

            </ul>

            <a href="/" class="btn btn-sm btn-brand">
                Logout
            </a>

        </div>

    </nav>

    <!-- Content -->
    <div class="container-fluid app-content">

        @yield('content')

    </div>

</body>
</html>
