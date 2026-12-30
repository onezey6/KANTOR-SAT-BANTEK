<x-room-layout :room="$room" :title="'Dashboard ' . $room->name" :header="'Dashboard ' . $room->name" :subheader="$room->description">
    @if (! empty($weaponDashboard))
        {{-- Slim Room Telemetry Strip (Menggantikan kartu atas duplikat khusus Logistik) --}}
        <section class="px-4 py-2.5 rounded-xl bg-slate-900/90 border border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('rooms.documents.index', $room->slug) }}" class="text-slate-400 hover:text-cyan-400">
                    Arsip Digital: <strong class="font-mono text-cyan-400">{{ $stats['documents_count'] }}</strong>
                </a>
                <a href="{{ route('rooms.activities.index', $room->slug) }}" class="text-slate-400 hover:text-amber-300">
                    Giat Berjalan: <strong class="font-mono text-amber-400">{{ $stats['ongoing_activities'] }}</strong>
                </a>
                <span class="text-slate-400">
                    Terjadwal: <strong class="font-mono text-slate-200">{{ $stats['planned_activities'] }}</strong>
                </span>
                <span class="text-slate-400">
                    Personel Aktif: <strong class="font-mono text-emerald-400">{{ $stats['personnel_count'] }}</strong>
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket))
                    <a href="{{ route('rooms.logistik.opname.index') }}" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-emerald-400/40 hover:border-emerald-400 text-emerald-300 font-semibold">
                        Stock Opname Cepat
                    </a>
                @endif
                <a href="{{ route('rooms.logistik.apel.pdf') }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-yellow-400/40 hover:border-yellow-400 text-yellow-300 font-semibold">
                    Cetak Apel PDF
                </a>
                <a href="{{ route('rooms.logistik.personnel-weapons.index') }}" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-cyan-300">
                    Rekap Pemegang ({{ $weaponDashboard['held_personnel_count'] }})
                </a>
                <a href="{{ route('rooms.logistik.items.index') }}" class="px-3 py-1 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold">
                    Buka Inventaris Senpi &rarr;
                </a>
            </div>
        </section>

        @if (! empty($logistikAlerts) && ($logistikAlerts['expired_permits']->isNotEmpty() || $logistikAlerts['expiring_permits']->isNotEmpty() || $logistikAlerts['cleaning_due_count'] > 0))
            <section class="p-3.5 rounded-xl bg-amber-950/25 border border-amber-400/35 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-bold text-amber-300">PERINGATAN KEPATUHAN LOGISTIK:</span>
                    @if ($logistikAlerts['expired_permits']->isNotEmpty())
                        <a href="{{ route('rooms.logistik.permits.index') }}" class="px-2.5 py-1 rounded-lg bg-rose-500/20 border border-rose-400/40 text-rose-300 font-semibold hover:bg-rose-500/30">
                            {{ $logistikAlerts['expired_permits']->count() }} SIMSA Kedaluwarsa
                        </a>
                    @endif
                    @if ($logistikAlerts['expiring_permits']->isNotEmpty())
                        <a href="{{ route('rooms.logistik.permits.index') }}" class="px-2.5 py-1 rounded-lg bg-amber-400/20 border border-amber-400/40 text-amber-300 font-semibold hover:bg-amber-400/30">
                            {{ $logistikAlerts['expiring_permits']->count() }} SIMSA Hampir Habis (&le;30 Hari)
                        </a>
                    @endif
                    @if ($logistikAlerts['cleaning_due_count'] > 0)
                        <a href="{{ route('rooms.logistik.cleanings.index') }}" class="px-2.5 py-1 rounded-lg bg-cyan-400/15 border border-cyan-400/40 text-cyan-300 font-semibold hover:bg-cyan-400/25">
                            {{ $logistikAlerts['cleaning_due_count'] }} Senpi Perlu Harwat (&gt;30 Hari)
                        </a>
                    @endif
                </div>
                <span class="text-[11px] text-slate-400">Klik badge untuk tindak lanjut</span>
            </section>
        @endif

        {{-- OPSI 10: LIVE GATE & SCAN FEED FIRST --}}
        @if (! empty($scannerMonitor))
            {{-- Banner Peringatan Senjata Belum Dikembalikan Setelah Lepas Piket 12 Jam (0-15 mnt / 15-30 mnt / >30 mnt) --}}
            <section id="piket-overdue-banner" class="{{ $scannerMonitor['overdue_count'] > 0 ? '' : 'hidden ' }}p-4 rounded-xl bg-rose-950/35 border border-rose-500/50 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                        <h2 id="piket-overdue-title" class="text-sm font-bold text-rose-200">
                            PERINGATAN LEPAS PIKET 12 JAM ({{ $scannerMonitor['overdue_count'] }} Senpi Belum Dikembalikan)
                        </h2>
                    </div>
                    <span class="text-[11px] font-mono text-rose-300">Peringatan bertahap: 15 mnt pertama &bull; 15–30 mnt &bull; &gt;30 mnt</span>
                </div>
                <div id="piket-overdue-list" class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs">
                    @foreach ($scannerMonitor['overdue_alerts'] as $ov)
                        @php
                            $ovAlert = $ov->getAttribute('shift_alert');
                            $ovBadge = match ($ovAlert['level']) {
                                'warn_15' => 'bg-amber-400/20 border-amber-400/50 text-amber-300',
                                'warn_30' => 'bg-orange-500/20 border-orange-400/50 text-orange-300',
                                default => 'bg-rose-500/25 border-rose-400/60 text-rose-200',
                            };
                        @endphp
                        <div class="p-3 rounded-lg bg-slate-950/85 border border-rose-500/35 flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded border font-mono text-[10px] font-bold {{ $ovBadge }}">{{ $ovAlert['badge'] }}</span>
                                    <span class="font-mono font-bold text-cyan-400">{{ $ov->item?->serial_number ?: $ov->item?->barcode }}</span>
                                    <span class="text-slate-100 font-medium">{{ $ov->item?->name }}</span>
                                </div>
                                <div class="text-[11px] text-rose-200/90 mt-1">
                                    Pemegang: <strong>{{ $ov->partner_name && $ov->partner_name !== '-' ? $ov->partner_name : ($ov->item?->holder_name ?? '-') }}</strong>
                                    &bull; {{ $ovAlert['detail'] }}
                                </div>
                            </div>
                            @if ($ov->item && auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket))
                                <a href="{{ route('rooms.logistik.scan.index', ['mode' => 'in', 'barcode' => $ov->item->serial_number ?: $ov->item->barcode]) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold whitespace-nowrap">
                                    Scan Kembali
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-5 p-5 rounded-xl bg-slate-900 border border-emerald-400/35 flex flex-col justify-between gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="text-xs font-mono font-bold text-emerald-300 tracking-wide">LIVE GATE SCANNER</span>
                            <button type="button" id="piket-alarm-toggle" onclick="togglePiketAlarm()" class="px-2 py-0.5 rounded border border-slate-700 bg-slate-950 text-[10px] font-mono text-slate-300 hover:border-amber-400 cursor-pointer">
                                🔔 Alarm: OFF
                            </button>
                        </div>
                        <div class="text-right">
                            <div id="piket-wib-clock" class="text-xs font-mono font-bold text-emerald-300">{{ now('Asia/Jakarta')->format('H:i:s') }} WIB</div>
                            <div id="piket-shift-label" class="text-[11px] font-mono text-yellow-300">{{ $scannerMonitor['current_shift']['label'] }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-400/30">
                            <div class="text-xs text-amber-200">Sedang Keluar / Piket</div>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span id="piket-active-count" class="text-3xl font-bold font-mono text-amber-400">{{ $scannerMonitor['active_out_count'] }}</span>
                                <span class="text-[11px] text-amber-300/80">tanpa batas jumlah</span>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-400/30">
                            <div class="text-xs text-emerald-200">Scan Masuk Hari Ini</div>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span id="piket-today-in-count" class="text-3xl font-bold font-mono text-emerald-400">{{ $scannerMonitor['today_in'] }}</span>
                                <span class="text-[11px] text-emerald-300/80">reset piket baru</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket))
                            <a href="{{ route('rooms.logistik.scan.index', ['mode' => 'in']) }}" class="flex-1 py-2 px-3 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold text-center">
                                + Scan Masuk (Kembali)
                            </a>
                            <a href="{{ route('rooms.logistik.scan.index', ['mode' => 'out']) }}" class="flex-1 py-2 px-3 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-center">
                                &rarr; Scan Keluar (Piket)
                            </a>
                        @endif
                        @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket, \App\Enums\Logistik\LogistikRole::Pimpinan))
                            <a href="{{ route('rooms.logistik.reports.index') }}" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-slate-200">
                                Laporan
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-7 p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-2.5">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <button type="button" id="scan-tab-active" onclick="switchScanTab('active')" class="px-3 py-1.5 rounded-lg bg-amber-400/20 border border-amber-400/50 text-amber-300 font-semibold cursor-pointer">
                                Sedang Keluar / Piket ({{ $scannerMonitor['active_out_count'] }})
                            </button>
                            <button type="button" id="scan-tab-history" onclick="switchScanTab('history')" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 hover:border-cyan-400 cursor-pointer">
                                Riwayat Keluar–Masuk ({{ $scannerMonitor['total_scans'] }})
                            </button>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-cyan-400/10 border border-cyan-400/30 text-[11px] font-mono text-cyan-300">SHIFT 12 JAM (08:00 / 20:00)</span>
                    </div>

                    {{-- Tab 1: Senjata yang Sedang Keluar / Piket (otomatis kosong bila sudah scan masuk) --}}
                    <div id="scan-panel-active" class="space-y-2 max-h-48 overflow-y-auto pr-1">
                        @forelse ($scannerMonitor['active_out_items'] as $activeOut)
                            @php
                                $alert = $activeOut->getAttribute('shift_alert');
                                $alertBadgeClass = match ($alert['level']) {
                                    'warn_15' => 'bg-amber-400/20 border-amber-400/50 text-amber-300',
                                    'warn_30' => 'bg-orange-500/20 border-orange-400/50 text-orange-300',
                                    'critical' => 'bg-rose-500/25 border-rose-400/60 text-rose-200',
                                    default => 'bg-cyan-400/15 border-cyan-400/35 text-cyan-300',
                                };
                            @endphp
                            <div class="p-2.5 rounded-lg bg-amber-950/20 border border-amber-400/30 flex flex-wrap items-center justify-between gap-2 text-xs piket-shift-item" data-due-iso="{{ $alert['due_iso'] }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="piket-badge px-2 py-0.5 rounded border font-mono font-bold shrink-0 text-[11px] {{ $alertBadgeClass }}">{{ $alert['badge'] }}</span>
                                    <div class="min-w-0">
                                        @if ($activeOut->item)
                                            <a href="{{ route('rooms.logistik.items.show', $activeOut->item->id) }}" class="font-mono font-bold text-cyan-400 hover:underline">{{ $activeOut->item->serial_number ?: $activeOut->item->barcode }}</a>
                                            <span class="text-slate-100 font-medium">&bull; {{ $activeOut->item->name }}</span>
                                        @endif
                                        <div class="text-[11px] text-amber-200/90 truncate">
                                            Pemegang: <strong>{{ $activeOut->partner_name && $activeOut->partner_name !== '-' ? $activeOut->partner_name : ($activeOut->item?->holder_name ?? '-') }}</strong>
                                            &bull; <span class="piket-detail">{{ $alert['detail'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-mono text-[11px] text-slate-400">{{ $activeOut->scanned_at?->copy()->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB</span>
                                    @if ($activeOut->item && auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket))
                                        <a href="{{ route('rooms.logistik.scan.index', ['mode' => 'in', 'barcode' => $activeOut->item->serial_number ?: $activeOut->item->barcode]) }}" class="px-2 py-1 rounded bg-emerald-400/20 border border-emerald-400/40 text-emerald-300 font-semibold hover:bg-emerald-400/30">
                                            Scan Kembali
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-6 rounded-lg bg-slate-950/60 border border-dashed border-emerald-500/30 text-center text-xs text-emerald-300/90">
                                Tidak ada senjata yang sedang keluar dari scan piket (semua sudah kembali ke gudang &amp; siap untuk shift piket berikutnya).
                            </div>
                        @endforelse
                    </div>

                    {{-- Tab 2: Riwayat Lengkap Keluar & Masuk --}}
                    <div id="scan-panel-history" class="hidden space-y-2 max-h-48 overflow-y-auto pr-1">
                        @forelse ($scannerMonitor['recent_scans'] as $scan)
                            <div class="p-2.5 rounded-lg bg-slate-950/80 border border-slate-800/90 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if ($scan->movement_type === 'in')
                                        <span class="px-2 py-0.5 rounded bg-emerald-400/15 border border-emerald-400/30 text-emerald-300 font-mono font-bold shrink-0">MASUK</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 text-amber-300 font-mono font-bold shrink-0">KELUAR</span>
                                    @endif
                                    <div class="min-w-0">
                                        @if ($scan->item)
                                            <a href="{{ route('rooms.logistik.items.show', $scan->item->id) }}" class="font-mono font-bold text-cyan-400 hover:underline">{{ $scan->item->serial_number ?: $scan->item->barcode }}</a>
                                            <span class="text-slate-100 font-medium">&bull; {{ $scan->item->name }}</span>
                                        @endif
                                        <div class="text-[11px] text-slate-400 truncate">
                                            {{ $scan->partner_name && $scan->partner_name !== '-' ? $scan->partner_name . ' → ' : '' }}{{ $scan->source_destination ?: '-' }}
                                            @if ($scan->user) &bull; oleh {{ $scan->user->name }} @endif
                                        </div>
                                    </div>
                                </div>
                                <span class="font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $scan->scanned_at?->copy()->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB</span>
                            </div>
                        @empty
                            <div class="p-6 rounded-lg bg-slate-950/60 border border-dashed border-slate-800 text-center text-xs text-slate-400">
                                Belum ada riwayat scan keluar/masuk senjata tercatat.
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>
            <script>
                function switchScanTab(tab) {
                    const activePanel = document.getElementById('scan-panel-active');
                    const historyPanel = document.getElementById('scan-panel-history');
                    const activeBtn = document.getElementById('scan-tab-active');
                    const historyBtn = document.getElementById('scan-tab-history');
                    if (!activePanel || !historyPanel) return;

                    const showActive = tab === 'active';
                    activePanel.classList.toggle('hidden', !showActive);
                    historyPanel.classList.toggle('hidden', showActive);

                    if (activeBtn && historyBtn) {
                        activeBtn.className = showActive
                            ? 'px-3 py-1.5 rounded-lg bg-amber-400/20 border border-amber-400/50 text-amber-300 font-semibold cursor-pointer'
                            : 'px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 hover:border-cyan-400 cursor-pointer';
                        historyBtn.className = !showActive
                            ? 'px-3 py-1.5 rounded-lg bg-cyan-400/20 border border-cyan-400/50 text-cyan-300 font-semibold cursor-pointer'
                            : 'px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 hover:border-cyan-400 cursor-pointer';
                    }
                }

                (function syncIndonesiaPiketClock() {
                    const serverStartMs = Date.parse(@json(now('Asia/Jakarta')->toIso8601String()));
                    const clientStartMs = Date.now();
                    const clockEl = document.getElementById('piket-wib-clock');
                    const shiftLabelEl = document.getElementById('piket-shift-label');
                    const wibFormatter = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    });
                    const wibHourFormatter = new Intl.DateTimeFormat('en-GB', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        hour12: false,
                    });
                    const dueFormatter = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                    });

                    function tick() {
                        const nowMs = serverStartMs + (Date.now() - clientStartMs);
                        const nowDate = new Date(nowMs);

                        if (clockEl) {
                            clockEl.textContent = wibFormatter.format(nowDate).replace(/\./g, ':') + ' WIB';
                        }

                        if (shiftLabelEl) {
                            const hourWib = parseInt(wibHourFormatter.format(nowDate), 10);
                            shiftLabelEl.textContent = (hourWib >= 8 && hourWib < 20)
                                ? 'Piket Pagi (08:00–20:00)'
                                : 'Piket Malam (20:00–08:00)';
                        }

                        document.querySelectorAll('.piket-shift-item[data-due-iso]').forEach((item) => {
                            const dueIso = item.getAttribute('data-due-iso');
                            if (!dueIso) return;
                            const dueMs = Date.parse(dueIso);
                            if (Number.isNaN(dueMs)) return;

                            const badgeEl = item.querySelector('.piket-badge');
                            const detailEl = item.querySelector('.piket-detail');
                            if (!badgeEl || !detailEl) return;

                            const dueStr = dueFormatter.format(new Date(dueMs)).replace(/\./g, ':');
                            const diffMs = nowMs - dueMs;

                            if (diffMs <= 0) {
                                const minsLeft = Math.max(0, Math.floor((dueMs - nowMs) / 60000));
                                const hrs = Math.floor(minsLeft / 60);
                                const rem = minsLeft % 60;
                                const leftText = hrs > 0 ? `${hrs}j ${rem}m lagi` : `${rem}m lagi`;
                                badgeEl.textContent = 'SEDANG PIKET';
                                badgeEl.className = 'piket-badge px-2 py-0.5 rounded border font-mono font-bold shrink-0 text-[11px] bg-cyan-400/15 border-cyan-400/35 text-cyan-300';
                                detailEl.textContent = `Lepas ${dueStr} WIB (${leftText})`;
                            } else {
                                const minsLate = Math.max(1, Math.ceil(diffMs / 60000));
                                if (minsLate <= 15) {
                                    badgeEl.textContent = 'PERINGATAN 15 MNT';
                                    badgeEl.className = 'piket-badge px-2 py-0.5 rounded border font-mono font-bold shrink-0 text-[11px] bg-amber-400/20 border-amber-400/50 text-amber-300';
                                    detailEl.textContent = `Lewat ${minsLate} mnt (15 mnt pertama lepas piket ${dueStr} WIB)`;
                                } else if (minsLate <= 30) {
                                    badgeEl.textContent = 'PERINGATAN 15–30 MNT';
                                    badgeEl.className = 'piket-badge px-2 py-0.5 rounded border font-mono font-bold shrink-0 text-[11px] bg-orange-500/20 border-orange-400/50 text-orange-300';
                                    detailEl.textContent = `Lewat ${minsLate} mnt (batas 30 mnt lepas piket ${dueStr} WIB)`;
                                } else {
                                    badgeEl.textContent = 'TERLAMBAT > 30 MNT';
                                    badgeEl.className = 'piket-badge px-2 py-0.5 rounded border font-mono font-bold shrink-0 text-[11px] bg-rose-500/25 border-rose-400/60 text-rose-200';
                                    detailEl.textContent = `Terlambat ${minsLate} mnt setelah lepas piket ${dueStr} WIB!`;
                                }
                            }
                        });
                    }

                    tick();
                    setInterval(tick, 1000);

                    const monitorUrl = @json(route('rooms.logistik.scan.monitor'));
                    const canScanAction = @json(auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang, \App\Enums\Logistik\LogistikRole::PetugasPiket));

                    function escHtml(str) {
                        return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#39;',
                        }[ch]));
                    }

                    function alertBadgeClass(level) {
                        if (level === 'warn_15') return 'bg-amber-400/20 border-amber-400/50 text-amber-300';
                        if (level === 'warn_30') return 'bg-orange-500/20 border-orange-400/50 text-orange-300';
                        if (level === 'critical') return 'bg-rose-500/25 border-rose-400/60 text-rose-200';
                        return 'bg-cyan-400/15 border-cyan-400/35 text-cyan-300';
                    }

                    async function refreshDashboardMonitor() {
                        try {
                            const res = await fetch(monitorUrl, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (!res.ok) return;
                            const data = await res.json();

                            const activeCountEl = document.getElementById('piket-active-count');
                            const todayInEl = document.getElementById('piket-today-in-count');
                            const tabActiveEl = document.getElementById('scan-tab-active');
                            const tabHistoryEl = document.getElementById('scan-tab-history');

                            if (activeCountEl) activeCountEl.textContent = data.active_out_count ?? 0;
                            if (todayInEl) todayInEl.textContent = data.today_in ?? 0;
                            if (tabActiveEl) tabActiveEl.textContent = `Sedang Keluar / Piket (${data.active_out_count ?? 0})`;
                            if (tabHistoryEl) tabHistoryEl.textContent = `Riwayat Keluar–Masuk (${data.total_scans ?? 0})`;

                            const bannerEl = document.getElementById('piket-overdue-banner');
                            const bannerTitleEl = document.getElementById('piket-overdue-title');
                            const bannerListEl = document.getElementById('piket-overdue-list');
                            if (bannerEl && bannerTitleEl && bannerListEl) {
                                const overdue = Array.isArray(data.overdue_alerts) ? data.overdue_alerts : [];
                                if (overdue.length > 0) {
                                    bannerEl.classList.remove('hidden');
                                    bannerTitleEl.textContent = `PERINGATAN LEPAS PIKET 12 JAM (${overdue.length} Senpi Belum Dikembalikan)`;
                                    bannerListEl.innerHTML = overdue.map((ov) => {
                                        const al = ov.shift_alert || {};
                                        const btn = (canScanAction && ov.scan_in_url)
                                            ? `<a href="${escHtml(ov.scan_in_url)}" class="px-2.5 py-1.5 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold whitespace-nowrap">Scan Kembali</a>`
                                            : '';
                                        return `<div class="p-3 rounded-lg bg-slate-950/85 border border-rose-500/35 flex flex-wrap items-center justify-between gap-2">` +
                                            `<div class="min-w-0">` +
                                            `<div class="flex items-center gap-2 flex-wrap"><span class="px-2 py-0.5 rounded border font-mono text-[10px] font-bold ${alertBadgeClass(al.level)}">${escHtml(al.badge)}</span><span class="font-mono font-bold text-cyan-400">${escHtml(ov.item_code)}</span><span class="text-slate-100 font-medium">${escHtml(ov.item_name)}</span></div>` +
                                            `<div class="text-[11px] text-rose-200/90 mt-1">Pemegang: <strong>${escHtml(ov.holder)}</strong> &bull; ${escHtml(al.detail)}</div>` +
                                            `</div>${btn}</div>`;
                                    }).join('');
                                } else {
                                    bannerEl.classList.add('hidden');
                                    bannerListEl.innerHTML = '';
                                }
                            }

                            const activePanel = document.getElementById('scan-panel-active');
                            if (activePanel && Array.isArray(data.active_out_items)) {
                                if (data.active_out_items.length === 0) {
                                    activePanel.innerHTML = '<div class="p-6 rounded-lg bg-slate-950/60 border border-dashed border-emerald-500/30 text-center text-xs text-emerald-300/90">Tidak ada senjata yang sedang keluar dari scan piket (semua sudah kembali ke gudang &amp; siap untuk shift piket berikutnya).</div>';
                                } else {
                                    activePanel.innerHTML = data.active_out_items.map((item) => {
                                        const al = item.shift_alert || {};
                                        const itemLink = item.item_url
                                            ? `<a href="${escHtml(item.item_url)}" class="font-mono font-bold text-cyan-400 hover:underline">${escHtml(item.item_code)}</a> <span class="text-slate-100 font-medium">&bull; ${escHtml(item.item_name)}</span>`
                                            : '';
                                        const btn = (canScanAction && item.scan_in_url)
                                            ? `<a href="${escHtml(item.scan_in_url)}" class="px-2 py-1 rounded bg-emerald-400/20 border border-emerald-400/40 text-emerald-300 font-semibold hover:bg-emerald-400/30">Scan Kembali</a>`
                                            : '';
                                        return `<div class="p-2.5 rounded-lg bg-amber-950/20 border border-amber-400/30 flex flex-wrap items-center justify-between gap-2 text-xs piket-shift-item" data-due-iso="${escHtml(al.due_iso || '')}">` +
                                            `<div class="flex items-center gap-2.5 min-w-0"><span class="piket-badge px-2 py-0.5 rounded border font-mono font-bold shrink-0 text-[11px] ${alertBadgeClass(al.level)}">${escHtml(al.badge)}</span>` +
                                            `<div class="min-w-0">${itemLink}<div class="text-[11px] text-amber-200/90 truncate">Pemegang: <strong>${escHtml(item.holder)}</strong> &bull; <span class="piket-detail">${escHtml(al.detail)}</span></div></div></div>` +
                                            `<div class="flex items-center gap-2 shrink-0"><span class="font-mono text-[11px] text-slate-400">${escHtml(item.scanned_at_short)}</span>${btn}</div>` +
                                            `</div>`;
                                    }).join('');
                                }
                            }

                            const historyPanel = document.getElementById('scan-panel-history');
                            if (historyPanel && Array.isArray(data.recent_scans)) {
                                if (data.recent_scans.length === 0) {
                                    historyPanel.innerHTML = '<div class="p-6 rounded-lg bg-slate-950/60 border border-dashed border-slate-800 text-center text-xs text-slate-400">Belum ada riwayat scan keluar/masuk senjata tercatat.</div>';
                                } else {
                                    historyPanel.innerHTML = data.recent_scans.map((scan) => {
                                        const isIn = scan.movement_type === 'in';
                                        const badge = isIn
                                            ? '<span class="px-2 py-0.5 rounded bg-emerald-400/15 border border-emerald-400/30 text-emerald-300 font-mono font-bold shrink-0">MASUK</span>'
                                            : '<span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 text-amber-300 font-mono font-bold shrink-0">KELUAR</span>';
                                        const itemLink = scan.item_url
                                            ? `<a href="${escHtml(scan.item_url)}" class="font-mono font-bold text-cyan-400 hover:underline">${escHtml(scan.item_code)}</a> <span class="text-slate-100 font-medium">&bull; ${escHtml(scan.item_name)}</span>`
                                            : '';
                                        const partnerPrefix = (scan.partner_name && scan.partner_name !== '-') ? `${escHtml(scan.partner_name)} &rarr; ` : '';
                                        const userText = scan.user_name ? ` &bull; oleh ${escHtml(scan.user_name)}` : '';
                                        return `<div class="p-2.5 rounded-lg bg-slate-950/80 border border-slate-800/90 flex flex-wrap items-center justify-between gap-2 text-xs">` +
                                            `<div class="flex items-center gap-2.5 min-w-0">${badge}<div class="min-w-0">${itemLink}<div class="text-[11px] text-slate-400 truncate">${partnerPrefix}${escHtml(scan.source_destination)}${userText}</div></div></div>` +
                                            `<span class="font-mono text-[11px] text-slate-500 whitespace-nowrap">${escHtml(scan.scanned_at_short)}</span>` +
                                            `</div>`;
                                    }).join('');
                                }
                            }

                            tick();
                        } catch (e) {}
                    }

                    setInterval(refreshDashboardMonitor, 3000);
                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden) refreshDashboardMonitor();
                    });
                    window.addEventListener('focus', refreshDashboardMonitor);

                    let piketAlarmEnabled = localStorage.getItem('sal_piket_alarm') === '1';
                    function updateAlarmBtn() {
                        const btn = document.getElementById('piket-alarm-toggle');
                        if (!btn) return;
                        btn.textContent = piketAlarmEnabled ? '🔔 Alarm: ON' : '🔔 Alarm: OFF';
                        btn.className = piketAlarmEnabled
                            ? 'px-2 py-0.5 rounded border border-amber-400/60 bg-amber-400/20 text-[10px] font-mono text-amber-300 cursor-pointer'
                            : 'px-2 py-0.5 rounded border border-slate-700 bg-slate-950 text-[10px] font-mono text-slate-300 hover:border-amber-400 cursor-pointer';
                    }
                    function playOverdueSiren() {
                        try {
                            const ctx = new (window.AudioContext || window.webkitAudioContext)();
                            [0, 0.25].forEach((delay) => {
                                const osc = ctx.createOscillator();
                                const gain = ctx.createGain();
                                osc.type = 'triangle';
                                osc.frequency.value = 880;
                                gain.gain.value = 0.08;
                                osc.connect(gain);
                                gain.connect(ctx.destination);
                                osc.start(ctx.currentTime + delay);
                                osc.stop(ctx.currentTime + delay + 0.14);
                            });
                            setTimeout(() => ctx.close(), 600);
                        } catch (e) {}
                    }
                    window.togglePiketAlarm = function () {
                        piketAlarmEnabled = !piketAlarmEnabled;
                        localStorage.setItem('sal_piket_alarm', piketAlarmEnabled ? '1' : '0');
                        updateAlarmBtn();
                        if (piketAlarmEnabled) {
                            playOverdueSiren();
                        }
                    };
                    updateAlarmBtn();
                    setInterval(() => {
                        if (!piketAlarmEnabled) return;
                        const banner = document.getElementById('piket-overdue-banner');
                        if (banner && !banner.classList.contains('hidden')) {
                            playOverdueSiren();
                        }
                    }, 60000);
                })();
            </script>
        @endif

        {{-- COMPACT 5-KPI STRENGTH STRIP (OPSI 10) --}}
        @php
            $totalW = max(1, (int) $weaponDashboard['total']);
            $pctGudang = round(($weaponDashboard['gudang'] / $totalW) * 100, 1);
            $pctHeld = round(($weaponDashboard['held'] / $totalW) * 100, 1);
            $pctAtt = max(0, round(100 - $pctGudang - $pctHeld, 1));
        @endphp

        <section class="space-y-3">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <a href="{{ route('rooms.logistik.items.index') }}" class="p-3.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-cyan-400/60 transition">
                    <div class="text-xs text-slate-400">Total Senpi</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-slate-100">{{ $weaponDashboard['total'] }}</span>
                        <span class="text-[11px] text-slate-500">{{ count($weaponDashboard['by_type']) }} tipe</span>
                    </div>
                </a>
                <a href="{{ route('rooms.logistik.items.index', ['deployment_status' => 'GUDANG']) }}" class="p-3.5 rounded-xl bg-slate-900 border border-emerald-400/30 hover:border-emerald-400 transition">
                    <div class="text-xs text-slate-400">Di Gudang</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-emerald-400">{{ $weaponDashboard['gudang'] }}</span>
                        <span class="text-[11px] font-mono text-emerald-300/80">{{ $pctGudang }}%</span>
                    </div>
                </a>
                <a href="{{ route('rooms.logistik.items.index', ['status' => 'dipinjam']) }}" class="p-3.5 rounded-xl bg-slate-900 border border-yellow-400/30 hover:border-yellow-400 transition">
                    <div class="text-xs text-slate-400">Di Pemegang / Ops</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-yellow-400">{{ $weaponDashboard['held'] }}</span>
                        <span class="text-[11px] font-mono text-yellow-300/80">{{ $pctHeld }}%</span>
                    </div>
                </a>
                <a href="{{ route('rooms.logistik.personnel-weapons.index') }}" class="p-3.5 rounded-xl bg-slate-900 border border-cyan-400/30 hover:border-cyan-400 transition">
                    <div class="text-xs text-slate-400">Pemegang Aktif</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-cyan-400">{{ $weaponDashboard['held_personnel_count'] }}</span>
                        <span class="text-[11px] text-slate-500">personel</span>
                    </div>
                </a>
                <a href="{{ route('rooms.logistik.items.index', ['attention' => '1']) }}" class="p-3.5 rounded-xl bg-slate-900 border border-rose-500/40 hover:border-rose-400 transition col-span-2 sm:col-span-1">
                    <div class="text-xs text-slate-400">Rusak / Hilang</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-rose-400">{{ $weaponDashboard['attention'] }}</span>
                        <span class="text-[11px] text-rose-300/80">atensi</span>
                    </div>
                </a>
            </div>

            <div class="h-2 w-full rounded-full bg-slate-900 border border-slate-800 overflow-hidden flex">
                <div class="bg-emerald-400 h-full" style="width: {{ $pctGudang }}%"></div>
                <div class="bg-yellow-400 h-full" style="width: {{ $pctHeld }}%"></div>
                <div class="bg-rose-500 h-full" style="width: {{ $pctAtt }}%"></div>
            </div>
        </section>

        {{-- OPSI 7: ARMORY VAULT & RACK BOARD (LABEL RAK A–D + STRIP ATENSI) --}}
        <section class="space-y-4 p-5 rounded-xl bg-slate-900 border border-yellow-400/20">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-800 pb-3">
                <div>
                    <div class="text-[11px] font-mono text-yellow-400">ARMORY VAULT BOARD &bull; SATUAN BANTEK</div>
                    <h2 class="text-base font-bold text-slate-100">Dashboard Kekuatan &amp; Papan Rak Gudang Senpi</h2>
                </div>
                <span class="text-xs text-slate-400">Klik kartu rak atau jenis senjata untuk membuka daftar unit</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 text-xs">
                @foreach ($weaponDashboard['racks'] ?? [] as $rack)
                    @php
                        $rackBadge = match ($rack['tone']) {
                            'yellow' => 'bg-yellow-400/15 text-yellow-300 border-yellow-400/30',
                            'cyan' => 'bg-cyan-400/15 text-cyan-300 border-cyan-400/30',
                            'emerald' => 'bg-emerald-400/15 text-emerald-300 border-emerald-400/30',
                            default => 'bg-amber-400/15 text-amber-300 border-amber-400/30',
                        };
                    @endphp
                    <a href="{{ route('rooms.logistik.items.index', ['weapon_group' => $rack['filter_group']]) }}" class="p-4 rounded-xl bg-slate-950/90 border border-yellow-400/15 hover:border-yellow-400/50 space-y-3 transition block">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded border font-mono font-bold {{ $rackBadge }}">{{ $rack['code'] }}</span>
                            <span class="font-mono text-slate-300 font-semibold">{{ $rack['total'] }} Pucuk</span>
                        </div>
                        <div>
                            <div class="font-bold text-sm text-slate-100">{{ $rack['title'] }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $rack['subtitle'] }}</div>
                        </div>
                        <div class="space-y-1.5 pt-2 border-t border-slate-800 font-mono">
                            <div class="flex justify-between"><span class="text-slate-400">Di Gudang</span><span class="text-emerald-400 font-bold">{{ $rack['gudang'] }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Pemegang / Ops</span><span class="text-yellow-300 font-bold">{{ $rack['held'] }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Atensi / Rusak</span><span class="{{ $rack['attention'] > 0 ? 'text-rose-400 font-bold' : 'text-slate-600' }}">{{ $rack['attention'] }}</span></div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Strip Atensi Gudang (Gaya Opsi 7) --}}
            @if ($weaponDashboard['attention_items']->isNotEmpty())
                <div class="p-3.5 rounded-xl bg-rose-950/25 border border-rose-500/35 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-rose-300">Atensi Gudang ({{ $weaponDashboard['attention'] }}):</span>
                        @foreach ($weaponDashboard['attention_items'] as $att)
                            <a href="{{ route('rooms.logistik.items.show', $att->id) }}" class="px-2.5 py-1 rounded bg-rose-500/15 border border-rose-500/30 hover:border-rose-300 text-rose-200 font-mono">
                                {{ $att->serial_number ?: $att->code }} ({{ $att->name }} &bull; {{ $att->deployment_status ?: $att->condition->label() }})
                            </a>
                        @endforeach
                    </div>
                    <a href="{{ route('rooms.logistik.items.index', ['attention' => '1']) }}" class="text-rose-300 hover:underline whitespace-nowrap shrink-0">
                        Tindak Lanjut &rarr;
                    </a>
                </div>
            @endif

            {{-- Matriks 21 Tipe Senjata & 22 Keterangan --}}
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 pt-2">
                <div class="xl:col-span-7 rounded-xl bg-slate-950/70 border border-slate-800 overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-100">Rekapitulasi per Jenis Senjata ({{ count($weaponDashboard['by_type']) }} Tipe)</h3>
                        <span class="text-[11px] text-slate-400">Klik baris untuk filter</span>
                    </div>
                    <div class="overflow-x-auto max-h-80 overflow-y-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-900/90 text-slate-400 border-b border-slate-800 sticky top-0">
                                <tr>
                                    <th class="px-3.5 py-2.5 font-medium">Jenis Senjata</th>
                                    <th class="px-3.5 py-2.5 font-medium text-right">Total</th>
                                    <th class="px-3.5 py-2.5 font-medium text-right text-emerald-400">Gudang</th>
                                    <th class="px-3.5 py-2.5 font-medium text-right text-yellow-400">Pemegang</th>
                                    <th class="px-3.5 py-2.5 font-medium text-right text-rose-400">Atensi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/70">
                                @foreach ($weaponDashboard['by_type'] as $typeRow)
                                    <tr class="hover:bg-slate-900/70">
                                        <td class="px-3.5 py-2">
                                            <a href="{{ route('rooms.logistik.items.index', ['weapon_type' => $typeRow['model']]) }}" class="font-medium text-slate-100 hover:text-cyan-400 block">
                                                {{ $typeRow['model'] }}
                                            </a>
                                            <span class="text-[11px] text-slate-500">{{ $typeRow['weapon_group'] }}</span>
                                        </td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-slate-100">{{ $typeRow['total'] }}</td>
                                        <td class="px-3 py-2 text-right font-mono text-emerald-400">{{ $typeRow['gudang'] }}</td>
                                        <td class="px-3 py-2 text-right font-mono text-yellow-400">{{ $typeRow['held'] }}</td>
                                        <td class="px-3 py-2 text-right font-mono {{ $typeRow['attention'] > 0 ? 'text-rose-400 font-bold' : 'text-slate-600' }}">{{ $typeRow['attention'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="xl:col-span-5 p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-3 h-fit">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-100">Sebaran Keterangan / Kegiatan Senpi</h3>
                        <span class="text-[11px] text-slate-400">{{ count($weaponDashboard['by_deployment']) }} keterangan</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($weaponDashboard['by_deployment'] as $dep)
                            @php
                                $depClass = match ($dep['tone']) {
                                    'emerald' => 'border-emerald-400/30 bg-emerald-400/10 text-emerald-300 hover:border-emerald-300',
                                    'cyan' => 'border-cyan-400/30 bg-cyan-400/10 text-cyan-300 hover:border-cyan-300',
                                    'rose' => 'border-rose-400/30 bg-rose-400/10 text-rose-300 hover:border-rose-300',
                                    default => 'border-amber-400/30 bg-amber-400/10 text-amber-300 hover:border-amber-300',
                                };
                            @endphp
                            <a href="{{ route('rooms.logistik.items.index', ['deployment_status' => $dep['label']]) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs transition {{ $depClass }}">
                                <span class="font-medium">{{ $dep['label'] }}</span>
                                <span class="px-1.5 py-0.5 rounded bg-slate-950/80 font-mono text-[11px] font-bold">{{ $dep['total'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @else
        {{-- Layout Standar untuk 9 Ruangan Lainnya (atau Logistik sebelum data senpi diimpor) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="p-5 rounded-xl bg-slate-900 border border-slate-800">
                <div class="text-xs text-slate-400">Arsip Digital Privat</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono tabular-nums text-cyan-400">{{ $stats['documents_count'] }}</span>
                    <a href="{{ route('rooms.documents.index', $room->slug) }}" class="text-xs text-cyan-400 hover:underline">Kelola Arsip</a>
                </div>
            </div>

            <div class="p-5 rounded-xl bg-slate-900 border border-slate-800">
                <div class="text-xs text-slate-400">Kegiatan Berjalan</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono tabular-nums text-amber-400">{{ $stats['ongoing_activities'] }}</span>
                    <a href="{{ route('rooms.activities.index', $room->slug) }}" class="text-xs text-cyan-400 hover:underline">Lihat Giat</a>
                </div>
            </div>

            <div class="p-5 rounded-xl bg-slate-900 border border-slate-800">
                <div class="text-xs text-slate-400">Kegiatan Terjadwal</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono tabular-nums text-slate-100">{{ $stats['planned_activities'] }}</span>
                    <span class="text-xs font-mono text-slate-500">Planned</span>
                </div>
            </div>

            <div class="p-5 rounded-xl bg-slate-900 border border-slate-800">
                <div class="text-xs text-slate-400">Personel Aktif Ruangan</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold font-mono tabular-nums text-emerald-400">{{ $stats['personnel_count'] }}</span>
                    <span class="text-xs font-mono text-slate-500">{{ $room->code }}</span>
                </div>
            </div>
        </section>

        @if (count($specialHighlights) > 0)
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($specialHighlights as $highlight)
                    @php
                        $toneClass = match ($highlight['tone']) {
                            'emerald' => 'text-emerald-400 border-emerald-400/30',
                            'amber' => 'text-amber-400 border-amber-400/30',
                            'rose' => 'text-rose-400 border-rose-400/30',
                            default => 'text-cyan-400 border-cyan-400/30',
                        };
                    @endphp
                    <div class="p-4 rounded-xl bg-slate-900 border {{ $toneClass }}">
                        <div class="text-xs text-slate-400">{{ $highlight['label'] }}</div>
                        <div class="mt-1 text-2xl font-bold font-mono tabular-nums {{ explode(' ', $toneClass)[0] }}">{{ $highlight['value'] }}</div>
                    </div>
                @endforeach
            </section>
        @endif
    @endif

    @if (! empty($storageQuota))
        <section class="px-4 py-3 rounded-xl bg-slate-900/90 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-3 min-w-0">
                <span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-emerald-400/30 font-mono text-emerald-300 font-semibold shrink-0">
                    STORAGE {{ $room->code }}
                </span>
                <div class="min-w-0">
                    <div class="text-slate-200 font-medium">
                        Terpakai <strong class="font-mono text-cyan-400">{{ $storageQuota['used_label'] }}</strong> dari kuota <strong class="font-mono text-slate-100">{{ $storageQuota['quota_label'] }}</strong>
                        <span class="text-slate-400">(sisa {{ $storageQuota['remaining_label'] }})</span>
                    </div>
                </div>
            </div>
            <div class="w-full sm:w-56 flex items-center gap-2 shrink-0">
                <div class="flex-1 h-2 rounded-full bg-slate-950 border border-slate-800 overflow-hidden">
                    <div
                        class="h-full {{ $storageQuota['is_full'] ? 'bg-rose-500' : ($storageQuota['is_warning'] ? 'bg-amber-400' : 'bg-emerald-400') }}"
                        style="width: {{ max(2, $storageQuota['percent']) }}%"
                    ></div>
                </div>
                <span class="font-mono text-[11px] text-slate-300 w-12 text-right">{{ $storageQuota['percent'] }}%</span>
            </div>
        </section>
    @endif

    @if (count($specialMenus) > 0)
        <section class="p-5 rounded-xl bg-slate-900 border border-slate-800">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-100">Modul Khusus {{ $room->name }}</h2>
                    <p class="text-xs text-slate-400">Akses cepat ke fungsi kendali spesifik bidang {{ $room->code }}.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($specialMenus as $menu)
                    <a
                        href="{{ route($menu['route'], $menu['params'] ?? []) }}"
                        class="p-4 rounded-lg bg-slate-950 border border-slate-800 hover:border-cyan-400/60 flex items-center justify-between gap-3 transition"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-slate-900 border border-slate-800 flex items-center justify-center text-cyan-400 shrink-0">
                                <x-room-icon :name="$menu['icon'] ?? 'shield'" class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-slate-100 truncate">{{ $menu['label'] }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $menu['badge'] ?? $room->code }}</div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-100">Arsip Digital Terbaru</h2>
                <a href="{{ route('rooms.documents.index', $room->slug) }}" class="text-xs text-cyan-400 hover:underline">Semua Arsip</a>
            </div>
            <div class="divide-y divide-slate-800/80">
                @forelse ($recentDocuments as $doc)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-200 truncate">{{ $doc->title }}</div>
                            <div class="text-xs text-slate-400">{{ $doc->category }} &bull; {{ strtoupper($doc->file_type) }} ({{ $doc->formattedSize() }})</div>
                        </div>
                        <a href="{{ route('rooms.documents.download', [$room->slug, $doc->id]) }}" class="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs text-cyan-400 shrink-0">
                            Unduh
                        </a>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-400">Belum ada arsip diunggah pada ruangan ini.</div>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-100">Kegiatan Ruangan Terbaru</h2>
                <a href="{{ route('rooms.activities.index', $room->slug) }}" class="text-xs text-cyan-400 hover:underline">Semua Kegiatan</a>
            </div>
            <div class="divide-y divide-slate-800/80">
                @forelse ($recentActivities as $act)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-200 truncate">{{ $act->title }}</div>
                            <div class="text-xs text-slate-400">{{ $act->activity_date->format('d/m/Y') }} &bull; {{ $act->location ?? 'Markas' }}</div>
                        </div>
                        @php
                            $statusBadge = match ($act->status) {
                                'done' => 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30',
                                'ongoing' => 'text-amber-400 bg-amber-400/10 border-amber-400/30',
                                default => 'text-cyan-400 bg-cyan-400/10 border-cyan-400/30',
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded border text-xs font-mono {{ $statusBadge }}">{{ $act->status }}</span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-400">Belum ada jadwal kegiatan tercatat.</div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-100">Log Aktivitas Ruangan {{ $room->code }}</h2>
            <span class="text-xs font-mono text-slate-500">6 aktivitas terakhir</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/70 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Waktu</th>
                        <th class="px-4 py-2.5 font-medium">Personel</th>
                        <th class="px-4 py-2.5 font-medium">Aksi</th>
                        <th class="px-4 py-2.5 font-medium">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-400 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5 text-slate-200 whitespace-nowrap">{{ $log->user?->name ?? '-' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-cyan-400 whitespace-nowrap">{{ $log->action }}</td>
                            <td class="px-4 py-2.5 text-slate-300">{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada log aktivitas ruangan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-room-layout>
