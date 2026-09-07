<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Hospital Management System' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html { scroll-behavior: smooth; }
        body.font-sans { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        @keyframes auth-fade-up {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes auth-fade-in {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes auth-slide-right {
            from { opacity: 0; transform: translateX(-24px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes auth-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }
        @keyframes auth-pulse-ring {
            0%, 100% { transform: scale(1); opacity: 0.4; }
            50% { transform: scale(1.08); opacity: 0.2; }
        }
        .auth-animate-up { animation: auth-fade-up 0.65s ease-out forwards; }
        .auth-animate-in { animation: auth-fade-in 0.8s ease-out forwards; }
        .auth-animate-slide { animation: auth-slide-right 0.7s ease-out forwards; }
        .auth-delay-1 { animation-delay: 0.1s; opacity: 0; }
        .auth-delay-2 { animation-delay: 0.2s; opacity: 0; }
        .auth-delay-3 { animation-delay: 0.35s; opacity: 0; }

        .auth-brand-panel {
            background: linear-gradient(145deg, #0284c7 0%, #0d9488 50%, #0891b2 100%);
            position: relative;
            overflow: hidden;
        }
        .auth-brand-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(circle at 20% 30%, rgba(255,255,255,0.15) 0%, transparent 45%),
                radial-gradient(circle at 80% 70%, rgba(255,255,255,0.1) 0%, transparent 40%);
            pointer-events: none;
        }
        .auth-form-bg {
            position: relative;
            background: linear-gradient(180deg, #f8fafc 0%, #f0f9ff 50%, #ecfeff 100%);
        }
        .auth-form-bg::before {
            content: '';
            position: absolute;
            inset: 0;
            opacity: 0.4;
            background-image: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M40 20v40M20 40h40' stroke='%230284c7' stroke-width='1' fill='none' opacity='0.08'/%3E%3C/svg%3E");
            background-size: 80px 80px;
            pointer-events: none;
        }
        .auth-card {
            transition: transform 0.35s ease, box-shadow 0.35s ease;
            animation: auth-fade-up 0.6s ease-out 0.15s both;
        }
        .auth-card:hover {
            box-shadow: 0 20px 50px rgba(2, 132, 199, 0.12);
        }
        .auth-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            pointer-events: none;
            animation: auth-float 8s ease-in-out infinite;
        }
        .auth-list-item {
            transition: transform 0.25s ease, background 0.25s ease;
        }
        .auth-list-item:hover {
            transform: translateX(4px);
            background: rgba(255,255,255,0.12);
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800">
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        {{-- Brand panel — sky/teal like home page --}}
        <div class="auth-brand-panel relative hidden lg:flex flex-col justify-between p-12 text-white auth-animate-in">
            <div class="auth-blob w-72 h-72 bg-white/20 -top-20 -right-20" style="animation-delay: 0s;"></div>
            <div class="auth-blob w-56 h-56 bg-teal-300/30 bottom-20 -left-10" style="animation-delay: -3s;"></div>
            <div class="absolute top-1/3 right-1/4 w-40 h-40 rounded-full border border-white/20 auth-pulse-ring" style="animation: auth-pulse-ring 4s ease-in-out infinite;"></div>

            <div class="relative z-10 auth-animate-slide">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 group transition-transform duration-300 hover:scale-[1.02]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 backdrop-blur ring-1 ring-white/25 transition-all duration-300 group-hover:bg-white/25">
                        <i class="fas fa-hospital text-lg"></i>
                    </span>
                    <span>
                        <span class="block text-lg font-bold tracking-tight">HospitalSys</span>
                        <span class="block text-xs font-medium text-sky-100">Himilo Hub Technology</span>
                    </span>
                </a>
            </div>

            <div class="relative z-10 max-w-md auth-animate-up auth-delay-1">
                <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">
                    Healthcare operations,<br>all in one place
                </h1>
                <p class="mt-4 text-sky-50/90 leading-relaxed">
                    Secure access for reception, doctors, pharmacy, lab, radiology, billing, and accounting teams.
                </p>
                <ul class="mt-8 space-y-3 text-sm text-sky-50/85">
                    <li class="auth-list-item flex items-center gap-3 rounded-lg px-2 py-1 -mx-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><i class="fas fa-shield-halved"></i></span>
                        Role-based secure login
                    </li>
                    <li class="auth-list-item flex items-center gap-3 rounded-lg px-2 py-1 -mx-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><i class="fas fa-users"></i></span>
                        Patient & appointment management
                    </li>
                    <li class="auth-list-item flex items-center gap-3 rounded-lg px-2 py-1 -mx-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><i class="fas fa-chart-line"></i></span>
                        Financial reports & analytics
                    </li>
                </ul>
            </div>

            <p class="relative z-10 text-xs text-sky-100/60 auth-animate-up auth-delay-2">© {{ date('Y') }} Himilo Hub Technology</p>
        </div>

        {{-- Form panel --}}
        <div class="auth-form-bg flex min-h-screen flex-col justify-center px-4 py-10 sm:px-8 lg:px-14">
            <div class="mb-8 flex items-center justify-between lg:hidden auth-animate-up relative z-10">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-slate-700 transition-colors hover:text-sky-600">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-teal-600 text-white shadow-md">
                        <i class="fas fa-hospital text-sm"></i>
                    </span>
                    <span class="font-bold">HospitalSys</span>
                </a>
                <a href="{{ url('/') }}" class="text-sm font-medium text-sky-600 hover:text-teal-600 transition-colors">Home</a>
            </div>

            <div class="mx-auto w-full max-w-md relative z-10">
                <div class="auth-card rounded-2xl border border-sky-100/80 bg-white/95 backdrop-blur-sm p-8 shadow-xl shadow-sky-100/50 sm:p-10">
                    {{ $slot }}
                </div>
                <p class="mt-6 text-center text-xs text-slate-400 lg:hidden auth-animate-up auth-delay-3">© {{ date('Y') }} Himilo Hub Technology</p>
            </div>
        </div>
    </div>
</body>
</html>
