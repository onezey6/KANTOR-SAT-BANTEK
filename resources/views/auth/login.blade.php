<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Autentikasi Komando' }} — Sistem Komando Kantor</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800;900&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(circle at 50% 24%, #04261a 0%, #031911 45%, #020d09 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Subtle Emerald Prestige Grid Overlay */
        .prestige-grid {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(to right, rgba(250, 204, 21, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(16, 185, 129, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
            mask-image: radial-gradient(circle at 50% 35%, black 25%, transparent 85%);
            -webkit-mask-image: radial-gradient(circle at 50% 35%, black 25%, transparent 85%);
        }

        /* Volumetric Diagonal Light Beams (Emerald Top-Left & Gold Top-Right) */
        .volumetric-beams {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            overflow: hidden;
        }
        .beam-emerald {
            position: absolute;
            top: -22%;
            left: -18%;
            width: 72vw;
            max-width: 820px;
            height: 155vh;
            transform: rotate(-32deg);
            transform-origin: top left;
            background: linear-gradient(
                180deg,
                rgba(16, 185, 129, 0.34) 0%,
                rgba(52, 211, 153, 0.16) 36%,
                rgba(5, 150, 105, 0.05) 70%,
                transparent 100%
            );
            filter: blur(52px);
            opacity: 0.72;
            animation: beamSwayLeft 11s ease-in-out infinite alternate;
        }
        .beam-gold {
            position: absolute;
            top: -22%;
            right: -18%;
            width: 70vw;
            max-width: 800px;
            height: 155vh;
            transform: rotate(32deg);
            transform-origin: top right;
            background: linear-gradient(
                180deg,
                rgba(250, 204, 21, 0.30) 0%,
                rgba(253, 224, 71, 0.14) 36%,
                rgba(202, 138, 4, 0.045) 70%,
                transparent 100%
            );
            filter: blur(54px);
            opacity: 0.7;
            animation: beamSwayRight 13s ease-in-out infinite alternate;
        }
        @keyframes beamSwayLeft {
            0%   { transform: rotate(-34deg) translateX(0); opacity: 0.58; }
            100% { transform: rotate(-28deg) translateX(2.5%); opacity: 0.82; }
        }
        @keyframes beamSwayRight {
            0%   { transform: rotate(34deg) translateX(0); opacity: 0.56; }
            100% { transform: rotate(28deg) translateX(-2.5%); opacity: 0.8; }
        }
        #bg-dust-canvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 2;
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            .beam-emerald, .beam-gold { animation: none; }
        }

        /* Soft Green-Gold Ambient Glow Behind Logo */
        .logo-ambient-glow {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 300px;
            height: 300px;
            transform: translate(-50%, -50%);
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(234, 179, 8, 0.24) 0%, rgba(16, 185, 129, 0.20) 44%, transparent 72%);
            filter: blur(22px);
            pointer-events: none;
            z-index: 0;
        }

        /* Cinematic Gold Shimmer Typography */
        .font-prestige {
            font-family: 'Cinzel', Georgia, serif;
        }
        .font-mono-hud {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
        }

        .gold-shimmer-text {
            background: linear-gradient(
                100deg,
                #ca8a04 0%,
                #fef08a 24%,
                #ffffff 48%,
                #eab308 72%,
                #ca8a04 100%
            );
            background-size: 200% auto;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            animation: goldShimmer 5.2s linear infinite;
        }

        .title-reveal-1 {
            opacity: 0;
            animation: titleRevealMain 0.85s cubic-bezier(0.22, 1, 0.36, 1) 0.12s forwards, goldShimmer 5.2s linear infinite;
        }
        .title-reveal-2 {
            opacity: 0;
            animation: titleRevealMain 0.85s cubic-bezier(0.22, 1, 0.36, 1) 0.32s forwards, goldShimmer 5.2s linear 0.6s infinite;
        }
        .title-reveal-3 {
            opacity: 0;
            animation: titleRevealSub 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.55s forwards, goldShimmer 6s linear 1.2s infinite;
        }

        @keyframes titleRevealMain {
            0% {
                opacity: 0;
                transform: translateY(14px);
                letter-spacing: 0.04em;
            }
            100% {
                opacity: 1;
                transform: translateY(0);
                letter-spacing: 0.14em;
            }
        }
        @keyframes titleRevealSub {
            0% {
                opacity: 0;
                transform: translateY(14px);
                letter-spacing: 0.16em;
            }
            100% {
                opacity: 1;
                transform: translateY(0);
                letter-spacing: 0.32em;
            }
        }
        @keyframes goldShimmer {
            0% { background-position: 200% center; }
            100% { background-position: 0% center; }
        }

        /* Login Animation Overlays (Opsi 1 Berhasil + Gagal A Memberontak) */
        .login-rebel-shake {
            animation: loginRebelCard 0.65s cubic-bezier(.36,.07,.19,.97) both !important;
            border-color: rgba(239, 68, 68, 0.9) !important;
            box-shadow: 0 0 38px rgba(239, 68, 68, 0.45) !important;
        }
        @keyframes loginRebelCard {
            0%, 100% { transform: translateX(0) rotate(0); }
            12% { transform: translateX(-14px) rotate(-1.2deg); }
            24% { transform: translateX(14px) rotate(1.2deg); }
            36% { transform: translateX(-12px) rotate(-0.9deg); }
            48% { transform: translateX(10px) rotate(0.8deg); }
            62% { transform: translateX(-6px) rotate(-0.5deg); }
            78% { transform: translateX(5px) rotate(0.3deg); }
        }

        .anim-stage {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #020d09;
        }
        .anim-stage.active { display: flex; }

        #login-fx-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 25;
        }

        .roar-scene {
            position: absolute;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            z-index: 20;
            background: radial-gradient(circle at center, rgba(22, 163, 74, 0.26) 0%, #020d09 72%);
        }
        .roar-scene.show { display: flex; }
        .roar-scene.shake { animation: camShake 0.55s cubic-bezier(.36,.07,.19,.97) both; }

        .roar-logo-wrap {
            position: relative;
            width: 280px;
            height: 280px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .roar-rig {
            position: relative;
            width: 234px;
            aspect-ratio: 655 / 673;
            z-index: 4;
            opacity: 0;
            transform: scale(0.35);
            transform-origin: 55% 48%;
        }
        .roar-rig.enter { animation: pantherRoarReal 2.2s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
        .roar-logo { width: 100%; height: 100%; display: block; object-fit: contain; filter: drop-shadow(0 0 18px rgba(250, 204, 21, 0.4)); }

        .eye-flare {
            position: absolute;
            width: 22px;
            height: 9px;
            border-radius: 50%;
            background: radial-gradient(circle, #ffffff 0%, #fef08a 38%, rgba(250, 204, 21, 0) 76%);
            box-shadow: 0 0 14px 5px rgba(250, 204, 21, 0.95);
            z-index: 6;
            opacity: 0;
            pointer-events: none;
            mix-blend-mode: screen;
        }
        .eye-flare.left  { left: 52.9%; top: 30.5%; transform: translate(-50%, -50%) rotate(14deg); }
        .eye-flare.right { left: 69.4%; top: 31.5%; transform: translate(-50%, -50%) rotate(-10deg); width: 17px; height: 8px; }
        .eye-flare.ignite { animation: eyeIgnite 1.35s ease-out forwards; }
        .eye-flare.red-eye {
            background: radial-gradient(circle, #ffffff 0%, #ff4d4d 38%, rgba(239, 68, 68, 0) 76%);
            box-shadow: 0 0 18px 7px rgba(239, 68, 68, 1);
            opacity: 1;
            animation: redEyePulse 0.25s ease-in-out infinite alternate;
        }

        .mouth-wave {
            position: absolute;
            top: 50%; left: 56%;
            width: 44px; height: 44px;
            border-radius: 50%;
            transform: translate(-50%, -50%) scale(0.2);
            background: radial-gradient(circle, rgba(254, 240, 138, 0.9) 0%, rgba(250, 204, 21, 0.45) 35%, rgba(34, 197, 94, 0.25) 65%, transparent 75%);
            z-index: 5; opacity: 0; pointer-events: none;
        }
        .mouth-wave.blast { animation: mouthBlast 0.95s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .mouth-wave.m2.blast { animation-delay: 0.14s; }
        .mouth-wave.m3.blast { animation-delay: 0.28s; }

        .roar-ring { position: absolute; inset: 14px; border-radius: 50%; border: 3px solid #facc15; opacity: 0; z-index: 2; }
        .roar-ring.r2 { border-color: #22c55e; border-width: 4px; }
        .roar-ring.r3 { border-color: #fde047; border-style: dashed; }
        .roar-ring.r4 { border-color: rgba(255, 255, 255, 0.6); border-width: 2px; }
        .roar-ring.blast { animation: shockwave 1.15s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .roar-ring.r2.blast { animation-delay: 0.1s; }
        .roar-ring.r3.blast { animation-delay: 0.22s; }
        .roar-ring.r4.blast { animation-delay: 0.34s; }

        .roar-flash { position: absolute; inset: 0; background: radial-gradient(circle at center, rgba(250, 204, 21, 0.58), rgba(22, 163, 74, 0.18) 45%, transparent 70%); opacity: 0; pointer-events: none; z-index: 3; }
        .roar-flash.boom { animation: flashBoom 0.85s ease-out forwards; }

        .anim-caption { margin-top: 26px; text-align: center; z-index: 5; opacity: 0; transform: translateY(12px); transition: all 0.4s ease; }
        .anim-caption.show { opacity: 1; transform: translateY(0); }

        .fail-snarl-scene { position: absolute; inset: 0; display: none; align-items: center; justify-content: center; flex-direction: column; z-index: 30; background: radial-gradient(circle at center, rgba(220, 38, 38, 0.42) 0%, #090304 70%); }
        .fail-snarl-scene.show { display: flex; animation: sirenPulse 0.3s ease-in-out 6; }
        .fail-snarl-scene.shake-hard { animation: hardShake 0.7s cubic-bezier(.36,.07,.19,.97) both, sirenPulse 0.3s ease-in-out 6; }
        .fail-flash { position: absolute; inset: 0; background: radial-gradient(circle at center, rgba(239, 68, 68, 0.72), rgba(127, 29, 29, 0.35) 55%, #000 100%); opacity: 0; pointer-events: none; z-index: 3; }
        .fail-flash.boom { animation: flashBoom 0.75s ease-out forwards; }
        .fail-hud-frame { position: absolute; inset: 18px; border: 2px solid rgba(239, 68, 68, 0.65); border-radius: 18px; pointer-events: none; box-shadow: inset 0 0 60px rgba(220, 38, 38, 0.35); z-index: 2; }
        .fail-hud-banner { position: absolute; top: 26px; left: 50%; transform: translateX(-50%); font-family: 'JetBrains Mono', monospace; font-size: 12px; font-weight: 800; letter-spacing: 0.2em; color: #fecaca; background: rgba(153, 27, 27, 0.85); border: 1px solid #f87171; padding: 6px 18px; border-radius: 999px; z-index: 6; white-space: nowrap; }
        .claw-svg { position: absolute; width: 560px; max-width: 92vw; height: 420px; z-index: 6; pointer-events: none; }
        .red-claw-path { fill: none; stroke: #ef4444; stroke-width: 11; stroke-linecap: round; stroke-dasharray: 650; stroke-dashoffset: 650; filter: drop-shadow(0 0 18px rgba(239, 68, 68, 1)); }
        .red-claw-path.slash { animation: clawDraw 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .red-claw-path.c2.slash { animation-delay: 0.08s; }
        .red-claw-path.c3.slash { animation-delay: 0.16s; }
        .fail-rig { position: relative; width: 246px; aspect-ratio: 655 / 673; z-index: 4; animation: pantherRageLunge 1.95s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
        .fail-logo-angry { width: 100%; height: 100%; display: block; object-fit: contain; filter: drop-shadow(0 0 60px rgba(220, 38, 38, 1)) contrast(1.38) saturate(1.45) brightness(0.95); }
        .fail-mouth-wave { position: absolute; top: 50%; left: 56%; width: 48px; height: 48px; border-radius: 50%; transform: translate(-50%, -50%) scale(0.2); background: radial-gradient(circle, rgba(254, 202, 202, 0.95) 0%, rgba(239, 68, 68, 0.65) 35%, rgba(153, 27, 27, 0.3) 65%, transparent 78%); z-index: 5; opacity: 0; pointer-events: none; }
        .fail-mouth-wave.blast { animation: mouthBlast 0.85s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .fail-mouth-wave.m2.blast { animation-delay: 0.14s; }
        .fail-mouth-wave.m3.blast { animation-delay: 0.28s; }
        .fail-ring { position: absolute; inset: -16px; border-radius: 50%; border: 4px solid #ef4444; opacity: 0; z-index: 2; }
        .fail-ring.r2 { border-color: #f97316; border-style: dashed; }
        .fail-ring.blast { animation: shockwave 0.85s cubic-bezier(0.16, 1, 0.3, 1) infinite; }
        .fail-ring.r2.blast { animation-delay: 0.2s; }
        .denied-stamp { margin-top: 18px; padding: 10px 26px; border: 3px solid #ef4444; border-radius: 10px; color: #fca5a5; background: rgba(69, 10, 10, 0.88); font-family: 'JetBrains Mono', monospace; font-size: 16px; font-weight: 900; letter-spacing: 0.14em; text-transform: uppercase; transform: scale(2.4) rotate(-6deg); opacity: 0; z-index: 7; text-align: center; }
        .denied-stamp.slam { animation: stampSlam 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards; }

        @keyframes pantherRoarReal {
            0%   { opacity: 0; transform: scale(0.32) rotate(-5deg); filter: drop-shadow(0 0 0 rgba(250,204,21,0)); }
            22%  { opacity: 1; transform: scale(0.96) rotate(0deg); filter: drop-shadow(0 0 24px rgba(22,163,74,0.65)); }
            34%  { transform: scale(0.84) translateY(6px) rotate(-2.5deg); filter: drop-shadow(0 0 18px rgba(250,204,21,0.5)); }
            44%  { transform: scale(1.36) translateY(-6px) rotate(1.5deg); filter: drop-shadow(0 0 68px rgba(250,204,21,1)) brightness(1.26) contrast(1.12); }
            49%  { transform: scale(1.30) translate(-5px, -3px) rotate(-1.8deg); }
            54%  { transform: scale(1.38) translate(5px, -6px) rotate(1.6deg); }
            59%  { transform: scale(1.31) translate(-4px, -2px) rotate(-1.4deg); }
            64%  { transform: scale(1.35) translate(4px, -5px) rotate(1.2deg); }
            70%  { transform: scale(1.26) translate(-2px, -2px) rotate(-0.8deg); }
            84%  { transform: scale(1.08) translate(0, 0) rotate(0deg); filter: drop-shadow(0 0 36px rgba(34,197,94,0.8)); }
            100% { opacity: 1; transform: scale(1.1); }
        }
        @keyframes pantherRageLunge {
            0%   { transform: scale(0.45) rotate(-14deg); opacity: 0; }
            12%  { transform: scale(0.88) translateY(10px) rotate(-6deg); opacity: 1; }
            24%  { transform: scale(1.66) translate(-18px, -14px) rotate(6deg); }
            32%  { transform: scale(1.52) translate(22px, -4px) rotate(-8deg); }
            40%  { transform: scale(1.70) translate(-16px, -12px) rotate(7deg); }
            48%  { transform: scale(1.56) translate(18px, 6px) rotate(-6deg); }
            56%  { transform: scale(1.64) translate(-12px, -8px) rotate(5deg); }
            66%  { transform: scale(1.42) translate(10px, 4px) rotate(-4deg); }
            80%  { transform: scale(1.24) translate(-5px, -2px) rotate(2deg); }
            100% { transform: scale(1.22) translate(0, 0) rotate(0deg); }
        }
        @keyframes eyeIgnite { 0% { opacity: 0; } 20% { opacity: 1; } 65% { opacity: 0.95; } 100% { opacity: 0; } }
        @keyframes redEyePulse { from { opacity: 0.75; filter: brightness(1); } to { opacity: 1; filter: brightness(1.45); } }
        @keyframes mouthBlast { 0% { opacity: 0.95; transform: translate(-50%, -50%) scale(0.3); } 100% { opacity: 0; transform: translate(-50%, -50%) scale(9.5); } }
        @keyframes shockwave { 0% { opacity: 0.95; transform: scale(0.6); } 100% { opacity: 0; transform: scale(3.4); } }
        @keyframes flashBoom { 0% { opacity: 0; } 25% { opacity: 0.85; } 100% { opacity: 0; } }
        @keyframes camShake { 0%, 100% { transform: translate(0, 0); } 15% { transform: translate(-8px, -5px); } 30% { transform: translate(9px, 4px); } 45% { transform: translate(-7px, 6px); } 60% { transform: translate(6px, -4px); } 75% { transform: translate(-4px, 3px); } }
        @keyframes hardShake { 0%, 100% { transform: translate(0, 0); } 15% { transform: translate(-14px, -8px) rotate(-1deg); } 30% { transform: translate(15px, 7px) rotate(1deg); } 45% { transform: translate(-12px, 9px) rotate(-0.8deg); } 60% { transform: translate(11px, -7px) rotate(0.8deg); } 75% { transform: translate(-7px, 4px); } }
        @keyframes clawDraw { 0% { stroke-dashoffset: 650; opacity: 1; } 70% { stroke-dashoffset: 0; opacity: 1; } 100% { stroke-dashoffset: -120; opacity: 0; } }
        @keyframes stampSlam { 0% { opacity: 0; transform: scale(2.6) rotate(-12deg); } 75% { opacity: 1; transform: scale(0.95) rotate(-3deg); } 100% { opacity: 1; transform: scale(1) rotate(-3deg); } }
        @keyframes sirenPulse { 0%, 100% { background: #090204; } 50% { background: #3b070c; } }
    </style>
</head>
<body class="text-slate-100 antialiased selection:bg-amber-400/25 selection:text-amber-200 relative">
    <div class="prestige-grid" aria-hidden="true"></div>
    <div class="volumetric-beams" aria-hidden="true">
        <div class="beam-emerald"></div>
        <div class="beam-gold"></div>
    </div>
    <canvas id="bg-dust-canvas" aria-hidden="true"></canvas>

    <main class="relative z-10 min-h-screen w-full flex flex-col items-center justify-center px-4 py-10 sm:py-12">
        <!-- BAGIAN ATAS: LOGO & JUDUL PRESTIGE -->
        <header class="w-full max-w-2xl flex flex-col items-center text-center mb-7">
            <!-- Logo dengan Garis Pemisah Emas Kiri & Kanan -->
            <div class="w-full flex items-center justify-center gap-4 sm:gap-7">
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-amber-400/50 to-transparent"></div>

                <div class="relative shrink-0">
                    <div class="logo-ambient-glow" aria-hidden="true"></div>
                    <img
                        src="{{ asset('assets/images/logo-satuan.png') }}"
                        alt="Logo Satya Acitya Lokatara"
                        class="relative z-10 w-[188px] h-[188px] object-contain drop-shadow-[0_12px_28px_rgba(0,0,0,0.75)] select-none"
                    >
                </div>

                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-amber-400/50 to-transparent"></div>
            </div>

            <!-- 3 Baris Judul dengan Animasi Kilau Emas Sinematik -->
            <div class="mt-4 space-y-1">
                <h1 class="font-prestige gold-shimmer-text title-reveal-1 text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.14em] leading-tight">
                    PASUKAN GEGANA
                </h1>
                <div class="font-prestige gold-shimmer-text title-reveal-2 text-xl sm:text-2xl font-extrabold uppercase tracking-[0.14em] leading-tight">
                    SATUAN BANTEK
                </div>
                <p class="font-prestige gold-shimmer-text title-reveal-3 pt-1 text-xs sm:text-sm font-bold uppercase tracking-[0.32em]">
                    SATYA ACITYA LOKATARA
                </p>
            </div>
        </header>

        <!-- BAGIAN BAWAH: BOX LOGIN BERBINGKAI EMAS -->
        <section
            id="login-card"
            class="relative max-w-md w-full bg-[#061812]/90 backdrop-blur-md border border-amber-400/30 rounded-2xl shadow-[0_24px_64px_rgba(0,0,0,0.72)] overflow-hidden"
        >
            <!-- Garis Aksen Emas Tipis di Sisi Paling Atas Kartu -->
            <div class="h-[2.5px] w-full bg-gradient-to-r from-transparent via-amber-400 to-transparent"></div>

            <!-- Bar Status Mini -->
            <div class="px-6 py-3 border-b border-amber-400/15 bg-black/25 flex items-center justify-between gap-2 text-[11px] font-mono-hud">
                <div class="inline-flex items-center gap-2 text-emerald-300">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    </span>
                    <span>Sistem Aktif &bull; RBAC</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span id="wib-clock" class="text-amber-300/95 tabular-nums">--:--:-- WIB</span>
                    <button
                        type="button"
                        id="login-sound-toggle"
                        class="text-emerald-400 hover:text-amber-300 transition cursor-pointer"
                        title="Aktifkan/Matikan Efek Suara Auman"
                    >
                        🔊
                    </button>
                </div>
            </div>

            <div class="p-6 sm:p-7">
                @if (session('status'))
                    <div class="mb-4 p-3 rounded-xl bg-emerald-950/70 border border-emerald-400/40 text-emerald-200 text-xs">
                        {{ session('status') }}
                    </div>
                @endif

                <div
                    id="login-error-box"
                    class="mb-4 p-3 rounded-xl bg-rose-950/75 border border-rose-500/45 text-rose-200 text-xs leading-relaxed {{ $errors->any() ? '' : 'hidden' }}"
                >
                    @error('username')
                        {{ $message }}
                    @else
                        {{ $errors->first() }}
                    @enderror
                </div>

                <form id="login-form" method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf

                    <!-- Input Username Personel -->
                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-300 mb-1.5 tracking-wide">
                            Username Personel
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-amber-400/75">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan username personel"
                                class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-[#03110c]/90 border border-emerald-500/25 text-slate-100 placeholder-slate-500 font-mono-hud text-sm focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400/70 transition"
                            >
                        </div>
                        @error('username')
                            <p class="mt-1 text-[11px] text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Input Kata Sandi dengan Toggle -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5 tracking-wide">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-amber-400/75">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="w-full pl-10 pr-11 py-2.5 rounded-xl bg-[#03110c]/90 border border-emerald-500/25 text-slate-100 placeholder-slate-500 text-sm focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400/70 transition"
                            >
                            <button
                                type="button"
                                id="toggle-password-btn"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-amber-300 transition cursor-pointer"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                            >
                                <svg id="eye-open-icon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="eye-closed-icon" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                    <line x1="2" x2="22" y1="2" y2="22"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-[11px] text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Checkbox Remember Me -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-300/90 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                @checked(old('remember'))
                                class="w-4 h-4 rounded border-emerald-500/40 bg-[#03110c] text-amber-400 focus:ring-amber-400/60 focus:ring-offset-0"
                            >
                            <span>Pertahankan sesi di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Tombol Submit -->
                    <button
                        type="submit"
                        id="login-submit-btn"
                        class="w-full mt-2 py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-emerald-500 to-amber-500 hover:from-emerald-500 hover:via-emerald-400 hover:to-amber-400 text-[#02140d] font-extrabold text-sm tracking-wide shadow-[0_8px_24px_rgba(16,185,129,0.28)] hover:shadow-[0_0_26px_rgba(250,204,21,0.45)] transition duration-200 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 focus:ring-offset-[#061812] cursor-pointer"
                    >
                        Otorisasi &amp; Masuk Sistem
                    </button>
                </form>

                <!-- Tautan Login Khusus Modul & Kembali ke Portal Profil -->
                <div class="mt-4 pt-3.5 border-t border-emerald-500/20 space-y-2.5 text-center">
                    <a
                        href="{{ route('modules.login') }}"
                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-3.5 rounded-xl bg-amber-400/10 hover:bg-amber-400/20 border border-amber-400/35 text-xs font-bold text-amber-300 transition"
                    >
                        <span>Login Khusus Menu Modul (Nama Lengkap &amp; NRP SDM)</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <div>
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-300/90 hover:text-yellow-300 transition">
                            <span aria-hidden="true">&larr;</span>
                            <span>Kembali ke Portal Profil Satuan Bantek</span>
                        </a>
                    </div>
                </div>
                <div class="mt-3 pt-4 border-t border-amber-400/15 text-[11px] text-slate-400/90 text-center leading-relaxed">
                    Seluruh aktivitas autentikasi, akses berkas privat, dan perubahan data tercatat otomatis beserta alamat IP pada log audit komando.
                </div>
            </div>
        </section>
    </main>

    <!-- FULLSCREEN CINEMATIC LOGIN STAGE (OPSI 1 BERHASIL + GAGAL A SANGAR) -->
    <div id="login-anim-stage" class="anim-stage" aria-hidden="true">
        <canvas id="login-fx-canvas"></canvas>

        <!-- LOGIN BERHASIL: OPSI 1 PANTHER ROAR SHOCKWAVE -->
        <div id="roar-scene" class="roar-scene">
            <div id="roar-flash" class="roar-flash"></div>
            <div class="roar-logo-wrap">
                <div id="r-ring-1" class="roar-ring"></div>
                <div id="r-ring-2" class="roar-ring r2"></div>
                <div id="r-ring-3" class="roar-ring r3"></div>
                <div id="r-ring-4" class="roar-ring r4"></div>
                <div id="roar-rig" class="roar-rig">
                    <div id="mouth-wave-1" class="mouth-wave"></div>
                    <div id="mouth-wave-2" class="mouth-wave m2"></div>
                    <div id="mouth-wave-3" class="mouth-wave m3"></div>
                    <div id="eye-left" class="eye-flare left"></div>
                    <div id="eye-right" class="eye-flare right"></div>
                    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satya Acitya Lokatara" class="roar-logo">
                </div>
            </div>
            <div id="roar-caption" class="anim-caption">
                <div class="font-mono-hud text-xs tracking-[0.2em] text-amber-300 uppercase">OTORISASI DITERIMA // SIAGA PENUH</div>
                <div class="font-prestige gold-shimmer-text text-xl sm:text-2xl font-extrabold tracking-[0.14em] mt-1.5">SATYA ACITYA LOKATARA</div>
            </div>
        </div>

        <!-- LOGIN GAGAL: GAGAL A PANTHER RAGE & TERRIFYING ROAR -->
        <div id="fail-snarl-scene" class="fail-snarl-scene">
            <div id="fail-flash" class="fail-flash"></div>
            <div class="fail-hud-frame"></div>
            <div class="fail-hud-banner">⚠ INTRUSI TERDETEKSI // KREDENSIAL DITOLAK ⚠</div>
            <svg class="claw-svg" viewBox="0 0 560 420" aria-hidden="true">
                <path id="rclaw-1" class="red-claw-path" d="M 75 55 Q 255 145 465 325" />
                <path id="rclaw-2" class="red-claw-path c2" d="M 115 30 Q 295 125 505 300" />
                <path id="rclaw-3" class="red-claw-path c3" d="M 45 100 Q 215 195 425 365" />
                <path id="rclaw-4" class="red-claw-path" d="M 485 55 Q 305 145 95 325" />
                <path id="rclaw-5" class="red-claw-path c2" d="M 445 30 Q 265 125 55 300" />
                <path id="rclaw-6" class="red-claw-path c3" d="M 515 100 Q 345 195 135 365" />
            </svg>
            <div class="roar-logo-wrap">
                <div id="fail-ring-1" class="fail-ring"></div>
                <div id="fail-ring-2" class="fail-ring r2"></div>
                <div id="fail-rig" class="fail-rig">
                    <div id="fmouth-1" class="fail-mouth-wave"></div>
                    <div id="fmouth-2" class="fail-mouth-wave m2"></div>
                    <div id="fmouth-3" class="fail-mouth-wave m3"></div>
                    <div class="eye-flare left red-eye"></div>
                    <div class="eye-flare right red-eye"></div>
                    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satya Acitya Lokatara" class="fail-logo-angry">
                </div>
            </div>
            <div id="denied-stamp" class="denied-stamp">AKSES DITOLAK // MACAN MENOLAK MASUK</div>
        </div>

        <audio id="audio-panther-roar" src="{{ asset('assets/audio/panther-roar.mp3') }}" preload="auto"></audio>
        <audio id="audio-panther-rage" src="{{ asset('assets/audio/panther-rage.mp3') }}" preload="auto"></audio>
    </div>

    <script>
        (function () {
            // 0. Floating Emerald & Gold Micro Dust Particles
            const dustCanvas = document.getElementById('bg-dust-canvas');
            if (dustCanvas && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const dCtx = dustCanvas.getContext('2d');
                let dustParticles = [];

                function initDust() {
                    dustCanvas.width = window.innerWidth;
                    dustCanvas.height = window.innerHeight;
                    const count = Math.min(75, Math.max(36, Math.floor((dustCanvas.width * dustCanvas.height) / 22000)));
                    const colors = [
                        'rgba(250, 204, 21, 0.85)',  // Gold
                        'rgba(254, 240, 138, 0.75)', // Light Gold
                        'rgba(52, 211, 153, 0.78)',  // Emerald
                        'rgba(16, 185, 129, 0.70)'   // Deep Emerald
                    ];
                    dustParticles = Array.from({ length: count }, function (_, i) {
                        return {
                            x: Math.random() * dustCanvas.width,
                            y: Math.random() * dustCanvas.height,
                            r: 0.9 + Math.random() * 2.1,
                            vy: 0.18 + Math.random() * 0.42,
                            vx: (Math.random() - 0.5) * 0.18,
                            phase: Math.random() * Math.PI * 2,
                            alpha: 0.25 + Math.random() * 0.55,
                            color: colors[i % colors.length]
                        };
                    });
                }

                function animateDust() {
                    dCtx.clearRect(0, 0, dustCanvas.width, dustCanvas.height);
                    for (const p of dustParticles) {
                        p.y -= p.vy;
                        p.phase += 0.015;
                        p.x += p.vx + Math.sin(p.phase) * 0.14;

                        if (p.y < -10) {
                            p.y = dustCanvas.height + 10;
                            p.x = Math.random() * dustCanvas.width;
                        }
                        if (p.x < -10) p.x = dustCanvas.width + 10;
                        if (p.x > dustCanvas.width + 10) p.x = -10;

                        const twinkle = p.alpha * (0.72 + 0.28 * Math.sin(p.phase * 1.4));
                        dCtx.globalAlpha = twinkle;
                        dCtx.fillStyle = p.color;
                        dCtx.shadowBlur = 8;
                        dCtx.shadowColor = p.color;
                        dCtx.beginPath();
                        dCtx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                        dCtx.fill();
                    }
                    dCtx.globalAlpha = 1;
                    dCtx.shadowBlur = 0;
                    requestAnimationFrame(animateDust);
                }

                initDust();
                animateDust();
                window.addEventListener('resize', initDust);
            }

            // 1. Real-time WIB Clock (Asia/Jakarta)
            const clockEl = document.getElementById('wib-clock');
            function updateWibClock() {
                if (!clockEl) return;
                try {
                    const formatted = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    }).format(new Date()).replace(/\./g, ':');
                    clockEl.textContent = formatted + ' WIB';
                } catch (e) {
                    const d = new Date();
                    clockEl.textContent = d.toTimeString().slice(0, 8) + ' WIB';
                }
            }
            updateWibClock();
            setInterval(updateWibClock, 1000);

            // 2. Toggle Show / Hide Password
            const pwdInput = document.getElementById('password');
            const togglePwdBtn = document.getElementById('toggle-password-btn');
            const eyeOpen = document.getElementById('eye-open-icon');
            const eyeClosed = document.getElementById('eye-closed-icon');
            if (togglePwdBtn && pwdInput) {
                togglePwdBtn.addEventListener('click', function () {
                    const isHidden = pwdInput.type === 'password';
                    pwdInput.type = isHidden ? 'text' : 'password';
                    eyeOpen.classList.toggle('hidden', isHidden);
                    eyeClosed.classList.toggle('hidden', !isHidden);
                });
            }

            // 3. Sound Toggle & Cinematic Login Animations (Opsi 1 + Gagal A)
            const form = document.getElementById('login-form');
            const submitBtn = document.getElementById('login-submit-btn');
            const errorBox = document.getElementById('login-error-box');
            const loginCard = document.getElementById('login-card');
            const stage = document.getElementById('login-anim-stage');
            const soundBtn = document.getElementById('login-sound-toggle');

            let soundEnabled = localStorage.getItem('sal_login_sound') !== 'off';
            let animFrame = null;
            let timers = [];

            function updateSoundBtn() {
                if (!soundBtn) return;
                soundBtn.textContent = soundEnabled ? '🔊' : '🔇';
                soundBtn.classList.toggle('text-emerald-400', soundEnabled);
                soundBtn.classList.toggle('text-slate-500', !soundEnabled);
            }
            updateSoundBtn();
            if (soundBtn) {
                soundBtn.addEventListener('click', function () {
                    soundEnabled = !soundEnabled;
                    localStorage.setItem('sal_login_sound', soundEnabled ? 'on' : 'off');
                    updateSoundBtn();
                });
            }

            function playRealAudio(id, fallbackType, rate) {
                if (!soundEnabled) return;
                const el = document.getElementById(id);
                if (el) {
                    try {
                        el.pause();
                        el.currentTime = 0;
                        el.playbackRate = rate || 1.0;
                        el.volume = 1.0;
                        const p = el.play();
                        if (p && typeof p.catch === 'function') {
                            p.catch(function () { playSynth(fallbackType); });
                        }
                        return;
                    } catch (e) {}
                }
                playSynth(fallbackType);
            }

            function playSynth(type) {
                if (!soundEnabled) return;
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                try {
                    const ctx = new AudioCtx();
                    const now = ctx.currentTime;
                    if (type === 'roar') {
                        const osc = ctx.createOscillator();
                        const osc2 = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sawtooth'; osc2.type = 'triangle';
                        osc.frequency.setValueAtTime(115, now); osc.frequency.exponentialRampToValueAtTime(46, now + 0.65);
                        osc2.frequency.setValueAtTime(68, now); osc2.frequency.exponentialRampToValueAtTime(30, now + 0.65);
                        const filter = ctx.createBiquadFilter();
                        filter.type = 'lowpass'; filter.frequency.setValueAtTime(520, now); filter.frequency.exponentialRampToValueAtTime(140, now + 0.65);
                        gain.gain.setValueAtTime(0.01, now); gain.gain.linearRampToValueAtTime(0.28, now + 0.08); gain.gain.exponentialRampToValueAtTime(0.001, now + 0.72);
                        osc.connect(filter); osc2.connect(filter); filter.connect(gain); gain.connect(ctx.destination);
                        osc.start(now); osc2.start(now); osc.stop(now + 0.75); osc2.stop(now + 0.75);
                    } else if (type === 'slash') {
                        const bufferSize = ctx.sampleRate * 0.25;
                        const buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
                        const data = buffer.getChannelData(0);
                        for (let i = 0; i < bufferSize; i++) { data[i] = (Math.random() * 2 - 1) * (1 - i / bufferSize); }
                        const noise = ctx.createBufferSource(); noise.buffer = buffer;
                        const filter = ctx.createBiquadFilter(); filter.type = 'bandpass'; filter.frequency.setValueAtTime(2200, now); filter.frequency.exponentialRampToValueAtTime(320, now + 0.24);
                        const gain = ctx.createGain(); gain.gain.setValueAtTime(0.24, now); gain.gain.exponentialRampToValueAtTime(0.001, now + 0.25);
                        noise.connect(filter); filter.connect(gain); gain.connect(ctx.destination);
                        noise.start(now);
                    } else if (type === 'reject') {
                        [0, 0.18].forEach(function (offset) {
                            const osc = ctx.createOscillator(); const gain = ctx.createGain();
                            osc.type = 'sawtooth'; osc.frequency.setValueAtTime(145, now + offset); osc.frequency.linearRampToValueAtTime(92, now + offset + 0.15);
                            gain.gain.setValueAtTime(0.22, now + offset); gain.gain.exponentialRampToValueAtTime(0.001, now + offset + 0.16);
                            osc.connect(gain); gain.connect(ctx.destination);
                            osc.start(now + offset); osc.stop(now + offset + 0.17);
                        });
                    }
                } catch (e) {}
            }

            function burstSparks(count, mode) {
                const canvas = document.getElementById('login-fx-canvas');
                const ctx = canvas.getContext('2d');
                canvas.width = window.innerWidth;
                canvas.height = window.innerHeight;
                const cx = canvas.width / 2;
                const cy = canvas.height / 2;
                const particles = [];
                const palette = mode === 'danger' ? ['#ef4444', '#f97316', '#facc15'] : ['#facc15', '#22c55e', '#fde047'];
                for (let i = 0; i < count; i++) {
                    const angle = Math.random() * Math.PI * 2;
                    const speed = 2.8 + Math.random() * 11;
                    particles.push({ x: cx, y: cy, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed, size: 2.2 + Math.random() * 4, color: palette[i % palette.length], life: 1 });
                }
                function step() {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    let alive = false;
                    for (const p of particles) {
                        p.x += p.vx; p.y += p.vy; p.vx *= 0.96; p.vy *= 0.96; p.life -= 0.022;
                        if (p.life > 0) {
                            alive = true;
                            ctx.globalAlpha = p.life;
                            ctx.fillStyle = p.color;
                            ctx.beginPath(); ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2); ctx.fill();
                        }
                    }
                    ctx.globalAlpha = 1;
                    if (alive) { animFrame = requestAnimationFrame(step); } else { ctx.clearRect(0, 0, canvas.width, canvas.height); }
                }
                if (animFrame) cancelAnimationFrame(animFrame);
                step();
            }

            function resetStage() {
                timers.forEach(clearTimeout);
                timers = [];
                if (animFrame) cancelAnimationFrame(animFrame);
                stage.classList.remove('active');
                document.getElementById('roar-scene').className = 'roar-scene';
                document.getElementById('roar-rig').className = 'roar-rig';
                document.getElementById('roar-flash').className = 'roar-flash';
                document.getElementById('roar-caption').className = 'anim-caption';
                document.getElementById('eye-left').className = 'eye-flare left';
                document.getElementById('eye-right').className = 'eye-flare right';
                ['mouth-wave-1', 'mouth-wave-2', 'mouth-wave-3'].forEach(function (id, i) {
                    document.getElementById(id).className = 'mouth-wave' + (i === 1 ? ' m2' : i === 2 ? ' m3' : '');
                });
                ['r-ring-1', 'r-ring-2', 'r-ring-3', 'r-ring-4'].forEach(function (id, i) {
                    document.getElementById(id).className = 'roar-ring' + (i === 1 ? ' r2' : i === 2 ? ' r3' : i === 3 ? ' r4' : '');
                });
                document.getElementById('fail-snarl-scene').className = 'fail-snarl-scene';
                document.getElementById('fail-flash').className = 'fail-flash';
                document.getElementById('fail-ring-1').className = 'fail-ring';
                document.getElementById('fail-ring-2').className = 'fail-ring r2';
                document.getElementById('denied-stamp').className = 'denied-stamp';
                ['fmouth-1', 'fmouth-2', 'fmouth-3'].forEach(function (id, i) {
                    document.getElementById(id).className = 'fail-mouth-wave' + (i === 1 ? ' m2' : i === 2 ? ' m3' : '');
                });
                ['rclaw-1', 'rclaw-2', 'rclaw-3', 'rclaw-4', 'rclaw-5', 'rclaw-6'].forEach(function (id, i) {
                    const mod = i % 3;
                    document.getElementById(id).setAttribute('class', 'red-claw-path' + (mod === 1 ? ' c2' : mod === 2 ? ' c3' : ''));
                });
            }

            function playSuccessRoar(redirectUrl) {
                resetStage();
                stage.classList.add('active');
                void stage.offsetWidth;
                const scene = document.getElementById('roar-scene');
                scene.classList.add('show');
                document.getElementById('roar-rig').classList.add('enter');

                timers.push(setTimeout(function () {
                    document.getElementById('eye-left').classList.add('ignite');
                    document.getElementById('eye-right').classList.add('ignite');
                }, 540));

                timers.push(setTimeout(function () {
                    scene.classList.add('shake');
                    document.getElementById('roar-flash').classList.add('boom');
                    document.getElementById('r-ring-1').classList.add('blast');
                    document.getElementById('r-ring-2').classList.add('blast');
                    document.getElementById('r-ring-3').classList.add('blast');
                    document.getElementById('r-ring-4').classList.add('blast');
                    document.getElementById('mouth-wave-1').classList.add('blast');
                    document.getElementById('mouth-wave-2').classList.add('blast');
                    document.getElementById('mouth-wave-3').classList.add('blast');
                    document.getElementById('roar-caption').classList.add('show');
                    burstSparks(95, 'gold');
                    playRealAudio('audio-panther-roar', 'roar', 1.0);
                }, 840));

                timers.push(setTimeout(function () {
                    window.location.href = redirectUrl;
                }, 2250));
            }

            function playFailRage(errorMessage) {
                resetStage();
                stage.classList.add('active');
                void stage.offsetWidth;
                const scene = document.getElementById('fail-snarl-scene');
                scene.classList.add('show', 'shake-hard');
                document.getElementById('fail-flash').classList.add('boom');
                document.getElementById('fail-ring-1').classList.add('blast');
                document.getElementById('fail-ring-2').classList.add('blast');

                playRealAudio('audio-panther-rage', 'roar', 0.86);
                playSynth('roar');
                burstSparks(120, 'danger');

                timers.push(setTimeout(function () {
                    document.getElementById('fmouth-1').classList.add('blast');
                    document.getElementById('fmouth-2').classList.add('blast');
                    document.getElementById('fmouth-3').classList.add('blast');
                }, 200));

                timers.push(setTimeout(function () {
                    document.getElementById('rclaw-1').classList.add('slash');
                    document.getElementById('rclaw-2').classList.add('slash');
                    document.getElementById('rclaw-3').classList.add('slash');
                    playSynth('slash');
                }, 140));

                timers.push(setTimeout(function () {
                    document.getElementById('rclaw-4').classList.add('slash');
                    document.getElementById('rclaw-5').classList.add('slash');
                    document.getElementById('rclaw-6').classList.add('slash');
                    burstSparks(105, 'danger');
                    playSynth('slash');
                }, 460));

                timers.push(setTimeout(function () {
                    document.getElementById('denied-stamp').classList.add('slam');
                    playSynth('reject');
                }, 760));

                timers.push(setTimeout(function () {
                    resetStage();
                    errorBox.textContent = errorMessage;
                    errorBox.classList.remove('hidden');
                    loginCard.classList.add('login-rebel-shake');
                    setTimeout(function () { loginCard.classList.remove('login-rebel-shake'); }, 750);
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Otorisasi & Masuk Sistem';
                    if (pwdInput) { pwdInput.value = ''; pwdInput.focus(); }
                }, 2200));
            }

            if (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    errorBox.classList.add('hidden');
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Memverifikasi Otorisasi...';

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: new FormData(form),
                            credentials: 'same-origin'
                        });

                        if (response.status === 419) {
                            window.location.reload();
                            return;
                        }

                        const data = await response.json().catch(function () { return {}; });

                        if (response.ok && data.ok && data.redirect) {
                            playSuccessRoar(data.redirect);
                            return;
                        }

                        const msg = (data.errors && data.errors.username && data.errors.username[0])
                            || data.message
                            || 'Username atau kata sandi tidak valid, atau akun dinonaktifkan.';
                        playFailRage(msg);
                    } catch (err) {
                        form.submit();
                    }
                });
            }
        })();
    </script>
</body>
</html>
