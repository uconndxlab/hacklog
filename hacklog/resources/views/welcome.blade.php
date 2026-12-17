<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Hacklog') }}</title>
    <script>
        (function() {
            try {
                var saved = localStorage.getItem('hacklog-theme');
                var dark = saved === 'dark' || (saved !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) document.documentElement.classList.add('theme-dark');
            } catch (_) {}
        })();
    </script>
    <style>
        html.theme-dark, html.theme-dark body { background-color: #09090b; color-scheme: dark; }
    </style>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased flex flex-col">
    <header class="w-full border-b border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
        <div class="max-w-5xl mx-auto px-6 h-14 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100 no-underline">
                <img src="{{ asset('img/hacky-jonny.png') }}" alt="Hacklog Logo" class="h-6 w-6 rounded object-contain">
                <span>{{ config('app.name', 'Hacklog') }}</span>
            </a>
            @if (Route::has('login'))
                <nav class="flex items-center gap-2">
                    @if (Route::has('about'))
                        <a href="{{ route('about') }}" class="hl-btn hl-btn-ghost hl-btn-sm">About</a>
                    @endif
                    @auth
                        <a href="{{ url('/dashboard') }}" class="hl-btn hl-btn-primary hl-btn-sm">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="hl-btn hl-btn-primary hl-btn-sm">Log in</a>
                    @endauth
                </nav>
            @endif
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-6 py-16">
        <div class="max-w-2xl w-full text-center">
            <span class="hl-badge hl-badge-indigo mb-4">Operational Clarity for Small Teams</span>
            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">
                {{ config('app.name', 'Hacklog') }}
            </h1>
            <p class="text-base text-zinc-600 dark:text-zinc-400 max-w-lg mx-auto mb-8 leading-relaxed">
                Projects, phases, tasks, priorities, and weights — lightweight visibility into what matters most without enterprise ceremony.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                @auth
                    <a href="{{ url('/dashboard') }}" class="hl-btn hl-btn-primary !px-5 !py-2.5">Go to Dashboard</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="hl-btn hl-btn-primary !px-5 !py-2.5">Sign in</a>
                    @endif
                @endauth
                @if (Route::has('about'))
                    <a href="{{ route('about') }}" class="hl-btn hl-btn-secondary !px-5 !py-2.5">Read the Philosophy</a>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
