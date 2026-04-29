<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Management System</title>
     <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{asset('assets/css/fontawesome.css')}}" />
    <link rel="stylesheet" href="{{asset('assets/css/style.css')}}" /> 
    <script src="{{asset('assets/js/script.js')}}"></script>
    <script src="{{asset('assets/js/all.min.js')}}"></script> 
    @vite('resources/css/app.css')
</head>
<body class="bg-slate-50 text-slate-800">

{{-- ================= HEADER ================= --}}
<header class="fixed top-0 inset-x-0 z-50 bg-white/80 backdrop-blur-xl shadow-sm">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 flex items-center justify-center text-white font-extrabold">
                    H
                </div>
                <span class="font-extrabold text-lg">
                    Hospital<span class="text-blue-600">Sys</span>
                </span>
            </div>

            <nav class="hidden md:flex gap-8 font-medium text-slate-600">
                <a href="#" class="hover:text-blue-600">Home</a>
                <a href="#features" class="hover:text-blue-600">Features</a>
                <a href="#modules" class="hover:text-blue-600">Modules</a>
                <a href="#contact" class="hover:text-blue-600">Contact</a>
            </nav>

            <div class="flex gap-3">
                <a href="/login" class="hidden sm:block text-slate-600 hover:text-blue-600 font-medium">Login</a>
                <a href="/login" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white font-semibold shadow hover:scale-105 transition">
                    Get Started
                </a>
            </div>
        </div>
    </div>
</header>
<div class="h-16"></div>

{{-- ================= HERO ================= --}}
<section class="relative bg-gradient-to-br from-blue-800 via-indigo-700 to-purple-700 text-white overflow-hidden">
    {{-- Decorative blurred shapes --}}
    <div class="absolute top-0 left-0 w-96 h-96 bg-purple-400/30 rounded-full filter blur-3xl animate-pulse-slow"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-emerald-400/30 rounded-full filter blur-3xl animate-pulse-slow"></div>

    <div class="relative max-w-7xl mx-auto px-6 py-32 md:py-40 flex flex-col items-center gap-12 text-center">
        {{-- Main heading --}}
        <h1 class="text-5xl md:text-6xl font-extrabold leading-tight tracking-tight md:tracking-normal bg-clip-text text-transparent bg-gradient-to-r from-emerald-300 to-blue-400">
            Smart <span class="text-white">Hospital Management System</span>
        </h1>
        <p class="mt-6 text-lg md:text-xl max-w-2xl opacity-90">
            Manage <span class="font-semibold">patients, doctors, pharmacy, billing, labs</span> and <span class="font-semibold">reports</span> securely and efficiently.
        </p>

        {{-- Action buttons --}}
        <div class="mt-10 flex justify-center gap-6 flex-wrap">
            <a href="#"
               class="px-10 py-4 rounded-2xl bg-white text-blue-700 font-semibold shadow-xl transform hover:scale-105 hover:shadow-2xl transition duration-300">
                Start Free Trial
            </a>
            <a href="#"
               class="px-10 py-4 rounded-2xl border border-white/40 hover:bg-white/10 transition duration-300">
                View Demo
            </a>
        </div>

        {{-- Features cards inside hero --}}
        <div class="mt-16 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 w-full max-w-5xl">
            @foreach ([
                ['💊','Pharmacy','Manage medicine stock easily'],
                ['📋','Appointments','Smart doctor scheduling'],
                ['🧑‍⚕️','Doctors','Manage staff and roles'],
                ['📈','Reports','Real-time analytics & billing'],
            ] as $f)
            <div class="p-6 rounded-3xl bg-white/20 backdrop-blur-md shadow-lg hover:scale-105 transition text-center">
                <div class="text-4xl mb-4">{{ $f[0] }}</div>
                <h3 class="font-bold text-lg">{{ $f[1] }}</h3>
                <p class="mt-2 text-sm opacity-90">{{ $f[2] }}</p>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Scroll down arrow --}}
    <div class="absolute bottom-10 left-1/2 -translate-x-1/2">
        <svg class="w-6 h-6 animate-bounce text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </div>
</section>

