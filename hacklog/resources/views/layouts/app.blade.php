<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Hacklog')) - {{ config('app.name', 'Hacklog') }}</title>
    <script>
        (function() {
            var THEME_KEY = 'hacklog-theme';
            var SIDEBAR_KEY = 'hacklog-sidebar-collapsed';
            try {
                var saved = localStorage.getItem(THEME_KEY);
                var dark = saved === 'dark' || (saved !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) document.documentElement.classList.add('theme-dark');
                if (localStorage.getItem(SIDEBAR_KEY) === '1') {
                    document.documentElement.classList.add('hl-sidebar-collapsed');
                }
            } catch (_) {}
        })();
    </script>
    <style>
        html.theme-dark, html.theme-dark body { background-color: #09090b; color-scheme: dark; }
    </style>

    <!-- Inter Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    <!-- Trix Editor CSS -->
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/trix@2.0.0/dist/trix.css">

    <!-- Tailwind v4 & Linear Design System -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    <!-- HTMX -->
    <script src="https://unpkg.com/htmx.org@1.9.10"></script>
</head>
<body class="@yield('body_class')">
    <script>
        if (document.documentElement.classList.contains('theme-dark')) {
            document.body.classList.add('theme-dark');
        }
    </script>

    @php
        $configActive = request()->routeIs('tags.*', 'departments.*', 'major-offices.*', 'project-statuses.*', 'project-types.*', 'strategic-themes.*');
        $userInitials = '';
        if (Auth::check()) {
            $parts = preg_split('/\s+/', trim((string) Auth::user()->name));
            $userInitials = strtoupper(substr($parts[0] ?? '', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
        }
    @endphp

    <div class="hl-app-shell">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="hl-sidebar-backdrop" class="hl-sidebar-backdrop" aria-hidden="true"></div>

        {{-- Linear-style Left Sidebar --}}
        <aside id="hl-sidebar" class="hl-sidebar" aria-label="Main navigation">
            {{-- Brand Header --}}
            <div class="hl-sidebar-header">
                <a href="/" class="hl-sidebar-brand">
                    <img src="{{ asset('img/hacky-jonny.png') }}" alt="Hacklog Logo" class="h-6 w-6 rounded object-contain shrink-0">
                    <span class="hl-sidebar-brand-text truncate">{{ config('app.name', 'Hacklog') }}</span>
                </a>
                <button type="button"
                        id="hl-sidebar-collapse"
                        class="hl-sidebar-icon-btn hl-sidebar-collapse-btn hidden lg:inline-flex"
                        title="Collapse sidebar"
                        aria-label="Collapse sidebar"
                        aria-expanded="true">
                    <svg class="hl-sidebar-icon-collapse w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2.75" y="3.5" width="14.5" height="13" rx="2"/>
                        <path d="M7.5 3.5v13"/>
                        <path d="M13.25 7.75 11 10l2.25 2.25"/>
                    </svg>
                    <svg class="hl-sidebar-icon-expand w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2.75" y="3.5" width="14.5" height="13" rx="2"/>
                        <path d="M7.5 3.5v13"/>
                        <path d="M11.25 7.75 13.5 10l-2.25 2.25"/>
                    </svg>
                </button>
                <button type="button"
                        id="hl-sidebar-close"
                        class="hl-sidebar-icon-btn hl-sidebar-close-btn lg:hidden"
                        title="Close navigation"
                        aria-label="Close navigation">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                        <path d="M5 5l10 10M15 5L5 15"/>
                    </svg>
                </button>
            </div>

            {{-- Scrollable Navigation --}}
            <nav class="hl-sidebar-nav">
                {{-- Primary Navigation --}}
                <div class="hl-sidebar-section">
                    <ul class="space-y-0.5">
                        <li>
                            <a href="{{ route('dashboard') }}"
                               class="hl-nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                               title="Dashboard">
                                <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="6" height="6" rx="1.25"/>
                                    <rect x="11" y="3" width="6" height="6" rx="1.25"/>
                                    <rect x="3" y="11" width="6" height="6" rx="1.25"/>
                                    <rect x="11" y="11" width="6" height="6" rx="1.25"/>
                                </svg>
                                <span class="hl-sidebar-label truncate">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('projects.index') }}"
                               class="hl-nav-item {{ request()->routeIs('projects.*') ? 'is-active' : '' }}"
                               title="Projects">
                                <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 5.5A1.5 1.5 0 0 1 4.5 4h3.38a1.5 1.5 0 0 1 1.06.44l1.12 1.12a1.5 1.5 0 0 0 1.06.44H15.5A1.5 1.5 0 0 1 17 7.5v7A1.5 1.5 0 0 1 15.5 16h-11A1.5 1.5 0 0 1 3 14.5v-9Z"/>
                                </svg>
                                <span class="hl-sidebar-label truncate">Projects</span>
                            </a>
                        </li>
                        @if(Auth::check() && !Auth::user()->isClient())
                            <li>
                                <a href="{{ route('tasks.unassigned') }}"
                                   class="hl-nav-item {{ request()->routeIs('tasks.unassigned*') ? 'is-active' : '' }}"
                                   title="Find a Task">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="9" r="5.5"/>
                                        <path d="M13.25 13.25 17 17"/>
                                        <path d="M7 9l1.35 1.35L11.25 7.5"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Find a Task</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('schedule.index') }}"
                               class="hl-nav-item {{ request()->routeIs('schedule.*') ? 'is-active' : '' }}"
                               title="Schedule">
                                <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4.5" width="14" height="12.5" rx="1.75"/>
                                    <path d="M3 8.5h14M6.5 2.75v3M13.5 2.75v3"/>
                                </svg>
                                <span class="hl-sidebar-label truncate">Schedule</span>
                            </a>
                        </li>
                        @if(Auth::check() && Auth::user()->isActive() && !Auth::user()->isClient())
    <li>
        <a href="{{ route('time-forecast.index') }}"
           class="hl-nav-item {{ request()->routeIs('time-forecast.*') ? 'is-active' : '' }}"
           title="My Time Forecast">
            <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="10" cy="10" r="7"/>
                <path d="M10 6v4l3 2"/>
            </svg>
            <span class="hl-sidebar-label truncate">My Time Forecast</span>
        </a>
    </li>
