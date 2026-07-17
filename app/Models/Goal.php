<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'life_area_id', 'title', 'description', 'status', 'target_date', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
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

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sort_order');
    }

    public function getProgressAttribute(): int
    {
        $total = $this->milestones()->count();
        if ($total === 0) {
            return $this->status === 'completed' ? 100 : 0;
        }
        $done = $this->milestones()->where('is_done', true)->count();

        return (int) round(($done / $total) * 100);
    }
}
