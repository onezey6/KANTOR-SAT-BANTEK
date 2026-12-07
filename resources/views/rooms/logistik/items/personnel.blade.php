<x-room-layout :room="$room" title="Rekap Senpi per Personel — Logistik" header="Rekap Kepemilikan Senpi per Personel" subheader="Daftar personel pemegang senjata beserta rincian senpi laras panjang, senpi pendek, maupun penugasan aktif">
    <section class="grid grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Total Personel Pemegang</div>
            <div class="mt-1 text-2xl font-bold font-mono text-cyan-400">{{ count($holders) }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Total Senjata Di Pemegang</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-400">{{ $totalHeldWeapons }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800 col-span-2 lg:col-span-1 flex items-center justify-between gap-2">
            <div>
                <div class="text-xs text-slate-400">Kembali ke Daftar</div>
                <div class="text-xs text-slate-300 mt-1">Lihat semua 767 senjata &amp; stok</div>
            </div>
            <a href="{{ route('rooms.logistik.items.index') }}" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs text-cyan-300">
                Inventaris Barang
            </a>
        </div>
    </section>

    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="p-4 border-b border-slate-800 space-y-3">
            <form id="personnel-filter-form" method="GET" action="{{ route('rooms.logistik.personnel-weapons.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <input type="text" name="q" value="{{ $search }}" autocomplete="off" placeholder="Cari nama anggota, NRP, pangkat, atau no. senpi..." class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none">

                <select name="weapon_type" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none" onchange="this.form.submit()">
                    <option value="">Semua Jenis Senjata</option>
                    @foreach ($weaponTypes as $weaponName => $cnt)
                        <option value="{{ $weaponName }}" @selected($selectedWeaponType === $weaponName)>{{ $weaponName }} ({{ $cnt }})</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="px-3 py-2 rounded-lg bg-cyan-400/15 border border-cyan-400/40 text-xs text-cyan-300 cursor-pointer">Cari</button>
                    @if ($search !== '' || $selectedWeaponType !== '')
                        <a href="{{ route('rooms.logistik.personnel-weapons.index') }}" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-medium">Personel Pemegang</th>
                        <th class="px-4 py-3 font-medium">Pangkat / NRP</th>
                        <th class="px-4 py-3 font-medium">Jumlah</th>
                        <th class="px-4 py-3 font-medium">Rincian Senjata yang Dipegang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($holders as $holder)
                        <tr class="hover:bg-slate-800/30">
                            <td class="px-4 py-3 font-semibold text-slate-100 whitespace-nowrap">{{ $holder['name'] }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">
                                {{ $holder['rank'] ?: '-' }}
                                @if ($holder['nrp']) &bull; {{ $holder['nrp'] }} @endif
                                @if ($holder['unit']) &bull; Den {{ $holder['unit'] }} @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-cyan-400 whitespace-nowrap">
                                {{ count($holder['weapons']) }} pucuk
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($holder['weapons'] as $weapon)
                                        <a href="{{ route('rooms.logistik.items.show', $weapon->id) }}" class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs">
                                            <span class="font-semibold text-slate-100">{{ $weapon->name }}</span>
                                            <span class="font-mono text-cyan-400">{{ $weapon->serial_number }}</span>
                                            @if ($weapon->deployment_status)
                                                <span class="px-1.5 py-0.5 rounded bg-amber-400/10 text-amber-300 text-[10px]">{{ $weapon->deployment_status }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-slate-400">Tidak ada data personel pemegang senjata yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-room-layout>
