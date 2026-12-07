<x-room-layout :room="$room" title="Data Personel & UKP/KGB — Ruang SDM" header="Data Personel Satbantek Pasgegana" subheader="Daftar lengkap personel berdasarkan Pangkat, NRP/NIP, dan Jabatan pada Ruang SDM">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Total Personel</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-yellow-400">{{ $summary['total'] }}</div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Perwira (Pamen &amp; Pama)</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-emerald-400">{{ $summary['perwira'] }}</div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Bintara</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-slate-100">{{ $summary['bintara'] }}</div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Tamtama &amp; PNS</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-amber-300">{{ $summary['tamtama_asn'] }}</div>
        </div>
    </div>

    <!-- Filter Instan, Tambah & Export -->
    <div class="p-4 rounded-2xl sal-card space-y-3">
        <form id="sdm-filter-form" method="GET" action="{{ route('rooms.sdm.module', 'personel-ukp') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-5">
                <input id="sdm-search-input" type="text" name="q" value="{{ $search }}" placeholder="Ketik nama / NRP / jabatan (otomatis cari)..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="lg:col-span-3">
                <select name="rank" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
                    <option value="">Semua Pangkat</option>
                    @foreach ($ranks as $r)
                        <option value="{{ $r }}" @selected($selectedRank === $r)>{{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-4 flex items-center justify-end gap-2">
                @if ($search !== '' || $selectedRank !== '')
                    <a href="{{ route('rooms.sdm.module', 'personel-ukp') }}" class="px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400 whitespace-nowrap">Reset</a>
                @endif
                <button type="button" onclick="document.getElementById('sdm-add-panel').classList.toggle('hidden')" class="px-3.5 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs font-bold text-yellow-300 hover:bg-yellow-400/10 whitespace-nowrap cursor-pointer">
                    + Tambah Personel
                </button>
                <a href="{{ route('rooms.sdm.personnel.export') }}" class="px-3.5 py-2.5 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                    ⬇ Export CSV
                </a>
            </div>
        </form>

        <!-- Form Tambah Personel Kompak (Tersembunyi Default) -->
        <div id="sdm-add-panel" class="hidden pt-3 border-t border-yellow-400/15">
            <form method="POST" action="{{ route('rooms.sdm.personnel.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                @csrf
                <div class="lg:col-span-3">
                    <label class="block text-[11px] text-slate-300 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required placeholder="BUDI SANTOSO, S.H." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Pangkat *</label>
                    <input type="text" name="rank" required placeholder="BRIPKA" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">NRP / NIP *</label>
                    <input type="text" name="nrp" required placeholder="90010123" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">TMT Jabatan</label>
                    <input type="date" name="tmt_jabatan" value="{{ now('Asia/Jakarta')->toDateString() }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Jabatan *</label>
                    <input type="text" name="position" required placeholder="Jabatan & unit..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-1">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function () {
            const input = document.getElementById('sdm-search-input');
            const form = document.getElementById('sdm-filter-form');
            if (!input || !form) return;
            let timer = null;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { form.submit(); }, 450);
            });
        })();
    </script>

    <!-- Tabel Daftar Personel Full Width -->
    <section class="rounded-2xl sal-card overflow-hidden">
            <div class="px-5 py-3.5 border-b border-yellow-400/15 flex items-center justify-between">
                <span class="text-sm font-bold text-slate-100">Daftar Personel ({{ $personnels->total() }} data)</span>
                <span class="font-mono text-xs text-emerald-400">RUANG SDM</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/85 text-yellow-300 border-b border-yellow-400/15">
                        <tr>
                            <th class="px-4 py-3 font-mono">#</th>
                            <th class="px-4 py-3">Nama &amp; NRP</th>
                            <th class="px-4 py-3">Pangkat</th>
                            <th class="px-4 py-3">Jabatan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        @forelse ($personnels as $idx => $p)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-4 py-3 font-mono text-slate-500">{{ $personnels->firstItem() + $idx }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-100">{{ $p->name }}</div>
                                    <div class="font-mono text-[11px] text-emerald-400">{{ $p->nrp }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono text-[11px] text-yellow-300">{{ $p->rank }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-200 leading-relaxed">
                                    <div>{{ $p->cleanPosition() }}</div>
                                    @if ($p->liveTenureLabel())
                                        <div class="mt-1 inline-flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/35 font-mono text-[11px] text-emerald-300">
                                                ⏱ {{ $p->liveTenureLabel() }}
                                            </span>
                                            <span class="font-mono text-[10px] text-slate-400">
                                                (TMT: {{ $p->tmt_jabatan?->format('d/m/Y') }})
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('rooms.sdm.personnel.destroy', $p) }}" onsubmit="return confirm('Hapus data personel ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/30 text-rose-300 cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data personel yang sesuai pencarian.</td>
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
