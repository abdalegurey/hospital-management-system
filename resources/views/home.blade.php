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
                },
            },
        };
    </script>
    <style>
        html { scroll-behavior: smooth; }
        @keyframes fade-up {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fade-in {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slide-in-right {
            from { opacity: 0; transform: translateX(24px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes pulse-soft {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.92); }
        }
        @keyframes float-gentle {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .animate-fade-up { animation: fade-up 0.75s ease-out forwards; }
        .animate-fade-in { animation: fade-in 0.8s ease-out forwards; }
        .animate-slide-in { animation: slide-in-right 0.8s ease-out forwards; }
        .delay-1 { animation-delay: 0.1s; opacity: 0; }
        .delay-2 { animation-delay: 0.2s; opacity: 0; }
        .delay-3 { animation-delay: 0.35s; opacity: 0; }
        .header-bar { transition: background 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease; }
        .nav-link { transition: color 0.25s ease, transform 0.25s ease; }
        .nav-link:hover { transform: translateY(-1px); }
        .btn-primary {
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        }
        .btn-primary:hover { transform: translateY(-2px); }
        .btn-outline {
            transition: transform 0.3s ease, border-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-outline:hover { transform: translateY(-2px); }
        .feature-card {
            transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;
        }
        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(2, 132, 199, 0.12);
        }
        .hero-float { animation: float-gentle 6s ease-in-out infinite; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* Hospital homepage background — clean, professional, no photo */
        .hospital-page-bg {
            position: fixed;
            inset: 0;
            z-index: -1;
            background: linear-gradient(180deg, #f8fafc 0%, #f0f9ff 35%, #ecfeff 70%, #f8fafc 100%);
        }
        .hospital-page-bg::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(ellipse 90% 60% at 10% 0%, rgba(14, 165, 233, 0.12) 0%, transparent 55%),
                radial-gradient(ellipse 70% 50% at 95% 20%, rgba(6, 182, 212, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse 60% 40% at 50% 100%, rgba(16, 185, 129, 0.08) 0%, transparent 45%);
            pointer-events: none;
        }
        .hospital-page-bg::after {
            content: '';
            position: absolute;
            inset: 0;
            opacity: 0.35;
            background-image: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%230284c7' fill-opacity='0.06'%3E%3Cpath d='M40 20v40M20 40h40' stroke='%230284c7' stroke-width='1'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            background-size: 80px 80px;
            pointer-events: none;
        }
        .hero-section-bg {
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(240,249,255,0.85) 100%);
            border-bottom: 1px solid #e0f2fe;
        }
        .hero-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 40px rgba(2, 132, 199, 0.08);
        }
        .module-card {
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.35s ease, border-color 0.35s ease;
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }
        .module-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 20px 40px rgba(2, 132, 199, 0.14);
            border-color: #7dd3fc;
        }
        .module-card .module-icon {
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .module-card:hover .module-icon {
            transform: scale(1.12) rotate(-3deg);
        }
        .icon-ring {
            background: linear-gradient(135deg, #e0f2fe 0%, #f0fdf4 100%);
        }
        .features-section-bg {
            background: rgba(255, 255, 255, 0.7);
            border-top: 1px solid #e0f2fe;
            border-bottom: 1px solid #e0f2fe;
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 min-h-screen flex flex-col">

    <div class="hospital-page-bg" aria-hidden="true"></div>

    <header class="header-bar sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="/" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-600 text-white flex items-center justify-center shadow-md shadow-sky-500/20 group-hover:scale-105 transition-transform">
                    <i class="fas fa-hospital text-lg"></i>
                </div>
                <div>
                    <p class="font-bold text-slate-900 leading-tight">HospitalSys</p>
                    <p class="text-[10px] uppercase tracking-widest text-slate-500 font-semibold">Himilo Hub Technology</p>
                </div>
            </a>
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                <a href="#modules" class="nav-link hover:text-sky-600">Modules</a>
                <a href="#features" class="nav-link hover:text-sky-600">Features</a>
            </nav>
            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}"
                   class="hidden sm:inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-sky-600 transition">
                    <i class="fas fa-sign-in-alt text-xs"></i>
                    Sign in
                </a>
                <a href="{{ route('login') }}"
                   class="btn-primary inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-teal-600 text-white text-sm font-semibold shadow-lg shadow-sky-500/25 hover:from-sky-500 hover:to-teal-500">
                    <i class="fas fa-right-to-bracket text-xs"></i>
                    Get Started
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <section class="hero-section-bg">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
                <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                    <div class="animate-fade-up text-center lg:text-left">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-xs font-semibold mb-6">
                            <span class="w-2 h-2 rounded-full bg-teal-500" style="animation: pulse-soft 2s infinite;"></span>
                            Trusted hospital management platform
                        </div>
                        <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-[1.12]">
                            Deliver better care with
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-600 to-teal-600">one smart system</span>
                        </h1>
                        <p class="mt-5 text-base sm:text-lg text-slate-600 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                            Patients, appointments, pharmacy, laboratory, radiology, billing, HR, and accounting — unified for your entire hospital team.
                        </p>
                        <div class="mt-8 flex flex-col sm:flex-row items-center lg:items-start justify-center lg:justify-start gap-4">
                            <a href="{{ route('login') }}"
                               class="btn-primary w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-gradient-to-r from-sky-600 to-teal-600 text-white font-semibold shadow-lg shadow-sky-500/25 hover:shadow-sky-500/35">
                                <i class="fas fa-play-circle"></i>
                                Launch Dashboard
                            </a>
                            <a href="#modules"
                               class="btn-outline w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold shadow-sm hover:border-sky-300 hover:text-sky-700">
                                <i class="fas fa-th-large text-sky-500"></i>
                                View Modules
                            </a>
                        </div>
                        <div class="mt-10 flex flex-wrap items-center justify-center lg:justify-start gap-6 text-sm text-slate-500">
                            <span class="flex items-center gap-2"><i class="fas fa-shield-halved text-sky-500"></i> Secure access</span>
                            <span class="flex items-center gap-2"><i class="fas fa-clock text-sky-500"></i> 24/7 availability</span>
                            <span class="flex items-center gap-2"><i class="fas fa-user-doctor text-teal-500"></i> Clinical workflows</span>
                        </div>
                    </div>

                    <div class="animate-slide-in delay-1">
                        <div class="hero-card hero-float rounded-3xl p-6 sm:p-8 relative overflow-hidden">
                            <div class="absolute top-0 right-0 w-32 h-32 bg-sky-50 rounded-full -translate-y-1/2 translate-x-1/2"></div>
                            <div class="absolute bottom-0 left-0 w-24 h-24 bg-teal-50 rounded-full translate-y-1/2 -translate-x-1/2"></div>
                            <p class="text-xs font-bold uppercase tracking-wider text-sky-600 mb-4 relative">Platform highlights</p>
                            <div class="grid grid-cols-2 gap-4 relative">
                                @foreach([
                                    ['Patients', 'fa-user-injured', 'text-sky-600'],
                                    ['Appointments', 'fa-calendar-check', 'text-violet-600'],
                                    ['Pharmacy', 'fa-pills', 'text-emerald-600'],
                                    ['Accounting', 'fa-chart-pie', 'text-amber-600'],
                                ] as [$label, $icon, $iconColor])
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                    <div class="w-10 h-10 rounded-lg icon-ring flex items-center justify-center {{ $iconColor }}">
                                        <i class="fas {{ $icon }}"></i>
                                    </div>
                                    <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                </div>
                                @endforeach
                            </div>
                            <div class="mt-6 pt-5 border-t border-slate-100 grid grid-cols-3 gap-3 text-center relative">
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

        <section id="modules" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20 animate-fade-up delay-2">
            <div class="text-center mb-12">
                <span class="inline-block px-3 py-1 rounded-full bg-sky-50 text-sky-700 text-xs font-bold uppercase tracking-wider mb-3 border border-sky-100">Departments</span>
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
                   class="module-card group flex flex-col items-center p-5 rounded-2xl shadow-sm ring-1 {{ $app[3] }}"
                   style="animation: fade-up 0.5s ease-out {{ $index * 0.04 }}s both;">
                    <div class="module-icon w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br {{ $app[2] }} text-white flex items-center justify-center shadow-md">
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

        <section id="features" class="features-section-bg">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
                <div class="text-center mb-12">
                    <span class="inline-block px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-bold uppercase tracking-wider mb-3 border border-teal-100">Why us</span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">Built for modern hospitals</h2>
                </div>
                <div class="grid md:grid-cols-3 gap-8">
                    @foreach([
                        ['Patient Records', 'Complete profiles, visit history, debts, and service summaries in one record.', 'fa-folder-open', 'bg-sky-50 text-sky-600 border-sky-100'],
                        ['Billing & Payments', 'Invoices, partial payments, supplier balances, and department revenue tracking.', 'fa-hand-holding-dollar', 'bg-emerald-50 text-emerald-600 border-emerald-100'],
                        ['Financial Reports', 'Balance sheet, income statement, cash flow, and real-time accounting dashboards.', 'fa-chart-line', 'bg-violet-50 text-violet-600 border-violet-100'],
                    ] as [$title, $desc, $icon, $badge])
                    <div class="feature-card p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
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

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16 animate-fade-up delay-3">
            <div class="rounded-3xl bg-gradient-to-r from-sky-600 via-teal-600 to-cyan-700 px-8 py-12 sm:px-12 sm:py-14 text-center shadow-xl shadow-sky-500/20 transition-transform duration-300 hover:scale-[1.01]">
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

    <footer class="bg-slate-800 text-slate-400">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-teal-600 text-white flex items-center justify-center">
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
