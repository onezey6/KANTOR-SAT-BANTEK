<x-room-layout :room="$room" title="Cek & Stok Gudang Senpi — Logistik" header="Master Inventaris & Cek Fisik Gudang Senpi" subheader="Kontrol populasi senpi, amunisi, serta checklist keamanan fisik gudang">
    <section class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Total Terdaftar</div>
            <div class="mt-1 text-2xl font-bold font-mono text-slate-100">{{ $summary['total'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Di Gudang</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-400">{{ $summary['di_gudang'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Dipakai Piket</div>
            <div class="mt-1 text-2xl font-bold font-mono text-amber-400">{{ $summary['dipakai_piket'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Perlu Perbaikan</div>
            <div class="mt-1 text-2xl font-bold font-mono text-rose-400">{{ $summary['damaged'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800 col-span-2 sm:col-span-1">
            <div class="text-xs text-slate-400">Amunisi Gudang</div>
            <div class="mt-1 text-2xl font-bold font-mono text-cyan-400">{{ $summary['total_ammo'] }}</div>
        </div>
    </section>

    <section class="p-4 rounded-xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-slate-300 mr-1">Stok Amunisi Per Kaliber:</span>
            @forelse ($ammoByCaliber as $cal)
                <span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-cyan-400/30 font-mono text-xs text-cyan-300">
                    {{ $cal['caliber'] }}: <strong class="text-slate-100">{{ number_format($cal['total_ammo']) }} btr</strong>
                    <span class="text-slate-500">({{ $cal['firearm_count'] }} senpi)</span>
                </span>
            @empty
                <span class="text-xs text-slate-500">Belum ada data kaliber.</span>
            @endforelse
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket))
                <a href="{{ route('rooms.logistik.opname.index') }}" class="px-3 py-1.5 rounded-lg bg-emerald-400/15 border border-emerald-400/40 text-emerald-300 font-semibold hover:bg-emerald-400/25">
                    Stock Opname Cepat
                </a>
            @endif
            <a href="{{ route('rooms.logistik.apel.pdf') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-yellow-400/15 border border-yellow-400/40 text-yellow-300 font-semibold hover:bg-yellow-400/25">
                Cetak Apel Kekuatan (PDF)
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-4 space-y-6">
            <section class="p-5 rounded-xl bg-slate-900 border border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Tambah Master Senpi</h2>
                <form method="POST" action="{{ route('rooms.logistik.warehouse.firearms.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Nomor Seri Senpi</label>
                        <input type="text" name="serial_number" required placeholder="HS9-2026-001" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Jenis / Tipe</label>
                            <input type="text" name="firearm_type" required placeholder="HS-9 / SS2-V5" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Kaliber</label>
                            <input type="text" name="caliber" required placeholder="9x19mm" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Kondisi</label>
                            <select name="condition" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                                <option value="baik">Baik</option>
                                <option value="rusak_ringan">Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Status Awal</label>
                            <select name="status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                                <option value="di_gudang">Di Gudang</option>
                                <option value="perawatan">Perawatan</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Stok Amunisi</label>
                            <input type="number" name="ammo_stock" min="0" value="50" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Lokasi Rak</label>
                            <input type="text" name="rack_location" placeholder="Rak A-01" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                        Simpan Master Senpi
                    </button>
                </form>
            </section>

            <section class="p-5 rounded-xl bg-slate-900 border border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Checklist Cek Fisik Gudang</h2>
                <form method="POST" action="{{ route('rooms.logistik.warehouse.checks.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal Pemeriksaan</label>
                        <input type="date" name="check_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Fisik di Gudang</label>
                            <input type="number" name="in_vault_count" min="0" value="{{ $summary['di_gudang'] }}" required class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Fisik Piket</label>
                            <input type="number" name="on_duty_count" min="0" value="{{ $summary['dipakai_piket'] }}" required class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Senpi Rusak</label>
                            <input type="number" name="damaged_count" min="0" value="{{ $summary['damaged'] }}" required class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Hitung Amunisi</label>
                            <input type="number" name="ammo_physical_count" min="0" value="{{ $summary['total_ammo'] }}" required class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                        </div>
                    </div>
                    <div class="space-y-1.5 pt-1 text-xs text-slate-300">
                        <label class="flex items-center gap-2"><input type="checkbox" name="lock_seal_ok" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400"> Gembok ganda &amp; segel pintu aman</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="cctv_alarm_ok" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400"> CCTV &amp; sensor alarm aktif 24 jam</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="humidity_ok" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400"> Suhu &amp; silica gel kelembapan normal</label>
                    </div>
                    <textarea name="findings" rows="2" placeholder="Catatan hasil cek fisik..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-semibold text-sm cursor-pointer">
                        Simpan Checklist Gudang
                    </button>
                </form>
            </section>
        </div>

        <div class="xl:col-span-8 space-y-6">
            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-800 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-100">Inventaris Master Senpi (Tersinkron dengan Inventaris Barang)</h2>
                        <span class="text-xs font-mono text-slate-400">Menampilkan {{ $firearms->total() }} senpi</span>
                    </div>
                    <form method="GET" action="{{ route('rooms.logistik.warehouse.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                        <input type="text" name="q" value="{{ $search }}" placeholder="Cari no. seri, keterangan, pemegang..." class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100" onchange="this.form.submit()">
                        <select name="firearm_type" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100" onchange="this.form.submit()">
                            <option value="">Semua Jenis Senjata</option>
                            @foreach ($firearmTypes as $typeName => $cnt)
                                <option value="{{ $typeName }}" @selected($selectedType === $typeName)>{{ $typeName }} ({{ $cnt }})</option>
                            @endforeach
                        </select>
                        <select name="status" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="di_gudang" @selected($selectedStatus === 'di_gudang')>Di Gudang</option>
                            <option value="dipakai_piket" @selected($selectedStatus === 'dipakai_piket')>Di Pemegang / Piket / Ops</option>
                            <option value="perawatan" @selected($selectedStatus === 'perawatan')>Perawatan / Bermasalah</option>
                        </select>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('rooms.logistik.warehouse.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-slate-500">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-4 py-3 font-medium">No. Seri &amp; Tipe</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Kondisi &amp; Rak</th>
                                <th class="px-4 py-3 font-medium">Amunisi</th>
                                <th class="px-4 py-3 font-medium">Terakhir Dibersihkan</th>
                                <th class="px-4 py-3 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($firearms as $fa)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-mono text-xs font-bold text-cyan-400">{{ $fa->serial_number }}</div>
                                        <div class="text-xs text-slate-300">{{ $fa->firearm_type }} ({{ $fa->caliber }})</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @php
                                            $stClass = match ($fa->status) {
                                                'di_gudang' => 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30',
                                                'dipakai_piket' => 'text-amber-400 bg-amber-400/10 border-amber-400/30',
                                                default => 'text-rose-400 bg-rose-400/10 border-rose-400/30',
                                            };
                                        @endphp
                                        <span class="px-2 py-0.5 rounded border font-mono text-xs {{ $stClass }}">{{ $fa->status }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-300">
                                        {{ strtoupper(str_replace('_', ' ', $fa->condition)) }} &bull; {{ $fa->rack_location ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-200">{{ $fa->ammo_stock }} btr</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-400">
                                        {{ $fa->last_cleaned_at ? $fa->last_cleaned_at->format('d/m/Y H:i') : 'Belum tercatat' }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($fa->status !== 'dipakai_piket')
                                            <form method="POST" action="{{ route('rooms.logistik.warehouse.firearms.destroy', $fa->id) }}" onsubmit="return confirm('Hapus senpi dari master?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-500">Aktif Piket</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data master senpi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($firearms->hasPages())
                    <div class="p-4 border-t border-slate-800">{{ $firearms->links() }}</div>
                @endif
            </section>

            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Riwayat Checklist Pengecekan Fisik Gudang</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Gudang / Piket / Rusak</th>
                                <th class="px-4 py-3 font-medium">Keamanan Fisik</th>
                                <th class="px-4 py-3 font-medium">Pemeriksa &amp; Temuan</th>
                                <th class="px-4 py-3 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($stockChecks as $check)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-300">{{ $check->check_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-cyan-400">
                                        {{ $check->in_vault_count }} / {{ $check->on_duty_count }} / {{ $check->damaged_count }} ({{ $check->ammo_physical_count }} btr)
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        @if ($check->lock_seal_ok && $check->cctv_alarm_ok && $check->humidity_ok)
                                            <span class="text-emerald-400">Lengkap Memenuhi Standar</span>
                                        @else
                                            <span class="text-amber-400">Perlu Tindak Lanjut</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-300">
                                        <div>{{ $check->inspector?->name }}</div>
                                        <div class="text-slate-500">{{ $check->findings ?? 'Nihil temuan menonjol' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('rooms.logistik.warehouse.checks.destroy', $check->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada log pemeriksaan fisik gudang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($firearms->hasPages())
                    <div class="p-4 border-t border-slate-800">{{ $firearms->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-room-layout>
