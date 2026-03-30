<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'CaterPro') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800|space-grotesk:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-950 font-[Manrope] text-slate-100 antialiased selection:bg-amber-200 selection:text-slate-900">
        @php
            $host = request()->getHost();
            $tenantHostHint = str_contains($host, 'localhost') ? 'acme.' . $host : 'tenant.' . $host;
        @endphp

        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute -left-24 -top-16 h-80 w-80 rounded-full bg-cyan-300/15 blur-3xl motion-safe:animate-pulse"></div>
            <div class="pointer-events-none absolute -right-24 top-20 h-96 w-96 rounded-full bg-amber-300/10 blur-3xl motion-safe:animate-pulse [animation-delay:850ms]"></div>
            <div class="pointer-events-none absolute bottom-0 left-1/4 h-72 w-72 rounded-full bg-slate-200/5 blur-3xl"></div>

            <main class="relative mx-auto flex min-h-screen max-w-7xl items-center px-4 py-8 sm:px-6 lg:px-8">
                <section class="grid w-full gap-6 lg:grid-cols-[1.08fr_0.92fr] lg:gap-10">
                    <div class="rounded-[2rem] border border-white/15 bg-slate-900/60 p-6 shadow-2xl shadow-black/35 backdrop-blur-xl sm:p-10">
                        <div class="space-y-8">
                            <header class="flex items-start justify-between gap-4">
                                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-cyan-200/80 focus:ring-offset-2 focus:ring-offset-slate-900">
                                    <span class="grid h-11 w-11 place-items-center rounded-xl border border-white/15 bg-white/5">
                                        <x-application-logo class="h-6 w-6 fill-current text-cyan-100" />
                                    </span>
                                    <span class="font-['Space_Grotesk'] text-lg font-semibold tracking-tight text-white">{{ config('app.name', 'CaterPro') }}</span>
                                </a>

                                <span class="rounded-full border border-cyan-100/30 bg-cyan-100/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.22em] text-cyan-100">Multitenant SaaS</span>
                            </header>

                            <div class="space-y-5">
                                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-200">Modernized landing experience</p>
                                <h1 class="font-['Space_Grotesk'] text-3xl font-semibold leading-tight text-white sm:text-4xl lg:text-5xl">A cleaner front door for your catering operations workspace.</h1>
                                <p class="max-w-2xl text-sm leading-7 text-slate-300 sm:text-base">The landing page now follows the same focused look as authentication: dark slate atmosphere, amber and cyan accents, and translucent surfaces that keep visual noise low while guiding the next action.</p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100">Faster orientation</p>
                                    <p class="mt-2 text-sm text-slate-300">Primary actions are surfaced immediately so returning users can get in without hunting.</p>
                                </article>
                                <article class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-amber-200">Consistent identity</p>
                                    <p class="mt-2 text-sm text-slate-300">Typography and color language are now aligned between landing and login for stronger continuity.</p>
                                </article>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <section aria-labelledby="cta-heading" class="rounded-[1.75rem] border border-white/15 bg-slate-900/70 p-6 shadow-2xl shadow-black/35 backdrop-blur-xl transition duration-500 motion-safe:hover:-translate-y-0.5 sm:p-8">
                            <h2 id="cta-heading" class="font-['Space_Grotesk'] text-2xl font-semibold text-white">Access your workspace</h2>
                            <p class="mt-3 text-sm leading-6 text-slate-300">Use the links below to sign in, onboard a new team member, or jump directly to a tenant-aware entry point.</p>

                            <nav class="mt-6 flex flex-col gap-3" aria-label="Primary call to action">
                                @if (Route::has('login'))
                                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl border border-cyan-100/50 bg-cyan-100 px-4 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-slate-900 transition hover:bg-white focus:outline-none focus:ring-2 focus:ring-cyan-100 focus:ring-offset-2 focus:ring-offset-slate-900">
                                        Login
                                    </a>
                                @endif

                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-xl border border-amber-100/35 bg-amber-100/10 px-4 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-amber-100 transition hover:bg-amber-100/20 focus:outline-none focus:ring-2 focus:ring-amber-100/70 focus:ring-offset-2 focus:ring-offset-slate-900">
                                        Register
                                    </a>
                                @endif
                            </nav>

                            <div class="mt-6 rounded-xl border border-white/15 bg-slate-950/60 p-4">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-300">Tenant access hint</p>
                                <p class="mt-2 text-sm text-slate-200">Use a tenant-aware host and append <span class="rounded bg-white/10 px-1 py-0.5 text-cyan-100">/login</span>.</p>
                                <p class="mt-2 break-all font-['Space_Grotesk'] text-sm text-amber-100">{{ $tenantHostHint }}/login</p>
                            </div>
                        </section>

                        <section aria-labelledby="changes-hook" class="rounded-[1.5rem] border border-cyan-100/20 bg-cyan-200/10 p-6 backdrop-blur-sm">
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-cyan-100">What changed and why</p>
                            <h2 id="changes-hook" class="mt-2 font-['Space_Grotesk'] text-xl font-semibold text-white">Landing and login now speak the same visual language.</h2>
                            <ul class="mt-4 space-y-2 text-sm text-slate-200">
                                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 rounded-full bg-cyan-200"></span><span>Shared atmosphere improves trust and avoids abrupt style shifts between pages.</span></li>
                                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 rounded-full bg-amber-200"></span><span>Action-first hierarchy emphasizes login/register paths and reduces onboarding friction.</span></li>
                                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 rounded-full bg-white/70"></span><span>Responsive and high-contrast structure keeps the experience clear on mobile and desktop.</span></li>
                            </ul>
                        </section>
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>
