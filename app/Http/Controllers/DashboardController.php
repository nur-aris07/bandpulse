<?php

namespace App\Http\Controllers;

use App\Models\AssessmentCycle;
use App\Models\UserProfile;
use App\Services\CycleRotationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(CycleRotationService $rotationService): View
    {
        if (! Schema::hasTable('user_profiles') || ! Schema::hasTable('assessment_cycles')) {
            $profile = new UserProfile([
                'id' => 1,
                'display_name' => 'Learner',
                'target_ielts' => (float) config('bandpulse.default_target_ielts', 6.5),
                'target_cefr' => (string) config('bandpulse.default_target_cefr', 'B2'),
                'efset_cooldown_days' => (int) config('bandpulse.default_efset_cooldown_days', 90),
                'is_onboarded' => false,
            ]);

            return view('dashboard.index', [
                'profile' => $profile,
                'activeCycle' => null,
                'completedCycles' => collect(),
                'latestCycle' => null,
                'cooldown' => [
                    'in_cooldown' => false,
                    'days_since_last' => null,
                    'days_remaining' => 0,
                    'last_taken_at' => null,
                    'cooldown_days' => $profile->efset_cooldown_days,
                ],
                'benchmark' => (float) config('bandpulse.academic_readiness_benchmark', 4.0),
            ]);
        }

        $profile = UserProfile::defaultProfile();
        $activeCycle = AssessmentCycle::query()
            ->with(['stage0Checklists', 'stageLogs', 'efsetResult', 'diagnosticReport'])
            ->where('profile_id', $profile->id)
            ->where('status', 'in_progress')
            ->first();

        $completedCycles = AssessmentCycle::query()
            ->with(['efsetResult', 'diagnosticReport'])
            ->where('profile_id', $profile->id)
            ->where('status', 'completed')
            ->orderByDesc('cycle_number')
            ->get();

        $latestCycle = $activeCycle ?? $completedCycles->first();
        $cooldown = $rotationService->checkEfsetCooldown($profile);

        return view('dashboard.index', [
            'profile' => $profile,
            'activeCycle' => $activeCycle,
            'completedCycles' => $completedCycles,
            'latestCycle' => $latestCycle,
            'cooldown' => $cooldown,
            'benchmark' => (float) config('bandpulse.academic_readiness_benchmark', 4.0),
        ]);
    }
}
