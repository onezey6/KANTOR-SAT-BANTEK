<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Modul Pembelajaran Satuan Bantek — Sistem Komando Kantor</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        #module-results-grid.is-list-mode {
            grid-template-columns: minmax(0, 1fr) !important;
            gap: 0.65rem !important;
        }
        @media (min-width: 768px) {
            #module-results-grid.is-list-mode .module-card {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                padding: 0.9rem 1.15rem !important;
                gap: 1.25rem !important;
            }
            #module-results-grid.is-list-mode .module-card-body {
                flex: 1 1 auto;
                min-width: 0;
                display: flex;
                flex-direction: column;
                gap: 0.35rem;
            }
            #module-results-grid.is-list-mode .module-card-footer {
                flex: 0 0 auto;
                border-top: 0 !important;
                padding-top: 0 !important;
                display: flex;
                align-items: center;
                gap: 1rem;
            }
            #module-results-grid.is-list-mode .module-meta-col {
                text-align: right;
                min-width: 11.5rem;
            }
        }
        #module-results-grid.is-list-mode .module-summary {
            display: none !important;
        }
        #module-results-grid.is-list-mode .module-title {
            min-height: 0 !important;
            -webkit-line-clamp: 1 !important;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satuan Bantek" class="w-10 h-10 object-contain shrink-0">
                    <div class="min-w-0">
                        <div class="text-sm sm:text-base font-bold text-slate-50 truncate">Modul Pembelajaran Satuan Bantek</div>
                        <div class="text-[11px] font-mono text-yellow-400 truncate">
                            {{ $isModuleOnly ? 'AKUN KHUSUS MODUL' : 'PUSTAKA MATERI INTERNAL' }} &bull; {{ auth()->user()->name }}
                        </div>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('home') }}" class="hidden sm:inline-flex px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 transition">
                    Profil Satuan
                </a>
                @if ($dashboardUrl)
                    <a href="{{ $dashboardUrl }}" class="px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/35 text-xs font-bold text-emerald-300 transition">
                        &larr; {{ $dashboardLabel }}
                    </a>
                @endif
                @if ($canManage)
                    <a href="{{ route('modules.manage') }}" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                        + Kelola / Upload
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/40 text-xs font-semibold text-slate-200 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-12 space-y-6 relative z-10">
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-emerald-950/70 border border-emerald-400/40 text-emerald-300 text-sm">
                {{ session('status') }}
            </div>
        @endif

        <section class="p-5 sm:p-6 rounded-2xl sal-card space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-50">Katalog Materi &amp; SOP Satuan Bantek</h1>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5">Pilih bidang (<strong class="text-slate-200 font-semibold">Den Bang</strong>, <strong class="text-slate-200 font-semibold">Den Bantis</strong>, atau <strong class="text-slate-200 font-semibold">Peraturan</strong>) lalu buka folder materi yang ingin dipelajari.</p>
                </div>
                <span id="module-count-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 font-mono text-xs text-emerald-300 self-start">
                    {{ $modules->total() }} Materi Ditampilkan
                </span>
            </div>

            {{-- 3 Pilihan Bidang Utama --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                @foreach ($bidangOptions as $bKey => $bDesc)
                    @php
                        $bStat = $bidangStats[$bKey] ?? ['folders_count' => 0, 'modules_count' => 0];
                        $isActiveBidang = $selectedBidang === $bKey;
                    @endphp
                    <a
                        href="{{ $isActiveBidang && $selectedFolder === '' ? route('modules.index') : route('modules.index', ['bidang' => $bKey]) }}"
                        class="p-4 rounded-2xl border transition flex items-start justify-between gap-3 {{ $isActiveBidang ? 'bg-emerald-950/70 border-yellow-400 shadow-[0_0_24px_rgba(250,204,21,0.18)]' : 'bg-slate-950/75 border-emerald-500/25 hover:border-yellow-400/60' }}"
                    >
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-extrabold {{ $isActiveBidang ? 'text-yellow-300' : 'text-slate-100' }}">{{ $bKey }}</span>
                                @if ($isActiveBidang)
                                    <span class="px-2 py-0.5 rounded-full bg-yellow-400 text-slate-950 font-mono text-[10px] font-bold">AKTIF</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-400 line-clamp-1">{{ $bDesc }}</p>
                        </div>
                        <div class="text-right shrink-0 font-mono">
                            <div class="text-sm font-bold text-emerald-300">{{ $bStat['folders_count'] }} <span class="text-[10px] text-slate-400 font-normal">folder</span></div>
                            <div class="text-[11px] text-yellow-300">{{ $bStat['modules_count'] }} file</div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Tombol Back + Breadcrumb Navigasi --}}
            @php
                if ($selectedSubfolder !== '') {
                    $backUrl = route('modules.index', array_filter(['bidang' => $selectedBidang, 'folder' => $selectedFolder]));
                    $backLabel = 'Kembali ke Folder '.$selectedFolder;
                } elseif ($selectedFolder !== '') {
                    $backUrl = $selectedBidang !== '' ? route('modules.index', ['bidang' => $selectedBidang]) : route('modules.index');
                    $backLabel = $selectedBidang !== '' ? 'Kembali ke Folder '.$selectedBidang : 'Kembali ke Semua Bidang';
                } elseif ($selectedBidang !== '' || $search !== '' || $selectedFormat !== '' || $selectedCategory !== '' || $selectedRoom !== '') {
                    $backUrl = route('modules.index');
                    $backLabel = 'Kembali ke Semua Bidang';
                } else {
                    $backUrl = route('home');
                    $backLabel = 'Kembali ke Profil Satuan';
                }
            @endphp
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2 text-xs font-mono text-slate-300">
                    <a
                        href="{{ $backUrl }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/45 hover:border-yellow-400 text-emerald-200 hover:text-yellow-200 font-sans text-xs font-bold transition shadow-sm"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                        <span>{{ $backLabel }}</span>
                    </a>
                    <span class="text-slate-600 hidden sm:inline">|</span>
                    <a href="{{ route('modules.index') }}" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 hover:border-yellow-400 {{ $selectedBidang === '' ? 'text-yellow-300 border-yellow-400/60' : 'text-slate-300' }}">
                        Semua Bidang
                    </a>
                    @if ($selectedBidang !== '')
                        <span class="text-slate-500">&rsaquo;</span>
                        <a href="{{ route('modules.index', ['bidang' => $selectedBidang]) }}" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 hover:border-yellow-400 {{ $selectedFolder === '' ? 'text-yellow-300 border-yellow-400/60' : 'text-slate-300' }}">
                            {{ $selectedBidang }}
                        </a>
                    @endif
                    @if ($selectedFolder !== '')
                        <span class="text-slate-500">&rsaquo;</span>
                        @if ($selectedSubfolder !== '')
                            <a href="{{ route('modules.index', array_filter(['bidang' => $selectedBidang, 'folder' => $selectedFolder])) }}" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 hover:border-yellow-400 text-slate-300">
                                📁 {{ $selectedFolder === '__umum__' ? 'File Umum (Tanpa Folder)' : $selectedFolder }}
                            </a>
                            <span class="text-slate-500">&rsaquo;</span>
                            <span class="px-2.5 py-1 rounded-lg bg-yellow-400/15 border border-yellow-400/50 text-yellow-300 font-bold">
                                📂 {{ $selectedSubfolder }}
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-lg bg-yellow-400/15 border border-yellow-400/50 text-yellow-300 font-bold">
                                📁 {{ $selectedFolder === '__umum__' ? 'File Umum (Tanpa Folder)' : $selectedFolder }}
                            </span>
                        @endif
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('modules.index') }}" class="space-y-3 pt-1">
                @if ($selectedBidang !== '')
                    <input type="hidden" name="bidang" value="{{ $selectedBidang }}">
                @endif

                {{-- Kolom Pencarian Besar & Instan Lintas Folder --}}
                <div class="relative">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-4 text-emerald-400">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/>
                                <path d="m21 21-4.3-4.3"/>
                            </svg>
                        </span>
                        <input
                            id="module-live-search-input"
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            autocomplete="off"
                            placeholder="Cari langsung judul materi, kata kunci, atau nama folder (misal: DF, STW, Cellebrite, Drone)..."
                            class="w-full pl-12 pr-32 py-3.5 rounded-2xl bg-slate-950/95 border border-emerald-500/40 text-sm sm:text-base text-slate-100 placeholder-slate-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20 shadow-inner"
                        >
                        <div class="absolute right-2 flex items-center gap-1.5">
                            @if ($search !== '')
                                <a
                                    href="{{ $selectedBidang !== '' ? route('modules.index', ['bidang' => $selectedBidang]) : route('modules.index') }}"
                                    class="px-2.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400"
                                    title="Hapus kata kunci"
                                >
                                    &times;
                                </a>
                            @endif
                            <button
                                type="submit"
                                class="px-5 py-2 rounded-xl sal-btn-gradient font-extrabold text-xs sm:text-sm cursor-pointer shadow-md"
                            >
                                Cari
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Baris Filter Tambahan --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                    <div class="lg:col-span-3">
                        <select name="format" onchange="this.form.submit()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400 cursor-pointer">
                            <option value="">Semua Format</option>
                            <option value="pdf" @selected($selectedFormat === 'pdf')>PDF (.pdf)</option>
                            <option value="excel" @selected($selectedFormat === 'excel')>Excel &amp; CSV (.xlsx/.csv)</option>
                            <option value="ppt" @selected($selectedFormat === 'ppt')>PowerPoint (.pptx/.ppt)</option>
                            <option value="word" @selected($selectedFormat === 'word')>Word (.docx/.doc)</option>
                            <option value="video" @selected($selectedFormat === 'video')>Video (.mp4/.webm/.wmv)</option>
                            <option value="image" @selected($selectedFormat === 'image')>Gambar (.jpg/.png)</option>
                            <option value="archive" @selected($selectedFormat === 'archive')>Arsip (.zip/.rar)</option>
                            <option value="other" @selected($selectedFormat === 'other')>Lainnya (.txt/.exe/dll)</option>
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <select name="category" onchange="this.form.submit()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400 cursor-pointer">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <select name="room" onchange="this.form.submit()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400 cursor-pointer">
                            <option value="">Semua Sumber</option>
                            <option value="general" @selected($selectedRoom === 'general')>Lintas Satuan</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}" @selected($selectedRoom === (string) $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3 flex gap-2">
                        <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-200 font-bold text-xs cursor-pointer transition">
                            Terapkan Filter
                        </button>
                        @if ($search !== '' || $selectedCategory !== '' || $selectedFormat !== '' || $selectedRoom !== '' || $selectedBidang !== '' || $selectedFolder !== '' || $selectedSubfolder !== '')
                            <a href="{{ route('modules.index') }}" class="py-2.5 px-4 rounded-xl bg-slate-900 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400 flex items-center">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </section>

        {{-- Daftar Folder Tertata Per Bidang --}}
        @if ($selectedBidang === '' && $foldersByBidang->isNotEmpty())
            <section id="module-folders-section" class="space-y-6">
                @foreach ($foldersByBidang as $group)
                    <div class="p-5 sm:p-6 rounded-2xl sal-card space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-yellow-400/15">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <h2 class="text-base sm:text-lg font-extrabold text-yellow-300">{{ $group['bidang'] }}</h2>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 font-mono text-[11px] text-emerald-300">
                                        {{ $group['folders']->count() }} Folder &bull; {{ $group['files_count'] }} File
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400 mt-0.5">{{ $group['description'] }}</p>
                            </div>
                            <a
                                href="{{ route('modules.index', ['bidang' => $group['bidang']]) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-emerald-950/80 border border-emerald-500/30 hover:border-yellow-400/60 text-xs font-bold text-emerald-300 hover:text-yellow-300 transition self-start sm:self-auto"
                            >
                                <span>Lihat Semua Folder</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                            @foreach ($group['folders'] as $folder)
                                <a
                                    href="{{ route('modules.index', ['bidang' => $group['bidang'], 'folder' => $folder['name']]) }}"
                                    class="group p-4 rounded-xl bg-slate-950/80 border border-emerald-500/20 hover:border-yellow-400/65 hover:bg-emerald-950/40 transition flex items-start gap-3.5"
                                >
                                    <div class="w-11 h-11 rounded-xl bg-yellow-400/15 border border-yellow-400/40 flex items-center justify-center text-yellow-300 shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <div class="text-sm font-bold text-slate-100 group-hover:text-yellow-300 transition line-clamp-2 leading-snug min-h-[2.4rem]" title="{{ $folder['name'] }}">
                                            {{ $folder['name'] }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono">
                                            <span class="text-emerald-300 font-semibold">{{ $folder['count'] }} file</span>
                                            <span class="text-slate-600">&bull;</span>
                                            <span class="text-slate-400">{{ $folder['total_size_label'] }}</span>
                                        </div>
                                        @if (! empty($folder['types']))
                                            <div class="flex flex-wrap gap-1 pt-0.5">
                                                @foreach (array_slice($folder['types'], 0, 3) as $ftype)
                                                    <span class="px-1.5 py-0.5 rounded bg-slate-900 border border-slate-700/80 text-[10px] font-mono text-yellow-300/90">{{ $ftype }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @elseif ($folders->isNotEmpty())
            <section id="module-folders-section" class="p-5 sm:p-6 rounded-2xl sal-card space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-yellow-400/15">
                    <h2 class="text-sm sm:text-base font-bold text-yellow-300 font-mono uppercase tracking-wider">
                        Folder Materi &mdash; {{ $selectedBidang }} ({{ $folders->count() }} Folder)
                    </h2>
                    <span class="text-xs text-slate-400">Klik folder untuk membuka seluruh materinya</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                    @foreach ($folders as $folder)
                        <a
                            href="{{ route('modules.index', ['bidang' => $selectedBidang, 'folder' => $folder['name']]) }}"
                            class="group p-4 rounded-xl bg-slate-950/80 border border-emerald-500/20 hover:border-yellow-400/65 hover:bg-emerald-950/40 transition flex items-start gap-3.5"
                        >
                            <div class="w-11 h-11 rounded-xl bg-yellow-400/15 border border-yellow-400/40 flex items-center justify-center text-yellow-300 shrink-0 group-hover:scale-105 transition-transform">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="text-sm font-bold text-slate-100 group-hover:text-yellow-300 transition line-clamp-2 leading-snug min-h-[2.4rem]" title="{{ $folder['name'] }}">
                                    {{ $folder['name'] }}
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono">
                                    <span class="text-emerald-300 font-semibold">{{ $folder['count'] }} file</span>
                                    <span class="text-slate-600">&bull;</span>
                                    <span class="text-slate-400">{{ $folder['total_size_label'] }}</span>
                                </div>
                                @if (! empty($folder['types']))
                                    <div class="flex flex-wrap gap-1 pt-0.5">
                                        @foreach (array_slice($folder['types'], 0, 3) as $ftype)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-900 border border-slate-700/80 text-[10px] font-mono text-yellow-300/90">{{ $ftype }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @elseif ($subfolders->isNotEmpty())
            <section id="module-folders-section" class="p-5 sm:p-6 rounded-2xl sal-card space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-yellow-400/15">
                    <h2 class="text-sm sm:text-base font-bold text-yellow-300 font-mono uppercase tracking-wider">
                        Sub-Folder &mdash; {{ $selectedFolder }} ({{ $subfolders->count() }} Sub-Folder)
                    </h2>
                    <span class="text-xs text-slate-400">Klik sub-folder untuk membuka daftar materinya</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                    @foreach ($subfolders as $sub)
                        <a
                            href="{{ route('modules.index', array_filter(['bidang' => $selectedBidang, 'folder' => $selectedFolder, 'subfolder' => $sub['name']])) }}"
                            class="group p-4 rounded-xl bg-slate-950/80 border border-emerald-500/20 hover:border-yellow-400/65 hover:bg-emerald-950/40 transition flex items-start gap-3.5"
                        >
                            <div class="w-11 h-11 rounded-xl bg-yellow-400/15 border border-yellow-400/40 flex items-center justify-center text-yellow-300 shrink-0 group-hover:scale-105 transition-transform">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="text-sm font-bold text-slate-100 group-hover:text-yellow-300 transition line-clamp-2 leading-snug min-h-[2.4rem]" title="{{ $sub['name'] }}">
                                    {{ $sub['name'] }}
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono">
                                    <span class="text-emerald-300 font-semibold">{{ $sub['count'] }} file</span>
                                    <span class="text-slate-600">&bull;</span>
                                    <span class="text-slate-400">{{ $sub['total_size_label'] }}</span>
                                </div>
                                @if (! empty($sub['types']))
                                    <div class="flex flex-wrap gap-1 pt-0.5">
                                        @foreach (array_slice($sub['types'], 0, 3) as $ftype)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-900 border border-slate-700/80 text-[10px] font-mono text-yellow-300/90">{{ $ftype }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @php
            $hasFolderSections = ($selectedBidang === '' && $foldersByBidang->isNotEmpty()) || $folders->isNotEmpty() || $subfolders->isNotEmpty();
            $showResultsSection = $modules->isNotEmpty() || $selectedSubfolder !== '' || $isFiltering || ! $hasFolderSections;
            if ($selectedSubfolder !== '') {
                $resultsHeading = 'Isi Sub-Folder: '.$selectedSubfolder;
            } elseif ($selectedFolder !== '' && $subfolders->isNotEmpty()) {
                $resultsHeading = 'File Utama di Folder: '.$selectedFolder;
            } elseif ($selectedFolder !== '') {
                $resultsHeading = 'Isi Folder: '.($selectedFolder === '__umum__' ? 'File Umum (Tanpa Folder)' : $selectedFolder);
            } elseif ($isFiltering) {
                $resultsHeading = 'Hasil Pencarian / Filter';
            } else {
                $resultsHeading = 'Dokumen Umum & Peraturan (Tanpa Folder)';
            }
        @endphp

        <div id="module-results-wrapper" class="space-y-4 {{ $showResultsSection ? '' : 'hidden' }}">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <h2 id="module-results-heading" class="text-sm sm:text-base font-bold text-slate-100">
                        {{ $resultsHeading }}
                    </h2>
                    <span id="module-results-subcount" class="px-2.5 py-0.5 rounded-full bg-slate-900 border border-slate-700 font-mono text-[11px] text-emerald-300">
                        {{ $modules->total() }} file
                    </span>
                </div>

                {{-- Toggle Tampilan Kartu / Daftar --}}
                <div class="inline-flex items-center p-1 rounded-xl bg-slate-950 border border-slate-700/80 text-xs font-bold" role="group" aria-label="Pilih tampilan daftar materi">
                    <button
                        type="button"
                        id="btn-view-grid"
                        onclick="setModuleViewMode('grid')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500/25 text-yellow-300 border border-yellow-400/40 cursor-pointer transition"
                    >
                        <span aria-hidden="true">&#x25A6;</span>
                        <span>Kartu</span>
                    </button>
                    <button
                        type="button"
                        id="btn-view-list"
                        onclick="setModuleViewMode('list')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-slate-400 hover:text-slate-100 border border-transparent cursor-pointer transition"
                    >
                        <span aria-hidden="true">&#x2630;</span>
                        <span>Daftar</span>
                    </button>
                </div>
            </div>

            <section id="module-results-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse ($modules as $mod)
                    <article class="module-card p-5 rounded-2xl sal-card flex flex-col justify-between gap-4">
                        <div class="module-card-body space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 font-mono text-[11px] font-semibold text-emerald-300 shrink-0">
                                        {{ $mod->bidang ?? 'Den Bang' }}
                                    </span>
                                    @if ($mod->folder_name)
                                        <a href="{{ route('modules.index', ['bidang' => $mod->bidang ?? 'Den Bang', 'folder' => $mod->folder_name]) }}" class="px-2 py-0.5 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono text-[10px] font-semibold text-yellow-300 hover:bg-yellow-400/25 truncate max-w-[165px]">
                                            📁 {{ $mod->folder_name }}
                                        </a>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($mod->visibility === \App\Models\LearningModule::VISIBILITY_ROOM_ONLY)
                                        <span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/35 font-mono text-[10px] text-amber-300">KHUSUS RUANG</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono text-[10px] text-yellow-300 uppercase">
                                        {{ strtoupper($mod->file_type) }} &bull; {{ $mod->formattedFileSize() }}
                                    </span>
                                </div>
                            </div>

                            @php
                                $displayTitle = $selectedSubfolder !== ''
                                    ? (preg_replace('/^\[[^\]]+\]\s+/u', '', $mod->title) ?? $mod->title)
                                    : $mod->title;
                            @endphp
                            <h2 class="module-title text-base font-bold text-slate-50 leading-snug line-clamp-2 min-h-[2.75rem]">
                                <a href="{{ route('modules.show', $mod) }}" class="hover:text-yellow-300 transition">{{ $displayTitle }}</a>
                            </h2>

                            <p class="module-summary text-xs text-slate-300/90 leading-relaxed line-clamp-2 min-h-[2.25rem]">
                                {{ $mod->summary ?: (\Illuminate\Support\Str::limit((string) $mod->description, 140) ?: 'Dokumen resmi '.($mod->bidang ?? 'Satuan Bantek').'.') }}
                            </p>
                        </div>

                        <div class="module-card-footer pt-3.5 border-t border-yellow-400/15 space-y-3">
                            <div class="module-meta-col space-y-1">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-slate-400">
                                    <span>{{ $mod->room ? $mod->room->name : 'Lintas Satuan Bantek' }}</span>
                                    <span>{{ $mod->download_count }} unduhan</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-slate-400/90">
                                    <span class="inline-flex items-center gap-1.5 text-emerald-300/90" title="Waktu modul ditambahkan">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"/>
                                            <polyline points="12 6 12 12 16 14"/>
                                        </svg>
                                        <span>{{ $mod->created_at?->timezone('Asia/Jakarta')->format('d M Y • H:i') }} WIB</span>
                                    </span>
                                    <span class="text-slate-500">{{ $mod->created_at?->timezone('Asia/Jakarta')->diffForHumans() }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <a href="{{ route('modules.show', $mod) }}" class="flex-1 py-2 px-3 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-300 font-bold text-xs text-center whitespace-nowrap transition">
                                    Detail &amp; Pratinjau
                                </a>
                                <a href="{{ route('modules.download', $mod) }}" class="py-2 px-3.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-slate-950 font-extrabold text-xs whitespace-nowrap transition">
                                    Unduh
                                </a>
                                @if ($mod->canBeManagedBy(auth()->user()))
                                    <form
                                        method="POST"
                                        action="{{ route('modules.destroy', $mod) }}"
                                        onsubmit="return confirm('Yakin ingin menghapus modul ini?')"
                                        class="shrink-0"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_to" value="back">
                                        <button
                                            type="submit"
                                            title="Hapus Modul"
                                            aria-label="Hapus Modul {{ $mod->title }}"
                                            class="p-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/40 text-rose-300 hover:text-rose-200 transition cursor-pointer flex items-center justify-center"
                                        >
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                                <line x1="10" x2="10" y1="11" y2="17"/>
                                                <line x1="14" x2="14" y1="11" y2="17"/>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full p-10 rounded-2xl sal-card text-center space-y-2">
                        <div class="text-sm font-semibold text-slate-200">Tidak ada modul pembelajaran pada pilihan ini.</div>
                        <p class="text-xs text-slate-400">Pilih bidang lain, ubah kata kunci pencarian, atau unggah materi baru di Kelola Modul.</p>
                    </div>
                @endforelse
            </section>
        </div>

        @if ($modules->hasPages())
            <div id="module-pagination" class="pt-2">
                {{ $modules->links() }}
            </div>
        @endif
    </main>

    <script>
        function setModuleViewMode(mode) {
            const grid = document.getElementById('module-results-grid');
            const btnGrid = document.getElementById('btn-view-grid');
            const btnList = document.getElementById('btn-view-list');
            if (!grid || !btnGrid || !btnList) return;

            const isList = mode === 'list';
            grid.classList.toggle('is-list-mode', isList);

            btnGrid.className = isList
                ? 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-slate-400 hover:text-slate-100 border border-transparent cursor-pointer transition'
                : 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500/25 text-yellow-300 border border-yellow-400/40 cursor-pointer transition';

            btnList.className = isList
                ? 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500/25 text-yellow-300 border border-yellow-400/40 cursor-pointer transition'
                : 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-slate-400 hover:text-slate-100 border border-transparent cursor-pointer transition';

            try {
                localStorage.setItem('bantek_modul_view_mode', isList ? 'list' : 'grid');
            } catch (_) {}
        }

        (function initModuleViewMode() {
            try {
                const saved = localStorage.getItem('bantek_modul_view_mode');
                if (saved === 'list') {
                    setModuleViewMode('list');
                }
            } catch (_) {}
        })();

        (function initModuleLiveGridSearch() {
            const input = document.getElementById('module-live-search-input');
            const wrapper = document.getElementById('module-results-wrapper');
            const grid = document.getElementById('module-results-grid');
            const headingEl = document.getElementById('module-results-heading');
            const subcountEl = document.getElementById('module-results-subcount');
            const countBadge = document.getElementById('module-count-badge');
            const foldersSection = document.getElementById('module-folders-section');
            const pagination = document.getElementById('module-pagination');
            const form = input ? input.closest('form') : null;
            if (!input || !grid || !countBadge || !wrapper) return;

            const searchEndpoint = @json(route('modules.search'));
            const activeBidang = @json($selectedBidang);
            const initialGridHtml = grid.innerHTML;
            const initialBadgeText = countBadge.textContent;
            const initialHeadingText = headingEl ? headingEl.textContent : '';
            const initialSubcountText = subcountEl ? subcountEl.textContent : '';
            const initialWrapperHidden = wrapper.classList.contains('hidden');
            let timer = null;
            let controller = null;

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function renderModuleCard(item) {
                const folderBadge = item.folder_name && item.folder_url
                    ? `<a href="${escapeHtml(item.folder_url)}" class="px-2 py-0.5 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono text-[10px] font-semibold text-yellow-300 hover:bg-yellow-400/25 truncate max-w-[165px]">📁 ${escapeHtml(item.folder_name)}</a>`
                    : '';
                const roomOnlyBadge = item.visibility === 'room_only'
                    ? '<span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/35 font-mono text-[10px] text-amber-300">KHUSUS RUANG</span>'
                    : '';
                const summaryText = item.summary && item.summary.trim() !== ''
                    ? item.summary
                    : `Dokumen resmi ${item.bidang || 'Satuan Bantek'}.`;

                return `
                    <article class="module-card p-5 rounded-2xl sal-card flex flex-col justify-between gap-4">
                        <div class="module-card-body space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 font-mono text-[11px] font-semibold text-emerald-300 shrink-0">
                                        ${escapeHtml(item.bidang)}
                                    </span>
                                    ${folderBadge}
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    ${roomOnlyBadge}
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono text-[10px] text-yellow-300 uppercase">
                                        ${escapeHtml(item.file_type)} &bull; ${escapeHtml(item.file_size)}
                                    </span>
                                </div>
                            </div>
                            <h2 class="module-title text-base font-bold text-slate-50 leading-snug line-clamp-2 min-h-[2.75rem]">
                                <a href="${escapeHtml(item.show_url)}" class="hover:text-yellow-300 transition">${escapeHtml(item.title)}</a>
                            </h2>
                            <p class="module-summary text-xs text-slate-300/90 leading-relaxed line-clamp-2 min-h-[2.25rem]">
                                ${escapeHtml(summaryText)}
                            </p>
                        </div>
                        <div class="module-card-footer pt-3.5 border-t border-yellow-400/15 space-y-3">
                            <div class="module-meta-col space-y-1">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-slate-400">
                                    <span>${escapeHtml(item.room_name)}</span>
                                    <span>${item.download_count} unduhan</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-emerald-300/90">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"/>
                                            <polyline points="12 6 12 12 16 14"/>
                                        </svg>
                                        <span>${escapeHtml(item.created_at_label)}</span>
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="${escapeHtml(item.show_url)}" class="flex-1 py-2 px-3 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-300 font-bold text-xs text-center whitespace-nowrap transition">
                                    Detail &amp; Pratinjau
                                </a>
                                <a href="${escapeHtml(item.download_url)}" class="py-2 px-3.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-slate-950 font-extrabold text-xs whitespace-nowrap transition">
                                    Unduh
                                </a>
                            </div>
                        </div>
                    </article>
                `;
            }

            function restoreInitialState() {
                if (controller) controller.abort();
                if (foldersSection) foldersSection.classList.remove('hidden');
                if (pagination) pagination.classList.remove('hidden');
                wrapper.classList.toggle('hidden', initialWrapperHidden);
                if (headingEl) headingEl.textContent = initialHeadingText;
                if (subcountEl) subcountEl.textContent = initialSubcountText;
                grid.innerHTML = initialGridHtml;
                countBadge.textContent = initialBadgeText;
            }

            async function runLiveFilter(q) {
                if (controller) controller.abort();
                controller = new AbortController();

                if (foldersSection) foldersSection.classList.add('hidden');
                if (pagination) pagination.classList.add('hidden');
                wrapper.classList.remove('hidden');
                if (headingEl) headingEl.textContent = `Hasil Pencarian: "${q}"`;
                if (subcountEl) subcountEl.textContent = 'Mencari...';
                countBadge.textContent = 'Mencari...';

                try {
                    const params = new URLSearchParams({ q });
                    if (activeBidang) params.set('bidang', activeBidang);
                    if (form) {
                        const fmt = form.querySelector('select[name="format"]')?.value || '';
                        const cat = form.querySelector('select[name="category"]')?.value || '';
                        const rm = form.querySelector('select[name="room"]')?.value || '';
                        if (fmt) params.set('format', fmt);
                        if (cat) params.set('category', cat);
                        if (rm) params.set('room', rm);
                    }

                    const res = await fetch(`${searchEndpoint}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: controller.signal,
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();

                    countBadge.textContent = `${data.total} Materi Ditemukan`;
                    if (subcountEl) subcountEl.textContent = `${data.total} file`;

                    if (!data.items || data.items.length === 0) {
                        grid.innerHTML = `
                            <div class="col-span-full p-10 rounded-2xl sal-card text-center space-y-2">
                                <div class="text-sm font-semibold text-slate-200">Tidak ada materi yang cocok dengan "${escapeHtml(q)}".</div>
                                <p class="text-xs text-slate-400">Coba kata kunci lain (misal: DF, STW, Drone, Cellebrite, Peraturan).</p>
                            </div>
                        `;
                        return;
                    }

                    grid.innerHTML = data.items.map(renderModuleCard).join('');
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                }
            }

            input.addEventListener('input', () => {
                const q = input.value.trim();
                clearTimeout(timer);
                if (q.length === 0) {
                    restoreInitialState();
                    return;
                }
                timer = setTimeout(() => runLiveFilter(q), 180);
            });
        })();
    </script>
</body>
</html>
