@extends('layouts.app')

@section('title', config('hacklog_auth.driver') === 'entra' ? 'NetID Login' : 'Login')

@section('content')
    <div class="max-w-md mx-auto py-8 sm:py-12">
        {{-- Brand Header --}}
        <div class="text-center mb-6">
            <img src="{{ asset('img/hacky-jonny.png') }}" alt="{{ config('app.name', 'Hacklog') }}" class="h-10 w-10 rounded-lg object-contain mx-auto mb-3">
            @if(config('hacklog_auth.driver') === 'entra')
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">NetID Login</h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Sign in with your University NetID</p>
            @else
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Sign in to {{ config('app.name', 'Hacklog') }}</h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Enter your email and password to continue</p>
            @endif
        </div>

        @if(config('hacklog_auth.driver') === 'entra')
            {{-- Entra Login --}}
            @if(session('message'))
                <div class="hl-flash hl-flash-info" role="alert">
                    <div class="hl-flash-body">{{ session('message') }}</div>
                </div>
            @endif

            <div class="hl-card">
                <div class="hl-card-body p-6 space-y-5">
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2.5">How to Log In</h2>
                        <ol class="list-decimal pl-4 m-0 space-y-1.5 text-[13px] text-zinc-600 dark:text-zinc-300 leading-relaxed">
                            <li>Click the "Log in with NetID" button below</li>
                            <li>You will be redirected to the University login page</li>
                            <li>Enter your NetID and password</li>
                            <li>You will be returned to Hacklog automatically</li>
                        </ol>
                    </div>

                    @if(!config('hacklog_auth.auto_create_users'))
                        <div class="hl-flash hl-flash-info !mb-0 text-[13px]">
                            <div class="hl-flash-body">
                                <strong>Note:</strong> Only authorized users with existing accounts can access Hacklog.
                                If you need access, please contact an administrator.
                            </div>
                        </div>
                    @endif

                    <a href="{{ route('entra.redirect') }}" class="hl-btn hl-btn-primary w-full !py-2.5 text-sm">
                        Log in with NetID
                    </a>
                </div>
            </div>

            <div class="hl-card mt-4">
                <div class="hl-card-body px-5 py-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-1">Need Help?</h3>
                    <p class="text-[13px] text-zinc-600 dark:text-zinc-400 m-0 leading-relaxed">
                        If you're having trouble logging in or need access to Hacklog,
                        please contact the system administrator.
                    </p>
                </div>
            </div>
        @else
            {{-- Local Login --}}
            @if(session('status'))
                <div class="hl-flash hl-flash-success" role="alert">
                    <div class="hl-flash-body">{{ session('status') }}</div>
                </div>
            @endif

            <div class="hl-card">
                <div class="hl-card-body p-6">
                    <form method="POST" action="{{ route('login') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="hl-label">Email Address</label>
                            <input type="email"
                                   class="hl-input @error('email') !border-red-500 @enderror"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus>
                            @error('email')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="hl-label !mb-0">Password</label>
                                <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">
                                    Forgot password?
                                </a>
                            </div>
                            <input type="password"
                                   class="hl-input @error('password') !border-red-500 @enderror"
                                   id="password"
                                   name="password"
                                   required>
                            @error('password')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 dark:bg-zinc-900" id="remember" name="remember">
                                <span class="text-sm text-zinc-700 dark:text-zinc-300">Remember me</span>
                            </label>
                        </div>

                        <button type="submit" class="hl-btn hl-btn-primary w-full !py-2.5 text-sm">
                            Login
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
