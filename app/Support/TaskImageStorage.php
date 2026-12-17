<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class TaskImageStorage
{
    public const DISK = 'task_images';

        /** Aturan validasi untuk satu file gambar (maks. 5 MB). */
    public const RULES = ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'];

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** Simpan file dengan nama acak, kembalikan atribut untuk tabel task_images. */
    public static function store(int $taskId, UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $ext  = self::EXTENSIONS[$mime];
        $path = self::disk()->putFileAs(
            self::directoryFor($taskId),
            $file,
            Str::lower((string) Str::ulid()) . '.' . $ext,
        );

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan gambar ke disk.');
        }

        return [
            'original_name' => Str::limit(basename($file->getClientOriginalName()) ?: "image.{$ext}", 255, ''),
            'path'          => $path,
            'mime_type'     => $mime,
            'size_bytes'    => $file->getSize(),
        ];
    }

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