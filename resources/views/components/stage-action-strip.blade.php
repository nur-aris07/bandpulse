@props(['stage'])

@php
    $meta = config("bandpulse.stages.{$stage}", []);
    $mode = $meta['execution_mode'] ?? 'internal';
    $isExternal = $mode === 'external_hybrid';
    $hint = $meta['action_hint'] ?? '';
    $links = $meta['external_links'] ?? [];
@endphp

<div class="no-print rounded-xl border border-border-subtle/80 bg-bg-surface px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <span class="rounded-full px-2 py-0.5 font-medium border {{ $isExternal ? 'border-accent-secondary/40 bg-accent-secondary/10 text-blue-300' : 'border-status-success/40 bg-status-success/10 text-emerald-300' }}">
                {{ $isExternal ? 'Eksternal → Catat di Aplikasi' : 'Dikerjakan Langsung di Aplikasi' }}
            </span>
        </div>
        @if ($hint !== '')
            <p class="text-text-secondary">{{ $hint }}</p>
        @endif
    </div>

    @if ($links !== [])
        <div class="flex flex-wrap gap-2">
            @foreach ($links as $link)
                <a
                    href="{{ $link['url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-accent-secondary px-3 py-1.5 font-semibold text-white hover:bg-blue-500"
                >
                    <span>{{ $link['label'] }}</span>
                    <x-icon name="external-link" class="w-3.5 h-3.5" />
                </a>
            @endforeach
        </div>
    @endif
</div>
