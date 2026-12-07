<x-room-layout :room="$room" :title="$item->name . ' — Logistik'" :header="$item->name" :subheader="'Kode: ' . $item->code . ' | Barcode: ' . $item->barcode">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4 h-fit">
            @if ($item->photoUrl())
                <img src="{{ $item->photoUrl() }}" alt="{{ $item->name }}" class="w-full h-52 object-cover rounded-lg border border-slate-800">
            @else
                <div class="w-full h-40 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-center text-xs text-slate-500">
                    Belum ada foto barang
                </div>
            @endif

            <dl class="space-y-2 text-xs">
                <div class="flex justify-between"><dt class="text-slate-400">Kategori</dt><dd class="text-slate-200">{{ $item->category?->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Kelompok</dt><dd class="text-slate-200">{{ $item->weapon_group ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Lokasi</dt><dd class="text-slate-200">{{ $item->location?->name ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Merek / Model</dt><dd class="text-slate-200">{{ trim(($item->brand ?? '') . ' ' . ($item->model ?? '')) ?: '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Nomor Seri / Senpi</dt><dd class="font-mono text-cyan-400">{{ $item->serial_number ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Pemegang</dt><dd class="text-slate-200 text-right">{{ $item->holder_name ? trim(($item->holder_rank ? $item->holder_rank.' ' : '').$item->holder_name) : '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">NRP / Den</dt><dd class="font-mono text-slate-200">{{ $item->holder_nrp ?? '-' }}{{ $item->holder_unit ? ' / ' . $item->holder_unit : '' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Kegiatan / Keterangan</dt><dd class="text-amber-300 font-medium">{{ $item->deployment_status ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Pengecekan</dt><dd class="text-slate-300">{{ $item->inspection_note ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Registrasi</dt><dd class="font-mono text-slate-200">{{ $item->registration_number ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Stok / Min</dt><dd class="font-mono text-slate-200">{{ $item->quantity }} / {{ $item->min_quantity }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Kondisi</dt><dd class="text-emerald-400">{{ $item->condition->label() }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Status</dt><dd class="text-cyan-400">{{ $item->status->label() }}</dd></div>
            </dl>

            <div class="pt-3 border-t border-slate-800 flex flex-wrap gap-2">
                <a href="{{ route('rooms.logistik.items.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300">Kembali</a>
                <a href="{{ route('rooms.logistik.items.stock-card', $item->id) }}" class="px-3 py-1.5 rounded-lg bg-emerald-400/15 border border-emerald-400/30 text-xs text-emerald-300">Kartu Stok</a>
                @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang))
                    <a href="{{ route('rooms.logistik.items.edit', $item->id) }}" class="px-3 py-1.5 rounded-lg bg-amber-400/15 border border-amber-400/30 text-xs text-amber-300">Ubah</a>
                    @if ($item->status !== \App\Enums\Logistik\ItemStatus::Dipinjam)
                        <form method="POST" action="{{ route('rooms.logistik.items.destroy', $item->id) }}" onsubmit="return confirm('Hapus barang ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/30 text-xs text-rose-400 cursor-pointer">Hapus</button>
                        </form>
                    @endif
                @endif
            </div>
        </section>

        <div class="lg:col-span-8 space-y-6">
            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="p-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Riwayat Perpindahan Pemegang &amp; Kegiatan Senjata</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-4 py-3 font-medium">Waktu</th>
                                <th class="px-4 py-3 font-medium">Pemegang (Lama &rarr; Baru)</th>
                                <th class="px-4 py-3 font-medium">Keterangan / Kegiatan</th>
                                <th class="px-4 py-3 font-medium">Petugas / Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($item->custodyLogs as $clog)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-400 whitespace-nowrap">{{ $clog->changed_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-200">
                                        <span class="text-slate-400">{{ $clog->previous_holder ?? '-' }}</span>
                                        <span class="mx-1 text-cyan-400">&rarr;</span>
                                        <span class="font-semibold text-slate-100">{{ $clog->new_holder ?? '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-amber-300">
                                        <span class="text-slate-400">{{ $clog->previous_deployment ?? '-' }}</span>
                                        <span class="mx-1 text-cyan-400">&rarr;</span>
                                        <span class="font-semibold">{{ $clog->new_deployment ?? '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-400">
                                        <div class="text-slate-300">{{ $clog->actor?->name ?? 'Sistem' }}</div>
                                        <div>{{ $clog->note }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada catatan perpindahan pemegang/kegiatan sejak sinkronisasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="p-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Riwayat Peminjaman Barang</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-4 py-3 font-medium">Kode Pinjam</th>
                                <th class="px-4 py-3 font-medium">Peminjam</th>
                                <th class="px-4 py-3 font-medium">Qty</th>
                                <th class="px-4 py-3 font-medium">Kondisi Keluar / Masuk</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($item->loanItems as $line)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-cyan-400">
                                        @if ($line->loan)
                                            <a href="{{ route('rooms.logistik.loans.show', $line->loan->id) }}" class="hover:underline">{{ $line->loan->code }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-200">{{ $line->loan?->borrower?->displayName() ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-300">{{ $line->qty }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-300">{{ $line->condition_out?->label() ?? '-' }} / {{ $line->condition_in?->label() ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-cyan-300">{{ $line->loan?->status?->label() ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Barang ini belum pernah dipinjam melalui kios.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-room-layout>
