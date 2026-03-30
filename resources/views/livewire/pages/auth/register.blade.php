<?php

use App\Support\AppRoute;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route(AppRoute::dashboardName(), absolute: false), navigate: true);
    }
}; ?>

<div class="space-y-6">
    <div class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-200/80">Create account</p>
        <h2 class="font-['Space_Grotesk'] text-2xl font-semibold text-slate-100 sm:text-3xl">Set up your workspace access.</h2>
        <p class="text-sm text-slate-400">All form text is visible on dark background. Only input/placeholder text is black.</p>
    </div>

    <form wire:submit="register" class="space-y-5">
        <!-- Name -->
        <div class="space-y-2">
            <label for="name" class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-200/80">{{ __('Name') }}</label>
            <input wire:model="name" id="name" class="block w-full rounded-xl border border-black/15 bg-white px-4 py-3 text-sm text-black placeholder:text-black/70 focus:border-cyan-500 focus:ring-cyan-500" type="text" name="name" required autofocus autocomplete="name" placeholder="Your full name" />
            <x-input-error :messages="$errors->get('name')" class="text-sm text-red-700" />
        </div>

        <!-- Email Address -->
        <div class="space-y-2">
            <label for="email" class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-200/80">{{ __('Email') }}</label>
            <input wire:model="email" id="email" class="block w-full rounded-xl border border-black/15 bg-white px-4 py-3 text-sm text-black placeholder:text-black/70 focus:border-cyan-500 focus:ring-cyan-500" type="email" name="email" required autocomplete="username" placeholder="name@company.com" />
            <x-input-error :messages="$errors->get('email')" class="text-sm text-red-700" />
        </div>

        <!-- Password -->
        <div class="space-y-2">
            <label for="password" class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-200/80">{{ __('Password') }}</label>

            <input wire:model="password" id="password" class="block w-full rounded-xl border border-black/15 bg-white px-4 py-3 text-sm text-black placeholder:text-black/70 focus:border-cyan-500 focus:ring-cyan-500"
                            type="password"
                            name="password"
                            required autocomplete="new-password"
                            placeholder="Create a password" />

            <x-input-error :messages="$errors->get('password')" class="text-sm text-red-700" />
        </div>

        <!-- Confirm Password -->
        <div class="space-y-2">
            <label for="password_confirmation" class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-200/80">{{ __('Confirm Password') }}</label>

            <input wire:model="password_confirmation" id="password_confirmation" class="block w-full rounded-xl border border-black/15 bg-white px-4 py-3 text-sm text-black placeholder:text-black/70 focus:border-cyan-500 focus:ring-cyan-500"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password"
                            placeholder="Confirm your password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="text-sm text-red-700" />
        </div>

        <div class="flex items-center justify-between pt-2">
            <a class="text-sm font-medium text-slate-300 transition hover:text-white rounded-md focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 focus:ring-offset-slate-900" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <button type="submit" class="inline-flex items-center rounded-xl border border-cyan-400/30 bg-cyan-100/90 px-4 py-2 text-sm font-semibold uppercase tracking-[0.12em] text-white transition hover:bg-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 focus:ring-offset-slate-900">
                {{ __('Register') }}
            </button>
        </div>
    </form>
</div>
