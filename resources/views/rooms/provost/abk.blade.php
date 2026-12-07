<x-room-layout :room="$room" title="Upload & Arsip ABK — Provost" header="Upload & Arsip ABK Bulanan" subheader="Penyimpanan cepat berkas Analisis Beban Kerja (ABK) anggota per bulan/tahun di private storage">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Unggah Cepat Berkas ABK</h2>
            <form method="POST" action="{{ route('rooms.provost.abk.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tahun</label>
                        <input type="number" name="year" value="{{ old('year', 2026) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Bulan (1-12)</label>
                        <input type="number" name="month" min="1" max="12" value="{{ old('month', now()->month) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Judul Rekap ABK</label>
                    <input type="text" name="title" required placeholder="Rekap ABK Personel Bulan Desember" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Jumlah Anggota Tercakup</label>
                    <input type="number" name="member_count" min="0" value="48" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Berkas ABK (PDF/XLSX/DOCX maks 10 MB)</label>
                    <input type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>
                <textarea name="notes" rows="2" placeholder="Catatan kelengkapan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Unggah ke Arsip ABK
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Arsip ABK per Bulan/Tahun</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Periode</th>
                            <th class="px-4 py-3 font-medium">Judul Berkas</th>
                            <th class="px-4 py-3 font-medium">Cakupan</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($archives as $abk)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-cyan-400 whitespace-nowrap">{{ sprintf('%02d / %d', $abk->month, $abk->year) }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $abk->title }}</div>
                                    <div class="text-xs text-slate-400">{{ $abk->notes }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400">{{ $abk->member_count }} anggota</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('rooms.provost.abk.download', $abk->id) }}" class="text-xs text-cyan-400 hover:underline">Unduh</a>
                                        <form method="POST" action="{{ route('rooms.provost.abk.destroy', $abk->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada arsip ABK terunggah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
