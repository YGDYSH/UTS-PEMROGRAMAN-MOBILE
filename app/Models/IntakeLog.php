<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntakeLog extends Model
{
    use HasFactory;

    public const MEAL_LABELS = [
        'sarapan' => 'Sarapan',
        'makan_siang' => 'Makan Siang',
        'makan_malam' => 'Makan Malam',
        'camilan' => 'Camilan',
    ];

    protected $fillable = [
        'user_id',
        'log_date',
        'type',
        'meal_type',
        'label',
        'calories',
        'amount_ml',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'calories' => 'integer',
            'amount_ml' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mealLabel(): ?string
    {
        if ($this->type !== 'food') {
            return null;
        }

        return self::MEAL_LABELS[$this->meal_type ?? ''] ?? 'Makanan';
    }
}
