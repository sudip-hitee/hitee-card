<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Transit Map - Hitee</title>
    <meta name="description" content="Explore Nepal's transit network live: every route, every stop, buses moving in real time across Kathmandu, Bhaktapur, Lalitpur and eastern Nepal.">
    <meta name="robots" content="index, follow">
    <meta name="color-scheme" content="light">
    <link rel="canonical" href="{{ url('/explore') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Hitee">
    <meta property="og:title" content="Live Transit Map - Every Route, Every Stop, Buses in Real Time">
    <meta property="og:description" content="Explore Nepal's transit network live: 230+ stops, road-accurate routes, live bus positions and parking across Kathmandu Valley and eastern Nepal. Free, no account needed.">
    <meta property="og:url" content="{{ url('/explore') }}">
    <meta property="og:image" content="{{ asset('assets/img/landing/og-explore.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Live Transit Map - Hitee">
    <meta name="twitter:description" content="Every route, every stop, buses moving in real time across Nepal. Free without an account.">
    <meta name="twitter:image" content="{{ asset('assets/img/landing/og-explore.png') }}">
    <meta name="keywords" content="nepal bus map, kathmandu bus routes, live bus tracking nepal, transit map kathmandu, hitee">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preload" href="{{ asset('assets/fonts/landing/outfit-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/vendor/boxicons/css/boxicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/maplibre/maplibre-gl.css') }}">
    <script src="{{ asset('assets/vendor/maplibre/maplibre-gl.js') }}"></script>

    <style>
        @font-face {
            font-family: 'Outfit';
            src: url('{{ asset('assets/fonts/landing/outfit-var.woff2') }}') format('woff2');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Source Sans 3';
            src: url('{{ asset('assets/fonts/landing/sourcesans3-var.woff2') }}') format('woff2');
            font-weight: 200 900;
            font-style: normal;
            font-display: swap;
        }
        :root {
            --ink: #171717;
            --ink-soft: #44474a;
            --ink-mute: #6b6f73;
            --paper: #FAF8F8;
            --raise: #ffffff;
            --tint: #f1f0ee;
            --line: #E8E3E3;
            --crimson: #A51C30;
            --crimson-deep: #7D1424;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        h1, h2, h3, h4, button, .xp-btn, .btn, .xp-chip, .xp-card-title, .xp-detail-title, .xp-nudge h3, .nav-links a, .nav-signin { font-family: 'Outfit', system-ui, sans-serif; }
        html, body { height: 100%; overflow: hidden; }
        body { font-family: 'Source Sans 3', system-ui, sans-serif; background: var(--paper); color: var(--ink); -webkit-font-smoothing: antialiased; }

        /* shared header (same as landing) */
        .nav { height: 64px; display: flex; align-items: center; background: var(--raise); border-bottom: 1px solid var(--line); position: relative; z-index: 600; }
        .wrap { width: 100%; max-width: 100%; padding: 0 18px; margin: 0; }
        .nav-in { display: flex; align-items: center; width: 100%; gap: 28px; }
        .nav-brand { line-height: 0; }
        .nav-logo { height: 34px; width: auto; display: block; }
        .nav-links { display: flex; gap: 26px; margin-left: 12px; }
        .nav-links a { font-size: 0.92rem; font-weight: 500; color: var(--ink-soft); text-decoration: none; transition: color 0.15s; }
        .nav-links a:hover, .nav-links a[aria-current='page'] { color: var(--crimson); }
        .nav-end { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .nav-signin { font-size: 0.92rem; font-weight: 500; color: var(--ink-soft); text-decoration: none; padding: 8px 6px; }
        .nav-signin:hover { color: var(--ink); }
        @media (max-width: 860px) { .nav-links { display: none; } }

        .xp-btn { display: inline-flex; align-items: center; border-radius: 999px; font-weight: 600; font-size: 0.88rem; padding: 8px 18px; text-decoration: none; cursor: pointer; border: none; transition: transform 0.15s, background 0.15s; white-space: nowrap; }
        .xp-btn:hover { transform: translateY(-1px); }
        .xp-btn:active { transform: scale(0.97); }
        .xp-btn-primary, .btn-primary { background: #171717; color: #fff; }
        .xp-btn-primary:hover, .btn-primary:hover { background: var(--crimson); color: #fff; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 999px; font-weight: 600; font-size: 0.95rem; padding: 11px 22px; cursor: pointer; border: 1.5px solid transparent; text-decoration: none; transition: background 0.15s, transform 0.15s; white-space: nowrap; }
        .btn:active { transform: scale(0.97); }
        .btn-sm { padding: 8px 18px; font-size: 0.88rem; }

        /* shell */
        .xp-shell { display: flex; height: calc(100dvh - 64px); }
        .xp-shell.embedded { height: 100dvh; }
        .xp-side { width: 360px; min-width: 360px; background: var(--raise); display: flex; flex-direction: column; z-index: 500; border-right: 1px solid var(--line); }
        .xp-side-head { padding: 14px 14px 10px; border-bottom: 1px solid var(--tint); }
        .xp-page-title { font-family: 'Outfit', system-ui, sans-serif; font-weight: 650; font-size: 1.02rem; letter-spacing: -0.01em; margin-bottom: 12px; }
        .xp-page-title span { display: block; color: var(--ink-mute); font-weight: 450; font-size: 0.8rem; margin-top: 1px; }
        .xp-search { position: relative; }
        .xp-search input { width: 100%; border: 1px solid var(--line); border-radius: 10px; padding: 9px 12px 9px 36px; font-size: 0.9rem; font-family: inherit; background: var(--paper); color: var(--ink); }
        .xp-search input:focus { outline: none; border-color: var(--crimson); background: var(--raise); }
        .xp-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--ink-mute); font-size: 1.1rem; }
        .xp-chips { display: flex; gap: 8px; margin-top: 10px; }
        .xp-chip { border: 1px solid var(--line); background: var(--raise); color: var(--ink-soft); font-size: 0.78rem; font-family: inherit; font-weight: 550; padding: 4px 14px; border-radius: 999px; cursor: pointer; transition: all 0.15s; }
        .xp-chip.active { background: var(--ink); border-color: var(--ink); color: var(--paper); }
        .xp-chip-parking i { font-size: 0.95rem; margin-right: 2px; }
        .xp-chip-parking.active { background: var(--crimson); border-color: var(--crimson); color: #fff; }
        .xp-park-pop { font-family: 'Source Sans 3', system-ui, sans-serif; min-width: 200px; }
        .xp-park-pop h4 { font-family: 'Outfit', system-ui, sans-serif; font-size: 0.95rem; font-weight: 700; margin-bottom: 2px; display: flex; align-items: center; gap: 6px; }
        .xp-park-pop .xp-park-loc { font-size: 0.82rem; color: #6b6f73; margin-bottom: 8px; }
        .xp-park-pop .xp-park-meta { font-size: 0.8rem; color: #44474a; margin-bottom: 8px; display: flex; gap: 12px; }
        .xp-park-pop .xp-park-verified { color: #A51C30; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }
        .xp-park-pop table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
        .xp-park-pop td { padding: 4px 0; border-top: 1px solid #E8E3E3; color: #44474a; }
        .xp-park-pop td:last-child { text-align: right; font-weight: 600; color: #171717; white-space: nowrap; }
        .xp-park-marker { background: #ffffff; border: 2px solid #A51C30; color: #A51C30; border-radius: 8px; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-family: 'Outfit', system-ui, sans-serif; font-weight: 700; font-size: 0.72rem; box-shadow: 0 1px 5px rgba(0,0,0,0.25); }
        .xp-list { flex: 1; overflow-y: auto; padding: 10px 12px; }

        .xp-card { display: flex; border: 1px solid var(--line); border-radius: 12px; margin-bottom: 10px; overflow: hidden; cursor: pointer; transition: border-color 0.15s, box-shadow 0.2s, transform 0.2s cubic-bezier(0.16,1,0.3,1); background: var(--raise); }
        .xp-card:hover { border-color: var(--crimson); box-shadow: 0 8px 24px -8px rgba(23,23,23,0.18); transform: translateY(-2px); }
        .xp-card-color { width: 5px; flex-shrink: 0; }
        .xp-card-body { padding: 10px 12px; flex: 1; min-width: 0; }
        .xp-card-title { font-weight: 600; font-size: 0.88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xp-card-meta { display: flex; gap: 12px; margin-top: 4px; font-size: 0.76rem; color: var(--ink-mute); flex-wrap: wrap; }
        .xp-card-meta span { display: inline-flex; align-items: center; gap: 4px; }
        .xp-badge { font-size: 0.63rem; padding: 2px 8px; border-radius: 999px; font-weight: 650; text-transform: uppercase; letter-spacing: 0.03em; }
        .xp-badge-hitee { background: #171717; color: #ffffff; }
        .xp-badge-community { background: #FDF0F2; color: #A51C30; }

        /* detail */
        .xp-detail { display: none; flex-direction: column; flex: 1; min-height: 0; }
        .xp-detail-head { padding: 14px 16px 12px; border-bottom: 1px solid var(--tint); }
        .xp-back { background: none; border: none; color: var(--crimson); font-size: 0.85rem; font-family: inherit; font-weight: 550; padding: 0; margin-bottom: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
        .xp-detail-title { font-size: 1.02rem; font-weight: 700; line-height: 1.3; display: flex; align-items: center; gap: 9px; }
        .xp-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
        .xp-dir-switch { display: flex; background: var(--tint); border-radius: 10px; padding: 3px; margin-top: 10px; }
        .xp-dir-btn { flex: 1; border: none; background: transparent; border-radius: 8px; padding: 7px 8px; font-size: 0.78rem; font-weight: 600; font-family: inherit; color: var(--ink-soft); cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xp-dir-btn.active { background: var(--raise); color: var(--crimson); box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .xp-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 12px; margin-top: 12px; }
        .xp-meta-item { font-size: 0.8rem; color: var(--ink-soft); display: flex; align-items: center; gap: 7px; }
        .xp-meta-item i { color: var(--ink-mute); font-size: 1rem; }
        .xp-meta-item strong { font-weight: 600; }
        .xp-stops-head { padding: 10px 16px 6px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--ink-mute); border-top: 1px solid var(--tint); margin-top: 6px; }
        .xp-timeline { flex: 1; overflow-y: auto; padding: 4px 16px 16px; }
        .xp-stop { display: flex; align-items: flex-start; gap: 11px; padding: 5px 0; cursor: pointer; position: relative; }
        .xp-stop::before { content: ''; position: absolute; left: 6px; top: 0; bottom: 0; width: 2px; background: var(--line); }
        .xp-stop:first-child::before { top: 50%; }
        .xp-stop:last-child::before { bottom: 50%; }
        .xp-stop-dot { width: 14px; height: 14px; border-radius: 50%; border: 3px solid var(--raise); box-shadow: 0 0 0 2px #d8b3ba; flex-shrink: 0; margin-top: 2px; position: relative; z-index: 2; background: #d8b3ba; }
        .xp-stop-name { font-size: 0.86rem; color: var(--ink-soft); line-height: 1.35; padding-top: 1px; }
        .xp-stop:hover .xp-stop-name { color: var(--crimson); }
        .xp-end-label { font-size: 0.64rem; color: var(--ink-mute); display: block; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 650; }

        #xpMap { flex: 1; min-width: 0; background: #e9ecef; }
        .xp-attrib { padding: 7px 14px; font-size: 0.67rem; color: var(--ink-mute); border-top: 1px solid var(--tint); background: var(--paper); }

        .xp-bus-marker { background: #A51C30; border: 2.5px solid #fff; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 6px rgba(0,0,0,0.35); }
        .xp-bus-marker svg { width: 16px; height: 16px; fill: #fff; }
        .xp-pulse { animation: xpPulse 1.4s ease-out infinite; }
        @keyframes xpPulse { 0% { box-shadow: 0 0 0 0 rgba(165,28,48,0.5); } 70% { box-shadow: 0 0 0 12px rgba(165,28,48,0); } 100% { box-shadow: 0 0 0 0 rgba(165,28,48,0); } }
        @media (prefers-reduced-motion: reduce) { .xp-pulse { animation: none; } }

        .xp-loading { display: flex; align-items: center; justify-content: center; height: 100%; color: var(--ink-mute); font-size: 0.9rem; flex-direction: column; gap: 10px; }
        .xp-spinner { width: 22px; height: 22px; border: 2.5px solid var(--line); border-top-color: var(--crimson); border-radius: 50%; animation: xpSpin 0.8s linear infinite; }
        @keyframes xpSpin { to { transform: rotate(360deg); } }
        .xp-mode-shell { padding: 12px 14px 0; }
        .xp-mode { display: flex; background: var(--tint); border-radius: 10px; padding: 3px; margin-top: 10px; }
        .xp-mode-btn { flex: 1; border: none; background: transparent; border-radius: 8px; padding: 8px 8px; font-size: 0.84rem; font-weight: 600; font-family: 'Outfit', system-ui, sans-serif; color: var(--ink-soft); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: background 0.15s, color 0.15s; }
        .xp-mode-btn.active { background: var(--raise); color: var(--crimson); box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .xp-mode-btn i { font-size: 1rem; }
        .xp-park-row { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border: 1px solid var(--line); border-radius: 12px; margin-bottom: 8px; cursor: pointer; background: var(--raise); transition: border-color 0.15s, transform 0.2s cubic-bezier(0.16,1,0.3,1), box-shadow 0.2s; }
        .xp-park-row:hover { border-color: var(--crimson); transform: translateY(-1px); box-shadow: 0 8px 20px -10px rgba(23,23,23,0.2); }
        .xp-park-row img { width: 46px; height: 46px; border-radius: 9px; object-fit: cover; flex-shrink: 0; background: var(--tint); }
        .xp-park-row-body { flex: 1; min-width: 0; }
        .xp-park-row-name { font-size: 0.88rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xp-park-row-loc { font-size: 0.76rem; color: var(--ink-mute); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xp-park-verified-badge { font-size: 0.62rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--crimson); background: #FDF0F2; border-radius: 999px; padding: 2px 8px; white-space: nowrap; }
        .xp-park-unverified-badge { font-size: 0.62rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-mute); background: var(--tint); border-radius: 999px; padding: 2px 8px; white-space: nowrap; }
        .xp-park-pop .xp-park-img { width: 100%; height: 110px; object-fit: cover; border-radius: 8px; margin-bottom: 8px; display: block; background: #f1f0ee; }
        .xp-stop-results { margin-bottom: 10px; }
        .xp-stop-hit { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border: 1px solid var(--line); border-radius: 10px; margin-bottom: 6px; cursor: pointer; background: var(--raise); transition: border-color 0.15s, transform 0.2s cubic-bezier(0.16,1,0.3,1), box-shadow 0.2s; }
        .xp-stop-hit:hover { border-color: #A51C30; transform: translateY(-1px); box-shadow: 0 6px 16px -8px rgba(23,23,23,0.2); }
        .xp-stop-hit-dot { width: 10px; height: 10px; border-radius: 50%; background: #A51C30; border: 2px solid #fff; box-shadow: 0 0 0 1.5px #A51C30; flex-shrink: 0; }
        .xp-stop-hit-name { font-size: 0.86rem; font-weight: 550; color: var(--ink); flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .xp-stop-hit i { color: #A51C30; font-size: 1rem; }
        .xp-empty { text-align: center; color: var(--ink-mute); font-size: 0.85rem; padding: 32px 16px; }

        /* guest nudge */
        .xp-nudge { position: fixed; left: 50%; bottom: 22px; transform: translate(-50%, calc(100% + 40px)); z-index: 1200; width: min(480px, calc(100vw - 32px)); background: var(--raise); border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 24px 64px -16px rgba(29,30,30,0.28); padding: 22px 22px 18px; transition: transform 0.5s cubic-bezier(0.16,1,0.3,1); }
        .xp-nudge.show { transform: translate(-50%, 0); }
        .xp-nudge h3 { padding-right: 30px; font-size: 1.06rem; font-weight: 700; letter-spacing: -0.01em; margin-bottom: 6px; }
        .xp-nudge p { font-size: 0.9rem; color: var(--ink-mute); margin-bottom: 16px; }
        .xp-nudge-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .xp-nudge-later { background: none; border: none; font-family: inherit; font-size: 0.85rem; color: var(--ink-mute); cursor: pointer; padding: 8px 4px; margin-left: auto; }
        .xp-nudge-later:hover { color: var(--ink); }
        .xp-nudge-close { position: absolute; top: 14px; right: 14px; display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 8px; background: none; border: none; font-size: 1.2rem; color: var(--ink-mute); cursor: pointer; padding: 4px; }
        .xp-nudge-close:hover { color: var(--ink); background: var(--tint); }
        .xp-nudge .xp-signin-link { font-size: 0.88rem; font-weight: 550; color: var(--ink-soft); text-decoration: none; padding: 8px 6px; }
        @media (prefers-reduced-motion: reduce) { .xp-nudge { transition: none; } }

        @media (max-width: 767px) {
            .xp-shell { flex-direction: column-reverse; }
            .xp-side { width: 100%; min-width: 100%; max-height: 46%; border-right: none; border-top: 1px solid var(--line); }
        }
    </style>
</head>
<body>

@if(!$embedded)
@include('public.header', ['lightSurface' => true])
@endif

<div class="xp-shell {{ $embedded ? 'embedded' : '' }}">
    <div class="xp-side">
        <div class="xp-mode-shell"><div class="xp-mode" role="tablist">
                <button class="xp-mode-btn active" id="xpModeRoutes" role="tab" aria-selected="true"><i class="bx bx-transfer-alt"></i> Routes</button>
                <button class="xp-mode-btn" id="xpModeParking" role="tab" aria-selected="false"><i class="bx bxs-parking"></i> Parking</button>
            </div>
        </div>
        <div class="xp-side-head">
            <div class="xp-page-title">Live transit map <span>every route, every stop, buses in real time</span></div>
            <div class="xp-search">
                <i class="bx bx-search"></i>
                <input type="text" id="xpSearch" placeholder="Search routes or stops" autocomplete="off">
            </div>
            <div class="xp-chips" id="xpParkFilters" style="display:none">
                <button class="xp-chip active" data-park="all">All</button>
                <button class="xp-chip" data-park="verified">Hitee verified</button>
                <button class="xp-chip" data-park="unverified">Unverified</button>
            </div>
        </div>

        <div class="xp-list" id="xpListView">
            <div class="xp-loading"><div class="xp-spinner"></div><div>Loading transit network</div></div>
        </div>

        <div class="xp-detail" id="xpDetailView">
            <div class="xp-detail-head">
                <button class="xp-back" id="xpBack"><i class="bx bx-arrow-back"></i> All routes</button>
                <div class="xp-detail-title"><span class="xp-dot" id="xpDetailDot"></span><span id="xpDetailName"></span></div>
                <div class="xp-dir-switch" id="xpDirSwitch" style="display:none"></div>
                <div class="xp-meta-grid" id="xpMetaGrid"></div>
            </div>
            <div class="xp-stops-head">Stops</div>
            <div class="xp-timeline" id="xpTimeline"></div>
        </div>

        <div class="xp-attrib">Stop and route data: Hitee + GaadiGuide community. Map © OpenStreetMap contributors, rendering OpenFreeMap.</div>
    </div>
    <div id="xpMap"></div>
</div>

@guest
@if(!$embedded)
<div class="xp-nudge" id="xpNudge" role="dialog" aria-label="Create a free Hitee account">
    <button class="xp-nudge-close" id="xpNudgeClose" aria-label="Dismiss"><i class="bx bx-x"></i></button>
    <h3>Keep exploring, or make it yours</h3>
    <p>A free Hitee account gets you the travel card, cashless tap-to-ride, top-ups and your full trip history.</p>
    <div class="xp-nudge-row">
        <a href="{{ route('register') }}" class="xp-btn xp-btn-primary">Get your card</a>
        <a href="{{ route('login') }}" class="xp-signin-link">Sign in</a>
        <button class="xp-nudge-later" id="xpNudgeLater">Keep exploring</button>
    </div>
</div>
@endif
@endguest

<script>
(function () {
    /* Vector basemap: Google-style "liberty" theme on OpenFreeMap tiles (OSM data),
       with Hitee routes, stops, live buses and parking plotted on top. */
    var CRIMSON = '#A51C30';
    var CRIMSON_DEEP = '#7D1424';

    var map = new maplibregl.Map({
        container: 'xpMap',
        style: 'https://tiles.openfreemap.org/styles/liberty',
        center: [85.324, 27.692],
        zoom: 11.6,
        attributionControl: { compact: true },
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
    map.addControl(new maplibregl.GeolocateControl({
        positionOptions: { enableHighAccuracy: true },
        trackUserLocation: false,
        showUserLocation: true,
    }), 'top-right');
    if (!document.body.classList.contains('xp-embedded') && !new URLSearchParams(location.search).has('embed')) {
        map.addControl(new maplibregl.FullscreenControl({ container: document.getElementById('xpMap') }), 'top-right');
    }

    var state = {
        data: null, filter: 'all', search: '',
        busMarkers: {}, activeRoute: null, activeDirection: 0,
        pulseMarker: null, styleReady: false,
    };

    var emptyGeo = { type: 'FeatureCollection', features: [] };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function pointFeature(lat, lng, props) {
        return { type: 'Feature', geometry: { type: 'Point', coordinates: [lng, lat] }, properties: props || {} };
    }

    map.on('load', function () {
        /* all network stops */
        map.addSource('stops', { type: 'geojson', data: emptyGeo });
        map.addLayer({
            id: 'stops-circle', type: 'circle', source: 'stops',
            paint: {
                'circle-radius': ['interpolate', ['linear'], ['zoom'], 10, 2.2, 12, 3.6, 14, 5.5, 16, 7.5, 18, 9],
                'circle-color': ['match', ['get', 'src'], 'hitee', '#7D1424', '#A51C30'],
                'circle-opacity': 0.92,
                'circle-stroke-width': ['interpolate', ['linear'], ['zoom'], 10, 1, 14, 1.8, 17, 2.4],
                'circle-stroke-color': '#ffffff',
            },
        });
        /* stop names fade in as you zoom closer, the way Google reveals stations */
        map.addLayer({
            id: 'stops-labels', type: 'symbol', source: 'stops', minzoom: 14.2,
            layout: {
                'text-field': ['get', 'name'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 14, 10.5, 17, 12.5],
                'text-offset': [0, 1.05],
                'text-anchor': 'top',
                'text-optional': true,
                'text-font': ['Noto Sans Regular'],
                'text-max-width': 9,
            },
            paint: {
                'text-color': '#7D1424',
                'text-halo-color': '#ffffff',
                'text-halo-width': 1.5,
                'text-opacity': ['interpolate', ['linear'], ['zoom'], 14.2, 0, 14.8, 1],
            },
        });

        /* active route: casing + color line, google-style */
        map.addSource('route', { type: 'geojson', data: emptyGeo });
        map.addLayer({
            id: 'route-casing', type: 'line', source: 'route',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: { 'line-color': '#ffffff', 'line-width': 8, 'line-opacity': 0.85 },
        });
        map.addLayer({
            id: 'route-line', type: 'line', source: 'route',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: { 'line-color': ['get', 'color'], 'line-width': 4.5 },
        });

        /* stops of the active route, endpoints emphasised */
        map.addSource('route-stops', { type: 'geojson', data: emptyGeo });
        map.addLayer({
            id: 'route-stops-circle', type: 'circle', source: 'route-stops',
            paint: {
                'circle-radius': ['match', ['get', 'end'], 'yes', 8.5, 6],
                'circle-color': ['match', ['get', 'end'], 'yes', ['get', 'color'], '#ffffff'],
                'circle-opacity': 1,
                'circle-stroke-width': ['match', ['get', 'end'], 'yes', 2.5, 3],
                'circle-stroke-color': ['get', 'color'],
            },
        });
        map.addLayer({
            id: 'route-stops-labels', type: 'symbol', source: 'route-stops',
            layout: {
                'text-field': ['get', 'name'],
                'text-size': 11.5,
                'text-offset': [0, 1.1],
                'text-anchor': 'top',
                'text-optional': true,
                'text-font': ['Noto Sans Regular'],
            },
            paint: {
                'text-color': '#171717',
                'text-halo-color': '#ffffff',
                'text-halo-width': 1.6,
            },
        });

        /* parking locations */
        map.addSource('parkings', { type: 'geojson', data: emptyGeo });
        map.addLayer({
            id: 'parkings-circle', type: 'circle', source: 'parkings',
            layout: { visibility: 'none' },
            paint: {
                'circle-radius': 11,
                'circle-color': ['match', ['get', 'verified'], 'yes', CRIMSON, '#ffffff'],
                'circle-stroke-width': 2,
                'circle-stroke-color': ['match', ['get', 'verified'], 'yes', CRIMSON, '#8a8f94'],
            },
        });
        map.addLayer({
            id: 'parkings-p', type: 'symbol', source: 'parkings',
            layout: { visibility: 'none', 'text-field': 'P', 'text-size': 12, 'text-font': ['Noto Sans Bold'] },
            paint: { 'text-color': ['match', ['get', 'verified'], 'yes', '#ffffff', '#8a8f94'] },
        });

        /* stop name popup on click, google-style */
        map.on('click', 'stops-circle', function (e) {
            var f = e.features[0];
            new maplibregl.Popup({ closeButton: false, offset: 10, className: 'xp-map-pop' })
                .setLngLat(f.geometry.coordinates)
                .setHTML('<strong>' + escapeHtml(f.properties.name) + '</strong>')
                .addTo(map);
        });
        map.on('mouseenter', 'stops-circle', function () { map.getCanvas().style.cursor = 'pointer'; });
        map.on('mouseleave', 'stops-circle', function () { map.getCanvas().style.cursor = ''; });

        /* parking popup with public fee table */
        map.on('click', 'parkings-circle', function (e) {
            var f = e.features[0];
            var p = f.properties;
            var fees = [];
            try { fees = JSON.parse(p.fees || '[]'); } catch (err) {}
            var rows = fees.map(function (fee) {
                return '<tr><td>' + escapeHtml(fee.title) + (fee.subtitle ? ' <span style="color:#6b6f73">(' + escapeHtml(fee.subtitle) + ')</span>' : '') + '</td><td>Rs ' + escapeHtml(fee.price_rs) + '</td></tr>';
            }).join('');
            var html = '<div class="xp-park-pop">' +
                (p.image ? '<img class="xp-park-img" src="' + escapeHtml(p.image) + '" alt="" loading="lazy" onerror="this.style.display=\'none\'">' : '') +
                '<h4>' + escapeHtml(p.name) + '</h4>' +
                (p.verified === 'yes' ? '<span class="xp-park-verified">Hitee verified</span>' : '') +
                (p.location ? '<div class="xp-park-loc">' + escapeHtml(p.location) + '</div>' : '') +
                '<div class="xp-park-meta">' + (p.capacity && p.capacity !== '0' ? '<span>Capacity ' + escapeHtml(p.capacity) + '</span>' : '') + '</div>' +
                (rows ? '<table>' + rows + '</table>' : '') +
            '</div>';
            new maplibregl.Popup({ maxWidth: '280px', offset: 14 })
                .setLngLat(f.geometry.coordinates)
                .setHTML(html)
                .addTo(map);
        });
        map.on('mouseenter', 'parkings-circle', function () { map.getCanvas().style.cursor = 'pointer'; });
        map.on('mouseleave', 'parkings-circle', function () { map.getCanvas().style.cursor = ''; });

        state.styleReady = true;
        if (state.data) plotStops(false);
    });

    function dimStops(dimmed) {
        if (!state.styleReady) return;
        map.setPaintProperty('stops-circle', 'circle-opacity', dimmed ? 0.12 : 0.92);
        map.setPaintProperty('stops-circle', 'circle-stroke-opacity', dimmed ? 0.12 : 1);
        map.setLayoutProperty('stops-labels', 'visibility', dimmed ? 'none' : 'visible');
    }

    function plotStops(dimmed) {
        if (!state.styleReady || !state.data) return;
        var features = state.data.stops.map(function (stop) {
            return pointFeature(stop.latitude, stop.longitude, { name: stop.name, src: stop.source });
        });
        map.getSource('stops').setData({ type: 'FeatureCollection', features: features });
        dimStops(dimmed);
    }

    function formatMeta(route) {
        var bits = [];
        if (route.duration_mins) {
            var hours = Math.floor(route.duration_mins / 60);
            var mins = route.duration_mins % 60;
            bits.push('<span><i class="bx bx-time-five"></i>' + (hours ? hours + 'h ' : '') + (mins ? mins + 'm' : '') + '</span>');
        }
        if (route.distance_meters) bits.push('<span><i class="bx bx-trip"></i>' + (route.distance_meters / 1000).toFixed(1) + ' km</span>');
        bits.push('<span><i class="bx bx-stop-circle"></i>' + route.stop_count + ' stops</span>');
        return bits.join('');
    }

    function renderList() {
        var container = document.getElementById('xpListView');
        var query = state.search.trim().toLowerCase();
        var routes = state.data.routes.filter(function (route) {
            if (query && !route.name.toLowerCase().includes(query) && !(route.operator || '').toLowerCase().includes(query)) return false;
            return true;
        });

        var stopMatches = query
            ? state.data.stops.filter(function (stop) { return stop.name.toLowerCase().includes(query); }).slice(0, 6)
            : [];

        if (!routes.length && !stopMatches.length) {
            container.innerHTML = '<div class="xp-empty">No routes or stops match your search.</div>';
            return;
        }

        var stopHtml = stopMatches.length
            ? '<div class="xp-stop-results">' + stopMatches.map(function (stop) {
                return '<div class="xp-stop-hit" data-lat="' + stop.latitude + '" data-lng="' + stop.longitude + '">' +
                    '<span class="xp-stop-hit-dot"></span><span class="xp-stop-hit-name">' + escapeHtml(stop.name) + '</span>' +
                    '<i class="bx bx-target-lock"></i></div>';
            }).join('') + '</div>'
            : '';

        container.innerHTML = stopHtml + routes.map(function (route) {
            return '<div class="xp-card" data-route-id="' + escapeHtml(route.id) + '">' +
                '<div class="xp-card-body">' +
                    '<div class="xp-card-title">' + escapeHtml(route.name) + '</div>' +
                    '<div class="xp-card-meta">' + formatMeta(route) + '</div>' +
                    (route.operator ? '<div class="xp-card-meta"><span>' + escapeHtml(route.operator) + '</span></div>' : '') +
                '</div>' +
            '</div>';
        }).join('');

        container.querySelectorAll('.xp-card').forEach(function (card) {
            card.addEventListener('click', function () { openRoute(card.dataset.routeId); });
        });
        container.querySelectorAll('.xp-stop-hit').forEach(function (hit) {
            hit.addEventListener('click', function () {
                var lat = parseFloat(hit.dataset.lat), lng = parseFloat(hit.dataset.lng);
                map.flyTo({ center: [lng, lat], zoom: Math.max(map.getZoom(), 15.8), duration: 700 });
                pulse(lat, lng);
                if (window.xpNudgeEngage) window.xpNudgeEngage();
            });
        });
    }

    function setBusyDetail() {
        document.getElementById('xpDetailName').textContent = 'Loading';
        document.getElementById('xpTimeline').innerHTML = '<div class="xp-loading" style="height:180px"><div class="xp-spinner"></div></div>';
    }

    function directionStopsFor(route, code) {
        /* stops are shared across directions in the payload; directions only
           swap which geometry and endpoints are active */
        return route.stops || [];
    }

    function directionStops(code) {
        return directionStopsFor(state.activeRoute, code);
    }

    function openRoute(routeId) {
        var parts = routeId.split('-', 2);
        var type = parts[0], rawId = parts[1];
        document.getElementById('xpListView').style.display = 'none';
        document.querySelector('.xp-side-head').style.display = 'none';
        document.getElementById('xpDetailView').style.display = 'flex';
        setBusyDetail();
        dimStops(true);

        fetch('{{ url('/explore/route') }}/' + type + '/' + encodeURIComponent(rawId), { headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (!response.ok) throw new Error('failed');
                return response.json();
            })
            .then(function (detail) {
                state.activeRoute = detail;
                state.activeDirection = (detail.directions[0] && detail.directions[0].direction_code) || 0;
                renderDetail();
                if (window.xpNudgeEngage) window.xpNudgeEngage();
            })
            .catch(function () { closeRoute(); });
    }

    function closeRoute() {
        document.getElementById('xpListView').style.display = '';
        document.querySelector('.xp-side-head').style.display = '';
        document.getElementById('xpDetailView').style.display = 'none';
        state.activeRoute = null;
        if (state.styleReady) {
            map.getSource('route').setData(emptyGeo);
            map.getSource('route-stops').setData(emptyGeo);
        }
        dimStops(false);
    }

    function renderDetail() {
        var route = state.activeRoute;
        if (!route) return;
        var color = '#A51C30';

        var direction = null;
        route.directions.forEach(function (d) { if (d.direction_code === state.activeDirection) direction = d; });
        if (!direction) direction = route.directions[0];

        document.getElementById('xpDetailName').textContent = route.name;
        document.getElementById('xpDetailDot').style.background = color;

        var switcher = document.getElementById('xpDirSwitch');
        if (route.directions.length > 1) {
            switcher.style.display = 'flex';
            switcher.innerHTML = route.directions.map(function (d) {
                var stops = directionStopsFor(route, d.direction_code);
                var first = stops[0] ? stops[0].name : 'Origin';
                var last = stops[stops.length - 1] ? stops[stops.length - 1].name : 'Destination';
                return '<button class="xp-dir-btn ' + (d.direction_code === state.activeDirection ? 'active' : '') + '" data-dir="' + d.direction_code + '" title="' + escapeHtml(first) + ' to ' + escapeHtml(last) + '">' + escapeHtml(first) + ' &rarr; ' + escapeHtml(last) + '</button>';
            }).join('');
            switcher.querySelectorAll('.xp-dir-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.activeDirection = parseInt(btn.dataset.dir, 10);
                    renderDetail();
                });
            });
        } else {
            switcher.style.display = 'none';
            switcher.innerHTML = '';
        }

        var meta = [];
        if (route.duration_mins) meta.push('<div class="xp-meta-item"><i class="bx bx-time-five"></i>Duration <strong>' + route.duration_mins + ' min</strong></div>');
        if (route.distance_meters) meta.push('<div class="xp-meta-item"><i class="bx bx-trip"></i>Distance <strong>' + (route.distance_meters / 1000).toFixed(1) + ' km</strong></div>');
        if (route.operator) meta.push('<div class="xp-meta-item"><i class="bx bx-buildings"></i>Operator <strong>' + escapeHtml(route.operator) + '</strong></div>');
        if (route.mode) meta.push('<div class="xp-meta-item"><i class="bx bx-bus"></i>Mode <strong>' + escapeHtml(route.mode) + '</strong></div>');
        document.getElementById('xpMetaGrid').innerHTML = meta.join('');

        var stops = directionStops(state.activeDirection);
        var timeline = document.getElementById('xpTimeline');
        timeline.innerHTML = stops.map(function (stop, index) {
            var endLabel = index === 0
                ? '<span class="xp-end-label">Origin</span>'
                : (index === stops.length - 1 ? '<span class="xp-end-label">Destination</span>' : '');
            var endStyle = (index === 0 || index === stops.length - 1) ? 'background:' + color + ';' : '';
            return '<div class="xp-stop" data-lat="' + stop.latitude + '" data-lng="' + stop.longitude + '">' +
                '<div class="xp-stop-dot" style="box-shadow:0 0 0 2px ' + color + ';' + endStyle + '"></div>' +
                '<div class="xp-stop-name">' + endLabel + escapeHtml(stop.name) + '</div>' +
            '</div>';
        }).join('');
        timeline.querySelectorAll('.xp-stop').forEach(function (row) {
            row.addEventListener('click', function () {
                var lat = parseFloat(row.dataset.lat), lng = parseFloat(row.dataset.lng);
                map.flyTo({ center: [lng, lat], zoom: Math.max(map.getZoom(), 15.5), duration: 600 });
                pulse(lat, lng);
            });
        });

        plotRoute(direction, stops, color);
    }

    function pulse(lat, lng) {
        if (state.pulseMarker) state.pulseMarker.remove();
        var el = document.createElement('div');
        el.className = 'xp-pulse-dot';
        el.style.cssText = 'width:26px;height:26px;border-radius:50%;border:3px solid ' + CRIMSON + ';box-sizing:border-box;';
        el.classList.add('xp-pulse');
        state.pulseMarker = new maplibregl.Marker({ element: el }).setLngLat([lng, lat]).addTo(map);
        setTimeout(function () {
            if (state.pulseMarker) { state.pulseMarker.remove(); state.pulseMarker = null; }
        }, 2400);
    }

    function plotRoute(direction, stops, color) {
        if (!state.styleReady) return;

        var coords = (direction.geometry || []).map(function (c) { return [c[0], c[1]]; });
        if (coords.length >= 2) {
            map.getSource('route').setData({
                type: 'Feature',
                geometry: { type: 'LineString', coordinates: coords },
                properties: { color: color },
            });
        } else {
            map.getSource('route').setData(emptyGeo);
        }

        var stopFeatures = stops.map(function (stop, index) {
            return pointFeature(stop.latitude, stop.longitude, {
                name: stop.name,
                color: color,
                end: (index === 0 || index === stops.length - 1) ? 'yes' : 'no',
            });
        });
        map.getSource('route-stops').setData({ type: 'FeatureCollection', features: stopFeatures });

        var all = coords.concat(stopFeatures.map(function (f) { return f.geometry.coordinates; }));
        if (all.length) {
            var bounds = all.reduce(function (b, c) { return b.extend(c); }, new maplibregl.LngLatBounds(all[0], all[0]));
            map.fitBounds(bounds, { padding: { top: 50, bottom: 50, left: 60, right: 60 }, duration: 700 });
        }
    }

    /* live buses: few markers, so rich HTML elements are cheap */
    function busElement() {
        var el = document.createElement('div');
        el.className = 'xp-bus-marker';
        el.innerHTML = '<svg viewBox="0 0 24 24"><path d="M4 16a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3h16a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3v2a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-2H7v2a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-2Zm3-9a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1H7Zm-1 8a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm12 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"/></svg>';
        return el;
    }

    function refreshBuses() {
        fetch('{{ route('explore.buses') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                var seen = {};
                data.buses.forEach(function (bus) {
                    seen[bus.id] = true;
                    var label = escapeHtml(bus.name || bus.bus_number || 'Bus') + ' (live)';
                    if (state.busMarkers[bus.id]) {
                        state.busMarkers[bus.id].setLngLat([bus.longitude, bus.latitude]);
                    } else {
                        var marker = new maplibregl.Marker({ element: busElement() })
                            .setLngLat([bus.longitude, bus.latitude])
                            .addTo(map);
                        marker.getElement().title = label;
                        state.busMarkers[bus.id] = marker;
                    }
                });
                Object.keys(state.busMarkers).forEach(function (id) {
                    if (!seen[id]) {
                        state.busMarkers[id].remove();
                        delete state.busMarkers[id];
                    }
                });
            })
            .catch(function () {});
    }

    /* Modes: routes and parking never share the map at once. */
    var parkingState = { loaded: false, visible: false, parkings: [], filter: 'all' };
    var mode = 'routes';
    var modeRoutesBtn = document.getElementById('xpModeRoutes');
    var modeParkingBtn = document.getElementById('xpModeParking');

    function parkingVisibleSet(visible) {
        if (!state.styleReady) return;
        var v = visible ? 'visible' : 'none';
        map.setLayoutProperty('parkings-circle', 'visibility', v);
        map.setLayoutProperty('parkings-p', 'visibility', v);
    }

    function stopsVisibleSet(visible) {
        if (!state.styleReady) return;
        var v = visible ? 'visible' : 'none';
        map.setLayoutProperty('stops-circle', 'visibility', v);
        map.setLayoutProperty('stops-labels', 'visibility', v);
    }

    function applyParkFilter() {
        if (!state.styleReady) return;
        var f = parkingState.filter === 'all'
            ? ['has', 'name']
            : ['==', ['get', 'verified'], parkingState.filter === 'verified' ? 'yes' : 'no'];
        map.setFilter('parkings-circle', f);
        map.setFilter('parkings-p', f);
    }

    function renderParkingList() {
        var container = document.getElementById('xpListView');
        var rows = parkingState.parkings.filter(function (p) {
            if (parkingState.filter !== 'all' && (p.verified ? 'verified' : 'unverified') !== parkingState.filter) return false;
            var q = state.search.trim().toLowerCase();
            if (q && !p.name.toLowerCase().includes(q) && !(p.location || '').toLowerCase().includes(q)) return false;
            return true;
        });
        if (!rows.length) {
            container.innerHTML = '<div class="xp-empty">No parking locations match.</div>';
            return;
        }
        container.innerHTML = rows.map(function (p) {
            var badge = p.verified
                ? '<span class="xp-park-verified-badge">Verified</span>'
                : '<span class="xp-park-unverified-badge">Unverified</span>';
            return '<div class="xp-park-row" data-lat="' + p.latitude + '" data-lng="' + p.longitude + '" data-pid="' + p.id + '">' +
                (p.image ? '<img src="' + escapeHtml(p.image) + '" alt="" loading="lazy" onerror="this.remove()">' : '') +
                '<div class="xp-park-row-body">' +
                    '<div class="xp-park-row-name">' + escapeHtml(p.name) + '</div>' +
                    '<div class="xp-park-row-loc">' + escapeHtml(p.location || '') + '</div>' +
                '</div>' + badge +
            '</div>';
        }).join('');
        container.querySelectorAll('.xp-park-row').forEach(function (row) {
            row.addEventListener('click', function () {
                var lat = parseFloat(row.dataset.lat), lng = parseFloat(row.dataset.lng);
                map.flyTo({ center: [lng, lat], zoom: Math.max(map.getZoom(), 15.5), duration: 700 });
                pulse(lat, lng);
                if (window.xpNudgeEngage) window.xpNudgeEngage();
            });
        });
    }

    function setMode(next) {
        if (mode === next) return;
        mode = next;
        var parking = mode === 'parking';
        modeRoutesBtn.classList.toggle('active', !parking);
        modeParkingBtn.classList.toggle('active', parking);
        modeRoutesBtn.setAttribute('aria-selected', parking ? 'false' : 'true');
        modeParkingBtn.setAttribute('aria-selected', parking ? 'true' : 'false');
        document.getElementById('xpParkFilters').style.display = parking ? 'flex' : 'none';
        document.getElementById('xpSearch').placeholder = parking ? 'Search parking locations' : 'Search routes or stops';

        if (parking) {
            closeRoute();
            stopsVisibleSet(false);
            if (parkingState.loaded) {
                parkingVisibleSet(true);
                applyParkFilter();
                renderParkingList();
            } else {
                loadParkings();
            }
        } else {
            parkingVisibleSet(false);
            stopsVisibleSet(true);
            if (state.data) renderList();
        }
    }

    function loadParkings() {
        document.getElementById('xpListView').innerHTML = '<div class="xp-loading"><div class="xp-spinner"></div><div>Loading parking locations</div></div>';
        fetch('{{ route('explore.parkings') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
            .then(function (data) {
                parkingState.loaded = true;
                parkingState.parkings = data.parkings;
                var features = data.parkings.map(function (p) {
                    return pointFeature(p.latitude, p.longitude, {
                        name: p.name, location: p.location, capacity: String(p.capacity || ''),
                        verified: p.verified ? 'yes' : 'no', fees: JSON.stringify(p.fees || []),
                        image: p.image || '',
                    });
                });
                var apply = function () {
                    map.getSource('parkings').setData({ type: 'FeatureCollection', features: features });
                    parkingVisibleSet(true);
                    applyParkFilter();
                };
                if (state.styleReady) apply(); else map.once('load', apply);
                renderParkingList();
            })
            .catch(function () {
                document.getElementById('xpListView').innerHTML = '<div class="xp-empty">Could not load parking locations.</div>';
            });
    }

    modeRoutesBtn.addEventListener('click', function () { setMode('routes'); });
    modeParkingBtn.addEventListener('click', function () { setMode('parking'); });

    document.querySelectorAll('#xpParkFilters .xp-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('#xpParkFilters .xp-chip').forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            parkingState.filter = chip.dataset.park;
            applyParkFilter();
            renderParkingList();
        });
    });

    /* opening any route always returns the map to routes mode */
    var origOpenRoute = openRoute;
    openRoute = function (routeId) {
        if (mode !== 'routes') setMode('routes');
        origOpenRoute(routeId);
    };

    /* init */
    fetch('{{ route('explore.data') }}', { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            state.data = data;
            renderList();
            plotStops(false);
        })
        .catch(function () {
            document.getElementById('xpListView').innerHTML = '<div class="xp-empty">Could not load the network. Please refresh.</div>';
        });

    refreshBuses();
    setInterval(refreshBuses, 15000);

    document.getElementById('xpSearch').addEventListener('input', function (e) {
        state.search = e.target.value;
        if (mode === 'parking' && parkingState.loaded) renderParkingList(); else renderList();
    });
    document.getElementById('xpBack').addEventListener('click', closeRoute);
})();
</script>

@guest
@if(!$embedded)
<script>
(function () {
    /* Guest nudge: first appears after engagement or 25s, reappears every 90s
       when dismissed. Never rendered at all for signed-in users. */
    var nudge = document.getElementById('xpNudge');
    if (!nudge) return;
    var engagements = 0;
    var firstTimer = setTimeout(show, 25000);
    var repeatTimer = null;

    function show() {
        nudge.classList.add('show');
    }
    function hide() {
        nudge.classList.remove('show');
    }
    function reschedule() {
        if (repeatTimer) clearTimeout(repeatTimer);
        repeatTimer = setTimeout(show, 90000);
    }

    window.xpNudgeEngage = function () {
        engagements += 1;
        if (engagements >= 2 && !nudge.classList.contains('show')) {
            clearTimeout(firstTimer);
            show();
        }
    };

    document.getElementById('xpNudgeClose').addEventListener('click', function () { hide(); reschedule(); });
    document.getElementById('xpNudgeLater').addEventListener('click', function () { hide(); reschedule(); });
})();
</script>
@endif
@endguest

</body>
</html>
