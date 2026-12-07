<x-room-layout :room="$room" title="Realisasi, e-Monev & SAKTI — Perencanaan" header="Realisasi Anggaran, e-Monev & Revisi SAKTI" subheader="Pemantauan serapan anggaran bulanan Pasgegana, status e-Monev, dan log penajaman Astamarena Polri di SAKTI">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Input Realisasi &amp; Status SAKTI</h2>
            <form method="POST" action="{{ route('rooms.perencanaan.realizations.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tahun</label>
                        <input type="number" name="fiscal_year" value="2026" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Bulan (1-12)</label>
                        <input type="number" name="month" min="1" max="12" value="{{ now()->month }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Uraian Laporan</label>
                    <input type="text" name="title" required placeholder="Realisasi Anggaran Satuan Bulan Desember" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Pagu (Rp)</label>
                        <input type="number" name="pagu_amount" min="0" value="1500000000" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Realisasi (Rp)</label>
                        <input type="number" name="realization_amount" min="0" value="1350000000" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Checklist Status Aplikasi e-Monev</label>
                    <select name="emonev_status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="selesai">Selesai Input &amp; Terverifikasi</option>
                        <option value="proses_verifikasi">Proses Verifikasi</option>
                        <option value="belum_input">Belum Input</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="pasgegana_submitted" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400">
                    <span>Terkirim ke Pasgegana</span>
                </label>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Kode Revisi SAKTI (Opsional)</label>
                    <input type="text" name="sakti_revision_code" placeholder="REV-SAKTI-04/ASTAMARENA" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Log Penajaman Astamarena / Revisi SAKTI</label>
                    <textarea name="sakti_revision_notes" rows="2" placeholder="Rincian pergeseran akun belanja atau penajaman prioritas..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Lampiran Realisasi (Opsional)</label>
                    <input type="file" name="file" accept=".pdf,.xls,.xlsx,.doc,.docx" class="w-full text-xs text-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Data Realisasi
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Rekap Realisasi Bulanan, e-Monev &amp; Log SAKTI</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Periode</th>
                            <th class="px-4 py-3 font-medium">Serapan Anggaran</th>
                            <th class="px-4 py-3 font-medium">e-Monev &amp; Pasgegana</th>
                            <th class="px-4 py-3 font-medium">Log SAKTI</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($realizations as $item)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs text-cyan-400">{{ sprintf('%02d/%d', $item->month, $item->fiscal_year) }}</div>
                                    <div class="text-slate-200 text-xs font-medium">{{ $item->title }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                    <div class="text-emerald-400 font-semibold">{{ $item->percentage() }}%</div>
                                    <div class="text-slate-400">Rp {{ number_format($item->realization_amount, 0, ',', '.') }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-cyan-300">{{ $item->emonev_status }}</span>
                                    <div class="mt-1 {{ $item->pasgegana_submitted ? 'text-emerald-400' : 'text-amber-400' }}">
                                        {{ $item->pasgegana_submitted ? 'Sudah Lapor Pasgegana' : 'Belum Lapor' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-300">
                                    <div class="font-mono text-amber-300">{{ $item->sakti_revision_code ?? '-' }}</div>
                                    <div class="text-slate-400">{{ $item->sakti_revision_notes ?? 'Tanpa revisi' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($item->file_path)
                                            <a href="{{ route('rooms.perencanaan.realizations.download', $item->id) }}" class="text-xs text-cyan-400 hover:underline">Berkas</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.perencanaan.realizations.destroy', $item->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data realisasi anggaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
