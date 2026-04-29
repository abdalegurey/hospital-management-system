<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hospital Management System</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen flex flex-col bg-gradient-to-br from-slate-100 via-indigo-100 to-purple-100 text-slate-800">

{{-- ================= HEADER ================= --}}
<header class="sticky top-0 z-50 bg-white/70 backdrop-blur-xl border-b border-white/50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">

        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-bold grid place-items-center shadow-md">
                H
            </div>

            <div>
                <h1 class="font-bold text-lg">HospitalSys</h1>
                <p class="text-xs text-slate-500">Smart ERP</p>
            </div>
        </div>

        <nav class="hidden md:flex items-center gap-8 font-medium text-sm">
            <a href="#" class="hover:text-blue-600 transition">Home</a>
            <a href="#modules" class="hover:text-blue-600 transition">Modules</a>
            <a href="#features" class="hover:text-blue-600 transition">Features</a>
            <a href="#contact" class="hover:text-blue-600 transition">Contact</a>
        </nav>

        <a href="/login"
           class="px-5 py-2 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700 transition">
            Login
        </a>

    </div>
</header>

{{-- ================= MAIN ================= --}}
<main class="flex-1 flex items-center justify-center">

    <section id="modules" class="w-full">

        <div class="max-w-5xl mx-auto px-4 sm:px-6">

            {{-- TITLE (centered) --}}
            <div class="text-center mb-10">
                <h2 class="text-3xl sm:text-4xl font-black">
                    Hospital <span class="text-blue-600">Modules</span>
                </h2>
                <p class="text-slate-500 mt-2 text-sm sm:text-base">
                    All hospital departments in one dashboard
                </p>
            </div>

            {{-- GRID (centered) --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-5 place-items-center">

                @php
                $apps = [
                    ['Admin','🧑'],
                    ['Doctors','🩺'],
                    ['Appointments','📅'],
                    ['Pharmacy','💊'],
                    ['Billing','💳'],
                    ['Laboratory','🧪'],
                    ['Radiology','🩻'],
                    ['Inventory','📦'],
                    ['HR Manager','👥'],
                    ['Accounting','🧾'],
                ];
                @endphp

                @foreach($apps as $app)

                <a href="/login" class="group w-full max-w-[140px] text-center">

                    <div class="h-20 sm:h-24 md:h-28 w-full rounded-2xl bg-white shadow-md border border-slate-100 flex items-center justify-center text-3xl sm:text-4xl group-hover:-translate-y-2 group-hover:shadow-xl transition duration-300">
                        {{ $app[1] }}
                    </div>

                    <p class="mt-2 font-semibold text-sm text-slate-700 group-hover:text-blue-600 transition">
                        {{ $app[0] }}
                    </p>

                </a>

                @endforeach

            </div>

        </div>

    </section>

</main>

{{-- ================= FOOTER ================= --}}
<footer id="contact" class="py-6 text-center text-slate-500 border-t bg-white/50">
    © {{ date('Y') }} Hospital Management System
</footer>

</body>
</html>
