@props(['cycle', 'skill', 'errorItems', 'errorCodes', 'errorCategories'])

<div class="rounded-xl bg-bg-surface border border-border-subtle p-4 flex flex-col gap-4">
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold text-text-primary">Error Tagging Matrix ({{ strtoupper($skill) }})</h3>
        <span class="text-xs text-text-muted tabular-nums">{{ $errorItems->count() }} item</span>
    </div>

    <form action="{{ route('cycles.errors.store', $cycle) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-2">
        @csrf
        <input type="hidden" name="skill" value="{{ $skill }}">
        <div class="md:col-span-2">
            <input type="text" name="question_ref" placeholder="No. Soal" class="w-full rounded-lg px-2.5 py-2 text-xs">
        </div>
        <div class="md:col-span-4">
            <select name="error_code" required class="w-full rounded-lg px-2.5 py-2 text-xs">
                @foreach ($errorCodes as $code => $label)
                    <option value="{{ $code }}">{{ $code }} — {{ \Illuminate\Support\Str::limit($label, 48) }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <select name="category" required class="w-full rounded-lg px-2.5 py-2 text-xs">
                @foreach ($errorCategories as $catKey => $catLabel)
                    <option value="{{ $catKey }}">{{ $catLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <button type="submit" class="w-full rounded-lg bg-accent-secondary px-3 py-2 text-xs font-semibold text-white hover:bg-blue-500 cursor-pointer flex items-center justify-center gap-1.5">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Tambah Error</span>
            </button>
        </div>
        <div class="md:col-span-12">
            <input type="text" name="notes" placeholder="Catatan singkat penyebab kesalahan (opsional)" class="w-full rounded-lg px-2.5 py-1.5 text-xs">
        </div>
    </form>

    @if ($errorItems->isNotEmpty())
        <div class="divide-y divide-border-subtle border-t border-border-subtle">
            @foreach ($errorItems as $errorItem)
                <div class="py-2.5 flex items-start justify-between gap-3 text-xs">
                    <div class="flex flex-col gap-0.5">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-semibold text-amber-300">{{ $errorItem->error_code }}</span>
                            @if ($errorItem->question_ref)
                                <span class="text-text-muted">#{{ $errorItem->question_ref }}</span>
                            @endif
                            <span class="rounded-full bg-bg-elevated border border-border-subtle px-2 py-0.5 text-[10px] text-text-secondary">
                                {{ $errorCategories[$errorItem->category] ?? $errorItem->category }}
                            </span>
                        </div>
                        @if ($errorItem->notes)
                            <div class="text-text-secondary">{{ $errorItem->notes }}</div>
                        @endif
                    </div>
                    <form
                        action="{{ route('cycles.errors.destroy', [$cycle, $errorItem]) }}"
                        method="POST"
                        @submit.prevent="$store.confirmModal.confirmForm($event, {
                            title: 'Hapus Item Kesalahan',
                            message: 'Hapus kode {{ $errorItem->error_code }} dari catatan error siklus ini?',
                            confirmText: 'Ya, Hapus',
                            variant: 'danger'
                        })"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-400 hover:text-rose-300 cursor-pointer inline-flex items-center gap-1">
                            <x-icon name="trash" class="w-3.5 h-3.5" />
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
