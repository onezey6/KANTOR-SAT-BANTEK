<x-room-layout :room="$room" title="Laporan Bulanan Pasgegana — Perencanaan" header="Rekap Laporan Bulanan Pasgegana" subheader="Kompilasi capaian bulanan satuan dan dokumentasi pengiriman ke Pasgegana">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Unggah Laporan Bulanan</h2>
            <form method="POST" action="{{ route('rooms.perencanaan.monthly-reports.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Periode</label>
                        <input type="text" name="period_label" value="{{ old('period_label', 'Desember 2026') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal Lapor</label>
                        <input type="date" name="report_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Judul Laporan</label>
                    <input type="text" name="title" required placeholder="Laporan Bulanan Satuan Bantek ke Pasgegana" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Status Pengiriman</label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="terkirim_pasgegana">Terkirim ke Pasgegana</option>
                        <option value="draft">Draft Internal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Ringkasan Capaian</label>
                    <textarea name="summary" rows="3" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Berkas Laporan / Dokumentasi</label>
                    <input type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Laporan Bulanan
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Arsip Laporan Bulanan Pasgegana</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Periode</th>
                            <th class="px-4 py-3 font-medium">Judul &amp; Ringkasan</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($reports as $rep)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono text-xs text-cyan-400">{{ $rep->period_label }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $rep->report_date->format('d/m/Y') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $rep->title }}</div>
                                    <div class="text-xs text-slate-400">{{ $rep->summary }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded border text-xs font-mono {{ $rep->status === 'terkirim_pasgegana' ? 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30' : 'text-amber-400 bg-amber-400/10 border-amber-400/30' }}">
                                        {{ $rep->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($rep->file_path)
                                            <a href="{{ route('rooms.perencanaan.monthly-reports.download', $rep->id) }}" class="text-xs text-cyan-400 hover:underline">Unduh</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.perencanaan.monthly-reports.destroy', $rep->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada laporan bulanan Pasgegana.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
