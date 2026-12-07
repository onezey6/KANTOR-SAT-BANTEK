<x-room-layout :room="$room" title="Penjagaan & Pam Markas — Yanma Bantek" header="Jadwal Jaga & Log Pengamanan Markas" subheader="Kontrol kekuatan piket jaga gerbang utama, patroli keliling, dan situasi kamtibmas mako">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Regu Jaga &amp; Pam Mako</h2>
            <form method="POST" action="{{ route('rooms.yanma.guard-logs.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <input type="date" name="guard_date" value="{{ now()->toDateString() }}" required class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <select name="shift" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="Pagi 08.00-20.00">Pagi 08.00-20.00</option>
                        <option value="Malam 20.00-08.00">Malam 20.00-08.00</option>
                        <option value="Siaga 24 Jam">Siaga 24 Jam</option>
                    </select>
                </div>
                <input type="text" name="commander_name" required placeholder="Danru Jaga / Pa Piket" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <input type="text" name="post_area" value="Pos Utama Gerbang Mako & Perimeter" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" name="personnel_strength" min="1" value="6" required class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    <select name="security_situation" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="aman_terkendali">Aman Terkendali</option>
                        <option value="waspada">Siaga Waspada</option>
                    </select>
                </div>
                <textarea name="notes" rows="2" placeholder="Laporan mutasi penjagaan / tamu VIP..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Log Pam Markas
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Buku Mutasi Penjagaan &amp; Pam Markas</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal &amp; Shift</th>
                            <th class="px-4 py-3 font-medium">Danru &amp; Pos</th>
                            <th class="px-4 py-3 font-medium">Kekuatan</th>
                            <th class="px-4 py-3 font-medium">Situasi</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($logs as $g)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono text-xs text-cyan-400">{{ $g->guard_date->format('d/m/Y') }}</div>
                                    <div class="text-xs text-slate-400">{{ $g->shift }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $g->commander_name }}</div>
                                    <div class="text-xs text-slate-400">{{ $g->post_area }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-200">{{ $g->personnel_strength }} pers</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded border font-mono text-xs {{ $g->security_situation === 'aman_terkendali' ? 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30' : 'text-amber-400 bg-amber-400/10 border-amber-400/30' }}">
                                        {{ $g->security_situation }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.yanma.guard-logs.destroy', $g->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada catatan penjagaan markas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
