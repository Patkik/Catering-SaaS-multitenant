<?php

use App\Support\AppRoute;
use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route(AppRoute::dashboardName(), absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="space-y-6">
        <div class="space-y-3">
            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-100/90">Sign in</p>
            <h2 class="font-['Space_Grotesk'] text-2xl font-semibold tracking-tight text-white sm:text-3xl">Welcome back.</h2>
            <p class="text-sm leading-6 text-slate-300">Use your account details to continue to your tenant dashboard.</p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="rounded-xl border border-cyan-200/25 bg-cyan-200/10 px-3 py-2 text-sm text-cyan-100" :status="session('status')" />

        <form wire:submit="login" class="space-y-5">
            <!-- Email Address -->
            <div class="space-y-2">
                <label for="email" class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-300">{{ __('Email') }}</label>
                <input
                    wire:model="form.email"
                    id="email"
                    class="block w-full rounded-xl border border-white/20 bg-slate-900/70 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-cyan-200/70 focus:ring-cyan-200/70"
                    type="email"
                    name="email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="name@company.com"
                />
                <x-input-error :messages="$errors->get('form.email')" class="text-sm text-rose-200" />
            </div>

            <!-- Password -->
            <div class="space-y-2">
                <label for="password" class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-300">{{ __('Password') }}</label>

                <input
                    wire:model="form.password"
                    id="password"
                    class="block w-full rounded-xl border border-white/20 bg-slate-900/70 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-cyan-200/70 focus:ring-cyan-200/70"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                />

                <x-input-error :messages="$errors->get('form.password')" class="text-sm text-rose-200" />
            </div>

            <!-- Remember Me -->
            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-300">
                    <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-white/25 bg-slate-900 text-cyan-200 focus:ring-cyan-200/70" name="remember">
                    <span>{{ __('Remember me') }}</span>
                </label>

                @if (Route::has('password.request'))
                    <a class="text-sm font-medium text-amber-200 transition hover:text-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-200/70 focus:ring-offset-2 focus:ring-offset-slate-900 rounded" href="{{ route('password.request') }}" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl border border-cyan-100/50 bg-cyan-100 px-4 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-slate-900 transition hover:bg-white focus:outline-none focus:ring-2 focus:ring-cyan-100 focus:ring-offset-2 focus:ring-offset-slate-900">
                {{ __('Log in') }}
            </button>

            <div class="flex flex-col items-center justify-center gap-2 text-sm sm:flex-row sm:gap-4" aria-label="Authentication navigation">
                <a
                    href="{{ url('/') }}"
                    wire:navigate
                    class="font-medium text-slate-300 transition hover:text-cyan-100 focus:outline-none focus:ring-2 focus:ring-cyan-200/70 focus:ring-offset-2 focus:ring-offset-slate-900 rounded"
                >
                    {{ __('Back to landing page') }}
                </a>

                @if (Route::has('register'))
                    <span class="hidden text-slate-500 sm:inline" aria-hidden="true">&bull;</span>
                    <a
                        href="{{ route('register') }}"
                        wire:navigate
                        class="font-medium text-amber-200 transition hover:text-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-200/70 focus:ring-offset-2 focus:ring-offset-slate-900 rounded"
                    >
                        {{ __('Create an account') }}
                    </a>
                @endif
            </div>

            <p class="text-center text-xs text-slate-400">Protected by secure session authentication.</p>
        </form>
    </div>
</div>
