<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileSettingsRequest;
use App\Models\UserProfile;
use App\Services\SqliteBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileSettingsController extends Controller
{
    public function index(SqliteBackupService $backupService): View
    {
        $profile = UserProfile::defaultProfile();
        $backups = $backupService->listBackups();

        return view('settings.index', [
            'profile' => $profile,
            'backups' => $backups,
            'benchmark' => (float) config('bandpulse.academic_readiness_benchmark', 4.0),
        ]);
    }

    public function update(UpdateProfileSettingsRequest $request): RedirectResponse
    {
        $profile = UserProfile::defaultProfile();
        $profile->update([
            ...$request->validated(),
            'is_onboarded' => true,
        ]);

        return back()->with('status', 'Profil dan target S2 berhasil disimpan.');
    }
}
