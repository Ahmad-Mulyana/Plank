<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\TaskImageStorage;

class Task extends Model
{
    protected $fillable = [
        'board_column_id',
        'title',
        'description',
        'priority',
        'due_date',
        'position',
        'created_by',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'position' => 'integer',
        ];
    }

    /**
     * Kolom tempat task berada.
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class, 'board_column_id');
    }

    /**
     * Pembuat task.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Penanggung jawab task.
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Label yang dipasang di task (lewat tabel label_task).
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'label_task');
    }

    /**
     * Penanda task yang sudah lewat tenggat.
     * Task di kolom terakhir (biasanya "Done") sebaiknya dikecualikan di view.
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn () => $this->due_date !== null && $this->due_date->isPast() && ! $this->due_date->isToday());
    }

    protected static function booted(): void
    {
        static::deleted(fn (Task $task) => TaskImageStorage::deleteForTasks([$task->id]));
    }

    public function images(): HasMany
    {
        return $this->hasMany(TaskImage::class);
    }
}
