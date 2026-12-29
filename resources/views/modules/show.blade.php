<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $module->title }} — Modul Satuan Bantek</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('modules.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 shrink-0">
                    &larr; Daftar Modul
                </a>
                <div class="text-sm font-bold text-slate-100 truncate hidden sm:block">{{ $module->title }}</div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if ($dashboardUrl)
                    <a href="{{ $dashboardUrl }}" class="px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-400/35 text-xs font-semibold text-emerald-300">
                        {{ $dashboardLabel }}
                    </a>
                @endif
                <a href="{{ route('modules.download', $module) }}" class="px-4 py-1.5 rounded-xl sal-btn-gradient text-xs font-extrabold">
                    Download ({{ strtoupper($module->file_type) }})
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/40 text-xs font-semibold text-slate-200 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-12 space-y-6 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Metadata & Description --}}
            <section class="lg:col-span-5 p-6 rounded-2xl sal-card space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 font-mono text-xs font-semibold text-emerald-300">
                        {{ $module->category }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-950 border border-yellow-400/30 font-mono text-xs text-yellow-300">
                        {{ strtoupper($module->file_type) }} &bull; {{ $module->formattedFileSize() }}
                    </span>
                    @if ($module->visibility === \App\Models\LearningModule::VISIBILITY_ROOM_ONLY)
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/40 font-mono text-xs text-amber-300">
                            Khusus {{ $module->room?->name }}
                        </span>
                    @endif
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-white leading-snug">{{ $module->title }}</h1>
                    @if ($module->summary)
                        <p class="mt-2 text-sm text-emerald-200/90 leading-relaxed">{{ $module->summary }}</p>
                    @endif
                </div>

                @if ($module->description)
                    <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 text-xs sm:text-sm text-slate-300 leading-relaxed whitespace-pre-line">
                        {{ $module->description }}
                    </div>
                @endif

                <dl class="grid grid-cols-2 gap-3 text-xs pt-2 border-t border-yellow-400/15">
                    <div>
                        <dt class="text-slate-400">Unit / Sumber</dt>
                        <dd class="font-semibold text-slate-100 mt-0.5">{{ $module->room ? $module->room->name : 'Lintas Satuan Bantek' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Diunggah Oleh</dt>
                        <dd class="font-semibold text-slate-100 mt-0.5">{{ $module->uploader?->name ?? 'Admin Satuan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Nama Berkas</dt>
                        <dd class="font-mono text-[11px] text-yellow-300 mt-0.5 break-all">{{ $module->original_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Total Unduhan</dt>
                        <dd class="font-mono font-bold text-emerald-400 mt-0.5">{{ $module->download_count }}x</dd>
                    </div>
                </dl>

                <div class="flex flex-wrap gap-2.5 pt-2">
                    <a href="{{ route('modules.download', $module) }}" class="flex-1 py-3 px-4 rounded-xl sal-btn-gradient font-extrabold text-sm text-center">
                        Unduh Dokumen Modul
                    </a>
                    @if ($canManageModule)
                        <a href="{{ route('modules.manage') }}" class="py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 flex items-center">
                            Kelola
                        </a>
                    @endif
                </div>

                @if ($canManageModule && $recentDownloads->isNotEmpty())
                    <div class="pt-4 border-t border-yellow-400/15 space-y-2">
                        <div class="text-xs font-bold text-slate-300">Riwayat Unduhan Terbaru</div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                            @foreach ($recentDownloads as $dl)
                                <div class="p-2 rounded-lg bg-slate-950/75 border border-slate-800 flex items-center justify-between text-[11px]">
                                    <span class="text-slate-200 font-medium">{{ $dl->user?->name ?? 'Personel' }}</span>
                                    <span class="font-mono text-slate-400">{{ $dl->downloaded_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- Inline PDF Preview --}}
            <section class="lg:col-span-7 p-4 sm:p-5 rounded-2xl sal-card flex flex-col gap-3">
                <div class="flex items-center justify-between border-b border-yellow-400/15 pb-3">
                    <h2 class="text-sm font-bold text-slate-100">Pratinjau Dokumen Pembelajaran</h2>
                    <span class="font-mono text-[11px] text-emerald-400">STORAGE PRIVAT TERPROTEKSI</span>
                </div>

                @if ($module->isPdf())
                    <div class="w-full h-[640px] rounded-xl overflow-hidden border border-slate-800 bg-slate-950">
                        <iframe
                            src="{{ route('modules.preview', $module) }}#navpanes=0&view=FitH"
                            title="Pratinjau {{ $module->title }}"
                            class="w-full h-full"
                        ></iframe>
                    </div>
                @else
                    <div class="flex-1 min-h-[320px] rounded-xl bg-slate-950/80 border border-dashed border-slate-700 flex flex-col items-center justify-center text-center p-8 space-y-4">
                        <div class="px-3 py-1 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono text-xs text-yellow-300 uppercase">
                            Format {{ strtoupper($module->file_type) }}
                        </div>
                        <p class="text-sm text-slate-300 max-w-md">
                            Pratinjau langsung di browser tersedia khusus untuk berkas PDF. Silakan unduh berkas <strong class="text-white">{{ $module->original_name }}</strong> untuk membukanya di perangkat Anda.
                        </p>
                        <a href="{{ route('modules.download', $module) }}" class="px-5 py-2.5 rounded-xl sal-btn-gradient font-bold text-xs">
                            Unduh Sekarang
                        </a>
                    </div>
                @endif
            </section>
        </div>
    </main>
</body>
</html>
