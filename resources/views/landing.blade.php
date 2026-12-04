<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hitee - Nepal's Live Transit Network and Smart Travel Card</title>
    <meta name="description" content="See every bus moving live, plan journeys stop by stop with exact fares, and ride cashless with one card. Covering Kathmandu, Bhaktapur, Lalitpur, Sunsari, Morang and Jhapa.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="robots" content="index, follow">
    <meta name="theme-color" content="#fafaf9">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Hitee">
    <meta property="og:title" content="Hitee - Nepal's Live Transit Network">
    <meta property="og:description" content="Live bus positions, stop-by-stop journey planning with exact fares, and cashless tap-to-ride across Nepal.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('assets/img/landing/map-live.webp') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Hitee - Nepal's Live Transit Network">
    <meta name="twitter:description" content="Live bus positions, journey planning with exact fares, and cashless tap-to-ride.">
    <meta name="twitter:image" content="{{ asset('assets/img/landing/map-live.webp') }}">

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preload" href="{{ asset('assets/fonts/landing/outfit-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/vendor/boxicons/boxicons.min.css') }}">

    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Organization",
        "name": "Hitee",
        "url": "{{ url('/') }}",
        "logo": "{{ asset('assets/img/hitee/logo_big.png') }}",
        "description": "Nepal's live transit network and smart travel card platform."
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebSite",
        "name": "Hitee",
        "url": "{{ url('/') }}"
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "FAQPage",
        "mainEntity": [
            {"@@type": "Question", "name": "What is Hitee?", "acceptedAnswer": {"@@type": "Answer", "text": "Hitee is Nepal's live transit network. You can watch buses move in real time, plan journeys stop by stop with exact fares, and pay for rides with one cashless card."}},
            {"@@type": "Question", "name": "Do I need an account to use the transit map?", "acceptedAnswer": {"@@type": "Answer", "text": "No. The live transit map is free for everyone without an account. You only need a Hitee account to get a travel card, top up, and see your trip history."}},
            {"@@type": "Question", "name": "How do I get a Hitee card?", "acceptedAnswer": {"@@type": "Answer", "text": "Create a free account, complete a short identity verification, and apply for your card online. Once approved, you can top up and tap to ride."}},
            {"@@type": "Question", "name": "Which areas does Hitee cover?", "acceptedAnswer": {"@@type": "Answer", "text": "The transit network covers Kathmandu, Bhaktapur and Lalitpur in the valley, plus Sunsari, Morang and Jhapa in eastern Nepal, including Itahari, Dharan, Biratnagar, Birtamode and Damak."}},
            {"@@type": "Question", "name": "How does live bus tracking work?", "acceptedAnswer": {"@@type": "Answer", "text": "Buses operated by partner fleets carry GPS devices that report their position continuously. The map reads those positions directly, so what you see is where the bus actually is."}}
        ]
    }
    </script>

    <style>
        @font-face {
            font-family: 'Outfit';
            src: url('{{ asset('assets/fonts/landing/outfit-var.woff2') }}') format('woff2');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }

        :root {
            --ink: #1d1e1e;
            --ink-soft: #44474a;
            --ink-mute: #6b6f73;
            --paper: #fafaf9;
            --paper-raise: #ffffff;
            --paper-tint: #f1f0ee;
            --line: #e4e2de;
            --crimson: #b41f29;
            --crimson-deep: #931a22;
            --crimson-wash: #f9edef;
            --shadow-tint: rgba(60, 22, 25, 0.10);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --ink: #ecedee;
                --ink-soft: #c4c7ca;
                --ink-mute: #9a9ea3;
                --paper: #16171a;
                --paper-raise: #1e2023;
                --paper-tint: #24262a;
                --line: #32353a;
                --crimson: #e04855;
                --crimson-deep: #c73340;
                --crimson-wash: #2c1d1f;
                --shadow-tint: rgba(0, 0, 0, 0.35);
            }
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }

        body {
            font-family: 'Outfit', system-ui, -apple-system, sans-serif;
            background: var(--paper);
            color: var(--ink);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        img { max-width: 100%; display: block; }
        a { color: inherit; text-decoration: none; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }

        /* ---------- reveal motion (IO-driven, transform/opacity only) ---------- */
        .rv { opacity: 0; transform: translateY(22px); transition: opacity 0.7s cubic-bezier(0.16,1,0.3,1), transform 0.7s cubic-bezier(0.16,1,0.3,1); }
        .rv.on { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .rv { opacity: 1; transform: none; transition: none; }
        }

        /* ---------- nav ---------- */
        .nav { position: fixed; top: 0; left: 0; right: 0; z-index: 60; height: 64px; display: flex; align-items: center; transition: background 0.25s, box-shadow 0.25s, border-color 0.25s; border-bottom: 1px solid transparent; }
        .nav.scrolled { background: color-mix(in srgb, var(--paper) 82%, transparent); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border-bottom-color: var(--line); }
        .nav-in { display: flex; align-items: center; width: 100%; gap: 28px; }
        .nav-logo { height: 30px; width: auto; }
        .nav-links { display: flex; gap: 26px; margin-left: 12px; }
        .nav-links a { font-size: 0.92rem; font-weight: 500; color: var(--ink-soft); transition: color 0.15s; }
        .nav-links a:hover { color: var(--ink); }
        .nav-end { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .nav-signin { font-size: 0.92rem; font-weight: 500; color: var(--ink-soft); padding: 8px 6px; }
        .nav-signin:hover { color: var(--ink); }
        @media (max-width: 860px) { .nav-links { display: none; } }

        /* ---------- buttons (shape lock: pill) ---------- */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 999px; font-weight: 600; font-size: 0.95rem; padding: 11px 22px; cursor: pointer; border: 1.5px solid transparent; transition: transform 0.15s cubic-bezier(0.16,1,0.3,1), background 0.15s, border-color 0.15s, color 0.15s; white-space: nowrap; }
        .btn:active { transform: scale(0.97); }
        .btn-primary { background: var(--crimson); color: #fff; }
        .btn-primary:hover { background: var(--crimson-deep); }
        .btn-ghost { border-color: var(--line); color: var(--ink); background: transparent; }
        .btn-ghost:hover { border-color: var(--ink-mute); }
        .btn-lg { padding: 14px 28px; font-size: 1rem; }
        .btn-sm { padding: 8px 18px; font-size: 0.88rem; }

        /* ---------- hero ---------- */
        .hero { min-height: 100dvh; display: flex; align-items: center; padding-top: 96px; padding-bottom: 48px; }
        .hero-grid { display: grid; grid-template-columns: 5fr 6fr; gap: 56px; align-items: center; width: 100%; }
        .hero h1 { font-size: clamp(2.6rem, 4.6vw, 3.9rem); line-height: 1.04; letter-spacing: -0.03em; font-weight: 750; margin-bottom: 20px; }
        .hero h1 .accent { color: var(--crimson); }
        .hero-sub { font-size: 1.12rem; color: var(--ink-mute); max-width: 46ch; margin-bottom: 30px; line-height: 1.6; }
        .hero-ctas { display: flex; gap: 12px; flex-wrap: wrap; }

        .shot { position: relative; border-radius: 16px; overflow: hidden; border: 1px solid var(--line); box-shadow: 0 24px 60px -24px var(--shadow-tint), 0 8px 24px -12px var(--shadow-tint); background: var(--paper-raise); }
        .shot-bar { height: 34px; display: flex; align-items: center; gap: 6px; padding: 0 14px; background: var(--paper-tint); border-bottom: 1px solid var(--line); }
        .shot-bar i { width: 9px; height: 9px; border-radius: 50%; background: var(--line); display: block; }
        .shot-bar .url { margin-left: 10px; font-size: 0.72rem; color: var(--ink-mute); font-family: ui-monospace, monospace; background: var(--paper-raise); border: 1px solid var(--line); border-radius: 999px; padding: 2px 12px; }
        .shot img { width: 100%; height: auto; aspect-ratio: 1145/932; object-fit: cover; object-position: top left; }
        .hero-visual { position: relative; margin-right: -24px; }
        .live-chip { position: absolute; left: -18px; bottom: 26px; display: flex; align-items: center; gap: 9px; background: var(--paper-raise); border: 1px solid var(--line); border-radius: 999px; padding: 9px 16px; box-shadow: 0 12px 32px -12px var(--shadow-tint); font-size: 0.85rem; font-weight: 600; }
        .live-dot { width: 8px; height: 8px; border-radius: 50%; background: #1d9e54; flex-shrink: 0; }
        @media (prefers-reduced-motion: no-preference) {
            .live-dot { animation: pulseDot 1.8s ease-out infinite; }
            @keyframes pulseDot { 0% { box-shadow: 0 0 0 0 rgba(29,158,84,0.45); } 70% { box-shadow: 0 0 0 8px rgba(29,158,84,0); } 100% { box-shadow: 0 0 0 0 rgba(29,158,84,0); } }
        }
        .live-chip .n { font-family: ui-monospace, monospace; color: var(--crimson); font-weight: 700; }

        /* ---------- stats band ---------- */
        .stats { border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); }
        .stat { padding: 30px 24px; text-align: left; }
        .stat + .stat { border-left: 1px solid var(--line); }
        .stat .num { font-family: ui-monospace, monospace; font-size: 2rem; font-weight: 700; letter-spacing: -0.02em; color: var(--ink); }
        .stat .num .live-inline { color: var(--crimson); }
        .stat .lbl { font-size: 0.84rem; color: var(--ink-mute); margin-top: 2px; }
        @media (max-width: 720px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .stat:nth-child(3) { border-left: none; }
            .stat { border-top: 1px solid var(--line); }
            .stat:nth-child(-n+2) { border-top: none; }
        }

        /* ---------- sections ---------- */
        section.block { padding: 96px 0; }
        .sec-head { max-width: 640px; margin-bottom: 48px; }
        .eyebrow { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--crimson); margin-bottom: 14px; }
        .sec-head h2 { font-size: clamp(1.8rem, 3vw, 2.5rem); letter-spacing: -0.025em; line-height: 1.12; font-weight: 700; margin-bottom: 14px; }
        .sec-head p { color: var(--ink-mute); font-size: 1.05rem; max-width: 56ch; }

        /* live embed */
        .embed-shell { position: relative; border-radius: 16px; overflow: hidden; border: 1px solid var(--line); box-shadow: 0 24px 60px -28px var(--shadow-tint); }
        .embed-shell iframe { width: 100%; height: 560px; border: 0; display: block; background: var(--paper-tint); }
        .embed-open { position: absolute; right: 16px; bottom: 16px; z-index: 5; background: var(--paper-raise); border: 1px solid var(--line); border-radius: 999px; padding: 10px 20px; font-weight: 600; font-size: 0.9rem; box-shadow: 0 10px 28px -10px var(--shadow-tint); display: inline-flex; align-items: center; gap: 8px; transition: transform 0.15s; }
        .embed-open:hover { transform: translateY(-1px); }
        .embed-open i { color: var(--crimson); }

        /* split */
        .split { display: grid; grid-template-columns: 1fr 1fr; gap: 64px; align-items: center; }
        .split.rev > .split-copy { order: 2; }
        .split-copy h2 { font-size: clamp(1.8rem, 3vw, 2.4rem); letter-spacing: -0.025em; line-height: 1.12; font-weight: 700; margin-bottom: 16px; }
        .split-copy > p { color: var(--ink-mute); font-size: 1.05rem; margin-bottom: 24px; max-width: 52ch; }
        .ticks { list-style: none; display: grid; gap: 14px; margin-bottom: 30px; }
        .ticks li { display: flex; gap: 12px; align-items: flex-start; font-size: 0.98rem; color: var(--ink-soft); }
        .ticks i { color: var(--crimson); font-size: 1.25rem; line-height: 1.4; flex-shrink: 0; }
        .ticks strong { color: var(--ink); font-weight: 650; }
        .split .shot img { aspect-ratio: auto; }

        /* bento */
        .bento { display: grid; grid-template-columns: repeat(6, 1fr); grid-auto-rows: minmax(150px, auto); gap: 16px; }
        .cell { border-radius: 16px; padding: 28px; position: relative; overflow: hidden; border: 1px solid var(--line); background: var(--paper-raise); }
        .cell h3 { font-size: 1.15rem; font-weight: 700; letter-spacing: -0.01em; margin-bottom: 8px; }
        .cell p { font-size: 0.94rem; color: var(--ink-mute); max-width: 40ch; }
        .cell-app { grid-column: span 3; grid-row: span 2; background: var(--ink); border-color: var(--ink); padding: 0; display: flex; flex-direction: column; }
        .cell-app .cap { padding: 26px 28px 10px; }
        .cell-app h3 { color: var(--paper); }
        .cell-app p { color: color-mix(in srgb, var(--paper) 62%, transparent); }
        .cell-app img { margin-top: auto; width: 100%; object-fit: cover; object-position: top; max-height: 340px; border-top: 1px solid color-mix(in srgb, var(--paper) 14%, transparent); }
        .cell-tap { grid-column: span 3; background: var(--crimson); border-color: var(--crimson); }
        .cell-tap h3, .cell-tap p { color: #fff; }
        .cell-tap p { opacity: 0.85; }
        .cell-sm { grid-column: span 2; }
        .cell-wide { grid-column: span 2; background: var(--crimson-wash); border-color: color-mix(in srgb, var(--crimson) 16%, transparent); }
        .cell i.bi { font-size: 1.6rem; color: var(--crimson); display: block; margin-bottom: 14px; }
        .cell-tap i.bi { color: #fff; }
        @media (max-width: 860px) {
            .bento { grid-template-columns: 1fr; }
            .cell, .cell-app, .cell-tap, .cell-sm, .cell-wide { grid-column: span 1; grid-row: auto; }
        }

        /* process strip */
        .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0; border-top: 1px solid var(--line); }
        .step { padding: 36px 28px 8px; position: relative; }
        .step + .step { border-left: 1px solid var(--line); }
        .step .no { font-family: ui-monospace, monospace; font-size: 2.6rem; font-weight: 700; color: var(--crimson); letter-spacing: -0.03em; line-height: 1; display: block; margin-bottom: 16px; }
        .step h3 { font-size: 1.12rem; font-weight: 700; margin-bottom: 8px; }
        .step p { font-size: 0.94rem; color: var(--ink-mute); }
        @media (max-width: 720px) {
            .steps { grid-template-columns: 1fr; }
            .step + .step { border-left: none; border-top: 1px solid var(--line); }
        }

        /* coverage */
        .cover-pills { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 26px; }
        .pill { border: 1px solid var(--line); border-radius: 999px; padding: 9px 20px; font-size: 0.92rem; font-weight: 550; color: var(--ink-soft); background: var(--paper-raise); transition: border-color 0.15s, color 0.15s; }
        .pill:hover { border-color: var(--crimson); color: var(--crimson); }
        .pill strong { color: var(--ink); font-weight: 650; }

        /* operators band */
        .ops { border-radius: 16px; border: 1px solid var(--line); background: var(--paper-raise); padding: 48px; display: grid; grid-template-columns: 3fr 2fr; gap: 40px; align-items: center; }
        .ops h2 { font-size: clamp(1.6rem, 2.6vw, 2.1rem); letter-spacing: -0.02em; font-weight: 700; margin-bottom: 12px; }
        .ops p { color: var(--ink-mute); max-width: 52ch; margin-bottom: 24px; }
        .ops-side { border-left: 1px solid var(--line); padding-left: 40px; display: grid; gap: 18px; }
        .ops-point { display: flex; gap: 12px; align-items: flex-start; font-size: 0.95rem; color: var(--ink-soft); }
        .ops-point i { color: var(--crimson); font-size: 1.2rem; flex-shrink: 0; line-height: 1.5; }
        @media (max-width: 860px) { .ops { grid-template-columns: 1fr; padding: 32px 24px; } .ops-side { border-left: none; padding-left: 0; border-top: 1px solid var(--line); padding-top: 28px; } }

        /* faq */
        .faq-item { border-bottom: 1px solid var(--line); }
        .faq-item:first-child { border-top: 1px solid var(--line); }
        .faq-q { width: 100%; background: none; border: none; font-family: inherit; text-align: left; padding: 22px 4px; font-size: 1.05rem; font-weight: 600; color: var(--ink); cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        .faq-q i { color: var(--ink-mute); transition: transform 0.25s cubic-bezier(0.16,1,0.3,1); font-size: 1.2rem; flex-shrink: 0; }
        .faq-item.open .faq-q i { transform: rotate(45deg); color: var(--crimson); }
        .faq-a { max-height: 0; overflow: hidden; transition: max-height 0.35s cubic-bezier(0.16,1,0.3,1); }
        .faq-a p { padding: 0 4px 22px; color: var(--ink-mute); font-size: 0.97rem; max-width: 68ch; }

        /* final cta - the one deliberate color block */
        .final { background: var(--crimson); color: #fff; text-align: center; padding: 96px 24px; }
        .final h2 { font-size: clamp(2rem, 4vw, 3rem); letter-spacing: -0.025em; font-weight: 750; margin-bottom: 14px; }
        .final p { opacity: 0.88; font-size: 1.08rem; margin-bottom: 32px; }
        .final .btn-light { background: #fff; color: var(--crimson-deep); }
        .final .btn-light:hover { background: #f6e8e9; }

        /* footer */
        footer { border-top: 1px solid var(--line); padding: 56px 0 32px; }
        .foot-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; margin-bottom: 44px; }
        .foot-logo { height: 28px; margin-bottom: 14px; }
        .foot-tag { font-size: 0.92rem; color: var(--ink-mute); max-width: 30ch; }
        .foot-col h4 { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-mute); margin-bottom: 14px; }
        .foot-col a { display: block; font-size: 0.94rem; color: var(--ink-soft); padding: 5px 0; transition: color 0.15s; }
        .foot-col a:hover { color: var(--crimson); }
        .foot-base { border-top: 1px solid var(--line); padding-top: 24px; display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; font-size: 0.82rem; color: var(--ink-mute); }
        @media (max-width: 860px) { .foot-grid { grid-template-columns: 1fr 1fr; } }

        /* responsive hero */
        @media (max-width: 900px) {
            .hero { padding-top: 110px; min-height: 0; }
            .hero-grid { grid-template-columns: 1fr; gap: 40px; }
            .hero-visual { margin-right: 0; }
            .live-chip { left: 12px; }
            section.block { padding: 64px 0; }
            .split { grid-template-columns: 1fr; gap: 36px; }
            .split.rev > .split-copy { order: 0; }
            .embed-shell iframe { height: 420px; }
        }
    </style>
</head>
<body>

<nav class="nav" id="nav">
    <div class="wrap nav-in">
        <a href="{{ url('/') }}" aria-label="Hitee home">
            <picture>
                <source srcset="{{ asset('assets/img/hitee/logo-nav-white.png') }}" media="(prefers-color-scheme: dark)">
                <img src="{{ asset('assets/img/hitee/logo-nav.png') }}" alt="Hitee" class="nav-logo">
            </picture>
        </a>
        <div class="nav-links">
            <a href="{{ route('explore') }}">Live map</a>
            <a href="#card">The card</a>
            <a href="#coverage">Coverage</a>
            <a href="#faq">FAQ</a>
        </div>
        <div class="nav-end">
            <a href="{{ route('login') }}" class="nav-signin">Sign in</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Get your card</a>
        </div>
    </div>
</nav>

<header class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1 class="rv">Every route.<br>Every bus. <span class="accent">One card.</span></h1>
            <p class="hero-sub rv" style="transition-delay: 0.08s">Live bus positions, stop-by-stop journey planning with exact fares, and cashless tap-to-ride across Nepal.</p>
            <div class="hero-ctas rv" style="transition-delay: 0.16s">
                <a href="{{ route('explore') }}" class="btn btn-primary btn-lg">Explore the live map</a>
                <a href="{{ route('register') }}" class="btn btn-ghost btn-lg">Get your card</a>
            </div>
        </div>
        <div class="hero-visual rv" style="transition-delay: 0.12s">
            <div class="shot">
                <div class="shot-bar"><i></i><i></i><i></i><span class="url">hitee.ai/explore</span></div>
                <img src="{{ asset('assets/img/landing/map-live.webp') }}" alt="Live transit map of Kathmandu with a bus route drawn along real roads" width="1145" height="932" fetchpriority="high" decoding="async">
            </div>
            <div class="live-chip"><span class="live-dot"></span><span class="n" id="heroBusCount">{{ $stats['buses_online'] }}</span>&nbsp;buses moving now</div>
        </div>
    </div>
</header>

<div class="stats">
    <div class="wrap stats-grid">
        <div class="stat rv"><span class="num" data-count="{{ $stats['routes'] }}">{{ $stats['routes'] }}</span><div class="lbl">routes mapped</div></div>
        <div class="stat rv" style="transition-delay: 0.06s"><span class="num" data-count="{{ $stats['stops'] }}">{{ $stats['stops'] }}</span><div class="lbl">stops in the network</div></div>
        <div class="stat rv" style="transition-delay: 0.12s"><span class="num" data-count="{{ $stats['districts'] }}">{{ $stats['districts'] }}</span><div class="lbl">districts covered</div></div>
        <div class="stat rv" style="transition-delay: 0.18s"><span class="num"><span class="live-inline" id="statBusCount">{{ $stats['buses_online'] }}</span></span><div class="lbl">buses online right now</div></div>
    </div>
</div>

<section class="block">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>This is live right now</h2>
            <p>Not a rendering, not a mockup. The actual network map, embedded here. Pan it, zoom it, pick a route.</p>
        </div>
        <div class="embed-shell rv">
            <iframe src="{{ route('explore', ['embed' => 1]) }}" title="Live Hitee transit network map" loading="lazy"></iframe>
            <a href="{{ route('explore') }}" class="embed-open"><i class="bx bx-fullscreen"></i>Open full map</a>
        </div>
    </div>
</section>

<section class="block" style="padding-top: 24px">
    <div class="wrap split">
        <div class="split-copy rv">
            <h2>Know the trip before you leave home</h2>
            <p>Search any stop or landmark. Hitee tells you which stop to walk to, exactly how long the walk takes along real streets, what to board, and what it costs.</p>
            <ul class="ticks">
                <li><i class="bx bx-walk"></i><span><strong>Real walking guidance.</strong> Distances follow actual footpaths and streets, not straight-line guesses.</span></li>
                <li><i class="bx bx-money"></i><span><strong>Exact fares up front.</strong> The fare is shown before you board, not negotiated after.</span></li>
                <li><i class="bx bx-map-pin"></i><span><strong>Landmarks, not just stops.</strong> Search Ratna Park, Bhaktapur Durbar Square or any campus and chowk.</span></li>
            </ul>
            <a href="{{ route('explore') }}" class="btn btn-ghost">Try it on the map</a>
        </div>
        <div class="rv" style="transition-delay: 0.1s">
            <div class="shot">
                <div class="shot-bar"><i></i><i></i><i></i><span class="url">hitee.ai/explore</span></div>
                <img src="{{ asset('assets/img/landing/map-detail.webp') }}" alt="Route detail with stop-by-stop timeline and the path drawn along real roads" width="1218" height="834" loading="lazy" decoding="async">
            </div>
        </div>
    </div>
</section>

<section class="block" id="card" style="padding-top: 24px">
    <div class="wrap">
        <div class="sec-head rv">
            <div class="eyebrow">The Hitee card</div>
            <h2>One card for every ride</h2>
            <p>Cash is slow, change is a fight, and paper tickets vanish. The Hitee card ends all three.</p>
        </div>
        <div class="bento">
            <div class="cell cell-app rv">
                <div class="cap">
                    <h3>Your wallet lives on your phone</h3>
                    <p>Balance, trips and top-ups in the Hitee app. Scan, ride, done.</p>
                </div>
                <img src="{{ asset('assets/img/landing/mobile-app.webp') }}" alt="Hitee mobile app screens showing profile, settings and identity verification" width="640" height="591" loading="lazy" decoding="async">
            </div>
            <div class="cell cell-tap rv" style="transition-delay: 0.06s">
                <i class="bi bx bx-rfid"></i>
                <h3>Tap to ride</h3>
                <p>Board, tap, sit down. No cash, no change, no negotiation at the door.</p>
            </div>
            <div class="cell cell-sm rv" style="transition-delay: 0.1s">
                <i class="bi bx bx-receipt"></i>
                <h3>Every trip on record</h3>
                <p>Each tap is logged with route and fare. Your travel history is yours.</p>
            </div>
            <div class="cell cell-sm rv" style="transition-delay: 0.14s">
                <i class="bi bx bx-shield-quarter"></i>
                <h3>Secure by design</h3>
                <p>Identity-verified wallet with encrypted connections end to end.</p>
            </div>
            <div class="cell cell-wide rv" style="transition-delay: 0.18s">
                <i class="bi bx bx-wallet"></i>
                <h3>Top up in seconds</h3>
                <p>Reload your balance online and the card is ready before your next ride.</p>
            </div>
        </div>
    </div>
</section>

<section class="block" style="padding-top: 16px">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>Riding with Hitee</h2>
        </div>
        <div class="steps">
            <div class="step rv"><span class="no">01</span><h3>Get your card</h3><p>Create an account, verify your identity, and apply online in minutes.</p></div>
            <div class="step rv" style="transition-delay: 0.08s"><span class="no">02</span><h3>Top up</h3><p>Add balance from your phone whenever you need it.</p></div>
            <div class="step rv" style="transition-delay: 0.16s"><span class="no">03</span><h3>Tap to ride</h3><p>Board any Hitee bus and tap. The correct fare is deducted automatically.</p></div>
        </div>
    </div>
</section>

<section class="block" id="coverage">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>Where the network reaches</h2>
            <p>Route and stop data across the Kathmandu valley and the eastern corridor, growing with every operator that joins.</p>
        </div>
        <div class="cover-pills rv">
            <span class="pill"><strong>Kathmandu</strong></span>
            <span class="pill"><strong>Lalitpur</strong></span>
            <span class="pill"><strong>Bhaktapur</strong></span>
            <span class="pill">Itahari</span>
            <span class="pill">Dharan</span>
            <span class="pill">Biratnagar</span>
            <span class="pill">Birtamode</span>
            <span class="pill">Damak</span>
            <span class="pill">Dhulikhel</span>
            <span class="pill">Banepa</span>
        </div>

        <div style="height: 56px"></div>

        <div class="ops rv">
            <div>
                <div class="eyebrow">For operators</div>
                <h2>Run a fleet? Put your buses on the map.</h2>
                <p>Hitee Fleet gives your vehicles GPS tracking, digital fare collection, and a place in the network commuters already use to plan their day.</p>
                <a href="{{ route('register') }}" class="btn btn-primary">Partner with us</a>
            </div>
            <div class="ops-side">
                <div class="ops-point"><i class="bx bx-current-location"></i><span><strong>Live vehicle tracking</strong> across your whole fleet, not one bus at a time.</span></div>
                <div class="ops-point"><i class="bx bx-card"></i><span><strong>Digital fare collection</strong> with every rupee accounted for.</span></div>
                <div class="ops-point"><i class="bx bx-line-chart"></i><span><strong>Ridership insight</strong> so routes match real demand.</span></div>
            </div>
        </div>
    </div>
</section>

<section class="block" id="faq" style="padding-top: 32px">
    <div class="wrap" style="max-width: 820px">
        <div class="sec-head rv">
            <h2>Questions, answered</h2>
        </div>
        <div class="rv">
            <div class="faq-item">
                <button class="faq-q">What is Hitee?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>Hitee is Nepal's live transit network. You can watch buses move in real time, plan journeys stop by stop with exact fares, and pay for rides with one cashless card.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">Do I need an account to use the transit map?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>No. The live transit map is free for everyone without an account. You only need a Hitee account to get a travel card, top up, and see your trip history.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">How do I get a Hitee card?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>Create a free account, complete a short identity verification, and apply for your card online. Once approved, you can top up and tap to ride.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">Which areas does Hitee cover?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>The transit network covers Kathmandu, Bhaktapur and Lalitpur in the valley, plus Sunsari, Morang and Jhapa in eastern Nepal, including Itahari, Dharan, Biratnagar, Birtamode and Damak.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">How does live bus tracking work?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>Buses operated by partner fleets carry GPS devices that report their position continuously. The map reads those positions directly, so what you see is where the bus actually is.</p></div>
            </div>
        </div>
    </div>
</section>

<section class="final">
    <h2 class="rv">Stop waiting for change.<br>Start tapping.</h2>
    <p class="rv" style="transition-delay: 0.06s">Free account, one card, every ride.</p>
    <a href="{{ route('register') }}" class="btn btn-light btn-lg rv" style="transition-delay: 0.12s">Get your card</a>
</section>

<footer>
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <picture>
                    <source srcset="{{ asset('assets/img/hitee/logo-nav-white.png') }}" media="(prefers-color-scheme: dark)">
                    <img src="{{ asset('assets/img/hitee/logo-nav.png') }}" alt="Hitee" class="foot-logo">
                </picture>
                <p class="foot-tag">Nepal's live transit network and smart travel card.</p>
            </div>
            <div class="foot-col">
                <h4>Product</h4>
                <a href="{{ route('explore') }}">Live map</a>
                <a href="#card">The card</a>
                <a href="{{ route('register') }}">Get your card</a>
            </div>
            <div class="foot-col">
                <h4>Company</h4>
                <a href="#coverage">Coverage</a>
                <a href="#faq">FAQ</a>
                <a href="{{ route('docs.landing') }}">API docs</a>
            </div>
            <div class="foot-col">
                <h4>Account</h4>
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}">Create account</a>
            </div>
        </div>
        <div class="foot-base">
            <span>© {{ date('Y') }} Hitee Solutions. All rights reserved.</span>
            <span>Map data © OpenStreetMap contributors. Community route data from GaadiGuide.</span>
        </div>
    </div>
</footer>

<script>
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* nav scrim */
    var nav = document.getElementById('nav');
    var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 12); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    /* reveal on scroll */
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('on');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    document.querySelectorAll('.rv').forEach(function (el) { io.observe(el); });

    /* count-up stats */
    var counters = document.querySelectorAll('[data-count]');
    var cio = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            cio.unobserve(entry.target);
            var target = parseInt(entry.target.dataset.count, 10);
            if (reduce || target < 20) return;
            var start = null, dur = 900;
            var tick = function (ts) {
                if (!start) start = ts;
                var p = Math.min((ts - start) / dur, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                entry.target.textContent = Math.round(target * eased);
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { cio.observe(el); });

    /* live bus count refresh */
    var refreshBuses = function () {
        fetch('{{ route('explore.buses') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                var n = data.buses.length;
                ['heroBusCount', 'statBusCount'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) el.textContent = n;
                });
            })
            .catch(function () {});
    };
    setInterval(refreshBuses, 30000);
    setTimeout(refreshBuses, 4000);

    /* faq accordion */
    document.querySelectorAll('.faq-q').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var item = btn.parentElement;
            var answer = item.querySelector('.faq-a');
            var open = item.classList.contains('open');
            document.querySelectorAll('.faq-item.open').forEach(function (other) {
                other.classList.remove('open');
                other.querySelector('.faq-a').style.maxHeight = '0px';
            });
            if (!open) {
                item.classList.add('open');
                answer.style.maxHeight = answer.scrollHeight + 'px';
            }
        });
    });
})();
</script>

</body>
</html>
