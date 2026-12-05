<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hitee - Automated Fare Collection &amp; Mobility Infrastructure for Nepal</title>
    <meta name="description" content="Secure, connected fare collection infrastructure for Nepal's public transport. Live transit map, NFC tap-to-ride, operator dashboards and data-driven mobility.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="robots" content="index, follow">
    <meta name="keywords" content="automated fare collection nepal, hitee card, cashless bus payment kathmandu, NFC transit card nepal, mobility infrastructure">
    <meta name="theme-color" content="#fafaf9">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Hitee">
    <meta property="og:title" content="Hitee - Automated Fare Collection &amp; Mobility Infrastructure for Nepal">
    <meta property="og:description" content="Secure, connected fare collection infrastructure with a live public transit map anyone can use.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('assets/img/landing/og-landing.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Hitee - Mobility Infrastructure for Nepal">
    <meta name="twitter:description" content="Automated fare collection, live transit data and cashless travel across Nepal.">
    <meta name="twitter:image" content="{{ asset('assets/img/landing/og-landing.png') }}">

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preload" href="{{ asset('assets/fonts/landing/outfit-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/vendor/boxicons/css/boxicons.min.css') }}">

    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Organization",
        "name": "Hitee",
        "url": "{{ url('/') }}",
        "logo": "{{ asset('assets/img/hitee/logo_big.png') }}",
        "description": "Automated fare collection and mobility infrastructure for Nepal's public transportation."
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
            {"@@type": "Question", "name": "What is Hitee?", "acceptedAnswer": {"@@type": "Answer", "text": "Hitee is an automated fare collection and mobility infrastructure platform for Nepal's public transport. It connects passengers, validators, operators and data through one system, and runs a live public transit map anyone can use."}},
            {"@@type": "Question", "name": "Do I need an account to use the transit map?", "acceptedAnswer": {"@@type": "Answer", "text": "No. The live transit map is free for everyone without an account. A Hitee account is only needed for a travel card, top-ups and trip history."}},
            {"@@type": "Question", "name": "How does the Hitee card work?", "acceptedAnswer": {"@@type": "Answer", "text": "Passengers tap the card on a validator when boarding. The correct fare is processed securely and recorded, with no cash and no change needed. QR and EMV open-loop payments are in development."}},
            {"@@type": "Question", "name": "Which areas does the network cover?", "acceptedAnswer": {"@@type": "Answer", "text": "The transit network map covers Kathmandu, Bhaktapur and Lalitpur in the valley, plus Sunsari, Morang and Jhapa in eastern Nepal, including Itahari, Dharan, Biratnagar, Birtamode and Damak."}},
            {"@@type": "Question", "name": "How can a transport operator join the pilot?", "acceptedAnswer": {"@@type": "Answer", "text": "Hitee is preparing a controlled pilot with selected transport operators across Kathmandu and Jhapa, planned at 20 buses. Operators interested in joining can reach the team through the partner page."}}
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
            --paper-raise: #ffffff;
            --paper-tint: #f4f1f1;
            --line: #E8E3E3;
            --crimson: #A51C30;
            --crimson-deep: #7D1424;
            --crimson-wash: #FDF0F2;
            --btn-primary-bg: #171717;
            --btn-primary-fg: #ffffff;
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
                --line: #333333;
                --crimson: #D13B51;
                --crimson-deep: #A51C30;
                --crimson-wash: #2D1A1D;
                --btn-primary-bg: #ecedee;
                --btn-primary-fg: #171717;
                --shadow-tint: rgba(0, 0, 0, 0.35);
            }
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }

        body {
            font-family: 'Source Sans 3', system-ui, -apple-system, sans-serif;
            background: var(--paper);
            color: var(--ink);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, .btn, .eyebrow, .nav-links a, .nav-signin, .num, .no, .cap-status, .faq-q {
            font-family: 'Outfit', system-ui, -apple-system, sans-serif;
        }
        img { max-width: 100%; display: block; }
        a { color: inherit; text-decoration: none; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }

        .rv { opacity: 0; transform: translateY(22px); transition: opacity 0.7s cubic-bezier(0.16,1,0.3,1), transform 0.7s cubic-bezier(0.16,1,0.3,1); }
        .rv.on { opacity: 1; transform: none; }
        .gsap-motion .rv { transition: none; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .rv { opacity: 1; transform: none; transition: none; }
        }

        /* nav */
        .nav { position: fixed; top: 0; left: 0; right: 0; z-index: 60; height: 64px; display: flex; align-items: center; transition: background 0.25s, border-color 0.25s; border-bottom: 1px solid transparent; }
        .nav.scrolled { background: color-mix(in srgb, var(--paper) 82%, transparent); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border-bottom-color: var(--line); }
        .nav-in { display: flex; align-items: center; width: 100%; gap: 28px; }
        .nav-logo { height: 34px; width: auto; }
        .nav-links { display: flex; gap: 26px; margin-left: 12px; }
        .nav-links a { font-size: 0.92rem; font-weight: 500; color: var(--ink-soft); transition: color 0.15s; }
        .nav-links a:hover { color: var(--ink); }
        .nav-end { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .nav-signin { font-size: 0.92rem; font-weight: 500; color: var(--ink-soft); padding: 8px 6px; }
        .nav-signin:hover { color: var(--ink); }
        @media (max-width: 860px) { .nav-links { display: none; } }

        /* buttons: pill lock */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 10px; font-weight: 600; font-size: 0.95rem; padding: 11px 22px; cursor: pointer; border: 1.5px solid transparent; transition: transform 0.15s cubic-bezier(0.16,1,0.3,1), background 0.15s, border-color 0.15s; white-space: nowrap; }
        .btn:hover { transform: translateY(-1px); }
        .btn:active { transform: scale(0.97); }
        .btn-primary { background: var(--btn-primary-bg); color: var(--btn-primary-fg); }
        .btn-primary:hover { background: var(--crimson); }
        .btn-ghost { border-color: var(--line); color: var(--ink); background: transparent; }
        .btn-ghost:hover { border-color: var(--ink-mute); }
        .btn-lg { padding: 14px 28px; font-size: 1rem; }
        .btn-sm { padding: 8px 18px; font-size: 0.88rem; }

        /* hero */
        .hero { position: relative; min-height: 100dvh; display: flex; align-items: center; padding-top: 96px; padding-bottom: 56px; overflow: hidden; }
        .hero::before { content: ''; position: absolute; inset: 0; background:
            radial-gradient(ellipse 90% 70% at 15% 0%, rgba(165,28,48,0.055) 0%, transparent 55%),
            radial-gradient(ellipse 70% 60% at 90% 90%, rgba(165,28,48,0.04) 0%, transparent 60%),
            linear-gradient(180deg, rgba(253,240,242,0.5) 0%, transparent 45%);
            pointer-events: none; }
        .hero-grid { position: relative; z-index: 1; }
        @media (prefers-color-scheme: dark) {
            .hero::before { background:
                radial-gradient(ellipse 90% 70% at 15% 0%, rgba(209,59,81,0.07) 0%, transparent 55%),
                radial-gradient(ellipse 70% 60% at 90% 90%, rgba(209,59,81,0.05) 0%, transparent 60%); }
        }
        .hero-grid { position: relative; display: grid; grid-template-columns: 6fr 5fr; gap: 48px; align-items: center; width: 100%; }
        .eyebrow { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--crimson); margin-bottom: 16px; }
        .hero h1 { font-size: clamp(2.5rem, 4.4vw, 3.8rem); line-height: 1.05; letter-spacing: -0.03em; font-weight: 750; margin-bottom: 20px; }
        .hero-sub { font-size: 1.1rem; color: var(--ink-mute); max-width: 48ch; margin-bottom: 30px; line-height: 1.6; }
        .hero-ctas { display: flex; gap: 12px; flex-wrap: wrap; }
        .hero-visual { position: relative; display: flex; justify-content: center; perspective: 1100px; }
        .hero-card-3d { position: relative; width: min(100%, 560px); transform-style: preserve-3d; will-change: transform; }
        .hero-card-3d img { width: 100%; height: auto; filter: drop-shadow(0 32px 48px var(--shadow-tint)); border-radius: 12px; }
        .hero-card-glare { position: absolute; inset: 0; border-radius: 12px; pointer-events: none; background: radial-gradient(circle at var(--gx, 50%) var(--gy, 50%), rgba(255,255,255,0.28) 0%, transparent 55%); opacity: 0; transition: opacity 0.3s; mix-blend-mode: screen; }
        .hero-card-3d:hover .hero-card-glare { opacity: 1; }
        .hero-glimmer { position: absolute; top: -10%; bottom: -10%; width: 34%; left: -45%; pointer-events: none; transform: skewX(-18deg); background: linear-gradient(90deg, transparent, rgba(255,255,255,0.30), transparent); mix-blend-mode: screen; }
        @media (prefers-reduced-motion: reduce) { .hero-glimmer, .hero-card-glare { display: none; } }

        /* stats band */
        .stats { position: relative; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); background: var(--paper-raise); }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); }
        .stat { padding: 30px 24px; }
        .stat + .stat { border-left: 1px solid var(--line); }
        .stat .num { font-size: 2.1rem; font-weight: 700; letter-spacing: -0.02em; }
        .stat .num .live-inline { color: var(--crimson); }
        .stat .lbl { font-size: 0.84rem; color: var(--ink-mute); margin-top: 2px; }
        @media (max-width: 720px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .stat:nth-child(3) { border-left: none; }
            .stat { border-top: 1px solid var(--line); }
            .stat:nth-child(-n+2) { border-top: none; }
        }

        section.block { padding: 96px 0; }
        .sec-head { max-width: 660px; margin-bottom: 52px; }
        .sec-head h2 { font-size: clamp(1.8rem, 3vw, 2.5rem); letter-spacing: -0.025em; line-height: 1.12; font-weight: 700; margin-bottom: 14px; }
        .sec-head p { color: var(--ink-mute); font-size: 1.05rem; max-width: 58ch; }

        /* problem grid: asymmetric numbered rows */
        .problem-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 16px; }
        .prob { border: 1px solid var(--line); border-radius: 16px; padding: 26px 26px 24px; background: var(--paper-raise); transition: transform 0.2s cubic-bezier(0.16,1,0.3,1), box-shadow 0.2s; }
        .prob:hover { transform: translateY(-3px); box-shadow: 0 18px 40px -18px var(--shadow-tint); }
        .prob .no { font-size: 0.8rem; color: var(--crimson); font-weight: 700; letter-spacing: 0.06em; display: block; margin-bottom: 14px; }
        .prob h3 { font-size: 1.08rem; font-weight: 700; letter-spacing: -0.01em; margin-bottom: 8px; }
        .prob p { font-size: 0.92rem; color: var(--ink-mute); }
        .prob:nth-child(1) { grid-column: span 3; }
        .prob:nth-child(2) { grid-column: span 3; }
        .prob:nth-child(3) { grid-column: span 2; }
        .prob:nth-child(4) { grid-column: span 2; }
        .prob:nth-child(5) { grid-column: span 2; }
        @media (max-width: 860px) {
            .prob:nth-child(n) { grid-column: span 6; }
        }

        /* approach: wide-left + stacked-right, not cards */
        .approach-grid { display: grid; grid-template-columns: 5fr 6fr; gap: 56px; }
        .approach-lead { border-radius: 16px; background: var(--crimson); color: #fff; padding: 40px 36px; display: flex; flex-direction: column; justify-content: flex-end; min-height: 380px; }
        .approach-lead h3 { font-size: 1.6rem; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 10px; }
        .approach-lead p { opacity: 0.88; font-size: 1rem; max-width: 40ch; }
        .approach-lead .no { font-size: 3.2rem; font-weight: 700; opacity: 0.35; line-height: 1; margin-bottom: auto; }
        .approach-stack { display: grid; gap: 16px; align-content: start; }
        .approach-item { border: 1px solid var(--line); border-radius: 16px; background: var(--paper-raise); padding: 28px 30px; display: grid; grid-template-columns: auto 1fr; gap: 20px; align-items: start; transition: transform 0.2s cubic-bezier(0.16,1,0.3,1), box-shadow 0.2s; }
        .approach-item:hover { transform: translateY(-2px); box-shadow: 0 16px 36px -18px var(--shadow-tint); }
        .approach-item .no { font-size: 1.6rem; font-weight: 700; color: var(--crimson); line-height: 1.1; }
        .approach-item h3 { font-size: 1.12rem; font-weight: 700; margin-bottom: 6px; }
        .approach-item p { font-size: 0.94rem; color: var(--ink-mute); }
        @media (max-width: 860px) { .approach-grid { grid-template-columns: 1fr; } .approach-lead { min-height: 260px; } }

        /* live embed */
        .embed-shell { position: relative; border-radius: 16px; overflow: hidden; border: 1px solid var(--line); box-shadow: 0 24px 60px -28px var(--shadow-tint); }
        .embed-shell iframe { width: 100%; height: 560px; border: 0; display: block; background: var(--paper-tint); }
        .embed-open { position: absolute; right: 16px; bottom: 16px; z-index: 5; background: var(--paper-raise); border: 1px solid var(--line); border-radius: 999px; padding: 10px 20px; font-weight: 600; font-size: 0.9rem; box-shadow: 0 10px 28px -10px var(--shadow-tint); display: inline-flex; align-items: center; gap: 8px; transition: transform 0.15s; }
        .embed-open:hover { transform: translateY(-1px); }
        .embed-open i { color: var(--crimson); }

        /* capability clusters */
        .cap-cluster { margin-bottom: 36px; }
        .cap-cluster-label { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-mute); margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
        .cap-cluster-label::after { content: ''; flex: 1; height: 1px; background: var(--line); }
        .cap-row { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 15px 4px; border-bottom: 1px solid var(--line); }
        .cap-row:last-child { border-bottom: none; }
        .cap-name { font-size: 1rem; font-weight: 550; }
        .cap-status { font-size: 0.78rem; font-weight: 650; border-radius: 999px; padding: 4px 14px; white-space: nowrap; }
        .cap-tested { background: #e8f5e9; color: #2e7d32; }
        .cap-dev { background: var(--crimson-wash); color: var(--crimson); }
        .cap-plan { background: var(--paper-tint); color: var(--ink-mute); }
        @media (prefers-color-scheme: dark) {
            .cap-tested { background: #16301c; color: #6fd68b; }
        }

        /* ecosystem chain */
        .chain { display: flex; align-items: stretch; gap: 0; overflow-x: auto; padding-bottom: 8px; scrollbar-width: thin; }
        .chain-node { flex: 1 0 150px; border: 1px solid var(--line); background: var(--paper-raise); border-radius: 14px; padding: 20px 18px; position: relative; margin-right: 34px; transition: transform 0.2s cubic-bezier(0.16,1,0.3,1), box-shadow 0.2s; }
        .chain-node:hover { transform: translateY(-2px); box-shadow: 0 14px 30px -16px var(--shadow-tint); }
        .chain-node:last-child { margin-right: 0; }
        .chain-node::after { content: ''; position: absolute; right: -24px; top: 50%; width: 16px; height: 2px; background: var(--crimson); transform: translateY(-50%); }
        .chain-node:last-child::after { display: none; }
        .chain-node i { font-size: 1.4rem; color: var(--crimson); display: block; margin-bottom: 10px; }
        .chain-node h4 { font-size: 0.92rem; font-weight: 650; margin-bottom: 4px; }
        .chain-node p { font-size: 0.78rem; color: var(--ink-mute); line-height: 1.45; }

        /* pilot */
        .pilot-band { border-radius: 16px; background: var(--paper-raise); border: 1px solid var(--line); padding: 44px; display: grid; grid-template-columns: 2fr 3fr; gap: 44px; align-items: center; }
        .pilot-band h2 { font-size: clamp(1.6rem, 2.6vw, 2.2rem); letter-spacing: -0.02em; font-weight: 700; margin-bottom: 12px; }
        .pilot-band p { color: var(--ink-mute); margin-bottom: 24px; font-size: 1rem; }
        .pilot-nums { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0; }
        .pilot-num { padding: 8px 20px; }
        .pilot-num + .pilot-num { border-left: 1px solid var(--line); }
        .pilot-num .n { font-size: 2.2rem; font-weight: 700; color: var(--crimson); letter-spacing: -0.02em; }
        .pilot-num .l { font-size: 0.84rem; color: var(--ink-mute); margin-top: 2px; line-height: 1.4; }
        @media (max-width: 860px) { .pilot-band { grid-template-columns: 1fr; padding: 30px 24px; } .pilot-nums { grid-template-columns: 1fr; } .pilot-num + .pilot-num { border-left: none; border-top: 1px solid var(--line); } }

        /* passenger steps */
        .steps { display: grid; grid-template-columns: repeat(3, 1fr); border-top: 1px solid var(--line); }
        .step { padding: 32px 28px 8px; }
        .step + .step { border-left: 1px solid var(--line); }
        .step .no { font-size: 2.4rem; font-weight: 700; color: var(--crimson); letter-spacing: -0.03em; line-height: 1; display: block; margin-bottom: 14px; }
        .step h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; }
        .step p { font-size: 0.94rem; color: var(--ink-mute); }
        @media (max-width: 720px) {
            .steps { grid-template-columns: 1fr; }
            .step + .step { border-left: none; border-top: 1px solid var(--line); }
        }

        /* faq */
        .faq-item { border-bottom: 1px solid var(--line); }
        .faq-item:first-child { border-top: 1px solid var(--line); }
        .faq-q { width: 100%; background: none; border: none; font-family: inherit; text-align: left; padding: 22px 4px; font-size: 1.05rem; font-weight: 600; color: var(--ink); cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        .faq-q i { color: var(--ink-mute); transition: transform 0.25s cubic-bezier(0.16,1,0.3,1), color 0.2s; font-size: 1.2rem; flex-shrink: 0; }
        .faq-q:hover i { color: var(--crimson); transform: rotate(90deg); }
        .faq-item.open .faq-q:hover i { transform: rotate(45deg); }
        .faq-item.open .faq-q i { transform: rotate(45deg); color: var(--crimson); }
        .faq-a { max-height: 0; overflow: hidden; transition: max-height 0.35s cubic-bezier(0.16,1,0.3,1); }
        .faq-a p { padding: 0 4px 22px; color: var(--ink-mute); font-size: 0.97rem; max-width: 68ch; }

        /* final cta: the one deliberate color block */
        .final { background: var(--crimson); color: #fff; padding: 96px 24px; text-align: center; }
        .final h2 { font-size: clamp(1.9rem, 3.6vw, 2.8rem); letter-spacing: -0.025em; font-weight: 750; margin-bottom: 14px; max-width: 700px; margin-left: auto; margin-right: auto; }
        .final p { opacity: 0.88; font-size: 1.06rem; margin-bottom: 32px; }
        .final .cta-row { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .final .btn-light { background: #fff; color: var(--crimson-deep); }
        .final .btn-light:hover { background: #f6e8e9; }
        .final .btn-outline-w { border-color: rgba(255,255,255,0.55); color: #fff; }
        .final .btn-outline-w:hover { border-color: #fff; }

        /* footer */
        footer { border-top: 1px solid var(--line); padding: 56px 0 32px; }
        .foot-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; margin-bottom: 44px; }
        .foot-logo { height: 30px; width: auto; margin-bottom: 14px; }
        .foot-tag { font-size: 0.92rem; color: var(--ink-mute); max-width: 32ch; }
        .foot-col h4 { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-mute); margin-bottom: 14px; }
        .foot-col a { display: block; font-size: 0.94rem; color: var(--ink-soft); padding: 5px 0; transition: color 0.15s; }
        .foot-col a:hover { color: var(--crimson); }
        .foot-base { border-top: 1px solid var(--line); padding-top: 24px; display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; font-size: 0.82rem; color: var(--ink-mute); }
        @media (max-width: 860px) { .foot-grid { grid-template-columns: 1fr 1fr; } }

        @media (max-width: 900px) {
            .hero { padding-top: 108px; min-height: 0; }
            .hero-grid { grid-template-columns: 1fr; gap: 44px; }
            .hero-visual img { width: min(100%, 420px); }
            section.block { padding: 64px 0; }
            .embed-shell iframe { height: 420px; }
        }
    </style>
</head>
<body>

@include('public.header')

<header class="hero">
    <div class="wrap hero-grid">
        <div>
            <div class="eyebrow hero-anim">Hitee Mobility</div>
            <h1 class="hero-anim">Automated fare collection &amp; mobility infrastructure for Nepal.</h1>
            <p class="hero-sub hero-anim">Secure, connected fare collection helping operators move from cash to reliable digital payments, with a live transit map for everyone.</p>
            <div class="hero-ctas hero-anim">
                <a href="{{ route('explore') }}" class="btn btn-primary btn-lg">Explore the live map</a>
                <a href="https://hitee.ai/en/hitee-card" class="btn btn-ghost btn-lg">Partner with us</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-card-3d" id="heroCard3d">
                <img src="{{ asset('assets/img/landing/card-hero.webp') }}" alt="The Hitee card: a deep red contactless travel card with NFC symbol, supported transport services and QR code" width="575" height="434" fetchpriority="high" decoding="async">
                <div class="hero-card-glare" aria-hidden="true"></div>
                <div class="hero-glimmer" aria-hidden="true"></div>
            </div>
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

<section class="block" id="network">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>Nepal's public transport is stuck on cash and paper</h2>
            <p>The problems are structural, and every operator feels them daily.</p>
        </div>
        <div class="problem-grid">
            <div class="prob rv">
                <span class="no">01 / No route data</span>
                <h3>Fragmented bus operators</h3>
                <p>Many small operators run overlapping routes with no shared data or common standard.</p>
            </div>
            <div class="prob rv" style="transition-delay: 0.06s">
                <span class="no">02 / Revenue leakage</span>
                <h3>Cash-heavy fare collection</h3>
                <p>Cash handling creates revenue leakage and limited financial visibility, slows boarding, and makes exact change a daily friction for passengers.</p>
            </div>
            <div class="prob rv" style="transition-delay: 0.1s">
                <span class="no">03 / No ridership data</span>
                <h3>No reliable passenger data</h3>
                <p>Operators and planners cannot see ridership, demand or vehicle utilisation in real time.</p>
            </div>
            <div class="prob rv" style="transition-delay: 0.14s">
                <span class="no">04 / High hardware cost</span>
                <h3>Digital payments are hard to adopt</h3>
                <p>High upfront validator costs and low trust in new technology slow adoption.</p>
            </div>
            <div class="prob rv" style="transition-delay: 0.18s">
                <span class="no">05 / No dashboards</span>
                <h3>Limited operational visibility</h3>
                <p>Operators struggle to track revenue, vehicles and performance without a digital layer.</p>
            </div>
        </div>
    </div>
</section>

<section class="block">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>One infrastructure. Multiple ways to pay.</h2>
            <p>The Hitee ecosystem connects passengers, validators, operators and data through one platform.</p>
        </div>
        <div class="approach-grid">
            <div class="approach-lead rv">
                <span class="no">01</span>
                <h3>Multiple ways to pay</h3>
                <p>NFC, Hitee Card, QR and a roadmap to EMV open-loop. Passengers choose what works for them while operators settle to one platform.</p>
            </div>
            <div class="approach-stack">
                <div class="approach-item rv" style="transition-delay: 0.08s">
                    <span class="no">02</span>
                    <div>
                        <h3>Validator &amp; platform</h3>
                        <p>Hitee validator devices, the mobility platform, transaction processing, settlement and reconciliation, built for high-frequency public transport.</p>
                    </div>
                </div>
                <div class="approach-item rv" style="transition-delay: 0.14s">
                    <span class="no">03</span>
                    <div>
                        <h3>Mobility intelligence</h3>
                        <p>Appropriately aggregated and anonymised data that helps operators and public stakeholders understand demand, utilisation and service gaps.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="block">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>The network is already live</h2>
            <p>Every route, every stop and the buses moving right now, open to everyone without an account.</p>
        </div>
        <div class="embed-shell rv">
            <iframe src="{{ route('explore', ['embed' => 1]) }}" title="Live Hitee transit network map" loading="lazy"></iframe>
            <a href="{{ route('explore') }}" class="embed-open"><i class="bx bx-fullscreen"></i>Open full map</a>
        </div>
    </div>
</section>

<section class="block">
    <div class="wrap" style="max-width: 860px">
        <div class="sec-head rv">
            <h2>Where each capability stands today</h2>
            <p>Every component is at a different stage. We only claim what has been tested, developed or is in active development.</p>
        </div>
        <div class="rv">
            <div class="cap-cluster">
                <div class="cap-cluster-label">Tested today</div>
                <div class="cap-row"><span class="cap-name">Hitee closed-loop card</span><span class="cap-status cap-tested">Tested</span></div>
                <div class="cap-row"><span class="cap-name">NFC tap</span><span class="cap-status cap-tested">Tested</span></div>
                <div class="cap-row"><span class="cap-name">Card initialization</span><span class="cap-status cap-tested">Developed / tested</span></div>
                <div class="cap-row"><span class="cap-name">Validator integration</span><span class="cap-status cap-tested">Hardware validated</span></div>
            </div>
            <div class="cap-cluster">
                <div class="cap-cluster-label">In active development</div>
                <div class="cap-row"><span class="cap-name">QR code payment</span><span class="cap-status cap-dev">In development</span></div>
                <div class="cap-row"><span class="cap-name">EMV / open-loop bank cards</span><span class="cap-status cap-dev">In development</span></div>
            </div>
            <div class="cap-cluster">
                <div class="cap-cluster-label">Roadmap</div>
                <div class="cap-row"><span class="cap-name">EMV L3 certification</span><span class="cap-status cap-plan">Planned</span></div>
                <div class="cap-row"><span class="cap-name">Mobile wallets &amp; partner payments</span><span class="cap-status cap-plan">Future</span></div>
                <div class="cap-row"><span class="cap-name">ISO 27001 &amp; ISO 9001</span><span class="cap-status cap-plan">Roadmap</span></div>
            </div>
        </div>
    </div>
</section>

<section class="block">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>How the ecosystem connects</h2>
        </div>
        <div class="chain rv">
            <div class="chain-node"><i class="bx bx-user"></i><h4>Passenger</h4><p>Taps or scans to board</p></div>
            <div class="chain-node"><i class="bx bx-rfid"></i><h4>Card, NFC or QR</h4><p>Multiple ways to pay, one platform</p></div>
            <div class="chain-node"><i class="bx bx-scan"></i><h4>Hitee validator</h4><p>On-bus fare validation and entry control</p></div>
            <div class="chain-node"><i class="bx bx-lock-alt"></i><h4>Secure layer</h4><p>Encrypted fare processing end to end</p></div>
            <div class="chain-node"><i class="bx bx-server"></i><h4>Mobility platform</h4><p>Processing, settlement and reconciliation</p></div>
            <div class="chain-node"><i class="bx bx-line-chart"></i><h4>Operator dashboard</h4><p>Real-time revenue, ridership and routes</p></div>
        </div>
    </div>
</section>

<section class="block" id="pilot">
    <div class="wrap">
        <div class="pilot-band rv">
            <div>
                <div class="eyebrow">Pilot phase</div>
                <h2>From validated prototype to real-world pilot</h2>
                <p>A controlled pilot with selected transport operators across Kathmandu and Jhapa, validating reliability, payment workflows and passenger adoption under real conditions.</p>
                <a href="https://hitee.ai/en/hitee-card" class="btn btn-primary">Discuss a pilot</a>
            </div>
            <div class="pilot-nums">
                <div class="pilot-num"><span class="n">20</span><div class="l">pilot buses planned across Kathmandu and Jhapa</div></div>
                <div class="pilot-num"><span class="n">3</span><div class="l">corridors: Sankhu, Jhapa, Nepal Yatayat mixed routes</div></div>
                <div class="pilot-num"><span class="n">5,000</span><div class="l">potential daily passenger journeys, where operator data supports it</div></div>
            </div>
        </div>
    </div>
</section>

<section class="block">
    <div class="wrap">
        <div class="sec-head rv">
            <h2>For passengers</h2>
            <p>A simple journey for everyday commuters.</p>
        </div>
        <div class="steps">
            <div class="step rv"><span class="no">01</span><h3>Get your card</h3><p>Create an account, verify your identity, and apply online in minutes.</p></div>
            <div class="step rv" style="transition-delay: 0.08s"><span class="no">02</span><h3>Tap or scan</h3><p>Board and tap the validator. No cash, no change, no negotiation.</p></div>
            <div class="step rv" style="transition-delay: 0.16s"><span class="no">03</span><h3>Travel</h3><p>The correct fare is processed securely and every trip is recorded in your account.</p></div>
        </div>
    </div>
</section>

<section class="block" id="faq">
    <div class="wrap" style="max-width: 820px">
        <div class="sec-head rv">
            <h2>Questions, answered</h2>
        </div>
        <div class="rv">
            <div class="faq-item">
                <button class="faq-q">What is Hitee?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>Hitee is an automated fare collection and mobility infrastructure platform for Nepal's public transport. It connects passengers, validators, operators and data through one system, and runs a live public transit map anyone can use.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">Do I need an account to use the transit map?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>No. The live transit map is free for everyone without an account. A Hitee account is only needed for a travel card, top-ups and trip history.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">How does the Hitee card work?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>Passengers tap the card on a validator when boarding. The correct fare is processed securely and recorded, with no cash and no change needed. QR and EMV open-loop payments are in development.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">Which areas does the network cover?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>The transit network map covers Kathmandu, Bhaktapur and Lalitpur in the valley, plus Sunsari, Morang and Jhapa in eastern Nepal, including Itahari, Dharan, Biratnagar, Birtamode and Damak.</p></div>
            </div>
            <div class="faq-item">
                <button class="faq-q">How can a transport operator join the pilot?<i class="bx bx-plus"></i></button>
                <div class="faq-a"><p>Hitee is preparing a controlled pilot with selected transport operators across Kathmandu and Jhapa, planned at 20 buses. Operators interested in joining can reach the team through the partner page.</p></div>
            </div>
        </div>
    </div>
</section>

<section class="final">
    <h2 class="rv">AFC and mobility infrastructure, built for Nepal's public transportation.</h2>
    <p class="rv" style="transition-delay: 0.06s">Tested hardware, tested software and a controlled pilot with selected transport operators.</p>
    <div class="cta-row rv" style="transition-delay: 0.12s">
        <a href="https://hitee.ai/en/hitee-card" class="btn btn-light btn-lg">Partner with us</a>
        <a href="{{ route('register') }}" class="btn btn-outline-w btn-lg">Get your card</a>
    </div>
</section>

<footer>
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <picture>
                    <source srcset="{{ asset('assets/img/hitee/logo-mobility-white.webp') }}" media="(prefers-color-scheme: dark)">
                    <img src="{{ asset('assets/img/hitee/logo-mobility.webp') }}" alt="Hitee Mobility" class="foot-logo">
                </picture>
                <p class="foot-tag">Automated fare collection and mobility infrastructure for Nepal's public transportation.</p>
            </div>
            <div class="foot-col">
                <h4>Platform</h4>
                <a href="{{ route('explore') }}">Live map</a>
                <a href="#pilot">Pilot</a>
                <a href="{{ route('register') }}">Get your card</a>
            </div>
            <div class="foot-col">
                <h4>Products</h4>
                <a href="https://hitee.ai/en/hitee-card">Hitee Mobility</a>
                <a href="https://hitee.ai/en/hitee-fleets">Hitee Fleets</a>
                <a href="https://hitee.ai/en">Hitee Agrotech</a>
            </div>
            <div class="foot-col">
                <h4>Account</h4>
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}">Create account</a>
                <a href="{{ route('docs.landing') }}">API docs</a>
            </div>
        </div>
        <div class="foot-base">
            <span>© {{ date('Y') }} Hitee Solutions. All rights reserved.</span>
            <span>Map data © OpenStreetMap contributors. Community route data from GaadiGuide.</span>
        </div>
    </div>
</footer>

<script src="{{ asset('assets/vendor/gsap/gsap.min.js') }}"></script>
<script src="{{ asset('assets/vendor/gsap/ScrollTrigger.min.js') }}"></script>
<script>
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var nav = document.getElementById('nav');
    var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 12); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    var hasGsap = typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined' && !reduce;
    if (hasGsap) {
        gsap.registerPlugin(ScrollTrigger);

        /* Hero text sequence, slide-in like hitee.ai */
        gsap.fromTo('.hero-anim',
            { opacity: 0, x: -30 },
            { opacity: 1, x: 0, duration: 1, stagger: 0.1, ease: 'expo.out' });

        /* Dramatic elastic card entry, then slow idle wobble */
        var card3d = document.getElementById('heroCard3d');
        if (card3d) {
            gsap.fromTo(card3d,
                { opacity: 0, scale: 0.82, rotateY: 38, rotateX: -16, x: 90 },
                { opacity: 1, scale: 1, rotateY: 0, rotateX: 0, x: 0, duration: 1.5, ease: 'elastic.out(1, 0.55)', delay: 0.25,
                  onComplete: function () {
                      gsap.to(card3d, { rotateY: 4, rotateX: 2.5, duration: 6, repeat: -1, yoyo: true, ease: 'sine.inOut' });
                  }
                });

            /* Pointer-driven 3D tilt with glare tracking */
            var glare = card3d.querySelector('.hero-card-glare');
            card3d.addEventListener('mousemove', function (e) {
                var rect = card3d.getBoundingClientRect();
                var px = (e.clientX - rect.left) / rect.width;
                var py = (e.clientY - rect.top) / rect.height;
                gsap.to(card3d, { rotateX: (py - 0.5) * -13, rotateY: (px - 0.5) * 13, duration: 0.35, ease: 'power2.out', overwrite: 'auto' });
                if (glare) {
                    glare.style.setProperty('--gx', (px * 100) + '%');
                    glare.style.setProperty('--gy', (py * 100) + '%');
                }
            });
            card3d.addEventListener('mouseleave', function () {
                gsap.to(card3d, { rotateX: 0, rotateY: 0, duration: 0.9, ease: 'elastic.out(1, 0.4)', overwrite: 'auto' });
            });

            /* Periodic glimmer sweep across the card */
            var glimmer = card3d.querySelector('.hero-glimmer');
            if (glimmer) {
                setInterval(function () {
                    gsap.fromTo(glimmer, { left: '-45%' }, { left: '115%', duration: 1.2, ease: 'power1.inOut' });
                }, 6000);
            }
        }

        /* Magnetic nav links, same physics as hitee.ai */
        document.querySelectorAll('.nav-links a, .nav-brand').forEach(function (link) {
            link.addEventListener('mousemove', function (e) {
                var rect = link.getBoundingClientRect();
                gsap.to(link, { x: (e.clientX - rect.left - rect.width / 2) * 0.3, y: (e.clientY - rect.top - rect.height / 2) * 0.3, duration: 0.4, ease: 'power2.out' });
            });
            link.addEventListener('mouseleave', function () {
                gsap.to(link, { x: 0, y: 0, duration: 0.6, ease: 'elastic.out(1, 0.3)' });
            });
        });

        /* Scroll reveals driven by ScrollTrigger, corporate timing */
        gsap.utils.toArray('.rv').forEach(function (el) {
            gsap.fromTo(el,
                { opacity: 0, y: 30 },
                { opacity: 1, y: 0, duration: 0.6, ease: 'power1.out',
                  scrollTrigger: { trigger: el, start: 'top 92%', toggleActions: 'play none none none' } });
        });
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('on');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        document.querySelectorAll('.rv').forEach(function (el) { io.observe(el); });
        document.querySelectorAll('.hero-anim').forEach(function (el) { el.classList.add('on'); });
    }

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

    var refreshBuses = function () {
        fetch('{{ route('explore.buses') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                var el = document.getElementById('statBusCount');
                if (el) el.textContent = data.buses.length;
            })
            .catch(function () {});
    };
    setInterval(refreshBuses, 30000);
    setTimeout(refreshBuses, 4000);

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
