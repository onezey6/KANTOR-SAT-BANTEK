<x-room-layout :room="$room" title="Rapat Anev, Sprin & SPD — Perencanaan" header="Jadwal Rapat Anev, Lapgunggar TW 1-4, Sprin & SPD" subheader="Arsip kegiatan rapat Astamarena/Srena Polri, data dukung, Sprin Rapat, SPD, dan Nota Dinas">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Rapat Anev / Arsip Sprin</h2>
            <form method="POST" action="{{ route('rooms.perencanaan.meetings.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Triwulan</label>
                        <select name="quarter" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            @foreach (['TW-1', 'TW-2', 'TW-3', 'TW-4', 'Insidental'] as $tw)
                                <option value="{{ $tw }}">{{ $tw }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal</label>
                        <input type="date" name="meeting_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Jenis Berkas</label>
                    <select name="document_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        @foreach (['Lapgunggar', 'Sprin Rapat', 'SPD', 'Nota Dinas', 'Data Dukung'] as $dtype)
                            <option value="{{ $dtype }}">{{ $dtype }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Penyelenggara</label>
                    <input type="text" name="organizer" value="Astamarena / Srena Polri" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Perihal / Nama Kegiatan</label>
                    <input type="text" name="title" required placeholder="Rapat Anev Lapgunggar TW-4" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="reference_number" placeholder="Nomor Sprin / SPD" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    <input type="text" name="location" placeholder="Lokasi Rapat" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <input type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300">
                <textarea name="notes" rows="2" placeholder="Catatan tindak lanjut..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Data Rapat / Sprin
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Rapat Anev, Sprin, SPD &amp; Nota Dinas</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">TW &amp; Tanggal</th>
                            <th class="px-4 py-3 font-medium">Jenis &amp; Nomor</th>
                            <th class="px-4 py-3 font-medium">Agenda &amp; Penyelenggara</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($meetings as $m)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-mono text-xs text-cyan-400">{{ $m->quarter }}</span>
                                    <div class="font-mono text-xs text-slate-400">{{ $m->meeting_date->format('d/m/Y') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-xs text-amber-300">{{ $m->document_type }}</span>
                                    <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $m->reference_number ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $m->title }}</div>
                                    <div class="text-xs text-slate-400">{{ $m->organizer }} &bull; {{ $m->location ?? 'Mabes/Satuan' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($m->file_path)
                                            <a href="{{ route('rooms.perencanaan.meetings.download', $m->id) }}" class="text-xs text-cyan-400 hover:underline">Unduh</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.perencanaan.meetings.destroy', $m->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada jadwal rapat Anev atau arsip Sprin/SPD.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>
