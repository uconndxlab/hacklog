{{--
    Project Navigation Tabs
    Pure navigation - no action buttons
    @param \App\Models\Project $project
    @param string $currentView
--}}
<div class="overflow-x-auto overflow-y-hidden border-b border-zinc-200 dark:border-zinc-800 mb-6">
    <nav class="flex items-center gap-1 whitespace-nowrap" aria-label="Project navigation">
        @php
            $tabBase = 'inline-flex items-center px-3 py-2 text-[13px] border-b-2 transition-colors no-underline';
            $tabActive = 'border-indigo-600 dark:border-indigo-400 text-indigo-600 dark:text-indigo-400 font-semibold';
            $tabInactive = 'border-transparent text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-700 font-medium';
        @endphp
        <a class="{{ $tabBase }} {{ $currentView === 'home' ? $tabActive : $tabInactive }}"
           href="{{ route('projects.show', $project) }}">
            Home
        </a>
        <a class="{{ $tabBase }} {{ $currentView === 'board' ? $tabActive : $tabInactive }}"
           href="{{ route('projects.board', $project) }}">
            Board
        </a>
        <a class="{{ $tabBase }} {{ $currentView === 'schedule' ? $tabActive : $tabInactive }}"
           href="{{ route('projects.schedule', $project) }}">
            Schedule
        </a>
        <a class="{{ $tabBase }} {{ $currentView === 'timeline' ? $tabActive : $tabInactive }}"
           href="{{ route('projects.timeline', $project) }}">
            Timeline
        </a>
        <a class="{{ $tabBase }} {{ $currentView === 'resources' ? $tabActive : $tabInactive }}"
           href="{{ route('projects.resources.index', $project) }}">
            Resources
        </a>
        @if(!Auth::user()->isClient())
            <a class="{{ $tabBase }} {{ $currentView === 'sharing' ? $tabActive : $tabInactive }}"
               href="{{ route('projects.sharing', $project) }}">
                Team &amp; Sharing
            </a>
            <a class="{{ $tabBase }} {{ $currentView === 'intake' ? $tabActive : $tabInactive }}"
               href="{{ route('projects.intake.index', $project) }}">
                AI Intake
            </a>
            <a class="{{ $tabBase }} {{ $currentView === 'settings' ? $tabActive : $tabInactive }}"
               href="{{ route('projects.edit', $project) }}">
                Settings
            </a>
        @endif
    </nav>
</div>
