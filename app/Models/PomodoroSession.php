<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PomodoroSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'task_id', 'reading_item_id', 'type', 'duration_seconds', 'completed', 'started_at', 'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'completed' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function readingItem(): BelongsTo
    {
        return $this->belongsTo(ReadingItem::class);
    }
}
