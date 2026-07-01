<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Reset Password</title>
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
                Enter the one-time code sent to your email and choose a new password.
            </p>
        </div>
    </section>

    <section class="login-card">
        <div class="login-form-wrap">
            <div class="login-access-note">Secure reset</div>
            <div class="login-card-header">
                <h2 class="fw-bold mb-2">Verify your code</h2>
                <p class="text-muted mb-0">We sent a six-digit code to your email.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="/forgot-password/reset">
                @csrf

                <div class="mb-3">
                    <label class="form-label">OTP Code</label>
                    <input
                        type="text"
                        name="otp"
                        class="form-control form-control-lg"
                        inputmode="numeric"
                        maxlength="6"
                        placeholder="123456"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control form-control-lg"
                        placeholder="Enter new password"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        class="form-control form-control-lg"
                        placeholder="Confirm new password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-brand btn-lg w-100">
                    Reset password
                </button>
            </form>

            <div class="text-center mt-4">
                <a href="/forgot-password" class="small text-decoration-none">Request a new code</a>
            </div>
        </div>
    </section>
</main>

</body>
</html>
