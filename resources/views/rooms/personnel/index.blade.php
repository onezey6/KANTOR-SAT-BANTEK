<x-room-layout :room="$room" title="Anggota Ruangan — {{ $room->name }}" header="Anggota {{ $room->name }}" subheader="Daftar anggota ruangan yang tersinkron dari data SDM &amp; Nominatif Ops (termasuk lama jabatan berjalan)">
    <div class="p-4 rounded-2xl sal-card space-y-3">
        <form id="room-personnel-filter" method="GET" action="{{ route('rooms.personnel.index', $room->slug) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-6">
                <input id="room-personnel-search" type="text" name="q" value="{{ $search }}" placeholder="Cari nama / NRP / pangkat / jabatan..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="lg:col-span-6 flex flex-wrap items-center justify-end gap-2">
                @if ($search !== '')
                    <a href="{{ route('rooms.personnel.index', $room->slug) }}" class="px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400">Reset</a>
                @endif
                <button type="button" onclick="document.getElementById('room-personnel-add').classList.toggle('hidden')" class="px-3.5 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs font-bold text-yellow-300 hover:bg-yellow-400/10 cursor-pointer">
                    + Tambah Anggota
                </button>
                <form method="POST" action="{{ route('rooms.personnel.sync', $room->slug) }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3.5 py-2.5 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">
                        ↻ Sinkronkan dari SDM &amp; Ops
                    </button>
                </form>
            </div>
        </form>

        <!-- Form Tambah Anggota Kompak -->
        <div id="room-personnel-add" class="hidden pt-3 border-t border-yellow-400/15">
            <form method="POST" action="{{ route('rooms.personnel.store', $room->slug) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                @csrf
                <div class="lg:col-span-3">
                    <label class="block text-[11px] text-slate-300 mb-1">Nama *</label>
                    <input type="text" name="nama" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Pangkat *</label>
                    <input type="text" name="pangkat" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">NRP *</label>
                    <input type="text" name="nrp" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Jabatan</label>
                    <input type="text" name="jabatan" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">TMT Jabatan</label>
                    <input type="date" name="tmt_jabatan" value="{{ now('Asia/Jakarta')->toDateString() }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-1">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('room-personnel-search');
            const form = document.getElementById('room-personnel-filter');
            if (!input || !form) return;
            let timer = null;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { form.submit(); }, 450);
            });
        })();
    </script>

    <section class="rounded-2xl sal-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-yellow-400/15 flex items-center justify-between">
            <span class="text-sm font-bold text-slate-100">Daftar Anggota {{ $room->name }} ({{ $personnels->total() }} orang)</span>
            <span class="font-mono text-xs text-emerald-400">TERISOLASI {{ $room->code }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/90 text-yellow-300 border-b border-yellow-400/15">
                    <tr>
                        <th class="px-4 py-3 font-mono">#</th>
                        <th class="px-4 py-3">Nama &amp; NRP</th>
                        <th class="px-4 py-3">Pangkat</th>
                        <th class="px-4 py-3">Jabatan &amp; Lama Jabatan (Live)</th>
                        <th class="px-4 py-3">Penugasan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @forelse ($personnels as $idx => $p)
                        <tr class="hover:bg-slate-800/35">
                            <td class="px-4 py-3 font-mono text-slate-500">{{ $personnels->firstItem() + $idx }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-100">{{ $p->nama }}</div>
                                <div class="font-mono text-[11px] text-emerald-400">{{ $p->nrp }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono text-[11px] text-yellow-300">{{ $p->pangkat }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-200">
                                <div>{{ $p->jabatan ?? '-' }}</div>
                                @if ($p->liveTenureLabel())
                                    <div class="mt-1 inline-flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/35 font-mono text-[10px] text-emerald-300">
                                            ⏱ {{ $p->liveTenureLabel() }}
                                        </span>
                                        <span class="font-mono text-[10px] text-slate-400">(TMT: {{ $p->tmt_jabatan?->format('d/m/Y') }})</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-emerald-200 whitespace-nowrap">{{ $p->penugasan ?? '-' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('rooms.personnel.destroy', [$room->slug, $p]) }}" onsubmit="return confirm('Hapus anggota ini dari ruangan?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/30 text-rose-300 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                Belum ada anggota terdaftar di ruangan ini. Klik <strong>↻ Sinkronkan dari SDM &amp; Ops</strong> untuk menarik data anggota ruangan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($personnels->hasPages())
            <div class="px-4 py-3 border-t border-yellow-400/15">
                {{ $personnels->links() }}
            </div>
        @endif
    </section>
</x-room-layout>
