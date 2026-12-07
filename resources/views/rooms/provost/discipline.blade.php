<x-room-layout :room="$room" title="Catatan Pembinaan Disiplin — Provost" header="Catatan Pengawasan & Pembinaan Disiplin" subheader="Log pengingat preventif dan pembinaan anggota agar terhindar dari pelanggaran disiplin/kode etik">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Pembinaan / Pengingat</h2>
            <form method="POST" action="{{ route('rooms.provost.discipline.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Tanggal Pengawasan</label>
                    <input type="date" name="note_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="rank" required placeholder="Pangkat" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <input type="text" name="member_nrp" required placeholder="NRP" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <input type="text" name="member_name" required placeholder="Nama Personel" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <select name="category" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="Pengingat Disiplin">Pengingat Disiplin</option>
                    <option value="Pengawasan Apel">Pengawasan Apel</option>
                    <option value="Kerapihan Sikap Tampang">Kerapihan Sikap Tampang</option>
                    <option value="Konseling Preventif">Konseling Preventif</option>
                </select>
                <textarea name="summary" rows="3" required placeholder="Uraian arahan/pengingat pembinaan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <select name="follow_up_status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="terpantau_baik">Terpantau Baik</option>
                    <option value="pembinaan_lanjut">Pembinaan Lanjut</option>
                </select>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Catatan Pembinaan
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Log Pembinaan &amp; Gaktibplin Preventif</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal</th>
                            <th class="px-4 py-3 font-medium">Anggota</th>
                            <th class="px-4 py-3 font-medium">Kategori &amp; Arahan</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($notes as $n)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-slate-400 whitespace-nowrap">{{ $n->note_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium text-slate-100">{{ $n->rank }} {{ $n->member_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">NRP {{ $n->member_nrp }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs font-medium text-cyan-400">{{ $n->category }}</span>
                                    <p class="text-xs text-slate-300 mt-0.5">{{ $n->summary }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded border font-mono text-xs {{ $n->follow_up_status === 'terpantau_baik' ? 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30' : 'text-amber-400 bg-amber-400/10 border-amber-400/30' }}">
                                        {{ $n->follow_up_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.provost.discipline.destroy', $n->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada catatan pembinaan disiplin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
