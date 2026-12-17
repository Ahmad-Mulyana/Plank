<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TaskImageController extends Controller
{
    // CREATE: Upload satu atau banyak gambar
    public function store(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task->column->board);

        $validated = $request->validate([
            'images'   => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'caption'  => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($request->file('images') as $file) {
            $path = $file->store("task-images/{$task->id}", 'public');

            $task->images()->create([
                'path'          => $path,
                'original_name' => $file->getClientOriginalName(),
                'caption'       => $validated['caption'] ?? null,
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
                'uploaded_by'   => $request->user()->id,
            ]);
        }

        return redirect()->route('tasks.edit', $task)->with('status', 'Gambar berhasil diunggah.');
    }

    // UPDATE: Edit keterangan atau ganti file gambar
    public function update(Request $request, TaskImage $taskImage): RedirectResponse
    {
        $task = $taskImage->task;
        Gate::authorize('view', $task->column->board);

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
            'image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ]);

        $updates = ['caption' => $validated['caption'] ?? null];

        if ($request->hasFile('image')) {
            $file    = $request->file('image');
            $oldPath = $taskImage->path;

            $updates['path']          = $file->store("task-images/{$task->id}", 'public');
            $updates['original_name'] = $file->getClientOriginalName();
            $updates['mime_type']     = $file->getMimeType();
            $updates['size']          = $file->getSize();

            // hapus file lama dari storage supaya nggak menumpuk
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $taskImage->update($updates);

        return redirect()->route('tasks.edit', $task)->with('status', 'Gambar berhasil diperbarui.');
    }

    // DELETE: Hapus file fisik dan record database
    public function destroy(TaskImage $taskImage): RedirectResponse
    {
        $task = $taskImage->task;
        Gate::authorize('view', $task->column->board);

        if ($taskImage->path && Storage::disk('public')->exists($taskImage->path)) {
            Storage::disk('public')->delete($taskImage->path);
        }

        $taskImage->delete();

        return redirect()->route('tasks.edit', $task)->with('status', 'Gambar berhasil dihapus.');
    }
}