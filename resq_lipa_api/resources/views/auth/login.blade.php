<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-linear-to-br from-[#4f0010] via-[#7b071e] to-gray-900">

<main class="min-h-screen grid lg:grid-cols-[1.1fr_0.9fr]">

    <section class="relative flex min-h-screen flex-col justify-between overflow-hidden bg-linear-to-br from-[#4d0010] via-[#76001a] to-[#a30027] p-16 text-white">
        
        <img
            src="{{ asset('images/lipa-city.jpg') }}"
            alt=""
            class="absolute inset-0 h-full w-full object-cover opacity-50 grayscale blur-[2px]">
        
        <div class="absolute inset-0 bg-linear-to-br from-[#4d0010]/80 via-[#76001a]/60 to-[#a30027]/80"></div>

        <div class="absolute -left-28 -top-28 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>

        <div class="absolute bottom-0 right-0 h-80 w-80 rounded-full bg-red-400/10 blur-3xl"></div>

        <div class="absolute left-1/2 top-1/3 h-60 w-60 rounded-full bg-orange-300/10 blur-3xl"></div>

        <div class="relative z-10 flex h-full flex-col">
            <div class="mb-8">
                <img src="{{ asset('images/LC_logo.jpg') }}" alt="Lipa City Logo"
                    class="h-28 w-28 rounded-full object-cover ring-4 ring-white/20 shadow-2xl">
            </div>
            <p class="mb-3 text-xs font-bold uppercase tracking-widest text-white/70">City Government of Lipa</p>
            <h1 class="mb-6 text-6xl font-black leading-tight">ResQ-Lipa Admin Portal</h1>
            <p class="max-w-xl text-lg leading-8 text-white/75">
                Monitor emergency reports, verify resident accounts, and coordinate official response from one secure dashboard.
            </p>

            <div class="mt-8 flex items-center gap-3">
                <div class="h-1 w-16 rounded-full bg-white"></div>
                <div class="h-1 w-8 rounded-full bg-white/40"></div>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-3xl border border-white/20 bg-white/10 p-6 backdrop-blur-xl transition duration-500 hover:-translate-y-2 hover:scale-[1.03] hover:bg-white/15 hover:shadow-2xl">
                <div class="mb-4 h-1 w-8 rounded-full bg-white/80"></div>
                <h3 class="mb-2 font-bold">Incident Monitoring</h3>
                <p class="text-sm leading-6 text-white/70">Track incoming reports and response status.</p>
            </div>
            <div class="rounded-3xl border border-white/20 bg-white/10 p-6 backdrop-blur-xl transition duration-500 hover:-translate-y-2 hover:scale-[1.03] hover:bg-white/15 hover:shadow-2xl">
                <div class="mb-4 h-1 w-8 rounded-full bg-white/80"></div>
                <h3 class="mb-2 font-bold">Resident Verification</h3>
                <p class="text-sm leading-6 text-white/70">Review submitted identities and documents.</p>
            </div>
            <div class="rounded-3xl border border-white/20 bg-white/10 p-6 backdrop-blur-xl transition duration-500 hover:-translate-y-2 hover:scale-[1.03] hover:bg-white/15 hover:shadow-2xl">
                <div class="mb-4 h-1 w-8 rounded-full bg-white/80"></div>
                <h3 class="mb-2 font-bold">Operations Dashboard</h3>
                <p class="text-sm leading-6 text-white/70">Support admin and official workflows.</p>
            </div>
        </div>
    </section>

    <section class="flex items-center justify-center bg-linear-to-br from-white via-white to-slate-100 p-16">
        <div class="w-full max-w-sm rounded-3xl bg-white/90 p-8 shadow-2xl backdrop-blur-md ring-1 ring-gray-200">
            <div class="mb-6 inline-flex rounded-full bg-red-50 px-4 py-2 text-xs font-bold uppercase tracking-wider text-[#6B0013]">Authorized personnel only</div>

            <div class="mb-8">
            <h2 class="mb-2 text-5xl font-black tracking-tight text-gray-900">Welcome back</h2>
                <p class="text-gray-500">Sign in with your admin or official account.</p>
            </div>

            @if ($errors->has('login'))
                <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first('login') }}
                </div>
            @endif

            @if (session('success'))
                <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="/login">
                @csrf

                <div class="mb-3">
                    <label class="mb-2 block text-sm font-semibold text-gray-700">Username or Email</label>
                    <input
                        type="text"
                        name="username"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-gray-700 placeholder-gray-400 shadow-sm transition focus:border-[#6B0013] focus:ring-4 focus:ring-red-100 focus:outline-none"
                        value="{{ old('username') }}"
                        placeholder="admin@resqlipa.gov.ph"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label class="mb-2 block text-sm font-semibold text-gray-700">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-gray-700 placeholder-gray-400 shadow-sm transition focus:border-[#6B0013] focus:ring-4 focus:ring-red-100 focus:outline-none"
                        placeholder="Enter password"
                        required
                    >
                    <div class="mt-3 text-right">
                        <a href="/forgot-password" class="text-sm font-medium text-[#6B0013] transition hover:text-[#50000f] hover:underline">Forgot password?</a>
                    </div>
                </div>

                <button
                    type="submit"
                    style="border-radius: 0.5rem;"
                    class="group flex w-full items-center justify-center gap-2 rounded-2xl bg-[#6B0013] py-3.5 font-semibold text-white transition duration-300 hover:-translate-y-0.5 hover:bg-[#50000f] hover:shadow-xl active:scale-[0.98]"
                >
                    <span>Sign In</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L11.29 6.71a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.098-3.09H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </button>
            </form>

            <div class="mt-8 text-center text-sm text-gray-500">
                <p class="text-gray-400 text-sm">Version 1.0.0</p>
                <p class="text-gray-400 text-sm">City Government of Lipa</p>
            </div>
        </div>
    </section>
</main>

</body>
</html>
