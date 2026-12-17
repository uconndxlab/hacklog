@extends('layouts.app')

@section('title', 'Forgot Password')

@section('content')
    <div class="max-w-md mx-auto py-8 sm:py-12">
        <div class="text-center mb-6">
            <img src="{{ asset('img/hacky-jonny.png') }}" alt="{{ config('app.name', 'Hacklog') }}" class="h-10 w-10 rounded-lg object-contain mx-auto mb-3">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Forgot Password</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Enter your email to receive a password reset link</p>
        </div>

        @if(session('status'))
            <div class="hl-flash hl-flash-success" role="alert">
                <div class="hl-flash-body">{{ session('status') }}</div>
            </div>
        @endif

        <div class="hl-card">
            <div class="hl-card-body p-6">
                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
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

                    <button type="submit" class="hl-btn hl-btn-primary w-full !py-2.5 text-sm">
                        Send Reset Link
                    </button>

                    <div class="text-center pt-1">
                        <a href="{{ route('login') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">
                            Back to Login
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
