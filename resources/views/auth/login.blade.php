<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('Log in') }} | {{ config('app.name', 'Brandfox HRIS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --bf-aqua: #4DACA5;
            --bf-teal: #437B76;
            --bf-bright: #03C9B7;
            --bf-charcoal: #393C41;
            --bf-muted: #606060;
            --bf-ink: #212120;
            --bf-white: #FFFFFF;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--bf-white);
            background:
                radial-gradient(circle at 12% 18%, rgba(77, 172, 165, 0.30), transparent 32rem),
                radial-gradient(circle at 82% 10%, rgba(3, 201, 183, 0.28), transparent 34rem),
                radial-gradient(circle at 74% 88%, rgba(67, 123, 118, 0.30), transparent 30rem),
                linear-gradient(135deg, #101211 0%, #212120 45%, #101211 100%);
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,0.045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.035) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(circle at center, black, transparent 72%);
            opacity: 0.24;
        }

        .auth-page {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            padding: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-shell {
            width: min(1180px, 100%);
            min-height: 720px;
            display: grid;
            grid-template-columns: minmax(0, 1.12fr) minmax(390px, 0.88fr);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.13);
            border-radius: 34px;
            background: rgba(8, 10, 10, 0.66);
            box-shadow: 0 34px 90px rgba(0, 0, 0, 0.46), inset 0 1px 0 rgba(255,255,255,0.10);
            backdrop-filter: blur(28px);
        }

        .brand-panel {
            position: relative;
            padding: 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            isolation: isolate;
            background:
                radial-gradient(circle at 72% 22%, rgba(230, 255, 250, 0.25), transparent 19rem),
                radial-gradient(circle at 12% 86%, rgba(3, 201, 183, 0.28), transparent 20rem),
                linear-gradient(145deg, rgba(33, 33, 32, 0.52), rgba(9, 11, 11, 0.92));
        }

        .brand-panel::before,
        .brand-panel::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            pointer-events: none;
            z-index: -1;
        }

        .brand-panel::before {
            width: 520px;
            height: 520px;
            right: -180px;
            top: -170px;
            background: radial-gradient(circle, rgba(3, 201, 183, 0.20), transparent 66%);
            filter: blur(2px);
        }

        .brand-panel::after {
            width: 420px;
            height: 420px;
            left: -150px;
            bottom: -160px;
            background: radial-gradient(circle, rgba(77, 172, 165, 0.23), transparent 64%);
        }

        .top-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--bf-white);
            text-decoration: none;
        }

        .logo-orb {
            width: 44px;
            height: 44px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            color: var(--bf-ink);
            font-weight: 800;
            letter-spacing: -0.08em;
            background:
                radial-gradient(circle at 28% 25%, #FFFFFF 0 18%, transparent 20%),
                linear-gradient(135deg, var(--bf-bright), var(--bf-aqua) 48%, var(--bf-white));
            box-shadow: 0 16px 35px rgba(3, 201, 183, 0.24);
        }

        .brand-name {
            display: flex;
            flex-direction: column;
            line-height: 1.05;
        }

        .brand-name strong {
            font-size: 15px;
            letter-spacing: -0.02em;
        }

        .brand-name span {
            margin-top: 4px;
            color: rgba(255,255,255,0.58);
            font-size: 12px;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .nav-link,
        .nav-pill {
            color: rgba(255,255,255,0.74);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .nav-link:hover {
            color: #FFFFFF;
        }

        .nav-pill {
            padding: 10px 14px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.13);
            background: rgba(255,255,255,0.07);
        }

        .nav-pill:hover {
            color: #FFFFFF;
            border-color: rgba(3, 201, 183, 0.55);
            background: rgba(3, 201, 183, 0.12);
        }

        .hero-copy {
            max-width: 650px;
            padding: 64px 0 54px;
        }

        .eyebrow {
            width: fit-content;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 9px 12px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 999px;
            background: rgba(255,255,255,0.07);
            color: rgba(255,255,255,0.76);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--bf-bright);
            box-shadow: 0 0 0 7px rgba(3, 201, 183, 0.10), 0 0 24px rgba(3, 201, 183, 0.68);
        }

        .hero-copy h1 {
            margin: 22px 0 16px;
            max-width: 720px;
            font-size: clamp(42px, 6vw, 82px);
            line-height: 0.94;
            letter-spacing: -0.075em;
            font-weight: 800;
        }

        .hero-copy h1 span {
            display: inline-block;
            color: transparent;
            background: linear-gradient(100deg, #FFFFFF, #BFFCF5 46%, var(--bf-bright));
            -webkit-background-clip: text;
            background-clip: text;
        }

        .hero-copy p {
            margin: 0;
            max-width: 560px;
            color: rgba(255,255,255,0.68);
            font-size: 16px;
            line-height: 1.7;
        }

        .workflow-stack {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .workflow-card {
            position: relative;
            min-height: 148px;
            padding: 16px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 24px;
            background: rgba(255,255,255,0.065);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.08);
        }

        .workflow-card::after {
            content: "";
            position: absolute;
            inset: auto -40px -70px auto;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(3, 201, 183, 0.25), transparent 66%);
        }

        .workflow-card .label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: rgba(255,255,255,0.54);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .workflow-card .icon {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            color: var(--bf-ink);
            background: linear-gradient(135deg, var(--bf-bright), var(--bf-white));
            font-size: 14px;
            font-weight: 800;
        }

        .workflow-card strong {
            display: block;
            margin-top: 18px;
            color: #FFFFFF;
            font-size: 19px;
            line-height: 1.15;
            letter-spacing: -0.04em;
        }

        .workflow-card span:not(.label):not(.icon) {
            display: block;
            margin-top: 8px;
            color: rgba(255,255,255,0.55);
            font-size: 13px;
            line-height: 1.5;
        }

        .side-metrics {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 14px;
            margin-top: 14px;
        }

        .mini-dashboard,
        .role-map {
            padding: 18px;
            border-radius: 26px;
            border: 1px solid rgba(255,255,255,0.12);
            background: rgba(7, 9, 9, 0.48);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.08);
        }

        .mini-dashboard h3,
        .role-map h3 {
            margin: 0 0 14px;
            color: rgba(255,255,255,0.78);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .attendance-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 0;
            border-top: 1px solid rgba(255,255,255,0.08);
            color: rgba(255,255,255,0.78);
            font-size: 13px;
        }

        .attendance-row:first-of-type {
            border-top: 0;
            padding-top: 0;
        }

        .attendance-row strong {
            color: #FFFFFF;
            font-size: 14px;
        }

        .attendance-row small {
            display: block;
            margin-top: 3px;
            color: rgba(255,255,255,0.46);
        }

        .status-pill {
            flex: 0 0 auto;
            border-radius: 999px;
            padding: 7px 10px;
            color: var(--bf-bright);
            background: rgba(3, 201, 183, 0.12);
            border: 1px solid rgba(3, 201, 183, 0.18);
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .role-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 11px;
            color: rgba(255,255,255,0.72);
            font-size: 13px;
        }

        .role-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--bf-bright);
            box-shadow: 0 0 0 7px rgba(3, 201, 183, 0.08);
        }

        .login-panel {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 42px;
            background:
                radial-gradient(circle at 10% 15%, rgba(255,255,255,0.10), transparent 22rem),
                linear-gradient(180deg, rgba(255,255,255,0.095), rgba(255,255,255,0.035));
            border-left: 1px solid rgba(255,255,255,0.10);
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            padding: 34px;
            border: 1px solid rgba(255,255,255,0.14);
            border-radius: 32px;
            background: rgba(255,255,255,0.085);
            box-shadow: 0 24px 80px rgba(0,0,0,0.34), inset 0 1px 0 rgba(255,255,255,0.12);
            backdrop-filter: blur(24px);
        }

        .mobile-brand {
            display: none;
            margin-bottom: 24px;
        }

        .login-heading {
            margin-bottom: 26px;
        }

        .login-heading .small {
            color: var(--bf-bright);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .login-heading h2 {
            margin: 10px 0 8px;
            color: #FFFFFF;
            font-size: 32px;
            line-height: 1.05;
            letter-spacing: -0.05em;
            font-weight: 800;
        }

        .login-heading p {
            margin: 0;
            color: rgba(255,255,255,0.60);
            font-size: 14px;
            line-height: 1.6;
        }

        .session-status {
            margin-bottom: 18px;
            padding: 13px 14px;
            border-radius: 16px;
            border: 1px solid rgba(3, 201, 183, 0.26);
            color: #DFFFFB;
            background: rgba(3, 201, 183, 0.12);
            font-size: 13px;
            line-height: 1.45;
        }

        .field-group {
            margin-top: 16px;
        }

        .field-topline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }

        .field-label {
            color: rgba(255,255,255,0.76);
            font-size: 13px;
            font-weight: 700;
        }

        .forgot-link {
            color: rgba(255,255,255,0.56);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: color 0.18s ease;
        }

        .forgot-link:hover {
            color: var(--bf-bright);
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: rgba(255,255,255,0.40);
            pointer-events: none;
        }

        .form-input {
            width: 100%;
            min-height: 54px;
            padding: 0 16px 0 48px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 18px;
            outline: none;
            color: #FFFFFF;
            background: rgba(255,255,255,0.075);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.06);
            transition: border-color 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
        }

        .form-input::placeholder {
            color: rgba(255,255,255,0.34);
        }

        .form-input:focus {
            border-color: rgba(3, 201, 183, 0.78);
            background: rgba(255,255,255,0.105);
            box-shadow: 0 0 0 4px rgba(3, 201, 183, 0.14), inset 0 1px 0 rgba(255,255,255,0.08);
        }

        .field-error {
            margin: 8px 0 0;
            color: #FFC2C2;
            font-size: 12px;
            line-height: 1.45;
        }

        .form-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: 18px;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.62);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
        }

        .remember input {
            width: 18px;
            height: 18px;
            accent-color: var(--bf-bright);
        }

        .submit-button {
            width: 100%;
            margin-top: 24px;
            min-height: 56px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 0;
            border-radius: 18px;
            color: #10211F;
            background: linear-gradient(135deg, #FFFFFF 0%, #8FFFF2 46%, var(--bf-bright) 100%);
            box-shadow: 0 16px 36px rgba(3, 201, 183, 0.24);
            font-size: 14px;
            font-weight: 900;
            letter-spacing: 0.01em;
            cursor: pointer;
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .submit-button:hover {
            transform: translateY(-1px);
            filter: saturate(1.05);
            box-shadow: 0 20px 44px rgba(3, 201, 183, 0.31);
        }

        .submit-button:focus-visible {
            outline: 3px solid rgba(255,255,255,0.72);
            outline-offset: 3px;
        }

        .register-note {
            margin-top: 22px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.10);
            color: rgba(255,255,255,0.56);
            font-size: 13px;
            line-height: 1.6;
            text-align: center;
        }

        .register-note a {
            color: #FFFFFF;
            font-weight: 800;
            text-decoration: none;
        }

        .register-note a:hover {
            color: var(--bf-bright);
        }

        .trust-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-top: 22px;
        }

        .trust-chip {
            padding: 12px 10px;
            border: 1px solid rgba(255,255,255,0.10);
            border-radius: 16px;
            background: rgba(255,255,255,0.055);
            text-align: center;
        }

        .trust-chip strong {
            display: block;
            color: #FFFFFF;
            font-size: 14px;
        }

        .trust-chip span {
            display: block;
            margin-top: 2px;
            color: rgba(255,255,255,0.43);
            font-size: 11px;
        }

        @media (max-width: 1040px) {
            .auth-shell {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                min-height: auto;
            }

            .login-panel {
                border-left: 0;
                border-top: 1px solid rgba(255,255,255,0.10);
            }
        }

        @media (max-width: 760px) {
            .auth-page {
                padding: 14px;
                align-items: stretch;
            }

            .auth-shell {
                min-height: auto;
                border-radius: 28px;
            }

            .brand-panel {
                display: none;
            }

            .login-panel {
                min-height: 100vh;
                padding: 18px;
            }

            .login-card {
                max-width: none;
                padding: 24px;
                border-radius: 26px;
            }

            .mobile-brand {
                display: flex;
            }

            .login-heading h2 {
                font-size: 29px;
            }

            .trust-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .form-row,
            .field-topline {
                align-items: flex-start;
                flex-direction: column;
            }

            .field-topline {
                gap: 4px;
            }
        }
    </style>
