<x-room-layout :room="$room" title="Stock Opname Cepat — Logistik" header="Stock Opname Cepat Gudang Senpi" subheader="Scan barcode/no. seri senjata di rak untuk pencocokan fisik instan serah terima jaga">
    <section class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Target di Rak Gudang</div>
            <div id="op-target-vault" class="mt-1 text-2xl font-bold font-mono text-slate-100">0</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-emerald-400/35">
            <div class="text-xs text-emerald-300">Cocok Ter-scan</div>
            <div id="op-matched-count" class="mt-1 text-2xl font-bold font-mono text-emerald-400">0</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-rose-500/35">
            <div class="text-xs text-rose-300">Belum Ter-scan (Selisih)</div>
            <div id="op-missing-count" class="mt-1 text-2xl font-bold font-mono text-rose-400">0</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-amber-400/35">
            <div class="text-xs text-amber-300">Tercatat di Piket / Luar</div>
            <div id="op-out-count" class="mt-1 text-2xl font-bold font-mono text-amber-400">0</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-cyan-400/35 col-span-2 lg:col-span-1">
            <div class="text-xs text-cyan-300">Anomali (Keluar Tapi Ada)</div>
            <div id="op-anomaly-count" class="mt-1 text-2xl font-bold font-mono text-cyan-400">0</div>
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-5 space-y-5">
            <section class="p-5 rounded-xl bg-slate-900 border border-cyan-400/30 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-100">Scanner Rak Gudang</h2>
                        <p class="text-xs text-slate-400">Arahkan scanner USB atau ketik nomor seri / barcode lalu tekan Enter.</p>
                    </div>
                    <button type="button" onclick="resetOpname()" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-rose-400 cursor-pointer">
                        Reset Scan
                    </button>
                </div>

                <div class="flex gap-2">
                    <input
                        id="opname-barcode-input"
                        type="text"
                        autofocus
                        autocomplete="off"
                        placeholder="Scan barcode atau nomor seri senpi..."
                        class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-950 border border-cyan-400/40 font-mono text-sm text-slate-100 focus:outline-none focus:border-cyan-400"
                    >
                    <button type="button" onclick="submitOpnameCode()" class="px-4 py-2.5 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-bold text-xs cursor-pointer">
                        Scan
                    </button>
                </div>

                <div id="opname-feedback" class="hidden p-3 rounded-xl border text-xs font-medium"></div>

                <div class="flex flex-wrap gap-2 text-xs">
                    <button type="button" onclick="markAllExpectedInVault()" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 hover:border-emerald-400 cursor-pointer">
                        Tandai Semua Gudang Ter-scan (Cek Cepat)
                    </button>
                    <a href="{{ route('rooms.logistik.apel.pdf') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-400/15 border border-emerald-400/40 text-emerald-300 font-semibold hover:bg-emerald-400/25">
                        Cetak PDF Apel Kekuatan
                    </a>
                </div>
            </section>

            <section class="p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4">
                <h2 class="text-base font-bold text-slate-100">Simpan Hasil Opname ke Checklist Gudang</h2>
                <form id="opname-commit-form" method="POST" action="{{ route('rooms.logistik.opname.commit') }}" class="space-y-3">
                    @csrf
                    <div id="opname-hidden-inputs"></div>

                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Total Amunisi Fisik di Gudang (Butir)</label>
                        <input type="number" name="ammo_physical_count" min="0" value="{{ old('ammo_physical_count', $totalAmmo) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                    </div>

                    <div class="space-y-1.5 text-xs text-slate-300">
                        <label class="flex items-center gap-2"><input type="checkbox" name="lock_seal_ok" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400"> Gembok ganda &amp; segel pintu aman</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="cctv_alarm_ok" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400"> CCTV &amp; sensor alarm aktif 24 jam</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="humidity_ok" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400"> Suhu &amp; silica gel kelembapan normal</label>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Catatan Tambahan Petugas Jaga</label>
                        <textarea name="findings" rows="2" placeholder="Serah terima jaga piket berjalan aman..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold text-sm cursor-pointer">
                        Simpan Checklist Stock Opname
                    </button>
                </form>
            </section>
        </div>

        <div class="xl:col-span-7 space-y-5">
            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button type="button" id="tab-missing" onclick="setOpnameTab('missing')" class="px-3 py-1.5 rounded-lg bg-rose-500/20 border border-rose-400/50 text-rose-300 font-semibold cursor-pointer">
                            Belum Ter-scan
                        </button>
                        <button type="button" id="tab-matched" onclick="setOpnameTab('matched')" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 cursor-pointer">
                            Cocok di Rak
                        </button>
                        <button type="button" id="tab-out" onclick="setOpnameTab('out')" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 cursor-pointer">
                            Di Piket / Pemegang
                        </button>
                    </div>
                    <span class="text-xs font-mono text-slate-400">{{ $weapons->count() }} unit terdaftar</span>
                </div>

                <div id="opname-list" class="divide-y divide-slate-800/80 max-h-[420px] overflow-y-auto"></div>
            </section>

            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-800">
                    <h2 class="text-sm font-bold text-slate-100">Riwayat Pemeriksaan / Stock Opname Terakhir</h2>
                </div>
                <div class="divide-y divide-slate-800/80">
                    @forelse ($recentChecks as $check)
                        <div class="p-3.5 text-xs flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-mono text-cyan-400">
                                    {{ $check->check_date->format('d/m/Y') }} &bull;
                                    Rak: {{ $check->in_vault_count }} | Piket/Luar: {{ $check->on_duty_count }} | Amunisi: {{ $check->ammo_physical_count }} btr
                                </div>
                                <div class="text-slate-400 mt-0.5">{{ $check->findings ?: 'Nihil temuan' }}</div>
                            </div>
                            <span class="text-slate-500">{{ $check->inspector?->name ?? '-' }}</span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">Belum ada riwayat pemeriksaan gudang.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <script>
        const opnameWeapons = @json($weaponPayloads);
        const scannedIds = new Set();
        let activeTab = 'missing';

        function playBeep(ok) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = ok ? 'sine' : 'square';
                osc.frequency.value = ok ? 920 : 280;
                gain.gain.value = 0.08;
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                setTimeout(() => { osc.stop(); ctx.close(); }, ok ? 90 : 210);
            } catch (e) {}
        }

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function showFeedback(ok, text) {
            const box = document.getElementById('opname-feedback');
            if (!box) return;
            box.className = ok
                ? 'p-3 rounded-xl border text-xs font-medium bg-emerald-950/60 border-emerald-400/50 text-emerald-300'
                : 'p-3 rounded-xl border text-xs font-medium bg-rose-950/60 border-rose-400/50 text-rose-300';
            box.textContent = text;
            box.classList.remove('hidden');
        }

        function submitOpnameCode() {
            const input = document.getElementById('opname-barcode-input');
            if (!input) return;
            const raw = input.value.trim().toLowerCase();
            input.value = '';
            input.focus();
            if (!raw) return;

            const found = opnameWeapons.find((w) =>
                (w.barcode && w.barcode.toLowerCase() === raw) ||
                (w.serial_number && w.serial_number.toLowerCase() === raw) ||
                (w.code && w.code.toLowerCase() === raw)
            );

            if (!found) {
                playBeep(false);
                showFeedback(false, `Kode "${raw}" tidak terdaftar di master senpi Ruang Logistik.`);
                return;
            }

            const already = scannedIds.has(found.id);
            scannedIds.add(found.id);
            playBeep(true);

            if (!found.expected_in_vault) {
                showFeedback(true, `ANOMALI: ${found.serial_number} (${found.name}) tercatat di ${found.deployment_status}, tetapi fisik ter-scan di gudang.`);
            } else if (already) {
                showFeedback(true, `Sudah ter-scan sebelumnya: ${found.serial_number} (${found.name}).`);
            } else {
                showFeedback(true, `Cocok di rak: ${found.serial_number} — ${found.name}.`);
            }

            renderOpname();
        }

        function toggleManualCheck(id) {
            if (scannedIds.has(id)) {
                scannedIds.delete(id);
            } else {
                scannedIds.add(id);
            }
            renderOpname();
        }

        function markAllExpectedInVault() {
            opnameWeapons.forEach((w) => {
                if (w.expected_in_vault) {
                    scannedIds.add(w.id);
                }
            });
            renderOpname();
        }

        function resetOpname() {
            scannedIds.clear();
            const box = document.getElementById('opname-feedback');
            if (box) box.classList.add('hidden');
            renderOpname();
        }

        function setOpnameTab(tab) {
            activeTab = tab;
            ['missing', 'matched', 'out'].forEach((t) => {
                const btn = document.getElementById('tab-' + t);
                if (!btn) return;
                if (t === tab) {
                    btn.className = 'px-3 py-1.5 rounded-lg bg-cyan-400/20 border border-cyan-400/50 text-cyan-300 font-semibold cursor-pointer';
                } else {
                    btn.className = 'px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 cursor-pointer';
                }
            });
            renderOpname();
        }

        function renderOpname() {
            const expectedVault = opnameWeapons.filter((w) => w.expected_in_vault);
            const matched = opnameWeapons.filter((w) => scannedIds.has(w.id));
            const missing = expectedVault.filter((w) => !scannedIds.has(w.id));
            const outList = opnameWeapons.filter((w) => !w.expected_in_vault);
            const anomaly = outList.filter((w) => scannedIds.has(w.id));

            document.getElementById('op-target-vault').textContent = expectedVault.length;
            document.getElementById('op-matched-count').textContent = matched.length;
            document.getElementById('op-missing-count').textContent = missing.length;
            document.getElementById('op-out-count').textContent = outList.length;
            document.getElementById('op-anomaly-count').textContent = anomaly.length;

            document.getElementById('tab-missing').textContent = `Belum Ter-scan (${missing.length})`;
            document.getElementById('tab-matched').textContent = `Cocok di Rak (${matched.length})`;
            document.getElementById('tab-out').textContent = `Di Piket / Pemegang (${outList.length})`;

            const hiddenWrap = document.getElementById('opname-hidden-inputs');
            hiddenWrap.innerHTML = Array.from(scannedIds)
                .map((id) => `<input type="hidden" name="scanned_ids[]" value="${id}">`)
                .join('');

            const rows = activeTab === 'matched' ? matched : (activeTab === 'out' ? outList : missing);
            const listEl = document.getElementById('opname-list');

            if (rows.length === 0) {
                listEl.innerHTML = '<div class="p-8 text-center text-xs text-slate-400">Tidak ada item pada daftar ini.</div>';
                return;
            }

            listEl.innerHTML = rows.map((w) => {
                const isScanned = scannedIds.has(w.id);
                const badge = isScanned
                    ? '<span class="px-2 py-0.5 rounded bg-emerald-400/15 border border-emerald-400/40 text-emerald-300 font-mono text-[10px]">TER-SCAN</span>'
                    : (!w.expected_in_vault
                        ? `<span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/40 text-amber-300 font-mono text-[10px]">${esc(w.deployment_status)}</span>`
                        : '<span class="px-2 py-0.5 rounded bg-rose-500/15 border border-rose-400/40 text-rose-300 font-mono text-[10px]">BELUM SCAN</span>');

                return `<div class="p-3.5 flex items-center justify-between gap-3 text-xs">` +
                    `<div class="min-w-0">` +
                    `<div class="flex items-center gap-2 flex-wrap">${badge}<span class="font-mono font-bold text-cyan-400">${esc(w.serial_number)}</span><span class="text-slate-100 font-medium">${esc(w.name)}</span></div>` +
                    `<div class="text-[11px] text-slate-400 mt-0.5">Kelompok: ${esc(w.weapon_group)} &bull; Pemegang: ${esc(w.holder_label)}</div>` +
                    `</div>` +
                    `<button type="button" onclick="toggleManualCheck(${w.id})" class="px-2.5 py-1 rounded bg-slate-950 border border-slate-700 hover:border-cyan-400 text-slate-200 shrink-0 cursor-pointer">` +
                    (isScanned ? 'Batal Scan' : 'Tandai Ada') +
                    `</button>` +
                    `</div>`;
            }).join('');
        }

        document.getElementById('opname-barcode-input')?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitOpnameCode();
            }
        });

        renderOpname();
    </script>
</x-room-layout>
