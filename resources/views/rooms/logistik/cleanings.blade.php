<x-room-layout :room="$room" title="Pembersihan & Perawatan Senpi — Logistik" header="Pembersihan & Perawatan Senpi" subheader="Log pemeliharaan berkala yang otomatis menyinkronkan waktu pembersihan terakhir pada master senpi">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Pembersihan Baru</h2>
            <form method="POST" action="{{ route('rooms.logistik.cleanings.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Pilih Senpi</label>
                    <select name="log_firearm_id" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="">-- Pilih Senpi --</option>
                        @foreach ($firearms as $fa)
                            <option value="{{ $fa->id }}">{{ $fa->serial_number }} — {{ $fa->firearm_type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Waktu Pembersihan</label>
                    <input type="datetime-local" name="cleaned_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Petugas / Teknisi Harwat</label>
                    <input type="text" name="technician_name" value="{{ old('technician_name', auth()->user()->name) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Jenis Perawatan</label>
                    <input type="text" name="maintenance_type" value="{{ old('maintenance_type', 'Pembersihan Laras & Pelumasan Mekanis') }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Kondisi Setelah Perawatan</label>
                    <select name="condition_after" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="baik">Baik</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Teknis</label>
                    <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan &amp; Sinkronkan Master
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Riwayat Pemeliharaan &amp; Pembersihan Senpi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Waktu</th>
                            <th class="px-4 py-3 font-medium">Senpi</th>
                            <th class="px-4 py-3 font-medium">Tindakan Perawatan</th>
                            <th class="px-4 py-3 font-medium">Kondisi Akhir</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($cleanings as $item)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">{{ $item->cleaned_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs text-cyan-400">{{ $item->firearm?->serial_number }}</div>
                                    <div class="text-xs text-slate-400">{{ $item->firearm?->firearm_type }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-200">{{ $item->maintenance_type }}</div>
                                    <div class="text-xs text-slate-400">Petugas: {{ $item->technician_name }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-emerald-400/10 border border-emerald-400/30 font-mono text-xs text-emerald-400">{{ $item->condition_after }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.logistik.cleanings.destroy', $item->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada catatan pembersihan senpi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
