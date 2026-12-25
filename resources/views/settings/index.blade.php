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
                <input type="number" step="0.5" min="0" max="9" name="target_ielts" value="{{ old('target_ielts', $profile->target_ielts) }}" required class="w-full rounded-lg px-3 py-2 text-sm tabular-nums">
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

    <section class="lg:col-span-5 rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-text-primary">Backup &amp; Restore SQLite</h2>
            <form action="{{ route('backups.create') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-accent-primary px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                    + Backup (VACUUM INTO)
                </button>
            </form>
        </div>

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
                        <form action="{{ route('backups.restore') }}" method="POST" onsubmit="return confirm('Restore akan membuat safety snapshot sebelum menimpa DB aktif. Lanjutkan?')">
                            @csrf
                            <input type="hidden" name="filename" value="{{ $backup['filename'] }}">
                            <button type="submit" class="rounded-md bg-status-warning/15 border border-status-warning/40 px-2.5 py-1 text-amber-300 cursor-pointer">
                                Restore
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
