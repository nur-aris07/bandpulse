<?php

namespace App\Http\Controllers;

use App\Actions\Cycles\CreateCycleWithRotationAction;
use App\Http\Requests\StoreCycleRequest;
use App\Models\AssessmentCycle;
use App\Models\UserProfile;
use App\Services\CycleRotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class CycleController extends Controller
{
    public function create(CycleRotationService $rotationService): View|RedirectResponse
    {
        $profile = UserProfile::defaultProfile();
        $activeCycle = AssessmentCycle::query()
            ->where('profile_id', $profile->id)
            ->where('status', 'in_progress')
            ->first();

        if ($activeCycle) {
            return redirect()
                ->route('stages.show', ['cycle' => $activeCycle, 'stage' => $activeCycle->current_stage])
                ->with('warning', 'Masih ada cycle aktif. Selesaikan cycle ini sebelum membuat yang baru.');
        }

        $rotation = $rotationService->previewRotation();
        $cooldown = $rotationService->checkEfsetCooldown($profile);
        $nextNumber = ((int) AssessmentCycle::query()->max('cycle_number')) + 1;

        return view('cycles.create', [
            'profile' => $profile,
            'rotation' => $rotation,
            'cooldown' => $cooldown,
            'nextNumber' => $nextNumber,
        ]);
    }

    public function store(StoreCycleRequest $request, CreateCycleWithRotationAction $action): RedirectResponse
    {
        try {
            $cycle = $action->execute(
                $request->validated('title'),
                (bool) $request->boolean('confirm_repeat_rotation'),
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['cycle' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('stages.show', ['cycle' => $cycle, 'stage' => 0])
            ->with('status', "Cycle #{$cycle->cycle_number} berhasil dibuat dengan rotasi bank soal.");
    }

    public function show(AssessmentCycle $cycle): View
    {
        $cycle->load([
            'stage0Checklists',
            'stageLogs',
            'questionAssignments.questionSet',
            'efsetResult',
            'listeningReadingResults',
            'diagnosticReport',
        ]);

        return view('cycles.show', [
            'cycle' => $cycle,
        ]);
    }
}
