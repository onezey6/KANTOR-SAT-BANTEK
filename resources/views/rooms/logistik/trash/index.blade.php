<x-room-layout :room="$room" title="Sampah (Recycle Bin) — Ruang Logistik" header="Kotak Sampah (Recycle Bin) Logistik" subheader="Pulihkan atau hapus permanen data barang dan peminjaman Ruang Logistik yang terarsip">
    <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl sal-card">
        <div class="text-xs text-slate-300">
            Total di Sampah: <strong class="text-yellow-400">{{ $trashedItems->count() }}</strong> Barang &bull;
            <strong class="text-emerald-400">{{ $trashedLoans->count() }}</strong> Peminjaman &bull;
            <strong class="text-cyan-400">{{ $trashedFirearms->count() }}</strong> Master Senpi
        </div>
        <div class="flex items-center gap-2">
            @if ($trashedItems->isNotEmpty() || $trashedLoans->isNotEmpty() || $trashedFirearms->isNotEmpty())
                <form method="POST" action="{{ route('rooms.logistik.trash.restore-all') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">
                        Pulihkan Semua
                    </button>
                </form>
                <form method="POST" action="{{ route('rooms.logistik.trash.empty') }}" onsubmit="return confirm('Kosongkan semua data di kotak sampah secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-500/20 border border-rose-500/40 text-xs font-semibold text-rose-300 hover:bg-rose-500/30 cursor-pointer">
                        Kosongkan Sampah
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="rounded-2xl sal-card overflow-hidden">
            <div class="px-5 py-4 border-b border-yellow-400/15 font-bold text-sm text-slate-100">
                Barang Inventaris Terhapus ({{ $trashedItems->count() }})
            </div>
            <div class="divide-y divide-slate-800/70">
                @forelse ($trashedItems as $item)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-mono text-xs text-yellow-400">{{ $item->barcode ?? $item->code }}</div>
                            <div class="font-semibold text-sm text-slate-100 truncate">{{ $item->name }}</div>
                            <div class="text-[11px] text-slate-500">Dihapus: {{ $item->deleted_at?->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('rooms.logistik.trash.items.restore', $item->id) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-500/20 border border-emerald-400/40 text-xs text-emerald-300 cursor-pointer">Pulihkan</button>
                            </form>
                            <form method="POST" action="{{ route('rooms.logistik.trash.items.force', $item->id) }}" onsubmit="return confirm('Hapus permanen barang ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 border border-rose-500/40 text-xs text-rose-300 cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">Tidak ada barang di kotak sampah.</div>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl sal-card overflow-hidden">
            <div class="px-5 py-4 border-b border-yellow-400/15 font-bold text-sm text-slate-100">
                Peminjaman Terhapus ({{ $trashedLoans->count() }})
            </div>
            <div class="divide-y divide-slate-800/70">
                @forelse ($trashedLoans as $loan)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-mono text-xs text-yellow-400">{{ $loan->code }}</div>
                            <div class="font-semibold text-sm text-slate-100 truncate">{{ $loan->borrower?->displayName() ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $loan->purpose }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('rooms.logistik.trash.loans.restore', $loan->id) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-500/20 border border-emerald-400/40 text-xs text-emerald-300 cursor-pointer">Pulihkan</button>
                            </form>
                            <form method="POST" action="{{ route('rooms.logistik.trash.loans.force', $loan->id) }}" onsubmit="return confirm('Hapus permanen peminjaman ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 border border-rose-500/40 text-xs text-rose-300 cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">Tidak ada peminjaman di kotak sampah.</div>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl sal-card overflow-hidden">
            <div class="px-5 py-4 border-b border-yellow-400/15 font-bold text-sm text-slate-100">
                Master Senpi Terhapus ({{ $trashedFirearms->count() }})
            </div>
            <div class="divide-y divide-slate-800/70">
                @forelse ($trashedFirearms as $firearm)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-mono text-xs text-cyan-400">{{ $firearm->serial_number }}</div>
                            <div class="font-semibold text-sm text-slate-100 truncate">{{ $firearm->firearm_type }} ({{ $firearm->caliber }})</div>
                            <div class="text-[11px] text-slate-500">Dihapus: {{ $firearm->deleted_at?->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('rooms.logistik.trash.firearms.restore', $firearm->id) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-500/20 border border-emerald-400/40 text-xs text-emerald-300 cursor-pointer">Pulihkan</button>
                            </form>
                            <form method="POST" action="{{ route('rooms.logistik.trash.firearms.force', $firearm->id) }}" onsubmit="return confirm('Hapus permanen master senpi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 border border-rose-500/40 text-xs text-rose-300 cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">Tidak ada master senpi di kotak sampah.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-room-layout>
