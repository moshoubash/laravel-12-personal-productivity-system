<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'title', 'summary', 'source_url', 'author', 'tags',
        'type', 'status', 'progress', 'is_saved', 'is_recommendation',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_saved' => 'boolean',
            'is_recommendation' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
