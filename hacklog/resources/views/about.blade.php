@extends('layouts.app')

@section('title', 'About Hacklog')

@push('styles')
<style>
    .hl-toc-link.active {
        color: #4f46e5;
        border-left-color: #4f46e5;
        font-weight: 600;
    }
    html.theme-dark .hl-toc-link.active {
        color: #818cf8;
        border-left-color: #818cf8;
    }
    details[open] .hl-accordion-chevron {
        transform: rotate(180deg);
    }
</style>
@endpush

@section('content')
    {{-- Hero --}}
    <div class="rounded-lg bg-zinc-900 dark:bg-zinc-900/90 border border-zinc-800 px-6 py-8 sm:px-10 sm:py-10 mb-8">
        <div class="text-[11px] font-semibold uppercase tracking-widest text-indigo-400 mb-2">Documentation &amp; Philosophy</div>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white mb-2">Hacklog</h1>
        <p class="text-sm sm:text-base text-zinc-400 max-w-xl m-0 leading-relaxed">
            A lightweight project management tool built for small teams that want operational clarity without enterprise overhead.
        </p>
    </div>

    {{-- Content + Sticky Sidebar TOC --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Sticky Sidebar TOC --}}
        <aside class="hidden lg:block lg:col-span-3 sticky top-6">
            <nav id="hl-toc" aria-label="On this page">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500 mb-3 px-3">On this page</div>
                <div class="flex flex-col border-l border-zinc-200 dark:border-zinc-800">
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#what-is-hacklog">What is Hacklog?</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#core-concepts">Core Concepts</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#priority-vs-weight">Priority vs Weight</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#how-work-flows">How Work Flows</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#workload-visibility">Workload Visibility</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#dashboards">Dashboards &amp; Planning</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#design-philosophy">Design Philosophy</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#usage-patterns">Usage Patterns</a>
                    <a class="hl-toc-link -ml-px border-l-2 border-transparent px-3 py-1.5 text-[13px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:border-zinc-300 dark:hover:border-zinc-600 no-underline transition-colors" href="#future">Future Direction</a>
                </div>
            </nav>
        </aside>

        {{-- Main Content --}}
        <div class="lg:col-span-9 min-w-0 divide-y divide-zinc-200 dark:divide-zinc-800">
            {{-- 1. WHAT IS HACKLOG? --}}
            <section id="what-is-hacklog" class="scroll-mt-6 pb-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">01</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">What is Hacklog?</h2>

                <p class="text-base text-zinc-800 dark:text-zinc-200 leading-relaxed mb-3">
                    Hacklog is a project management tool designed for teams that want operational
                    clarity without the bureaucracy of enterprise PM platforms.
                </p>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-4">
                    It's built around a simple belief: <strong class="text-zinc-900 dark:text-zinc-100">small teams need visibility, not process.</strong>
                    The goal is to make it easy to see what's happening, what matters most, and where
                    the work is piling up — without creating new work just to describe the work.
                </p>

                <div class="rounded-r-md border-l-2 border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/30 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed mb-4">
                    Hacklog is not Jira. It doesn't have sprints, epics, story points ceremonies,
                    burndown ceremonies, or 14-field ticket templates. It has projects, phases,
                    tasks, priorities, and weights — and that's intentionally enough.
                </div>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                    The name is a nod to the engineering culture it was built for: fast-moving,
                    practical, slightly scrappy, and focused on shipping things that matter.
                </p>
            </section>

            {{-- 2. CORE CONCEPTS --}}
            <section id="core-concepts" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">02</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Core Concepts</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    Hacklog is organized around a small, deliberate hierarchy. Everything fits inside
                    one of these layers — and each layer has a clear purpose.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5 mb-5">
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 mb-1.5">Projects</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            The top-level container. A project represents a body of work with a goal,
                            a team, and a lifecycle. It has a status, a description, and collects
                            everything underneath it.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 mb-1.5">Phases</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Phases divide a project into logical stages — Discovery, Design, Build,
                            Launch, etc. Each phase has its own status, timeline, and set of tasks.
                            They make progress visible at a higher level.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-amber-600 dark:text-amber-400 mb-1.5">Tasks</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            The unit of work. Tasks live inside phases, carry a priority and weight,
                            and belong to one or more team members. Each task has two independent
                            coordinates: a <strong class="text-zinc-800 dark:text-zinc-200">status</strong> (planned, active, awaiting feedback,
                            completed) and a <strong class="text-zinc-800 dark:text-zinc-200">column</strong> — where it sits on the board.
                            These are intentionally separate.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-violet-600 dark:text-violet-400 mb-1.5">Columns</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Each project defines its own kanban workflow — a set of columns that
                            reflect how <em>your team</em> describes in-progress work. Examples:
                            Backlog, In Progress, Review, Blocked, Done. Columns are flexible
                            labels for workflow position and don't need to match task statuses
                            one-to-one.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-rose-600 dark:text-rose-400 mb-1.5">Assignments</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Tasks can be assigned to one or more team members. Assignments distribute
                            ownership and make individual workload visible. Unassigned high-priority
                            work surfaces as a planning signal.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-800 dark:text-zinc-200 mb-1.5">Sharing</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Projects can be shared with clients or external collaborators at a read
                            level. Shared users see the project and its tasks without access to the
                            broader application.
                        </p>
                    </div>
                </div>

                {{-- Work Hierarchy --}}
                <div class="hl-card overflow-hidden">
                    <div class="hl-card-header">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Work Hierarchy</h3>
                    </div>
                    <div class="hl-card-body">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="hl-badge hl-badge-indigo !px-3 !py-1 !text-xs">Project</span>
                            <span class="text-zinc-400 dark:text-zinc-600">→</span>
                            <span class="hl-badge hl-badge-emerald !px-3 !py-1 !text-xs">Phases</span>
                            <span class="text-zinc-400 dark:text-zinc-600">→</span>
                            <span class="hl-badge hl-badge-amber !px-3 !py-1 !text-xs">Tasks</span>
                            <span class="text-zinc-400 dark:text-zinc-600">→</span>
                            <span class="hl-badge hl-badge-zinc !px-3 !py-1 !text-xs">Column (board position)</span>
                            <span class="text-zinc-400 dark:text-zinc-600">→</span>
                            <span class="hl-badge hl-badge-indigo !px-3 !py-1 !text-xs">Assignees</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. PRIORITY VS WEIGHT --}}
            <section id="priority-vs-weight" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">03</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Priority vs Weight</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    Most tools conflate urgency and effort. Hacklog separates them into two independent
                    signals that together tell a much more useful story.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                    {{-- Priority --}}
                    <div class="hl-card overflow-hidden">
                        <div class="hl-card-header">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Priority — <span class="font-normal text-zinc-500 dark:text-zinc-400">Urgency &amp; Importance</span></h3>
                        </div>
                        <div class="hl-card-body">
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed mb-3">
                                Priority answers: <strong class="text-zinc-900 dark:text-zinc-100">"How much does this matter right now?"</strong>
                                It reflects business urgency, stakeholder impact, or risk.
                                It does not say anything about how hard the task is.
                            </p>
                            <div class="flex flex-wrap gap-1.5 mb-3">
                                <span class="hl-badge hl-badge-red">High</span>
                                <span class="hl-badge hl-badge-amber">Medium</span>
                                <span class="hl-badge hl-badge-zinc">Low</span>
                            </div>
                            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800/80 list-none p-0 m-0 text-[13px] text-zinc-600 dark:text-zinc-400">
                                <li class="py-2"><strong class="text-zinc-900 dark:text-zinc-100">High</strong> — blocks something or carries real risk if delayed</li>
                                <li class="py-2"><strong class="text-zinc-900 dark:text-zinc-100">Medium</strong> — important but not on fire</li>
                                <li class="py-2"><strong class="text-zinc-900 dark:text-zinc-100">Low</strong> — should happen, but not time-sensitive</li>
                            </ul>
                        </div>
                    </div>

                    {{-- Weight --}}
                    <div class="hl-card overflow-hidden">
                        <div class="hl-card-header">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Weight — <span class="font-normal text-zinc-500 dark:text-zinc-400">Effort &amp; Cognitive Load</span></h3>
                        </div>
                        <div class="hl-card-body">
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed mb-3">
                                Weight answers: <strong class="text-zinc-900 dark:text-zinc-100">"How heavy is this task to carry?"</strong>
                                It encodes effort, complexity, or cognitive load — not calendar time.
                                A 20-minute task that requires deep focus may be heavier than a
                                3-hour task you can do on autopilot.
                            </p>
                            <div class="flex flex-wrap gap-1.5 mb-3">
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">XS</span>
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">S</span>
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">M</span>
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">L</span>
                                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">XL</span>
                            </div>
                            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800/80 list-none p-0 m-0 text-[13px] text-zinc-600 dark:text-zinc-400">
                                <li class="py-1.5"><span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 mr-1.5">XS</span> 1pt — trivial, quick, no real thinking needed</li>
                                <li class="py-1.5"><span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 mr-1.5">S</span> 2pts — small, clear, maybe an hour</li>
                                <li class="py-1.5"><span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 mr-1.5">M</span> 3pts — a solid chunk of focused work</li>
                                <li class="py-1.5"><span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 mr-1.5">L</span> 5pts — heavy, complex, or multi-part</li>
                                <li class="py-1.5"><span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 mr-1.5">XL</span> 8pts — substantial, possibly needs decomposition</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="rounded-r-md border-l-2 border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed mb-5">
                    <strong class="text-zinc-900 dark:text-zinc-100">Why both matter:</strong> WSJF = Weighted Shortest Job First. Knowing both lets
                    you make smarter decisions about what to tackle, when, and in what order.
                </div>

                <div class="hl-table-wrap">
                    <table class="hl-table">
                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Priority</th>
                                <th>Weight</th>
                                <th>What it means</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Fix production login bug</td>
                                <td><span class="hl-badge hl-badge-red">High</span></td>
                                <td><span class="font-mono text-xs font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">XS</span></td>
                                <td class="text-zinc-500 dark:text-zinc-400">Drop everything — but it's a quick fix</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Redesign onboarding flow</td>
                                <td><span class="hl-badge hl-badge-amber">Medium</span></td>
                                <td><span class="font-mono text-xs font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">XL</span></td>
                                <td class="text-zinc-500 dark:text-zinc-400">Important but needs dedicated blocks of time</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Update README typo</td>
                                <td><span class="hl-badge hl-badge-zinc">Low</span></td>
                                <td><span class="font-mono text-xs font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">XS</span></td>
                                <td class="text-zinc-500 dark:text-zinc-400">Grab this when you have 5 minutes between things</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Migrate database schema</td>
                                <td><span class="hl-badge hl-badge-red">High</span></td>
                                <td><span class="font-mono text-xs font-semibold px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">L</span></td>
                                <td class="text-zinc-500 dark:text-zinc-400">Urgent <em>and</em> heavy — plan for this, don't squeeze it in</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 4. HOW WORK FLOWS --}}
            <section id="how-work-flows" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">04</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">How Work Flows Through the System</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    Work moves through Hacklog in a predictable path. Understanding the flow
                    makes it easier to use the system well and spot where things are getting stuck.
                </p>

                <ol class="list-none p-0 m-0 space-y-4 mb-5">
                    <li class="flex gap-3.5">
                        <span class="flex items-center justify-center w-7 h-7 rounded-full bg-indigo-600 text-white text-xs font-semibold shrink-0 tabular-nums">1</span>
                        <div>
                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">A project is created and scoped</div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                                Give it a name, description, and status. Invite team members. This becomes
                                the container everything else lives in.
                            </p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-semibold shrink-0 tabular-nums">2</span>
                        <div>
                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">Phases structure the work</div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                                Break the project into named phases (Discovery, Design, Build, QA, Launch).
                                Each phase has its own status: planned → active → completed. Phases give
                                the team a shared mental model of where you are in the project.
                            </p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="flex items-center justify-center w-7 h-7 rounded-full bg-amber-600 text-white text-xs font-semibold shrink-0 tabular-nums">3</span>
                        <div>
                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">Tasks define the actual work</div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                                Add tasks to phases. Assign them to people. Set a priority and weight.
                                Optionally add a due date and description. The more complete the task,
                                the more useful the workload signals will be.
                            </p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="flex items-center justify-center w-7 h-7 rounded-full bg-zinc-600 text-white text-xs font-semibold shrink-0 tabular-nums">4</span>
                        <div>
                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">Tasks move through the kanban board</div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed mb-2">
                                Each project has its own column workflow. Tasks move through columns as
                                work progresses. Columns are flexible — your team names them however
                                makes sense for your process.
                            </p>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                                Separately, every task also carries a <strong class="text-zinc-800 dark:text-zinc-200">status</strong>:
                                <em>planned</em>, <em>active</em>, <em>awaiting feedback</em>, or
                                <em>completed</em>. Status is a fixed semantic signal used by workload
                                metrics and dashboards; columns are the freeform workflow labels
                                visible on the board. A task can be in a "Review" column and still
                                be <em>active</em> — the two travel independently.
                            </p>
                        </div>
                    </li>
                    <li class="flex gap-3.5">
                        <span class="flex items-center justify-center w-7 h-7 rounded-full bg-violet-600 text-white text-xs font-semibold shrink-0 tabular-nums">5</span>
                        <div>
                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">Completion closes the loop</div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                                When a task reaches the <em>Completed</em> status, it counts toward weighted
                                completion metrics. As phases fill up with completed tasks, workload signals
                                shift and the project health picture updates automatically.
                            </p>
                        </div>
                    </li>
                </ol>

                <div class="rounded-r-md border-l-2 border-amber-500 bg-amber-50/70 dark:bg-amber-950/30 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                    <strong class="text-zinc-900 dark:text-zinc-100">The board is not the only view.</strong> Phases have their own view with
                    workload signals. Projects have a health summary. The team dashboard shows
                    per-person load. The schedule and timeline views give you date-based perspectives.
                    Use the view that fits the question you're asking.
                </div>
            </section>

            {{-- 5. WORKLOAD VISIBILITY --}}
            <section id="workload-visibility" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">05</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Workload Visibility</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    Once tasks have priorities and weights, Hacklog can surface planning signals
                    that go beyond simple task counts. These signals help you answer the questions
                    that actually matter when managing a team.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mb-5">
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1.5">Weighted Completion %</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Not all tasks are created equal. A project with 9 trivial tasks
                            done and 1 XL task remaining isn't "90% done" in any meaningful sense.
                            Weighted completion gives you a truer picture of how much real work
                            is left vs how much is done.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1.5">Open High-Priority Work</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            A count of open tasks marked High priority. If this number is growing
                            while completion stays flat, something is wrong with triage, capacity,
                            or scope. It's a signal worth paying attention to.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1.5">Unassigned High-Priority</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            High-priority tasks with no owner are operational risk.
                            They're important, they're not getting done, and nobody is accountable.
                            This surfaces as a warning on the project homepage so it doesn't stay invisible.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1.5">Assignee Workload</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Each person's open weighted load — the sum of weight scores for all
                            their open tasks. This helps you spot when someone is overloaded
                            and when someone has capacity you can lean on.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1.5">Heavy Task Concentration</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            A count of open L and XL tasks. A high concentration of heavy tasks
                            in a phase or project is a signal to check whether they're appropriately
                            staffed and whether any should be broken down further.
                        </p>
                    </div>
                    <div class="hl-card p-4">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1.5">Remaining Weight</h3>
                        <p class="text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                            Total weight score of all open tasks. Comparing remaining weight
                            across phases tells you which phases are heaviest — and helps
                            answer "what do we tackle next?" with more than a gut feeling.
                        </p>
                    </div>
                </div>

                <div class="rounded-r-md border-l-2 border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/30 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                    These signals are only as good as the data going in. Teams that consistently set
                    priority and weight on tasks get genuinely useful planning signals. Teams that
                    skip them get task counts — which are much less useful.
                </div>
            </section>

            {{-- 6. DASHBOARDS & PLANNING --}}
            <section id="dashboards" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">06</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Dashboards &amp; Planning</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    Hacklog has several views designed to give you different slices of operational
                    intelligence. None of them are vanity metrics. They're all oriented toward
                    the question: <strong class="text-zinc-900 dark:text-zinc-100">what do I need to know to make a good decision right now?</strong>
                </p>

                <div class="hl-table-wrap mb-5">
                    <table class="hl-table">
                        <thead>
                            <tr>
                                <th>View</th>
                                <th>Audience</th>
                                <th>What it answers</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Dashboard</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Individual</td>
                                <td class="text-zinc-500 dark:text-zinc-400">What's assigned to me? What's overdue? What's unassigned and high-priority?</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Project Home</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Project leads</td>
                                <td class="text-zinc-500 dark:text-zinc-400">How healthy is this project? What's remaining? Who's carrying the load?</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Phase View</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Working teams</td>
                                <td class="text-zinc-500 dark:text-zinc-400">What's the workload in this phase? Who's overloaded? What's high-priority?</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Board</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Working teams</td>
                                <td class="text-zinc-500 dark:text-zinc-400">What's the status of tasks right now? What needs to move?</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Team Dashboard</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Managers / leads</td>
                                <td class="text-zinc-500 dark:text-zinc-400">How is each person loaded? Where is work concentrated? Who's under/over capacity?</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Schedule</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Everyone</td>
                                <td class="text-zinc-500 dark:text-zinc-400">What's due soon? What's overdue across all projects?</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-zinc-900 dark:text-zinc-100">Timeline</td>
                                <td class="text-zinc-500 dark:text-zinc-400">Project leads</td>
                                <td class="text-zinc-500 dark:text-zinc-400">What does the project calendar look like across phases and tasks?</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="rounded-r-md border-l-2 border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                    The goal of every dashboard in Hacklog is <strong class="text-zinc-900 dark:text-zinc-100">actionable visibility</strong>.
                </div>
            </section>

            {{-- 7. DESIGN PHILOSOPHY --}}
            <section id="design-philosophy" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">07</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Design Philosophy</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    Hacklog was built with a deliberate set of constraints. These aren't gaps —
                    they're intentional choices.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                    <div class="rounded-md border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/50 dark:bg-indigo-950/25 p-4">
                        <div class="text-sm font-semibold text-indigo-700 dark:text-indigo-300 mb-2">What Hacklog is</div>
                        <ul class="list-disc pl-4 m-0 space-y-1.5 text-[13px] text-zinc-700 dark:text-zinc-300">
                            <li>Fast to set up and fast to use</li>
                            <li>Focused on small teams (2–20 people)</li>
                            <li>Built around daily, practical use</li>
                            <li>Transparent about work and workload</li>
                            <li>Opinionated enough to provide structure</li>
                            <li>Flexible enough to not get in your way</li>
                        </ul>
                    </div>
                    <div class="rounded-md border border-red-200 dark:border-red-500/30 bg-red-50/50 dark:bg-red-950/25 p-4">
                        <div class="text-sm font-semibold text-red-700 dark:text-red-300 mb-2">What Hacklog is not</div>
                        <ul class="list-disc pl-4 m-0 space-y-1.5 text-[13px] text-zinc-700 dark:text-zinc-300">
                            <li>A replacement for Jira at scale</li>
                            <li>A sprint/ceremony management tool</li>
                            <li>A time-tracking system</li>
                            <li>A document/wiki platform</li>
                            <li>A resource forecasting tool</li>
                            <li>A substitute for human judgment</li>
                        </ul>
                    </div>
                </div>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed m-0">
                    The deliberate simplicity is a feature. Every field in Hacklog exists because
                    it provides real value to a working team. Nothing exists just to look like enterprise software.
                    When in doubt, the answer was "don't add it" — not "add it just in case."
                </p>
            </section>

            {{-- 8. USAGE PATTERNS --}}
            <section id="usage-patterns" class="scroll-mt-6 py-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">08</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Suggested Usage Patterns</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-5">
                    You can use Hacklog however you like. But these patterns tend to produce the
                    most useful signal and the least friction.
                </p>

                <div class="hl-card divide-y divide-zinc-200 dark:divide-zinc-800 overflow-hidden">
                    <details open class="group">
                        <summary class="flex items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-zinc-900 dark:text-zinc-100 cursor-pointer select-none hover:bg-zinc-50 dark:hover:bg-zinc-800/50 list-none">
                            <span>Creating tasks that are actually useful</span>
                            <svg class="hl-accordion-chevron w-4 h-4 text-zinc-400 transition-transform shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6l4 4 4-4"/></svg>
                        </summary>
                        <div class="px-4 pb-4 pt-1 text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed space-y-2.5">
                            <p class="m-0">A good task title describes the outcome, not the activity.
                            "Update user profile page" is better than "Work on profile."
                            "Fix login redirect bug in Safari" is better than "Safari bug."</p>
                            <p class="m-0">Set priority and weight on every task. A task without these fields
                            is a task that doesn't contribute to workload signals — which means
                            it's invisible to planning tools. Even a rough estimate is better than none.</p>
                        </div>
                    </details>

                    <details class="group">
                        <summary class="flex items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-zinc-900 dark:text-zinc-100 cursor-pointer select-none hover:bg-zinc-50 dark:hover:bg-zinc-800/50 list-none">
                            <span>Sizing work with weight</span>
                            <svg class="hl-accordion-chevron w-4 h-4 text-zinc-400 transition-transform shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6l4 4 4-4"/></svg>
                        </summary>
                        <div class="px-4 pb-4 pt-1 text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed space-y-2.5">
                            <p class="m-0">You don't need to be precise. The goal isn't t-shirt sizing perfection —
                            it's relative calibration. If one task is clearly heavier than another,
                            give it a higher weight. That's enough.</p>
                            <p class="m-0">XL tasks (8 pts) are a signal to consider decomposition. If a task is
                            XL, ask: can this be broken into 2–3 smaller tasks without losing coherence?
                            Smaller tasks move through the board faster and keep workload signals fresher.</p>
                            <p class="m-0">For a brand-new project, a useful starting heuristic: XS = minutes,
                            S = hours, M = a day, L = a few days, XL = a week+.</p>
                        </div>
                    </details>

                    <details class="group">
                        <summary class="flex items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-zinc-900 dark:text-zinc-100 cursor-pointer select-none hover:bg-zinc-50 dark:hover:bg-zinc-800/50 list-none">
                            <span>Structuring phases well</span>
                            <svg class="hl-accordion-chevron w-4 h-4 text-zinc-400 transition-transform shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6l4 4 4-4"/></svg>
                        </summary>
                        <div class="px-4 pb-4 pt-1 text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed space-y-2.5">
                            <p class="m-0">Phases work best when they represent a meaningful stage with a clear
                            start and end. "Phase 1" tells you nothing. "Discovery," "Design," "Build v1.0,"
                            "QA &amp; Launch" — those tell a story about where you are in the project lifecycle.</p>
                            <p class="m-0">Keep active phases to a minimum. Having 6 "active" phases simultaneously
                            is usually a sign of scope creep or poor sequencing. One or two active phases
                            at a time is healthier for most teams.</p>
                            <p class="m-0">When a phase is done, mark it completed. This keeps the project home
                            view clean and makes the active phase count meaningful.</p>
                        </div>
                    </details>

                    <details class="group">
                        <summary class="flex items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-zinc-900 dark:text-zinc-100 cursor-pointer select-none hover:bg-zinc-50 dark:hover:bg-zinc-800/50 list-none">
                            <span>Assigning work and distributing ownership</span>
                            <svg class="hl-accordion-chevron w-4 h-4 text-zinc-400 transition-transform shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6l4 4 4-4"/></svg>
                        </summary>
                        <div class="px-4 pb-4 pt-1 text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed space-y-2.5">
                            <p class="m-0">Every high-priority task should have an owner. Unassigned high-priority
                            tasks are a planning failure that Hacklog will surface as a warning —
                            but better to never let them exist in the first place.</p>
                            <p class="m-0">Tasks can have multiple assignees when the work genuinely requires
                            collaboration. Avoid using multi-assignment as a way to spread blame —
                            diffuse ownership often means no ownership.</p>
                            <p class="m-0">Check the assignee workload tables on project and phase views when
                            distributing new work. If someone has 40+ weighted points open and
                            another has 5, that's a distribution problem worth addressing.</p>
                        </div>
                    </details>

                    <details class="group">
                        <summary class="flex items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-zinc-900 dark:text-zinc-100 cursor-pointer select-none hover:bg-zinc-50 dark:hover:bg-zinc-800/50 list-none">
                            <span>Keeping projects healthy</span>
                            <svg class="hl-accordion-chevron w-4 h-4 text-zinc-400 transition-transform shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6l4 4 4-4"/></svg>
                        </summary>
                        <div class="px-4 pb-4 pt-1 text-[13px] text-zinc-600 dark:text-zinc-400 leading-relaxed space-y-2.5">
                            <p class="m-0">A healthy project has: low overdue count, few unassigned high-priority tasks,
                            steady weighted completion progress, and workload reasonably distributed
                            across the team.</p>
                            <p class="m-0">Unhealthy signals to watch for: weighted completion is stuck despite
                            activity, one person is carrying 70%+ of the load, or the high-priority
                            count keeps climbing without corresponding completion.</p>
                            <p class="m-0">The project home page and phase workload cards are designed to
                            surface these issues passively — you shouldn't have to go looking for them.</p>
                        </div>
                    </details>
                </div>
            </section>

            {{-- 9. FUTURE DIRECTION --}}
            <section id="future" class="scroll-mt-6 pt-10">
                <div class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400 dark:text-zinc-500 mb-1 tabular-nums">09</div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-3">Future Direction</h2>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-3">
                    Hacklog is a working tool, not a roadmap product. It evolves when something
                    genuinely useful emerges from actual use — not from feature pressure.
                </p>

                <p class="text-sm text-zinc-600 dark:text-zinc-400 leading-relaxed mb-3">
                    Some areas being explored:
                </p>

                <ul class="divide-y divide-zinc-200 dark:divide-zinc-800 list-none p-0 m-0 mb-5 text-[13px] text-zinc-600 dark:text-zinc-400">
                    <li class="py-2.5"><strong class="text-zinc-900 dark:text-zinc-100">Smarter workload signals</strong> — richer aggregation across projects and teams, velocity trends, and capacity forecasting without the spreadsheet</li>
                    <li class="py-2.5"><strong class="text-zinc-900 dark:text-zinc-100">Operational analytics</strong> — understanding patterns over time: are high-priority tasks being resolved faster? Is weighted completion trending up or flat?</li>
                    <li class="py-2.5"><strong class="text-zinc-900 dark:text-zinc-100">Richer collaboration</strong> — task comments, attachments, and activity streams already exist; expanding the collaboration surface where it's genuinely useful</li>
                    <li class="py-2.5"><strong class="text-zinc-900 dark:text-zinc-100">Maintaining simplicity at scale</strong> — the hardest challenge: keeping the tool lightweight as the feature set grows, and saying no to things that add complexity without adding value</li>
                </ul>

                <div class="rounded-r-md border-l-2 border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/30 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                    The north star doesn't change: <strong class="text-zinc-900 dark:text-zinc-100">small teams, operational clarity, minimal overhead.</strong>
                    Any feature that moves away from that has to clear a high bar to get in.
                </div>
            </section>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Scrollspy for sidebar TOC
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('#hl-toc .hl-toc-link');

    if (!sections.length || !navLinks.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                navLinks.forEach(link => link.classList.remove('active'));
                const active = document.querySelector(`#hl-toc a[href="#${entry.target.id}"]`);
                if (active) active.classList.add('active');
            }
        });
    }, { rootMargin: '0px 0px -70% 0px', threshold: 0 });

    sections.forEach(s => observer.observe(s));
});
</script>
@endpush
@endsection