{{-- ================= TRUST ================= --}}
<section class="py-14 bg-white">
    <div class="max-w-7xl mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-6 text-center font-semibold">
        <div class="p-6 rounded-2xl bg-slate-50 shadow hover:scale-105 transition">24/7 Support</div>
        <div class="p-6 rounded-2xl bg-slate-50 shadow hover:scale-105 transition">Secure Records</div>
        <div class="p-6 rounded-2xl bg-slate-50 shadow hover:scale-105 transition">Fast Billing</div>
        <div class="p-6 rounded-2xl bg-slate-50 shadow hover:scale-105 transition">Real-time Reports</div>
    </div>
</section>

{{-- ================= FEATURES ================= --}}
<section id="features" class="py-24">
    <div class="max-w-7xl mx-auto px-6">
        <h2 class="text-4xl font-bold text-center">
            Powerful <span class="text-blue-600">Features</span>
        </h2>
        <p class="text-center mt-4 text-slate-600 max-w-2xl mx-auto">
            Everything your hospital needs — simple, fast and secure.
        </p>

        <div class="mt-16 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            @foreach ([
                ['Patient Management','Complete patient records'],
                ['Appointments','Smart doctor scheduling'],
                ['Doctors & Staff','Roles & departments'],
                ['Electronic Records','Centralized EMR'],
                ['Lab & Radiology','Lab workflow'],
                ['Billing & Payments','Invoices & insurance'],
                ['Pharmacy','Stock & FIFO'],
                ['Security','Role based access'],
            ] as $f)
                <div class="p-8 rounded-3xl bg-white shadow-lg hover:shadow-2xl hover:-translate-y-2 transition">
                    <div class="w-14 h-14 rounded-2xl bg-blue-100 flex items-center justify-center">
                        <span class="text-blue-600 font-bold text-xl">✓</span>
                    </div>
                    <h3 class="mt-6 font-bold text-lg">{{ $f[0] }}</h3>
                    <p class="mt-2 text-slate-600 text-sm">{{ $f[1] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= HOW IT WORKS ================= --}}
<section class="py-24 bg-white">
    <div class="max-w-7xl mx-auto px-6">
        <h2 class="text-4xl font-bold text-center">How It Works</h2>
        <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-10 text-center">
            <div class="p-8 rounded-3xl bg-slate-50 shadow hover:-translate-y-1 transition">
                <div class="text-5xl font-extrabold text-blue-600">01</div>
                <h3 class="mt-4 font-bold">Register Patient</h3>
                <p class="text-slate-600 text-sm">Create patient profile</p>
            </div>
            <div class="p-8 rounded-3xl bg-slate-50 shadow hover:-translate-y-1 transition">
                <div class="text-5xl font-extrabold text-blue-600">02</div>
                <h3 class="mt-4 font-bold">Provide Services</h3>
                <p class="text-slate-600 text-sm">Consultation, lab, pharmacy</p>
            </div>
            <div class="p-8 rounded-3xl bg-slate-50 shadow hover:-translate-y-1 transition">
                <div class="text-5xl font-extrabold text-blue-600">03</div>
                <h3 class="mt-4 font-bold">Billing & Reports</h3>
                <p class="text-slate-600 text-sm">Invoices & analytics</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= STATS ================= --}}
<section class="py-20 bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
    <div class="max-w-7xl mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
        <div><div class="text-4xl font-extrabold">10K+</div>Patients</div>
        <div><div class="text-4xl font-extrabold">250+</div>Doctors</div>
        <div><div class="text-4xl font-extrabold">1M+</div>Records</div>
        <div><div class="text-4xl font-extrabold">99.9%</div>Uptime</div>
    </div>
</section>

{{-- ================= CTA ================= --}}
<section class="py-24 text-center">
    <h2 class="text-4xl font-extrabold">Upgrade Your Hospital Today</h2>
    <p class="mt-4 text-slate-600 max-w-xl mx-auto">
        Modern, secure and scalable hospital management system.
    </p>
    <a href="#" class="inline-block mt-8 px-10 py-4 rounded-2xl bg-blue-600 text-white font-semibold shadow-lg hover:scale-105 transition">
        Get Started Now
    </a>
</section>

{{-- ================= FOOTER ================= --}}
<footer class="bg-slate-900 text-slate-300 py-12 text-center">
    <p class="font-semibold text-white">Hospital Management System</p>
    <p class="mt-2 text-sm">© {{ date('Y') }} All rights reserved</p>
</footer>

</body>
</html>
