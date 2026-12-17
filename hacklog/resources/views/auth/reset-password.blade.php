@extends('layouts.app')

@section('title', 'Reset Password')

@section('content')
    <div class="max-w-md mx-auto py-8 sm:py-12">
        <div class="text-center mb-6">
            <img src="{{ asset('img/hacky-jonny.png') }}" alt="{{ config('app.name', 'Hacklog') }}" class="h-10 w-10 rounded-lg object-contain mx-auto mb-3">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Reset Password</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Enter your new password</p>
        </div>

        <div class="hl-card">
            <div class="hl-card-body p-6">
                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf

                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="email" value="{{ $email }}">

                    <div>
                        <label for="email" class="hl-label">Email Address</label>
                        <input type="email"
                               class="hl-input bg-zinc-50 dark:bg-zinc-900/60"
                               id="email"
                               value="{{ $email }}"
                               disabled>
                    </div>

                    <div>
                        <label for="password" class="hl-label">New Password</label>
                        <input type="password"
                               class="hl-input @error('password') !border-red-500 @enderror"
                               id="password"
                               name="password"
                               required
                               autofocus>
                        @error('password')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Minimum 8 characters</p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="hl-label">Confirm Password</label>
                        <input type="password"
                               class="hl-input"
                               id="password_confirmation"
                               name="password_confirmation"
                               required>
                    </div>

                    <button type="submit" class="hl-btn hl-btn-primary w-full !py-2.5 text-sm">
                        Reset Password
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
