<x-plank-layout :title="'Tugas Baru - ' . $board->name . ' - Plank'">
    <div class="px-6 pb-10 pt-4">
        <nav class="mb-4 text-xs text-gray-500">
            <a href="{{ route('boards.index') }}" class="hover:text-orange-600">Boards</a>
            <span class="mx-1">/</span>
            <a href="{{ route('boards.show', $board) }}" class="hover:text-orange-600">{{ $board->name }}</a>
            <span class="mx-1">/</span>
            <span class="text-gray-700">Tugas Baru</span>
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

            <form id="task-form" method="POST" action="{{ $action }}" enctype="multipart/form-data"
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
                        <div class="mt-6 border-t border-gray-100 pt-5" x-data="taskImages()">
                            <p class="text-xs font-semibold text-gray-700">
                                Lampiran Gambar (<span x-text="items.length"></span>)
                            </p>

                            <div class="mt-2 rounded-lg border border-dashed border-orange-200 bg-orange-50/40 p-3">
                                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="text-xs"
                                       @change="add($event)">
                                <p class="mt-1 text-[11px] text-gray-400">JPG, PNG, WebP. Maks. 5 MB per file, 10 file.</p>
                            </div>

                            {{-- input ini yang benar-benar dikirim ke server --}}
                            <input type="file" name="images[]" multiple x-ref="files" class="hidden">

                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <template x-for="(item, i) in items" :key="item.key">
                                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white p-2 text-xs">
                                        <img :src="item.url" :alt="item.file.name" class="aspect-[4/3] w-full rounded object-cover">
                                        <p class="mt-1 truncate font-medium" x-text="item.file.name"></p>
                                        <input type="text" name="captions[]" x-model="item.caption" maxlength="255"
                                               placeholder="Keterangan" class="mt-1 w-full rounded-md border-gray-200 px-2 py-1 text-xs">
                                        <div class="mt-2 flex gap-1">
                                            <label class="flex-1 cursor-pointer rounded bg-orange-50 py-1 text-center text-[11px] font-semibold text-orange-700">
                                                Ganti
                                                <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden"
                                                       @change="replace(i, $event)">
                                            </label>
                                            <button type="button" @click="remove(i)"
                                                    class="flex-1 rounded bg-red-50 py-1 text-[11px] font-semibold text-red-600">Hapus</button>
                                        </div>
                                    </div>
                                </template>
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

                        <div class="mt-6 border-t border-gray-100 pt-5" x-data="taskImages()">
                            <p class="text-xs font-semibold text-gray-700">
                                Lampiran Gambar (<span x-text="items.length"></span>)
                            </p>

                            <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="mt-2 text-xs"
                                    @change="add($event)">
                            <p class="mt-1 text-[11px] text-gray-400">JPG, PNG, WebP. Maks. 5 MB per file, 10 file.</p>

                            {{-- input ini yang benar-benar dikirim ke server --}}
                            <input type="file" name="images[]" multiple x-ref="files" class="hidden">

                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <template x-for="(item, i) in items" :key="item.key">
                                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white p-2 text-xs">
                                        <img :src="item.url" :alt="item.file.name" class="aspect-[4/3] w-full rounded object-cover">
                                        <p class="mt-1 truncate font-medium" x-text="item.file.name"></p>
                                        <input type="text" name="captions[]" x-model="item.caption" maxlength="255"
                                                placeholder="Keterangan" class="mt-1 w-full rounded-md border-gray-200 px-2 py-1 text-xs">
                                        <div class="mt-2 flex gap-1">
                                            <label class="flex-1 cursor-pointer rounded bg-orange-50 py-1 text-center text-[11px] font-semibold text-orange-700">
                                                Ganti
                                                <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden"
                                                        @change="replace(i, $event)">
                                            </label>
                                            <button type="button" @click="remove(i)"
                                                    class="flex-1 rounded bg-red-50 py-1 text-[11px] font-semibold text-red-600">Hapus</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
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
            @endif
        </div>

    </div>

    <script>
    function taskImages() {
        let key = 0;

        return {
            items: [],
            valid(file) {
                const ok = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 5 * 1024 * 1024;
                if (! ok) alert(file.name + ': harus JPG/PNG/WebP dan maksimal 5 MB.');
                return ok;
            },
            make(file, caption = '') {
                return { key: ++key, file, caption, url: URL.createObjectURL(file) };
            },
            add(e) {
                for (const file of e.target.files) {
                    if (this.items.length < 10 && this.valid(file)) this.items.push(this.make(file));
                }
                e.target.value = '';
                this.sync();
            },
            replace(i, e) {
                const file = e.target.files[0];
                if (file && this.valid(file)) {
                    URL.revokeObjectURL(this.items[i].url);
                    this.items.splice(i, 1, this.make(file, this.items[i].caption));
                    this.sync();
                }
                e.target.value = '';
            },
            remove(i) {
                URL.revokeObjectURL(this.items[i].url);
                this.items.splice(i, 1);
                this.sync();
            },
            sync() {
                const data = new DataTransfer();
                this.items.forEach(item => data.items.add(item.file));
                this.$refs.files.files = data.files;
            },
        };
    }
</script>
</x-plank-layout>
