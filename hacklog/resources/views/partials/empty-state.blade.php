{{--
    Reusable empty state component

    Props:
    - $message: Main message to display
    - $actionUrl: URL for the action link
    - $actionText: Text for the action link
--}}
<div class="rounded-lg border border-dashed border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 px-5 py-6 text-center">
    <p class="text-sm text-zinc-600 dark:text-zinc-400 m-0">
        {{ $message }}
        @if(isset($actionUrl) && isset($actionText))
            <a href="{{ $actionUrl }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline ml-1">{{ $actionText }}</a>
        @endif
    </p>
</div>
