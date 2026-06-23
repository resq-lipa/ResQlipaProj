<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Login</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="d-flex justify-content-center align-items-center"
    style="
        height:100vh;
        background:#6B0013;
    "
>

<div
    class="card shadow border-0"
    style="
        width:420px;
        border-radius:16px;
    "
>

    <div class="card-body p-5">

        <div class="text-center mb-4">

            <div
                class="rounded-circle mx-auto mb-3"
                style="
                    width:90px;
                    height:90px;
                    background:#6B0013;
                ">
            </div>

            <h2 class="fw-bold mb-1">
                ResQ-Lipa
            </h2>

            <p class="text-muted mb-0">
                Emergency Reporting System
            </p>

        </div>

        <form id="loginForm">

            <div class="mb-3">
                <label class="form-label">
                    Username or Email
                </label>

                <input
                    type="text"
                    id="username"
                    class="form-control"
                    required
                >
            </div>

            <div class="mb-4">
                <label class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    class="form-control"
                    required
                >
            </div>

            <div
                id="errorMessage"
                class="alert alert-danger d-none"
            >
                Invalid username/email or password.
            </div>

            <button
                type="submit"
                class="btn text-white w-100"
                style="background:#6B0013;"
            >
                Login
            </button>

        </form>

        <div class="text-center mt-4">

            <small class="text-muted">
                Version 1.0.0
            </small>

            <br>

            <small class="text-muted">
                City Government of Lipa
            </small>

        </div>

    </div>

</div>


<script>

document.getElementById('loginForm').addEventListener('submit', function(e) {

    e.preventDefault();

    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    const errorMessage = document.getElementById('errorMessage');

    const validUser =
        username === 'resqlipa' ||
        username === 'admin@resqlipa.com';

    const validPassword =
        password === 'resqlipaadmin';

    if (validUser && validPassword) {
        window.location.href = '/dashboard';
    } else {
        errorMessage.classList.remove('d-none');
    }

});

</script>

</body>
</html>