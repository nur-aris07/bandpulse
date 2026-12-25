<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BandPulse') — S2 English Self-Assessment Tracker</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/bandpulse-app-icon-squircle.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/bandpulse-app-icon-squircle.png') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            :root { color-scheme: dark; }
            body { margin: 0; background: #0B1020; color: #F8FAFC; font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
            .tabular-nums { font-variant-numeric: tabular-nums; }
            @media print { body { background: #FFFFFF !important; color: #0F172A !important; } .no-print { display: none !important; } }
        </style>
    @endif
</head>
<body class="bg-bg-canvas text-text-primary min-h-screen antialiased">
    @php
        $hasBandPulseTables = \Illuminate\Support\Facades\Schema::hasTable('user_profiles')
            && \Illuminate\Support\Facades\Schema::hasTable('assessment_cycles');
        $navProfile = $hasBandPulseTables ? \App\Models\UserProfile::query()->find(1) : null;
        $navActiveCycle = $navProfile
            ? \App\Models\AssessmentCycle::query()->where('profile_id', $navProfile->id)->where('status', 'in_progress')->first()
            : null;
        $navLatestCycle = $navActiveCycle ?? ($hasBandPulseTables ? \App\Models\AssessmentCycle::query()->orderByDesc('cycle_number')->first() : null);
        $runnerUrl = $navActiveCycle
            ? route('stages.show', ['cycle' => $navActiveCycle, 'stage' => min(6, $navActiveCycle->current_stage)])
            : route('cycles.create');
        $reportUrl = $navLatestCycle
            ? route('reports.show', ['cycle' => $navLatestCycle])
            : route('cycles.create');
    @endphp

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Desktop Left Sidebar (5 Main Areas per USER_FLOW.md) --}}
        <aside class="no-print hidden lg:flex lg:w-60 lg:flex-col lg:fixed lg:inset-y-0 bg-bg-surface border-r border-border-subtle">
            <div class="flex h-14 items-center gap-2 px-4 border-b border-border-subtle">
                <img src="{{ asset('images/brand/bandpulse-logo-mark-only.svg') }}" alt="BandPulse" class="h-7 w-7 object-contain shrink-0">
                <img src="{{ asset('images/brand/bandpulse-wordmark-dark-transparent.svg') }}" alt="BandPulse" class="h-5 w-auto object-contain">
            </div>

            <nav class="flex-1 px-3 py-4 flex flex-col gap-1 text-sm">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-accent-primary/20 text-white border border-accent-primary/40' : 'text-text-secondary hover:bg-bg-elevated hover:text-text-primary' }}">
                    <x-icon name="layout-dashboard" />
                    <span>Dashboard</span>
                </a>
                <a href="{{ $runnerUrl }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('stages.*', 'cycles.create', 'cycles.show') ? 'bg-accent-primary/20 text-white border border-accent-primary/40' : 'text-text-secondary hover:bg-bg-elevated hover:text-text-primary' }}">
                    <x-icon name="player-play" />
                    <span>Stage Runner</span>
                </a>
                <a href="{{ route('question-bank.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('question-bank.*') ? 'bg-accent-primary/20 text-white border border-accent-primary/40' : 'text-text-secondary hover:bg-bg-elevated hover:text-text-primary' }}">
                    <x-icon name="books" />
                    <span>Question Bank</span>
                </a>
                <a href="{{ $reportUrl }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-accent-primary/20 text-white border border-accent-primary/40' : 'text-text-secondary hover:bg-bg-elevated hover:text-text-primary' }}">
                    <x-icon name="report-analytics" />
                    <span>Diagnostic Report</span>
                </a>
                <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-accent-primary/20 text-white border border-accent-primary/40' : 'text-text-secondary hover:bg-bg-elevated hover:text-text-primary' }}">
                    <x-icon name="settings" />
                    <span>Settings &amp; Backup</span>
                </a>
            </nav>

            <div class="p-4 border-t border-border-subtle text-xs text-text-muted flex flex-col gap-2">
                <a href="{{ route('docs.index') }}" class="inline-flex items-center gap-2 text-text-secondary hover:text-text-primary">
                    <x-icon name="book-2" class="w-3.5 h-3.5" />
                    <span>Panduan / Docs</span>
                </a>
                @if ($navActiveCycle)
                    <div>
                        <div class="text-text-secondary font-medium">Cycle #{{ $navActiveCycle->cycle_number }} Aktif</div>
                        <div class="mt-0.5 tabular-nums">Stage {{ $navActiveCycle->current_stage }} / 7</div>
                    </div>
                @else
                    <div>Tidak ada cycle aktif</div>
                @endif
            </div>
        </aside>

        {{-- Main Shell --}}
        <div class="flex-1 lg:pl-60 flex flex-col min-h-screen pb-16 lg:pb-0">
            {{-- Top Bar --}}
            <header class="no-print sticky top-0 z-20 flex h-14 items-center justify-between px-4 lg:px-6 bg-bg-surface/95 backdrop-blur border-b border-border-subtle">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/brand/bandpulse-logo-mark-only.svg') }}" alt="BandPulse" class="lg:hidden h-6 w-6 object-contain">
                    <span class="lg:hidden font-semibold text-sm text-text-primary">BandPulse</span>
                    <span class="hidden sm:inline text-sm text-text-secondary">@yield('header_title', 'Dashboard Tracker')</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('docs.index') }}" class="inline-flex items-center gap-1.5 rounded-md bg-bg-elevated border border-border-subtle px-3 py-1.5 text-xs font-medium text-text-secondary hover:text-text-primary">
                        <x-icon name="book-2" class="w-3.5 h-3.5" />
                        <span>Docs</span>
                    </a>
                    <form action="{{ route('backups.create') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-md bg-bg-elevated border border-border-subtle px-3 py-1.5 text-xs font-medium text-text-secondary hover:text-text-primary cursor-pointer">
                            <x-icon name="database-export" class="w-3.5 h-3.5" />
                            <span>Backup SQLite</span>
                        </button>
                    </form>
                </div>
            </header>

            {{-- Flash Messages --}}
            <div class="no-print px-4 lg:px-6 pt-4 max-w-7xl w-full mx-auto">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-status-success/40 bg-status-success/10 px-4 py-3 text-sm text-emerald-300">
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('warning'))
                    <div class="mb-4 rounded-lg border border-status-warning/40 bg-status-warning/10 px-4 py-3 text-sm text-amber-300">
                        {{ session('warning') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-status-danger/40 bg-status-danger/10 px-4 py-3 text-sm text-rose-300">
                        <ul class="list-disc list-inside flex flex-col gap-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <main class="flex-1 px-4 lg:px-6 py-4 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>

        {{-- Mobile Bottom Navigation Bar (5 Tabs) --}}
        <nav class="no-print lg:hidden fixed bottom-0 inset-x-0 z-30 flex items-center justify-around h-14 bg-bg-surface border-t border-border-subtle text-[11px]">
            <a href="{{ route('dashboard') }}" class="px-2 py-1 {{ request()->routeIs('dashboard') ? 'text-accent-secondary font-semibold' : 'text-text-secondary' }}">Dashboard</a>
            <a href="{{ $runnerUrl }}" class="px-2 py-1 {{ request()->routeIs('stages.*', 'cycles.*') ? 'text-accent-secondary font-semibold' : 'text-text-secondary' }}">Runner</a>
            <a href="{{ route('question-bank.index') }}" class="px-2 py-1 {{ request()->routeIs('question-bank.*') ? 'text-accent-secondary font-semibold' : 'text-text-secondary' }}">Bank Soal</a>
            <a href="{{ $reportUrl }}" class="px-2 py-1 {{ request()->routeIs('reports.*') ? 'text-accent-secondary font-semibold' : 'text-text-secondary' }}">Laporan</a>
            <a href="{{ route('settings.index') }}" class="px-2 py-1 {{ request()->routeIs('settings.*') ? 'text-accent-secondary font-semibold' : 'text-text-secondary' }}">Pengaturan</a>
        </nav>
    </div>
</body>
</html>
