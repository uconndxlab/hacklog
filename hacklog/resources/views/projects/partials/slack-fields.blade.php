{{-- Slack integration fields shared by project create and edit --}}
<div class="pt-4 border-t border-zinc-200 dark:border-zinc-800 space-y-4">
    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Slack Integration</h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="slack_webhook_url" class="hl-label">
                Slack Webhook URL <span class="font-normal text-zinc-400 dark:text-zinc-500">(optional)</span>
            </label>
            <input
                type="url"
                class="hl-input @error('slack_webhook_url') !border-red-500 @enderror"
                id="slack_webhook_url"
                name="slack_webhook_url"
                value="{{ old('slack_webhook_url', $project?->slack_webhook_url) }}"
                placeholder="https://hooks.slack.com/services/...">
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                When set, task creations and updates post a summary to this webhook every 5 minutes.
            </p>
            @error('slack_webhook_url')
                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="slack_channel_id" class="hl-label">
                Slack Channel ID <span class="font-normal text-zinc-400 dark:text-zinc-500">(optional)</span>
            </label>
            <input
                type="text"
                class="hl-input font-mono text-[13px] @error('slack_channel_id') !border-red-500 @enderror"
                id="slack_channel_id"
                name="slack_channel_id"
                value="{{ old('slack_channel_id', $project?->slack_channel_id) }}"
                placeholder="C1234567890"
                maxlength="30">
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                The stable Slack channel ID (e.g. <code class="text-[11px]">C1234567890</code>) — not the channel name.
                Used to route <code class="text-[11px]">@hacklog</code> bot mentions to this project.
                Find it in Slack: right-click the channel → <em>View channel details</em> → scroll to the bottom.
            </p>
            @error('slack_channel_id')
                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label class="flex items-start gap-2.5 cursor-pointer" for="slack_bot_enabled">
            <input
                type="checkbox"
                class="mt-0.5 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500"
                id="slack_bot_enabled"
                name="slack_bot_enabled"
                value="1"
                {{ old('slack_bot_enabled', $project?->slack_bot_enabled) ? 'checked' : '' }}>
            <span>
                <span class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                    Enable <code class="text-xs">@hacklog</code> bot for this project
                </span>
                <span class="block text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                    When enabled and a Slack Channel ID is set, <code class="text-[11px]">@hacklog</code> will respond to mentions in that channel.
                    The global bot token and signing secret are configured in the server environment.
                </span>
            </span>
        </label>
    </div>
</div>
