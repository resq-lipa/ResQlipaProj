<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Forgot Password</title>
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
                Reset access for authorized admin and official accounts using a one-time email code.
            </p>
        </div>
    </section>

    <section class="login-card">
        <div class="login-form-wrap">
            <div class="login-access-note">Password recovery</div>
            <div class="login-card-header">
                <h2 class="fw-bold mb-2">Forgot your password?</h2>
                <p class="text-muted mb-0">Enter the email tied to your admin or official account.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="/forgot-password">
                @csrf

                <div class="mb-4">
                    <label class="form-label">Email address</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control form-control-lg"
                        value="{{ old('email') }}"
                        placeholder="admin@resqlipa.gov.ph"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-brand btn-lg w-100">
                    Send reset code
                </button>
            </form>

            <div class="text-center mt-4">
                <a href="/login" class="small text-decoration-none">Back to login</a>
            </div>
        </div>
    </section>
</main>

</body>
</html>