@endif
                        <li>
                            <a href="{{ route('timeline.index') }}"
                               class="hl-nav-item {{ request()->routeIs('timeline.*') ? 'is-active' : '' }}"
                               title="Timeline">
                                <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 5h8M3 10h12M7 15h10"/>
                                    <circle cx="13" cy="5" r="1.5"/>
                                    <circle cx="16.5" cy="10" r="1.5"/>
                                    <circle cx="4.5" cy="15" r="1.5"/>
                                </svg>
                                <span class="hl-sidebar-label truncate">Timeline</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('about') }}"
                               class="hl-nav-item {{ request()->routeIs('about') ? 'is-active' : '' }}"
                               title="About">
                                <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="10" cy="10" r="7.25"/>
                                    <path d="M10 9v4.25M10 6.5h.01"/>
                                </svg>
                                <span class="hl-sidebar-label truncate">About</span>
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Admin Section --}}
                @if(Auth::check() && Auth::user()->isAdmin())
                    <div class="hl-sidebar-section">
                        <div class="hl-sidebar-section-label">Admin</div>
                        <ul class="space-y-0.5">
                            <li>
                                <a href="{{ route('team.dashboard') }}"
                                   class="hl-nav-item {{ request()->routeIs('team.*') ? 'is-active' : '' }}"
                                   title="Team">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="7.5" cy="6.5" r="2.75"/>
                                        <path d="M2.75 16a4.75 4.75 0 0 1 9.5 0"/>
                                        <circle cx="13.75" cy="7.25" r="2"/>
                                        <path d="M13.5 11.75a3.75 3.75 0 0 1 3.75 4.25"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Team</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('users.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('users.*') ? 'is-active' : '' }}"
                                   title="Users">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="10" cy="6.5" r="3"/>
                                        <path d="M4.25 16.25a5.75 5.75 0 0 1 11.5 0"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Users</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('activity-log.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('activity-log.*') ? 'is-active' : '' }}"
                                   title="Activity Log">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 10h3l2-5 3.5 10 2-5H17"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Activity Log</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('reports.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('reports.*') ? 'is-active' : '' }}"
                                   title="Reports">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 16V9M10 16V4M16 16v-5"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Reports</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                {{-- Config Section --}}
                @if(Auth::check() && !Auth::user()->isClient())
                    <div class="hl-sidebar-section">
                        <button type="button"
                                id="hl-config-toggle"
                                class="hl-sidebar-group-btn {{ $configActive ? 'text-indigo-600 dark:text-indigo-400' : '' }}"
                                aria-expanded="{{ $configActive ? 'true' : 'false' }}"
                                aria-controls="hl-config-menu"
                                title="Config">
                            <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="10" cy="10" r="2.5"/>
                                <path d="M10 3.25v1.5M10 15.25v1.5M3.25 10h1.5M15.25 10h1.5M5.23 5.23l1.06 1.06M13.71 13.71l1.06 1.06M14.77 5.23l-1.06 1.06M6.29 13.71l-1.06 1.06"/>
                            </svg>
                            <span class="hl-sidebar-label truncate">Config</span>
                            <svg class="hl-sidebar-chevron" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 4l4 4-4 4"/>
                            </svg>
                        </button>
                        <ul id="hl-config-menu" class="hl-sidebar-config-list space-y-0.5" {{ $configActive ? '' : 'hidden' }}>
                            <li>
                                <a href="{{ route('tags.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('tags.*') ? 'is-active' : '' }}"
                                   title="Tags">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3.5 10.25V4.5a1 1 0 0 1 1-1h5.75l6.25 6.25a1.41 1.41 0 0 1 0 2l-4.75 4.75a1.41 1.41 0 0 1-2 0L3.5 10.25Z"/>
                                        <circle cx="7.25" cy="7.25" r="1"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Tags</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('departments.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('departments.*') ? 'is-active' : '' }}"
                                   title="Departments">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3.5 16.5h13M5 16.5V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v11.5M8 7.5h1M11 7.5h1M8 10.5h1M11 10.5h1M9 16.5v-3h2v3"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Departments</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('major-offices.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('major-offices.*') ? 'is-active' : '' }}"
                                   title="Offices">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M10 17s5.5-4.35 5.5-8.75a5.5 5.5 0 1 0-11 0C4.5 12.65 10 17 10 17Z"/>
                                        <circle cx="10" cy="8.25" r="1.75"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Offices</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('project-statuses.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('project-statuses.*') ? 'is-active' : '' }}"
                                   title="Project Statuses">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="10" cy="10" r="7"/>
                                        <path d="M7.25 10.25 9 12l3.75-4"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Project Statuses</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('project-types.index') }}"
                                   class="hl-nav-item {{ request()->routeIs('project-types.*') ? 'is-active' : '' }}"
                                   title="Project Types">
                                    <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 5.5h12M4 10h12M4 14.5h8"/>
                                    </svg>
                                    <span class="hl-sidebar-label truncate">Project Types</span>
                                </a>
                            </li>
                            @can('admin')
                                <li>
                                    <a href="{{ route('strategic-themes.index') }}"
                                       class="hl-nav-item {{ request()->routeIs('strategic-themes.*') ? 'is-active' : '' }}"
                                       title="Strategic Themes">
                                        <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                                            <circle cx="10" cy="10" r="7.5"/>
                                            <circle cx="10" cy="10" r="4"/>
                                            <circle cx="10" cy="10" r="1"/>
                                        </svg>
                                        <span class="hl-sidebar-label truncate">Strategic Themes</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>
                @endif
            </nav>

            {{-- Sidebar Footer: Theme Toggle + User Profile / Auth --}}
            <div class="hl-sidebar-footer">
                <button id="hl-theme-toggle"
                        type="button"
                        class="hl-sidebar-theme-btn"
                        aria-label="Toggle color theme"
                        title="Toggle color theme">
                    {{-- Moon icon (shown in light mode) --}}
                    <svg class="hl-nav-icon hl-theme-icon-moon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16.25 11.75A6.5 6.5 0 0 1 8.25 3.75a6.5 6.5 0 1 0 8 8Z"/>
                    </svg>
                    {{-- Sun icon (shown in dark mode) --}}
                    <svg class="hl-nav-icon hl-theme-icon-sun" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="10" cy="10" r="3.25"/>
                        <path d="M10 2.75v1.5M10 15.75v1.5M2.75 10h1.5M15.75 10h1.5M4.87 4.87l1.06 1.06M14.07 14.07l1.06 1.06M15.13 4.87l-1.06 1.06M5.93 14.07l-1.06 1.06"/>
                    </svg>
                    <span class="hl-sidebar-label">
                        <span class="hl-theme-label-dark">Dark mode</span>
                        <span class="hl-theme-label-light">Light mode</span>
                    </span>
                </button>

                @auth
                    <a href="{{ route('tokens.index') }}"
                       class="hl-nav-item {{ request()->routeIs('tokens.*') ? 'is-active' : '' }}"
                       title="API Tokens">
                        <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="7.25" cy="10" r="3.5"/>
                            <path d="M10.75 10H17M14.25 10v2.5M16.5 10v1.75"/>
                        </svg>
                        <span class="hl-sidebar-label truncate">API Tokens</span>
                    </a>

                    <div class="hl-sidebar-footer-row px-1.5 py-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="hl-user-avatar" title="{{ Auth::user()->name }}">{{ $userInitials }}</span>
                            <span class="hl-sidebar-user-meta text-[13px] font-medium text-zinc-800 dark:text-zinc-200 truncate">
                                {{ Auth::user()->name }}
                            </span>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    class="hl-sidebar-icon-btn"
                                    title="Logout"
                                    aria-label="Logout">
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 16.5H4.75A1.75 1.75 0 0 1 3 14.75v-9.5A1.75 1.75 0 0 1 4.75 3.5H8"/>
                                    <path d="M13 13.5 16.5 10 13 6.5M16.5 10H7.5"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hl-nav-item" title="Login">
                        <svg class="hl-nav-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 16.5h3.25A1.75 1.75 0 0 0 17 14.75v-9.5A1.75 1.75 0 0 0 15.25 3.5H12"/>
                            <path d="M9 13.5 12.5 10 9 6.5M12.5 10H3.5"/>
                        </svg>
                        <span class="hl-sidebar-label">Login</span>
                    </a>
                @endauth
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div class="hl-main-area">
            {{-- Mobile Top Utility Bar --}}
            <header class="hl-mobile-header">
                <div class="flex items-center gap-2.5">
                    <button type="button"
                            id="hl-sidebar-open"
                            class="hl-sidebar-icon-btn"
                            aria-label="Open navigation">
                        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                            <path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/>
                        </svg>
                    </button>
                    <a href="/" class="hl-sidebar-brand">
                        <img src="{{ asset('img/hacky-jonny.png') }}" alt="Hacklog Logo" class="h-6 w-6 rounded object-contain shrink-0">
                        <span>{{ config('app.name', 'Hacklog') }}</span>
                    </a>
                </div>
            </header>

            @auth
                {{-- Top Global Search Bar --}}
                <div class="hl-topbar" role="search" aria-label="Global search">
                    <div id="hl-global-search" class="hl-global-search" data-search-url="{{ route('search.global') }}">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-zinc-400 dark:text-zinc-500"
                             viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="5.75"/>
                            <path d="M13.5 13.5 17 17"/>
                        </svg>
                        <input type="search"
                               id="hl-global-search-input"
                               class="hl-global-search-input"
                               placeholder="Search projects and people..."
                               autocomplete="off"
                               spellcheck="false"
                               role="combobox"
                               aria-expanded="false"
                               aria-autocomplete="list"
                               aria-controls="hl-global-search-results"
                               aria-label="Global search">
                        <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
                            <button type="button"
                                    id="hl-global-search-clear"
                                    class="hidden items-center justify-center w-5 h-5 rounded text-zinc-400 hover:text-zinc-700 hover:bg-zinc-200/70 dark:text-zinc-500 dark:hover:text-zinc-200 dark:hover:bg-zinc-800 transition-colors"
                                    aria-label="Clear search">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                                    <path d="M4 4l8 8M12 4l-8 8"/>
                                </svg>
                            </button>
                            <kbd id="hl-global-search-kbd" class="hl-global-search-kbd">Ctrl K</kbd>
                        </div>

                        <div id="hl-global-search-dropdown" class="hl-global-search-dropdown hidden">
                            <div id="hl-global-search-results"
                                 role="listbox"
                                 class="max-h-96 overflow-y-auto p-1.5 space-y-2"></div>
                            <div class="flex items-center justify-between gap-2 px-3 py-1.5 border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-950/60 text-[11px] text-zinc-400 dark:text-zinc-500">
                                <span class="flex items-center gap-2">
                                    <span><kbd class="font-sans">↑↓</kbd> navigate</span>
                                    <span><kbd class="font-sans">↵</kbd> open</span>
                                    <span><kbd class="font-sans">Esc</kbd> close</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            @endauth

            <main class="hl-content-wrap">
                {{-- Flash Messages --}}
                @if(session('success'))
                    <div class="hl-flash hl-flash-success" role="alert" data-hl-flash>
                        <svg class="hl-flash-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10" cy="10" r="7.5"/>
                            <path d="M7 10.25 9 12.25 13.25 8"/>
                        </svg>
                        <div class="hl-flash-body">{{ session('success') }}</div>
                        <button type="button" class="hl-flash-dismiss" data-hl-flash-dismiss aria-label="Dismiss">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                                <path d="M4 4l8 8M12 4l-8 8"/>
                            </svg>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="hl-flash hl-flash-error" role="alert" data-hl-flash>
                        <svg class="hl-flash-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10" cy="10" r="7.5"/>
                            <path d="M10 6.5v4.25M10 13.5h.01"/>
                        </svg>
                        <div class="hl-flash-body">{{ session('error') }}</div>
                        <button type="button" class="hl-flash-dismiss" data-hl-flash-dismiss aria-label="Dismiss">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                                <path d="M4 4l8 8M12 4l-8 8"/>
                            </svg>
                        </button>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="hl-flash hl-flash-warning" role="alert" data-hl-flash>
                        <svg class="hl-flash-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 3.25 17.25 16H2.75L10 3.25Z"/>
                            <path d="M10 8v3.25M10 13.75h.01"/>
                        </svg>
                        <div class="hl-flash-body">{{ session('warning') }}</div>
                        <button type="button" class="hl-flash-dismiss" data-hl-flash-dismiss aria-label="Dismiss">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                                <path d="M4 4l8 8M12 4l-8 8"/>
                            </svg>
                        </button>
                    </div>
                @endif

                @if(session('info'))
                    <div class="hl-flash hl-flash-info" role="alert" data-hl-flash>
                        <svg class="hl-flash-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10" cy="10" r="7.5"/>
                            <path d="M10 9.25v4M10 6.75h.01"/>
                        </svg>
                        <div class="hl-flash-body">{{ session('info') }}</div>
                        <button type="button" class="hl-flash-dismiss" data-hl-flash-dismiss aria-label="Dismiss">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                                <path d="M4 4l8 8M12 4l-8 8"/>
                            </svg>
                        </button>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="hl-flash hl-flash-error" role="alert" data-hl-flash>
                        <svg class="hl-flash-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10" cy="10" r="7.5"/>
                            <path d="M10 6.5v4.25M10 13.5h.01"/>
                        </svg>
                        <div class="hl-flash-body">
                            <div class="font-medium mb-1">Please fix the following errors:</div>
                            <ul class="list-disc pl-4 m-0 space-y-0.5 text-[13px]">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="hl-flash-dismiss" data-hl-flash-dismiss aria-label="Dismiss">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
                                <path d="M4 4l8 8M12 4l-8 8"/>
                            </svg>
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Floating Action Button --}}
    @auth
        @unless(request()->routeIs('reports.*'))
        <button type="button"
                id="fabButton"
                class="hl-fab"
                title="Add Task"
                aria-label="Add Task">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 20 20">
                <path d="M10 4v12M4 10h12"/>
            </svg>
        </button>
        @endunless
    @endauth

    {{-- Project Selection Modal --}}
    <div class="modal fade" id="projectSelectionModal" tabindex="-1" aria-labelledby="projectSelectionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="projectSelectionModalLabel">Select Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <input type="text" class="form-control" id="projectSearch" placeholder="Search projects...">
                    </div>
                    <div class="mb-3">
                        <select class="form-select" id="projectSort">
                            <option value="recent_activity">Recent Activity</option>
                            <option value="alphabetical">Alphabetical</option>
                        </select>
                    </div>
                    <div id="projectList" style="max-height: 400px; overflow-y: auto;">
                        {{-- Projects will be loaded here --}}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Task Creation Modal --}}
    <div class="modal fade" id="taskCreationModal" tabindex="-1" aria-labelledby="taskCreationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column; overflow: hidden;">
                <div class="modal-header" style="flex-shrink: 0;">
                    <h5 class="modal-title" id="taskCreationModalLabel">Create Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body !p-0 flex-1 min-h-0 flex flex-col overflow-hidden" id="taskCreationModalContent">
                    <div class="text-center py-4" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Phase Creation Modal --}}
    <div class="modal fade" id="phaseCreateModal" tabindex="-1" aria-labelledby="phaseCreateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="phaseCreateModalLabel">Add Phase</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="phaseCreateModalContent"></div>
            </div>
        </div>
    </div>

    <!-- Trix Editor JS -->
    <script type="text/javascript" src="https://unpkg.com/trix@2.0.0/dist/trix.umd.min.js"></script>

    <!-- Tag Picker Enhancement -->
    <script src="{{ asset('js/tag-picker.js') }}"></script>

    @stack('scripts')

    <script>
        // Add CSRF token to all HTMX requests globally
        document.body.addEventListener('htmx:configRequest', function(evt) {
            const token = document.querySelector('meta[name="csrf-token"]');
            if (token) {
                evt.detail.headers['X-CSRF-TOKEN'] = token.getAttribute('content');
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // =========================
            // Theme toggle (light/dark)
            // =========================
            const body = document.body;
            const THEME_KEY = 'hacklog-theme';
            const themeToggle = document.getElementById('hl-theme-toggle');

            function applyTheme(theme) {
                const dark = theme === 'dark';
                document.documentElement.classList.toggle('theme-dark', dark);
                body.classList.toggle('theme-dark', dark);
            }

            // Re-apply initial theme in case DOM was not ready when the IIFE above ran
            (() => {
                try {
                    const saved = localStorage.getItem(THEME_KEY);
                    if (saved === 'dark' || saved === 'light') {
                        applyTheme(saved);
                    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                        applyTheme('dark');
                    }
                } catch (_) {
                    // If localStorage is unavailable, silently ignore
                }
            })();

            if (themeToggle) {
                themeToggle.addEventListener('click', () => {
                    const isDark = !body.classList.contains('theme-dark');
                    applyTheme(isDark ? 'dark' : 'light');
                    try {
                        localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
                    } catch (_) {
                        // Ignore persistence errors
                    }
                    window.dispatchEvent(new CustomEvent('hacklog-theme-change', { detail: { theme: isDark ? 'dark' : 'light' } }));
                });
            }

            // =========================
            // Sidebar drawer, collapse & config group
            // =========================
            const sidebar = document.getElementById('hl-sidebar');
            const sidebarBackdrop = document.getElementById('hl-sidebar-backdrop');
            const sidebarOpenBtn = document.getElementById('hl-sidebar-open');
            const sidebarCloseBtn = document.getElementById('hl-sidebar-close');
            const sidebarCollapseBtn = document.getElementById('hl-sidebar-collapse');
            const configToggleBtn = document.getElementById('hl-config-toggle');
            const configMenu = document.getElementById('hl-config-menu');
            const SIDEBAR_KEY = 'hacklog-sidebar-collapsed';

            function setMobileDrawer(open) {
                if (!sidebar || !sidebarBackdrop) return;
                sidebar.classList.toggle('is-mobile-open', open);
                sidebarBackdrop.classList.toggle('is-open', open);
                document.body.style.overflow = open ? 'hidden' : '';
            }

            if (sidebarOpenBtn) {
                sidebarOpenBtn.addEventListener('click', () => setMobileDrawer(true));
            }
            if (sidebarCloseBtn) {
                sidebarCloseBtn.addEventListener('click', () => setMobileDrawer(false));
            }
            if (sidebarBackdrop) {
                sidebarBackdrop.addEventListener('click', () => setMobileDrawer(false));
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-mobile-open')) {
                    setMobileDrawer(false);
                }
            });

            function syncSidebarCollapseState() {
                if (!sidebarCollapseBtn) return;
                const collapsed = document.documentElement.classList.contains('hl-sidebar-collapsed');
                const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
                sidebarCollapseBtn.setAttribute('title', label);
                sidebarCollapseBtn.setAttribute('aria-label', label);
                sidebarCollapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            }

            if (sidebarCollapseBtn) {
                syncSidebarCollapseState();
                sidebarCollapseBtn.addEventListener('click', () => {
                    const collapsed = document.documentElement.classList.toggle('hl-sidebar-collapsed');
                    try {
                        localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
                    } catch (_) {}
                    syncSidebarCollapseState();
                });
            }

            if (configToggleBtn && configMenu) {
                configToggleBtn.addEventListener('click', () => {
                    const expanded = configToggleBtn.getAttribute('aria-expanded') === 'true';
                    configToggleBtn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                    configMenu.hidden = expanded;
                });
            }

            // Flash dismiss buttons
            document.querySelectorAll('[data-hl-flash-dismiss]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const flash = this.closest('[data-hl-flash]');
                    if (flash) flash.remove();
                });
            });

            // =========================
            // Global Search (Ctrl+K / Cmd+K)
            // =========================
            const globalSearchWrap = document.getElementById('hl-global-search');
            const globalSearchInput = document.getElementById('hl-global-search-input');
            const globalSearchDropdown = document.getElementById('hl-global-search-dropdown');
            const globalSearchResults = document.getElementById('hl-global-search-results');
            const globalSearchClear = document.getElementById('hl-global-search-clear');
            const globalSearchKbd = document.getElementById('hl-global-search-kbd');

            if (globalSearchWrap && globalSearchInput && globalSearchDropdown && globalSearchResults) {
                const searchUrl = globalSearchWrap.dataset.searchUrl || '/search';
                const isMac = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent || '');
                if (globalSearchKbd && isMac) {
                    globalSearchKbd.textContent = '⌘K';
                }

                let searchTimer = null;
                let searchAbort = null;
                let activeIndex = -1;

                function escapeHtml(value) {
                    return String(value ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                function getInitials(name) {
                    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                    if (parts.length === 0) return '?';
                    return (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase();
                }

                function getResultItems() {
                    return Array.from(globalSearchResults.querySelectorAll('[data-search-item]'));
                }

                function setActiveIndex(nextIndex) {
                    const items = getResultItems();
                    items.forEach((el, idx) => {
                        const isActive = idx === nextIndex;
                        el.classList.toggle('is-active', isActive);
                        el.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    });
                    activeIndex = nextIndex;
                    if (nextIndex >= 0 && items[nextIndex]) {
                        items[nextIndex].scrollIntoView({ block: 'nearest' });
                    }
                }

                function openSearchDropdown() {
                    globalSearchDropdown.classList.remove('hidden');
                    globalSearchInput.setAttribute('aria-expanded', 'true');
                }

                function closeSearchDropdown() {
                    globalSearchDropdown.classList.add('hidden');
                    globalSearchInput.setAttribute('aria-expanded', 'false');
                    activeIndex = -1;
                }

                function syncClearButton() {
                    if (!globalSearchClear) return;
                    const hasValue = globalSearchInput.value.trim().length > 0;
                    globalSearchClear.classList.toggle('hidden', !hasValue);
                    globalSearchClear.classList.toggle('inline-flex', hasValue);
                }

                function renderSearchResults(data) {
                    const projects = Array.isArray(data?.projects) ? data.projects : [];
                    const users = Array.isArray(data?.users) ? data.users : [];
                    activeIndex = -1;

                    if (projects.length === 0 && users.length === 0) {
                        globalSearchResults.innerHTML = `
                            <div class="px-3 py-6 text-center text-[13px] text-zinc-500 dark:text-zinc-400">
                                No matching projects or users
                            </div>
                        `;
                        openSearchDropdown();
                        return;
                    }

                    let html = '';

                    if (projects.length > 0) {
                        html += `
                            <div>
                                <div class="px-2.5 pt-1 pb-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                                    Projects
                                </div>
                                <div class="space-y-0.5">
                                    ${projects.map(project => `
                                        <a href="${escapeHtml(project.url)}"
                                           data-search-item
                                           role="option"
                                           aria-selected="false"
                                           class="hl-global-search-item">
                                            <span class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: ${escapeHtml(project.status_color || '#6c757d')};"></span>
                                                <span class="text-[13px] font-medium truncate">${escapeHtml(project.name)}</span>
                                            </span>
                                            <span class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400 shrink-0">${escapeHtml(project.status)}</span>
                                        </a>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }

                    if (users.length > 0) {
                        html += `
                            <div>
                                <div class="px-2.5 pt-1 pb-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                                    Users
                                </div>
                                <div class="space-y-0.5">
                                    ${users.map(user => `
                                        <a href="${escapeHtml(user.url)}"
                                           data-search-item
                                           role="option"
                                           aria-selected="false"
                                           class="hl-global-search-item">
                                            <span class="flex items-center gap-2.5 min-w-0">
                                                <span class="hl-user-avatar !w-6 !h-6 !text-[11px]">${escapeHtml(getInitials(user.name))}</span>
                                                <span class="min-w-0">
                                                    <span class="block text-[13px] font-medium truncate">${escapeHtml(user.name)}</span>
                                                    <span class="block text-[11px] text-zinc-500 dark:text-zinc-400 truncate">${escapeHtml(user.email)}</span>
                                                </span>
                                            </span>
                                            <span class="text-[11px] font-medium capitalize text-zinc-500 dark:text-zinc-400 shrink-0">${escapeHtml(user.role)}</span>
                                        </a>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }

                    globalSearchResults.innerHTML = html;
                    openSearchDropdown();

                    getResultItems().forEach((item, idx) => {
                        item.addEventListener('mouseenter', () => setActiveIndex(idx));
                    });
                }

                function executeSearch(query) {
                    const trimmed = query.trim();
                    if (!trimmed) {
                        if (searchAbort) searchAbort.abort();
                        closeSearchDropdown();
                        globalSearchResults.innerHTML = '';
                        return;
                    }

                    if (searchAbort) searchAbort.abort();
                    searchAbort = new AbortController();

                    fetch(`${searchUrl}?q=${encodeURIComponent(trimmed)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: searchAbort.signal,
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('Search request failed');
                        return res.json();
                    })
                    .then(data => {
                        if (globalSearchInput.value.trim() === trimmed) {
                            renderSearchResults(data);
                        }
                    })
                    .catch(err => {
                        if (err && err.name === 'AbortError') return;
                        globalSearchResults.innerHTML = `
                            <div class="px-3 py-4 text-center text-[13px] text-red-600 dark:text-red-400">
                                Unable to complete search right now.
                            </div>
                        `;
                        openSearchDropdown();
                    });
                }

                globalSearchInput.addEventListener('input', () => {
                    syncClearButton();
                    const q = globalSearchInput.value;
                    if (searchTimer) clearTimeout(searchTimer);
                    if (!q.trim()) {
                        executeSearch('');
                        return;
                    }
                    searchTimer = setTimeout(() => executeSearch(q), 150);
                });

                globalSearchInput.addEventListener('focus', () => {
                    if (globalSearchInput.value.trim().length > 0 && globalSearchResults.innerHTML.trim().length > 0) {
                        openSearchDropdown();
                    }
                });

                globalSearchInput.addEventListener('keydown', (e) => {
                    const items = getResultItems();

                    if (e.key === 'Escape') {
                        e.preventDefault();
                        closeSearchDropdown();
                        globalSearchInput.blur();
                        return;
                    }

                    if (e.key === 'ArrowDown') {
                        if (items.length === 0) return;
                        e.preventDefault();
                        openSearchDropdown();
                        const next = activeIndex + 1 >= items.length ? 0 : activeIndex + 1;
                        setActiveIndex(next);
                        return;
                    }

                    if (e.key === 'ArrowUp') {
                        if (items.length === 0) return;
                        e.preventDefault();
                        openSearchDropdown();
                        const prev = activeIndex <= 0 ? items.length - 1 : activeIndex - 1;
                        setActiveIndex(prev);
                        return;
                    }

                    if (e.key === 'Enter') {
                        if (globalSearchDropdown.classList.contains('hidden') || items.length === 0) return;
                        e.preventDefault();
                        const target = activeIndex >= 0 && items[activeIndex] ? items[activeIndex] : items[0];
                        if (target && target.href) {
                            window.location.href = target.href;
                        }
                    }
                });

                if (globalSearchClear) {
                    globalSearchClear.addEventListener('click', () => {
                        globalSearchInput.value = '';
                        syncClearButton();
                        executeSearch('');
                        globalSearchInput.focus();
                    });
                }

                document.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                        e.preventDefault();
                        globalSearchInput.focus();
                        globalSearchInput.select();
                        if (globalSearchInput.value.trim().length > 0) {
                            executeSearch(globalSearchInput.value);
                        }
                    }
                });

                document.addEventListener('click', (e) => {
                    if (!globalSearchWrap.contains(e.target)) {
                        closeSearchDropdown();
                    }
                });
            }

            // =========================
            // Global FAB & Task Creation Modals
            // =========================
            const projectSelectionModal = document.getElementById('projectSelectionModal');
            const taskCreationModal = document.getElementById('taskCreationModal');
            const projectSearch = document.getElementById('projectSearch');
            const projectSort = document.getElementById('projectSort');
            const projectList = document.getElementById('projectList');
            const fabButton = document.getElementById('fabButton');

            // Detect current project ID from URL
            function getCurrentProjectId() {
                const match = window.location.pathname.match(/\/projects\/(\d+)/);
                return match ? match[1] : null;
            }

            // Handle FAB button click - smart behavior based on context
            if (fabButton) {
                fabButton.addEventListener('click', function() {
                    const currentProjectId = getCurrentProjectId();

                    if (currentProjectId) {
                        // We're on a project page - directly open task creation for this project
                        selectProject(currentProjectId, true);
                    } else {
                        // Not on a project page - show project selection modal
                        const modal = new bootstrap.Modal(projectSelectionModal);
                        modal.show();
                    }
                });
            }

            // Load projects when modal opens
            if (projectSelectionModal) {
                projectSelectionModal.addEventListener('show.bs.modal', function() {
                    loadProjects();
                });

                // Focus search field when modal is fully shown
                projectSelectionModal.addEventListener('shown.bs.modal', function() {
                    if (projectSearch) projectSearch.focus();
                });
            }

            // Handle search and sort changes
            if (projectSearch) projectSearch.addEventListener('input', loadProjects);
            if (projectSort) projectSort.addEventListener('change', loadProjects);

            function loadProjects() {
                const search = projectSearch.value;
                const sort = projectSort.value;

                fetch(`/projects?search=${encodeURIComponent(search)}&sort=${sort}&scope=all&status=active&limit=50`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'
                    }
                })
                .then(response => response.text())
                .then(html => {
                    // Parse the HTML and extract project items
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const projectsContainer = doc.querySelector('#projects-list');

                    if (projectsContainer) {
                        // Extract all project links from list-group-item elements
                        const listItems = projectsContainer.querySelectorAll('.list-group-item');
                        const projectItems = Array.from(listItems).map(item => {
                            const link = item.querySelector('a[href*="/projects/"]');
                            if (!link) return null;

                            const title = link.textContent.trim();
                            const href = link.href;
                            const projectId = href.match(/\/projects\/(\d+)/)?.[1];

                            if (!projectId) return null;

                            return `
                                <div class="list-group-item list-group-item-action project-item"
                                     data-project-id="${projectId}"
                                     style="cursor: pointer;">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">${title}</h6>
                                    </div>
                                </div>
                            `;
                        }).filter(item => item !== null).join('');

                        if (projectItems) {
                            projectList.innerHTML = `<div class="list-group">${projectItems}</div>`;

                            // Add click handlers
                            document.querySelectorAll('.project-item').forEach(item => {
                                item.addEventListener('click', function() {
                                    const projectId = this.dataset.projectId;
                                    selectProject(projectId);
                                });
                            });
                        } else {
                            projectList.innerHTML = '<p class="text-muted">No projects found.</p>';
                        }
                    } else {
                        projectList.innerHTML = '<p class="text-muted">No projects found.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading projects:', error);
                    projectList.innerHTML = '<p class="text-danger">Error loading projects.</p>';
                });
            }

            function selectProject(projectId, showBackButton = false) {
                console.log('selectProject called with projectId:', projectId);

                // Hide project selection modal if it's open
                const projectModalInstance = bootstrap.Modal.getInstance(projectSelectionModal);
                if (projectModalInstance) {
                    projectModalInstance.hide();
                }

                // Show task creation modal
                const taskModal = new bootstrap.Modal(taskCreationModal);
                taskModal.show();

                // Load task creation form using HTMX (same as board modal)
                const taskContent = document.getElementById('taskCreationModalContent');
                taskContent.innerHTML = `
                    <div class="text-center py-4" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                `;

                const url = `/projects/${projectId}/board/task-form?global_modal=1`;
                console.log('Loading task form from:', url);

                // Use HTMX to load and execute scripts properly
                htmx.ajax('GET', url, {
                    target: '#taskCreationModalContent',
                    swap: 'innerHTML'
                }).catch(error => {
                    console.error('Error loading task form:', error);
                    taskContent.innerHTML = '<div class="alert alert-danger m-3">Error loading task form. Please try again.</div>';
                });

                // Add "Select a Different Project" button if requested
                if (showBackButton) {
                    setTimeout(() => addBackToProjectSelectionButton(), 100);
                }
            }

            // Add back button to modal header
            function addBackToProjectSelectionButton() {
                const modalHeader = taskCreationModal.querySelector('.modal-header');

                // Remove existing back button if any
                const existingBackBtn = modalHeader.querySelector('.back-to-project-selection');
                if (existingBackBtn) {
                    existingBackBtn.remove();
                }

                // Create back button
                const backButton = document.createElement('button');
                backButton.type = 'button';
                backButton.className = 'hl-btn hl-btn-secondary hl-btn-sm mr-2 back-to-project-selection';
                backButton.textContent = '← Select a Different Project';
                backButton.addEventListener('click', function() {
                    // Hide task creation modal
                    bootstrap.Modal.getInstance(taskCreationModal).hide();

                    // Show project selection modal
                    setTimeout(() => {
                        const projectModal = new bootstrap.Modal(projectSelectionModal);
                        projectModal.show();
                    }, 300); // Small delay to ensure smooth transition
                });

                // Insert before the title
                const title = modalHeader.querySelector('.modal-title');
                modalHeader.insertBefore(backButton, title);
            }

            // Global function for HTMX events
            window.closeModal = function(evt) {
                const xhr = evt.detail.xhr;
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            // Success - close modal and show success message
                            bootstrap.Modal.getInstance(taskCreationModal).hide();

                            // Show success message at top right of page
                            const alert = document.createElement('div');
                            alert.className = 'hl-flash hl-flash-success fixed top-5 right-5 z-[1060] min-w-[300px] shadow-lg';
                            alert.innerHTML = `
                                <div class="hl-flash-body">${response.message}</div>
                                <button type="button" class="hl-flash-dismiss" aria-label="Dismiss">&times;</button>
                            `;
                            alert.querySelector('.hl-flash-dismiss').addEventListener('click', () => alert.remove());
                            document.body.appendChild(alert);

                            // Auto-remove after 5 seconds
                            setTimeout(() => {
                                if (alert.parentNode) {
                                    alert.remove();
                                }
                            }, 5000);
                        }
                    } catch (e) {
                        // Not JSON, treat as HTML (for board modal)
                        bootstrap.Modal.getInstance(taskCreationModal).hide();
                    }
                }
            };
        });
    </script>
</body>
</html>
