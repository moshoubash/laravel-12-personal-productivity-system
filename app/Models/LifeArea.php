<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LifeArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'slug', 'color', 'icon', 'sort_order',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (LifeArea $area) {
            if (!$area->slug) {
                $area->slug = \Str::slug($area->name);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }
}
