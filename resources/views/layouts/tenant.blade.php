<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} - Tenant</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gradient-to-br from-slate-50 to-slate-100">
        <div class="min-h-screen">
            <!-- Tenant Navigation -->
            <nav class="bg-white shadow-sm border-b border-slate-200 sticky top-0 z-50">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center h-16">
                        <div class="flex items-center gap-8">
                            <h1 class="text-xl font-bold text-slate-900">{{ config('app.name', 'CaterPro') }}</h1>
                            <div class="hidden md:flex gap-6">
                                <a href="{{ route('tenant.dashboard') }}" class="text-slate-600 hover:text-slate-900 font-medium transition">Dashboard</a>
                                <a href="{{ route('tenant.profile') }}" class="text-slate-600 hover:text-slate-900 font-medium transition">Profile</a>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-sm text-slate-600">Tenant: <strong>{{ tenant('id') }}</strong></span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="text-sm text-red-600 hover:text-red-700 font-medium transition">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-white shadow-sm border-b border-slate-200">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="py-8">
                <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    @if ($errors->any())
                        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
                            <p class="text-red-800 font-medium">Please fix the following errors:</p>
                            <ul class="list-disc list-inside text-red-700 text-sm mt-2">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                            <p class="text-green-800 font-medium">{{ session('success') }}</p>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>

            <!-- Footer -->
            <footer class="bg-white border-t border-slate-200 mt-12">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    <p class="text-center text-slate-600 text-sm">© {{ date('Y') }} {{ config('app.name', 'CaterPro') }}. All rights reserved.</p>
                </div>
            </footer>
        </div>
        @stack('scripts')
    </body>
</html>
