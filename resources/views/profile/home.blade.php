<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Satuan Bantuan Teknis Pasukan Gegana — Profil &amp; Modul</title>
    <meta name="description" content="Portal resmi Satuan Bantuan Teknis Pasukan Gegana Korps Brimob Polri: profil satuan, tugas Den Bantis dan Den Bang, serta pustaka modul pembelajaran.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="Satuan Bantuan Teknis Pasukan Gegana — Profil &amp; Modul">
    <meta property="og:description" content="Portal resmi Satuan Bantuan Teknis Pasukan Gegana Korps Brimob Polri: profil satuan, tugas Den Bantis dan Den Bang, serta pustaka modul pembelajaran.">
    <meta property="og:image" content="{{ asset('assets/images/logo-satuan.png') }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/').'#organization',
                    'name' => $unitOverview['official_name'],
                    'alternateName' => $unitOverview['short_name'],
                    'url' => url('/'),
                    'logo' => asset('assets/images/logo-satuan.png'),
                    'description' => $unitOverview['role_summary'],
                    'sameAs' => array_values(array_map(fn ($s) => $s['url'], array_slice($unitOverview['social_links'], 0, 5))),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/').'#website',
                    'url' => url('/'),
                    'name' => $unitOverview['official_name'],
                    'inLanguage' => 'id-ID',
                    'publisher' => ['@id' => url('/').'#organization'],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => [
                        [
                            '@type' => 'Question',
                            'name' => 'Apa itu Satuan Bantuan Teknis Pasukan Gegana?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $unitOverview['role_summary'],
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'Apa saja detasemen jajaran di bawah Satuan Bantuan Teknis?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Satuan Bantuan Teknis membawahi Detasemen Bantuan Teknis & Taktis (Den Bantis) dan Detasemen Pengembangan (Den Bang).',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'Bagaimana cara mengakses modul pembelajaran Satuan Bantek?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Personel terdaftar dapat masuk melalui halaman Login Pustaka Modul menggunakan Nama Lengkap dan NRP yang terhubung dengan data SDM.',
                            ],
                        ],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/logo-satuan.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800;900&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            overflow-x: hidden;
        }
        .font-prestige {
            font-family: 'Cinzel', Georgia, serif;
        }
        .font-mono-tech {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
        }

        /* Animated Topographic Backgrounds */
        .topo-dark-bg {
            background-color: #03110c;
            background-image:
                radial-gradient(circle at 18% 20%, rgba(16, 185, 129, 0.22), transparent 42%),
                radial-gradient(circle at 82% 16%, rgba(250, 204, 21, 0.16), transparent 38%),
                radial-gradient(circle at 50% 85%, rgba(5, 150, 105, 0.14), transparent 55%),
                linear-gradient(to right, rgba(250, 204, 21, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(16, 185, 129, 0.035) 1px, transparent 1px);
            background-size: auto, auto, auto, 44px 44px, 44px 44px;
        }
        .topo-about-bg {
            background-color: #051610;
            background-image:
                radial-gradient(circle at 12% 18%, rgba(16, 185, 129, 0.16), transparent 38%),
                radial-gradient(circle at 88% 24%, rgba(250, 204, 21, 0.12), transparent 36%),
                radial-gradient(circle at 50% 90%, rgba(6, 95, 70, 0.18), transparent 48%);
        }
        .gold-text-gradient {
            background: linear-gradient(110deg, #fef08a 0%, #facc15 45%, #34d399 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        /* Floating Navbar Sliding Pill + Tactical Mascot Beacon (Fluid Silk Physics) */
        #floating-navbar {
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            transition:
                background-color 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                border-color 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }
        #floating-navbar.is-scrolled {
            background-color: rgba(3, 18, 13, 0.94);
            border-color: rgba(250, 204, 21, 0.42);
            box-shadow: 0 14px 38px rgba(0, 0, 0, 0.62), 0 0 24px rgba(16, 185, 129, 0.14);
        }
        #nav-pill-slider {
            transition:
                transform 0.52s cubic-bezier(0.22, 1, 0.36, 1),
                width 0.44s cubic-bezier(0.22, 1, 0.36, 1);
            background: linear-gradient(135deg, #10b981 0%, #ca8a04 100%);
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.40), 0 0 10px rgba(250, 204, 21, 0.30);
        }
        #nav-beacon {
            transition: transform 0.58s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }
        #nav-beacon img {
            animation: beaconBob 3.8s ease-in-out infinite;
            will-change: transform;
        }
        @keyframes beaconBob {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0, -2.5px, 0); }
        }

        /* Emblem Levitation, Radar Rings & Ambient Aurora Breathing (GPU-Composited) */
        @keyframes floatCrest {
            0%, 100% { transform: translate3d(0, 0, 0) scale3d(1, 1, 1); }
            50% { transform: translate3d(0, -7px, 0) scale3d(1.018, 1.018, 1); }
        }
        @keyframes spinRadarSlow {
            from { transform: rotate(0deg) translateZ(0); }
            to { transform: rotate(360deg) translateZ(0); }
        }
        @keyframes spinRadarRev {
            from { transform: rotate(360deg) translateZ(0); }
            to { transform: rotate(0deg) translateZ(0); }
        }
        @keyframes pulseCrestHalo {
            0%, 100% { opacity: 0.42; transform: scale3d(0.98, 0.98, 1); }
            50% { opacity: 0.78; transform: scale3d(1.08, 1.08, 1); }
        }
        @keyframes auroraDrift {
            0%, 100% { transform: translate3d(0, 0, 0) scale3d(1, 1, 1); opacity: 0.75; }
            50% { transform: translate3d(24px, -18px, 0) scale3d(1.06, 1.06, 1); opacity: 1; }
        }
        .animate-float-crest {
            animation: floatCrest 7.2s ease-in-out infinite;
            will-change: transform;
        }
        .animate-radar-slow {
            animation: spinRadarSlow 42s linear infinite;
            will-change: transform;
        }
        .animate-radar-rev {
            animation: spinRadarRev 32s linear infinite;
            will-change: transform;
        }
        .animate-crest-halo {
            animation: pulseCrestHalo 6.2s ease-in-out infinite;
            will-change: transform, opacity;
        }
        .hero-aurora-orb {
            animation: auroraDrift 16s ease-in-out infinite;
            will-change: transform, opacity;
        }
        #hero-crest-stage {
            transition: transform 0.2s ease-out;
            will-change: transform;
        }

        /* Smooth Laser Engrave + Gentle Organic Wave Breathing + GPU Spotlight */
        @keyframes heroLaserStroke {
            0% {
                stroke-dashoffset: 980;
                stroke-opacity: 0.95;
            }
            75% {
                stroke-dashoffset: 0;
                stroke-opacity: 0.9;
            }
            100% {
                stroke-dashoffset: 0;
                stroke-opacity: 0.36;
            }
        }
        @keyframes heroLaserFillFade {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }
        @keyframes heroWaveSmooth {
            0%, 100% { transform: translate3d(0, 0px, 0); opacity: 0.94; }
            50% { transform: translate3d(0, -3.5px, 0); opacity: 1; }
        }
        .hero-laser-stroke {
            font-family: 'Cinzel', Georgia, serif;
            font-weight: 900;
            letter-spacing: 0.06em;
            fill: none;
            stroke: url(#heroLaserGoldGrad);
            stroke-width: 1.6;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-dasharray: 980;
            stroke-dashoffset: 980;
            animation: heroLaserStroke 2.6s cubic-bezier(0.22, 1, 0.36, 1) 0.1s forwards;
            will-change: stroke-dashoffset, stroke-opacity;
        }
        .hero-laser-fill {
            font-family: 'Cinzel', Georgia, serif;
            font-weight: 900;
            letter-spacing: 0.06em;
            fill: #ffffff;
            opacity: 0;
            animation: heroLaserFillFade 1.4s cubic-bezier(0.16, 1, 0.3, 1) 0.85s forwards;
            will-change: opacity;
        }
        .hero-wave-word {
            display: inline-block;
            will-change: transform, opacity;
            backface-visibility: hidden;
            transform: translate3d(0, 0, 0);
            animation: heroWaveSmooth 5.8s ease-in-out infinite;
        }
        /* Pause off-screen Hero animations while scrolling lower sections */
        .hero-paused .animate-float-crest,
        .hero-paused .animate-radar-slow,
        .hero-paused .animate-radar-rev,
        .hero-paused .animate-crest-halo,
        .hero-paused .hero-aurora-orb,
        .hero-paused .hero-wave-word {
            animation-play-state: paused !important;
        }
        #hero-spot-box {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            transition: border-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }
        #hero-spot-box:hover {
            box-shadow: 0 20px 46px rgba(0, 0, 0, 0.52), 0 0 28px rgba(16, 185, 129, 0.14);
        }
        #hero-spot-orb {
            position: absolute;
            top: 0;
            left: 0;
            width: 380px;
            height: 380px;
            margin-left: -190px;
            margin-top: -190px;
            border-radius: 9999px;
            pointer-events: none;
            opacity: 0;
            background: radial-gradient(circle, rgba(250, 204, 21, 0.18) 0%, rgba(16, 185, 129, 0.10) 42%, transparent 72%);
            transform: translate3d(50%, 50%, 0);
            transition: opacity 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            will-change: transform, opacity;
            z-index: 0;
        }
        @media (prefers-reduced-motion: reduce) {
            .hero-laser-stroke {
                animation: none;
                stroke-dashoffset: 0;
                stroke-opacity: 0.36;
            }
            .hero-laser-fill {
                animation: none;
                opacity: 1;
            }
            .hero-wave-word,
            .animate-float-crest,
            .animate-radar-slow,
            .animate-radar-rev,
            .animate-crest-halo,
            .hero-aurora-orb {
                animation: none;
            }
        }
        /* Static Crisp Topographic Contours (Zero Full-Page SVG Repaint While Scrolling) */
        .animate-contour-drift {
            transform: translateZ(0);
        }

        /* Top Gold Scroll Progress Bar (GPU Composited) */
        #portal-scroll-progress {
            transform-origin: left center;
            transform: scaleX(0) translateZ(0);
            will-change: transform;
        }

        /* Fluid Organic Scroll Reveal (Smooth Rise + Soft Scale + Micro-Blur Settle) */
        @keyframes hologramGlintSweep {
            0% {
                opacity: 0;
                transform: translate3d(-130%, 0, 0);
            }
            25% {
                opacity: 0.65;
            }
            75% {
                opacity: 0.45;
            }
            100% {
                opacity: 0;
                transform: translate3d(240%, 0, 0);
            }
        }
        .reveal-item {
            opacity: 0;
            transform: translate3d(0, 26px, 0) scale3d(0.978, 0.978, 1);
            filter: blur(4px);
            backface-visibility: hidden;
            transition:
                opacity 0.78s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms),
                transform 0.86s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms),
                filter 0.72s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms);
        }
        .reveal-item.is-visible {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale3d(1, 1, 1);
            filter: blur(0px);
        }
        .bantek-folder.reveal-item {
            transform-style: preserve-3d;
        }

        /* Spotlight Tactical Card (Silky Lift + Soft Bloom + Gentle Cursor Glow) */
        .spotlight-card {
            position: relative;
            overflow: hidden;
            contain: layout paint;
            transition:
                opacity 0.78s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms),
                transform 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                filter 0.72s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms),
                border-color 0.4s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .spotlight-card::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0;
            background: radial-gradient(360px circle at var(--mx, 50%) var(--my, 50%), rgba(250, 204, 21, 0.13), rgba(16, 185, 129, 0.06) 44%, transparent 74%);
            transition: opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .spotlight-card:hover::before {
            opacity: 1;
        }
        .spotlight-card:hover,
        .reveal-item.is-visible.spotlight-card:hover {
            transform: translate3d(0, -6px, 0) scale3d(1.008, 1.008, 1);
            transition:
                transform 0.48s cubic-bezier(0.16, 1, 0.3, 1),
                border-color 0.4s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.5s cubic-bezier(0.16, 1, 0.3, 1);
            border-color: rgba(250, 204, 21, 0.45);
            box-shadow: 0 20px 44px rgba(0, 0, 0, 0.46), 0 0 24px rgba(16, 185, 129, 0.12);
        }
        .spotlight-card img {
            transition: transform 0.72s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .spotlight-card .shimmer-line {
            position: absolute;
            top: 0;
            left: 0;
            width: 48%;
            height: 100%;
            background: linear-gradient(115deg, transparent 15%, rgba(254, 240, 138, 0.14) 48%, rgba(52, 211, 153, 0.08) 56%, transparent 85%);
            pointer-events: none;
            opacity: 0;
            transform: translate3d(-130%, 0, 0);
            z-index: 2;
        }
        .reveal-item.is-visible.spotlight-card .shimmer-line {
            animation: hologramGlintSweep 1.15s cubic-bezier(0.16, 1, 0.3, 1) 0.2s forwards;
        }
        #mengenai, #modul, #sosmed {
            contain: layout style;
        }

        /* Tab Panel Animated Switch (Fluid Fade + Soft Slide) */
        @keyframes panelPopIn {
            0% { opacity: 0; transform: translate3d(0, 14px, 0) scale3d(0.99, 0.99, 1); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale3d(1, 1, 1); }
        }
        .panel-animate-in {
            animation: panelPopIn 0.56s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* 3D INTERACTIVE GLASS FOLDER CARDS (Fluid Staggered Paper Fan-Out) */
        .folder-stage {
            perspective: 1100px;
        }
        .bantek-folder {
            position: relative;
            height: 226px;
            cursor: pointer;
            user-select: none;
            transform-style: preserve-3d;
            transition:
                opacity 0.78s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms),
                transform 0.56s cubic-bezier(0.16, 1, 0.3, 1),
                filter 0.72s cubic-bezier(0.16, 1, 0.3, 1) var(--reveal-delay, 0ms);
        }
        .bantek-folder:hover,
        .reveal-item.is-visible.bantek-folder:hover {
            transform: translate3d(0, -7px, 0);
        }
        .bantek-folder-back {
            position: absolute;
            inset: 24px 0 0 0;
            border-radius: 22px;
            background: linear-gradient(160deg, rgba(16, 36, 28, 0.96) 0%, rgba(5, 17, 13, 0.98) 100%);
            border: 1px solid rgba(148, 163, 184, 0.22);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.14), 0 22px 44px rgba(0, 0, 0, 0.52);
            transition: border-color 0.35s ease, box-shadow 0.35s ease;
        }
        .bantek-folder-tab {
            position: absolute;
            top: 0;
            right: 0;
            width: 48%;
            height: 36px;
            border-radius: 18px 20px 0 0;
            background: linear-gradient(180deg, rgba(30, 56, 45, 0.96) 0%, rgba(16, 36, 28, 0.96) 100%);
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-bottom: none;
            transition: border-color 0.35s ease, background 0.35s ease;
        }
        .bantek-folder-tab::before {
            content: '';
            position: absolute;
            left: -18px;
            bottom: 0;
            width: 24px;
            height: 24px;
            background: transparent;
            border-bottom-right-radius: 16px;
            box-shadow: 10px 8px 0 4px rgba(16, 36, 28, 0.96);
        }

        /* 3 Fanned Document Sheets inside the Folder */
        .folder-sheets {
            position: absolute;
            left: 16px;
            right: 16px;
            top: 34px;
            height: 132px;
            pointer-events: none;
        }
        .folder-sheet {
            position: absolute;
            left: 4%;
            right: 4%;
            height: 112px;
            border-radius: 14px;
            padding: 10px 12px;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.42);
            transition:
                transform 0.62s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.48s cubic-bezier(0.16, 1, 0.3, 1),
                opacity 0.45s ease;
            transform-origin: bottom center;
        }
        .folder-sheet-1 {
            top: 10px;
            z-index: 1;
            background: linear-gradient(145deg, #064e3b 0%, #022c22 100%);
            border: 1px solid rgba(52, 211, 153, 0.45);
            transform: translateY(8px) scale(0.92) rotate(-2deg);
            opacity: 0.78;
            transition-delay: 0ms;
        }
        .folder-sheet-2 {
            top: 14px;
            z-index: 2;
            background: linear-gradient(145deg, #fefce8 0%, #f1f5f9 100%);
            border: 1px solid rgba(250, 204, 21, 0.75);
            color: #0f172a;
            transform: translateY(4px) scale(0.96) rotate(1.5deg);
            opacity: 0.92;
            transition-delay: 45ms;
        }
        .folder-sheet-3 {
            top: 18px;
            z-index: 3;
            background: linear-gradient(145deg, #0f2920 0%, #04150f 100%);
            border: 1px solid rgba(250, 204, 21, 0.5);
            transform: translateY(2px) scale(0.98) rotate(0deg);
            transition-delay: 90ms;
        }

        /* Hover / Open State: Sheets Pop & Fan Out Fluidly */
        .bantek-folder:hover .folder-sheet-1,
        .bantek-folder.is-open .folder-sheet-1 {
            transform: translate3d(-18px, -36px, 0) rotate(-9deg) scale(1.02);
            opacity: 1;
        }
        .bantek-folder:hover .folder-sheet-2,
        .bantek-folder.is-open .folder-sheet-2 {
            transform: translate3d(0px, -44px, 0) rotate(0deg) scale(1.04);
            opacity: 1;
            box-shadow: 0 18px 34px rgba(0, 0, 0, 0.52);
        }
        .bantek-folder:hover .folder-sheet-3,
        .bantek-folder.is-open .folder-sheet-3 {
            transform: translate3d(18px, -30px, 0) rotate(8deg) scale(1.02);
            opacity: 1;
        }

        /* Front Translucent Glass Pocket */
        .bantek-folder-front {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 146px;
            z-index: 10;
            border-radius: 22px;
            background: linear-gradient(170deg, rgba(16, 38, 29, 0.90) 0%, rgba(4, 17, 13, 0.95) 55%, rgba(2, 10, 8, 0.98) 100%);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.22), 0 14px 32px rgba(0, 0, 0, 0.48);
            transform-origin: bottom center;
            transition:
                transform 0.58s cubic-bezier(0.16, 1, 0.3, 1),
                border-color 0.42s ease,
                box-shadow 0.48s ease;
        }
        .bantek-folder:hover .bantek-folder-front,
        .bantek-folder.is-open .bantek-folder-front {
            transform: rotateX(-20deg) translate3d(0, 4px, 0);
            border-color: rgba(250, 204, 21, 0.55);
            box-shadow: inset 0 1px 1px rgba(250, 204, 21, 0.35), 0 24px 48px rgba(16, 185, 129, 0.2);
        }
        .bantek-folder.is-open .bantek-folder-back,
        .bantek-folder.is-open .bantek-folder-tab {
            border-color: rgba(250, 204, 21, 0.65);
            box-shadow: 0 0 32px rgba(250, 204, 21, 0.18), 0 20px 44px rgba(0, 0, 0, 0.55);
        }

        /* Module Card Entrance (Fluid Organic Rise) */
        @keyframes cardSlideUp {
            0% { opacity: 0; transform: translate3d(0, 22px, 0) scale3d(0.97, 0.97, 1); filter: blur(3px); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale3d(1, 1, 1); filter: blur(0px); }
        }
        .module-card-enter {
            animation: cardSlideUp 0.62s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        /* Smooth Lightbox Transitions */
        #tunggul-lightbox {
            opacity: 0;
            transition: opacity 0.32s cubic-bezier(0.16, 1, 0.3, 1);
        }
        #tunggul-lightbox.is-open {
            opacity: 1;
        }
        #tunggul-lightbox-dialog {
            transform: translate3d(0, 14px, 0) scale3d(0.95, 0.95, 1);
            transition: transform 0.38s cubic-bezier(0.16, 1, 0.3, 1);
        }
        #tunggul-lightbox.is-open #tunggul-lightbox-dialog {
            transform: translate3d(0, 0, 0) scale3d(1, 1, 1);
        }

        @media (prefers-reduced-motion: reduce) {
            .animate-float-crest, .animate-contour-drift, #nav-beacon, .hero-aurora-orb { animation: none; }
            .reveal-item { opacity: 1; transform: none; filter: none; transition: none; }
            .reveal-item.is-visible.spotlight-card .shimmer-line { animation: none; }
            .bantek-folder, .folder-sheet, .bantek-folder-front, .spotlight-card { transition: none; }
        }
    </style>
