<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class TaskImageStorage
{
    public const DISK = 'task_images';

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    public static function directoryFor(int $taskId): string
    {
        return "tasks/{$taskId}";
    }

    /** Hapus folder gambar milik task-task ini (cascade DB tidak menghapus file). */
    public static function deleteForTasks(iterable $taskIds): void
    {
        foreach ($taskIds as $taskId) {
            self::disk()->deleteDirectory(self::directoryFor((int) $taskId));
        }
    }
}