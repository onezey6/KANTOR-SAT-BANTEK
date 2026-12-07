<x-room-layout :room="$room" title="Kios Piket Keluar / Masuk — Logistik" header="Konsol Kios Piket Keluar &amp; Masuk" subheader="Pilih perangkat kios aktif untuk memulai pemindaian kartu piket, barcode barang, foto bukti, dan verifikasi wajah offline">
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse ($devices as $device)
            <article class="p-5 rounded-xl bg-slate-900 border border-slate-800 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $device->direction->value === 'keluar' ? 'bg-amber-400/15 border border-amber-400/40 text-amber-400' : 'bg-emerald-400/15 border border-emerald-400/40 text-emerald-400' }}">
                            {{ $device->direction->label() }}
                        </span>
                        <span class="font-mono text-xs {{ $device->is_active ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $device->is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                    </div>

                    <h2 class="mt-3 text-lg font-semibold text-slate-100">{{ $device->name }}</h2>
                    <div class="mt-1 text-xs text-slate-400">
                        Lokasi: {{ $device->location?->name ?? 'Gerbang Gudang Logistik' }}
                    </div>
                    <div class="mt-2 font-mono text-[11px] text-slate-500">
                        Token: {{ substr($device->token, 0, 12) }}... &bull; Terakhir aktif: {{ $device->last_seen_at ? $device->last_seen_at->format('d/m H:i') : 'Belum pernah' }}
                    </div>
                </div>

                @if ($device->is_active)
                    <a href="{{ route('rooms.logistik.kios.show', $device->token) }}" class="w-full py-2.5 px-4 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm text-center transition">
                        Buka Terminal {{ $device->direction->label() }}
                    </a>
                @else
                    <span class="w-full py-2.5 px-4 rounded-lg bg-slate-950 border border-slate-800 text-slate-500 text-sm text-center">
                        Perangkat Dinonaktifkan
                    </span>
                @endif
            </article>
        @empty
            <div class="col-span-full p-8 rounded-xl bg-slate-900 border border-slate-800 text-center text-sm text-slate-400">
                Belum ada perangkat kios terdaftar. Silakan tambahkan di menu Perangkat Kios.
            </div>
        @endforelse
    </div>
</x-room-layout>
