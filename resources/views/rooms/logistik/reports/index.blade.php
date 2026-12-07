<x-room-layout :room="$room" title="Laporan Scan & Mutasi Barang — Ruang Logistik" header="Laporan Pergerakan & Scan Barcode" subheader="Rekap mutasi barang masuk & keluar Ruang Logistik lengkap dengan cetak & ekspor CSV">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Total Transaksi</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-slate-100">{{ $summary['total_transactions'] }}</div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Barang Masuk</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ $summary['in_transactions'] }}</span>
                <span class="text-xs font-mono text-slate-400">+{{ $summary['in_qty'] }} unit</span>
            </div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Barang Keluar</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-yellow-400">{{ $summary['out_transactions'] }}</span>
                <span class="text-xs font-mono text-slate-400">-{{ $summary['out_qty'] }} unit</span>
            </div>
        </div>
        <div class="p-4 rounded-2xl sal-card flex items-center justify-end gap-2">
            <a href="{{ route('rooms.logistik.reports.print', request()->query()) }}" target="_blank" class="px-3 py-2 rounded-xl bg-slate-950 border border-yellow-400/30 text-xs font-semibold text-yellow-300 hover:bg-yellow-400/10">
                🖨 Cetak
            </a>
            <a href="{{ route('rooms.logistik.reports.export-csv', request()->query()) }}" class="px-3 py-2 rounded-xl sal-btn-gradient text-xs font-bold">
                ⬇ Export CSV
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('rooms.logistik.reports.index') }}" class="p-5 rounded-2xl sal-card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari ref / barcode / barang..." class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
        <select name="movement_type" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
            <option value="">Semua Jenis</option>
            <option value="in" @selected(request('movement_type') === 'in')>Barang Masuk</option>
            <option value="out" @selected(request('movement_type') === 'out')>Barang Keluar</option>
        </select>
        <select name="category_id" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <input type="date" name="start_date" value="{{ request('start_date') }}" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
        <input type="date" name="end_date" value="{{ request('end_date') }}" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
        <div class="flex gap-2">
            <button type="submit" class="flex-1 py-2 px-3 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Filter</button>
            <a href="{{ route('rooms.logistik.reports.index') }}" class="py-2 px-3 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300">Reset</a>
        </div>
    </form>

    <div class="rounded-2xl sal-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 text-slate-400 border-b border-yellow-400/15">
                    <tr>
                        <th class="px-4 py-3">Referensi &amp; Waktu</th>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3">Mutasi</th>
                        <th class="px-4 py-3">Qty (Stok)</th>
                        <th class="px-4 py-3">Sumber/Tujuan</th>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @forelse ($movements as $m)
                        <tr class="hover:bg-slate-800/30">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-mono text-yellow-400">{{ $m->reference_no }}</div>
                                <div class="text-[11px] text-slate-500">{{ $m->scanned_at?->format('d/m/Y H:i:s') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-100">{{ $m->item?->name ?? '-' }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ $m->item?->barcode ?? $m->item?->code }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($m->movement_type === 'in')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-emerald-300 font-mono">MASUK</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/35 text-amber-300 font-mono">KELUAR</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono whitespace-nowrap">
                                <span class="font-bold text-slate-100">{{ $m->movement_type === 'in' ? '+' : '-' }}{{ $m->quantity }}</span>
                                <span class="text-slate-400 ml-1">({{ $m->stock_before }} &rarr; {{ $m->stock_after }})</span>
                            </td>
                            <td class="px-4 py-3 text-slate-300">
                                <div>{{ $m->source_destination }}</div>
                                <div class="text-[11px] text-slate-500">{{ $m->partner_name }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-300 whitespace-nowrap">{{ $m->user?->displayName() ?? 'Sistem' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang))
                                    <form method="POST" action="{{ route('rooms.logistik.reports.destroy', $m) }}" onsubmit="return confirm('Hapus catatan mutasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/30 text-rose-300 hover:bg-rose-500/25 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada data mutasi scan barcode yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="px-4 py-3 border-t border-yellow-400/15">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
</x-room-layout>
