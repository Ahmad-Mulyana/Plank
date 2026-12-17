<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use App\Support\TaskImageStorage;

class Board extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'description',
    ];

    /**
     * Pemilik board.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Anggota board (lewat tabel board_members).
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'board_members')->withTimestamps();
    }

    /**
     * Kolom-kolom di dalam board, urut sesuai posisi.
     */
    public function columns(): HasMany
    {
        return $this->hasMany(BoardColumn::class)->orderBy('position');
    }

    /**
     * Label milik board.
     */
    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }

    /**
     * Semua task di board (menembus board_columns).
     */
    public function tasks(): HasManyThrough
    {
        return $this->hasManyThrough(Task::class, BoardColumn::class);
    }

    /**
     * Cek apakah user adalah pemilik board.
     */
    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    /**
     * Cek apakah user adalah pemilik atau anggota board.
     */
    public function hasAccess(User $user): bool
    {
        return $this->isOwnedBy($user) || $this->members()->whereKey($user->id)->exists();
    }

    protected array $taskIdsPendingCleanup = [];

    protected static function booted(): void
    {
        static::deleting(function (Board $board) {
            $board->taskIdsPendingCleanup = $board->tasks()->pluck('tasks.id')->all();
    });

        static::deleted(function (Board $board) {
            TaskImageStorage::deleteForTasks($board->taskIdsPendingCleanup);
    });
    }
}