</head>
<body class="bg-[#03110c] text-slate-100 antialiased selection:bg-emerald-500/30 selection:text-yellow-200">

    {{-- TOP GOLD SCROLL PROGRESS BAR --}}
    <div
        id="portal-scroll-progress"
        aria-hidden="true"
        class="fixed top-0 left-0 right-0 h-[3px] z-[60] bg-gradient-to-r from-emerald-400 via-yellow-300 to-emerald-400 shadow-[0_0_14px_rgba(250,204,21,0.75)] pointer-events-none"
    ></div>

    {{-- FLOATING PILL NAVBAR WITH SLIDING INDICATOR & FLOATING CREST BEACON --}}
    <header class="fixed top-5 inset-x-0 z-50 px-3 sm:px-6 pointer-events-none">
        <nav
            id="floating-navbar"
            aria-label="Navigasi Utama Satuan Bantek"
            class="pointer-events-auto max-w-4xl mx-auto flex items-center justify-between gap-2 px-3 sm:px-4 py-2 rounded-full bg-[#041811]/97 border border-yellow-400/30 shadow-[0_10px_28px_rgba(0,0,0,0.5)] transition-colors duration-300"
        >
            <a href="#profile" class="flex items-center gap-2.5 pl-1 shrink-0 group">
                <img
                    src="{{ asset('assets/images/logo-satuan.png') }}"
                    alt="Logo Satuan Bantuan Teknis"
                    class="w-8 h-8 object-contain drop-shadow-[0_0_8px_rgba(250,204,21,0.35)] transition-transform duration-300 group-hover:scale-110"
                >
                <div class="hidden sm:block leading-tight">
                    <div class="font-prestige text-xs font-extrabold tracking-wider text-yellow-300">SAT BANTEK</div>
                    <div class="font-mono-tech text-[10px] text-emerald-300/85">PASUKAN GEGANA</div>
                </div>
            </a>

            <div id="nav-links-wrap" class="relative flex items-center gap-1 sm:gap-1.5 text-xs sm:text-sm font-medium p-0.5">
                {{-- Floating mini emblem beacon hovering above active nav pill --}}
                <div
                    id="nav-beacon"
                    aria-hidden="true"
                    class="hidden sm:flex items-center justify-center absolute -top-4 left-0 w-6 h-6 rounded-full bg-slate-950/95 border border-yellow-400/70 shadow-[0_0_16px_rgba(250,204,21,0.55)] pointer-events-none z-20"
                >
                    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="w-3.5 h-3.5 object-contain">
                </div>

                {{-- Sliding Active Pill Background --}}
                <div id="nav-pill-slider" aria-hidden="true" class="absolute top-0.5 bottom-0.5 left-0 rounded-full pointer-events-none z-0"></div>

                <a href="#profile" data-nav-section="profile" class="nav-link relative z-10 px-3 sm:px-3.5 py-1.5 rounded-full text-slate-200 hover:text-yellow-200 transition-colors">
                    Profile
                </a>
                <a href="#mengenai" data-nav-section="mengenai" class="nav-link relative z-10 px-3 sm:px-3.5 py-1.5 rounded-full text-slate-200 hover:text-yellow-200 transition-colors">
                    Mengenai
                </a>
                <a href="#modul" data-nav-section="modul" class="nav-link relative z-10 px-3 sm:px-3.5 py-1.5 rounded-full text-slate-200 hover:text-yellow-200 transition-colors">
                    Modul
                </a>
                <a href="#sosmed" data-nav-section="sosmed" class="nav-link relative z-10 px-3 sm:px-3.5 py-1.5 rounded-full text-slate-200 hover:text-yellow-200 transition-colors">
                    Sosmed
                </a>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    @if ($dashboardUrl)
                        <a
                            href="{{ $dashboardUrl }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gradient-to-r from-emerald-500 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-bold text-xs shadow-lg transition hover:scale-105"
                        >
                            <span>{{ $dashboardLabel }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @endif
                    @if ($isModuleOnly)
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-full bg-slate-900/90 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/45 text-xs font-semibold text-slate-200 transition cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    @endif
                @else
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-1.5 rounded-full bg-gradient-to-r from-emerald-500 via-emerald-400 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-extrabold text-xs shadow-[0_0_20px_rgba(16,185,129,0.35)] transition hover:scale-105"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Login</span>
                    </a>
                @endauth
            </div>
        </nav>
    </header>

    {{-- SECTION 1: HALAMAN PROFILE — OPSI 1 SINEMATIK MONUMENTAL (CENTERSTAGE) --}}
    <section id="profile" class="scroll-mt-24 relative min-h-screen flex flex-col justify-between pt-24 pb-12 topo-dark-bg overflow-hidden">
        <div
            class="absolute inset-0 bg-cover bg-center opacity-15 grayscale pointer-events-none"
            style="background-image: url('{{ asset('assets/images/bg-komando-sal.jpg') }}');"
            aria-hidden="true"
        ></div>
        <div class="absolute inset-0 bg-gradient-to-b from-[#020c09]/85 via-[#03120d]/55 to-[#051610] pointer-events-none" aria-hidden="true"></div>
        <div
            class="hero-aurora-orb absolute -top-24 -left-24 w-[32rem] h-[32rem] rounded-full pointer-events-none"
            style="background: radial-gradient(circle, rgba(16, 185, 129, 0.16) 0%, transparent 70%);"
            aria-hidden="true"
        ></div>
        <div
            class="hero-aurora-orb absolute -bottom-24 -right-24 w-[30rem] h-[30rem] rounded-full pointer-events-none"
            style="background: radial-gradient(circle, rgba(250, 204, 21, 0.12) 0%, transparent 70%); animation-delay: -7s;"
            aria-hidden="true"
        ></div>

        {{-- Topographic Contour SVG --}}
        <svg class="animate-contour-drift absolute inset-0 w-[110%] h-[110%] -left-[5%] opacity-[0.11] pointer-events-none" viewBox="0 0 1440 900" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <path d="M-80 210 C 260 110, 520 340, 880 220 C 1150 130, 1340 240, 1540 160" stroke="#facc15" stroke-width="1.4"/>
            <path d="M-80 340 C 240 230, 580 460, 940 330 C 1220 230, 1360 350, 1540 290" stroke="#34d399" stroke-width="1.2"/>
            <path d="M-80 510 C 280 420, 620 630, 980 480 C 1240 370, 1380 490, 1540 440" stroke="#facc15" stroke-width="1"/>
            <path d="M-80 690 C 300 580, 660 790, 1060 650 C 1290 570, 1410 680, 1540 640" stroke="#34d399" stroke-width="1.1"/>
        </svg>

        {{-- Centerpiece Monument Content --}}
        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 w-full flex-1 flex flex-col items-center justify-center text-center space-y-5 py-4">
            {{-- Rotating Tactical Radar Rings + Levitating Satya Acitya Lokatara Crest --}}
            <div id="hero-crest-stage" class="relative w-60 h-60 sm:w-72 sm:h-72 lg:w-80 lg:h-80 flex items-center justify-center">
                <div
                    class="animate-crest-halo absolute -inset-4 rounded-full pointer-events-none"
                    style="background: radial-gradient(circle, rgba(250, 204, 21, 0.22) 0%, rgba(16, 185, 129, 0.18) 38%, transparent 70%);"
                ></div>
                <svg class="animate-radar-slow absolute inset-0 w-full h-full opacity-55 pointer-events-none" viewBox="0 0 220 220" fill="none" aria-hidden="true">
                    <circle cx="110" cy="110" r="102" stroke="#facc15" stroke-width="1" stroke-dasharray="6 10"/>
                    <circle cx="110" cy="110" r="88" stroke="#34d399" stroke-width="1.2" stroke-dasharray="28 14"/>
                </svg>
                <svg class="animate-radar-rev absolute inset-5 w-[calc(100%-2.5rem)] h-[calc(100%-2.5rem)] opacity-45 pointer-events-none" viewBox="0 0 180 180" fill="none" aria-hidden="true">
                    <circle cx="90" cy="90" r="82" stroke="#facc15" stroke-width="0.9" stroke-dasharray="3 8"/>
                </svg>
                <img
                    src="{{ asset('assets/images/logo-satuan.png') }}"
                    alt="Lambang Satya Acitya Lokatara Satuan Bantek"
                    class="animate-float-crest relative w-44 h-44 sm:w-56 sm:h-56 lg:w-64 lg:h-64 object-contain"
                >
            </div>

            {{-- Live Command Pill + Clickable Google Maps Location --}}
            <div class="inline-flex flex-wrap items-center justify-center gap-2 px-4 py-1.5 rounded-full bg-emerald-950/85 border border-emerald-400/40 text-xs font-mono-tech text-emerald-300 shadow-lg">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>{{ strtoupper($unitOverview['parent_command']) }}</span>
                <span class="text-slate-500">&bull;</span>
                <a
                    href="{{ $unitOverview['maps_url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    title="Buka lokasi markas Satuan Bantek di Google Maps"
                    class="inline-flex items-center gap-1 text-slate-200 hover:text-yellow-300 underline decoration-emerald-400/50 underline-offset-4 transition"
                >
                    <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>KELAPADUA DEPOK</span>
                </a>
                <span class="text-slate-500">&bull;</span>
                <span id="profile-wib-clock" class="text-yellow-300 font-bold">{{ now('Asia/Jakarta')->format('H:i:s') }} WIB</span>
            </div>

            {{-- Monumental Display Title (Opsi 5 Smooth: Laser Engrave + Wave Breathing) --}}
            <div class="w-full space-y-2.5">
                <h1 class="w-full max-w-4xl mx-auto">
                    <span class="sr-only">SATUAN BANTUAN TEKNIS — SATYA ACITYA LOKATARA</span>
                    <svg
                        viewBox="0 0 960 84"
                        class="w-full h-auto overflow-visible select-none"
                        aria-hidden="true"
                    >
                        <defs>
                            <linearGradient id="heroLaserGoldGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#34d399" />
                                <stop offset="38%" stop-color="#facc15" />
                                <stop offset="68%" stop-color="#fef08a" />
                                <stop offset="100%" stop-color="#34d399" />
                            </linearGradient>
                        </defs>
                        <text x="50%" y="62" text-anchor="middle" font-size="55" class="hero-laser-fill">
                            SATUAN BANTUAN TEKNIS
                        </text>
                        <text x="50%" y="62" text-anchor="middle" font-size="55" class="hero-laser-stroke">
                            SATUAN BANTUAN TEKNIS
                        </text>
                    </svg>
                </h1>

                <div
                    class="font-prestige text-2xl sm:text-4xl lg:text-5xl font-black tracking-wider flex flex-wrap items-center justify-center gap-x-3.5 sm:gap-x-5 gap-y-1 pt-0.5"
                    aria-label="SATYA ACITYA LOKATARA"
                >
                    <span class="hero-wave-word gold-text-gradient" style="animation-delay: 0s;">SATYA</span>
                    <span class="hero-wave-word gold-text-gradient" style="animation-delay: 0.55s;">ACITYA</span>
                    <span class="hero-wave-word gold-text-gradient" style="animation-delay: 1.1s;">LOKATARA</span>
                </div>

                <p class="font-mono-tech text-xs sm:text-sm tracking-[0.26em] text-yellow-300/95 uppercase pt-1.5">
                    {{ strtoupper($unitOverview['motto']) }} &mdash; BRIMOB PRESISI
                </p>
            </div>

            {{-- Readable Unit Summary with Smooth GPU Cursor Spotlight --}}
            <div
                id="hero-spot-box"
                class="w-full max-w-3xl p-5 sm:p-7 rounded-3xl bg-[#051a12]/94 border border-emerald-400/30 shadow-[0_14px_34px_rgba(0,0,0,0.42)] transition-colors duration-300 hover:border-yellow-400/45"
            >
                <div id="hero-spot-orb" aria-hidden="true"></div>
                <p class="relative z-10 text-base sm:text-lg text-slate-100 leading-relaxed text-justify">
                    {{ $unitOverview['role_summary'] }}
                </p>
            </div>

            {{-- Centered Primary CTAs --}}
            <div class="flex flex-wrap items-center justify-center gap-3.5 pt-2">
                @auth
                    @if ($isModuleOnly)
                        <a
                            href="{{ route('modules.index') }}"
                            class="inline-flex items-center gap-2 px-7 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-500 via-emerald-400 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-extrabold text-sm sm:text-base shadow-[0_12px_34px_rgba(16,185,129,0.35)] transition hover:-translate-y-0.5"
                        >
                            <span>Buka Pustaka Modul</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-slate-900/90 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-400/50 text-slate-200 font-bold text-sm sm:text-base transition hover:-translate-y-0.5 cursor-pointer"
                            >
                                <span>Keluar Sesi Modul</span>
                            </button>
                        </form>
                    @else
                        @if ($dashboardUrl)
                            <a
                                href="{{ $dashboardUrl }}"
                                class="inline-flex items-center gap-2 px-7 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-500 via-emerald-400 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-extrabold text-sm sm:text-base shadow-[0_12px_34px_rgba(16,185,129,0.35)] transition hover:-translate-y-0.5"
                            >
                                <span>{{ $dashboardLabel }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                        <a
                            href="{{ route('modules.index') }}"
                            class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-slate-900/90 hover:bg-slate-800 border border-yellow-400/40 text-yellow-300 font-bold text-sm sm:text-base transition hover:-translate-y-0.5"
                        >
                            <span>Buka Pustaka Modul</span>
                        </a>
                    @endif
                @else
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center gap-2 px-7 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-500 via-emerald-400 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-extrabold text-sm sm:text-base shadow-[0_12px_34px_rgba(16,185,129,0.35)] transition hover:-translate-y-0.5"
                    >
                        <span>Login Sistem Ruangan</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a
                        href="#mengenai"
                        class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-slate-900/90 hover:bg-slate-800 border border-yellow-400/40 text-yellow-300 font-bold text-sm sm:text-base transition hover:-translate-y-0.5"
                    >
                        <span>Jelajahi Profil &amp; 2 Detasemen</span>
                        <span aria-hidden="true">&darr;</span>
                    </a>
                @endauth
            </div>

            {{-- Compact Official Social Media Quick Row --}}
            <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                @foreach ($unitOverview['social_links'] as $soc)
                    <a
                        href="{{ $soc['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="{{ $soc['name'] }} — {{ $soc['handle'] }}"
                        aria-label="{{ $soc['name'] }} Satuan Bantek ({{ $soc['handle'] }})"
                        class="w-10 h-10 rounded-xl bg-[#041811]/90 border border-emerald-500/30 {{ $soc['accent_border'] }} {{ $soc['icon_color'] }} hover:-translate-y-1 hover:shadow-lg flex items-center justify-center transition-all duration-200"
                    >
                        <x-social-icon :platform="$soc['key']" class="w-5 h-5" />
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Bottom Floating Glass Command Dock (4 Pilar Utama Satuan Bantek) --}}
        <div class="relative z-10 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 p-3 rounded-3xl bg-[#041710]/96 border border-yellow-400/25 shadow-[0_14px_34px_rgba(0,0,0,0.45)]">
                <a href="#mengenai" class="spotlight-card group p-4 sm:p-5 rounded-2xl bg-[#072117]/85 border border-emerald-400/25 block">
                    <div class="shimmer-line"></div>
                    <div class="font-mono-tech text-xs font-bold text-emerald-300">PASAL 705</div>
                    <div class="text-lg font-extrabold text-white group-hover:text-yellow-200 transition-colors mt-1">Den Bantis</div>
                    <p class="text-sm text-slate-300 mt-1 leading-relaxed text-justify">Recon, Infiltrasi Darat–Udara–Air, Sharp Shooter, Evakuasi &amp; Drone/DF.</p>
                </a>
                <a href="#mengenai" class="spotlight-card group p-4 sm:p-5 rounded-2xl bg-[#072117]/85 border border-yellow-400/25 block">
                    <div class="shimmer-line"></div>
                    <div class="font-mono-tech text-xs font-bold text-yellow-300">PASAL 706</div>
                    <div class="text-lg font-extrabold text-white group-hover:text-yellow-200 transition-colors mt-1">Den Bang</div>
                    <p class="text-sm text-slate-300 mt-1 leading-relaxed text-justify">Kajian SOP, Litbang Taktik, Inovasi &amp; Uji Kelayakan Almatsus.</p>
                </a>
                <a href="#mengenai" class="spotlight-card group p-4 sm:p-5 rounded-2xl bg-[#072117]/85 border border-emerald-400/25 block">
                    <div class="shimmer-line"></div>
                    <div class="font-mono-tech text-xs font-bold text-emerald-300">RBAC TERISOLASI</div>
                    <div class="text-lg font-extrabold text-white group-hover:text-yellow-200 transition-colors mt-1">
                        <span class="count-up" data-target="{{ $rooms->count() }}">{{ $rooms->count() }}</span> Ruangan
                    </div>
                    <p class="text-sm text-slate-300 mt-1 leading-relaxed text-justify">Logistik, Ops, SDM, Provost, Perencanaan, Yanma, PID, Keuangan, TAUD &amp; TIK.</p>
                </a>
                <a href="#modul" class="spotlight-card group p-4 sm:p-5 rounded-2xl bg-[#072117]/85 border border-yellow-400/25 block">
                    <div class="shimmer-line"></div>
                    <div class="font-mono-tech text-xs font-bold text-yellow-300">PUSTAKA PRIVAT</div>
                    <div class="text-lg font-extrabold text-white group-hover:text-yellow-200 transition-colors mt-1">
                        <span class="count-up" data-target="{{ $modules->count() }}">{{ $modules->count() }}</span>+ Modul &amp; SOP
                    </div>
                    <p class="text-sm text-slate-300 mt-1 leading-relaxed text-justify">Folder kaca 3D interaktif wajib login personel untuk baca &amp; unduh materi.</p>
                </a>
            </div>
        </div>
    </section>

    {{-- SECTION 2: MENGENAI SATUAN BANTEK (Animated Tactical Dark-Glass & Topographic Showcase) --}}
    <section id="mengenai" class="scroll-mt-24 relative py-20 sm:py-28 topo-about-bg text-slate-100 border-t border-emerald-400/20 overflow-hidden">
        {{-- Animated Topographic Background Lines --}}
        <svg class="animate-contour-drift absolute inset-0 w-[112%] h-[112%] -left-[6%] opacity-[0.075] pointer-events-none" viewBox="0 0 1440 1200" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <path d="M-60 150 C 300 40, 620 280, 980 140 C 1220 40, 1380 180, 1540 110" stroke="#34d399" stroke-width="1.3"/>
            <path d="M-60 390 C 260 280, 560 510, 940 370 C 1200 270, 1360 400, 1540 330" stroke="#facc15" stroke-width="1.1"/>
            <path d="M-60 660 C 320 550, 660 780, 1040 640 C 1260 560, 1400 680, 1540 620" stroke="#34d399" stroke-width="1.2"/>
            <path d="M-60 940 C 290 830, 640 1050, 1020 900 C 1280 800, 1410 920, 1540 870" stroke="#facc15" stroke-width="1.1"/>
        </svg>

        <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
            <div class="max-w-3xl space-y-3 reveal-item">
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-emerald-300 font-mono-tech text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-yellow-400"></span>
                    <span>MENGENAI SATUAN BANTEK</span>
                </span>
                <h2 class="font-prestige text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-white leading-tight">
                    Visi, Misi, Tujuan &amp; Sasaran Prioritas
                    <span class="gold-text-gradient">Satuan Bantuan Teknis</span>
                </h2>
                <p class="text-base sm:text-lg text-slate-200 leading-relaxed text-justify">
                    Ringkasan arah kebijakan dan pedoman operasional berdasarkan Rencana Kerja Satuan Bantuan Teknis Pasukan Gegana dalam mewujudkan postur Brimob yang Prediktif, Responsibilitas, dan Transparansi Berkeadilan (Presisi).
                </p>
            </div>

            {{-- BLOK PIMPINAN SATUAN: KOMANDAN SATUAN BANTUAN TEKNIS (DANSATBANTEK) --}}
            <article class="reveal-item spotlight-card p-6 sm:p-8 lg:p-9 rounded-3xl bg-gradient-to-br from-[#07261b]/95 via-[#051a13]/95 to-[#03100b]/95 border border-yellow-400/35 shadow-[0_24px_60px_rgba(0,0,0,0.5)]">
                <div class="shimmer-line"></div>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-9 items-center">
                    {{-- Bingkai Foto Pimpinan (Portrait 3:4) --}}
                    <div class="lg:col-span-5">
                        <div class="relative max-w-[400px] mx-auto p-1.5 rounded-3xl bg-gradient-to-br from-yellow-400/65 via-emerald-500/45 to-yellow-500/55 shadow-[0_22px_50px_rgba(0,0,0,0.6)] group">
                            <div class="overflow-hidden rounded-[20px] bg-[#03110c] aspect-[3/4]">
                                <img
                                    src="{{ asset($unitOverview['commander']['photo']) }}?v=3"
                                    alt="{{ $unitOverview['commander']['name'] }} — {{ $unitOverview['commander']['title'] }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-full object-cover object-top transition-transform duration-500 group-hover:scale-[1.03]"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Identitas & Arah Komando Pimpinan --}}
                    <div class="lg:col-span-7 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-yellow-400/15 border border-yellow-400/40 font-mono-tech text-xs font-bold text-yellow-300">
                                <span class="w-2 h-2 rounded-full bg-yellow-400 animate-pulse"></span>
                                <span>PIMPINAN SATUAN BANTEK</span>
                            </span>
                            <span class="px-2.5 py-1 rounded-md bg-slate-950/85 border border-emerald-400/30 font-mono-tech text-xs text-emerald-300">
                                {{ $unitOverview['commander']['pasal'] }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <h3 class="font-prestige text-2xl sm:text-3xl font-extrabold text-white leading-tight">
                                {{ $unitOverview['commander']['name'] }}
                            </h3>
                            <p class="text-sm sm:text-base font-bold text-yellow-300">
                                {{ $unitOverview['commander']['title'] }} &mdash; {{ $unitOverview['commander']['subtitle'] }}
                            </p>
                        </div>

                        <blockquote class="p-4 sm:p-5 rounded-2xl bg-[#03120d]/85 border-l-4 border-yellow-400 text-base sm:text-lg text-slate-100 leading-relaxed text-justify">
                            &ldquo;{{ $unitOverview['commander']['message'] }}&rdquo;
                        </blockquote>

                        <div class="space-y-2.5 pt-1">
                            <div class="font-mono-tech text-xs font-bold uppercase tracking-wider text-emerald-300">
                                Peran &amp; Mandat Utama Dansatbantek
                            </div>
                            <ul class="space-y-2.5 text-sm sm:text-[15px] text-slate-200">
                                @foreach ($unitOverview['commander']['mandates'] as $mIdx => $mandate)
                                    <li class="flex items-start gap-3 leading-relaxed">
                                        <span class="mt-0.5 w-6 h-6 rounded-md bg-yellow-400/20 border border-yellow-400/40 text-yellow-300 font-mono-tech text-xs font-bold flex items-center justify-center shrink-0">
                                            0{{ $mIdx + 1 }}
                                        </span>
                                        <span class="text-justify">{{ $mandate }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </article>

            {{-- Visi & Misi Spotlight Cards with 3D Hover Shimmer --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <article class="reveal-item spotlight-card p-7 sm:p-8 rounded-3xl bg-gradient-to-br from-[#08241a]/95 to-[#04140e]/95 border border-emerald-400/30 shadow-xl">
                    <div class="shimmer-line"></div>
                    <div class="flex items-center justify-between gap-2 mb-5">
                        <div class="h-1.5 w-24 rounded-full bg-gradient-to-r from-emerald-400 to-yellow-400"></div>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/30 font-mono-tech text-[11px] font-bold text-emerald-300">HAL. 33 RENJA</span>
                    </div>
                    <div class="font-mono-tech text-xs sm:text-sm font-bold tracking-wider text-emerald-300 uppercase">Visi Satuan Bantek Pasgegana</div>
                    <blockquote class="mt-3 text-lg sm:text-xl font-bold text-white leading-relaxed text-justify">
                        &ldquo;{{ $unitOverview['visi'] }}&rdquo;
                    </blockquote>
                </article>

                <article class="reveal-item spotlight-card p-7 sm:p-8 rounded-3xl bg-gradient-to-br from-[#1d1908]/90 via-[#091e16]/95 to-[#04120d]/95 border border-yellow-400/30 shadow-xl" style="transition-delay: 110ms;">
                    <div class="shimmer-line"></div>
                    <div class="flex items-center justify-between gap-2 mb-5">
                        <div class="h-1.5 w-24 rounded-full bg-gradient-to-r from-yellow-400 to-emerald-400"></div>
                        <span class="px-2.5 py-0.5 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono-tech text-[11px] font-bold text-yellow-300">HAL. 34 RENJA</span>
                    </div>
                    <div class="font-mono-tech text-xs sm:text-sm font-bold tracking-wider text-yellow-300 uppercase">Misi Satuan Bantek Pasgegana</div>
                    <blockquote class="mt-3 text-lg sm:text-xl font-bold text-white leading-relaxed text-justify">
                        &ldquo;{{ $unitOverview['misi'] }}&rdquo;
                    </blockquote>
                </article>
            </div>

            {{-- MARKAS KOMANDO & FASILITAS SATUAN BANTEK (GEDUNG MAKO + LAPANGAN APEL & HELIPAD) --}}
            <div class="space-y-6">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 reveal-item">
                    <div>
                        <span class="font-mono-tech text-xs font-bold text-emerald-300 uppercase tracking-wider">Markas Komando &amp; Fasilitas Satuan</span>
                        <h3 class="font-prestige text-2xl sm:text-3xl font-extrabold text-white mt-1">
                            Gedung Mako &amp; <span class="gold-text-gradient">Lapangan Apel Sat Bantek</span>
                        </h3>
                        <p class="text-sm sm:text-base text-slate-200 mt-1.5 max-w-3xl leading-relaxed text-justify">
                            Potret lingkungan Markas Komando Satuan Bantuan Teknis Pasukan Gegana di Kelapadua, Depok — menampilkan gedung utama serta lapangan apel hijau asri dengan fasilitas helipad siap operasional. Klik foto untuk memperbesar tampilan HD.
                        </p>
                    </div>
                    <a
                        href="{{ $unitOverview['maps_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/40 text-emerald-200 hover:text-yellow-200 font-bold text-xs sm:text-sm transition shrink-0 self-start lg:self-auto"
                    >
                        <svg class="w-4 h-4 text-yellow-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span>Lihat Lokasi di Google Maps &rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    @foreach ($unitOverview['mako_gallery'] as $mkIdx => $mk)
                        <article
                            class="reveal-item spotlight-card rounded-3xl bg-gradient-to-br from-[#072319]/95 via-[#04160f]/95 to-[#030e0a]/95 border {{ $mk['accent'] }} shadow-2xl overflow-hidden flex flex-col justify-between"
                            style="transition-delay: {{ $mkIdx * 120 }}ms;"
                        >
                            <div class="shimmer-line"></div>
                            {{-- Foto HD Interaktif (Klik untuk Lightbox) --}}
                            <div class="p-4 sm:p-5 pb-0">
                                <button
                                    type="button"
                                    onclick="openTunggulLightbox(@js(asset($mk['image']).'?v=1'), @js($mk['judul'] . ' — ' . $mk['subjudul']))"
                                    class="w-full block relative group rounded-2xl overflow-hidden border border-yellow-400/35 bg-[#020a07] shadow-[0_14px_34px_rgba(0,0,0,0.5)] cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-yellow-400"
                                    aria-label="Perbesar {{ $mk['judul'] }}"
                                >
                                    <img
                                        src="{{ asset($mk['image']) }}?v=1"
                                        alt="{{ $mk['judul'] }} — {{ $mk['subjudul'] }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full aspect-[16/10] object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]"
                                    >
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#020d08]/75 via-transparent to-transparent opacity-70 group-hover:opacity-45 transition-opacity duration-300 pointer-events-none"></div>
                                    <span class="absolute top-3 left-3 px-3 py-1 rounded-full backdrop-blur-md shadow-lg border font-mono-tech text-[11px] font-extrabold {{ $mk['badge_class'] }}">
                                        0{{ $mkIdx + 1 }} &bull; {{ $mk['kode'] }}
                                    </span>
                                    <span class="absolute bottom-3 right-3 px-2.5 py-1 rounded-lg bg-slate-950/92 border border-yellow-400/40 font-mono-tech text-[11px] font-bold text-yellow-300 opacity-95 group-hover:opacity-100">
                                        Perbesar HD &#x26F6;
                                    </span>
                                </button>
                            </div>

                            {{-- Keterangan & Highlight Fasilitas --}}
                            <div class="p-5 sm:p-6 space-y-4 flex-1 flex flex-col justify-between">
                                <div class="space-y-2.5">
                                    <div>
                                        <h4 class="font-prestige text-xl sm:text-2xl font-extrabold text-white leading-snug">
                                            {{ $mk['judul'] }}
                                        </h4>
                                        <div class="font-mono-tech text-xs font-bold text-yellow-300/95 mt-1">
                                            {{ $mk['subjudul'] }}
                                        </div>
                                    </div>
                                    <p class="text-sm sm:text-base text-slate-200 leading-relaxed text-justify">
                                        {{ $mk['deskripsi'] }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap gap-2 pt-2 border-t border-white/10">
                                    @foreach ($mk['chips'] as $chip)
                                        <span class="px-3 py-1 rounded-lg bg-slate-950/80 border border-emerald-400/25 text-emerald-200 text-xs font-semibold">
                                            {{ $chip }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- TUNGGUL & FILOSOFI MOTTO SATUAN BANTEK (SAT BANTEK, DEN BANTIS, DEN BANG) --}}
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 reveal-item">
                    <div>
                        <span class="font-mono-tech text-xs font-bold text-yellow-300 uppercase tracking-wider">Pataka, Tunggul &amp; Filosofi Motto</span>
                        <h3 class="font-prestige text-2xl sm:text-3xl font-extrabold text-white mt-1">
                            Tunggul Satuan Bantek, <span class="gold-text-gradient">Den Bantis &amp; Den Bang</span>
                        </h3>
                        <p class="text-sm sm:text-base text-slate-200 mt-1.5 max-w-3xl leading-relaxed text-justify">
                            Simbol kehormatan serta filosofi motto pengabdian Satuan Bantuan Teknis Pasukan Gegana beserta kedua Detasemen jajarannya. Klik gambar Tunggul untuk memperbesar tampilan.
                        </p>
                    </div>
                </div>

                <div class="space-y-6">
                    @foreach ($unitOverview['tunggul_list'] as $tgIdx => $tg)
                        <article
                            class="reveal-item spotlight-card p-6 sm:p-8 rounded-3xl bg-gradient-to-br from-[#072117]/95 via-[#04160f]/95 to-[#030e0a]/95 border {{ $tg['accent'] }} shadow-2xl"
                            style="transition-delay: {{ $tgIdx * 90 }}ms;"
                        >
                            <div class="shimmer-line"></div>
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
                                {{-- Gambar Tunggul HD --}}
                                <div class="lg:col-span-5">
                                    <button
                                        type="button"
                                        onclick="openTunggulLightbox(@js(asset($tg['image']).'?v=3'), @js($tg['judul'] . ' — ' . $tg['motto']))"
                                        class="w-full block relative group rounded-2xl overflow-hidden border-2 border-yellow-400/50 bg-[#020a07] shadow-[0_16px_40px_rgba(0,0,0,0.55)] cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-yellow-400"
                                        aria-label="Perbesar {{ $tg['judul'] }}"
                                    >
                                        <img
                                            src="{{ asset($tg['image']) }}?v=3"
                                            alt="{{ $tg['judul'] }} ({{ $tg['motto'] }})"
                                            loading="lazy"
                                            decoding="async"
                                            class="w-full aspect-[3/2] object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                        >
                                        <span class="absolute bottom-2.5 right-2.5 px-2.5 py-1 rounded-lg bg-slate-950/85 border border-yellow-400/40 font-mono-tech text-[11px] font-bold text-yellow-300 opacity-90 group-hover:opacity-100">
                                            Perbesar HD &#x26F6;
                                        </span>
                                    </button>
                                </div>

                                {{-- Penjelasan Motto & Makna --}}
                                <div class="lg:col-span-7 space-y-4">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="px-3 py-1 rounded-full border font-mono-tech text-xs font-extrabold {{ $tg['badge_class'] }}">
                                            0{{ $tgIdx + 1 }} &bull; {{ $tg['kode'] }}
                                        </span>
                                        <span class="font-mono-tech text-xs text-slate-400 uppercase tracking-wider">Tunggul Resmi</span>
                                    </div>

                                    <div>
                                        <h4 class="font-prestige text-xl sm:text-2xl font-extrabold text-white leading-snug">
                                            {{ $tg['judul'] }}
                                        </h4>
                                        <div class="mt-1.5 font-prestige text-base sm:text-lg font-bold text-yellow-300 tracking-wide">
                                            &ldquo;{{ $tg['motto'] }}&rdquo;
                                        </div>
                                    </div>

                                    <p class="text-sm sm:text-base text-slate-200 leading-relaxed text-justify">
                                        {{ $tg['makna'] }}
                                    </p>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                                        @foreach ($tg['poin'] as $pt)
                                            <div class="p-3.5 rounded-2xl bg-[#03120d]/90 border border-emerald-500/20 space-y-1">
                                                <div class="font-mono-tech text-xs font-extrabold text-yellow-300 uppercase">
                                                    {{ $pt['istilah'] }}
                                                </div>
                                                <p class="text-xs sm:text-sm text-slate-200 leading-relaxed text-justify">
                                                    {{ $pt['arti'] }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- 2 DETASEMEN UTAMA SATUAN BANTEK (DEN BANTIS & DEN BANG) --}}
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 reveal-item">
                    <div>
                        <span class="font-mono-tech text-xs font-bold text-yellow-300 uppercase tracking-wider">Pembagian Unsur Pelaksana Satuan Bantek</span>
                        <h3 class="font-prestige text-2xl sm:text-3xl font-extrabold text-white mt-1">
                            2 Detasemen Utama: <span class="gold-text-gradient">Den Bantis &amp; Den Bang</span>
                        </h3>
                        <p class="text-sm sm:text-base text-slate-200 mt-1.5 max-w-3xl leading-relaxed text-justify">
                            Satuan Bantuan Teknis Pasukan Gegana terbagi menjadi dua Detasemen pelaksana di bawah komando Dansatbantek sesuai pertelaan tugas Pasal 705 &amp; Pasal 706.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    @foreach ($unitOverview['detasemen'] as $denIdx => $den)
                        @php
                            $isBantis = $den['kode'] === 'DEN BANTIS';
                        @endphp
                        <article
                            class="reveal-item spotlight-card p-6 sm:p-7 rounded-3xl {{ $isBantis ? 'bg-gradient-to-br from-[#072419]/95 via-[#051912]/95 to-[#03100b]/95 border-emerald-400/35' : 'bg-gradient-to-br from-[#1d1807]/90 via-[#071d15]/95 to-[#03100b]/95 border-yellow-400/35' }} border shadow-2xl flex flex-col justify-between gap-5"
                            style="transition-delay: {{ $denIdx * 120 }}ms;"
                        >
                            <div class="shimmer-line"></div>
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full {{ $isBantis ? 'bg-emerald-400/15 border-emerald-400/40 text-emerald-300' : 'bg-yellow-400/15 border-yellow-400/40 text-yellow-300' }} border font-mono-tech text-xs font-extrabold">
                                        <span class="w-2 h-2 rounded-full {{ $isBantis ? 'bg-emerald-400' : 'bg-yellow-400' }} animate-pulse"></span>
                                        <span>0{{ $denIdx + 1 }} &bull; {{ $den['kode'] }}</span>
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-slate-950/90 border border-slate-700 font-mono-tech text-[11px] text-slate-300">
                                        {{ $den['pasal'] }}
                                    </span>
                                </div>

                                <div>
                                    <h4 class="text-xl sm:text-2xl font-bold text-white leading-snug">{{ $den['nama'] }}</h4>
                                    <div class="text-xs sm:text-sm font-mono-tech text-emerald-300/90 mt-1.5">{{ $den['pimpinan'] }}</div>
                                    <p class="mt-3 text-sm sm:text-base text-slate-200 leading-relaxed text-justify">{{ $den['ringkasan'] }}</p>
                                </div>

                                {{-- Capability Pills --}}
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($den['tags'] as $tag)
                                        <span class="px-3 py-1 rounded-lg bg-slate-950/80 border {{ $isBantis ? 'border-emerald-500/30 text-emerald-200' : 'border-yellow-400/30 text-yellow-200' }} text-xs font-semibold">
                                            {{ $tag }}
                                        </span>
                                    @endforeach
                                </div>

                                {{-- Pertelaan Tugas List --}}
                                <div class="pt-4 border-t border-white/10 space-y-3">
                                    <div class="font-mono-tech text-xs sm:text-sm font-bold uppercase tracking-wider {{ $isBantis ? 'text-emerald-300' : 'text-yellow-300' }}">
                                        Ringkasan Pertelaan Tugas ({{ count($den['tugas']) }} Poin)
                                    </div>
                                    <ul class="space-y-3 text-sm sm:text-[15px] text-slate-100">
                                        @foreach ($den['tugas'] as $tIdx => $tugas)
                                            <li class="flex items-start gap-3 leading-relaxed">
                                                <span class="mt-0.5 w-6 h-6 rounded-md {{ $isBantis ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/35' : 'bg-yellow-400/20 text-yellow-300 border-yellow-400/35' }} border font-mono-tech text-xs font-bold flex items-center justify-center shrink-0">
                                                    {{ chr(97 + $tIdx) }}
                                                </span>
                                                <span class="text-justify">{{ $tugas }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- Interactive Animated Tabs: 5 Tujuan Strategis vs 6 Sasaran Prioritas --}}
            <div class="reveal-item rounded-3xl bg-[#04150f]/95 border border-emerald-400/25 shadow-xl p-6 sm:p-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-emerald-400/15 pb-5">
                    <div>
                        <h3 class="text-xl sm:text-2xl font-bold text-white">Arah Strategis Satuan Bantuan Teknis</h3>
                        <p class="text-sm text-slate-300 mt-1">Klik tab atau arahkan kursor pada tiap kartu untuk menelusuri 5 Tujuan Strategis dan 6 Sasaran Prioritas.</p>
                    </div>
                    <div class="inline-flex p-1 rounded-2xl bg-slate-950/90 border border-yellow-400/25 text-xs sm:text-sm font-bold">
                        <button
                            type="button"
                            id="btn-tab-tujuan"
                            onclick="switchAboutTab('tujuan')"
                            class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-yellow-400 text-[#02140d] shadow-md cursor-pointer transition-all duration-300"
                        >
                            5 Tujuan Strategis
                        </button>
                        <button
                            type="button"
                            id="btn-tab-sasaran"
                            onclick="switchAboutTab('sasaran')"
                            class="px-4 py-2.5 rounded-xl text-slate-300 hover:text-yellow-300 cursor-pointer transition-all duration-300"
                        >
                            6 Sasaran Prioritas
                        </button>
                    </div>
                </div>

                {{-- Tab Panel: 5 Tujuan Strategis (Interactive Timeline Steps) --}}
                <div id="panel-tab-tujuan" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($unitOverview['tujuan'] as $idx => $tujuan)
                        <div class="spotlight-card group p-5 sm:p-6 rounded-2xl bg-[#071f17]/90 border border-emerald-500/20 flex items-start gap-4">
                            <div class="shimmer-line"></div>
                            <span class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-yellow-400 text-[#02140d] font-mono-tech text-sm font-extrabold flex items-center justify-center shrink-0 shadow-lg transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                                0{{ $idx + 1 }}
                            </span>
                            <div class="space-y-1.5">
                                <div class="font-mono-tech text-xs font-bold text-emerald-400 uppercase tracking-wider">Tujuan Strategis #0{{ $idx + 1 }}</div>
                                <p class="text-sm sm:text-base text-slate-100 leading-relaxed text-justify">{{ $tujuan }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tab Panel: 6 Sasaran Prioritas --}}
                <div id="panel-tab-sasaran" class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($unitOverview['sasaran_prioritas'] as $sp)
                        <div class="spotlight-card group p-5 sm:p-6 rounded-2xl bg-[#071f17]/90 border border-yellow-400/20 space-y-3">
                            <div class="shimmer-line"></div>
                            <div class="flex items-center justify-between">
                                <span class="inline-block px-3 py-1 rounded-lg bg-yellow-400/15 border border-yellow-400/40 font-mono-tech text-xs font-bold text-yellow-300 transition-transform duration-300 group-hover:scale-105">
                                    {{ $sp['kode'] }}
                                </span>
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400/80 group-hover:bg-yellow-400 transition-colors"></span>
                            </div>
                            <h4 class="text-base font-bold text-white leading-snug">{{ $sp['judul'] }}</h4>
                            <p class="text-sm text-slate-200 leading-relaxed text-justify">{{ $sp['uraian'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Struktur Ruangan & Fungsi Satuan Bantek --}}
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 reveal-item">
                    <div>
                        <span class="font-mono-tech text-xs font-bold text-yellow-300 uppercase tracking-wider">Struktur Bidang &amp; Sistem Ruangan</span>
                        <h3 class="text-xl sm:text-2xl font-bold text-white mt-1">
                            {{ $rooms->count() }} Ruangan Operasional Terintegrasi
                        </h3>
                    </div>
                    <a href="{{ route('login') }}" class="text-xs sm:text-sm font-bold text-emerald-300 hover:text-yellow-300 inline-flex items-center gap-1.5 transition group">
                        <span>Masuk ke ruangan sesuai akun personel</span>
                        <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">&rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($rooms as $rIdx => $room)
                        <div class="reveal-item spotlight-card group p-5 sm:p-6 rounded-2xl bg-[#071d15]/90 border border-emerald-500/20 flex flex-col justify-between gap-3.5" style="transition-delay: {{ ($rIdx % 4) * 60 }}ms;">
                            <div class="shimmer-line"></div>
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="px-3 py-1 rounded-lg bg-yellow-400/15 border border-yellow-400/35 font-mono-tech text-xs font-bold text-yellow-300">
                                            {{ $room->code }}
                                        </span>
                                        <h4 class="text-base sm:text-lg font-bold text-white group-hover:text-yellow-200 transition-colors">{{ $room->name }}</h4>
                                    </div>
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shrink-0" title="Ruangan Aktif"></span>
                                </div>
                                <p class="mt-3 text-sm text-slate-200 leading-relaxed text-justify">{{ $room->description }}</p>
                            </div>
                            <div class="pt-3 border-t border-emerald-500/15 flex items-center justify-between text-xs font-mono-tech text-emerald-400/85">
                                <span>RBAC TERISOLASI</span>
                                <span class="opacity-0 group-hover:opacity-100 transition-opacity text-yellow-300 font-bold">Akses via Login &rarr;</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 3: MODUL PEMBELAJARAN SATUAN BANTEK (Interactive 3D Glass Folder Picker!) --}}
    @php
        $folderGroups = [
            [
                'key' => \App\Models\LearningModule::BIDANG_DEN_BANG,
                'label' => 'Den Bang',
                'subtitle' => 'Detasemen Pengembangan',
                'accent' => 'text-emerald-300',
            ],
            [
                'key' => \App\Models\LearningModule::BIDANG_DEN_BANTIS,
                'label' => 'Den Bantis',
                'subtitle' => 'Detasemen Bantuan Teknis',
                'accent' => 'text-yellow-300',
            ],
            [
                'key' => \App\Models\LearningModule::BIDANG_PERATURAN,
                'label' => 'Peraturan',
                'subtitle' => 'Peraturan, Perkap & SOP',
                'accent' => 'text-cyan-300',
            ],
        ];
    @endphp

    <section id="modul" class="scroll-mt-24 relative py-20 sm:py-28 topo-dark-bg text-slate-100 border-t border-yellow-400/20 overflow-hidden">
        <svg class="animate-contour-drift absolute inset-0 w-[110%] h-[110%] -left-[5%] opacity-[0.07] pointer-events-none" viewBox="0 0 1440 900" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <path d="M-80 180 C 260 80, 560 310, 920 190 C 1180 100, 1340 210, 1540 140" stroke="#facc15" stroke-width="1.3"/>
            <path d="M-80 540 C 280 430, 620 660, 1020 510 C 1270 420, 1390 530, 1540 470" stroke="#34d399" stroke-width="1.2"/>
        </svg>

        <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 reveal-item">
                <div class="max-w-2xl space-y-3">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-yellow-400/15 border border-yellow-400/35 text-yellow-300 font-mono-tech text-xs font-bold">
                        MODUL PEMBELAJARAN SATUAN BANTEK
                    </span>
                    <h2 class="font-prestige text-3xl sm:text-4xl font-extrabold text-white leading-tight">
                        Pilih Folder Materi &amp; SOP Pembelajaran
                    </h2>
                    <p class="text-base sm:text-lg text-slate-200 leading-relaxed text-justify">
                        Arahkan kursor atau klik folder interaktif di bawah untuk membuka berkas pembelajaran Satuan Bantek.
                        @guest
                            <span class="text-yellow-300 font-semibold">Login khusus modul menggunakan Nama Lengkap &amp; NRP personel SDM untuk membaca pratinjau PDF dan mengunduh materi.</span>
                        @endguest
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @auth
                        <a
                            href="{{ route('modules.index') }}"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-extrabold text-xs sm:text-sm transition hover:-translate-y-0.5"
                        >
                            <span>Buka Semua Modul</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <a
                            href="{{ route('modules.index') }}"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-yellow-400 hover:from-emerald-400 hover:to-yellow-300 text-[#02140d] font-extrabold text-xs sm:text-sm transition hover:-translate-y-0.5"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span>Login &amp; Akses Pustaka Modul</span>
                        </a>
                    @endauth
                </div>
            </div>

            {{-- 3 INTERACTIVE 3D GLASS FOLDER CARDS --}}
            <div class="folder-stage grid grid-cols-1 md:grid-cols-3 gap-7 pt-4">
                @foreach ($folderGroups as $fIdx => $folder)
                    @php
                        $folderModules = $modules->filter(fn ($m) => ($m->bidang ?? \App\Models\LearningModule::BIDANG_DEN_BANG) === $folder['key'])->values();
                        $totalInBidang = (int) ($bidangCounts[$folder['key']] ?? $folderModules->count());
                        $sheet1 = $folderModules->get(0);
                        $sheet2 = $folderModules->get(1) ?? $sheet1;
                    @endphp
                    <div
                        role="button"
                        tabindex="0"
                        data-folder-key="{{ $folder['key'] }}"
                        onclick="selectModuleFolder(@js($folder['key']), this)"
                        onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectModuleFolder(@js($folder['key']), this); }"
                        class="reveal-item bantek-folder group"
                        style="transition-delay: {{ $fIdx * 110 }}ms;"
                        aria-label="Buka folder {{ $folder['label'] }} ({{ $totalInBidang }} modul)"
                    >
                        {{-- Folder Back Tab + Body --}}
                        <div class="bantek-folder-tab"></div>
                        <div class="bantek-folder-back"></div>

                        {{-- 3 Fanned Preview Sheets Inside Folder --}}
                        <div class="folder-sheets">
                            <div class="folder-sheet folder-sheet-1">
                                <div class="flex items-center justify-between text-[9px] font-mono-tech text-emerald-300">
                                    <span>SAT BANTEK</span>
                                    <span>PDF</span>
                                </div>
                                <div class="mt-2 h-1.5 w-3/4 rounded bg-emerald-300/35"></div>
                                <div class="mt-1.5 h-1.5 w-1/2 rounded bg-emerald-300/20"></div>
                            </div>

                            <div class="folder-sheet folder-sheet-2">
                                <div class="flex items-center justify-between">
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-800 text-yellow-300 font-mono-tech text-[8px] font-bold uppercase">MODUL RESMI</span>
                                    <span class="font-mono-tech text-[8px] font-bold text-slate-500">SATYA ACITYA</span>
                                </div>
                                <div class="mt-1.5 text-[10px] font-extrabold text-slate-900 leading-tight line-clamp-2">
                                    {{ $sheet1 ? $sheet1->title : $folder['label'] }}
                                </div>
                                <div class="mt-1 text-[8px] text-slate-500 truncate">
                                    {{ $folder['subtitle'] }}
                                </div>
                            </div>

                            <div class="folder-sheet folder-sheet-3">
                                <div class="flex items-center justify-between text-[9px] font-mono-tech text-yellow-300">
                                    <span>{{ strtoupper($sheet2?->file_type ?? 'PDF') }}</span>
                                    <span>PRIVAT</span>
                                </div>
                                <div class="mt-1.5 text-[10px] font-bold text-slate-100 leading-tight line-clamp-2">
                                    {{ $sheet2 ? $sheet2->title : 'Arsip Materi Pembelajaran' }}
                                </div>
                            </div>
                        </div>

                        {{-- Front Translucent Glass Pocket --}}
                        <div class="bantek-folder-front p-5 flex flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded-full bg-white/10 border border-white/15 font-mono-tech text-[10px] {{ $folder['accent'] }}">
                                    FOLDER 0{{ $fIdx + 1 }}
                                </span>
                                <span class="folder-hint text-[10px] font-mono-tech text-slate-300/80 group-hover:text-yellow-300 transition-colors">
                                    Klik untuk buka &darr;
                                </span>
                            </div>

                            <div class="flex items-end justify-between gap-3">
                                <div>
                                    <div class="font-mono-tech text-3xl font-extrabold text-white leading-none">
                                        {{ $totalInBidang }}
                                    </div>
                                    <div class="mt-1 text-base font-bold text-white">{{ $folder['label'] }}</div>
                                    <div class="text-xs text-slate-300 mt-0.5">{{ $folder['subtitle'] }}</div>
                                </div>

                                <span
                                    aria-hidden="true"
                                    class="w-11 h-11 rounded-2xl bg-white/8 border border-white/15 group-hover:bg-yellow-400 group-hover:text-[#02140d] group-hover:border-yellow-300 flex items-center justify-center font-mono-tech text-xs font-bold tracking-widest text-slate-200 transition-all duration-300 shrink-0"
                                >
                                    &bull;&bull;&bull;
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Active Folder Indicator + Category Filter Chips --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-emerald-500/15">
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter kategori modul">
                    <button
                        type="button"
                        id="filter-all-btn"
                        data-filter-category="all"
                        onclick="filterProfileModules('all', this)"
                        class="module-filter-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-yellow-400 text-[#02140d] cursor-pointer transition"
                    >
                        Semua Kategori ({{ $modules->count() }})
                    </button>
                    @foreach ($categories as $cat)
                        <button
                            type="button"
                            data-filter-category="{{ $cat }}"
                            onclick="filterProfileModules(@js($cat), this)"
                            class="module-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-900/90 border border-emerald-500/25 text-slate-300 hover:border-yellow-400/50 hover:text-yellow-300 cursor-pointer transition"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
                <span id="active-folder-status" class="font-mono-tech text-[11px] text-emerald-300">
                    Menampilkan semua {{ $modules->count() }} modul
                </span>
            </div>

            {{-- Module Cards Grid --}}
            <div id="profile-modules-grid" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @forelse ($modules as $modIdx => $mod)
                    <article
                        data-module-bidang="{{ $mod->bidang ?? \App\Models\LearningModule::BIDANG_DEN_BANG }}"
                        data-module-category="{{ $mod->category }}"
                        class="reveal-item profile-module-card spotlight-card p-6 rounded-2xl bg-[#061c14]/90 border border-emerald-500/25 flex flex-col justify-between gap-5"
                        style="transition-delay: {{ ($modIdx % 4) * 75 }}ms;"
                    >
                        <div class="shimmer-line"></div>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 font-mono-tech text-[11px] font-semibold text-emerald-300">
                                    {{ $mod->category }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono-tech text-[10px] font-bold text-yellow-300 uppercase">
                                    {{ strtoupper($mod->file_type) }} &bull; {{ $mod->formattedFileSize() }}
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-white leading-snug">
                                {{ $mod->title }}
                            </h3>

                            <p class="text-sm text-slate-200 leading-relaxed text-justify">
                                {{ $mod->summary ?: 'Materi pembelajaran resmi Satuan Bantuan Teknis Pasukan Gegana.' }}
                            </p>
                        </div>

                        <div class="pt-4 border-t border-emerald-500/15 space-y-3.5">
                            <div class="flex items-center justify-between text-xs font-mono-tech text-slate-300">
                                <span>{{ $mod->room ? $mod->room->name : 'Lintas Satuan Bantek' }}</span>
                                <span>{{ $mod->download_count }} unduhan</span>
                            </div>

                            @auth
                                <div class="flex items-center gap-2.5">
                                    <a
                                        href="{{ route('modules.show', $mod) }}"
                                        class="flex-1 py-2.5 px-3.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-300 font-bold text-sm text-center transition"
                                    >
                                        Baca Materi
                                    </a>
                                    <a
                                        href="{{ route('modules.download', $mod) }}"
                                        class="py-2.5 px-4 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-[#02140d] font-extrabold text-sm transition"
                                    >
                                        Unduh
                                    </a>
                                </div>
                            @else
                                <a
                                    href="{{ route('modules.show', $mod) }}"
                                    class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-slate-950/90 hover:bg-yellow-400 border border-yellow-400/35 text-yellow-300 hover:text-[#02140d] font-bold text-sm transition"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                    </svg>
                                    <span>Login untuk Baca &amp; Unduh</span>
                                </a>
                            @endauth
                        </div>
                    </article>
                @empty
                    <div class="col-span-full p-8 rounded-2xl bg-slate-950/70 border border-dashed border-emerald-500/30 text-center text-sm text-slate-400">
                        Belum ada modul pembelajaran yang dipublikasikan. Silakan login sebagai Admin untuk mengunggah modul.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- SECTION 4: KANAL MEDIA SOSIAL RESMI SATUAN BANTEK --}}
    <section id="sosmed" class="scroll-mt-24 relative py-20 sm:py-24 topo-about-bg text-slate-100 border-t border-emerald-400/20 overflow-hidden">
        <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 reveal-item">
                <div class="max-w-2xl space-y-3">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-emerald-300 font-mono-tech text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>MEDIA SOSIAL RESMI SAT BANTEK</span>
                    </span>
                    <h2 class="font-prestige text-3xl sm:text-4xl font-extrabold text-white leading-tight">
                        Terhubung Langsung dengan <span class="gold-text-gradient">Kanal Resmi Satuan</span>
                    </h2>
                    <p class="text-base sm:text-lg text-slate-200 leading-relaxed text-justify">
                        Klik salah satu kartu akun di bawah untuk langsung menuju halaman resmi media sosial maupun saluran informasi Satuan Bantuan Teknis Pasukan Gegana.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 self-start lg:self-auto">
                    <a
                        href="{{ $unitOverview['maps_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/45 text-emerald-200 font-mono-tech text-xs font-bold transition"
                    >
                        <svg class="w-4 h-4 text-emerald-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span>Lokasi Google Maps</span>
                        <span aria-hidden="true">&nearr;</span>
                    </a>
                    <a
                        href="{{ $unitOverview['linktree_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-950/90 hover:bg-slate-900 border border-yellow-400/35 text-yellow-300 font-mono-tech text-xs font-bold transition"
                    >
                        <span>Tautan Linktree Resmi</span>
                        <span aria-hidden="true">&nearr;</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($unitOverview['social_links'] as $sIdx => $soc)
                    <a
                        href="{{ $soc['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Buka {{ $soc['name'] }} resmi Satuan Bantek ({{ $soc['handle'] }})"
                        class="reveal-item spotlight-card group p-5 sm:p-6 rounded-2xl bg-gradient-to-br {{ $soc['accent_bg'] }} bg-[#061c14]/90 border border-emerald-500/25 {{ $soc['accent_border'] }} flex flex-col justify-between gap-4"
                        style="transition-delay: {{ ($sIdx % 3) * 75 }}ms;"
                    >
                        <div class="shimmer-line"></div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-12 h-12 rounded-2xl bg-slate-950/90 border border-white/15 {{ $soc['icon_color'] }} flex items-center justify-center shrink-0 shadow-lg transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                                    <x-social-icon :platform="$soc['key']" class="w-6 h-6" />
                                </div>
                                <div class="min-w-0">
                                    <div class="text-base sm:text-lg font-bold text-white group-hover:text-yellow-200 transition-colors truncate">
                                        {{ $soc['name'] }}
                                    </div>
                                    <div class="font-mono-tech text-xs {{ $soc['icon_color'] }} truncate">
                                        {{ $soc['handle'] }}
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-950/80 border border-white/10 font-mono-tech text-[11px] font-bold text-slate-300 group-hover:bg-yellow-400 group-hover:text-[#02140d] group-hover:border-yellow-300 transition shrink-0">
                                Buka &nearr;
                            </span>
                        </div>

                        <p class="text-sm text-slate-200 leading-relaxed text-justify">
                            {{ $soc['desc'] }}
                        </p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- PERTANYAAN UMUM (FAQ) --}}
    <section id="faq" class="bg-[#030f0b] border-t border-emerald-500/15 py-12 text-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="text-center space-y-1 mb-6">
                <span class="font-mono-tech text-[11px] font-bold uppercase tracking-widest text-yellow-300">Informasi Singkat</span>
                <h2 class="font-prestige text-xl sm:text-2xl font-extrabold text-white">Pertanyaan Umum Satuan Bantek</h2>
            </div>
            <details class="group rounded-xl bg-slate-950/75 border border-emerald-500/25 p-4">
                <summary class="cursor-pointer font-bold text-sm sm:text-base text-white flex items-center justify-between gap-3">
                    <span>Apa itu Satuan Bantuan Teknis Pasukan Gegana?</span>
                    <span class="text-yellow-300 font-mono-tech text-xs">+</span>
                </summary>
                <p class="mt-2.5 text-sm text-slate-300 leading-relaxed">{{ $unitOverview['role_summary'] }}</p>
            </details>
            <details class="group rounded-xl bg-slate-950/75 border border-emerald-500/25 p-4">
                <summary class="cursor-pointer font-bold text-sm sm:text-base text-white flex items-center justify-between gap-3">
                    <span>Apa saja detasemen jajaran di bawah Satuan Bantuan Teknis?</span>
                    <span class="text-yellow-300 font-mono-tech text-xs">+</span>
                </summary>
                <p class="mt-2.5 text-sm text-slate-300 leading-relaxed">Satuan Bantuan Teknis membawahi dua detasemen utama: Detasemen Bantuan Teknis &amp; Taktis (Den Bantis) dan Detasemen Pengembangan (Den Bang).</p>
            </details>
            <details class="group rounded-xl bg-slate-950/75 border border-emerald-500/25 p-4">
                <summary class="cursor-pointer font-bold text-sm sm:text-base text-white flex items-center justify-between gap-3">
                    <span>Bagaimana cara mengakses modul pembelajaran Satuan Bantek?</span>
                    <span class="text-yellow-300 font-mono-tech text-xs">+</span>
                </summary>
                <p class="mt-2.5 text-sm text-slate-300 leading-relaxed">Personel terdaftar dapat masuk melalui halaman Login Pustaka Modul menggunakan Nama Lengkap dan NRP personel yang tersinkronisasi dari Ruang SDM.</p>
            </details>
        </div>
    </section>

    {{-- FOOTER RESMI --}}
    <footer class="bg-[#020b08] border-t border-yellow-400/20 py-12 text-slate-400">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-8">
            <div class="flex items-center gap-4">
                <img
                    src="{{ asset('assets/images/logo-satuan.png') }}"
                    alt="Logo Satuan Bantek"
                    class="w-12 h-12 object-contain"
                >
                <div>
                    <div class="font-prestige text-base sm:text-lg font-extrabold text-yellow-300">
                        {{ $unitOverview['official_name'] }}
                    </div>
                    <div class="text-sm text-slate-300 mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                        <span>{{ $unitOverview['parent_command'] }}</span>
                        <span aria-hidden="true">&bull;</span>
                        <a
                            href="{{ $unitOverview['maps_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            title="Buka lokasi markas Satuan Bantek di Google Maps"
                            class="inline-flex items-center gap-1 text-emerald-300 hover:text-yellow-300 underline decoration-emerald-400/50 underline-offset-4 transition"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span>{{ $unitOverview['location'] }}</span>
                        </a>
                    </div>
                    <div class="font-mono-tech text-xs text-emerald-400/90 mt-1">
                        {{ $unitOverview['emblem_motto'] }} &bull; &copy; {{ now('Asia/Jakarta')->year }}
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 text-sm font-semibold">
                <a href="#profile" class="hover:text-yellow-300 transition">Profile</a>
                <a href="#mengenai" class="hover:text-yellow-300 transition">Mengenai</a>
                <a href="#modul" class="hover:text-yellow-300 transition">Modul</a>
                <a href="#sosmed" class="hover:text-yellow-300 transition">Sosmed</a>
                @auth
                    @if ($dashboardUrl)
                        <a href="{{ $dashboardUrl }}" class="px-3.5 py-1.5 rounded-lg bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 hover:bg-emerald-500/30 transition">
                            {{ $dashboardLabel }}
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-lg bg-yellow-400/15 border border-yellow-400/35 text-yellow-300 hover:bg-yellow-400 hover:text-[#02140d] transition">
                        Login Komando
                    </a>
                @endauth
            </div>
        </div>
    </footer>

    {{-- LIGHTBOX PERBESAR TUNGGUL HD --}}
    <div
        id="tunggul-lightbox"
        class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/90 backdrop-blur-md p-4"
        onclick="closeTunggulLightbox()"
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau Tunggul HD"
    >
        <div id="tunggul-lightbox-dialog" class="relative max-w-4xl w-full space-y-3" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between gap-3">
                <div id="tunggul-lightbox-caption" class="font-prestige text-sm sm:text-base font-bold text-yellow-300"></div>
                <button
                    type="button"
                    onclick="closeTunggulLightbox()"
                    class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-rose-950 border border-yellow-400/35 text-xs font-bold text-slate-100 transition-colors cursor-pointer"
                >
                    Tutup &times;
                </button>
            </div>
            <div class="rounded-2xl overflow-hidden border-2 border-yellow-400/60 bg-slate-950 shadow-2xl">
                <img id="tunggul-lightbox-img" src="" alt="Tunggul HD" class="w-full h-auto">
            </div>
        </div>
    </div>

    <script>
        let lightboxCloseTimer = null;

        function openTunggulLightbox(src, caption) {
            const modal = document.getElementById('tunggul-lightbox');
            const img = document.getElementById('tunggul-lightbox-img');
            const cap = document.getElementById('tunggul-lightbox-caption');
            if (!modal || !img) return;
            if (lightboxCloseTimer) {
                clearTimeout(lightboxCloseTimer);
                lightboxCloseTimer = null;
            }
            img.src = src;
            if (cap) cap.textContent = caption || '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                modal.classList.add('is-open');
            });
        }

        function closeTunggulLightbox() {
            const modal = document.getElementById('tunggul-lightbox');
            if (!modal) return;
            modal.classList.remove('is-open');
            lightboxCloseTimer = setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                lightboxCloseTimer = null;
            }, 320);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeTunggulLightbox();
        });

        let activeFolderKey = null;

        function switchAboutTab(tab) {
            const tujuanPanel = document.getElementById('panel-tab-tujuan');
            const sasaranPanel = document.getElementById('panel-tab-sasaran');
            const btnTujuan = document.getElementById('btn-tab-tujuan');
            const btnSasaran = document.getElementById('btn-tab-sasaran');
            if (!tujuanPanel || !sasaranPanel) return;

            const isTujuan = tab === 'tujuan';
            tujuanPanel.classList.toggle('hidden', !isTujuan);
            sasaranPanel.classList.toggle('hidden', isTujuan);

            const shownPanel = isTujuan ? tujuanPanel : sasaranPanel;
            shownPanel.classList.remove('panel-animate-in');
            void shownPanel.offsetWidth;
            shownPanel.classList.add('panel-animate-in');

            btnTujuan.className = isTujuan
                ? 'px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-yellow-400 text-[#02140d] shadow-md cursor-pointer transition-all duration-300'
                : 'px-4 py-2.5 rounded-xl text-slate-300 hover:text-yellow-300 cursor-pointer transition-all duration-300';
            btnSasaran.className = !isTujuan
                ? 'px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-yellow-400 text-[#02140d] shadow-md cursor-pointer transition-all duration-300'
                : 'px-4 py-2.5 rounded-xl text-slate-300 hover:text-yellow-300 cursor-pointer transition-all duration-300';
        }

        function updateFilterPills(activeCategory) {
            document.querySelectorAll('.module-filter-btn').forEach((btn) => {
                const isMatch = btn.getAttribute('data-filter-category') === activeCategory;
                btn.className = isMatch
                    ? 'module-filter-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-yellow-400 text-[#02140d] cursor-pointer transition'
                    : 'module-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-900/90 border border-emerald-500/25 text-slate-300 hover:border-yellow-400/50 hover:text-yellow-300 cursor-pointer transition';
            });
        }

        function animateVisibleModuleCards() {
            let delay = 0;
            document.querySelectorAll('.profile-module-card:not(.hidden)').forEach((card) => {
                card.classList.remove('module-card-enter');
                void card.offsetWidth;
                card.style.animationDelay = delay + 'ms';
                card.classList.add('module-card-enter');
                delay += 65;
            });
        }

        function selectModuleFolder(folderKey, folderEl) {
            const statusEl = document.getElementById('active-folder-status');
            const isClosing = activeFolderKey === folderKey;

            document.querySelectorAll('.bantek-folder').forEach((el) => {
                el.classList.remove('is-open');
                const hint = el.querySelector('.folder-hint');
                if (hint) hint.textContent = 'Klik untuk buka ↓';
            });

            if (isClosing) {
                activeFolderKey = null;
                filterProfileModules('all', document.getElementById('filter-all-btn'));
                return;
            }

            activeFolderKey = folderKey;
            if (folderEl) {
                folderEl.classList.add('is-open');
                const hint = folderEl.querySelector('.folder-hint');
                if (hint) hint.textContent = 'Folder Terbuka ✓';
            }
            updateFilterPills('__none__');

            let shownCount = 0;
            document.querySelectorAll('.profile-module-card').forEach((card) => {
                const cardBidang = card.getAttribute('data-module-bidang');
                const visible = cardBidang === folderKey;
                card.classList.toggle('hidden', !visible);
                if (visible) shownCount++;
            });

            if (statusEl) {
                statusEl.textContent = `Folder ${folderKey} dibuka: ${shownCount} modul ditemukan (klik lagi untuk tampilkan semua)`;
            }

            animateVisibleModuleCards();

            const grid = document.getElementById('profile-modules-grid');
            if (grid) {
                grid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function filterProfileModules(category, activeBtn) {
            activeFolderKey = null;
            document.querySelectorAll('.bantek-folder').forEach((el) => {
                el.classList.remove('is-open');
                const hint = el.querySelector('.folder-hint');
                if (hint) hint.textContent = 'Klik untuk buka ↓';
            });
            updateFilterPills(category);

            let shownCount = 0;
            document.querySelectorAll('.profile-module-card').forEach((card) => {
                const cardCat = card.getAttribute('data-module-category');
                const visible = category === 'all' || cardCat === category;
                card.classList.toggle('hidden', !visible);
                if (visible) shownCount++;
            });

            const statusEl = document.getElementById('active-folder-status');
            if (statusEl) {
                statusEl.textContent = category === 'all'
                    ? `Menampilkan semua ${shownCount} modul`
                    : `Filter ${category}: ${shownCount} modul`;
            }

            animateVisibleModuleCards();
        }

        (function initProfileInteractive() {
            // 1. Live Server-Synced WIB Clock
            const clockEl = document.getElementById('profile-wib-clock');
            const serverStartMs = Date.parse(@json(now('Asia/Jakarta')->toIso8601String()));
            const clientStartMs = Date.now();
            const fmt = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });
            function updateClock() {
                if (!clockEl) return;
                const nowDate = new Date(serverStartMs + (Date.now() - clientStartMs));
                clockEl.textContent = fmt.format(nowDate).replace(/\./g, ':') + ' WIB';
            }
            updateClock();
            setInterval(updateClock, 1000);

            // 2. Sliding Navbar Pill + Floating Crest Beacon (Zero Layout Thrashing on Scroll)
            const navWrap = document.getElementById('nav-links-wrap');
            const pillSlider = document.getElementById('nav-pill-slider');
            const beacon = document.getElementById('nav-beacon');
            const navLinks = Array.from(document.querySelectorAll('.nav-link[data-nav-section]'));
            const sections = ['profile', 'mengenai', 'modul', 'sosmed']
                .map((id) => document.getElementById(id))
                .filter(Boolean);
            const scrollProgressBar = document.getElementById('portal-scroll-progress');

            let cachedSectionTops = [];
            let cachedMaxScroll = 1;
            let lastActiveSection = null;
            let navScrollRaf = null;

            function measureLayoutMetrics() {
                cachedSectionTops = sections.map((sec) => ({
                    id: sec.id,
                    top: sec.offsetTop,
                }));
                cachedMaxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            }

            function positionNavPill(activeLink) {
                if (!activeLink || !navWrap || !pillSlider) return;
                const left = activeLink.offsetLeft;
                const width = activeLink.offsetWidth;
                pillSlider.style.width = width + 'px';
                pillSlider.style.transform = `translate3d(${left}px, 0, 0)`;
                if (beacon) {
                    const beaconX = left + (width / 2) - (beacon.offsetWidth / 2);
                    beacon.style.transform = `translate3d(${beaconX}px, 0, 0)`;
                }
                navLinks.forEach((link) => {
                    const isActive = link === activeLink;
                    link.classList.toggle('text-[#02140d]', isActive);
                    link.classList.toggle('font-bold', isActive);
                    link.classList.toggle('text-slate-200', !isActive);
                });
            }

            function updateActiveNav(forceUpdate = false) {
                const scrollPos = window.scrollY + 180;
                let current = 'profile';
                for (let i = 0; i < cachedSectionTops.length; i++) {
                    if (cachedSectionTops[i].top <= scrollPos) {
                        current = cachedSectionTops[i].id;
                    }
                }
                if (forceUpdate || current !== lastActiveSection) {
                    lastActiveSection = current;
                    const activeLink = navLinks.find((l) => l.getAttribute('data-nav-section') === current) || navLinks[0];
                    positionNavPill(activeLink);
                }
            }

            function syncScrollProgressAndNav() {
                navScrollRaf = null;
                updateActiveNav(false);
                const navbar = document.getElementById('floating-navbar');
                if (navbar) {
                    navbar.classList.toggle('is-scrolled', window.scrollY > 36);
                }
                if (scrollProgressBar) {
                    const pct = Math.min(1, Math.max(0, window.scrollY / cachedMaxScroll));
                    scrollProgressBar.style.transform = `scaleX(${pct.toFixed(4)}) translateZ(0)`;
                }
            }

            // 3. Fluid Staggered Scroll-Reveal Observer + Auto-Pause Hero Animations When Off-Screen
            const profileSection = document.getElementById('profile');
            if (profileSection && 'IntersectionObserver' in window) {
                const heroPauseObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        profileSection.classList.toggle('hero-paused', !entry.isIntersecting);
                    });
                }, { threshold: 0.02 });
                heroPauseObserver.observe(profileSection);
            }

            const revealEls = document.querySelectorAll('.reveal-item');
            let revealObserver = null;
            if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                revealObserver = new IntersectionObserver((entries) => {
                    let batchIndex = 0;
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            const delayMs = Math.min(batchIndex * 75, 340);
                            entry.target.style.setProperty('--reveal-delay', delayMs + 'ms');
                            entry.target.classList.add('is-visible');
                            revealObserver.unobserve(entry.target);
                            batchIndex++;
                        }
                    });
                }, { threshold: 0.06, rootMargin: '0px 0px -24px 0px' });

                revealEls.forEach((el) => revealObserver.observe(el));
            } else {
                revealEls.forEach((el) => el.classList.add('is-visible'));
            }

            navLinks.forEach((link) => {
                link.addEventListener('click', (e) => {
                    const targetId = link.getAttribute('data-nav-section');
                    const targetEl = targetId ? document.getElementById(targetId) : null;
                    if (targetEl) {
                        e.preventDefault();
                        lastActiveSection = targetId;
                        positionNavPill(link);
                        targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        history.replaceState(null, '', '#' + targetId);
                    }
                });
            });

            // 3b. Gentle LERP Mouse Parallax on Hero Crest Stage
            const crestStage = document.getElementById('hero-crest-stage');
            if (profileSection && crestStage && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                let pTargetX = 0;
                let pTargetY = 0;
                let pCurrX = 0;
                let pCurrY = 0;
                let pRaf = null;

                function animateCrestParallax() {
                    const dx = pTargetX - pCurrX;
                    const dy = pTargetY - pCurrY;
                    pCurrX += dx * 0.065;
                    pCurrY += dy * 0.065;
                    crestStage.style.transform = `translate3d(${pCurrX.toFixed(2)}px, ${pCurrY.toFixed(2)}px, 0)`;
                    if (Math.abs(dx) > 0.08 || Math.abs(dy) > 0.08) {
                        pRaf = requestAnimationFrame(animateCrestParallax);
                    } else {
                        pRaf = null;
                    }
                }

                profileSection.addEventListener('mousemove', (e) => {
                    const rect = profileSection.getBoundingClientRect();
                    const nx = ((e.clientX - rect.left) / Math.max(1, rect.width)) - 0.5;
                    const ny = ((e.clientY - rect.top) / Math.max(1, rect.height)) - 0.5;
                    pTargetX = nx * 16;
                    pTargetY = ny * 12;
                    if (!pRaf) {
                        pRaf = requestAnimationFrame(animateCrestParallax);
                    }
                }, { passive: true });

                profileSection.addEventListener('mouseleave', () => {
                    pTargetX = 0;
                    pTargetY = 0;
                    if (!pRaf) {
                        pRaf = requestAnimationFrame(animateCrestParallax);
                    }
                });
            }

            measureLayoutMetrics();
            updateActiveNav(true);
            syncScrollProgressAndNav();
            window.addEventListener('load', () => {
                measureLayoutMetrics();
                updateActiveNav(true);
            });
            window.addEventListener('scroll', () => {
                if (!navScrollRaf) {
                    navScrollRaf = requestAnimationFrame(syncScrollProgressAndNav);
                }
            }, { passive: true });
            window.addEventListener('resize', () => {
                measureLayoutMetrics();
                updateActiveNav(true);
            }, { passive: true });

            // 4. Cursor-Tracking Spotlight Effect on Cards + Smooth LERP Hero Summary Orb
            document.querySelectorAll('.spotlight-card').forEach((card) => {
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
                    card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
                });
            });

            const heroSpotBox = document.getElementById('hero-spot-box');
            const heroSpotOrb = document.getElementById('hero-spot-orb');
            if (heroSpotBox && heroSpotOrb && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                let targetX = heroSpotBox.offsetWidth / 2;
                let targetY = heroSpotBox.offsetHeight / 2;
                let currX = targetX;
                let currY = targetY;
                let rafId = null;

                function animateHeroOrb() {
                    const dx = targetX - currX;
                    const dy = targetY - currY;
                    currX += dx * 0.12;
                    currY += dy * 0.12;
                    heroSpotOrb.style.transform = `translate3d(${currX.toFixed(2)}px, ${currY.toFixed(2)}px, 0)`;
                    if (Math.abs(dx) > 0.25 || Math.abs(dy) > 0.25) {
                        rafId = requestAnimationFrame(animateHeroOrb);
                    } else {
                        rafId = null;
                    }
                }

                heroSpotBox.addEventListener('mouseenter', (e) => {
                    const rect = heroSpotBox.getBoundingClientRect();
                    targetX = e.clientX - rect.left;
                    targetY = e.clientY - rect.top;
                    currX = targetX;
                    currY = targetY;
                    heroSpotOrb.style.transform = `translate3d(${currX.toFixed(2)}px, ${currY.toFixed(2)}px, 0)`;
                    heroSpotOrb.style.opacity = '1';
                });

                heroSpotBox.addEventListener('mousemove', (e) => {
                    const rect = heroSpotBox.getBoundingClientRect();
                    targetX = e.clientX - rect.left;
                    targetY = e.clientY - rect.top;
                    if (!rafId) {
                        rafId = requestAnimationFrame(animateHeroOrb);
                    }
                }, { passive: true });

                heroSpotBox.addEventListener('mouseleave', () => {
                    heroSpotOrb.style.opacity = '0';
                });
            }

            // 5. Animated Counter Numbers on Hero Stats
            document.querySelectorAll('.count-up[data-target]').forEach((el) => {
                const target = parseInt(el.getAttribute('data-target') || '0', 10);
                if (!target || target <= 0) return;
                const duration = 700;
                const start = performance.now();
                function step(now) {
                    const progress = Math.min(1, (now - start) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = String(Math.max(1, Math.round(eased * target)));
                    if (progress < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            });
        })();
    </script>
</body>
</html>
