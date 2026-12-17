<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskImage;
use App\Support\TaskImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Versi web (redirect) dari CRUD gambar. TaskImageController tetap untuk API JSON. */
class TaskAttachmentController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task->column->board);

        $request->validate([
            'images'   => ['required', 'array', 'max:10'],
            'images.*' => TaskImageStorage::RULES,
            'caption'  => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($request->file('images') as $file) {
            $task->images()->create(
                TaskImageStorage::store($task->id, $file) + ['caption' => $request->input('caption')]
            );
        }

        return back()->with('status', 'Gambar berhasil diunggah.');
    }

    public function update(Request $request, Task $task, TaskImage $image): RedirectResponse
    {
        Gate::authorize('view', $task->column->board);

        $request->validate([
            'image'   => ['nullable', ...TaskImageStorage::RULES],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $data    = ['caption' => $request->input('caption')];
        $oldPath = null;

        if ($request->hasFile('image')) {
            $oldPath = $image->path;
            $data   += TaskImageStorage::store($task->id, $request->file('image'));
        }

        $image->update($data);

        if ($oldPath) {
            TaskImageStorage::disk()->delete($oldPath);
        }

        return back()->with('status', 'Gambar diperbarui.');
    }

    public function destroy(Task $task, TaskImage $image): RedirectResponse
    {
        Gate::authorize('view', $task->column->board);

        $image->delete();
        TaskImageStorage::disk()->delete($image->path);

        return back()->with('status', 'Gambar dihapus.');
    }
}