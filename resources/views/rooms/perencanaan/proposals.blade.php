<x-room-layout :room="$room" title="Usulan Anggaran & ATK — Perencanaan" header="Usulan Anggaran Operasional & Belanja ATK Satuan" subheader="Pengajuan kebutuhan alsus, SAR, logistik lapangan, latihan, serta log belanja ATK dan barang cetak">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Buat Usulan Anggaran / ATK</h2>
            <form method="POST" action="{{ route('rooms.perencanaan.proposals.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Kategori</label>
                        <select name="proposal_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            @foreach ($types as $t)
                                <option value="{{ $t }}">{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tahun Anggaran</label>
                        <input type="number" name="fiscal_year" value="2027" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Uraian Kebutuhan</label>
                    <input type="text" name="title" required placeholder="Pengadaan Alsus Deteksi & Belanja ATK TW-1" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nilai Usulan (Rp)</label>
                    <input type="number" name="proposed_amount" min="0" value="75000000" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <select name="priority" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="tinggi">Prioritas Tinggi</option>
                        <option value="sedang">Prioritas Sedang</option>
                        <option value="rutin">Rutin</option>
                    </select>
                    <select name="status" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="diajukan">Diajukan</option>
                        <option value="direviu">Direviu</option>
                        <option value="disetujui">Disetujui</option>
                    </select>
                </div>
                <textarea name="notes" rows="2" placeholder="Spesifikasi singkat / volume..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Usulan
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Usulan Anggaran &amp; Log Belanja ATK</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kategori &amp; TA</th>
                            <th class="px-4 py-3 font-medium">Uraian</th>
                            <th class="px-4 py-3 font-medium">Nilai Usulan</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($proposals as $prop)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="text-xs font-medium text-cyan-400">{{ $prop->proposal_type }}</div>
                                    <div class="font-mono text-xs text-slate-500">TA {{ $prop->fiscal_year }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-100 font-medium">{{ $prop->title }}</div>
                                    <div class="text-xs text-slate-400">{{ $prop->notes }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400 whitespace-nowrap">
                                    Rp {{ number_format($prop->proposed_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('rooms.perencanaan.proposals.status', $prop->id) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="px-2 py-1 rounded bg-slate-950 border border-slate-700 text-xs text-slate-200">
                                            @foreach (['diajukan', 'direviu', 'disetujui'] as $st)
                                                <option value="{{ $st }}" @selected($prop->status === $st)>{{ ucfirst($st) }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.perencanaan.proposals.destroy', $prop->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada usulan anggaran atau log ATK.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
