<x-room-layout :room="$room" title="Lokasi Penyimpanan — Logistik" header="Master Lokasi & Gudang Logistik" subheader="Pengaturan gudang, garasi, ruang penyimpanan, dan penanggung jawab (PIC)">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-slate-900 border border-slate-800 p-1 text-xs">
            <a href="{{ route('rooms.logistik.categories.index') }}" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-cyan-400">Kategori Barang</a>
            <a href="{{ route('rooms.logistik.locations.index') }}" class="px-3 py-1.5 rounded-md bg-cyan-400 text-slate-950 font-semibold">Lokasi Gudang</a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Tambah Lokasi Baru</h2>
            <form method="POST" action="{{ route('rooms.logistik.locations.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Kode Lokasi</label>
                        <input type="text" name="code" required placeholder="GDG-01" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tipe</label>
                        <select name="type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            @foreach ($types as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nama Lokasi</label>
                    <input type="text" name="name" required placeholder="Gudang Utama Alsus" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Penanggung Jawab (PIC)</label>
                    <select name="pic_user_id" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="">-- Tanpa PIC --</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->displayName() }} ({{ $u->username }})</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="is_restricted" value="1" class="rounded bg-slate-950 border-slate-700 text-cyan-400">
                    <span>Area Terbatas (Akses Terkendali)</span>
                </label>
                <textarea name="notes" rows="2" placeholder="Catatan lokasi..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Lokasi
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Lokasi Penyimpanan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kode &amp; Nama</th>
                            <th class="px-4 py-3 font-medium">Tipe &amp; Akses</th>
                            <th class="px-4 py-3 font-medium">PIC</th>
                            <th class="px-4 py-3 font-medium">Item</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($locations as $loc)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-mono text-xs text-cyan-400">{{ $loc->code }}</span>
                                    <div class="font-medium text-slate-100">{{ $loc->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-slate-200">{{ $loc->type->label() }}</span>
                                    @if ($loc->is_restricted)
                                        <span class="ml-1 px-2 py-0.5 rounded bg-rose-500/15 border border-rose-500/30 text-rose-400">Terbatas</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-300">{{ $loc->pic?->displayName() ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400">{{ $loc->items_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.logistik.locations.destroy', $loc->id) }}" onsubmit="return confirm('Hapus lokasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada lokasi terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
