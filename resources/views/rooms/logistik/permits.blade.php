<x-room-layout :room="$room" title="Surat & Izin Bawa Senpi — Logistik" header="Surat & Izin Bawa Senpi (SIMSA / Pinjam Pakai)" subheader="Penyimpanan scan izin senpi privat dengan deteksi dini masa berlaku">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Registrasi SIMSA / Izin Senpi</h2>
            <p class="text-xs text-slate-400 mt-1">Berkas scan disimpan di private disk (PDF/JPG/PNG maks 10 MB).</p>

            <form method="POST" action="{{ route('rooms.logistik.permits.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Jenis Surat</label>
                        <select name="permit_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            <option value="SIMSA">SIMSA</option>
                            <option value="Pinjam Pakai">Pinjam Pakai</option>
                            <option value="Sprin Senpi">Sprin Senpi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Nomor Surat/SIMSA</label>
                        <input type="text" name="permit_number" value="{{ old('permit_number') }}" required placeholder="SIMSA/014/XII/2026" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Senpi Terkait</label>
                    <select name="log_firearm_id" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="">-- Pilih Senpi (Opsional) --</option>
                        @foreach ($firearms as $fa)
                            <option value="{{ $fa->id }}">{{ $fa->serial_number }} — {{ $fa->firearm_type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Pangkat</label>
                        <input id="permit-rank" type="text" name="holder_rank" value="{{ old('holder_rank', 'Iptu') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">NRP</label>
                        <input id="permit-nrp" type="text" name="holder_nrp" value="{{ old('holder_nrp') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Pemegang Izin</label>
                    <input id="permit-name" type="text" name="holder_name" list="permit-personnel-list" value="{{ old('holder_name') }}" required placeholder="Ketik atau pilih personel..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    <datalist id="permit-personnel-list">
                        @foreach ($personnelSuggestions as $person)
                            <option value="{{ $person['name'] }}">{{ trim($person['rank'].' '.$person['name'].($person['nrp'] ? ' (NRP '.$person['nrp'].')' : '')) }}</option>
                        @endforeach
                    </datalist>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Tanggal Terbit</label>
                        <input type="date" name="issued_date" value="{{ old('issued_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Berlaku Sampai</label>
                        <input type="date" name="expired_date" value="{{ old('expired_date', now()->addYear()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Upload Scan Surat (PDF/JPG/PNG)</label>
                    <input type="file" name="scan_file" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan</label>
                    <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Simpan Surat Izin
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-100">Daftar SIMSA &amp; Surat Pinjam Pakai Senpi</h2>
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/40 text-amber-400">&lt; 30 Hari: Peringatan</span>
                    <span class="px-2 py-0.5 rounded bg-rose-500/15 border border-rose-500/40 text-rose-400">Kedaluwarsa</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Surat &amp; Senpi</th>
                            <th class="px-4 py-3 font-medium">Pemegang</th>
                            <th class="px-4 py-3 font-medium">Masa Berlaku</th>
                            <th class="px-4 py-3 font-medium">Status Izin</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($permits as $permit)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs text-cyan-400">{{ $permit->permit_type }} // {{ $permit->permit_number }}</div>
                                    <div class="text-xs text-slate-400">{{ $permit->firearm?->serial_number ?? 'Tanpa nomor seri spesifik' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-200">{{ $permit->holder_rank }} {{ $permit->holder_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">NRP {{ $permit->holder_nrp }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">
                                    {{ $permit->expired_date->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($permit->isExpired())
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-rose-500/15 border border-rose-500/40 text-rose-400 text-xs font-semibold">
                                            Kedaluwarsa
                                        </span>
                                    @elseif ($permit->isExpiringSoon())
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-400 text-xs font-semibold">
                                            Segera Habis ({{ $permit->daysRemaining() }} hari)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/40 text-emerald-400 text-xs font-semibold">
                                            Aktif ({{ $permit->daysRemaining() }} hari)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($permit->scan_path)
                                            <a href="{{ route('rooms.logistik.permits.download', $permit->id) }}" class="px-2.5 py-1 rounded bg-cyan-400/15 text-cyan-300 border border-cyan-400/30 text-xs">Scan</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.logistik.permits.destroy', $permit->id) }}" onsubmit="return confirm('Hapus izin senpi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded bg-rose-500/10 text-rose-400 border border-rose-500/30 text-xs cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data SIMSA / Surat Izin Senpi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        (function initPermitAutocomplete() {
            const suggestions = @json($personnelSuggestions);
            const nameInput = document.getElementById('permit-name');
            const rankInput = document.getElementById('permit-rank');
            const nrpInput = document.getElementById('permit-nrp');
            if (!nameInput) return;

            nameInput.addEventListener('change', () => {
                const match = suggestions.find((p) => p.name.toLowerCase() === nameInput.value.trim().toLowerCase());
                if (match) {
                    if (rankInput && match.rank) rankInput.value = match.rank;
                    if (nrpInput && match.nrp) nrpInput.value = match.nrp;
                }
            });
        })();
    </script>
</x-room-layout>
