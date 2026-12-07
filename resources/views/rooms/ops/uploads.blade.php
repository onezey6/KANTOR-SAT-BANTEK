<x-room-layout :room="$room" title="Pusat Upload File Ops — Ruang Ops" header="Pusat Upload & Verifikasi File Ruang Ops" subheader="Unggah file PDF, Word, Excel, dan JPG untuk laporan kegiatan, administrasi, surat tugas, dokumentasi, dan data personel ke penyimpanan privat">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Upload File Operasional</h2>
            <p class="text-xs text-slate-400 mt-1">Format didukung: PDF, DOC/DOCX, XLS/XLSX, JPG/PNG (maks. 15 MB) dengan verifikasi tersimpan.</p>

            <form method="POST" action="{{ route('rooms.ops.uploads.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Kategori Berkas</label>
                    <select name="file_category" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('file_category') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal Berkas</label>
                        <input type="date" name="document_date" value="{{ old('document_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Sumber Personel</label>
                        <input type="text" name="personnel_source" value="{{ old('personnel_source') }}" placeholder="Staf / Tim Ops" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Judul / Nama Berkas</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Rekap Data Personel BKO & Sprin Tugas" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Pilih File (PDF / Word / Excel / JPG)</label>
                    <input type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Keterangan</label>
                    <textarea name="notes" rows="2" placeholder="Catatan hasil pelaksanaan tugas atau isi berkas..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Unggah &amp; Verifikasi Penyimpanan
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-100">Daftar File Terverifikasi di Sistem</h2>
                <form method="GET" action="{{ route('rooms.ops.uploads.index') }}" class="flex flex-wrap items-center gap-2">
                    <select name="file_category" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="document_date" value="{{ $selectedDate }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-cyan-400 cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal &amp; Kategori</th>
                            <th class="px-4 py-3 font-medium">Berkas &amp; Sumber</th>
                            <th class="px-4 py-3 font-medium">Status Simpan</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($uploads as $file)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono text-xs text-cyan-400">{{ $file->document_date->format('d/m/Y') }}</div>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-[11px] text-slate-200">{{ $file->file_category }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $file->title }}</div>
                                    <div class="font-mono text-xs text-slate-400">{{ $file->original_name }} ({{ strtoupper($file->file_type) }} &bull; {{ $file->formattedSize() }})</div>
                                    @if ($file->personnel_source)
                                        <div class="text-[11px] text-slate-500">Dari: {{ $file->personnel_source }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($file->is_verified_stored)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/30 text-emerald-400 text-xs font-medium">Tersimpan Privat</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-rose-500/15 border border-rose-500/30 text-rose-400 text-xs font-medium">Perlu Cek</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('rooms.ops.uploads.download', $file->id) }}" class="px-2.5 py-1 rounded bg-cyan-400/15 text-cyan-300 border border-cyan-400/30 text-xs">Unduh</a>
                                        <form method="POST" action="{{ route('rooms.ops.uploads.destroy', $file->id) }}" onsubmit="return confirm('Hapus file ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada file yang diunggah ke Pusat Upload Ops.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($uploads->hasPages())
                <div class="p-4 border-t border-slate-800">{{ $uploads->links() }}</div>
            @endif
        </section>
    </div>
</x-room-layout>
