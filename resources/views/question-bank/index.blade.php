@extends('layouts.app')

@section('title', 'Question Bank')
@section('header_title', 'Question Bank & Riwayat Rotasi')

@section('content')
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('question-bank.index') }}" class="rounded-lg px-3 py-1.5 text-xs {{ !$selectedSkill ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary' }}">Semua</a>
            @foreach ($skills as $s)
                <a href="{{ route('question-bank.index', ['skill' => $s]) }}" class="rounded-lg px-3 py-1.5 text-xs uppercase font-mono {{ $selectedSkill === $s ? 'bg-accent-primary text-white' : 'bg-bg-elevated text-text-secondary' }}">{{ $s }}</a>
            @endforeach
        </div>
    </div>

    <div class="rounded-xl bg-bg-surface border border-border-subtle overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-bg-elevated text-text-muted uppercase">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Skill</th>
                    <th class="px-4 py-3">Judul Set</th>
                    <th class="px-4 py-3">Level</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @foreach ($sets as $set)
                    <tr>
                        <td class="px-4 py-3 font-mono text-accent-secondary">{{ $set->set_code }}</td>
                        <td class="px-4 py-3 uppercase font-mono">{{ $set->skill }}</td>
                        <td class="px-4 py-3 text-text-primary">{{ $set->title }}</td>
                        <td class="px-4 py-3">{{ $set->cefr_level ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $set->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3 text-right">
                            <form
                                action="{{ route('question-bank.toggle', $set) }}"
                                method="POST"
                                class="inline"
                                @if ($set->is_active)
                                    @submit.prevent="$store.confirmModal.confirmForm($event, {
                                        title: 'Nonaktifkan Set Soal',
                                        message: 'Set {{ $set->set_code }} tidak akan dipilih dalam rotasi siklus berikutnya. Lanjutkan?',
                                        confirmText: 'Nonaktifkan',
                                        variant: 'warning'
                                    })"
                                @endif
                            >
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs text-accent-secondary hover:underline cursor-pointer">
                                    {{ $set->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
