<x-room-layout :room="$room" title="Kartu Stok Barang — Ruang Logistik" header="Kartu Stok: {{ $item->name }}" subheader="Riwayat mutasi keluar-masuk barang via Terminal Scan Barcode">
    <div class="p-5 rounded-2xl sal-card sal-card-split flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="font-mono text-xs text-yellow-400">{{ $item->barcode ?? $item->code }} &bull; {{ $item->category?->name ?? 'Tanpa Kategori' }}</div>
            <h2 class="text-lg font-bold text-slate-50 mt-0.5">{{ $item->name }}</h2>
            <div class="text-xs text-slate-400 mt-1">Lokasi: {{ $item->location?->name ?? 'Gudang Utama' }} &bull; Stok Terkini: <strong class="text-emerald-400">{{ $item->quantity }} unit</strong></div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('rooms.logistik.scan.index', ['barcode' => $item->barcode ?? $item->code]) }}" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold">
                Scan Barang Ini
            </a>
            <a href="{{ route('rooms.logistik.items.show', $item) }}" class="px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-200">
                Kembali ke Detail
            </a>
        </div>
    </div>

    <div class="rounded-2xl sal-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 text-slate-400 border-b border-yellow-400/15">
                    <tr>
                        <th class="px-4 py-3">Waktu Scan</th>
                        <th class="px-4 py-3">Referensi</th>
                        <th class="px-4 py-3">Mutasi</th>
                        <th class="px-4 py-3">Qty</th>
                        <th class="px-4 py-3">Stok Sebelum &rarr; Sesudah</th>
                        <th class="px-4 py-3">Sumber / Tujuan</th>
                        <th class="px-4 py-3">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @forelse ($movements as $m)
                        <tr class="hover:bg-slate-800/30">
                            <td class="px-4 py-3 font-mono text-slate-400 whitespace-nowrap">{{ $m->scanned_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3 font-mono text-yellow-400 whitespace-nowrap">{{ $m->reference_no }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full font-mono {{ $m->movement_type === 'in' ? 'bg-emerald-400/15 text-emerald-300 border border-emerald-400/35' : 'bg-amber-400/15 text-amber-300 border border-amber-400/35' }}">
                                    {{ $m->movement_type === 'in' ? 'MASUK' : 'KELUAR' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono font-bold text-slate-100">{{ $m->movement_type === 'in' ? '+' : '-' }}{{ $m->quantity }}</td>
                            <td class="px-4 py-3 font-mono text-slate-300">{{ $m->stock_before }} &rarr; {{ $m->stock_after }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $m->source_destination }} ({{ $m->partner_name }})</td>
                            <td class="px-4 py-3 text-slate-300 whitespace-nowrap">{{ $m->user?->displayName() ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat kartu stok untuk barang ini.</td>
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
