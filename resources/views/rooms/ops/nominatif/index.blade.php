<x-room-layout :room="$room" title="Nominatif Personil & Rekap Gunkuat — Ruang Ops" header="Nominatif Personil &amp; Gunkuat Sat Bantek" subheader="Data penugasan operasional personel &amp; rekap kekuatan (1 Desember 2026) — Terisolasi di Ruang Ops">
    <!-- Ringkasan Rekap Gunkuat (Klik untuk Filter Langsung) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('rooms.ops.nominatif.index') }}" class="p-4 rounded-2xl sal-card hover:border-yellow-400/55 transition {{ $selectedGunkuat === '' ? 'border-yellow-400/60' : '' }}">
            <div class="text-xs text-slate-400">Personel Satuan (A)</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-yellow-400">{{ $summary['total'] }}</div>
        </a>
        <a href="{{ route('rooms.ops.nominatif.index', ['gunkuat' => 'KURANG']) }}" class="p-4 rounded-2xl sal-card hover:border-amber-400/55 transition {{ $selectedGunkuat === 'KURANG' ? 'border-amber-400/70' : '' }}">
            <div class="text-xs text-slate-400">Dinas / Kurang (B)</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-amber-300">{{ $summary['kurang'] }}</div>
        </a>
        <a href="{{ route('rooms.ops.nominatif.index', ['gunkuat' => 'STANDBY']) }}" class="p-4 rounded-2xl sal-card hover:border-emerald-400/55 transition {{ $selectedGunkuat === 'STANDBY' ? 'border-emerald-400/70' : '' }}">
            <div class="text-xs text-slate-400">Standby (C)</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-emerald-400">{{ $summary['standby'] }}</div>
        </a>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Anggota / PNS</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-slate-100">{{ $summary['anggota_pns'] }}</div>
        </div>
    </div>

    <!-- Filter Instan Sesuai Rekap Gunkuat -->
    <section class="p-4 sm:p-5 rounded-2xl sal-card space-y-4">
        <form id="ops-filter-form" method="GET" action="{{ route('rooms.ops.nominatif.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-4 relative">
                <input
                    id="ops-search-input"
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Ketik nama / NRP / jabatan (otomatis cari)..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400"
                >
            </div>
            <div class="lg:col-span-4">
                <select name="gunkuat" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
                    <option value="">-- Filter Rincian Gunkuat (Semua {{ $summary['total'] }}) --</option>
                    <option value="KURANG" @selected($selectedGunkuat === 'KURANG')>B. KURANG / DINAS ({{ $summary['kurang'] }})</option>
                    <option value="STANDBY" @selected($selectedGunkuat === 'STANDBY')>C. STANDBY ({{ $summary['standby'] }})</option>
                    @foreach ($recaps as $rec)
                        @php $rTrim = trim($rec->rincian); @endphp
                        @if (!$rec->is_header && isset($gunkuatMap[$rTrim]))
                            <option value="{{ $rTrim }}" @selected($selectedGunkuat === $rTrim)>{{ $rTrim }} ({{ $rec->jumlah }})</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <select name="pangkat" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
                    <option value="">Semua Pangkat</option>
                    @foreach ($pangkatList as $pkt)
                        <option value="{{ $pkt }}" @selected($selectedPangkat === $pkt)>{{ $pkt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2 flex items-center gap-2">
                @if ($search !== '' || $selectedGunkuat !== '' || $selectedKelompok !== '' || $selectedPangkat !== '')
                    <a href="{{ route('rooms.ops.nominatif.index') }}" class="px-2.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400 whitespace-nowrap">
                        Reset
                    </a>
                @endif
                <button type="button" onclick="document.getElementById('ops-add-panel').classList.toggle('hidden')" class="px-2.5 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs font-bold text-yellow-300 hover:bg-yellow-400/10 whitespace-nowrap cursor-pointer">
                    + Tambah
                </button>
                <a href="{{ route('rooms.ops.nominatif.export', request()->query()) }}" class="flex-1 text-center px-2.5 py-2.5 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                    ⬇ CSV
                </a>
            </div>
        </form>

        <!-- Form Tambah Nominatif Kompak (Tersembunyi Default) -->
        <div id="ops-add-panel" class="hidden pt-3 border-t border-yellow-400/15">
            <form method="POST" action="{{ route('rooms.ops.nominatif.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                @csrf
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Kelompok *</label>
                    <input type="text" name="kelompok_penugasan" required placeholder="TOC / GKIT" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Nama *</label>
                    <input type="text" name="nama" required class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-1">
                    <label class="block text-[11px] text-slate-300 mb-1">Pangkat *</label>
                    <input type="text" name="pangkat" required class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">NRP *</label>
                    <input type="text" name="nrp" required class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Jabatan Struktural</label>
                    <input type="text" name="jabatan_struktural" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Penugasan</label>
                    <input type="text" name="penugasan" class="w-full px-2.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-1">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </section>

    <script>
        (function () {
            const input = document.getElementById('ops-search-input');
            const form = document.getElementById('ops-filter-form');
            if (!input || !form) return;
            let timer = null;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { form.submit(); }, 450);
            });
        })();
    </script>

    <!-- Daftar Kolom & Tabel Nominatif -->
    <section class="rounded-2xl sal-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-yellow-400/15 flex items-center justify-between">
            <span class="text-sm font-bold text-slate-100">Tabel Nominatif Personil ({{ $personnels->total() }} data)</span>
            <span class="font-mono text-xs text-yellow-400">KOLOM: NO &bull; KELOMPOK &bull; NAMA &bull; PANGKAT &bull; NRP &bull; JABATAN &bull; PENUGASAN &bull; KET</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/90 text-yellow-300 border-b border-yellow-400/15">
                    <tr>
                        <th class="px-3 py-3 font-mono">No</th>
                        <th class="px-3 py-3">Kelompok</th>
                        <th class="px-3 py-3">Nama</th>
                        <th class="px-3 py-3">Pangkat</th>
                        <th class="px-3 py-3">NRP</th>
                        <th class="px-3 py-3">Jabatan Struktural</th>
                        <th class="px-3 py-3">Penugasan</th>
                        <th class="px-3 py-3">Ket</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @forelse ($personnels as $p)
                        <tr class="hover:bg-slate-800/35">
                            <td class="px-3 py-2.5 font-mono text-slate-400 whitespace-nowrap">{{ $p->no_global }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-emerald-400/30 font-mono text-[10px] text-emerald-300">{{ $p->kelompok_penugasan }}</span>
                            </td>
                            <td class="px-3 py-2.5 font-semibold text-slate-100 whitespace-nowrap">{{ $p->nama }}</td>
                            <td class="px-3 py-2.5 font-mono text-yellow-300 whitespace-nowrap">{{ $p->pangkat }}</td>
                            <td class="px-3 py-2.5 font-mono text-slate-300 whitespace-nowrap">{{ $p->nrp }}</td>
                            <td class="px-3 py-2.5 text-slate-300">{{ $p->jabatan_struktural ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-emerald-200 font-medium">{{ $p->penugasan ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-amber-300">{{ $p->keterangan ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('rooms.ops.nominatif.destroy', $p) }}" onsubmit="return confirm('Hapus baris nominatif ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 border border-rose-500/30 text-rose-300 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400">Tidak ada data nominatif yang cocok.</td>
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

    <!-- Rekap Gunkuat Full Width -->
    <section class="rounded-2xl sal-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-yellow-400/15 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-100">Rekap Gunkuat 1 Desember 2026 (Klik Rincian untuk Melihat Nama)</h2>
            <span class="font-mono text-xs text-emerald-400">RINGKASAN KEKUATAN</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/90 text-yellow-300 border-b border-yellow-400/15">
                    <tr>
                        <th class="px-3 py-2.5 font-mono">No</th>
                        <th class="px-3 py-2.5">Rincian</th>
                        <th class="px-3 py-2.5 text-right">Jml</th>
                        <th class="px-3 py-2.5 text-right">Anggota</th>
                        <th class="px-3 py-2.5 text-right">PNS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @foreach ($recaps as $rec)
                        @php
                            $rTrim = trim($rec->rincian);
                            $gunkuatKey = match ($rec->kode) {
                                'A' => '',
                                'B' => 'KURANG',
                                'C' => 'STANDBY',
                                default => isset($gunkuatMap[$rTrim]) ? $rTrim : null,
                            };
                        @endphp
                        <tr class="{{ $rec->is_header ? 'bg-slate-950/75 font-bold text-yellow-300' : ($rTrim === 'DISERSI (KABUR)' ? 'bg-rose-950/45 font-bold text-rose-300' : ($rec->kode ? 'bg-emerald-950/35 font-bold text-emerald-300' : 'text-slate-200')) }} {{ $gunkuatKey !== null ? 'hover:bg-yellow-400/10 cursor-pointer' : '' }}">
                            <td class="px-3 py-2 font-mono">{{ $rec->kode ?? '' }}</td>
                            <td class="px-3 py-2">
                                @if ($gunkuatKey !== null)
                                    <a href="{{ route('rooms.ops.nominatif.index', $gunkuatKey !== '' ? ['gunkuat' => $gunkuatKey] : []) }}" class="block w-full hover:text-yellow-300 hover:underline">
                                        {{ $rec->rincian }}
                                    </a>
                                @else
                                    {{ $rec->rincian }}
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right font-mono">{{ $rec->is_header ? '' : $rec->jumlah }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ $rec->is_header ? '' : $rec->anggota }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ $rec->is_header ? '' : ($rec->pns ?: '-') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-room-layout>
