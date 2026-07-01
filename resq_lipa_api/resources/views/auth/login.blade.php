<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">

<main class="login-shell">
    <section class="login-brand-panel">
        <div>
            <div class="brand-mark brand-mark-login mb-4">RL</div>
            <p class="login-kicker mb-3">City Government of Lipa</p>
            <h1>ResQ-Lipa Admin Portal</h1>
            <p class="login-lead">
                Monitor emergency reports, verify resident accounts, and coordinate official response from one secure dashboard.
            </p>
        </div>

        <div class="login-features">
            <div>
                <span></span>
                <strong>Incident Monitoring</strong>
                <small>Track incoming reports and response status.</small>
            </div>
            <div>
                <span></span>
                <strong>Resident Verification</strong>
                <small>Review submitted identities and documents.</small>
            </div>
            <div>
                <span></span>
                <strong>Operations Dashboard</strong>
                <small>Support admin and official workflows.</small>
            </div>
        </div>
    </section>

    <section class="login-card">
        <div class="login-form-wrap">
            <div class="login-access-note">Authorized personnel only</div>

            <div class="login-card-header">
            <h2 class="fw-bold mb-2">Welcome back</h2>
                <p class="text-muted mb-0">Sign in with your admin or official account.</p>
            </div>

            @if ($errors->has('login'))
                <div class="alert alert-danger">
                    {{ $errors->first('login') }}
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="/login">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Username or Email</label>
                    <input
                        type="text"
                        name="username"
                        class="form-control form-control-lg @error('username') is-invalid @enderror"
                        value="{{ old('username') }}"
                        placeholder="admin@resqlipa.gov.ph"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control form-control-lg"
                        placeholder="Enter password"
                        required
                    >
                    <div class="text-end mt-2">
                        <a href="/forgot-password" class="small text-decoration-none">Forgot password?</a>
                    </div>
                </div>

                <button type="submit" class="btn btn-brand btn-lg w-100">
                    Sign In
                </button>
            </form>

            <div class="text-center mt-4">
                <small class="text-muted">Version 1.0.0</small><br>
                <small class="text-muted">City Government of Lipa</small>
            </div>
        </div>
    </section>
</main>

</body>
</html>
