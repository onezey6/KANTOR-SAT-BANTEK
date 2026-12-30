@php
    /** @var \App\Models\Room $room */
    $room = $room ?? $currentRoom;
    $rawSpecialMenus = config("room_menus.{$room->slug}", []);
    $authUser = auth()->user();
    $specialMenus = collect($rawSpecialMenus)->filter(function (array $menu) use ($room, $authUser): bool {
        if ($room->slug !== 'logistik' || empty($menu['roles']) || $authUser->isSuperAdmin()) {
            return true;
        }
        $effectiveRole = $authUser->effectiveLogistikRole()?->value;
        return $effectiveRole !== null && in_array($effectiveRole, $menu['roles'], true);
    })->values()->all();
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $room->name }} — Sistem Komando Kantor</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-slate-950/80 backdrop-blur-xs hidden lg:hidden" onclick="toggleRoomSidebar(false)"></div>

    <aside
        id="room-sidebar"
        class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900/92 backdrop-blur-md border-r border-yellow-400/20 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out"
    >
        <div class="h-1 w-full sal-split-bar shrink-0"></div>
        <div class="p-4 border-b border-yellow-400/15 flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <img
                    src="{{ asset('assets/images/logo-satuan.png') }}"
                    alt="Logo Satya Acitya Lokatara"
                    class="w-10 h-10 object-contain shrink-0 drop-shadow-[0_0_10px_rgba(250,204,21,0.28)]"
                >
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-yellow-400">{{ $room->code }}</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    </div>
                    <div class="text-sm font-bold text-slate-50 truncate">{{ $room->name }}</div>
                </div>
            </div>
            <button type="button" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-100 hover:bg-slate-800" onclick="toggleRoomSidebar(false)" aria-label="Tutup menu">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        @if (auth()->user()->isSuperAdmin())
            <div class="p-3 border-b border-yellow-400/15 bg-slate-950/50">
                <a
                    href="{{ route('super-admin.portal') }}"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-yellow-400/15 hover:bg-yellow-400 text-yellow-300 hover:text-slate-950 border border-yellow-400/35 text-xs font-bold transition"
                >
                    <span>&larr; Ganti Ruangan (Portal)</span>
                </a>
            </div>
        @endif

        <nav class="flex-1 overflow-y-auto p-3 space-y-6">
            <div>
                <div class="px-3 mb-2 text-xs font-semibold text-slate-400">Menu Utama</div>
                <ul class="space-y-1">
                    @php
                        $coreMenus = [
                            [
                                'label' => 'Dashboard Ruangan',
                                'route' => 'rooms.dashboard',
                                'active' => request()->routeIs('rooms.dashboard'),
                                'icon' => 'shield',
                            ],
                            [
                                'label' => 'Arsip Digital',
                                'route' => 'rooms.documents.index',
                                'active' => request()->routeIs('rooms.documents.*'),
                                'icon' => 'folder-lock',
                            ],
                            [
                                'label' => 'Kegiatan Ruangan',
                                'route' => 'rooms.activities.index',
                                'active' => request()->routeIs('rooms.activities.*'),
                                'icon' => 'calendar-check',
                            ],
                            [
                                'label' => 'Anggota Ruangan',
                                'route' => 'rooms.personnel.index',
                                'active' => request()->routeIs('rooms.personnel.*'),
                                'icon' => 'users',
                            ],
                            [
                                'label' => 'Import Excel / Word',
                                'route' => 'rooms.import.index',
                                'active' => request()->routeIs('rooms.import.*'),
                                'icon' => 'file-spreadsheet',
                            ],
                        ];
                    @endphp
                    @foreach ($coreMenus as $item)
                        <li>
                            <a
                                href="{{ route($item['route'], $room->slug) }}"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-slate-950/90 text-yellow-400 border-l-2 border-yellow-400 shadow-sm' : 'text-slate-300 hover:bg-slate-800/70 hover:text-slate-100' }}"
                            >
                                <x-room-icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <a
                            href="{{ route('modules.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('modules.*') ? 'bg-slate-950/90 text-yellow-400 border-l-2 border-yellow-400 shadow-sm' : 'text-slate-300 hover:bg-slate-800/70 hover:text-slate-100' }}"
                        >
                            <x-room-icon name="book-open" class="w-4 h-4 shrink-0" />
                            <span>Modul Pembelajaran</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('home') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/70 hover:text-yellow-300 transition"
                        >
                            <x-room-icon name="building" class="w-4 h-4 shrink-0" />
                            <span>Profil Satuan Bantek</span>
                        </a>
                    </li>
                </ul>
            </div>

            @if (count($specialMenus) > 0)
                @php
                    $hasGroups = collect($specialMenus)->contains(fn ($m) => ! empty($m['group']));
                    $groupedMenus = $hasGroups
                        ? collect($specialMenus)->groupBy(fn ($m) => $m['group'] ?? 'Lainnya')
                        : collect(['Menu Khusus ' . $room->code => collect($specialMenus)]);
                @endphp
                <div class="space-y-2.5">
                    <div class="px-3 flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400">Menu Khusus {{ $room->code }}</span>
                        <span class="font-mono text-[11px] text-emerald-400">{{ count($specialMenus) }} modul</span>
                    </div>

                    @if ($hasGroups)
                        <div class="space-y-2">
                            @foreach ($groupedMenus as $groupName => $groupItems)
                                @php
                                    $groupHasActive = $groupItems->contains(function ($menu) {
                                        $menuUrl = route($menu['route'], $menu['params'] ?? []);
                                        if (isset($menu['params']['module'])) {
                                            return request()->route('module') === $menu['params']['module'];
                                        }
                                        return url()->current() === $menuUrl || request()->routeIs(str_replace('.index', '.*', $menu['route']));
                                    });
                                    $openByDefault = $groupHasActive || ($loop->first && ! $specialMenusHasActive = collect($specialMenus)->contains(function ($m) {
                                        $u = route($m['route'], $m['params'] ?? []);
                                        return url()->current() === $u || request()->routeIs(str_replace('.index', '.*', $m['route']));
                                    }));
                                @endphp
                                <details class="group rounded-xl bg-slate-950/45 border border-yellow-400/15 overflow-hidden" @if($openByDefault) open @endif>
                                    <summary class="flex items-center justify-between px-3 py-2.5 cursor-pointer select-none text-xs font-bold uppercase tracking-wider {{ $groupHasActive ? 'text-yellow-400 bg-yellow-400/10' : 'text-slate-300 hover:bg-slate-800/50' }}">
                                        <span>{{ $groupName }}</span>
                                        <span class="flex items-center gap-1.5">
                                            <span class="font-mono text-[10px] text-emerald-400">{{ $groupItems->count() }}</span>
                                            <svg class="w-3.5 h-3.5 transition-transform group-open:rotate-180 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                        </span>
                                    </summary>
                                    <ul class="p-1.5 space-y-0.5 border-t border-yellow-400/10">
                                        @foreach ($groupItems as $menu)
                                            @php
                                                $menuUrl = route($menu['route'], $menu['params'] ?? []);
                                                $isCurrentUrl = url()->current() === $menuUrl || request()->routeIs(str_replace('.index', '.*', $menu['route']));
                                                if (isset($menu['params']['module'])) {
                                                    $isCurrentUrl = request()->route('module') === $menu['params']['module'];
                                                }
                                            @endphp
                                            <li>
                                                <a
                                                    href="{{ $menuUrl }}"
                                                    class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-[13px] font-medium transition {{ $isCurrentUrl ? 'bg-slate-900 text-yellow-400 border-l-2 border-yellow-400 shadow-sm' : 'text-slate-300 hover:bg-slate-800/70 hover:text-slate-100' }}"
                                                >
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <x-room-icon :name="$menu['icon'] ?? 'shield'" class="w-3.5 h-3.5 shrink-0" />
                                                        <span class="truncate">{{ $menu['label'] }}</span>
                                                    </span>
                                                    @if (!empty($menu['badge']))
                                                        <span class="px-1.5 py-0.5 rounded bg-slate-950 border border-yellow-400/20 font-mono text-[10px] text-emerald-400 shrink-0">{{ $menu['badge'] }}</span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endforeach
                        </div>
                    @else
                        <ul class="space-y-1">
                            @foreach ($specialMenus as $menu)
                                @php
                                    $menuUrl = route($menu['route'], $menu['params'] ?? []);
                                    $isCurrentUrl = url()->current() === $menuUrl || request()->routeIs(str_replace('.index', '.*', $menu['route']));
                                    if (isset($menu['params']['module'])) {
                                        $isCurrentUrl = request()->route('module') === $menu['params']['module'];
                                    }
                                @endphp
                                <li>
                                    <a
                                        href="{{ $menuUrl }}"
                                        class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $isCurrentUrl ? 'bg-slate-950/90 text-yellow-400 border-l-2 border-yellow-400 shadow-sm' : 'text-slate-300 hover:bg-slate-800/70 hover:text-slate-100' }}"
                                    >
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <x-room-icon :name="$menu['icon'] ?? 'shield'" class="w-4 h-4 shrink-0" />
                                            <span class="truncate">{{ $menu['label'] }}</span>
                                        </span>
                                        @if (!empty($menu['badge']))
                                            <span class="px-1.5 py-0.5 rounded-md bg-slate-950 border border-yellow-400/20 font-mono text-[10px] text-emerald-400 shrink-0">{{ $menu['badge'] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </nav>

        <div class="p-4 border-t border-yellow-400/15 bg-slate-950/70">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-100 truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] font-mono text-yellow-400 truncate">{{ auth()->user()->username }} &bull; {{ auth()->user()->role }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/40 text-xs text-slate-300 hover:text-rose-300 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-72 min-h-screen flex flex-col relative z-10">
        <header class="sticky top-0 z-30 h-16 bg-slate-950/85 backdrop-blur-md border-b border-yellow-400/15 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    onclick="toggleRoomSidebar(true)"
                    class="lg:hidden p-2 rounded-xl bg-slate-900 border border-yellow-400/25 text-slate-300 hover:text-yellow-400"
                    aria-label="Buka navigasi ruangan"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="min-w-0">
                    <div class="text-sm sm:text-base font-bold text-slate-50 truncate">{{ $header ?? $room->name }}</div>
                    <div class="text-xs text-slate-400 truncate">{{ $subheader ?? ($room->description ?? 'Konsol Operasional Terisolasi') }}</div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-900/90 border border-emerald-400/30 text-xs font-mono text-emerald-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    {{ $room->code }} TERISOLASI
                </span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-10 space-y-6">
            @if (session('status'))
                <div class="p-4 rounded-2xl bg-emerald-950/60 border border-emerald-400/40 text-emerald-300 text-sm flex items-center justify-between gap-3 backdrop-blur-sm">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-950/60 border border-rose-400/40 text-rose-300 text-sm space-y-1 backdrop-blur-sm">
                    <div class="font-semibold">Periksa kembali data masukan Anda:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <script>
        function toggleRoomSidebar(open) {
            const sidebar = document.getElementById('room-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                toggleRoomSidebar(false);
            }
        });
    </script>
</body>
</html>
