<x-room-layout :room="$room" title="Cetak Label Barcode Code 128 — Logistik" header="Cetak Label Barcode Code 128" subheader="Pilih senjata atau barang inventaris untuk dicetak ke layout stiker A4 3 kolom">
    <div class="space-y-4">
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-3">
                    <label for="label-copies" class="text-xs text-slate-300">Jumlah salinan per barang:</label>
                    <input id="label-copies" type="number" form="label-print-form" name="copies" value="1" min="1" max="12" class="w-20 px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
                <span id="label-selected-count" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 text-xs font-mono text-cyan-400">
                    0 item dipilih
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="label-select-all-visible-btn" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs text-cyan-300 cursor-pointer">
                    Pilih Semua Tampak
                </button>
                <button type="button" id="label-select-gudang-btn" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-emerald-400 text-xs text-emerald-300 cursor-pointer">
                    Pilih GUDANG Tampak
                </button>
                <button type="button" id="label-clear-selection" class="hidden px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-slate-500 text-xs text-slate-300 cursor-pointer">
                    Kosongkan Pilihan
                </button>
                <button type="submit" form="label-print-form" class="px-4 py-2 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-xs cursor-pointer">
                    Generate Halaman Cetak A4 (3 Kolom)
                </button>
            </div>
        </div>

        <div class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800 space-y-3">
                <div class="text-xs text-slate-400">
                    Menampilkan <span id="label-visible-count" class="font-mono font-semibold text-slate-100">{{ $items->count() }}</span> dari <span class="font-mono">{{ $items->count() }}</span> item &bull; Centang kotak di baris untuk memilih senjata/barang yang akan dicetak
                </div>

                <form id="label-filter-form" method="GET" action="{{ route('rooms.logistik.labels.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2">
                    <input type="text" name="q" value="{{ $search }}" autocomplete="off" placeholder="Cari no. senpi, nama pemegang, NRP..." class="lg:col-span-3 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none">

                    <select name="category_id" class="lg:col-span-2 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($selectedCategory === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <select name="weapon_type" class="lg:col-span-3 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none">
                        <option value="">Semua Jenis Senjata</option>
                        @foreach ($weaponTypes as $weaponName => $totalCount)
                            <option value="{{ $weaponName }}" @selected($selectedWeaponType === $weaponName)>{{ $weaponName }} ({{ $totalCount }})</option>
                        @endforeach
                    </select>

                    <select name="deployment_status" class="lg:col-span-2 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none">
                        <option value="">Semua Kegiatan / Keterangan</option>
                        @foreach ($deploymentStatuses as $ketName => $totalCount)
                            <option value="{{ $ketName }}" @selected($selectedDeploymentStatus === $ketName)>{{ $ketName }} ({{ $totalCount }})</option>
                        @endforeach
                    </select>

                    <select name="status" class="lg:col-span-1 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:border-cyan-400 focus:outline-none">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected($selectedStatus === $val)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="lg:col-span-1 flex items-center">
                        <button type="button" id="label-reset-btn" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-slate-500 text-xs text-slate-300 cursor-pointer {{ ($search !== '' || $selectedCategory > 0 || $selectedStatus !== '' || $selectedWeaponType !== '' || $selectedDeploymentStatus !== '') ? '' : 'hidden' }}">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <form id="label-print-form" method="POST" action="{{ route('rooms.logistik.labels.print') }}" target="_blank">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-4 py-3 w-10">
                                    <input type="checkbox" id="label-select-visible" title="Pilih semua yang tampil">
                                </th>
                                <th class="px-4 py-3 font-medium">Kode &amp; No. Senpi / Barcode</th>
                                <th class="px-4 py-3 font-medium">Jenis Senjata / Nama Barang</th>
                                <th class="px-4 py-3 font-medium">Pemegang</th>
                                <th class="px-4 py-3 font-medium">Kegiatan / Keterangan &amp; Lokasi</th>
                            </tr>
                        </thead>
                        <tbody id="label-table-body" class="divide-y divide-slate-800/80">
                            @forelse ($items as $item)
                                @php
                                    $searchHaystack = strtolower(trim(implode(' ', array_filter([
                                        $item->code,
                                        $item->barcode,
                                        $item->serial_number,
                                        $item->name,
                                        $item->model,
                                        $item->holder_name,
                                        $item->holder_rank,
                                        $item->holder_nrp,
                                        $item->holder_unit,
                                        $item->deployment_status,
                                    ]))));
                                @endphp
                                <tr
                                    class="label-row hover:bg-slate-800/30"
                                    data-search="{{ $searchHaystack }}"
                                    data-category="{{ $item->category_id }}"
                                    data-weapon="{{ $item->model ?? '' }}"
                                    data-deployment="{{ $item->deployment_status ?? '' }}"
                                    data-status="{{ $item->status->value }}"
                                >
                                    <td class="px-4 py-3">
                                        <input type="checkbox" name="item_ids[]" value="{{ $item->id }}" class="lbl-chk rounded bg-slate-950 border-slate-700 text-cyan-400 cursor-pointer">
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                        <div class="font-bold text-cyan-400">{{ $item->serial_number ?: $item->barcode }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $item->code }} &bull; {{ $item->barcode }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-100">
                                        <div>{{ $item->name }}</div>
                                        <div class="text-xs text-slate-400">{{ $item->category?->name }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        @if ($item->holder_name)
                                            <div class="font-medium text-slate-200">{{ $item->holder_name }}</div>
                                            <div class="text-slate-400 font-mono">
                                                {{ $item->holder_rank ?: '-' }}
                                                @if ($item->holder_nrp) &bull; {{ $item->holder_nrp }} @endif
                                            </div>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-300 whitespace-nowrap">
                                        @if ($item->deployment_status)
                                            <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-amber-300 font-medium">{{ $item->deployment_status }}</span>
                                            <span class="ml-1 text-slate-500">&bull; {{ $item->status->label() }}</span>
                                        @else
                                            {{ $item->location?->code ?? '-' }} &bull; {{ $item->status->label() }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada barang inventaris.</td></tr>
                            @endforelse
                            <tr id="label-empty-filter" class="hidden">
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada senjata atau barang yang cocok dengan filter.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const filterForm = document.getElementById('label-filter-form');
            const rows = Array.from(document.querySelectorAll('.label-row'));
            const emptyRow = document.getElementById('label-empty-filter');
            const visibleCountEl = document.getElementById('label-visible-count');
            const selectedCountEl = document.getElementById('label-selected-count');
            const selectVisibleCheckbox = document.getElementById('label-select-visible');
            const selectAllVisibleBtn = document.getElementById('label-select-all-visible-btn');
            const selectGudangBtn = document.getElementById('label-select-gudang-btn');
            const clearSelectionBtn = document.getElementById('label-clear-selection');
            const resetBtn = document.getElementById('label-reset-btn');

            if (!filterForm) {
                return;
            }

            const qInput = filterForm.querySelector('input[name="q"]');
            const catSelect = filterForm.querySelector('select[name="category_id"]');
            const weaponSelect = filterForm.querySelector('select[name="weapon_type"]');
            const depSelect = filterForm.querySelector('select[name="deployment_status"]');
            const statusSelect = filterForm.querySelector('select[name="status"]');

            function updateSelectionUi() {
                const allChecks = rows.map((row) => row.querySelector('.lbl-chk')).filter(Boolean);
                const selectedTotal = allChecks.filter((chk) => chk.checked).length;
                if (selectedCountEl) {
                    selectedCountEl.textContent = selectedTotal + ' item dipilih';
                }
                if (selectAllVisibleBtn) {
                selectAllVisibleBtn.addEventListener('click', function () {
                    rows.forEach((row) => {
                        if (!row.classList.contains('hidden')) {
                            const chk = row.querySelector('.lbl-chk');
                            if (chk) chk.checked = true;
                        }
                    });
                    updateSelectionUi();
                });
            }

            if (selectGudangBtn) {
                selectGudangBtn.addEventListener('click', function () {
                    rows.forEach((row) => {
                        if (!row.classList.contains('hidden') && row.dataset.deployment === 'GUDANG') {
                            const chk = row.querySelector('.lbl-chk');
                            if (chk) chk.checked = true;
                        }
                    });
                    updateSelectionUi();
                });
            }

            if (clearSelectionBtn) {
                    clearSelectionBtn.classList.toggle('hidden', selectedTotal === 0);
                }

                const visibleChecks = rows
                    .filter((row) => !row.classList.contains('hidden'))
                    .map((row) => row.querySelector('.lbl-chk'))
                    .filter(Boolean);

                if (selectVisibleCheckbox) {
                    selectVisibleCheckbox.checked = visibleChecks.length > 0 && visibleChecks.every((chk) => chk.checked);
                    selectVisibleCheckbox.indeterminate = visibleChecks.some((chk) => chk.checked) && !selectVisibleCheckbox.checked;
                }
            }

            function applyFilters() {
                const q = qInput ? qInput.value.trim().toLowerCase() : '';
                const cat = catSelect ? catSelect.value : '';
                const weapon = weaponSelect ? weaponSelect.value : '';
                const dep = depSelect ? depSelect.value : '';
                const status = statusSelect ? statusSelect.value : '';

                let visibleCount = 0;

                rows.forEach((row) => {
                    const matchQ = q === '' || (row.dataset.search || '').includes(q);
                    const matchCat = cat === '' || row.dataset.category === cat;
                    const matchWeapon = weapon === '' || row.dataset.weapon === weapon;
                    const matchDep = dep === '' || row.dataset.deployment === dep;
                    const matchStatus = status === '' || row.dataset.status === status;

                    const isVisible = matchQ && matchCat && matchWeapon && matchDep && matchStatus;
                    row.classList.toggle('hidden', !isVisible);
                    if (isVisible) {
                        visibleCount += 1;
                    }
                });

                if (visibleCountEl) {
                    visibleCountEl.textContent = String(visibleCount);
                }
                if (emptyRow) {
                    emptyRow.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
                }
                if (resetBtn) {
                    const hasFilter = q !== '' || cat !== '' || weapon !== '' || dep !== '' || status !== '';
                    resetBtn.classList.toggle('hidden', !hasFilter);
                }

                updateSelectionUi();
            }

            filterForm.addEventListener('submit', function (event) {
                event.preventDefault();
                applyFilters();
            });

            if (qInput) {
                qInput.addEventListener('input', applyFilters);
            }
            [catSelect, weaponSelect, depSelect, statusSelect].forEach(function (el) {
                if (el) {
                    el.addEventListener('change', applyFilters);
                }
            });

            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    if (qInput) {
                        qInput.value = '';
                    }
                    [catSelect, weaponSelect, depSelect, statusSelect].forEach(function (el) {
                        if (el) {
                            el.value = '';
                        }
                    });
                    applyFilters();
                });
            }

            if (selectVisibleCheckbox) {
                selectVisibleCheckbox.addEventListener('change', function () {
                    const checked = selectVisibleCheckbox.checked;
                    rows.forEach((row) => {
                        if (!row.classList.contains('hidden')) {
                            const chk = row.querySelector('.lbl-chk');
                            if (chk) {
                                chk.checked = checked;
                            }
                        }
                    });
                    updateSelectionUi();
                });
            }

            if (selectAllVisibleBtn) {
                selectAllVisibleBtn.addEventListener('click', function () {
                    rows.forEach((row) => {
                        if (!row.classList.contains('hidden')) {
                            const chk = row.querySelector('.lbl-chk');
                            if (chk) chk.checked = true;
                        }
                    });
                    updateSelectionUi();
                });
            }

            if (selectGudangBtn) {
                selectGudangBtn.addEventListener('click', function () {
                    rows.forEach((row) => {
                        if (!row.classList.contains('hidden') && row.dataset.deployment === 'GUDANG') {
                            const chk = row.querySelector('.lbl-chk');
                            if (chk) chk.checked = true;
                        }
                    });
                    updateSelectionUi();
                });
            }

            if (clearSelectionBtn) {
                clearSelectionBtn.addEventListener('click', function () {
                    rows.forEach((row) => {
                        const chk = row.querySelector('.lbl-chk');
                        if (chk) {
                            chk.checked = false;
                        }
                    });
                    updateSelectionUi();
                });
            }

            rows.forEach((row) => {
                const chk = row.querySelector('.lbl-chk');
                if (chk) {
                    chk.addEventListener('change', updateSelectionUi);
                }
            });

            updateSelectionUi();
        })();
    </script>
</x-room-layout>
