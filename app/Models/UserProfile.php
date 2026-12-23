<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'gender',
        'birth_date',
        'height_cm',
        'current_weight_kg',
        'target_weight_kg',
        'fitness_level',
        'activity_level',
        'goal_type',
        'target_weeks',
        'equipped_tools',
        'joint_conditions',
        'streak_count',
        'last_active_at',
        'evaluation_decision',
        'evaluation_decided_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'height_cm' => 'float',
            'current_weight_kg' => 'float',
            'target_weight_kg' => 'float',
            'target_weeks' => 'integer',
            'equipped_tools' => 'array',
            'joint_conditions' => 'array',
            'streak_count' => 'integer',
            'last_active_at' => 'datetime',
            'evaluation_decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Compute approximate user age from birth date.
     */
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? Carbon::parse($this->birth_date)->age : null;
    }

    /**
     * Compute BMI value.
     */
    public function getBmiAttribute(): ?float
    {
        if (!$this->height_cm || !$this->current_weight_kg) {
            return null;
        }

        $heightM = $this->height_cm / 100;
        return round($this->current_weight_kg / ($heightM * $heightM), 1);
    }
}
