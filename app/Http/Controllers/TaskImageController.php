<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskImageResource;
use App\Models\Task;
use App\Models\TaskImage;
use App\Support\TaskImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TaskImageController extends Controller
{
    private const MAX_KB    = 5120; // 5 MiB per file
    private const MAX_FILES = 10;   // per request upload

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    // GET /tasks/{task}/images
    public function index(Task $task): JsonResponse|\Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        $this->authorizeTask($task);

        return TaskImageResource::collection($task->images()->orderBy('id')->get());
    }

    // POST /tasks/{task}/images  (images[])
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($task);

        $request->validate([
            'images'   => ['required', 'array', 'min:1', 'max:' . self::MAX_FILES],
            'images.*' => $this->fileRules(),
        ], $this->messages());

        $written = [];

        try {
            $created = DB::transaction(function () use ($request, $task, &$written) {
                $rows = [];

                foreach ($request->file('images') as $file) {
                    $attributes = $this->storeFile($task, $file);
                    $written[]  = $attributes['path'];

                    $rows[] = $task->images()->create($attributes);
                }

                return $rows;
            });
        } catch (Throwable $e) {
            TaskImageStorage::disk()->delete($written); // jangan tinggalkan file yatim
            throw $e;
        }

        return TaskImageResource::collection(collect($created))
            ->response()
            ->setStatusCode(201);
    }

    // GET /tasks/{task}/images/{image}
    public function show(Task $task, TaskImage $image): TaskImageResource
    {
        $this->authorizeTask($task);

        return new TaskImageResource($image);
    }

    // POST (_method=PATCH) /tasks/{task}/images/{image}  (image)
    public function update(Request $request, Task $task, TaskImage $image): TaskImageResource
    {
        $this->authorizeTask($task);

        $request->validate([
            'image' => $this->fileRules(required: true),
        ], $this->messages());

        $oldPath    = $image->path;
        $attributes = $this->storeFile($task, $request->file('image'));

        try {
            DB::transaction(fn () => $image->update($attributes));
        } catch (Throwable $e) {
            TaskImageStorage::disk()->delete($attributes['path']); // file lama tetap utuh
            throw $e;
        }

        TaskImageStorage::disk()->delete($oldPath); // setelah DB commit

        return new TaskImageResource($image->refresh());
    }

    // DELETE /tasks/{task}/images/{image}
    public function destroy(Task $task, TaskImage $image): Response
    {
        $this->authorizeTask($task);

        $path = $image->path;

        DB::transaction(fn () => $image->delete());

        TaskImageStorage::disk()->delete($path);

        return response()->noContent();
    }

    // GET /tasks/{task}/images/{image}/content
    public function content(Task $task, TaskImage $image): StreamedResponse
    {
        $this->authorizeTask($task);

        $disk = TaskImageStorage::disk();

        abort_unless($disk->exists($image->path), 404);

        return $disk->response($image->path, $image->original_name, [
            'Content-Type'           => $image->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=86400',
        ], 'inline');
    }

    // ---------------- helper privat ----------------

    private function authorizeTask(Task $task): void
    {
        Gate::authorize('view', $task->column->board);
    }

    private function fileRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimetypes:' . implode(',', array_keys(self::EXTENSIONS)),
            'max:' . self::MAX_KB,
        ];
    }

    private function messages(): array
    {
        return [
            'images.required'    => 'Pilih minimal satu gambar.',
            'images.max'         => 'Maksimal ' . self::MAX_FILES . ' gambar per unggahan.',
            'images.*.mimetypes' => 'Gambar harus berformat JPEG, PNG, atau WebP.',
            'images.*.max'       => 'Ukuran gambar maksimal 5 MB.',
            'images.*.uploaded'  => 'Gambar gagal diunggah (kemungkinan melebihi batas ukuran server).',
            'image.required'     => 'Pilih gambar pengganti.',
            'image.mimetypes'    => 'Gambar harus berformat JPEG, PNG, atau WebP.',
            'image.max'          => 'Ukuran gambar maksimal 5 MB.',
            'image.uploaded'     => 'Gambar gagal diunggah (kemungkinan melebihi batas ukuran server).',
        ];
    }

    /** Simpan dengan nama acak; nama dari klien tidak pernah dipakai di disk. */
    private function storeFile(Task $task, UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $name = Str::lower((string) Str::ulid()) . '.' . self::EXTENSIONS[$mime];
        $size = $file->getSize();

        $path = TaskImageStorage::disk()->putFileAs(
            TaskImageStorage::directoryFor($task->id),
            $file,
            $name,
        );

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan gambar ke disk.');
        }

        $original = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())) ?? '');

        return [
            'original_name' => Str::limit($original !== '' ? $original : 'image.' . self::EXTENSIONS[$mime], 255, ''),
            'path'          => $path,
            'mime_type'     => $mime,
            'size_bytes'    => $size,
        ];
    }
}