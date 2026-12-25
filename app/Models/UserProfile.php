<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'display_name',
        'target_ielts',
        'target_cefr',
        'target_field',
        'archive_root_path',
        'is_onboarded',
        'efset_cooldown_days',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'target_ielts' => 'float',
            'is_onboarded' => 'boolean',
            'efset_cooldown_days' => 'integer',
        ];
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(AssessmentCycle::class, 'profile_id');
    }

    public static function defaultProfile(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'display_name' => 'Learner',
                'target_ielts' => config('bandpulse.default_target_ielts', 6.5),
                'target_cefr' => config('bandpulse.default_target_cefr', 'B2'),
                'efset_cooldown_days' => config('bandpulse.default_efset_cooldown_days', 90),
                'is_onboarded' => false,
            ],
        );
    }
}
