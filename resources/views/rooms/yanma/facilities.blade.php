<x-room-layout :room="$room" title="Gedung & Pemondokan Dinas — Yanma Bantek" header="Pemeliharaan Gedung, Sarpras & Pemondokan Dinas" subheader="Inventarisasi kondisi fasilitas markas, kebersihan lingkungan, dan mess/perumahan dinas">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Tambah Data Gedung / Mess</h2>
            <form method="POST" action="{{ route('rooms.yanma.facilities.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <select name="category" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="Pemeliharaan Gedung">Pemeliharaan Gedung</option>
                    <option value="Pemondokan / Mess Dinas">Pemondokan / Mess Dinas</option>
                    <option value="Halaman & Lingkungan">Halaman &amp; Lingkungan</option>
                    <option value="Sarpras Markas">Sarpras Markas</option>
                </select>
                <input type="text" name="facility_name" required placeholder="Nama Gedung / Unit Mess Dinas" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="location_block" placeholder="Blok / Sektor" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <input type="text" name="occupant_or_pic" placeholder="Penghuni / PJ" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <select name="status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="baik">Kondisi Baik</option>
                    <option value="dalam_pemeliharaan">Dalam Pemeliharaan</option>
                    <option value="butuh_renovasi">Butuh Renovasi</option>
                </select>
                <textarea name="notes" rows="2" placeholder="Rincian pemeliharaan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Data Fasilitas
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Gedung, Sarpras &amp; Pemondokan Dinas</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kategori</th>
                            <th class="px-4 py-3 font-medium">Fasilitas &amp; Lokasi</th>
                            <th class="px-4 py-3 font-medium">PJ / Penghuni</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($facilities as $f)
                            <tr>
                                <td class="px-4 py-3 text-xs text-cyan-400">{{ $f->category }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $f->facility_name }}</div>
                                    <div class="text-xs text-slate-400">{{ $f->location_block }} {{ $f->notes ? '• '.$f->notes : '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-300">{{ $f->occupant_or_pic ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400">{{ $f->status }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.yanma.facilities.destroy', $f->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data gedung atau pemondokan dinas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
