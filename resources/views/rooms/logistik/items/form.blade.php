@php $isEdit = $item->exists; @endphp
<x-room-layout :room="$room" :title="($isEdit ? 'Ubah' : 'Tambah') . ' Barang — Logistik'" :header="$isEdit ? 'Ubah Data Barang: ' . $item->code : 'Tambah Barang Inventaris Logistik'" subheader="Lengkapi identitas teknis, nomor seri/registrasi, stok, dan foto barang">
    <form method="POST" action="{{ $isEdit ? route('rooms.logistik.items.update', $item->id) : route('rooms.logistik.items.store') }}" enctype="multipart/form-data" class="max-w-4xl p-6 rounded-xl bg-slate-900 border border-slate-800 space-y-5">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs text-slate-300 mb-1">Kategori Barang *</label>
                <select name="category_id" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) old('category_id', $item->category_id) === $cat->id)>
                            {{ $cat->name }} ({{ $cat->is_serialized ? 'Serial 1 Unit' : 'Massal Qty' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Lokasi Penyimpanan</label>
                <select name="location_id" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    <option value="">-- Pilih Lokasi --</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((int) old('location_id', $item->location_id) === $loc->id)>{{ $loc->code }} — {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Kode Barang *</label>
                <input type="text" name="code" value="{{ old('code', $item->code) }}" required placeholder="LOG-HT-001" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Barcode Code 128 (Kosongkan = samakan Kode)</label>
                <input type="text" name="barcode" value="{{ old('barcode', $item->barcode) }}" placeholder="LOG-HT-001" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
        </div>

        <div>
            <label class="block text-xs text-slate-300 mb-1">Nama Barang *</label>
            <input type="text" name="name" value="{{ old('name', $item->name) }}" required placeholder="Handy Talky Motorola XiR P8668i" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <input type="text" name="brand" value="{{ old('brand', $item->brand) }}" placeholder="Merek" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            <input type="text" name="model" value="{{ old('model', $item->model) }}" placeholder="Model / Jenis Senjata" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            <input type="text" name="serial_number" value="{{ old('serial_number', $item->serial_number) }}" placeholder="Nomor Seri / Senpi" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            <input type="text" name="registration_number" value="{{ old('registration_number', $item->registration_number) }}" placeholder="Nomor Registrasi" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
        </div>

        <div class="p-4 rounded-lg bg-slate-950/60 border border-slate-800 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-semibold text-cyan-400">Data Pemegang &amp; Kegiatan / Lokasi Senjata (Opsional untuk Senpi)</div>
                <div class="text-[11px] text-slate-400">Ketik nama personel untuk auto-isi Pangkat &amp; NRP dari data SDM/Satuan</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input id="holder-name-input" type="text" list="personnel-suggestions-list" name="holder_name" value="{{ old('holder_name', $item->holder_name) }}" placeholder="Nama Pemegang" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <input id="holder-rank-input" type="text" name="holder_rank" value="{{ old('holder_rank', $item->holder_rank) }}" placeholder="Pangkat (misal: BHARADA / BRIPDA)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <input id="holder-nrp-input" type="text" name="holder_nrp" value="{{ old('holder_nrp', $item->holder_nrp) }}" placeholder="NRP Pemegang" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
            <datalist id="personnel-suggestions-list">
                @foreach ($personnelSuggestions ?? [] as $person)
                    <option value="{{ $person['name'] }}" data-rank="{{ $person['rank'] }}" data-nrp="{{ $person['nrp'] }}">{{ trim($person['rank'].' '.$person['name'].($person['nrp'] ? ' (NRP '.$person['nrp'].')' : '')) }}</option>
                @endforeach
            </datalist>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" name="weapon_group" value="{{ old('weapon_group', $item->weapon_group) }}" placeholder="Kelompok (misal: Senpi Laras Panjang)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <input type="text" name="holder_unit" value="{{ old('holder_unit', $item->holder_unit) }}" placeholder="Den / Subden (misal: WTR / BTK)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <input type="text" name="deployment_status" value="{{ old('deployment_status', $item->deployment_status) }}" placeholder="Kegiatan / Keterangan (ORGANIK, GUDANG, PAPUA...)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
            </div>
            <input type="text" name="inspection_note" value="{{ old('inspection_note', $item->inspection_note) }}" placeholder="Catatan Pengecekan (misal: PENGECEKAN OKTOBER 2026)" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
        </div>
        <script>
            (function () {
                const nameInput = document.getElementById('holder-name-input');
                const rankInput = document.getElementById('holder-rank-input');
                const nrpInput = document.getElementById('holder-nrp-input');
                const list = document.getElementById('personnel-suggestions-list');
                if (!nameInput || !rankInput || !nrpInput || !list) {
                    return;
                }
                const directory = {};
                list.querySelectorAll('option').forEach(function (opt) {
                    directory[opt.value.trim().toUpperCase()] = {
                        rank: opt.getAttribute('data-rank') || '',
                        nrp: opt.getAttribute('data-nrp') || ''
                    };
                });
                nameInput.addEventListener('input', function () {
                    const match = directory[nameInput.value.trim().toUpperCase()];
                    if (match) {
                        if (match.rank) rankInput.value = match.rank;
                        if (match.nrp) nrpInput.value = match.nrp;
                    }
                });
            })();
        </script>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs text-slate-300 mb-1">Tahun</label>
                <input type="number" name="year" value="{{ old('year', $item->year ?? 2026) }}" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Tgl Perolehan</label>
                <input type="date" name="acquisition_date" value="{{ old('acquisition_date', $item->acquisition_date?->toDateString()) }}" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Harga Perolehan (Rp)</label>
                <input type="number" name="acquisition_price" min="0" value="{{ old('acquisition_price', $item->acquisition_price ?? 0) }}" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Qty / Min Qty (Non-Serial)</label>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="quantity" min="0" value="{{ old('quantity', $item->quantity ?? 1) }}" class="w-full px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    <input type="number" name="min_quantity" min="0" value="{{ old('min_quantity', $item->min_quantity ?? 1) }}" class="w-full px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs text-slate-300 mb-1">Kondisi</label>
                <select name="condition" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    @foreach ($conditions as $val => $label)
                        <option value="{{ $val }}" @selected(old('condition', $item->condition?->value ?? 'baik') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                    @foreach ($statuses as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', $item->status?->value ?? 'tersedia') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Foto Barang (JPG/PNG maks 5 MB)</label>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-300">
            </div>
        </div>

        <div>
            <label class="block text-xs text-slate-300 mb-1">Catatan</label>
            <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">{{ old('notes', $item->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('rooms.logistik.items.index') }}" class="px-4 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
            </button>
        </div>
    </form>
</x-room-layout>
