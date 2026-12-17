<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\TaskImageStorage;

/**
 * Halaman create / edit task (design/createEditTask.png).
 * Pemilik dan semua anggota board boleh membuat, mengubah, memindahkan,
 * dan menghapus task di board tersebut.
 */
class TaskController extends Controller
{
    private const PRIORITIES = [
        'low'    => 'Low',
        'medium' => 'Medium',
        'high'   => 'High',
        'urgent' => 'Urgent',
    ];

    // GET /boards/{board}/tasks/create?column=ID  -> boards.tasks.create
    public function create(Request $request, Board $board): View
    {
        Gate::authorize('view', $board);

        $columns  = $board->columns()->get();
        $columnId = (int) $request->query('column');

        // kolom dari query string harus milik board ini; kalau tidak, pakai kolom pertama
        if (! $columns->contains('id', $columnId)) {
            $columnId = $columns->first()?->id;
        }

        return view('tasks.create', $this->formData($board, new Task([
            'board_column_id' => $columnId,
            'priority'        => 'medium',
        ])));
    }

    // POST /boards/{board}/tasks  -> boards.tasks.store
    public function store(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('view', $board);

        $data   = $this->validated($request, $board);
        $labels = $data['labels'] ?? [];
        unset($data['labels']);

                $request->validate([
            'images'     => ['nullable', 'array', 'max:10'],
            'images.*'   => TaskImageStorage::RULES,
            'captions'   => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $data, $labels) {
            $task = Task::create($data + [
                'created_by' => $request->user()->id,
                'position'   => $this->nextPosition((int) $data['board_column_id']),
            ]);

            $task->labels()->sync($labels);

            foreach ($request->file('images', []) as $i => $file) {
                $task->images()->create(
                    TaskImageStorage::store($task->id, $file) + ['caption' => $request->input("captions.$i")]
                );
            }
        });

        return redirect()
            ->route('boards.show', $board)
            ->with('status', 'Tugas berhasil dibuat.');
    }

    // GET /tasks/{task}/edit  -> tasks.edit
    public function edit(Task $task): View
    {
        $board = $this->boardOf($task);
        Gate::authorize('view', $board);

        $task->load(['labels:id', 'creator:id,name,email']);

        $task->load(['labels:id', 'creator:id,name,email', 'images']);

        return view('tasks.edit', $this->formData($board, $task));
    }

    // PUT /tasks/{task}  -> tasks.update
    public function update(Request $request, Task $task): RedirectResponse
    {
        $board = $this->boardOf($task);
        Gate::authorize('view', $board);

        $data   = $this->validated($request, $board);
        $labels = $data['labels'] ?? [];
        unset($data['labels']);

        DB::transaction(function () use ($task, $data, $labels) {
            // pindah kolom lewat form -> taruh di urutan paling bawah kolom tujuan
            if ((int) $data['board_column_id'] !== $task->board_column_id) {
                $data['position'] = $this->nextPosition((int) $data['board_column_id']);
            }

            $task->update($data);
            $task->labels()->sync($labels);
        });

        return redirect()
            ->route('boards.show', $board)
            ->with('status', 'Perubahan tugas disimpan.');
    }

    // DELETE /tasks/{task}  -> tasks.destroy
        public function destroy(Task $task): RedirectResponse
    {
        $board = $this->boardOf($task);
        Gate::authorize('view', $board);

        // file gambar ikut terhapus lewat event 'deleted' di model Task
        $task->delete();

        return redirect()
            ->route('boards.show', $board)
            ->with('status', 'Tugas berhasil dihapus.');
    }
    
    // PATCH /tasks/{task}/move  (dir = prev|next)  -> tasks.move
    // Dipakai tombol panah ← → di kartu Kanban.
    public function move(Request $request, Task $task): RedirectResponse
    {
        $board = $this->boardOf($task);
        Gate::authorize('view', $board);

        $dir = $request->validate(['dir' => ['required', 'in:prev,next']])['dir'];

        $ids     = $board->columns()->pluck('id')->values();
        $current = $ids->search($task->board_column_id);
        $target  = $ids->get($dir === 'next' ? $current + 1 : $current - 1);

        if ($current === false || $target === null || ($dir === 'prev' && $current === 0)) {
            return redirect()
                ->route('boards.show', $board)
                ->with('error', 'Tugas tidak bisa dipindahkan ke arah itu.');
        }

        $task->update([
            'board_column_id' => $target,
            'position'        => $this->nextPosition($target),
        ]);

        return redirect()->route('boards.show', $board);
    }

    // ------------------------------------------------------------------
    // Helper privat
    // ------------------------------------------------------------------

    private function boardOf(Task $task): Board
    {
        return $task->column->board;
    }

    /**
     * Posisi paling bawah di sebuah kolom.
     * (Tanpa lewat relasi column->tasks() karena relasi itu membawa orderBy,
     * yang bikin query agregat gagal di MySQL ONLY_FULL_GROUP_BY.)
     */
    private function nextPosition(int $columnId): int
    {
        return (int) Task::where('board_column_id', $columnId)->max('position') + 1;
    }

    /** Pemilik + anggota board, tanpa duplikat. */
    private function people(Board $board): Collection
    {
        return $board->members()->get(['users.id', 'users.name', 'users.email'])
            ->prepend($board->owner)
            ->unique('id')
            ->values();
    }

    private function validated(Request $request, Board $board): array
    {
        $peopleIds = $this->people($board)->pluck('id')->all();

        $data = $request->validate([
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string', 'max:5000'],
            'priority'        => ['required', Rule::in(array_keys(self::PRIORITIES))],
            'due_date'        => ['nullable', 'date'],
            'board_column_id' => [
                'required',
                Rule::exists('board_columns', 'id')->where('board_id', $board->id),
            ],
            'assigned_to'     => ['nullable', Rule::in($peopleIds)],
            'labels'          => ['nullable', 'array'],
            'labels.*'        => [
                'integer',
                Rule::exists('labels', 'id')->where('board_id', $board->id),
            ],
        ], [
            'title.required'           => 'Judul tugas wajib diisi.',
            'board_column_id.exists'   => 'Kolom tidak valid untuk board ini.',
            'assigned_to.in'           => 'Penanggung jawab harus anggota board ini.',
            'labels.*.exists'          => 'Label tidak valid untuk board ini.',
        ]);

        $data['assigned_to'] = $data['assigned_to'] ?? null;

        return $data;
    }

    /** Data untuk partial tasks/_form. */
    private function formData(Board $board, Task $task): array
    {
        $board->loadMissing('owner:id,name,email');

        $columns   = $board->columns()->get(['id', 'board_id', 'name', 'position']);
        $lastId    = $columns->last()?->id;
        $columnId  = (int) old('board_column_id', $task->board_column_id);
        $dueDate   = old('due_date', $task->due_date?->format('Y-m-d'));

        $selectedLabels = collect(old('labels', $task->exists ? $task->labels->pluck('id')->all() : []))
            ->map(fn ($id) => (int) $id)
            ->all();

        return [
            'board'          => $board,
            'task'           => $task,
            'columns'        => $columns,
            'people'         => $this->people($board),
            'labels'         => $board->labels()->orderBy('name')->get(['id', 'board_id', 'name', 'color']),
            'priorities'     => self::PRIORITIES,
            'selectedLabels' => $selectedLabels,
            'columnId'       => $columnId,
            'dueDate'        => $dueDate,
            // task di kolom terakhir (Done) tidak dianggap overdue
            'isOverdue'      => $task->exists && $task->is_overdue && $columnId !== $lastId,
        ];
    }
}
