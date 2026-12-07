<x-room-layout :room="$room" title="Angkutan & Kendaraan Dinas — Yanma Bantek" header="Layanan Angkutan & Inventaris Kendaraan Dinas" subheader="Pengelolaan angkutan personel/pejabat serta pemeliharaan ranmor dinas Yanma">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Registrasi Ranmor / Angkutan</h2>
            <form method="POST" action="{{ route('rooms.yanma.vehicles.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="vehicle_plate" required placeholder="No. Pol Dinas (VIII-1024-XX)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    <select name="vehicle_type" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="Roda 4">Roda 4</option>
                        <option value="Bus/Truk Angkutan">Bus/Truk Angkutan</option>
                        <option value="Roda 2">Roda 2</option>
                    </select>
                </div>
                <input type="text" name="vehicle_name" required placeholder="Merk / Tipe Kendaraan (Isuzu Elf / Hilux)" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <select name="service_purpose" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="Angkutan Personel">Angkutan Personel</option>
                    <option value="Angkutan Pejabat">Angkutan Pejabat</option>
                    <option value="Operasional Yanma">Operasional Yanma</option>
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="driver_name" placeholder="Pengemudi" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <select name="condition_status" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="siap">Siap Operasional</option>
                        <option value="servis_berkala">Servis Berkala</option>
                        <option value="perbaikan">Perbaikan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Tanggal Harwat Terakhir</label>
                    <input type="date" name="last_maintenance_date" value="{{ now()->toDateString() }}" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <textarea name="notes" rows="2" placeholder="Catatan BBM / kondisi mesin..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Kendaraan Dinas
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Kendaraan Dinas &amp; Layanan Angkutan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">No. Pol &amp; Kendaraan</th>
                            <th class="px-4 py-3 font-medium">Peruntukan &amp; Pengemudi</th>
                            <th class="px-4 py-3 font-medium">Status Kesiapan</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($vehicles as $v)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs font-bold text-cyan-400">{{ $v->vehicle_plate }}</div>
                                    <div class="text-slate-100 text-xs">{{ $v->vehicle_name }} ({{ $v->vehicle_type }})</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-300">
                                    <div>{{ $v->service_purpose }}</div>
                                    <div class="text-slate-500">Pengemudi: {{ $v->driver_name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('rooms.yanma.vehicles.status', $v->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="condition_status" onchange="this.form.submit()" class="px-2 py-1 rounded bg-slate-950 border border-slate-700 text-xs text-slate-200">
                                            <option value="siap" @selected($v->condition_status === 'siap')>Siap</option>
                                            <option value="servis_berkala" @selected($v->condition_status === 'servis_berkala')>Servis Berkala</option>
                                            <option value="perbaikan" @selected($v->condition_status === 'perbaikan')>Perbaikan</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.yanma.vehicles.destroy', $v->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data kendaraan dinas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
