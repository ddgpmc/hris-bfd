<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name', 'Brandfox HRIS Tool') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />

    <style>
        :root {
            --mint: #4DACA5;
            --teal: #437B76;
            --aqua: #03C9B7;
            --ink: #212120;
            --slate: #393C41;
            --muted: #606060;
            --white: #FFFFFF;
            --line: rgba(255, 255, 255, .12);
            --glass: rgba(255, 255, 255, .07);
            --glass-strong: rgba(255, 255, 255, .11);
            --shadow: 0 30px 90px rgba(0, 0, 0, .38);
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--white);
            background:
                radial-gradient(circle at 78% 8%, rgba(3, 201, 183, .28), transparent 34rem),
                radial-gradient(circle at 6% 20%, rgba(77, 172, 165, .18), transparent 28rem),
                linear-gradient(135deg, #101110 0%, #1b1d1f 44%, #212120 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; }

        .page-glow {
            position: fixed;
            inset: 0;
            pointer-events: none;
            opacity: .88;
            background-image:
                linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 72px 72px;
            mask-image: radial-gradient(circle at center, black, transparent 72%);
        }

        .shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .site-frame {
            margin: 38px auto;
            border: 1px solid var(--line);
            background: rgba(0, 0, 0, .34);
            border-radius: 32px;
            overflow: hidden;
            box-shadow: var(--shadow), inset 0 1px 0 rgba(255,255,255,.1);
            backdrop-filter: blur(18px);
        }

        .nav {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            background: rgba(0, 0, 0, .35);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: linear-gradient(145deg, var(--aqua), var(--teal));
            color: #061918;
            box-shadow: 0 16px 40px rgba(3, 201, 183, .28);
            position: relative;
            overflow: hidden;
        }

        .brand-mark::after {
            content: "";
            position: absolute;
            inset: 5px;
            border: 1px solid rgba(255,255,255,.4);
            border-radius: 10px;
        }

        .brand span:last-child { font-size: 16px; }
        .brand small {
            display: block;
            margin-top: 1px;
            font-size: 11px;
            color: rgba(255,255,255,.56);
            letter-spacing: .09em;
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px;
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 999px;
            background: rgba(255,255,255,.05);
        }

        .nav-links a {
            font-size: 13px;
            color: rgba(255,255,255,.72);
            padding: 8px 12px;
            border-radius: 999px;
            transition: .2s ease;
        }

        .nav-links a:hover {
            color: var(--white);
            background: rgba(255,255,255,.08);
        }

        .nav-actions { display: flex; align-items: center; gap: 10px; }

        .link-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid rgba(255,255,255,.14);
            color: rgba(255,255,255,.84);
            background: rgba(255,255,255,.06);
            transition: transform .2s ease, background .2s ease, border .2s ease;
        }

        .link-button:hover { transform: translateY(-1px); border-color: rgba(255,255,255,.25); background: rgba(255,255,255,.1); }
        .link-button.primary { color: #06201e; border: 0; background: linear-gradient(135deg, var(--aqua), var(--mint)); box-shadow: 0 16px 45px rgba(3, 201, 183, .22); }
        .link-button.dark { color: var(--white); background: rgba(255,255,255,.08); }

        .hero {
            position: relative;
            min-height: 690px;
            padding: 74px 54px 42px;
            overflow: hidden;
        }

        .hero::before {
            content: "";
            position: absolute;
            top: -180px;
            right: -160px;
            width: 680px;
            height: 680px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(255,255,255,.8), rgba(77,172,165,.38) 31%, rgba(3,201,183,.08) 56%, transparent 70%);
            filter: blur(8px);
            opacity: .58;
        }

        .hero::after {
            content: "";
            position: absolute;
            inset: auto 0 0 0;
            height: 220px;
            background: linear-gradient(transparent, rgba(3, 201, 183, .08));
            pointer-events: none;
        }

        .hero-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: minmax(0, .95fr) minmax(420px, 1.05fr);
            gap: 42px;
            align-items: center;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 999px;
            color: rgba(255,255,255,.8);
            background: rgba(255,255,255,.07);
            font-size: 13px;
            font-weight: 700;
        }

        .eyebrow .dot {
            width: 9px;
            height: 9px;
            border-radius: 999px;
            background: var(--aqua);
            box-shadow: 0 0 0 6px rgba(3, 201, 183, .12);
        }

        h1 {
            margin: 22px 0 18px;
            max-width: 720px;
            font-size: clamp(44px, 7.2vw, 84px);
            line-height: .94;
            letter-spacing: -.07em;
        }

        .gradient-word {
            color: transparent;
            background: linear-gradient(90deg, #ffffff 0%, #c9fffb 42%, var(--aqua) 100%);
            -webkit-background-clip: text;
            background-clip: text;
        }

        .hero-copy {
            max-width: 610px;
            margin: 0 0 28px;
            color: rgba(255,255,255,.68);
            font-size: 18px;
            line-height: 1.65;
        }

        .hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 34px; }

        .metric-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            max-width: 640px;
        }

        .metric {
            padding: 16px;
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 20px;
            background: rgba(255,255,255,.055);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.06);
        }

        .metric strong {
            display: block;
            font-size: 20px;
            letter-spacing: -.03em;
        }

        .metric span {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            line-height: 1.35;
            color: rgba(255,255,255,.56);
        }

        .product-card {
            position: relative;
            min-height: 580px;
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,.14);
            background:
                linear-gradient(145deg, rgba(255,255,255,.14), rgba(255,255,255,.04)),
                rgba(18, 20, 21, .76);
            box-shadow: 0 35px 120px rgba(0,0,0,.48), inset 0 1px 0 rgba(255,255,255,.14);
            overflow: hidden;
            backdrop-filter: blur(24px);
        }

        .product-card::before {
            content: "";
            position: absolute;
            inset: -40% -30% auto auto;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(3,201,183,.34), transparent 65%);
            filter: blur(10px);
        }

        .product-top {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,.09);
        }

        .window-dots { display: flex; gap: 7px; }
        .window-dots i { width: 10px; height: 10px; display: block; border-radius: 999px; background: rgba(255,255,255,.28); }
        .window-dots i:first-child { background: var(--aqua); }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 999px;
            background: rgba(3, 201, 183, .12);
            color: #c7fffb;
            border: 1px solid rgba(3, 201, 183, .18);
            font-size: 12px;
            font-weight: 700;
        }

        .dashboard {
            position: relative;
            z-index: 1;
            padding: 20px;
            display: grid;
            gap: 16px;
        }

        .mini-header {
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 14px;
        }

        .panel {
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 22px;
            background: rgba(255,255,255,.07);
            padding: 16px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
        }

        .panel-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            color: rgba(255,255,255,.62);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .role-map {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .role-node {
            position: relative;
            padding: 13px;
            border-radius: 16px;
            background: rgba(0,0,0,.24);
            border: 1px solid rgba(255,255,255,.09);
        }

        .role-node strong { display: block; font-size: 14px; margin-bottom: 4px; }
        .role-node span { color: rgba(255,255,255,.56); font-size: 12px; }
        .role-node.active { border-color: rgba(3,201,183,.5); background: rgba(3,201,183,.12); }

        .calendar-card {
            min-height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: linear-gradient(160deg, rgba(3,201,183,.16), rgba(255,255,255,.06));
        }

        .clock {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .clock-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            color: #06201e;
            background: linear-gradient(135deg, var(--aqua), var(--mint));
            font-weight: 900;
        }

        .clock h3 { margin: 0; font-size: 25px; letter-spacing: -.04em; }
        .clock p { margin: 2px 0 0; color: rgba(255,255,255,.57); font-size: 12px; }

        .progress-track {
            height: 9px;
            border-radius: 999px;
            background: rgba(255,255,255,.1);
            overflow: hidden;
            margin-top: 18px;
        }

        .progress-track span {
            width: 68%;
            height: 100%;
            display: block;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--aqua), var(--mint));
        }

        .flow-stack { display: grid; gap: 10px; }
        .flow-item {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 12px;
            align-items: center;
            padding: 12px;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 16px;
            background: rgba(0,0,0,.18);
        }

        .flow-icon {
            width: 34px;
            height: 34px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: rgba(3,201,183,.14);
            color: #bafffa;
            font-size: 16px;
        }

        .flow-item strong { display: block; font-size: 13px; }
        .flow-item span { display: block; color: rgba(255,255,255,.52); font-size: 12px; margin-top: 2px; }
        .approval { color: #ccfffb; font-size: 12px; font-weight: 800; }

        .payroll-preview {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
        }

        .payroll-box {
            padding: 13px;
            border-radius: 16px;
            background: rgba(0,0,0,.22);
            border: 1px solid rgba(255,255,255,.08);
        }

        .payroll-box span { color: rgba(255,255,255,.53); font-size: 12px; }
        .payroll-box strong { display: block; margin-top: 7px; font-size: 18px; letter-spacing: -.03em; }

        .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 0 54px 44px;
            position: relative;
            z-index: 2;
        }

        .chip {
            padding: 10px 14px;
            border-radius: 999px;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
            color: rgba(255,255,255,.68);
            font-size: 13px;
            font-weight: 700;
        }

        section { padding: 84px 54px; border-top: 1px solid rgba(255,255,255,.08); }
        .section-head { max-width: 780px; margin-bottom: 34px; }
        .section-kicker { color: var(--aqua); font-size: 13px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        h2 { margin: 10px 0 0; font-size: clamp(32px, 4.5vw, 56px); line-height: 1; letter-spacing: -.06em; }
        .section-copy { max-width: 690px; color: rgba(255,255,255,.62); font-size: 16px; line-height: 1.7; margin-top: 16px; }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .feature-card {
            min-height: 245px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 22px;
            border-radius: 26px;
            border: 1px solid rgba(255,255,255,.1);
            background: linear-gradient(145deg, rgba(255,255,255,.09), rgba(255,255,255,.035));
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
        }

        .feature-icon {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 16px;
            background: rgba(3,201,183,.13);
            color: #c8fffb;
            font-size: 21px;
        }

        .feature-card h3 { margin: 24px 0 10px; font-size: 20px; letter-spacing: -.04em; }
        .feature-card p { margin: 0; color: rgba(255,255,255,.58); font-size: 14px; line-height: 1.58; }
        .feature-card ul { margin: 16px 0 0; padding: 0; list-style: none; display: grid; gap: 8px; }
        .feature-card li { color: rgba(255,255,255,.7); font-size: 13px; line-height: 1.35; }
        .feature-card li::before { content: "•"; color: var(--aqua); margin-right: 7px; }

        .journey {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            counter-reset: step;
        }

        .journey-card {
            position: relative;
            min-height: 320px;
            padding: 24px;
            border-radius: 28px;
            border: 1px solid rgba(255,255,255,.1);
            background: rgba(255,255,255,.055);
            overflow: hidden;
        }

        .journey-card::before {
            counter-increment: step;
            content: "0" counter(step);
            position: absolute;
            right: 18px;
            top: 14px;
            font-size: 56px;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -.08em;
            color: rgba(255,255,255,.06);
        }

        .role-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 999px;
            color: #d8fffc;
            background: rgba(3,201,183,.1);
            border: 1px solid rgba(3,201,183,.18);
            font-size: 12px;
            font-weight: 800;
        }

        .journey-card h3 { margin: 18px 0 14px; font-size: 22px; letter-spacing: -.04em; }
        .steps { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }
        .steps li {
            position: relative;
            padding-left: 22px;
            color: rgba(255,255,255,.64);
            font-size: 14px;
            line-height: 1.45;
        }
        .steps li::before {
            content: "";
            position: absolute;
            left: 0;
            top: .55em;
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--aqua);
            box-shadow: 0 0 0 5px rgba(3,201,183,.1);
        }

        .split {
            display: grid;
            grid-template-columns: .95fr 1.05fr;
            gap: 22px;
            align-items: stretch;
        }

        .large-card {
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 32px;
            background:
                radial-gradient(circle at 18% 12%, rgba(3,201,183,.18), transparent 34%),
                rgba(255,255,255,.055);
            padding: 30px;
            min-height: 430px;
            overflow: hidden;
        }

        .large-card h3 { margin: 0 0 12px; font-size: 31px; letter-spacing: -.05em; line-height: 1.05; }
        .large-card p { color: rgba(255,255,255,.62); line-height: 1.7; margin: 0 0 24px; }

        .rule-list { display: grid; gap: 12px; }
        .rule {
            display: flex;
            gap: 13px;
            align-items: flex-start;
            padding: 15px;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,.09);
            background: rgba(0,0,0,.18);
        }
        .rule b { color: var(--white); font-size: 14px; }
        .rule span { display: block; color: rgba(255,255,255,.54); font-size: 13px; line-height: 1.45; margin-top: 3px; }
        .check { width: 25px; height: 25px; flex: 0 0 25px; border-radius: 9px; display: grid; place-items: center; color: #061918; background: var(--aqua); font-size: 13px; font-weight: 900; }

        .report-table {
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 26px;
            overflow: hidden;
            background: rgba(0,0,0,.22);
        }
        .report-row { display: grid; grid-template-columns: 1.2fr .75fr .75fr .8fr; gap: 12px; padding: 15px 18px; border-bottom: 1px solid rgba(255,255,255,.08); align-items: center; }
        .report-row:last-child { border-bottom: 0; }
        .report-row.head { color: rgba(255,255,255,.48); font-size: 12px; text-transform: uppercase; letter-spacing: .09em; font-weight: 800; }
        .person { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 32px; height: 32px; border-radius: 12px; background: linear-gradient(135deg, var(--aqua), var(--teal)); display: grid; place-items: center; color: #05211f; font-weight: 900; font-size: 12px; }
        .report-row strong { font-size: 14px; }
        .report-row span { color: rgba(255,255,255,.62); font-size: 13px; }
        .badge { width: max-content; padding: 6px 9px; border-radius: 999px; color: #c9fffb; background: rgba(3,201,183,.1); border: 1px solid rgba(3,201,183,.18); font-size: 12px; font-weight: 800; }

        .cta {
            padding: 64px 54px;
            background:
                radial-gradient(circle at 50% 0%, rgba(3,201,183,.22), transparent 40%),
                rgba(255,255,255,.035);
        }
        .cta-card {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 24px;
            align-items: center;
            padding: 34px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 30px;
            background: rgba(0,0,0,.22);
        }
        .cta h2 { margin: 0; font-size: clamp(30px, 4vw, 48px); }
        .cta p { margin: 12px 0 0; color: rgba(255,255,255,.62); line-height: 1.6; max-width: 650px; }

        .footer {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            padding: 26px 54px;
            color: rgba(255,255,255,.45);
            font-size: 13px;
            border-top: 1px solid rgba(255,255,255,.08);
        }

        @media (max-width: 1060px) {
            .nav-links { display: none; }
            .hero-grid, .split { grid-template-columns: 1fr; }
            .product-card { min-height: auto; }
            .feature-grid, .journey { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .metric-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 680px) {
            .shell { width: min(100% - 18px, 1180px); }
            .site-frame { margin: 9px auto; border-radius: 24px; }
            .nav { height: auto; padding: 18px; align-items: flex-start; gap: 16px; flex-direction: column; }
            .nav-actions { width: 100%; display: grid; grid-template-columns: 1fr 1fr; }
            .link-button { padding-inline: 12px; }
            .hero, section, .cta { padding-left: 20px; padding-right: 20px; }
            .hero { padding-top: 42px; min-height: auto; }
            h1 { font-size: clamp(42px, 14vw, 64px); }
            .hero-copy { font-size: 16px; }
            .metric-row, .feature-grid, .journey, .mini-header, .payroll-preview, .cta-card { grid-template-columns: 1fr; }
            .chips { padding: 0 20px 28px; }
            .report-row { grid-template-columns: 1fr; gap: 8px; }
            .report-row.head { display: none; }
            .footer { padding: 22px 20px; flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="page-glow" aria-hidden="true"></div>

    <div class="shell">
        <div class="site-frame">
            <header class="nav">
                <a href="#top" class="brand" aria-label="Brandfox HRIS home">
                    <span class="brand-mark">BF</span>
                    <span>
                        Brandfox HRIS
                        <small>People operations</small>
                    </span>
                </a>

                <nav class="nav-links" aria-label="Primary navigation">
                    <a href="#flows">Flows</a>
                    <a href="#attendance">Attendance</a>
                    <a href="#approvals">Leave & COA</a>
                    <a href="#reports">Reports</a>
                    <a href="#payroll">Payroll</a>
                </nav>

                @if (Route::has('login'))
                    <div class="nav-actions">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="link-button dark">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="link-button dark">Log in</a>
                            <!-- @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="link-button primary">Create account</a>
                            @endif -->
                        @endauth
                    </div>
                @endif
            </header>

            <main id="top">
                <section class="hero" aria-labelledby="hero-title">
                    <div class="hero-grid">
                        <div>
                            <div class="eyebrow"><span class="dot"></span> Brandfox HRIS Tool</div>
                            <h1 id="hero-title">Run HR setup, attendance, approvals, and <span class="gradient-word">payroll</span> in one flow.</h1>
                            <p class="hero-copy">
                                A modern HRIS landing experience built around your essential demo: role-based company setup, team management, daily attendance, leave and COA approvals, reports, deductions, and payroll generation.
                            </p>

                            <div class="hero-actions">
                                @if (Route::has('login'))
                                    <a href="{{ route('login') }}" class="link-button primary">Open HRIS demo</a>
                                @else
                                    <a href="#flows" class="link-button primary">View workflows</a>
                                @endif
                                <a href="#flows" class="link-button">Explore role flows</a>
                            </div>

                            <div class="metric-row" aria-label="Core HRIS highlights">
                                <div class="metric"><strong>4 roles</strong><span>Super Admin, Admin, Manager, Finance</span></div>
                                <div class="metric"><strong>2 checks</strong><span>Clock in and clock out records</span></div>
                                <div class="metric"><strong>2 approvals</strong><span>Leave and COA routing</span></div>
                                <div class="metric"><strong>1 payroll</strong><span>Attendance-based generation</span></div>
                            </div>
                        </div>

                        <aside class="product-card" aria-label="Brandfox HRIS dashboard preview">
                            <div class="product-top">
                                <div class="window-dots" aria-hidden="true"><i></i><i></i><i></i></div>
                                <span class="status-pill">Live role visibility</span>
                            </div>

                            <div class="dashboard">
                                <div class="mini-header">
                                    <div class="panel">
                                        <div class="panel-label"><span>Company setup</span><span>Connected</span></div>
                                        <div class="role-map">
                                            <div class="role-node active"><strong>Super Admin</strong><span>Adds company + admin</span></div>
                                            <div class="role-node"><strong>Admin</strong><span>Assigned to team</span></div>
                                            <div class="role-node"><strong>Manager</strong><span>Department owner</span></div>
                                            <div class="role-node"><strong>Finance</strong><span>Payroll access</span></div>
                                        </div>
                                    </div>
                                    <div class="panel calendar-card">
                                        <div class="panel-label"><span>Attendance</span><span>Today</span></div>
                                        <div class="clock">
                                            <div class="clock-icon">09</div>
                                            <div>
                                                <h3>08:58 AM</h3>
                                                <p>Manager clocked in</p>
                                            </div>
                                        </div>
                                        <div class="progress-track" aria-hidden="true"><span></span></div>
                                    </div>
                                </div>

                                <div class="panel">
                                    <div class="panel-label"><span>Approval center</span><span>Role routed</span></div>
                                    <div class="flow-stack">
                                        <div class="flow-item">
                                            <div class="flow-icon">↗</div>
                                            <div><strong>Manager leave request</strong><span>Reviewed by Admin</span></div>
                                            <div class="approval">Approve</div>
                                        </div>
                                        <div class="flow-item">
                                            <div class="flow-icon">✓</div>
                                            <div><strong>User COA request</strong><span>Reviewed by Manager</span></div>
                                            <div class="approval">Validate</div>
                                        </div>
                                        <div class="flow-item">
                                            <div class="flow-icon">◷</div>
                                            <div><strong>User attendance summary</strong><span>Own records only</span></div>
                                            <div class="approval">Filter</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="panel">
                                    <div class="panel-label"><span>Payroll result</span><span>May 1-15</span></div>
                                    <div class="payroll-preview">
                                        <div class="payroll-box"><span>Attendance</span><strong>10 days</strong></div>
                                        <div class="payroll-box"><span>Deductions</span><strong>Late</strong></div>
                                        <div class="payroll-box"><span>Status</span><strong>Ready</strong></div>
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>
                </section>

                <div class="chips" aria-label="Included modules">
                    <span class="chip">Company & team setup</span>
                    <span class="chip">Department assignment</span>
                    <span class="chip">Clock in/out</span>
                    <span class="chip">Attendance summary</span>
                    <span class="chip">Leave approval</span>
                    <span class="chip">COA validation</span>
                    <span class="chip">Attendance report</span>
                    <span class="chip">Payroll generation</span>
                </div>

                <section id="flows" aria-labelledby="flows-title">
                    <div class="section-head">
                        <span class="section-kicker">Role-based setup</span>
                        <h2 id="flows-title">Only the HRIS flows your demo needs.</h2>
                        <p class="section-copy">The page presents the product around the exact operational paths: who logs in, what they can set up, who they can assign, and what they are allowed to view or approve.</p>
                    </div>

                    <div class="journey">
                        <article class="journey-card">
                            <span class="role-tag">Super Admin</span>
                            <h3>Company / team setup</h3>
                            <ol class="steps">
                                <li>Logs in to the system.</li>
                                <li>Adds a new Admin user.</li>
                                <li>Adds a new team or company.</li>
                                <li>Assigns the Admin to the team.</li>
                                <li>Shows Admin connected to that team.</li>
                            </ol>
                        </article>

                        <article class="journey-card">
                            <span class="role-tag">Admin</span>
                            <h3>Organization setup</h3>
                            <ol class="steps">
                                <li>Logs in to the assigned company.</li>
                                <li>Adds Manager and Finance users.</li>
                                <li>Adds a department.</li>
                                <li>Assigns Manager to the department.</li>
                                <li>Assigns Finance role to finance user.</li>
                            </ol>
                        </article>

                        <article class="journey-card">
                            <span class="role-tag">Manager</span>
                            <h3>Team member setup</h3>
                            <ol class="steps">
                                <li>Logs in as department Manager.</li>
                                <li>Adds regular users and team members.</li>
                                <li>Shows each new user under the Manager department or team.</li>
                            </ol>
                        </article>

                        <article class="journey-card">
                            <span class="role-tag">Finance</span>
                            <h3>Payroll preparation</h3>
                            <ol class="steps">
                                <li>Opens deduction management.</li>
                                <li>Adds late, absence, or other deductions.</li>
                                <li>Selects payroll schedule.</li>
                                <li>Generates payroll with attendance inputs.</li>
                            </ol>
                        </article>
                    </div>
                </section>

                <section id="attendance" aria-labelledby="attendance-title">
                    <div class="section-head">
                        <span class="section-kicker">Attendance tracking</span>
                        <h2 id="attendance-title">Daily clock-in, clock-out, and personal summaries.</h2>
                    </div>

                    <div class="feature-grid">
                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">◷</div>
                                <h3>Manager attendance</h3>
                                <p>Manager logs in, clocks in, clocks out, then sees the attendance record.</p>
                            </div>
                            <ul><li>Own clock record</li><li>Daily status display</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">◴</div>
                                <h3>User attendance</h3>
                                <p>User logs in, clocks in, clocks out, then sees the attendance record.</p>
                            </div>
                            <ul><li>Self-service tracking</li><li>Clean attendance log</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">⌕</div>
                                <h3>Manager summary</h3>
                                <p>Manager filters by date range and sees only their own attendance summary.</p>
                            </div>
                            <ul><li>Date range filter</li><li>Personal visibility</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">▦</div>
                                <h3>User summary</h3>
                                <p>User filters by date range and sees only their own attendance summary.</p>
                            </div>
                            <ul><li>Private records</li><li>Filtered timeline</li></ul>
                        </article>
                    </div>
                </section>

                <section id="approvals" aria-labelledby="approval-title">
                    <div class="section-head">
                        <span class="section-kicker">Leave & COA approvals</span>
                        <h2 id="approval-title">Requests go to the correct approver.</h2>
                        <p class="section-copy">Leave applications and Certificates of Attendance follow a clear role path: Manager requests go to Admin, while User requests go to Manager.</p>
                    </div>

                    <div class="feature-grid">
                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">↗</div>
                                <h3>Manager leave</h3>
                                <p>Manager files leave. Admin reviews and approves or rejects.</p>
                            </div>
                            <ul><li>Admin approval route</li><li>Status update</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">⇄</div>
                                <h3>User leave</h3>
                                <p>User files leave. Manager reviews and approves or rejects.</p>
                            </div>
                            <ul><li>Manager approval route</li><li>Employee status view</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">✓</div>
                                <h3>Manager COA</h3>
                                <p>Manager files a COA request. Admin validates the correction.</p>
                            </div>
                            <ul><li>Attendance correction</li><li>Admin validation</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">＋</div>
                                <h3>User COA</h3>
                                <p>User files a COA request. Manager validates the correction.</p>
                            </div>
                            <ul><li>Team-level validation</li><li>Corrected attendance trail</li></ul>
                        </article>
                    </div>
                </section>

                <section id="reports" aria-labelledby="reports-title">
                    <div class="split">
                        <div class="large-card">
                            <span class="section-kicker">Visibility rules</span>
                            <h3 id="reports-title">Reports match the user role.</h3>
                            <p>Attendance report views are separated so each role sees the right scope without extra modules or confusing permissions.</p>
                            <div class="rule-list">
                                <div class="rule"><div class="check">✓</div><div><b>Admin report</b><span>Admin opens Attendance Report, filters by date range, and sees attendance across the team or company.</span></div></div>
                                <div class="rule"><div class="check">✓</div><div><b>Manager report</b><span>Manager opens Attendance Report, filters by date range, and sees only their department or team members.</span></div></div>
                                <div class="rule"><div class="check">✓</div><div><b>Employee summaries</b><span>Manager and User attendance summaries show only the logged-in person’s own attendance.</span></div></div>
                            </div>
                        </div>

                        <div class="large-card">
                            <span class="section-kicker">Sample report</span>
                            <h3>Team attendance snapshot.</h3>
                            <div class="report-table" aria-label="Sample attendance report table">
                                <div class="report-row head"><span>Employee</span><span>Clock in</span><span>Clock out</span><span>Status</span></div>
                                <div class="report-row"><div class="person"><div class="avatar">MG</div><strong>Manager</strong></div><span>08:58 AM</span><span>05:11 PM</span><span class="badge">Present</span></div>
                                <div class="report-row"><div class="person"><div class="avatar">UR</div><strong>User</strong></div><span>09:14 AM</span><span>05:02 PM</span><span class="badge">Late</span></div>
                                <div class="report-row"><div class="person"><div class="avatar">FN</div><strong>Finance</strong></div><span>09:00 AM</span><span>05:00 PM</span><span class="badge">Ready</span></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="payroll" aria-labelledby="payroll-title">
                    <div class="section-head">
                        <span class="section-kicker">Payroll generation</span>
                        <h2 id="payroll-title">Attendance flows into payroll preparation.</h2>
                        <p class="section-copy">Finance can prepare deductions, set a payroll schedule, generate payroll, and review attendance, leave, holiday, and deduction details where available.</p>
                    </div>

                    <div class="feature-grid">
                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">−</div>
                                <h3>Deduction management</h3>
                                <p>Add or update late, absence, or other payroll deductions.</p>
                            </div>
                            <ul><li>Configurable deduction items</li><li>Used during payroll run</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">▣</div>
                                <h3>Payroll schedule</h3>
                                <p>Create or select a schedule such as May 1-15 Payroll.</p>
                            </div>
                            <ul><li>Payroll period selection</li><li>Clear date coverage</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">⚙</div>
                                <h3>Generate payroll</h3>
                                <p>Generate payroll and show calculated details for the selected period.</p>
                            </div>
                            <ul><li>Attendance included</li><li>Deductions included</li></ul>
                        </article>

                        <article class="feature-card">
                            <div>
                                <div class="feature-icon">★</div>
                                <h3>Payroll result</h3>
                                <p>Highlight attendance, leave, holidays, and deductions when visible in the result.</p>
                            </div>
                            <ul><li>Readable payroll output</li><li>Review before finalization</li></ul>
                        </article>
                    </div>
                </section>

                <section class="cta" aria-label="Call to action">
                    <div class="cta-card">
                        <div>
                            <h2>Ready to present Brandfox HRIS?</h2>
                            <p>Use this landing page as the clean front door for your role-based HRIS demo: setup, attendance, leave, COA, reports, and payroll.</p>
                        </div>
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="link-button primary">Launch demo</a>
                        @else
                            <a href="#top" class="link-button primary">Back to top</a>
                        @endif
                    </div>
                </section>
            </main>

            <footer class="footer">
                <span>© {{ date('Y') }} Brandfox HRIS Tool. All rights reserved.</span>
                <span>Brand colors: #4DACA5 / #437B76 / #03C9B7</span>
            </footer>
        </div>
    </div>
</body>
</html>
