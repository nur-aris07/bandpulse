@props(['stageLog', 'autosaveUrl'])

<div
    x-data="stageTimer({
        initialSeconds: {{ (int) ($stageLog->timer_remaining_seconds ?? ($stageLog->planned_minutes * 60)) }},
        initialActiveSeconds: {{ (int) ($stageLog->active_seconds ?? 0) }},
        autosaveUrl: '{{ $autosaveUrl }}',
        csrfToken: '{{ csrf_token() }}',
        initialStatus: '{{ $stageLog->status }}'
    })"
    class="no-print flex flex-wrap items-center justify-between gap-3 rounded-xl bg-bg-surface border border-border-subtle px-4 py-3"
>
    <div class="flex items-center gap-4">
        <div>
            <div class="text-[11px] uppercase tracking-wide text-text-muted flex items-center gap-1">
                <x-icon name="clock" class="w-3.5 h-3.5" />
                <span>Countdown ({{ $stageLog->planned_minutes }} mnt)</span>
            </div>
            <div class="text-2xl font-mono font-bold tabular-nums" :class="overtime ? 'text-status-danger' : 'text-text-primary'" x-text="formattedTime">
                {{ gmdate('H:i:s', max(0, (int) ($stageLog->timer_remaining_seconds ?? ($stageLog->planned_minutes * 60)))) }}
            </div>
        </div>
        <button type="button" @click="toggle()" class="rounded-lg px-3.5 py-2 text-xs font-semibold bg-accent-primary text-white hover:bg-indigo-500 cursor-pointer">
            <span x-text="running ? 'Pause Timer' : 'Mulai / Lanjutkan Timer'">Mulai Timer</span>
        </button>
    </div>
    <div class="flex items-center gap-3 text-xs">
        <span x-show="overtime" class="rounded-full bg-status-danger/15 text-rose-300 border border-status-danger/40 px-2.5 py-1 font-medium">
            Waktu habis — patuhi protokol Stage 0
        </span>
        <span class="text-text-muted" x-text="saveState">Siap</span>
    </div>
</div>
