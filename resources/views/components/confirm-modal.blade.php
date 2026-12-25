<div
    x-data
    x-show="$store.confirmModal.isOpen"
    x-cloak
    @keydown.escape.window="if ($store.confirmModal.isOpen) $store.confirmModal.cancel()"
    class="no-print fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
    aria-describedby="confirm-modal-desc"
    @click.self="$store.confirmModal.cancel()"
    style="display: none;"
>
    <div class="w-full max-w-md rounded-xl bg-bg-surface border border-border-subtle shadow-2xl p-6 flex flex-col gap-4">
        <div class="flex flex-col gap-1.5">
            <h2 id="confirm-modal-title" class="text-base font-semibold text-text-primary" x-text="$store.confirmModal.title"></h2>
            <p id="confirm-modal-desc" class="text-sm text-text-secondary leading-relaxed" x-text="$store.confirmModal.message"></p>
        </div>
        <div class="flex justify-end gap-2.5 pt-2">
            <button
                id="confirm-modal-cancel"
                type="button"
                @click="$store.confirmModal.cancel()"
                class="rounded-lg bg-bg-elevated border border-border-subtle px-4 py-2 text-xs font-medium text-text-primary hover:bg-slate-700 cursor-pointer"
                x-text="$store.confirmModal.cancelText"
            ></button>
            <button
                id="confirm-modal-confirm"
                type="button"
                @click="$store.confirmModal.confirm()"
                class="rounded-lg px-4 py-2 text-xs font-semibold text-white cursor-pointer"
                :class="{
                    'bg-status-danger hover:bg-red-500': $store.confirmModal.variant === 'danger',
                    'bg-status-warning text-slate-950 hover:bg-amber-400': $store.confirmModal.variant === 'warning',
                    'bg-accent-primary hover:bg-indigo-500': $store.confirmModal.variant === 'info',
                }"
                x-text="$store.confirmModal.confirmText"
            ></button>
        </div>
    </div>
</div>
