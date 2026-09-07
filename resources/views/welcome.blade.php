<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('assets/css/fontawesome.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" />
    <script src="{{ asset('assets/js/script.js') }}"></script>
    <script src="{{ asset('assets/js/all.min.js') }}"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        medical: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                        },
                    },
                },
            },
        };
    </script>
    <style>
        @keyframes fade-up {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulse-soft {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        @keyframes float-slow {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(12px, -18px) scale(1.05); }
            66% { transform: translate(-8px, 10px) scale(0.98); }
        }
        @keyframes shimmer {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .animate-fade-up { animation: fade-up 0.7s ease-out forwards; }
        .site-bg {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            background-color: #e0f2fe;
        }
        .site-bg-photo {
            position: absolute;
            inset: 0;
            background-image: url('{{ asset('assets/images/OIP.webp') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            transform: scale(1.02);
        }
        .site-bg-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(240, 249, 255, 0.88) 0%,
                rgba(224, 242, 254, 0.82) 35%,
                rgba(248, 250, 252, 0.85) 65%,
                rgba(236, 254, 255, 0.88) 100%
            );
            pointer-events: none;
        }
        .site-bg-overlay::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(circle at 20% 30%, rgba(14, 165, 233, 0.12) 0%, transparent 45%),
                radial-gradient(circle at 80% 70%, rgba(6, 182, 212, 0.1) 0%, transparent 40%);
            pointer-events: none;
        }
        .site-bg-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(14, 165, 233, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(14, 165, 233, 0.04) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: linear-gradient(to bottom, black 0%, black 70%, transparent 100%);
            -webkit-mask-image: linear-gradient(to bottom, black 0%, black 70%, transparent 100%);
            pointer-events: none;
        }
        .site-bg-medical {
            position: absolute;
            inset: 0;
            opacity: 0.04;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M30 8v44M8 30h44' stroke='%230284c7' stroke-width='3' fill='none'/%3E%3C/svg%3E");
            background-size: 60px 60px;
            pointer-events: none;
        }
        .hero-pattern {
            background: transparent;
        }
        .hero-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 12px 40px rgba(2, 132, 199, 0.12);
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
        }
        .module-card {
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .module-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 32px rgba(2, 132, 199, 0.12);
            border-color: #bae6fd;
        }
        .icon-ring {
            background: linear-gradient(135deg, #e0f2fe 0%, #ede9fe 100%);
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 min-h-screen flex flex-col relative">

    <div class="site-bg" aria-hidden="true">
        <div class="site-bg-photo"></div>
        <div class="site-bg-medical"></div>
        <div class="site-bg-grid"></div>
        <div class="site-bg-overlay"></div>
    </div>

    {{-- Header --}}
    <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-xl border-b border-white/60 shadow-sm shadow-sky-100/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="/" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl overflow-hidden ring-2 ring-sky-200 shadow-md shadow-sky-500/20 group-hover:scale-105 transition-transform">
                    <img src="{{ asset('assets/images/OIP.webp') }}" alt="Hospital" class="w-full h-full object-cover">
                </div>
                <div>
                    <p class="font-bold text-slate-900 leading-tight">HospitalSys</p>
                    <p class="text-[10px] uppercase tracking-widest text-slate-500 font-semibold">Himilo Hub Technology</p>
                </div>
            </a>
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                <a href="#modules" class="hover:text-sky-600 transition">Modules</a>
                <a href="#features" class="hover:text-sky-600 transition">Features</a>
            </nav>
            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}"
                   class="hidden sm:inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-sky-600 transition">
                    <i class="fas fa-sign-in-alt text-xs"></i>
                    Sign in
                </a>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-blue-700 text-white text-sm font-semibold shadow-lg shadow-sky-500/25 hover:from-sky-500 hover:to-blue-600 transition-all">
                    <i class="fas fa-right-to-bracket text-xs"></i>
                    Get Started
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{-- Hero --}}
        <section class="hero-pattern border-b border-slate-200/60">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
                <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                    <div class="animate-fade-up text-center lg:text-left">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-sky-50 border border-sky-100 text-sky-700 text-xs font-semibold mb-6">
                            <span class="w-2 h-2 rounded-full bg-emerald-500" style="animation: pulse-soft 2s infinite;"></span>
                            Trusted hospital management platform
                        </div>
                        <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-[1.12]">
                            Deliver better care with
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-600 to-blue-700">one smart system</span>
                        </h1>
                        <p class="mt-5 text-base sm:text-lg text-slate-600 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                            Patients, appointments, pharmacy, laboratory, radiology, billing, HR, and accounting — unified for your entire hospital team.
                        </p>
                        <div class="mt-8 flex flex-col sm:flex-row items-center lg:items-start justify-center lg:justify-start gap-4">
                            <a href="{{ route('login') }}"
                               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-gradient-to-r from-sky-600 to-blue-700 text-white font-semibold shadow-lg shadow-sky-500/25 hover:shadow-sky-500/35 transition-all">
                                <i class="fas fa-play-circle"></i>
                                Launch Dashboard
                            </a>
                            <a href="#modules"
                               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold shadow-sm hover:border-sky-300 hover:text-sky-700 transition-all">
                                <i class="fas fa-th-large text-sky-500"></i>
                                View Modules
                            </a>
                        </div>
                        <div class="mt-10 flex flex-wrap items-center justify-center lg:justify-start gap-6 text-sm text-slate-500">
                            <span class="flex items-center gap-2"><i class="fas fa-shield-halved text-sky-500"></i> Secure access</span>
                            <span class="flex items-center gap-2"><i class="fas fa-clock text-sky-500"></i> 24/7 availability</span>
                            <span class="flex items-center gap-2"><i class="fas fa-users text-sky-500"></i> Multi-role staff</span>
                        </div>
                    </div>

                    <div class="animate-fade-up" style="animation-delay: 0.1s;">
                        <div class="hero-card rounded-3xl p-6 sm:p-8 relative overflow-hidden">
                            <div class="absolute top-0 right-0 w-32 h-32 bg-sky-100 rounded-full -translate-y-1/2 translate-x-1/2 opacity-60"></div>
                            <div class="absolute bottom-0 left-0 w-24 h-24 bg-emerald-100 rounded-full translate-y-1/2 -translate-x-1/2 opacity-50"></div>
                            <p class="text-xs font-bold uppercase tracking-wider text-sky-600 mb-4">Platform highlights</p>
                            <div class="grid grid-cols-2 gap-4 relative">
                                @foreach([
                                    ['Patients', 'fa-user-injured', 'text-sky-600'],
                                    ['Appointments', 'fa-calendar-check', 'text-violet-600'],
                                    ['Pharmacy', 'fa-pills', 'text-emerald-600'],
                                    ['Accounting', 'fa-chart-pie', 'text-amber-600'],
                                ] as [$label, $icon, $iconColor])
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-white border border-slate-100">
                                    <div class="w-10 h-10 rounded-lg icon-ring flex items-center justify-center {{ $iconColor }}">
                                        <i class="fas {{ $icon }}"></i>
                                    </div>
                                    <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                </div>
                                @endforeach
                            </div>
                            <div class="mt-6 pt-5 border-t border-slate-100 grid grid-cols-3 gap-3 text-center">
                                @foreach([['10+', 'Modules'], ['100%', 'Secure'], ['1', 'Platform']] as [$val, $lbl])
                                <div>
                                    <p class="text-xl font-extrabold text-slate-900">{{ $val }}</p>
                                    <p class="text-[10px] font-medium text-slate-500 uppercase tracking-wide">{{ $lbl }}</p>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Modules --}}
        <section id="modules" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
            <div class="text-center mb-12">
                <span class="inline-block px-3 py-1 rounded-full bg-sky-50 text-sky-700 text-xs font-bold uppercase tracking-wider mb-3">Departments</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">Hospital Modules</h2>
                <p class="text-slate-500 mt-2 text-sm sm:text-base max-w-lg mx-auto">Choose your role — sign in securely to access your workspace</p>
            </div>

            @php
            $apps = [
                ['Admin', 'fa-user-shield', 'from-slate-600 to-slate-800', 'ring-slate-200'],
                ['Doctors', 'fa-user-md', 'from-sky-500 to-blue-600', 'ring-sky-100'],
                ['Reception', 'fa-calendar-check', 'from-violet-500 to-purple-600', 'ring-violet-100'],
                ['Pharmacy', 'fa-pills', 'from-emerald-500 to-teal-600', 'ring-emerald-100'],
                ['Billing', 'fa-credit-card', 'from-amber-500 to-orange-600', 'ring-amber-100'],
                ['Laboratory', 'fa-flask', 'from-cyan-500 to-blue-600', 'ring-cyan-100'],
                ['Radiology', 'fa-x-ray', 'from-indigo-500 to-blue-700', 'ring-indigo-100'],
                ['Inventory', 'fa-boxes', 'from-stone-500 to-stone-700', 'ring-stone-200'],
                ['HR Manager', 'fa-users', 'from-rose-500 to-pink-600', 'ring-rose-100'],
                ['Accounting', 'fa-file-invoice-dollar', 'from-fuchsia-500 to-purple-700', 'ring-fuchsia-100'],
            ];
            @endphp

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-5">
                @foreach($apps as $index => $app)
                <a href="{{ route('login') }}"
                   class="module-card group flex flex-col items-center p-5 rounded-2xl glass-panel shadow-sm ring-1 {{ $app[3] }}"
                   style="animation: fade-up 0.5s ease-out {{ $index * 0.04 }}s both;">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br {{ $app[2] }} text-white flex items-center justify-center shadow-md group-hover:scale-110 transition-transform duration-300">
                        <i class="fas {{ $app[1] }} text-xl sm:text-2xl"></i>
                    </div>
                    <p class="mt-3 text-xs sm:text-sm font-bold text-slate-700 text-center group-hover:text-sky-600 transition-colors">{{ $app[0] }}</p>
                    <span class="mt-1 text-[10px] font-medium text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-1">
                        Sign in <i class="fas fa-arrow-right text-[8px]"></i>
                    </span>
                </a>
                @endforeach
            </div>
        </section>

        {{-- Features --}}
        <section id="features" class="border-y border-white/50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
                <div class="text-center mb-12">
                    <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold uppercase tracking-wider mb-3">Why us</span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">Built for modern hospitals</h2>
                </div>
                <div class="grid md:grid-cols-3 gap-8">
                    @foreach([
                        ['Patient Records', 'Complete profiles, visit history, debts, and service summaries in one record.', 'fa-folder-open', 'bg-sky-50 text-sky-600 border-sky-100'],
                        ['Billing & Payments', 'Invoices, partial payments, supplier balances, and department revenue tracking.', 'fa-hand-holding-dollar', 'bg-emerald-50 text-emerald-600 border-emerald-100'],
                        ['Financial Reports', 'Balance sheet, income statement, cash flow, and real-time accounting dashboards.', 'fa-chart-line', 'bg-violet-50 text-violet-600 border-violet-100'],
                    ] as [$title, $desc, $icon, $badge])
                    <div class="p-6 rounded-2xl glass-panel hover:shadow-xl hover:border-sky-200/80 transition-all duration-300">
                        <div class="w-12 h-12 rounded-xl {{ $badge }} border flex items-center justify-center mb-4">
                            <i class="fas {{ $icon }} text-lg"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-lg">{{ $title }}</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $desc }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- CTA --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16">
            <div class="rounded-3xl bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-700 px-8 py-12 sm:px-12 sm:py-14 text-center shadow-xl shadow-sky-500/20">
                <h2 class="text-2xl sm:text-3xl font-bold text-white">Ready to manage your hospital smarter?</h2>
                <p class="mt-3 text-sky-100 text-sm sm:text-base max-w-xl mx-auto">Sign in with your staff credentials and access your department dashboard instantly.</p>
                <a href="{{ route('login') }}"
                   class="mt-8 inline-flex items-center gap-2 px-8 py-3.5 rounded-xl bg-white text-sky-700 font-semibold shadow-lg hover:bg-sky-50 transition-all">
                    <i class="fas fa-right-to-bracket"></i>
                    Sign in to Dashboard
                </a>
            </div>
        </section>
    </main>

    <footer class="bg-slate-900 text-slate-400">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-sky-600 text-white flex items-center justify-center">
                        <i class="fas fa-hospital"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-white text-sm">Himilo Hub Technology</p>
                        <p class="text-xs text-slate-500">Hospital Management System</p>
                    </div>
                </div>
                <p class="text-xs text-slate-500">© {{ date('Y') }} All rights reserved · Secure · Reliable</p>
            </div>
        </div>
    </footer>

</body>
</html>
