<x-room-layout :room="$room" title="Pengaturan Ruang Logistik" header="Pengaturan Instansi, Penomoran BA & Ambang Batas Wajah" subheader="Konfigurasi kop surat resmi, pejabat penandatangan Berita Acara, serta threshold face recognition">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-slate-900 border border-slate-800 p-1 text-xs">
            <a href="{{ route('rooms.logistik.settings.index') }}" class="px-3 py-1.5 rounded-md bg-cyan-400 text-slate-950 font-semibold">Pengaturan Logistik</a>
            <a href="{{ route('rooms.logistik.users.index') }}" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-cyan-400">Personel &amp; Peran Logistik</a>
        </div>
    </div>

    <form method="POST" action="{{ route('rooms.logistik.settings.update') }}" class="max-w-4xl p-6 rounded-xl bg-slate-900 border border-slate-800 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs text-slate-300 mb-1">Nama Instansi / Kop Surat</label>
                <input type="text" name="instansi_nama" value="{{ old('instansi_nama', $settings['instansi_nama']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Alamat Instansi</label>
                <input type="text" name="instansi_alamat" value="{{ old('instansi_alamat', $settings['instansi_alamat']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Kota</label>
                    <input type="text" name="instansi_kota" value="{{ old('instansi_kota', $settings['instansi_kota']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Tempat Terbit BA</label>
                    <input type="text" name="document_place" value="{{ old('document_place', $settings['document_place']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-800">
            <div>
                <label class="block text-xs text-slate-300 mb-1">Nama Pejabat Penandatangan</label>
                <input type="text" name="pejabat_nama" value="{{ old('pejabat_nama', $settings['pejabat_nama']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Pangkat Pejabat</label>
                <input type="text" name="pejabat_pangkat" value="{{ old('pejabat_pangkat', $settings['pejabat_pangkat']) }}" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Jabatan Pejabat</label>
                <input type="text" name="pejabat_jabatan" value="{{ old('pejabat_jabatan', $settings['pejabat_jabatan']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">NRP / NIP Pejabat</label>
                <input type="text" name="pejabat_nip" value="{{ old('pejabat_nip', $settings['pejabat_nip']) }}" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-800">
            <div>
                <label class="block text-xs text-slate-300 mb-1">Format Nomor Berita Acara</label>
                <input type="text" name="document_number_format" value="{{ old('document_number_format', $settings['document_number_format']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Jumlah Rangkap BA</label>
                <input type="number" name="document_copies" min="1" max="10" value="{{ old('document_copies', $settings['document_copies']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Batas Jarak Wajah (0.20 - 0.95)</label>
                <input type="number" name="face_match_threshold" step="0.01" min="0.20" max="0.95" value="{{ old('face_match_threshold', $settings['face_match_threshold']) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-cyan-400">
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</x-room-layout>
