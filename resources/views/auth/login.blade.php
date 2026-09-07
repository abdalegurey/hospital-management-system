<x-guest-layout>
    <div class="mb-8 auth-animate-up">
        <p class="text-sm font-semibold uppercase tracking-wider text-sky-600">Welcome back</p>
        <h2 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Sign in</h2>
        <p class="mt-2 text-sm text-slate-500">Enter your credentials to access the dashboard</p>
    </div>

    <x-auth-session-status class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 border border-emerald-100" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5 auth-animate-up auth-delay-1">
        @csrf

        <div class="transition-all duration-300">
            <x-input-label for="email" :value="__('Email address')" class="text-slate-700 font-semibold" />
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fas fa-envelope text-sm"></i>
                </span>
                <x-text-input id="email"
                              class="block w-full rounded-xl border-slate-200 py-2.5 pl-10 pr-4 shadow-sm transition-all duration-300 focus:border-sky-500 focus:ring-sky-500 hover:border-sky-200"
                              type="email"
                              name="email"
                              :value="old('email')"
                              required
                              autofocus
                              autocomplete="username"
                              placeholder="you@hospital.com" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="transition-all duration-300">
            <x-input-label for="password" :value="__('Password')" class="text-slate-700 font-semibold" />
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fas fa-lock text-sm"></i>
                </span>
                <x-text-input id="password"
                              class="block w-full rounded-xl border-slate-200 py-2.5 pl-10 pr-4 shadow-sm transition-all duration-300 focus:border-sky-500 focus:ring-sky-500 hover:border-sky-200"
                              type="password"
                              name="password"
                              required
                              autocomplete="current-password"
                              placeholder="••••••••" />
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex cursor-pointer items-center transition-opacity hover:opacity-80">
                <input id="remember_me"
                       type="checkbox"
                       name="remember"
                       class="rounded border-slate-300 text-sky-600 shadow-sm transition focus:ring-sky-500">
                <span class="ms-2 text-sm text-slate-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-sky-600 to-teal-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 transition-all duration-300 hover:from-sky-500 hover:to-teal-500 hover:shadow-sky-500/35 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 active:translate-y-0">
            <i class="fas fa-right-to-bracket"></i>
            {{ __('Log in') }}
        </button>
    </form>

    <div class="relative my-8 auth-animate-up auth-delay-2">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-slate-200"></div>
        </div>
        <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-white px-3 text-slate-400">New here?</span>
        </div>
    </div>

    <a href="{{ route('register') }}"
       class="auth-animate-up auth-delay-3 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 transition-all duration-300 hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700 hover:-translate-y-0.5">
        <i class="fas fa-user-plus text-sky-500"></i>
        Create an account
    </a>
</x-guest-layout>
