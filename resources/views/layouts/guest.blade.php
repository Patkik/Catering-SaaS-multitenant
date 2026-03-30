<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800|space-grotesk:500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-950 font-[Manrope] text-slate-100 antialiased selection:bg-amber-200 selection:text-slate-900">
        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute -left-28 -top-24 h-80 w-80 rounded-full bg-cyan-300/15 blur-3xl motion-safe:animate-pulse"></div>
            <div class="pointer-events-none absolute -bottom-28 -right-28 h-96 w-96 rounded-full bg-orange-300/10 blur-3xl motion-safe:animate-pulse [animation-delay:900ms]"></div>

            <main class="relative mx-auto grid min-h-screen max-w-6xl grid-cols-1 gap-8 px-4 py-6 sm:px-6 sm:py-10 lg:grid-cols-[1.08fr_0.92fr] lg:gap-10 lg:px-8">
                <section class="hidden rounded-[2rem] border border-white/15 bg-slate-900/45 p-9 shadow-2xl shadow-slate-950/30 backdrop-blur lg:flex lg:flex-col lg:justify-between">
                    <div class="space-y-8">
                        <a href="/" wire:navigate class="inline-flex items-center gap-3 text-slate-100 transition hover:text-amber-200">
                            <span class="grid h-11 w-11 place-items-center rounded-xl border border-white/20 bg-white/5">
                                <x-application-logo class="h-6 w-6 fill-current" />
                            </span>
                            <span class="font-['Space_Grotesk'] text-lg font-semibold tracking-tight">{{ config('app.name', 'Laravel') }}</span>
                        </a>

                        <div class="space-y-4">
                            <p class="inline-flex rounded-full border border-white/20 bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-[0.22em] text-cyan-100">Tenant workspace access</p>
                            <h1 class="font-['Space_Grotesk'] text-4xl font-semibold leading-tight text-white">Welcome back to your command center.</h1>
                            <p class="max-w-md text-sm leading-7 text-slate-300">Manage menus, bookings, and operational flow from a focused space designed for fast daily decisions.</p>
                        </div>
                    </div>

                    <div class="space-y-3 rounded-2xl border border-white/15 bg-white/5 p-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-200/90">Why teams keep this open</p>
                        <ul class="space-y-2 text-sm text-slate-200/95">
                            <li class="flex items-start gap-2"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-amber-200"></span><span>Quick access to tenant operations and service status.</span></li>
                            <li class="flex items-start gap-2"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-cyan-200"></span><span>Livewire-powered interactions that keep sessions responsive.</span></li>
                            <li class="flex items-start gap-2"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-orange-200"></span><span>Secure sign-in flow with familiar credentials and routing.</span></li>
                        </ul>
                    </div>
                </section>

                <section class="flex items-center justify-center py-6 sm:py-8">
                    <div class="w-full max-w-lg rounded-[1.75rem] border border-white/15 bg-slate-900/70 p-5 shadow-2xl shadow-black/35 backdrop-blur-xl transition duration-500 motion-safe:opacity-100 sm:p-8">
                        <div class="mb-6 flex items-center justify-between lg:hidden">
                            <a href="/" wire:navigate class="inline-flex items-center gap-2 text-slate-100 transition hover:text-amber-200">
                                <x-application-logo class="h-8 w-8 fill-current" />
                                <span class="font-['Space_Grotesk'] text-base font-semibold">{{ config('app.name', 'Laravel') }}</span>
                            </a>
                            <span class="rounded-full border border-white/20 bg-white/5 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.2em] text-cyan-100">Secure</span>
                        </div>

                        {{ $slot }}
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>
