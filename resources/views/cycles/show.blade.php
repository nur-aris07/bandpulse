@extends('layouts.app')

@section('title', "Cycle #{$cycle->cycle_number}")
@section('header_title', "Ringkasan Cycle #{$cycle->cycle_number}")

@section('content')
<div class="flex flex-col gap-5">
    <div class="rounded-xl bg-bg-surface border border-border-subtle p-5">
        <h1 class="text-xl font-semibold text-text-primary">Cycle #{{ $cycle->cycle_number }} — {{ $cycle->title }}</h1>
        <p class="text-xs text-text-muted mt-1">Status: {{ $cycle->status }} • Target Snapshot: IELTS {{ $cycle->target_ielts_snapshot }} / CEFR {{ $cycle->target_cefr_snapshot }}</p>
    </div>

    <div class="rounded-xl bg-bg-surface border border-border-subtle p-5">
        <h2 class="text-sm font-semibold text-text-primary mb-3">Set Soal Terugaskan</h2>
        <div class="divide-y divide-border-subtle text-sm">
            @foreach ($cycle->questionAssignments as $assignment)
                <div class="py-2.5 flex items-center justify-between">
                    <span class="uppercase font-mono text-xs text-accent-secondary">{{ $assignment->skill }}</span>
                    <span class="text-text-primary">{{ $assignment->questionSet?->set_code }} — {{ $assignment->questionSet?->title }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
