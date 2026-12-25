@props(['delta' => null, 'suffix' => '', 'invertGood' => false])

@if ($delta === null)
    <span class="inline-flex items-center rounded-full bg-bg-elevated border border-border-subtle px-2 py-0.5 text-[11px] text-text-muted">Baseline Cycle</span>
@else
    @php
        $isPositive = (float) $delta > 0;
        $isNegative = (float) $delta < 0;
        $isGood = $invertGood ? $isNegative : $isPositive;
        $isBad = $invertGood ? $isPositive : $isNegative;
        $classes = $isGood
            ? 'bg-status-success/15 text-emerald-300 border-status-success/40'
            : ($isBad ? 'bg-status-danger/15 text-rose-300 border-status-danger/40' : 'bg-bg-elevated text-text-secondary border-border-subtle');
        $prefix = $isPositive ? '+' : '';
    @endphp
    <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] tabular-nums {{ $classes }}">
        {{ $prefix }}{{ $delta }}{{ $suffix }}
    </span>
@endif
