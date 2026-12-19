@extends('layouts.app')

@section('title', 'API Tokens')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">API Tokens</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $tokens->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                Create personal access tokens to authenticate MCP clients (Cursor, Claude Desktop, Hermes, etc.) against Hacklog.
            </p>
        </div>
    </div>

    {{-- One-time newly created token banner --}}
    @if(session('new_token'))
        @php
            $plainToken = session('new_token');
            $tokenName = session('new_token_name');
            $mcpSnippet = json_encode([
                'mcpServers' => [
                    'hacklog' => [
                        'url' => $mcpEndpoint,
                        'headers' => [
                            'Authorization' => 'Bearer ' . $plainToken,
                        ],
                    ],
                ],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        @endphp
        <div class="hl-card mb-5 border-emerald-200 dark:border-emerald-900/70 bg-emerald-50/40 dark:bg-emerald-950/20">
            <div class="p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-emerald-900 dark:text-emerald-200 m-0">
                            Token created: {{ $tokenName }}
                        </h2>
                        <p class="text-xs text-emerald-800/80 dark:text-emerald-300/80 mt-1 mb-0">
                            Copy this token now. For your security, it will not be shown again.
                        </p>
                    </div>
                </div>

                <div>
                    <label for="new-pat-value" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">
                        Personal Access Token
                    </label>
                    <div class="flex items-center gap-2">
                        <input id="new-pat-value"
                               type="text"
                               readonly
                               value="{{ $plainToken }}"
                               class="hl-input font-mono text-xs flex-1 select-all bg-white dark:bg-zinc-950">
                        <button type="button"
                                data-copy-target="new-pat-value"
                                class="hl-btn hl-btn-primary hl-btn-sm shrink-0">
                            Copy Token
                        </button>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="mcp-config-snippet" class="text-xs font-medium text-zinc-700 dark:text-zinc-300">
                            MCP Client Configuration (JSON)
                        </label>
                        <button type="button"
                                data-copy-target="mcp-config-snippet"
                                class="hl-btn hl-btn-secondary hl-btn-sm">
                            Copy Config
                        </button>
                    </div>
                    <textarea id="mcp-config-snippet"
                              readonly
                              rows="10"
                              class="hl-input font-mono text-xs w-full bg-white dark:bg-zinc-950 leading-relaxed">{{ $mcpSnippet }}</textarea>
                </div>
            </div>
        </div>
    @endif

    {{-- Create New Token Card --}}
    <div class="hl-card mb-5">
        <div class="p-4 sm:p-5">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">Create New Token</h2>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-4">
                Tokens inherit your Hacklog account permissions ({{ ucfirst(Auth::user()->role) }}) and authenticate requests to
                <code class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">{{ $mcpEndpoint }}</code>.
            </p>
            <form action="{{ route('tokens.store') }}" method="POST" class="flex flex-col sm:flex-row sm:items-end gap-3">
                @csrf
                <div class="flex-1 max-w-md">
                    <label for="token-name" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">
                        Token Name
                    </label>
                    <input type="text"
                           id="token-name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="100"
                           placeholder="e.g. Cursor, Claude Desktop, Hermes"
                           class="hl-input w-full">
                </div>
                <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M8 3v10M3 8h10"/>
                    </svg>
                    Generate Token
                </button>
            </form>
        </div>
    </div>

    {{-- Existing Tokens Table --}}
    @if($tokens->isEmpty())
        <div class="hl-card">
            <div class="py-12 text-center">
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-1">No personal access tokens yet.</p>
                <p class="text-xs text-zinc-400 dark:text-zinc-500 m-0">Generate a token above to connect an MCP client.</p>
            </div>
        </div>
    @else
        <div class="hl-table-wrap">
            <table class="hl-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Created</th>
                        <th scope="col">Last Used</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tokens as $token)
                        <tr>
                            <td class="font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $token->name }}
                            </td>
                            <td class="text-zinc-600 dark:text-zinc-400 tabular-nums whitespace-nowrap">
                                {{ $token->created_at?->format('M j, Y g:i A') ?? '—' }}
                            </td>
                            <td class="text-zinc-600 dark:text-zinc-400 tabular-nums whitespace-nowrap">
                                @if($token->last_used_at)
                                    {{ $token->last_used_at->diffForHumans() }}
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-600">Never</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <form action="{{ route('tokens.destroy', $token->id) }}"
                                      method="POST"
                                      class="inline"
                                      onsubmit="return confirm('Revoke token &quot;{{ e($token->name) }}&quot;? Any MCP client using it will immediately lose access.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">
                                        Revoke
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-copy-target]').forEach(function(button) {
            button.addEventListener('click', function() {
                const targetId = button.getAttribute('data-copy-target');
                const el = document.getElementById(targetId);
                if (!el) return;

                const text = el.value ?? el.textContent ?? '';
                const originalLabel = button.textContent;

                const onCopied = function() {
                    button.textContent = 'Copied!';
                    setTimeout(function() {
                        button.textContent = originalLabel;
                    }, 1800);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(onCopied).catch(function() {
                        el.select();
                        document.execCommand('copy');
                        onCopied();
                    });
                } else {
                    el.select();
                    document.execCommand('copy');
                    onCopied();
                }
            });
        });
    });
</script>
@endpush
