<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use App\Support\TaskImageStorage;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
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
        ];
    }

    /**
     * "Fauzi Rahman" -> "FR", "Fauzi" -> "F". Dipakai di avatar.
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $letters = collect(preg_split('/\s+/', trim($this->name)))
                ->filter()
                ->take(2)
                ->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))
                ->implode('');

            return $letters !== '' ? $letters : '?';
        });
    }

    /**
     * Semua board yang bisa diakses user (milik sendiri + diikuti), tanpa duplikat.
     * Dipakai di sidebar "Board Favorit".
     */
    public function allBoards()
    {
        return $this->ownedBoards()->get(['id', 'name'])
            ->concat($this->boards()->get(['boards.id', 'boards.name']))
            ->unique('id')
            ->values();
    }

    /**
     * Board yang dimiliki user.
     */
    public function ownedBoards(): HasMany
    {
        return $this->hasMany(Board::class, 'owner_id');
    }

    /**
     * Board yang diikuti user sebagai anggota (lewat tabel board_members).
     */
    public function boards(): BelongsToMany
    {
        return $this->belongsToMany(Board::class, 'board_members')->withTimestamps();
    }

    /**
     * Task yang dibuat user.
     */
    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'created_by');
    }

    /**
     * Task yang ditugaskan ke user.
     */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    protected array $taskIdsPendingCleanup = [];

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            $user->taskIdsPendingCleanup = Task::whereHas('column.board', fn ($q) => $q->where('owner_id', $user->id))
                ->pluck('id')
                ->all();
    });

        static::deleted(function (User $user) {
            TaskImageStorage::deleteForTasks($user->taskIdsPendingCleanup);
    });
    }
}
