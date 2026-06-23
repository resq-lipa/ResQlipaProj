<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <!-- Header -->
    <div class="shadow-sm" style="background:#6B0013;">

        <div class="container-fluid">

            <div class="d-flex justify-content-between align-items-center py-3">

                <div class="d-flex align-items-center">

                    <!-- Logo Placeholder -->
                    <div
                        class="rounded-circle me-3"
                        style="
                            width:50px;
                            height:50px;
                            background:#F8F2F3;
                        ">
                    </div>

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
                        Administrator
                    </div>

                    <small class="text-white-50">
                        Admin
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg bg-white shadow-sm">

        <div class="container-fluid">

            <ul class="navbar-nav">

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
                    <a href="/analytics" class="nav-link fw-semibold px-3 {{ request()->is('analytics') ? 'nav-active' : 'text-dark' }}">
                        Analytics
                    </a>
                </li>

            </ul>

            <a href="/" class="btn btn-sm text-white" style="background:#6B0013;">
                Logout
            </a>

        </div>

    </nav>

    <!-- Content -->
    <div class="container-fluid p-4">

        @yield('content')

    </div>

</body>
</html>