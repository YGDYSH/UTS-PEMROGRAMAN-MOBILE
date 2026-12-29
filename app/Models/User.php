<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Check if user is an administrator.
     */
    public function isAdmin(): bool
    {
        return in_array(strtolower($this->role ?? 'user'), ['admin', 'superadmin']);
    }

    /**
     * Check if user is a super administrator.
     */
    public function isSuperadmin(): bool
    {
        return strtolower($this->role ?? 'user') === 'superadmin';
    }

    /**
     * Check if user has finished the onboarding wizard.
     */
    public function hasCompletedOnboarding(): bool
    {
        return $this->profile !== null 
            && !empty($this->profile->height_cm) 
            && !empty($this->profile->current_weight_kg);
    }

    /**
     * Linked social login accounts.
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Determine whether the user has a password set.
     */
    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    /**
     * User profile details.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Workout plans created by this user.
     */
    public function workoutPlans(): HasMany
    {
        return $this->hasMany(WorkoutPlan::class);
    }

    /**
     * Workout logs recorded by this user.
     */
    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    /**
     * Body weight logs recorded by this user.
     */
    public function bodyLogs(): HasMany
    {
        return $this->hasMany(BodyLog::class)->orderBy('log_date', 'desc');
    }

    /**
     * Exercises favorited by this user.
     */
    public function favoriteExercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class, 'favorites')->withTimestamps();
    }

    /**
     * Pengingat jadwal latihan milik pengguna.
     */
    public function workoutReminders(): HasMany
    {
        return $this->hasMany(WorkoutReminder::class);
    }

    /**
     * Catatan makanan dan minuman milik pengguna.
     */
    public function intakeLogs(): HasMany
    {
        return $this->hasMany(IntakeLog::class);
    }
}
