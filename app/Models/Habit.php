<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Habit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'life_area_id', 'name', 'color', 'icon', 'frequency', 'target_days',
    ];

    protected function casts(): array
    {
        return [
            'target_days' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lifeArea(): BelongsTo
    {
        return $this->belongsTo(LifeArea::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    public function getIconDisplayAttribute(): string
    {
        return match ($this->icon) {
            'check', 'done' => '✅',
            'book', 'read' => '📖',
            'meditate', 'mindfulness' => '🧘',
            'run', 'jog' => '🏃',
            'gym', 'workout' => '💪',
            'water', 'drink' => '💧',
            'eat', 'food' => '🥗',
            'sleep', 'rest' => '😴',
            'code', 'program' => '💻',
            'write', 'journal' => '✍️',
            'music' => '🎵',
            'art', 'draw' => '🎨',
            'call' => '📞',
            'clean' => '🧹',
            'walk' => '🚶',
            'bike' => '🚴',
            'yoga' => '🧎',
            'pray' => '🙏',
            'gratitude' => '💛',
            default => $this->icon ?: '✅',
        };
    }
}
