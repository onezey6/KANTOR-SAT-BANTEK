<x-room-layout :room="$room" title="Inventaris Barang &amp; Senjata — Logistik" header="Inventaris Barang &amp; Senjata Logistik" subheader="Pengelolaan inventaris senjata api berseri beserta pemegang, kegiatan/lokasi penugasan, dan stok barang logistik">
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Total Inventaris</div>
            <div class="mt-1 text-2xl font-bold font-mono text-slate-100">{{ $summary['total'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Tersedia / Di Gudang</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-400">{{ $summary['available'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Di Pemegang / Kegiatan</div>
            <div class="mt-1 text-2xl font-bold font-mono text-cyan-400">{{ $summary['loaned'] }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Rusak / Hilang / Perhatian</div>
            <div class="mt-1 text-2xl font-bold font-mono text-rose-400">{{ $summary['attention'] }}</div>
        </div>
    </section>

    @if ($lowStockItems->isNotEmpty())
        <section class="p-4 rounded-xl bg-amber-950/30 border border-amber-400/40 space-y-2">
            <div class="text-sm font-semibold text-amber-300">Peringatan Stok Menipis ({{ $lowStockItems->count() }} item non-serial)</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($lowStockItems as $low)
                    <a href="{{ route('rooms.logistik.items.show', $low->id) }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-amber-400/30 text-xs text-amber-200 hover:border-amber-300">
                        <span class="font-mono text-amber-400">{{ $low->code }}</span> &bull; {{ $low->name }} (Sisa: {{ $low->quantity }} / Min: {{ $low->min_quantity }})
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="p-4 border-b border-slate-800 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <div id="inventory-summary">
                        Menampilkan <span class="font-mono font-semibold text-slate-100">{{ $items->total() }}</span> item inventaris
                        @if ($selectedWeaponType !== '')
                            &bull; Senjata: <span class="text-cyan-400 font-semibold">{{ $selectedWeaponType }}</span>
                        @endif
                        @if ($selectedDeploymentStatus !== '')
                            &bull; Keterangan/Kegiatan: <span class="text-amber-300 font-semibold">{{ $selectedDeploymentStatus }}</span>
                        @endif
                        @if ($selectedAttention)
                            &bull; <span class="text-rose-400 font-semibold">Khusus Perlu Perhatian</span>
                        @endif
                    </div>
                    <span id="inventory-loading" class="hidden px-2 py-0.5 rounded bg-cyan-400/10 border border-cyan-400/30 text-[11px] text-cyan-300">
                        Mencari...
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a id="inventory-export-csv" href="{{ route('rooms.logistik.items.export-csv', request()->query()) }}" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-emerald-400 text-xs text-emerald-300">
                        Export Excel / CSV
                    </a>
                    <a id="inventory-print-recap" href="{{ route('rooms.logistik.items.print', request()->query()) }}" target="_blank" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-amber-400 text-xs text-amber-300">
                        Cetak Rekap A4
                    </a>
                    <a href="{{ route('rooms.logistik.personnel-weapons.index') }}" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs text-cyan-300">
                        Rekap per Personel
                    </a>
                    @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang))
                        <a href="{{ route('rooms.logistik.labels.index') }}" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs text-slate-200">
                            Cetak Label Barcode
                        </a>
                        <a href="{{ route('rooms.logistik.items.create') }}" class="px-3.5 py-2 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-xs">
                            + Tambah Barang / Senjata
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" data-quick-filter="all" class="quick-filter-chip px-2.5 py-1 rounded-full border border-slate-700 bg-slate-950 text-slate-300 hover:border-cyan-400 cursor-pointer">
                    Semua ({{ $summary['total'] }})
                </button>
                <button type="button" data-quick-filter="gudang" class="quick-filter-chip px-2.5 py-1 rounded-full border border-emerald-400/30 bg-emerald-400/10 text-emerald-300 hover:border-emerald-300 cursor-pointer">
                    Di Gudang ({{ $summary['available'] }})
                </button>
                <button type="button" data-quick-filter="pemegang" class="quick-filter-chip px-2.5 py-1 rounded-full border border-cyan-400/30 bg-cyan-400/10 text-cyan-300 hover:border-cyan-300 cursor-pointer">
                    Di Pemegang / Ops ({{ $summary['loaned'] }})
                </button>
                <button type="button" data-quick-filter="attention" class="quick-filter-chip px-2.5 py-1 rounded-full border border-rose-400/30 bg-rose-400/10 text-rose-300 hover:border-rose-300 cursor-pointer">
                    Bermasalah / Rusak / Hilang ({{ $summary['attention'] }})
                </button>
            </div>

            <form id="inventory-filter-form" method="GET" action="{{ route('rooms.logistik.items.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2">
                <input type="hidden" name="attention" value="{{ $selectedAttention ? '1' : '' }}">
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

                <div class="lg:col-span-1 flex items-center gap-2">
                    <button type="button" id="inventory-reset-btn" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-slate-500 text-xs text-slate-300 cursor-pointer {{ ($search !== '' || $selectedCategory > 0 || $selectedStatus !== '' || $selectedWeaponType !== '' || $selectedWeaponGroup !== '' || $selectedDeploymentStatus !== '') ? '' : 'hidden' }}">
                        Reset
                    </button>
                    <noscript>
                        <button type="submit" class="w-full px-3 py-2 rounded-lg bg-cyan-400/15 border border-cyan-400/40 text-xs font-semibold text-cyan-300">
                            Filter
                        </button>
                    </noscript>
                </div>
            </form>
        </div>

        <div id="inventory-results">

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-medium">No. Senpi / Kode</th>
                        <th class="px-4 py-3 font-medium">Jenis Senjata &amp; Kategori</th>
                        <th class="px-4 py-3 font-medium">Pemegang (Nama / Pangkat / NRP)</th>
                        <th class="px-4 py-3 font-medium">Kegiatan / Keterangan</th>
                        <th class="px-4 py-3 font-medium">Kondisi &amp; Status</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-800/30">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-mono text-xs font-bold text-cyan-400">{{ $item->serial_number ?: $item->code }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $item->code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('rooms.logistik.items.show', $item->id) }}" class="font-medium text-slate-100 hover:text-cyan-400">{{ $item->name }}</a>
                                <div class="text-xs text-slate-400">
                                    {{ $item->category?->name }}
                                    @if ($item->weapon_group) &bull; {{ $item->weapon_group }} @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($item->holder_name)
                                    <div class="font-medium text-slate-100">{{ $item->holder_name }}</div>
                                    <div class="text-slate-400 font-mono">
                                        {{ $item->holder_rank ?: '-' }}
                                        @if ($item->holder_nrp) &bull; NRP {{ $item->holder_nrp }} @endif
                                        @if ($item->holder_unit) &bull; Den {{ $item->holder_unit }} @endif
                                    </div>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                @if ($item->deployment_status)
                                    @php
                                        $ketClass = match (true) {
                                            $item->deployment_status === 'GUDANG' => 'bg-emerald-400/10 border-emerald-400/30 text-emerald-300',
                                            $item->deployment_status === 'ORGANIK' || $item->deployment_status === 'DI ANGGOTA' => 'bg-cyan-400/10 border-cyan-400/30 text-cyan-300',
                                            str_contains($item->deployment_status, 'RUSAK') || str_contains($item->deployment_status, 'KEMBUNG') || $item->deployment_status === 'HILANG' => 'bg-rose-400/10 border-rose-400/30 text-rose-300',
                                            default => 'bg-amber-400/10 border-amber-400/30 text-amber-300',
                                        };
                                    @endphp
                                    <span class="inline-block px-2 py-0.5 rounded border {{ $ketClass }} font-medium">
                                        {{ $item->deployment_status }}
                                    </span>
                                @else
                                    <span class="text-slate-400">{{ $item->location?->name ?? '-' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap space-x-1">
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-[11px] text-{{ $item->condition->badgeTone() }}-400">
                                    {{ $item->condition->label() }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full border border-{{ $item->status->badgeTone() }}-400/30 bg-{{ $item->status->badgeTone() }}-400/10 text-{{ $item->status->badgeTone() }}-400 text-[11px] font-medium">
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('rooms.logistik.items.show', $item->id) }}" class="text-xs text-cyan-400 hover:underline">Detail</a>
                                    @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang))
                                        <a href="{{ route('rooms.logistik.items.edit', $item->id) }}" class="text-xs text-amber-400 hover:underline">Ubah</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada data barang atau senjata yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="p-4 border-t border-slate-800">{{ $items->links() }}</div>
        @endif
        </div>
    </section>

    <script>
        (function () {
            const form = document.getElementById('inventory-filter-form');
            const resultsEl = document.getElementById('inventory-results');
            const summaryEl = document.getElementById('inventory-summary');
            const loadingEl = document.getElementById('inventory-loading');
            const resetBtn = document.getElementById('inventory-reset-btn');

            if (!form || !resultsEl || !summaryEl) {
                return;
            }

            const searchInput = form.querySelector('input[name="q"]');
            const attentionInput = form.querySelector('input[name="attention"]');
            const statusSelect = form.querySelector('select[name="status"]');
            const depSelect = form.querySelector('select[name="deployment_status"]');
            const exportCsvBtn = document.getElementById('inventory-export-csv');
            const printRecapBtn = document.getElementById('inventory-print-recap');
            const quickChips = document.querySelectorAll('.quick-filter-chip');
            const selects = form.querySelectorAll('select');
            let debounceTimer = null;
            let activeController = null;

            function syncResetButton() {
                if (!resetBtn) {
                    return;
                }
                const hasFilter = (searchInput && searchInput.value.trim() !== '')
                    || (attentionInput && attentionInput.value === '1')
                    || Array.from(selects).some((sel) => sel.value !== '');
                resetBtn.classList.toggle('hidden', !hasFilter);
            }

            function syncExportLinks(filterUrl) {
                const parsed = new URL(filterUrl, window.location.origin);
                const query = parsed.search;
                if (exportCsvBtn) {
                    exportCsvBtn.href = "{{ route('rooms.logistik.items.export-csv') }}" + query;
                }
                if (printRecapBtn) {
                    printRecapBtn.href = "{{ route('rooms.logistik.items.print') }}" + query;
                }
            }

            function buildFilterUrl() {
                const url = new URL(form.action, window.location.origin);
                const formData = new FormData(form);
                for (const [key, value] of formData.entries()) {
                    const str = String(value).trim();
                    if (str !== '') {
                        url.searchParams.set(key, str);
                    }
                }
                return url.toString();
            }

            async function loadResults(targetUrl) {
                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                if (loadingEl) {
                    loadingEl.classList.remove('hidden');
                }
                resultsEl.style.opacity = '0.6';

                try {
                    const response = await fetch(targetUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeController.signal,
                    });

                    if (!response.ok) {
                        window.location.assign(targetUrl);
                        return;
                    }

                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextResults = doc.getElementById('inventory-results');
                    const nextSummary = doc.getElementById('inventory-summary');

                    if (!nextResults || !nextSummary) {
                        window.location.assign(targetUrl);
                        return;
                    }

                    resultsEl.innerHTML = nextResults.innerHTML;
                    summaryEl.innerHTML = nextSummary.innerHTML;
                    window.history.replaceState({}, '', targetUrl);
                    syncExportLinks(targetUrl);
                    syncResetButton();
                } catch (err) {
                    if (err && err.name !== 'AbortError') {
                        window.location.assign(targetUrl);
                    }
                } finally {
                    if (loadingEl) {
                        loadingEl.classList.add('hidden');
                    }
                    resultsEl.style.opacity = '1';
                }
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                loadResults(buildFilterUrl());
            });

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    syncResetButton();
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(function () {
                        loadResults(buildFilterUrl());
                    }, 220);
                });
            }

            selects.forEach(function (select) {
                select.addEventListener('change', function () {
                    if (attentionInput) {
                        attentionInput.value = '';
                    }
                    syncResetButton();
                    loadResults(buildFilterUrl());
                });
            });

            quickChips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const mode = chip.getAttribute('data-quick-filter');
                    if (attentionInput) attentionInput.value = '';
                    if (statusSelect) statusSelect.value = '';
                    if (depSelect) depSelect.value = '';

                    if (mode === 'gudang' && statusSelect) {
                        statusSelect.value = 'tersedia';
                    } else if (mode === 'pemegang' && statusSelect) {
                        statusSelect.value = 'dipinjam';
                    } else if (mode === 'attention' && attentionInput) {
                        attentionInput.value = '1';
                    }
                    syncResetButton();
                    loadResults(buildFilterUrl());
                });
            });

            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    if (searchInput) {
                        searchInput.value = '';
                    }
                    if (attentionInput) {
                        attentionInput.value = '';
                    }
                    selects.forEach(function (select) {
                        select.value = '';
                    });
                    syncResetButton();
                    syncExportLinks(form.action);
                    loadResults(form.action);
                });
            }

            resultsEl.addEventListener('click', function (event) {
                const link = event.target.closest('nav a[href]');
                if (!link) {
                    return;
                }
                event.preventDefault();
                loadResults(link.href);
            });
        })();
    </script>
</x-room-layout>
