@php
    $initialToasts = [];
    if (session('status')) {
        $initialToasts[] = ['type' => 'success', 'title' => 'Berhasil', 'message' => (string) session('status')];
    }
    if (session('warning')) {
        $initialToasts[] = ['type' => 'warning', 'title' => 'Peringatan', 'message' => (string) session('warning')];
    }
    if (session('info')) {
        $initialToasts[] = ['type' => 'info', 'title' => 'Info', 'message' => (string) session('info')];
    }
    if (session('error')) {
        $initialToasts[] = ['type' => 'error', 'title' => 'Terjadi Kesalahan', 'message' => (string) session('error')];
    }
    if ($errors->any()) {
        foreach ($errors->all() as $validationError) {
            $initialToasts[] = ['type' => 'error', 'title' => 'Validasi Gagal', 'message' => (string) $validationError];
        }
    }
@endphp

<div
    x-data
    x-init="$store.toasts.hydrate(@js($initialToasts))"
    aria-live="polite"
    class="no-print fixed top-16 right-4 z-50 flex flex-col gap-2.5 w-full max-w-sm pointer-events-none"
>
    <template x-for="item in $store.toasts.items" :key="item.id">
        <div
            :role="item.type === 'error' ? 'alert' : 'status'"
            @mouseenter="$store.toasts.pause(item.id)"
            @mouseleave="$store.toasts.resume(item)"
            @focusin="$store.toasts.pause(item.id)"
            @focusout="$store.toasts.resume(item)"
            class="pointer-events-auto rounded-xl border bg-bg-surface/95 backdrop-blur px-4 py-3 shadow-xl flex items-start justify-between gap-3 text-xs"
            :class="{
                'border-status-success/40 text-emerald-200': item.type === 'success',
                'border-status-danger/40 text-rose-200': item.type === 'error',
                'border-status-warning/40 text-amber-200': item.type === 'warning',
                'border-accent-secondary/40 text-blue-200': item.type === 'info',
            }"
        >
            <div class="flex flex-col gap-0.5 min-w-0">
                <div class="font-semibold text-text-primary" x-show="item.title" x-text="item.title"></div>
                <div class="leading-relaxed break-words" x-text="item.message"></div>
            </div>
            <button
                type="button"
                @click="$store.toasts.dismiss(item.id)"
                aria-label="Tutup notifikasi"
                class="shrink-0 rounded p-0.5 text-text-muted hover:text-text-primary cursor-pointer"
            >
                <x-icon name="x" class="w-3.5 h-3.5" />
            </button>
        </div>
    </template>
</div>

@if ($initialToasts !== [])
    <noscript>
        <div class="no-print px-4 lg:px-6 pt-3 max-w-7xl w-full mx-auto flex flex-col gap-2 text-xs">
            @foreach ($initialToasts as $t)
                <div class="rounded-lg border border-border-subtle bg-bg-surface px-3 py-2">
                    <strong>{{ $t['title'] }}:</strong> {{ $t['message'] }}
                </div>
            @endforeach
        </div>
    </noscript>
@endif
