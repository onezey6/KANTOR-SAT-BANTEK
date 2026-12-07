<x-room-layout :room="$room" title="Import Excel & Word — {{ $room->name }}" header="Import Data Excel & Word" subheader="Unggah file .xlsx, .csv, atau tabel Word (.docx) ke database {{ $room->name }}">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Form Upload File Excel / Word -->
        <section class="lg:col-span-5 p-6 rounded-2xl sal-card sal-card-split h-fit space-y-5">
            <div>
                <h2 class="text-base font-bold text-slate-50">Unggah File Excel / Word</h2>
                <p class="text-xs text-slate-400 mt-1">
                    Mendukung <span class="font-mono text-yellow-400">.xlsx</span>, <span class="font-mono text-yellow-400">.csv</span>, dan tabel di dalam dokumen Word <span class="font-mono text-yellow-400">.docx</span>.
                </p>
            </div>

            <form method="POST" action="{{ route('rooms.import.preview', $room->slug) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="import-title" class="block text-xs font-medium text-slate-300 mb-1.5">Judul Dataset / Dokumen *</label>
                    <input
                        id="import-title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        required
                        placeholder="Misal: Data Rekap {{ $room->code }} Bulan Ini"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400"
                    >
                </div>

                <div>
                    <label for="target-module" class="block text-xs font-medium text-slate-300 mb-1.5">Tujuan Penyimpanan Database *</label>
                    <select id="target-module" name="target_module" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                        <option value="general" @selected(old('target_module') === 'general')>Tabel Data {{ $room->name }} (Semua Kolom Bebas)</option>
                        <option value="activities" @selected(old('target_module') === 'activities')>Langsung Masuk ke Kegiatan Ruangan</option>
                        @if ($room->slug === 'logistik')
                            <option value="logistik_items" @selected(old('target_module') === 'logistik_items')>Langsung Masuk ke Inventaris Barang Logistik</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label for="import-file" class="block text-xs font-medium text-slate-300 mb-1.5">Pilih File (.xlsx, .csv, .docx) *</label>
                    <input
                        id="import-file"
                        name="file"
                        type="file"
                        accept=".xlsx,.csv,.txt,.docx"
                        required
                        class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs text-slate-200 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-yellow-400/20 file:text-yellow-300 file:font-semibold"
                    >
                </div>

                <div>
                    <label for="import-notes" class="block text-xs font-medium text-slate-300 mb-1.5">Catatan (Opsional)</label>
                    <input
                        id="import-notes"
                        name="notes"
                        type="text"
                        value="{{ old('notes') }}"
                        placeholder="Sumber data / periode..."
                        class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400"
                    >
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl sal-btn-gradient font-bold text-sm cursor-pointer">
                    Baca &amp; Preview Isi File
                </button>
            </form>

            <div class="pt-4 border-t border-yellow-400/15 space-y-2">
                <div class="text-xs font-semibold text-slate-300">Unduh Contoh Template CSV/Excel:</div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('rooms.import.template', ['room' => $room->slug, 'type' => 'general']) }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-200 hover:border-yellow-400">
                        ⬇ Template Umum
                    </a>
                    <a href="{{ route('rooms.import.template', ['room' => $room->slug, 'type' => 'activities']) }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-200 hover:border-yellow-400">
                        ⬇ Template Kegiatan
                    </a>
                    @if ($room->slug === 'logistik')
                        <a href="{{ route('rooms.import.template', ['room' => $room->slug, 'type' => 'logistik_items']) }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-yellow-400/35 text-xs text-yellow-300 hover:bg-yellow-400/10">
                            ⬇ Template Barang Logistik
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <!-- Preview & Riwayat Import -->
        <section class="lg:col-span-7 space-y-6">
            @if (is_array($preview) && ! empty($preview['rows']))
                <div class="p-5 rounded-2xl sal-card border-emerald-400/50 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-yellow-400/15 pb-3">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 border border-emerald-400/40 font-mono text-[11px] text-emerald-300">PREVIEW SIAP DISIMPAN</span>
                            <h3 class="text-base font-bold text-slate-50 mt-1">{{ $preview['title'] }}</h3>
                            <p class="text-xs text-slate-400">
                                File: <span class="font-mono text-yellow-400">{{ $preview['original_filename'] }}</span> &bull;
                                {{ count($preview['rows']) }} baris terdeteksi
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('rooms.import.cancel', $room->slug) }}">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300 cursor-pointer">
                                    Batal
                                </button>
                            </form>
                            <form method="POST" action="{{ route('rooms.import.commit', $room->slug) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">
                                    ✓ Simpan ke Database
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="overflow-x-auto max-h-72 rounded-xl border border-slate-800">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-950 text-yellow-300 border-b border-slate-800 sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 font-mono">#</th>
                                    @foreach ($preview['headers'] as $h)
                                        <th class="px-3 py-2 whitespace-nowrap">{{ $h }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/70">
                                @foreach (array_slice($preview['rows'], 0, 15) as $idx => $r)
                                    <tr class="hover:bg-slate-800/30">
                                        <td class="px-3 py-2 font-mono text-slate-500">{{ $idx + 1 }}</td>
                                        @foreach ($preview['headers'] as $h)
                                            <td class="px-3 py-2 text-slate-200 whitespace-nowrap">{{ $r[$h] ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($preview['rows']) > 15)
                        <div class="text-[11px] text-slate-400">Menampilkan 15 baris pertama dari total {{ count($preview['rows']) }} baris.</div>
                    @endif
                </div>
            @endif

            <div class="rounded-2xl sal-card overflow-hidden">
                <div class="px-5 py-4 border-b border-yellow-400/15 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-100">Riwayat Data Import {{ $room->name }}</h2>
                        <p class="text-xs text-slate-400">Seluruh data di bawah ini tersimpan terisolasi khusus di {{ $room->name }}.</p>
                    </div>
                    <span class="font-mono text-xs text-emerald-400">{{ $batches->total() }} file</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/80 text-slate-400 border-b border-yellow-400/15">
                            <tr>
                                <th class="px-4 py-3">Judul &amp; File</th>
                                <th class="px-4 py-3">Tujuan</th>
                                <th class="px-4 py-3">Baris</th>
                                <th class="px-4 py-3">Pengunggah</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            @forelse ($batches as $batch)
                                <tr class="hover:bg-slate-800/30">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-100">{{ $batch->title }}</div>
                                        <div class="font-mono text-[11px] text-yellow-400">{{ $batch->original_filename }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-[11px] text-emerald-300">{{ $batch->target_module }}</span>
                                    </td>
                                    <td class="px-4 py-3 font-mono font-bold text-slate-100 whitespace-nowrap">{{ $batch->row_count }}</td>
                                    <td class="px-4 py-3 text-slate-300 whitespace-nowrap">
                                        <div>{{ $batch->user?->name ?? 'Sistem' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $batch->created_at?->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('rooms.import.show', [$room->slug, $batch->id]) }}" class="px-2.5 py-1 rounded-lg bg-yellow-400/15 border border-yellow-400/35 text-yellow-300">Lihat Data</a>
                                            <a href="{{ route('rooms.import.export', [$room->slug, $batch->id]) }}" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 text-slate-200">CSV</a>
                                            <form method="POST" action="{{ route('rooms.import.destroy', [$room->slug, $batch->id]) }}" onsubmit="return confirm('Hapus dataset import ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/35 text-rose-300 cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada file Excel atau Word yang diimport di ruangan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($batches->hasPages())
                    <div class="px-4 py-3 border-t border-yellow-400/15">
                        {{ $batches->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-room-layout>