</head>
<body>
    <main class="auth-page">
        <div class="auth-shell">
            <section class="brand-panel" aria-label="Brandfox HRIS overview">
                <div class="top-nav">
                    <a class="brand-mark" href="{{ url('/') }}" aria-label="Brandfox home">
                        <span class="logo-orb">B</span>
                        <span class="brand-name">
                            <strong>Brandfox HRIS</strong>
                            <span>People operations portal</span>
                        </span>
                    </a>

                    <div class="nav-actions">
                        <a class="nav-link" href="{{ url('/') }}">Home</a>
                        @auth
                            <a class="nav-pill" href="{{ url('/dashboard') }}">Dashboard</a>
                        @else
                            <!-- @if (Route::has('register'))
                                <a class="nav-pill" href="{{ route('register') }}">Create account</a>
                            @endif -->
                        @endauth
                    </div>
                </div>

                <div class="hero-copy">
                    <div class="eyebrow">Secure HRIS access</div>
                    <h1>Manage people, time, and payroll in <span>one flow.</span></h1>
                    <p>
                        Sign in to continue with role-based workflows for company setup, departments, attendance, leave approvals, COA requests, reports, deductions, and payroll generation.
                    </p>
                </div>

                <div>
                    <div class="workflow-stack">
                        <article class="workflow-card">
                            <div class="label">Setup <span class="icon">01</span></div>
                            <strong>Company to team mapping</strong>
                            <span>Super Admin connects admins to companies and teams.</span>
                        </article>
                        <article class="workflow-card">
                            <div class="label">Attendance <span class="icon">02</span></div>
                            <strong>Clock in and clock out</strong>
                            <span>Managers and users can track daily attendance records.</span>
                        </article>
                        <article class="workflow-card">
                            <div class="label">Payroll <span class="icon">03</span></div>
                            <strong>Deductions to payroll</strong>
                            <span>Finance prepares schedules and generates payroll results.</span>
                        </article>
                    </div>

                    <div class="side-metrics">
                        <div class="mini-dashboard">
                            <h3>Today snapshot</h3>
                            <div class="attendance-row">
                                <div><strong>Manager Attendance</strong><small>Clocked in at 08:03 AM</small></div>
                                <span class="status-pill">Active</span>
                            </div>
                            <div class="attendance-row">
                                <div><strong>User Leave Request</strong><small>Pending manager review</small></div>
                                <span class="status-pill">Review</span>
                            </div>
                            <div class="attendance-row">
                                <div><strong>Payroll Schedule</strong><small>May 1-15 ready for generation</small></div>
                                <span class="status-pill">Ready</span>
                            </div>
                        </div>

                        <div class="role-map">
                            <h3>Role visibility</h3>
                            <div class="role-item"><span class="role-dot"></span> Admin sees team/company reports</div>
                            <div class="role-item"><span class="role-dot"></span> Manager sees department members</div>
                            <div class="role-item"><span class="role-dot"></span> User sees own attendance</div>
                            <div class="role-item"><span class="role-dot"></span> Finance prepares payroll</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="login-panel" aria-label="Login form">
                <div class="login-card">
                    <a class="brand-mark mobile-brand" href="{{ url('/') }}" aria-label="Brandfox home">
                        <span class="logo-orb">B</span>
                        <span class="brand-name">
                            <strong>Brandfox HRIS</strong>
                            <span>People operations portal</span>
                        </span>
                    </a>

                    <div class="login-heading">
                        <div class="small">Welcome back</div>
                        <h2>Log in to your workspace.</h2>
                        <p>Access your HRIS dashboard based on your assigned role.</p>
                    </div>

                    @if (session('status'))
                        <div class="session-status">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" novalidate>
                        @csrf

                        <div class="field-group">
                            <div class="field-topline">
                                <label class="field-label" for="email">{{ __('Email address') }}</label>
                            </div>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9A2.5 2.5 0 0 1 17.5 19h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.7" />
                                    <path d="m5.5 7 5.15 4.05a2.2 2.2 0 0 0 2.7 0L18.5 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <input
                                    id="email"
                                    class="form-input"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="you@company.com"
                                    required
                                    autofocus
                                    autocomplete="username"
                                >
                            </div>
                            @error('email')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field-group">
                            <div class="field-topline">
                                <label class="field-label" for="password">{{ __('Password') }}</label>
                                @if (Route::has('password.request'))
                                    <a class="forgot-link" href="{{ route('password.request') }}">
                                        {{ __('Forgot password?') }}
                                    </a>
                                @endif
                            </div>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M7 10V8a5 5 0 0 1 10 0v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                    <path d="M6.5 10h11A2.5 2.5 0 0 1 20 12.5v5A2.5 2.5 0 0 1 17.5 20h-11A2.5 2.5 0 0 1 4 17.5v-5A2.5 2.5 0 0 1 6.5 10Z" stroke="currentColor" stroke-width="1.7" />
                                    <path d="M12 14v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                </svg>
                                <input
                                    id="password"
                                    class="form-input"
                                    type="password"
                                    name="password"
                                    placeholder="Enter your password"
                                    required
                                    autocomplete="current-password"
                                >
                            </div>
                            @error('password')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-row">
                            <label for="remember_me" class="remember">
                                <input id="remember_me" type="checkbox" name="remember">
                                <span>{{ __('Remember me') }}</span>
                            </label>
                        </div>

                        <button type="submit" class="submit-button">
                            <span>{{ __('Log in') }}</span>
                            <span aria-hidden="true">-&gt;</span>
                        </button>
                    </form>

                    <!-- @if (Route::has('register'))
                        <p class="register-note">
                            New to Brandfox HRIS?
                            <a href="{{ route('register') }}">Create an account</a>
                        </p>
                    @endif -->

                    <div class="trust-row" aria-label="Brandfox HRIS features">
                        <div class="trust-chip"><strong>Role</strong><span>Based access</span></div>
                        <div class="trust-chip"><strong>Time</strong><span>Attendance logs</span></div>
                        <div class="trust-chip"><strong>Pay</strong><span>Payroll ready</span></div>
                    </div>

                    {{--
                    @if (! empty($sampleCredentials))
                        <div class="sample-credentials">
                            <p>{{ __('Sample credentials') }}</p>
                            @foreach ($sampleCredentials as $credential)
                                <div>
                                    <strong>{{ $credential['role'] }}</strong>
                                    <span>{{ $credential['email'] }}</span>
                                    <span>{{ __('Password:') }} {{ $credential['password'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    --}}
                </div>
            </section>
        </div>
    </main>
</body>
</html>
