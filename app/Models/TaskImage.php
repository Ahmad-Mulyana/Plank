<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskImage extends Model
{
    protected $fillable = ['task_id', 'caption', 'original_name', 'path', 'mime_type', 'size_bytes'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

        /** Dipakai di view: $image->url */
    public function getUrlAttribute(): string
    {
        return route('tasks.images.content', [
            'task'  => $this->task_id,
            'image' => $this->id,
            'v'     => $this->updated_at?->timestamp,
        ], false);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}