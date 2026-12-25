@extends('layouts.app')

@section('title', 'Stage 0 — Protocol Gate')
@section('header_title', "Cycle #{$cycle->cycle_number} • Stage 0: Protocol Checklist")

@section('content')
<div class="max-w-3xl mx-auto flex flex-col gap-5">
    <x-guardrail-banner>
        Selama Stage 1–6: dilarang menggunakan kamus, Google Translate, Grammarly, ekstensi auto-correct, AI, mengulang audio Listening, atau mengedit teks setelah waktu habis.
    </x-guardrail-banner>

    <form action="{{ route('stages.complete', [$cycle, 0]) }}" method="POST" class="rounded-xl bg-bg-surface border border-border-subtle p-6 flex flex-col gap-4">
        @csrf
        <div>
            <h1 class="text-xl font-semibold text-text-primary">Checklist Persiapan (9 Item)</h1>
            <p class="text-xs text-text-secondary mt-1">Centang seluruh item sebelum membuka Stage 1 (EF SET 4-Skill Baseline).</p>
        </div>

        <div class="flex flex-col gap-2.5">
            @foreach ($checklists as $item)
                <label class="flex items-start gap-3 rounded-lg bg-bg-elevated/60 border border-border-subtle p-3.5 text-sm cursor-pointer hover:border-accent-secondary/50">
                    <input type="checkbox" name="checked_keys[]" value="{{ $item->item_key }}" @checked($item->is_checked) class="mt-1">
                    <span class="text-text-primary">{{ $item->item_label }}</span>
                </label>
            @endforeach
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('dashboard') }}" class="rounded-lg bg-bg-elevated border border-border-subtle px-4 py-2 text-sm text-text-secondary">Kembali</a>
            <button type="submit" class="rounded-lg bg-accent-primary px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                Lanjut ke Stage 1
            </button>
        </div>
    </form>
</div>
@endsection
