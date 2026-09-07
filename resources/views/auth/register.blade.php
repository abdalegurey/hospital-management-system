<x-guest-layout>
    <div class="mb-8 auth-animate-up">
        <p class="text-sm font-semibold uppercase tracking-wider text-sky-600">Get started</p>
        <h2 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Create account</h2>
        <p class="mt-2 text-sm text-slate-500">Register to access the hospital management system</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4 auth-animate-up auth-delay-1">
        @csrf

        <div class="transition-all duration-300">
            <x-input-label for="name" :value="__('Full name')" class="text-slate-700 font-semibold" />
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fas fa-user text-sm"></i>
                </span>
                <x-text-input id="name"
                              class="block w-full rounded-xl border-slate-200 py-2.5 pl-10 pr-4 shadow-sm transition-all duration-300 focus:border-sky-500 focus:ring-sky-500 hover:border-sky-200"
                              type="text"
                              name="name"
                              :value="old('name')"
                              required
                              autofocus
                              autocomplete="name"
                              placeholder="John Doe" />
            </div>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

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
                              autocomplete="new-password"
                              placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢" />
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="transition-all duration-300">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" class="text-slate-700 font-semibold" />
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i class="fas fa-lock text-sm"></i>
                </span>
                <x-text-input id="password_confirmation"
                              class="block w-full rounded-xl border-slate-200 py-2.5 pl-10 pr-4 shadow-sm transition-all duration-300 focus:border-sky-500 focus:ring-sky-500 hover:border-sky-200"
                              type="password"
                              name="password_confirmation"
                              required
                              autocomplete="new-password"
                              placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢" />
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit"
                class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-sky-600 to-teal-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 transition-all duration-300 hover:from-sky-500 hover:to-teal-500 hover:shadow-sky-500/35 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 active:translate-y-0">
            <i class="fas fa-user-check"></i>
            {{ __('Register') }}
        </button>
    </form>

    <div class="relative my-8 auth-animate-up auth-delay-2">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-slate-200"></div>
        </div>
        <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-white px-3 text-slate-400">Already registered?</span>
        </div>
    </div>

    <a href="{{ route('login') }}"
       class="auth-animate-up auth-delay-3 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 transition-all duration-300 hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700 hover:-translate-y-0.5">
        <i class="fas fa-right-to-bracket text-sky-500"></i>
        Sign in instead
    </a>
</x-guest-layout>
