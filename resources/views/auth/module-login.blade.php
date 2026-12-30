<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Khusus Modul Pembelajaran — Satuan Bantek Pasgegana</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800;900&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(circle at 50% 20%, #052e20 0%, #031911 48%, #020c09 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        .font-prestige {
            font-family: 'Cinzel', Georgia, serif;
        }
        .font-mono-hud {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
        }
        .module-grid-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(to right, rgba(250, 204, 21, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(16, 185, 129, 0.05) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: radial-gradient(circle at 50% 35%, black 20%, transparent 85%);
            -webkit-mask-image: radial-gradient(circle at 50% 35%, black 20%, transparent 85%);
        }
        @keyframes softFadeRise {
            0% { opacity: 0; transform: translate3d(0, 20px, 0) scale3d(0.985, 0.985, 1); filter: blur(3px); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale3d(1, 1, 1); filter: blur(0px); }
        }
        @keyframes gentleLogoFloat {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0, -5px, 0); }
        }
        .soft-enter-1 { animation: softFadeRise 0.72s cubic-bezier(0.16, 1, 0.3, 1) both; }
        .soft-enter-2 { animation: softFadeRise 0.78s cubic-bezier(0.16, 1, 0.3, 1) 0.12s both; }
        .gentle-logo { animation: gentleLogoFloat 6.5s ease-in-out infinite; will-change: transform; }
        @media (prefers-reduced-motion: reduce) {
            .soft-enter-1, .soft-enter-2, .gentle-logo { animation: none; }
        }
    </style>
</head>
<body class="text-slate-100 antialiased selection:bg-amber-400/25 selection:text-amber-200 relative">
    <div class="module-grid-bg" aria-hidden="true"></div>

    <main class="relative z-10 min-h-screen w-full flex flex-col items-center justify-center px-4 py-10">
        <header class="soft-enter-1 w-full max-w-lg flex flex-col items-center text-center mb-6 space-y-2.5">
            <img
                src="{{ asset('assets/images/logo-satuan.png') }}"
                alt="Logo Satya Acitya Lokatara"
                class="gentle-logo w-24 h-24 sm:w-28 sm:h-28 object-contain drop-shadow-[0_12px_28px_rgba(0,0,0,0.75)]"
            >
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono-hud text-[11px] font-bold text-yellow-300 uppercase tracking-wider">
                AKSES TERBATAS &bull; KHUSUS MENU MODUL
            </span>
            <h1 class="font-prestige text-xl sm:text-2xl font-extrabold text-white tracking-wider uppercase">
                Login Pustaka Modul Bantek
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 max-w-md leading-relaxed">
                Hanya personel terautentikasi yang dapat membuka pratinjau dan mengunduh file modul pembelajaran Satuan Bantek.
            </p>
        </header>

        <section class="soft-enter-2 relative max-w-md w-full bg-[#061812]/90 backdrop-blur-md border border-amber-400/30 rounded-2xl shadow-[0_24px_64px_rgba(0,0,0,0.72)] overflow-hidden transition-shadow duration-500 hover:shadow-[0_28px_72px_rgba(0,0,0,0.78),0_0_28px_rgba(16,185,129,0.14)]">
            <div class="h-[2.5px] w-full bg-gradient-to-r from-emerald-500 via-amber-400 to-emerald-500"></div>

            <div class="px-6 py-3 border-b border-amber-400/15 bg-black/25 flex items-center justify-between gap-2 text-[11px] font-mono-hud">
                <div class="inline-flex items-center gap-2 text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Verifikasi Personel SDM</span>
                </div>
                <span class="text-amber-300/95">KHUSUS MODUL</span>
            </div>

            <div class="p-6 sm:p-7 space-y-4">
                <div class="p-3.5 rounded-xl bg-emerald-950/70 border border-emerald-400/30 text-xs text-slate-200 space-y-1.5 leading-relaxed">
                    <div class="font-bold text-emerald-300">Panduan Login Personel Satuan Bantek:</div>
                    <div>&bull; <strong class="text-yellow-300">Username:</strong> Nama Lengkap sesuai data personel SDM</div>
                    <div>&bull; <strong class="text-yellow-300">Kata Sandi:</strong> NRP personel bersangkutan</div>
                    <div class="text-[11px] text-slate-400 pt-0.5">
                        Akun ini bersifat khusus dan hanya dapat digunakan untuk mengakses serta mengunduh dokumen di Menu Modul.
                    </div>
                </div>

                @if (session('status'))
                    <div class="p-3 rounded-xl bg-emerald-950/70 border border-emerald-400/40 text-emerald-200 text-xs">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-3 rounded-xl bg-rose-950/75 border border-rose-500/45 text-rose-200 text-xs leading-relaxed">
                        @error('username')
                            {{ $message }}
                        @else
                            {{ $errors->first() }}
                        @enderror
                    </div>
                @endif

                <form method="POST" action="{{ route('modules.login.attempt') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="module-username" class="block text-xs font-semibold text-slate-300 mb-1.5 tracking-wide">
                            Nama Lengkap (Username)
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-amber-400/75">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <input
                                id="module-username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Contoh: HERYANTO atau IMAM SUHADI, S.I.K."
                                class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-[#03110c]/90 border border-emerald-500/25 text-slate-100 placeholder-slate-500 text-sm focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400/70 transition"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="module-password" class="block text-xs font-semibold text-slate-300 mb-1.5 tracking-wide">
                            NRP (Kata Sandi)
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-amber-400/75">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input
                                id="module-password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan nomor NRP Anda"
                                class="w-full pl-10 pr-11 py-2.5 rounded-xl bg-[#03110c]/90 border border-emerald-500/25 text-slate-100 placeholder-slate-500 font-mono-hud text-sm focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400/70 transition"
                            >
                            <button
                                type="button"
                                id="toggle-module-password"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-amber-300 transition cursor-pointer"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                            >
                                <svg id="mod-eye-open" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="mod-eye-closed" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                    <line x1="2" x2="22" y1="2" y2="22"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-300/90 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="w-4 h-4 rounded border-emerald-500/40 bg-[#03110c] text-amber-400 focus:ring-amber-400/60 focus:ring-offset-0"
                        >
                        <span>Ingat sesi modul di perangkat ini</span>
                    </label>

                    <button
                        type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-emerald-500 to-amber-500 hover:from-emerald-500 hover:via-emerald-400 hover:to-amber-400 text-[#02140d] font-extrabold text-sm tracking-wide shadow-[0_8px_24px_rgba(16,185,129,0.28)] transition duration-200 cursor-pointer"
                    >
                        Masuk ke Pustaka Modul
                    </button>
                </form>

                <div class="pt-3 border-t border-amber-400/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                    <a href="{{ route('home') }}" class="font-semibold text-emerald-300 hover:text-yellow-300 transition">
                        &larr; Kembali ke Profil Satuan
                    </a>
                    <a href="{{ route('login') }}" class="font-semibold text-slate-400 hover:text-yellow-300 transition">
                        Login Sistem Ruangan &rarr;
                    </a>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const pwdInput = document.getElementById('module-password');
            const toggleBtn = document.getElementById('toggle-module-password');
            const eyeOpen = document.getElementById('mod-eye-open');
            const eyeClosed = document.getElementById('mod-eye-closed');
            if (toggleBtn && pwdInput) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = pwdInput.type === 'password';
                    pwdInput.type = isHidden ? 'text' : 'password';
                    eyeOpen.classList.toggle('hidden', isHidden);
                    eyeClosed.classList.toggle('hidden', !isHidden);
                });
            }
        })();
    </script>
</body>
</html>
