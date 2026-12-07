<x-room-layout :room="$room" title="Dokumen Renja, DIPA & LKIP — Perencanaan" header="Repositori Renja, DIPA & LKIP" subheader="Pengelolaan dokumen strategis per Tahun Anggaran (Renstra, Ranrenja, Renja, Tapkin/Perkin, RKA-K/L, DIPA, LKIP, SAKIP)">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Tambah Dokumen Anggaran</h2>
            <form method="POST" action="{{ route('rooms.perencanaan.documents.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tahun Anggaran</label>
                        <input type="number" name="fiscal_year" value="{{ old('fiscal_year', 2026) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Kategori</label>
                        <select name="category" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nomor Dokumen / DIPA</label>
                    <input type="text" name="document_number" value="{{ old('document_number') }}" placeholder="SP DIPA-060.01.2.642010/2026" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Judul Dokumen</label>
                    <input type="text" name="title" value="{{ old('title') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Pagu (Rp)</label>
                        <input type="number" name="budget_ceiling" min="0" value="{{ old('budget_ceiling', 0) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Status</label>
                        <select name="status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            <option value="final">Final</option>
                            <option value="revisi">Revisi</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Berkas Privat (Opsional)</label>
                    <input type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx" class="w-full text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>
                <textarea name="notes" rows="2" placeholder="Catatan dokumen..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">{{ old('notes') }}</textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Dokumen
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-100">Daftar Dokumen Renja, DIPA &amp; SAKIP</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">TA / Kategori</th>
                            <th class="px-4 py-3 font-medium">Judul &amp; Nomor</th>
                            <th class="px-4 py-3 font-medium">Pagu Anggaran</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($documents as $doc)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-mono text-xs text-cyan-400">TA {{ $doc->fiscal_year }}</span>
                                    <div class="text-xs font-medium text-slate-200">{{ $doc->category }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-100 font-medium">{{ $doc->title }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $doc->document_number ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400 whitespace-nowrap">
                                    Rp {{ number_format($doc->budget_ceiling, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-slate-300">{{ $doc->status }}</span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($doc->file_path)
                                            <a href="{{ route('rooms.perencanaan.documents.download', $doc->id) }}" class="text-xs text-cyan-400 hover:underline">Unduh</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.perencanaan.documents.destroy', $doc->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada dokumen perencanaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
