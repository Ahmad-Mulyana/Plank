<x-plank-layout :title="'Edit TSK-' . $task->id . ' - ' . $board->name . ' - Plank'">
    <div class="px-6 pb-10 pt-4" x-data="{ editId: null, editCaption: '' }">
        <nav class="mb-4 text-xs text-gray-500">
            <a href="{{ route('boards.index') }}" class="hover:text-orange-600">Boards</a>
            <span class="mx-1">/</span>
            <a href="{{ route('boards.show', $board) }}" class="hover:text-orange-600">{{ $board->name }}</a>
            <span class="mx-1">/</span>
            <span class="text-gray-700">Edit TSK-{{ $task->id }}</span>
        </nav>

        {{--
          Form create/edit task (design/createEditTask.png).
          Variabel dari TaskController@formData:
            $board, $task, $columns, $people, $labels, $priorities,
            $selectedLabels, $columnId, $dueDate, $isOverdue
        --}}
        @php
            $editing   = $task->exists;
            $action    = $editing ? route('tasks.update', $task) : route('boards.tasks.store', $board);
            $boardUrl  = route('boards.show', $board);
            $column    = $columns->firstWhere('id', $columnId);
            $priority  = old('priority', $task->priority ?: 'medium');

            $prioritySelected = [
                'low'    => 'bg-emerald-100 text-emerald-700',
                'medium' => 'bg-amber-100 text-amber-700',
                'high'   => 'bg-red-100 text-red-700',
                'urgent' => 'bg-red-600 text-white',
            ];
        @endphp

        <div class="mx-auto max-w-4xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl">
            <div class="h-1 bg-gradient-to-r from-orange-600 to-emerald-600"></div>

            <form id="task-form" method="POST" action="{{ $action }}"
                  x-data="{
                      col: @js($column?->name),
                      prio: @js($priority),
                      sel: @js(array_map('strval', $selectedLabels)),
                  }">
                @csrf
                @if ($editing) @method('PUT') @endif

                {{-- HEADER --}}
                <div class="flex items-center gap-3 px-6 py-4 text-xs">
                    <span class="rounded bg-orange-50 px-2 py-1 font-semibold text-orange-700">
                        {{ $editing ? '# TSK-' . $task->id : '+ Tugas Baru' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded bg-orange-50 px-2 py-1 font-semibold text-gray-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-orange-600"></span>
                        <span x-text="col"></span>
                    </span>
                    <span class="text-gray-300">|</span>
                    <span class="truncate text-gray-500">{{ $board->name }}</span>
                    <a href="{{ $boardUrl }}" class="ml-auto text-lg leading-none text-gray-500 hover:text-gray-900" aria-label="Tutup">✕</a>
                </div>

                @if ($errors->any())
                    <div class="mx-6 mb-2 rounded-md bg-red-50 px-4 py-2 text-sm text-red-700">
                        <p class="font-semibold">Periksa kembali isian berikut:</p>
                        <ul class="mt-1 list-inside list-disc text-xs">
                            @foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-6 px-6 pb-6 md:grid-cols-[1fr_270px]">

                    {{-- KIRI --}}
                    <div class="min-w-0">
                        <div class="flex items-center justify-between text-xs">
                            <label for="task-title" class="font-semibold text-gray-700">Judul Tugas</label>
                            <span class="text-gray-400">Wajib diisi</span>
                        </div>
                        <input id="task-title" name="title" value="{{ old('title', $task->title) }}" required maxlength="255" autofocus
                               placeholder="mis. CRUD TaskController & BoardColumn"
                               class="mt-1 w-full border-0 border-b border-gray-200 px-1 py-2 text-lg font-bold text-gray-900 placeholder-gray-300 focus:border-orange-500 focus:ring-0">

                        <label for="task-desc" class="mt-5 flex items-center gap-1.5 text-xs font-semibold text-gray-700">
                            <svg class="h-3.5 w-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7V3Zm7 0v5h5M10 13h6M10 17h6"/></svg>
                            Deskripsi Lengkap
                        </label>
                        <textarea id="task-desc" name="description" rows="6" maxlength="5000"
                                  placeholder="Jelaskan detail pekerjaan, acuan, atau kriteria selesai…"
                                  class="mt-2 w-full rounded-lg border-0 bg-orange-50/60 p-4 text-sm leading-relaxed text-gray-800 placeholder-gray-400 focus:ring-2 focus:ring-orange-500">{{ old('description', $task->description) }}</textarea>

                        {{-- LABEL --}}
                        <p class="mt-5 flex items-center gap-1.5 text-xs font-semibold text-gray-700">
                            <svg class="h-3.5 w-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12V4h8l9 9-8 8-9-9Zm5-5.5h.01"/></svg>
                            Label Tugas
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @forelse ($labels as $label)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="labels[]" value="{{ $label->id }}" x-model="sel" class="sr-only">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition"
                                          :class="sel.includes('{{ $label->id }}') ? 'ring-2 ring-offset-1' : 'opacity-60 hover:opacity-100'"
                                          style="background-color: {{ $label->color }}1f; color: {{ $label->color }}; --tw-ring-color: {{ $label->color }}">
                                        <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $label->color }}"></span>
                                        {{ $label->name }}
                                        <span x-show="sel.includes('{{ $label->id }}')" x-cloak>✓</span>
                                    </span>
                                </label>
                            @empty
                                <span class="text-xs text-gray-500">Belum ada label.</span>
                            @endforelse

                            @if ($board->isOwnedBy(auth()->user()))
                                <a href="{{ route('members.show', $board) }}#labels"
                                   class="rounded-full bg-orange-50 px-2.5 py-1 text-xs text-gray-600 hover:bg-orange-100">+ Tambah Label</a>
                            @endif
                        </div>

                        {{-- LAMPIRAN GAMBAR --}}
                        <div class="mt-6 border-t border-gray-100 pt-5">
                            <p class="text-xs font-semibold text-gray-700">
                                Lampiran Gambar ({{ $task->images->count() }})
                            </p>

                            {{-- Upload (terhubung ke form #upload-task-images di bawah) --}}
                            <div class="mt-2 flex flex-wrap items-end gap-2 rounded-lg border border-dashed border-orange-200 bg-orange-50/40 p-3">
                                <input type="file" name="images[]" form="upload-task-images" accept="image/*" multiple required class="text-xs">
                                <input type="text" name="caption" form="upload-task-images" placeholder="Keterangan (opsional)"
                                    class="rounded-md border-gray-200 px-2 py-1 text-xs">
                                <button type="submit" form="upload-task-images"
                                        class="rounded-md bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-700">
                                    + Unggah
                                </button>
                            </div>

                            {{-- List Gambar (Read + Edit + Delete) --}}
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($task->images as $image)
                                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                                        <img src="{{ $image->url }}" alt="{{ $image->caption ?: $image->original_name }}"
                                            class="aspect-[4/3] w-full object-cover">
                                        <div class="p-2 text-xs">
                                            <p class="truncate font-medium">{{ $image->caption ?: $image->original_name }}</p>
                                            <div class="mt-2 flex gap-1">
                                                <button type="button" @click="editId = {{ $image->id }}; editCaption = @js($image->caption ?? '')"
                                                        class="flex-1 rounded bg-orange-50 py-1 text-[11px] font-semibold text-orange-700">
                                                    Edit
                                                </button>
                                                <button type="submit" form="delete-image-{{ $image->id }}"
                                                        onclick="return confirm('Hapus gambar ini?')"
                                                        class="flex-1 rounded bg-red-50 py-1 text-[11px] font-semibold text-red-600">
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- KANAN --}}
                    <aside class="space-y-4 rounded-xl bg-orange-50/70 p-4 text-xs">
                        <div>
                            <label for="task-assignee" class="flex items-center gap-1.5 font-semibold text-gray-700">👤 Penanggung Jawab (Assignee)</label>
                            <select id="task-assignee" name="assigned_to"
                                    class="mt-2 w-full rounded-lg border-0 bg-white py-2 text-sm shadow-sm focus:ring-2 focus:ring-orange-500">
                                <option value="">— Belum ditugaskan —</option>
                                @foreach ($people as $person)
                                    <option value="{{ $person->id }}" @selected((string) old('assigned_to', $task->assigned_to) === (string) $person->id)>
                                        {{ $person->name }} ({{ $person->email }}){{ $board->isOwnedBy($person) ? ' · Owner' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <p class="flex items-center gap-1.5 font-semibold text-gray-700">⚑ Prioritas</p>
                            <div class="mt-2 grid grid-cols-4 gap-1 rounded-lg bg-white p-1 shadow-sm">
                                @foreach ($priorities as $value => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="priority" value="{{ $value }}" x-model="prio" class="sr-only">
                                        <span class="block rounded-md px-1 py-1.5 text-center text-[11px] font-medium text-gray-600"
                                              :class="prio === '{{ $value }}' ? '{{ $prioritySelected[$value] }}' : 'hover:bg-gray-50'">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="task-due" class="flex items-center gap-1.5 font-semibold text-gray-700">📅 Tenggat Waktu (Due Date)</label>
                            <div class="mt-2 rounded-lg bg-white p-2 shadow-sm">
                                <input id="task-due" type="date" name="due_date" value="{{ $dueDate }}"
                                       class="w-full rounded-md border-0 p-1 text-sm font-medium focus:ring-2 focus:ring-orange-500">
                                @if ($isOverdue)
                                    <x-kanban.overdue-alert class="mt-2">Status: Lewat Tenggat (Overdue)</x-kanban.overdue-alert>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="task-column" class="flex items-center gap-1.5 font-semibold text-gray-700">▥ Kolom Posisi</label>
                            <select id="task-column" name="board_column_id" required
                                    @change="col = $event.target.selectedOptions[0].text.trim()"
                                    class="mt-2 w-full rounded-lg border-0 bg-white py-2 text-sm shadow-sm focus:ring-2 focus:ring-orange-500">
                                @foreach ($columns as $c)
                                    <option value="{{ $c->id }}" @selected($c->id === $columnId)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($editing && $task->creator)
                            <p class="rounded-lg bg-orange-100/60 px-3 py-2 text-[11px] leading-relaxed text-gray-600">
                                ⓘ Dibuat oleh:
                                <strong class="text-gray-800">{{ $task->creator->email }}</strong>
                                @if ($board->isOwnedBy($task->creator)) <span class="font-semibold text-orange-700">(Owner)</span> @endif
                                <br>pada {{ $task->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            </p>
                        @endif
                    </aside>
                </div>

                {{-- FOOTER --}}
                <div class="flex items-center justify-between gap-3 bg-orange-50/60 px-6 py-4">
                    @if ($editing)
                        <button type="submit" form="delete-task"
                                onclick="return confirm('Hapus tugas ini? Tindakan ini tidak bisa dibatalkan.')"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600 hover:text-red-800">🗑 Hapus Tugas</button>
                    @else
                        <span></span>
                    @endif

                    <div class="flex items-center gap-2">
                        <x-ui.button :href="$boardUrl" variant="outline">Batal</x-ui.button>
                        <x-ui.button type="submit">✓ {{ $editing ? 'Simpan Perubahan' : 'Buat Tugas' }}</x-ui.button>
                    </div>
                </div>
            </form>

            @if ($editing)
                <form id="delete-task" method="POST" action="{{ route('tasks.destroy', $task) }}" class="hidden">
                    @csrf @method('DELETE')
                </form>

                <form id="upload-task-images" method="POST" action="{{ route('tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="hidden">
                    @csrf
                </form>

                @foreach ($task->images as $image)
                    <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('tasks.attachments.destroy', [$task, $image]) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                @endforeach
            @endif
        </div>

        {{-- MODAL EDIT GAMBAR --}}
<div x-show="editId !== null" x-cloak
     @keydown.escape.window="editId = null"
     @click.self="editId = null"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">

    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900">Edit Lampiran Gambar</h3>
            <button type="button" @click="editId = null" class="text-gray-400 hover:text-gray-700">✕</button>
        </div>

        <form method="POST" :action="'{{ url('/tasks/' . $task->id . '/attachments') }}/' + editId" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @method('PATCH')

            <div>
                <label class="block text-xs font-semibold text-gray-700">Keterangan Gambar</label>
                <input type="text" name="caption" x-model="editCaption" maxlength="255"
                       placeholder="Tulis keterangan..."
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700">Ganti Gambar (opsional)</label>
                <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-xs">
                <p class="mt-1 text-[11px] text-gray-400">Kosongkan jika cuma mau ganti keterangan.</p>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editId = null"
                        class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

    </div>
</x-plank-layout>
