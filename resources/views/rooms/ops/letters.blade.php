<x-room-layout :room="$room" title="Surat Perintah & Administrasi — Ruang Ops" header="Surat Perintah, Surat Masuk/Keluar & Arsip Dokumen" subheader="Pembuatan dan pengarsipan surat perintah, surat masuk/keluar, pengelompokan berdasarkan tanggal & jenis kegiatan, serta cek kelengkapan">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Buat / Arsipkan Surat Ops</h2>
            <form method="POST" action="{{ route('rooms.ops.letters.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Jenis Dokumen</label>
                        <select name="letter_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            @foreach ($letterTypes as $lt)
                                <option value="{{ $lt }}">{{ $lt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal Surat</label>
                        <input type="date" name="letter_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nomor Surat / Sprin</label>
                    <input type="text" name="letter_number" required placeholder="SPRIN/312/XII/OPS.1.1./2026" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Jenis Kegiatan</label>
                        <input type="text" name="activity_type" required placeholder="Pam VIP / BKO / Patroli" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Asal / Tujuan Surat</label>
                        <input type="text" name="counterparty" placeholder="Pasgegana / Tim Bantek" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Perihal / Judul Surat</label>
                    <input type="text" name="subject" required placeholder="Perintah Pelaksanaan Tugas BKO Bantek" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Kelengkapan Dokumen</label>
                    <select name="completeness_status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="lengkap_terarsip">Lengkap &amp; Terarsip</option>
                        <option value="diperiksa">Sedang Diperiksa</option>
                        <option value="draft">Draft Penyusunan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Ringkasan Isi / Instruksi</label>
                    <textarea name="summary" rows="3" placeholder="Ringkasan poin surat perintah atau disposisi..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Berkas Digital Surat (Opsional)</label>
                    <input type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Simpan &amp; Kelompokkan Surat
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-100">Arsip Surat Perintah, Masuk, Keluar &amp; Dokumen Resmi</h2>
                <form method="GET" action="{{ route('rooms.ops.letters.index') }}" class="flex flex-wrap items-center gap-2">
                    <select name="letter_type" class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Jenis Surat</option>
                        @foreach ($letterTypes as $lt)
                            <option value="{{ $lt }}" @selected($selectedLetterType === $lt)>{{ $lt }}</option>
                        @endforeach
                    </select>
                    <select name="activity_type" class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Jenis Kegiatan</option>
                        @foreach ($activityTypes as $actType)
                            <option value="{{ $actType }}" @selected($selectedActivityType === $actType)>{{ $actType }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="letter_date" value="{{ $selectedLetterDate }}" class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-cyan-400 cursor-pointer">Kelompokkan</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal &amp; Nomor</th>
                            <th class="px-4 py-3 font-medium">Jenis &amp; Perihal</th>
                            <th class="px-4 py-3 font-medium">Kelengkapan</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($letters as $letter)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono text-xs text-cyan-400">{{ $letter->letter_date->format('d/m/Y') }}</div>
                                    <div class="font-mono text-xs text-slate-300 mt-0.5">{{ $letter->letter_number }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-[11px] text-amber-300">{{ $letter->letter_type }}</span>
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[11px] text-cyan-300">{{ $letter->activity_type }}</span>
                                    </div>
                                    <div class="font-medium text-slate-100">{{ $letter->subject }}</div>
                                    @if ($letter->counterparty)
                                        <div class="text-xs text-slate-400">Asal/Tujuan: {{ $letter->counterparty }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <form method="POST" action="{{ route('rooms.ops.letters.status', $letter->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="completeness_status" onchange="this.form.submit()" class="px-2 py-1 rounded bg-slate-950 border border-slate-700 text-xs {{ $letter->completeness_status === 'lengkap_terarsip' ? 'text-emerald-400' : 'text-amber-400' }}">
                                            <option value="draft" @selected($letter->completeness_status === 'draft')>Draft</option>
                                            <option value="diperiksa" @selected($letter->completeness_status === 'diperiksa')>Diperiksa</option>
                                            <option value="lengkap_terarsip" @selected($letter->completeness_status === 'lengkap_terarsip')>Lengkap &amp; Terarsip</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($letter->file_path)
                                            <a href="{{ route('rooms.ops.letters.download', $letter->id) }}" class="px-2.5 py-1 rounded bg-cyan-400/15 text-cyan-300 border border-cyan-400/30 text-xs">Unduh</a>
                                        @endif
                                        <form method="POST" action="{{ route('rooms.ops.letters.destroy', $letter->id) }}" onsubmit="return confirm('Hapus surat ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada surat perintah atau dokumen administrasi Ops.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($letters->hasPages())
                <div class="p-4 border-t border-slate-800">{{ $letters->links() }}</div>
            @endif
        </section>
    </div>
</x-room-layout>
