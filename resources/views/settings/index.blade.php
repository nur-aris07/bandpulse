@extends('layouts.app')

@section('title', 'Settings & Backup')
@section('header_title', 'Pengaturan Target S2 & Backup SQLite')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <section class="lg:col-span-7 rounded-xl bg-bg-surface border border-border-subtle p-6">
        <h2 class="text-base font-semibold text-text-primary mb-4">Profil &amp; Target S2 (id = 1)</h2>
        <form action="{{ route('settings.profile.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs text-text-secondary mb-1">Nama Tampilan</label>
                <input type="text" name="display_name" value="{{ old('display_name', $profile->display_name) }}" required class="w-full rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Bidang Studi S2</label>
                <input type="text" name="target_field" value="{{ old('target_field', $profile->target_field) }}" class="w-full rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Target IELTS</label>
                <input type="number" step="0.5" min="0" max="9" name="target_ielts" value="{{ number_format((float) old('target_ielts', $profile->target_ielts), 1, '.', '') }}" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Target CEFR</label>
                <select name="target_cefr" required class="w-full rounded-lg px-3 py-2 text-sm">
                    @foreach (['A1','A2','B1','B2','C1','C2'] as $level)
                        <option value="{{ $level }}" @selected(old('target_cefr', $profile->target_cefr) === $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Cooldown EF SET (hari)</label>
                <input type="number" min="0" max="365" name="efset_cooldown_days" value="{{ old('efset_cooldown_days', $profile->efset_cooldown_days) }}" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs text-text-secondary mb-1">Catatan Folder Arsip Lokal</label>
                <input type="text" name="archive_root_path" value="{{ old('archive_root_path', $profile->archive_root_path) }}" class="w-full rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </section>

    <section
        class="lg:col-span-5 rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-4"
        x-data="sqliteRestore({
            restoreUrl: '{{ route('backups.restore') }}',
            statusUrl: '{{ route('backups.restore.status') }}',
            csrfToken: '{{ csrf_token() }}'
        })"
    >
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-text-primary">Backup &amp; Restore SQLite</h2>
            <form action="{{ route('backups.create') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-accent-primary px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                    <x-icon name="database-export" class="w-3.5 h-3.5" />
                    <span>Backup</span>
                </button>
            </form>
        </div>

        <div x-show="message" class="rounded-lg border border-accent-secondary/40 bg-accent-secondary/10 px-3 py-2 text-xs text-blue-200" x-text="message"></div>
        <div x-show="error" class="rounded-lg border border-status-danger/40 bg-status-danger/10 px-3 py-2 text-xs text-rose-200" x-text="error"></div>

        @if ($backups === [])
            <p class="text-xs text-text-muted">Belum ada snapshot backup di storage/app/private/bandpulse/backups/.</p>
        @else
            <div class="divide-y divide-border-subtle text-xs">
                @foreach ($backups as $backup)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-mono text-text-primary">{{ $backup['filename'] }}</div>
                            <div class="text-text-muted tabular-nums">{{ number_format($backup['size_bytes'] / 1024, 1) }} KB • {{ $backup['modified_at'] }}</div>
                        </div>
                        <button
                            type="button"
                            :disabled="restoring"
                            @click="startRestore('{{ $backup['filename'] }}')"
                            class="inline-flex items-center gap-1 rounded-md bg-status-warning/15 border border-status-warning/40 px-2.5 py-1 text-amber-300 cursor-pointer disabled:opacity-40"
                        >
                            <x-icon name="database-import" class="w-3.5 h-3.5" />
                            <span>Restore</span>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
