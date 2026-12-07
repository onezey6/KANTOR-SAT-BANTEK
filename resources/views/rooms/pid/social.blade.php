<x-room-layout :room="$room" title="Publikasi Sosial Media — Ruangan PID" header="Publikasi Cepat Sosial Media PID" subheader="Kelola akun sosmed, susun caption + hashtag, pilih foto/video dari galeri PID, dan bagikan ke TikTok, Instagram, WhatsApp & lainnya">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Composer Cepat Sosmed & Caption -->
        <section class="lg:col-span-7 p-6 rounded-2xl sal-card sal-card-split space-y-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-50">Composer Caption &amp; Publikasi Cepat</h2>
                    <p class="text-xs text-slate-400">Pilih media dari Galeri PID atau unggah baru, lalu buat caption siap tempel / kirim.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/35 font-mono text-[11px] text-emerald-300">PID HUMAS</span>
            </div>

            <form method="POST" action="{{ route('rooms.pid.social.posts.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Platform Tujuan *</label>
                        <select id="soc-platform" name="platform" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-sm text-slate-100">
                            <option value="tiktok">TikTok</option>
                            <option value="instagram">Instagram</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="youtube">YouTube</option>
                            <option value="facebook">Facebook</option>
                            <option value="x">X (Twitter)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Akun Sosmed Terdaftar</label>
                        <select name="social_account_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            <option value="">-- Pilih Akun (Opsional) --</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->platformLabel() }} — {{ $acc->account_name }} ({{ $acc->handle }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Pilih Foto / Video dari Galeri PID</label>
                        <select name="pid_content_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <option value="">-- Pilih Media Galeri PID --</option>
                            @foreach ($mediaItems as $m)
                                <option value="{{ $m->id }}" @selected($selectedContentId === $m->id)>
                                    [{{ strtoupper($m->media_type) }}] {{ $m->title }} ({{ $m->event_date?->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Atau Unggah File Baru Langsung</label>
                        <input type="file" name="new_file" accept="image/*,video/*,.pdf" class="w-full px-2.5 py-1.5 rounded-xl bg-slate-950 border border-yellow-400/30 text-xs text-slate-200 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-yellow-400/20 file:text-yellow-300">
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label for="soc-caption" class="text-xs font-medium text-slate-300">Kolom Pembuat Caption *</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="applyCaptionTemplate('apel')" class="px-2 py-0.5 rounded bg-slate-900 border border-slate-700 text-[11px] text-yellow-300 hover:border-yellow-400 cursor-pointer">Template Apel</button>
                            <button type="button" onclick="applyCaptionTemplate('latihan')" class="px-2 py-0.5 rounded bg-slate-900 border border-slate-700 text-[11px] text-emerald-300 hover:border-emerald-400 cursor-pointer">Template Latihan</button>
                            <button type="button" onclick="applyCaptionTemplate('ops')" class="px-2 py-0.5 rounded bg-slate-900 border border-slate-700 text-[11px] text-slate-200 hover:border-yellow-400 cursor-pointer">Template Operasi</button>
                        </div>
                    </div>
                    <textarea id="soc-caption" name="caption" rows="5" required placeholder="Tulis narasi atau berita kegiatan Satbantek Pasgegana di sini..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400"></textarea>
                </div>

                <div>
                    <label for="soc-hashtags" class="block text-xs font-medium text-slate-300 mb-1.5">Hashtag</label>
                    <input id="soc-hashtags" type="text" name="hashtags" value="#PolriPresisi #KorbrimobPolri #PasukanGegana #Satbantek #SatyaAcityaLokatara" class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-xs text-emerald-300">
                </div>

                <div class="flex flex-wrap gap-2.5 pt-1">
                    <button type="button" onclick="copyComposerCaption(this)" class="px-4 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs font-bold text-yellow-300 hover:bg-yellow-400/10 cursor-pointer">
                        📋 Salin Caption + Hashtag
                    </button>
                    <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl sal-btn-gradient font-bold text-sm cursor-pointer">
                        Simpan &amp; Siapkan Publikasi
                    </button>
                </div>
            </form>
        </section>

        <!-- Akun Sosial Media PID -->
        <section class="lg:col-span-5 p-6 rounded-2xl sal-card space-y-4 h-fit">
            <div>
                <h2 class="text-base font-bold text-slate-50">Akun Sosial Media Resmi PID</h2>
                <p class="text-xs text-slate-400">Daftarkan akun TikTok, Instagram, WhatsApp, YouTube, Facebook &amp; X satuan.</p>
            </div>

            <form method="POST" action="{{ route('rooms.pid.social.accounts.store') }}" class="space-y-3 p-4 rounded-xl bg-slate-950/75 border border-yellow-400/15">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] text-slate-300 mb-1">Platform *</label>
                        <select name="platform" required class="w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-xs text-slate-100">
                            <option value="tiktok">TikTok</option>
                            <option value="instagram">Instagram</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="youtube">YouTube</option>
                            <option value="facebook">Facebook</option>
                            <option value="x">X (Twitter)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-300 mb-1">Status *</label>
                        <select name="status" required class="w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-xs text-slate-100">
                            <option value="siap">Siap Pakai</option>
                            <option value="perlu_api">Menunggu API</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] text-slate-300 mb-1">Nama Akun *</label>
                        <input type="text" name="account_name" required placeholder="PID Satbantek" class="w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-300 mb-1">Username / No. WA *</label>
                        <input type="text" name="handle" required placeholder="@satbantek_gegana" class="w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-700 font-mono text-xs text-slate-100">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] text-slate-300 mb-1">Token API / OAuth (Opsional, Terenkripsi)</label>
                    <input type="password" name="api_token" placeholder="Isi jika sudah punya token Meta / TikTok API" class="w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <button type="submit" class="w-full py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">+ Tambah Akun Sosmed</button>
            </form>

            <div class="divide-y divide-slate-800/70 rounded-xl border border-slate-800 overflow-hidden">
                @forelse ($accounts as $acc)
                    <div class="p-3 bg-slate-950/60 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-900 border border-yellow-400/25 font-mono text-[10px] text-yellow-300 uppercase">{{ $acc->platformLabel() }}</span>
                                <span class="text-xs font-bold text-slate-100 truncate">{{ $acc->account_name }}</span>
                            </div>
                            <div class="text-[11px] font-mono text-emerald-400 mt-0.5">{{ $acc->handle }}</div>
                        </div>
                        <form method="POST" action="{{ route('rooms.pid.social.accounts.destroy', $acc) }}" onsubmit="return confirm('Hapus akun sosmed ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 border border-rose-500/30 text-[11px] text-rose-300 cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @empty
                    <div class="p-4 text-center text-xs text-slate-400">Belum ada akun sosmed terdaftar.</div>
                @endforelse
            </div>
        </section>
    </div>

    <!-- Antrean & Riwayat Publikasi Sosmed -->
    <section class="rounded-2xl sal-card overflow-hidden">
        <div class="px-5 py-4 border-b border-yellow-400/15 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-100">Antrean &amp; Riwayat Publikasi Sosmed ({{ $posts->total() }})</h2>
                <p class="text-xs text-slate-400">Klik <strong>Salin Caption</strong>, <strong>Unduh Media</strong>, lalu buka langsung halaman upload platform atau kirim via WhatsApp.</p>
            </div>
            <span class="font-mono text-xs text-yellow-400">SIAP UPLOAD</span>
        </div>

        <div class="divide-y divide-slate-800/70">
            @forelse ($posts as $post)
                <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-slate-800/25">
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono text-[11px] font-bold text-yellow-300 uppercase">
                                {{ $post->platform }}
                            </span>
                            @if ($post->account)
                                <span class="font-mono text-xs text-emerald-300">{{ $post->account->handle }}</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono {{ $post->status === 'terpublikasi' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/35' : 'bg-slate-900 text-slate-300 border border-slate-700' }}">
                                {{ strtoupper($post->status) }}
                            </span>
                            <span class="text-[11px] text-slate-500">{{ $post->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        @if ($post->content)
                            <div class="text-xs font-semibold text-yellow-200">
                                Media: {{ $post->content->title }} ({{ strtoupper($post->content->media_type) }})
                            </div>
                        @endif
                        <p class="text-xs text-slate-200 whitespace-pre-line line-clamp-3">{{ $post->fullCaption() }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" data-caption="{{ e($post->fullCaption()) }}" onclick="copyPostCaption(this)" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-yellow-400/30 text-xs font-semibold text-yellow-300 cursor-pointer">
                            📋 Salin Caption
                        </button>
                        @if ($post->content && $post->content->file_path)
                            <a href="{{ route('rooms.pid.download', $post->content) }}" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-emerald-400/35 text-xs font-semibold text-emerald-300">
                                ⬇ Unduh Media
                            </a>
                        @endif
                        <a href="{{ $post->uploadDestinationUrl() }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-xl sal-btn-gradient text-xs font-bold">
                            {{ $post->platform === 'whatsapp' ? '💬 Kirim via WhatsApp' : '🚀 Buka Upload ' . strtoupper($post->platform) }}
                        </a>
                        @if ($post->status !== 'terpublikasi')
                            <form method="POST" action="{{ route('rooms.pid.social.posts.publish', $post) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-xs font-semibold text-emerald-300 cursor-pointer">
                                    ✓ Tandai Terbit
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('rooms.pid.social.posts.destroy', $post) }}" onsubmit="return confirm('Hapus catatan publikasi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300 cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Belum ada antrean publikasi sosmed. Buat caption dan pilih foto/video pada form di atas.
                </div>
            @endforelse
        </div>

        @if ($posts->hasPages())
            <div class="px-5 py-3 border-t border-yellow-400/15">
                {{ $posts->links() }}
            </div>
        @endif
    </section>

    <script>
        function applyCaptionTemplate(type) {
            const box = document.getElementById('soc-caption');
            if (!box) return;
            const templates = {
                apel: 'SATYA ACITYA LOKATARA — Personel Satbantek Pasukan Gegana Korbrimob Polri melaksanakan apel kesiapsiagaan satuan guna memastikan kesiapan personel dan peralatan operasional dalam mendukung tugas pengamanan.',
                latihan: 'PEMBINAAN & LATIHAN — Dalam rangka meningkatkan kemampuan teknis dan taktis, personel Satbantek Pasgegana Korbrimob Polri melaksanakan latihan rutin secara profesional dan terukur.',
                ops: 'SIAGA OPERASIONAL — Personel Satuan Bantuan Teknis Pasukan Gegana Korbrimob Polri senantiasa siap bergerak cepat menjaga keamanan dan ketertiban masyarakat.'
            };
            box.value = templates[type] || '';
            box.focus();
        }

        async function copyTextToClipboard(text, btn, originalLabel) {
            try {
                await navigator.clipboard.writeText(text);
                btn.textContent = '✓ Tersalin!';
                setTimeout(function () { btn.textContent = originalLabel; }, 1600);
            } catch (e) {}
        }

        function copyComposerCaption(btn) {
            const cap = document.getElementById('soc-caption')?.value || '';
            const tags = document.getElementById('soc-hashtags')?.value || '';
            const full = tags.trim() ? cap.trim() + '\n\n' + tags.trim() : cap.trim();
            copyTextToClipboard(full, btn, '📋 Salin Caption + Hashtag');
        }

        function copyPostCaption(btn) {
            const text = btn.getAttribute('data-caption') || '';
            copyTextToClipboard(text, btn, '📋 Salin Caption');
        }
    </script>
</x-room-layout>
