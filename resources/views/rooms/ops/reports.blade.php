<x-room-layout :room="$room" title="Laporan & Administrasi Operasional — Ruang Ops" header="Administrasi & Input Laporan Operasional" subheader="Pengelolaan laporan harian, mingguan, bulanan, hasil tugas, situasi kondisi, kejadian tertentu, serta pemeriksaan kelengkapan data staf">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Input Laporan Operasional</h2>
            <p class="text-xs text-slate-400 mt-1">Catat laporan berkala atau insidental serta lampiran berkas dari anggota/staf.</p>

            <form method="POST" action="{{ route('rooms.ops.reports.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Jenis Laporan</label>
                        <select name="report_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            @foreach ($reportTypes as $type)
                                <option value="{{ $type }}" @selected(old('report_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal</label>
                        <input type="date" name="report_date" value="{{ old('report_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Judul / Perihal Laporan</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Laporan Situasi & Pelaksanaan Tugas Harian" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Pengirim / Data Staf</label>
                        <input type="text" name="submitted_by_staff" value="{{ old('submitted_by_staff') }}" placeholder="Nama anggota / unit" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Kelengkapan Dokumen</label>
                        <select name="completeness_status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <option value="belum_diperiksa">Belum Diperiksa</option>
                            <option value="lengkap">Lengkap</option>
                            <option value="perlu_revisi">Perlu Revisi</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Isi Laporan / Ringkasan Situasi</label>
                    <textarea name="content_summary" rows="4" required placeholder="Uraikan pelaksanaan tugas, kondisi situasi, kejadian menonjol, atau hasil pengumpulan data staf..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">{{ old('content_summary') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Lampiran File (PDF, Word, Excel, JPG maks 10 MB)</label>
                    <input type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Simpan Laporan Operasional
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-100">Arsip Laporan &amp; Pemeriksaan Kelengkapan</h2>
                <form method="GET" action="{{ route('rooms.ops.reports.index') }}" class="flex flex-wrap items-center gap-2">
                    <select name="report_type" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Jenis Laporan</option>
                        @foreach ($reportTypes as $type)
                            <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="report_date" value="{{ $selectedDate }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-cyan-400 cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal &amp; Jenis</th>
                            <th class="px-4 py-3 font-medium">Laporan &amp; Sumber Staf</th>
                            <th class="px-4 py-3 font-medium">Cek Kelengkapan</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($reports as $rep)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono text-xs text-cyan-400">{{ $rep->report_date->format('d/m/Y') }}</div>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-[11px] text-slate-200">{{ $rep->report_type }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $rep->title }}</div>
                                    <p class="text-xs text-slate-300 mt-0.5 line-clamp-2">{{ $rep->content_summary }}</p>
                                    @if ($rep->submitted_by_staff)
                                        <div class="text-[11px] text-slate-400 mt-1">Sumber Data: {{ $rep->submitted_by_staff }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <form method="POST" action="{{ route('rooms.ops.reports.completeness', $rep->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="completeness_status" onchange="this.form.submit()" class="px-2 py-1 rounded bg-slate-950 border border-slate-700 text-xs {{ $rep->completeness_status === 'lengkap' ? 'text-emerald-400' : ($rep->completeness_status === 'perlu_revisi' ? 'text-rose-400' : 'text-amber-400') }}">
                                            <option value="belum_diperiksa" @selected($rep->completeness_status === 'belum_diperiksa')>Belum Diperiksa</option>
                                            <option value="lengkap" @selected($rep->completeness_status === 'lengkap')>Lengkap</option>
                                            <option value="perlu_revisi" @selected($rep->completeness_status === 'perlu_revisi')>Perlu Revisi</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($rep->file_path)
                                            <a href="{{ route('rooms.ops.reports.download', $rep->id) }}" class="px-2.5 py-1 rounded bg-cyan-400/15 text-cyan-300 border border-cyan-400/30 text-xs">Unduh</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.ops.reports.destroy', $rep->id) }}" onsubmit="return confirm('Hapus laporan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada laporan operasional tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reports->hasPages())
                <div class="p-4 border-t border-slate-800">{{ $reports->links() }}</div>
            @endif
        </section>
    </div>
</x-room-layout>
