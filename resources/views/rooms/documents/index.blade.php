<x-room-layout :room="$room" :title="'Arsip Digital — ' . $room->name" :header="'Arsip Digital ' . $room->name" subheader="Penyimpanan berkas terenkripsi akses privat (Anti-IDOR & Audit Unduhan)">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Unggah Arsip Baru</h2>
            <p class="text-xs text-slate-400 mt-1">Format diizinkan: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG (maks. 10 MB).</p>

            <form method="POST" action="{{ route('rooms.documents.store', $room->slug) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Judul Dokumen</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Sprin Tugas Bulan Desember" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Kategori Arsip</label>
                    <input type="text" name="category" value="{{ old('category', 'Surat Perintah') }}" required placeholder="Surat Perintah / Nota Dinas / Laporan" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Klasifikasi Visibilitas</label>
                    <select name="visibility" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                        <option value="room_only" @selected(old('visibility') === 'room_only')>Internal Ruangan ({{ $room->code }} Saja)</option>
                        <option value="public_internal" @selected(old('visibility') === 'public_internal')>Referensi Lintas Komando</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Berkas Arsip (Private Disk)</label>
                    <input type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300 hover:file:bg-cyan-400/25">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Tambahan</label>
                    <textarea name="notes" rows="2" placeholder="Keterangan nomor surat atau perihal..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Simpan ke Penyimpanan Privat
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-100">Repositori Dokumen {{ $room->code }}</h2>
                <form method="GET" action="{{ route('rooms.documents.index', $room->slug) }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul..." class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-cyan-400">
                    <select name="category" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-medium text-cyan-400 cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Dokumen</th>
                            <th class="px-4 py-3 font-medium">Kategori</th>
                            <th class="px-4 py-3 font-medium">Tipe &amp; Ukuran</th>
                            <th class="px-4 py-3 font-medium">Diunggah Oleh</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($documents as $document)
                            <tr class="hover:bg-slate-800/30">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $document->title }}</div>
                                    @if ($document->notes)
                                        <div class="text-xs text-slate-400 mt-0.5">{{ $document->notes }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-xs text-cyan-300">{{ $document->category }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">
                                    {{ strtoupper($document->file_type) }} &bull; {{ $document->formattedSize() }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-400 whitespace-nowrap">
                                    <div>{{ $document->uploader?->name ?? '-' }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $document->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('rooms.documents.download', [$room->slug, $document->id]) }}" class="px-2.5 py-1.5 rounded-lg bg-cyan-400/15 hover:bg-cyan-400 text-cyan-300 hover:text-slate-950 border border-cyan-400/30 text-xs font-medium transition">
                                            Unduh
                                        </a>
                                        <form method="POST" action="{{ route('rooms.documents.destroy', [$room->slug, $document->id]) }}" onsubmit="return confirm('Hapus arsip dokumen ini secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/25 text-rose-400 border border-rose-500/30 text-xs font-medium transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada arsip digital pada ruangan {{ $room->name }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($documents->hasPages())
                <div class="p-4 border-t border-slate-800">
                    {{ $documents->links() }}
                </div>
            @endif
        </section>
    </div>
</x-room-layout>
