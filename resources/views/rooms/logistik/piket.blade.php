<x-room-layout :room="$room" title="Penyiapan Senpi Piket — Logistik" header="Penyiapan & Kendali Senpi Piket" subheader="Transaksi keluar-masuk senpi & amunisi terproteksi DB::transaction">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Pengambilan Senpi Piket</h2>
            <p class="text-xs text-slate-400 mt-1">Hanya senpi berstatus <code class="text-emerald-400">di_gudang</code> dan kondisi baik yang dapat diserahkan.</p>

            @if (session('simsa_warning'))
                <div class="mt-3 p-3 rounded-lg bg-amber-950/60 border border-amber-400/40 text-xs text-amber-200">
                    <strong>Peringatan SIMSA:</strong> {{ session('simsa_warning') }}
                </div>
            @endif

            <form method="POST" action="{{ route('rooms.logistik.piket.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Pilih Senpi Gudang</label>
                    <select name="log_firearm_id" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="">-- Pilih Nomor Seri Senpi --</option>
                        @foreach ($availableFirearms as $fa)
                            <option value="{{ $fa->id }}" @selected((int) old('log_firearm_id') === $fa->id)>
                                {{ $fa->serial_number }} — {{ $fa->firearm_type }} (Amunisi: {{ $fa->ammo_stock }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Pangkat</label>
                        <input id="piket-rank" type="text" name="borrower_rank" value="{{ old('borrower_rank', 'Bripka') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">NRP</label>
                        <input id="piket-nrp" type="text" name="borrower_nrp" value="{{ old('borrower_nrp') }}" required placeholder="89010123" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Personel Piket</label>
                    <input id="piket-name" type="text" name="borrower_name" list="piket-personnel-list" value="{{ old('borrower_name') }}" required placeholder="Ketik atau pilih personel SDM/Ops..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    <datalist id="piket-personnel-list">
                        @foreach ($personnelSuggestions as $person)
                            <option value="{{ $person['name'] }}">{{ trim($person['rank'].' '.$person['name'].($person['nrp'] ? ' (NRP '.$person['nrp'].')' : '')) }}</option>
                        @endforeach
                    </datalist>
                    <div id="piket-simsa-hint" class="mt-1 text-[11px] text-slate-400 hidden"></div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-slate-300 mb-1">Pos Penugasan Piket</label>
                        <input type="text" name="duty_post" value="{{ old('duty_post', 'Piket Penjagaan Mako') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Amunisi (Butir)</label>
                        <input type="number" name="ammo_out" min="0" value="{{ old('ammo_out', 15) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Serah Terima</label>
                    <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">{{ old('notes') }}</textarea>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-400 cursor-pointer">
                    <input type="checkbox" name="allow_expired_simsa" value="1" @checked(old('allow_expired_simsa')) class="rounded bg-slate-950 border-slate-700 text-amber-400">
                    <span>Izinkan sementara bila SIMSA kedaluwarsa (darurat / perintah pimpinan)</span>
                </label>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Catat Keluar Senpi Piket
                </button>
            </form>
        </section>

        <div class="xl:col-span-8 space-y-6">
            <section class="rounded-xl bg-slate-900 border border-amber-400/30 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-amber-400">Senpi Sedang Dipakai Piket ({{ $activeLogs->count() }})</h2>
                        <p class="text-xs text-slate-400">Klik kembalikan saat serah terima jaga selesai agar status otomatis kembali ke gudang.</p>
                    </div>
                </div>

                <div class="divide-y divide-slate-800">
                    @forelse ($activeLogs as $active)
                        <div class="p-4 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/40 font-mono text-xs text-amber-400">DIPAKAI PIKET</span>
                                        <span class="font-mono text-sm font-bold text-cyan-400">{{ $active->firearm?->serial_number }}</span>
                                        <span class="text-xs text-slate-400">({{ $active->firearm?->firearm_type }})</span>
                                    </div>
                                    <div class="mt-1 text-sm font-medium text-slate-100">
                                        {{ $active->borrower_rank }} {{ $active->borrower_name }} <span class="font-mono text-xs text-slate-400">NRP {{ $active->borrower_nrp }}</span>
                                    </div>
                                    <div class="text-xs text-slate-400">
                                        Pos: {{ $active->duty_post }} &bull; Amunisi dibawa: <span class="font-mono text-amber-300">{{ $active->ammo_out }} butir</span> &bull; Keluar: {{ $active->checked_out_at->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('rooms.logistik.piket.return', $active->id) }}" class="pt-2 border-t border-slate-800/80 grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-end">
                                @csrf
                                <div>
                                    <label class="block text-[11px] text-slate-400 mb-1">Amunisi Kembali (maks {{ $active->ammo_out }})</label>
                                    <input type="number" name="ammo_returned" min="0" max="{{ $active->ammo_out }}" value="{{ $active->ammo_out }}" required class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-400 mb-1">Kondisi Kembali</label>
                                    <select name="return_condition" class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                        <option value="baik">Baik</option>
                                        <option value="rusak_ringan">Rusak Ringan</option>
                                        <option value="rusak_berat">Rusak Berat</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-400 mb-1">Keterangan (wajib jika selisih)</label>
                                    <input type="text" name="notes" placeholder="Lengkap & aman / alasan selisih" class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                </div>
                                <button type="submit" class="py-1.5 px-3 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-semibold text-xs transition cursor-pointer">
                                    Kembalikan ke Gudang
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-400">Seluruh senpi berada aman di dalam gudang.</div>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Riwayat Pengembalian Senpi Piket</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-4 py-3 font-medium">Senpi</th>
                                <th class="px-4 py-3 font-medium">Personel &amp; Pos</th>
                                <th class="px-4 py-3 font-medium">Amunisi (Keluar/Kembali)</th>
                                <th class="px-4 py-3 font-medium">Waktu Kembali</th>
                                <th class="px-4 py-3 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($historyLogs as $log)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-cyan-400">{{ $log->firearm?->serial_number }}</td>
                                    <td class="px-4 py-3">
                                        <div class="text-slate-200">{{ $log->borrower_rank }} {{ $log->borrower_name }}</div>
                                        <div class="text-xs text-slate-400">{{ $log->duty_post }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-300">
                                        {{ $log->ammo_out }} / {{ $log->ammo_returned ?? 0 }} btr
                                        @if ($log->ammo_returned !== null && $log->ammo_returned < $log->ammo_out)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-500/15 border border-rose-400/40 text-[10px] text-rose-300">
                                                Selisih -{{ $log->ammo_out - $log->ammo_returned }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-emerald-400">{{ $log->returned_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('rooms.logistik.piket.destroy', $log->id) }}" onsubmit="return confirm('Hapus riwayat ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada riwayat pengembalian piket.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <script>
        (function initPiketAutocomplete() {
            const suggestions = @json($personnelSuggestions);
            const simsaMap = @json($simsaByNrp);
            const nameInput = document.getElementById('piket-name');
            const rankInput = document.getElementById('piket-rank');
            const nrpInput = document.getElementById('piket-nrp');
            const simsaHint = document.getElementById('piket-simsa-hint');

            function updateSimsaHint() {
                if (!nrpInput || !simsaHint) return;
                const nrp = nrpInput.value.trim();
                if (!nrp) {
                    simsaHint.classList.add('hidden');
                    return;
                }
                const info = simsaMap[nrp];
                simsaHint.classList.remove('hidden');
                if (!info) {
                    simsaHint.className = 'mt-1 text-[11px] text-amber-300';
                    simsaHint.textContent = 'Info SIMSA: belum ada surat izin tercatat untuk NRP ini.';
                } else if (info.status === 'expired') {
                    simsaHint.className = 'mt-1 text-[11px] text-rose-400 font-semibold';
                    simsaHint.textContent = `SIMSA ${info.permit_number} KEDALUWARSA (${info.expired_date})!`;
                } else if (info.status === 'expiring_soon') {
                    simsaHint.className = 'mt-1 text-[11px] text-amber-300';
                    simsaHint.textContent = `SIMSA ${info.permit_number} segera habis (${info.expired_date}).`;
                } else {
                    simsaHint.className = 'mt-1 text-[11px] text-emerald-400';
                    simsaHint.textContent = `SIMSA ${info.permit_number} aktif s.d. ${info.expired_date}.`;
                }
            }

            if (nameInput) {
                nameInput.addEventListener('change', () => {
                    const match = suggestions.find((p) => p.name.toLowerCase() === nameInput.value.trim().toLowerCase());
                    if (match) {
                        if (rankInput && match.rank) rankInput.value = match.rank;
                        if (nrpInput && match.nrp) nrpInput.value = match.nrp;
                        updateSimsaHint();
                    }
                });
            }
            if (nrpInput) {
                nrpInput.addEventListener('input', updateSimsaHint);
            }
            updateSimsaHint();
        })();
    </script>
</x-room-layout>
