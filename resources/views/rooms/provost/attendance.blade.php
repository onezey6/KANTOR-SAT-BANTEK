<x-room-layout :room="$room" title="Absen Bulanan Rutin — Provost" header="Rekap Absen Bulanan Rutin Anggota" subheader="Pencatatan kehadiran apel dan rekapitulasi disiplin waktu personel satuan">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Input Rekap Kehadiran</h2>
            <form method="POST" action="{{ route('rooms.provost.attendance.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tahun</label>
                        <input type="number" name="year" value="2026" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Bulan</label>
                        <input type="number" name="month" min="1" max="12" value="{{ now()->month }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="rank" required placeholder="Pangkat (Bripda/Aipda)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <input type="text" name="member_nrp" required placeholder="NRP" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <input type="text" name="member_name" required placeholder="Nama Lengkap Anggota" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <div class="grid grid-cols-4 gap-2">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Hadir</label>
                        <input type="number" name="present_days" value="22" min="0" max="31" required class="w-full px-2 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-emerald-400">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Izin/Cuti</label>
                        <input type="number" name="leave_days" value="0" min="0" max="31" required class="w-full px-2 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-cyan-400">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Sakit</label>
                        <input type="number" name="sick_days" value="0" min="0" max="31" required class="w-full px-2 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-amber-400">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">TK</label>
                        <input type="number" name="absent_days" value="0" min="0" max="31" required class="w-full px-2 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-rose-400">
                    </div>
                </div>
                <input type="text" name="notes" placeholder="Keterangan penugasan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Rekap Absen
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Tabel Kehadiran Bulanan Anggota</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Periode</th>
                            <th class="px-4 py-3 font-medium">Personel</th>
                            <th class="px-4 py-3 font-medium">Hadir / Izin / Sakit / TK</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($records as $rec)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-cyan-400">{{ sprintf('%02d/%d', $rec->month, $rec->year) }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $rec->rank }} {{ $rec->member_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">NRP {{ $rec->member_nrp }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    <span class="text-emerald-400">{{ $rec->present_days }}H</span> /
                                    <span class="text-cyan-400">{{ $rec->leave_days }}I</span> /
                                    <span class="text-amber-400">{{ $rec->sick_days }}S</span> /
                                    <span class="text-rose-400">{{ $rec->absent_days }}TK</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.provost.attendance.destroy', $rec->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada rekap absen bulanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
