<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQ-Lipa Forgot Password</title>
    <link rel="icon" type="image/png" href="{{ asset('images/resq-lipa-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-linear-to-br from-[#4f0010] via-[#7b071e] to-gray-900">

<main class="min-h-screen grid lg:grid-cols-[1.1fr_0.9fr]">

    <section class="relative flex min-h-screen flex-col justify-center overflow-hidden bg-linear-to-br from-[#4d0010] via-[#76001a] to-[#a30027] p-16 text-white">

        <img
            src="{{ asset('images/lipa-city.jpg') }}"
            alt=""
            class="absolute inset-0 h-full w-full object-cover opacity-50 grayscale blur-[2px]">

        <div class="absolute inset-0 bg-linear-to-br from-[#4d0010]/80 via-[#76001a]/60 to-[#a30027]/80"></div>

        <div class="absolute -left-28 -top-28 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
        <div class="absolute bottom-0 right-0 h-80 w-80 rounded-full bg-red-400/10 blur-3xl"></div>
        <div class="absolute left-1/2 top-1/3 h-60 w-60 rounded-full bg-orange-300/10 blur-3xl"></div>

        <div class="relative z-10">
            <div class="mb-8">
                <img src="{{ asset('images/resq-lipa-logo.png') }}" alt="ResQ-Lipa"
                    class="h-28 w-28 rounded-3xl object-cover ring-4 ring-white/20 shadow-2xl">
            </div>
            <p class="mb-3 text-xs font-bold uppercase tracking-widest text-white/70">City Government of Lipa</p>
            <h1 class="mb-6 text-6xl font-black leading-tight">ResQ-Lipa Admin Portal</h1>
            <p class="max-w-xl text-lg leading-8 text-white/75">
                Reset access for authorized admin and official accounts using a one-time email code.
            </p>

            <div class="mt-8 flex items-center gap-3">
                <div class="h-1 w-8 rounded-full bg-white/40"></div>
                <div class="h-1 w-16 rounded-full bg-white"></div>
            </div>
        </div>
    </section>

    <section class="flex items-center justify-center bg-linear-to-br from-white via-white to-slate-100 p-16">
        <div class="w-full max-w-md rounded-3xl bg-white/90 p-8 shadow-2xl backdrop-blur-md ring-1 ring-gray-200">
            <div class="mb-6 inline-flex rounded-full bg-red-50 px-4 py-2 text-xs font-bold uppercase tracking-wider text-[#6B0013]">Password recovery</div>

            <div class="mb-8">
                <h2 class="mb-2 text-3xl font-black tracking-tight text-gray-900">Forgot your password?</h2>
                <p class="text-gray-500">Enter the email tied to your admin account.</p>
            </div>

            @if(session('success'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>
            @endif

            @if(session('warning'))
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700">
                {{ session('warning') }}
            </div>
            @endif

            @if(session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ session('error') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
            @endif

            <form method="POST" action="/forgot-password" id="forgot-form">
                @csrf

                <div class="mb-4">
                    <label class="mb-2 block text-sm font-semibold text-gray-700">Email address</label>
                    <input
                        type="email"
                        name="email"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 text-gray-700 placeholder-gray-400 shadow-sm transition focus:border-[#6B0013] focus:ring-4 focus:ring-red-100 focus:outline-none"
                        value="{{ old('email') }}"
                        placeholder="admin@resqlipa.gov.ph"
                        required
                    >
                </div>

                <button
                    type="submit"
                    id="forgot-btn"
                    style="border-radius: 0.5rem;"
                    class="group flex w-full cursor-pointer appearance-none items-center justify-center gap-2 rounded-2xl bg-[#6B0013] py-3.5 font-semibold text-white transition duration-300 hover:-translate-y-0.5 hover:bg-[#50000f] hover:shadow-xl active:scale-[0.98] disabled:opacity-70 disabled:hover:translate-y-0 disabled:hover:shadow-none"
                >
                    <svg class="btn-spinner hidden h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                    </svg>
                    <span class="btn-text">Send reset code</span>
                    <svg class="btn-arrow h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L11.29 6.71a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.098-3.09H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </button>
            </form>

            <div class="mt-8 text-center text-sm text-gray-500">
                <a href="/login" class="font-medium text-[#6B0013] transition hover:text-[#50000f] hover:underline">Back to login</a>
            </div>
        </div>
    </section>
</main>

<script>
    function setLoading(formId, btnId, loadingText) {
        const form = document.getElementById(formId);
        const btn = document.getElementById(btnId);
        if (!form || !btn) return;

        form.addEventListener('submit', function () {
            if (btn.disabled) return;
            btn.disabled = true;
            document.documentElement.style.cursor = 'wait';
            btn.style.cursor = 'wait';
            btn.querySelector('.btn-text').textContent = loadingText;
            btn.querySelector('.btn-spinner')?.classList.remove('hidden');
            btn.querySelector('.btn-arrow')?.classList.add('hidden');
        });
    }

    setLoading('forgot-form', 'forgot-btn', 'Sending code...');
</script>

</body>
</html>