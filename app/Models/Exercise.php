<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'instructions',
        'primary_muscle',
        'difficulty',
        'category',
        'required_tools',
        'contraindicated',
        'duration_seconds',
        'reps_default',
        'sets_default',
        'media_url',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'required_tools' => 'array',
            'contraindicated' => 'array',
            'duration_seconds' => 'integer',
            'reps_default' => 'integer',
            'sets_default' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(WorkoutPlanItem::class);
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * URL publik gambar gerakan (lewat symlink public/storage).
     * Null bila gerakan belum punya gambar.
     */
    public function getImageUrlAttribute(): ?string
    {
        $path = trim((string) ($this->image_path ?? ''));

        if ($path === '') {
            return null;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
