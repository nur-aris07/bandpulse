<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssessmentCycle extends Model
{
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'public_id',
        'profile_id',
        'cycle_number',
        'title',
        'status',
        'current_stage',
        'target_ielts_snapshot',
        'target_cefr_snapshot',
        'started_at',
        'completed_at',
        'general_notes',
    ];

    protected function casts(): array
    {
        return [
            'profile_id' => 'integer',
            'cycle_number' => 'integer',
            'current_stage' => 'integer',
            'target_ielts_snapshot' => 'float',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(UserProfile::class, 'profile_id');
    }

    public function stage0Checklists(): HasMany
    {
        return $this->hasMany(Stage0Checklist::class, 'cycle_id');
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(StageLog::class, 'cycle_id')->orderBy('stage_number');
    }

    public function efsetResult(): HasOne
    {
        return $this->hasOne(EfsetResult::class, 'cycle_id');
    }

    public function listeningReadingResults(): HasMany
    {
        return $this->hasMany(ListeningReadingResult::class, 'cycle_id');
    }

    public function errorItems(): HasMany
    {
        return $this->hasMany(ErrorItem::class, 'cycle_id')->orderByDesc('id');
    }

    public function writingAttempts(): HasMany
    {
        return $this->hasMany(WritingAttempt::class, 'cycle_id')->orderBy('task_type');
    }

    public function speakingAttempts(): HasMany
    {
        return $this->hasMany(SpeakingAttempt::class, 'cycle_id')->orderBy('part_number');
    }

    public function academicReadinessItems(): HasMany
    {
        return $this->hasMany(AcademicReadinessItem::class, 'cycle_id');
    }

    public function questionAssignments(): HasMany
    {
        return $this->hasMany(CycleQuestionAssignment::class, 'cycle_id');
    }

    public function grammarVocabularyMappings(): HasMany
    {
        return $this->hasMany(GrammarVocabularyMapping::class, 'cycle_id');
    }

    public function diagnosticReport(): HasOne
    {
        return $this->hasOne(DiagnosticReport::class, 'cycle_id');
    }

    public function completedStagesCount(): int
    {
        return $this->stageLogs->where('status', 'completed')->count();
    }

    public function areCoreStagesCompleted(): bool
    {
        $coreLogs = $this->stageLogs->whereBetween('stage_number', [1, 6]);

        return $coreLogs->count() === 6
            && $coreLogs->every(fn (StageLog $log): bool => $log->status === 'completed');
    }

    public function nextActionableStage(): int
    {
        $stage0Items = $this->stage0Checklists;
        if ($stage0Items->isNotEmpty() && $stage0Items->contains(fn (Stage0Checklist $item): bool => ! $item->is_checked)) {
            return 0;
        }

        for ($stage = 1; $stage <= 6; $stage++) {
            $log = $this->stageLogs->firstWhere('stage_number', $stage);
            if (! $log || $log->status !== 'completed') {
                return $stage;
            }
        }

        return 7;
    }

    public function remainingPlannedMinutes(): int
    {
        return (int) $this->stageLogs
            ->where('status', '!=', 'completed')
            ->sum('planned_minutes');
    }
}
