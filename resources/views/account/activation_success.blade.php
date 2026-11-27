<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <title>{{ __('PerfectLum - Account activated') }}</title>
    @vite('resources/css/app.css')
    <style>
        :root {
            --bg: #171926;
            --panel: rgba(33, 36, 53, 0.88);
            --panel-border: rgba(173, 188, 255, 0.16);
            --text: #f5f7ff;
            --muted: #aab3cc;
            --accent: #6ee7b7;
            --accent-strong: #34d399;
            --accent-soft: rgba(52, 211, 153, 0.14);
            --glow: rgba(98, 164, 255, 0.28);
            --button: #f4f7fb;
            --button-text: #1f2937;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            overflow: hidden;
            color: var(--text);
            font-family: 'DM Sans Variable', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at top, rgba(131, 98, 255, 0.25), transparent 32%),
                radial-gradient(circle at 20% 80%, rgba(52, 211, 153, 0.16), transparent 28%),
                linear-gradient(160deg, #11131d 0%, #171926 48%, #1e2131 100%);
        }

        @media (min-width: 1024px) {
            body[data-compact-desktop] {
                zoom: 0.9;
                width: 111.111111vw;
                min-height: 111.111111vh;
            }

            body[data-compact-desktop] .shell { border-radius: 22px; }
            body[data-compact-desktop] .panel,
            body[data-compact-desktop] .mark { border-radius: 18px; }
            body[data-compact-desktop] .mark::before { border-radius: 14px; }
        }

        body::before,
        body::after {
            content: '';
            position: absolute;
            inset: auto;
            border-radius: 999px;
            filter: blur(12px);
            opacity: 0.75;
            pointer-events: none;
        }

        body::before {
            width: 340px;
            height: 340px;
            top: -110px;
            right: -80px;
            background: radial-gradient(circle, rgba(86, 123, 255, 0.28), transparent 68%);
        }

        body::after {
            width: 280px;
            height: 280px;
            left: -60px;
            bottom: -90px;
            background: radial-gradient(circle, rgba(52, 211, 153, 0.18), transparent 70%);
        }

        .shell {
            position: relative;
            width: min(92vw, 760px);
            padding: 26px;
            border-radius: 34px;
            background: linear-gradient(180deg, rgba(255,255,255,0.08), rgba(255,255,255,0.03));
            box-shadow: 0 28px 90px rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(10px);
        }

        .panel {
            position: relative;
            overflow: hidden;
            border-radius: 28px;
            border: 1px solid var(--panel-border);
            background: linear-gradient(180deg, rgba(32, 35, 51, 0.95), rgba(25, 28, 42, 0.92));
            padding: 42px 38px 32px;
        }

        .panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at top, rgba(111, 197, 255, 0.18), transparent 36%),
                linear-gradient(135deg, rgba(255,255,255,0.02), transparent 46%);
            pointer-events: none;
        }

        .eyebrow {
            position: relative;
            z-index: 1;
            margin-bottom: 18px;
            color: #90a0c6;
            font-family: 'DM Sans Variable', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .hero {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 96px 1fr;
            gap: 24px;
            align-items: center;
        }

        .mark {
            position: relative;
            width: 96px;
            height: 96px;
            display: grid;
            place-items: center;
            border-radius: 28px;
            background: linear-gradient(180deg, rgba(110, 231, 183, 0.16), rgba(110, 231, 183, 0.06));
            border: 1px solid rgba(110, 231, 183, 0.28);
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.03), 0 16px 36px rgba(52, 211, 153, 0.12);
        }

        .mark::before {
            content: '';
            position: absolute;
            inset: 12px;
            border-radius: 22px;
            border: 1px solid rgba(255,255,255,0.07);
        }

        .mark svg {
            width: 42px;
            height: 42px;
            stroke: var(--accent);
            stroke-width: 2.2;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
            animation: pop-in 0.65s ease-out both;
        }

        h1 {
            margin: 0;
            font-family: 'DM Sans Variable', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: clamp(30px, 4vw, 44px);
            line-height: 1.02;
            letter-spacing: -0.03em;
        }

        p.lead {
            margin: 12px 0 0;
            max-width: 520px;
            color: var(--muted);
            font-size: var(--type-section);
            line-height: 1.6;
        }

        .status-row {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 28px;
        }

        .pill,
        .countdown {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
            padding: 0 16px;
            border-radius: 999px;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0.02em;
        }

        .pill {
            color: #d8fff1;
            background: var(--accent-soft);
            border: 1px solid rgba(110, 231, 183, 0.25);
        }

        .countdown {
            color: #d9e3ff;
            background: rgba(112, 133, 184, 0.14);
            border: 1px solid rgba(149, 166, 210, 0.18);
        }

        .progress {
            position: relative;
            z-index: 1;
            margin-top: 24px;
            height: 8px;
            overflow: hidden;
            border-radius: 999px;
            background: rgba(120, 133, 168, 0.2);
        }

        .progress > span {
            display: block;
            height: 100%;
            width: 100%;
            transform-origin: left center;
            background: linear-gradient(90deg, var(--accent-strong), #67b8ff);
            box-shadow: 0 0 22px var(--glow);
            animation: shrink var(--redirect-seconds) linear forwards;
        }

        .actions {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 28px;
        }

        .button,
        .link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 0 20px;
            border-radius: 16px;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease, background 0.2s ease;
        }

        .button {
            color: var(--button-text);
            background: var(--button);
            font-weight: var(--type-weight-strong);
            box-shadow: 0 12px 30px rgba(255, 255, 255, 0.12);
        }

        .button:hover,
        .link:hover {
            transform: translateY(-1px);
        }

        .link {
            color: #d3dcf4;
            border: 1px solid rgba(156, 171, 209, 0.22);
            background: rgba(255,255,255,0.03);
            font-weight: var(--type-weight-strong);
        }

        .footer-note {
            position: relative;
            z-index: 1;
            margin-top: 18px;
            color: #8f9ab8;
            font-size: var(--type-caption);
            line-height: 1.5;
        }

        @keyframes shrink {
            from { transform: scaleX(1); }
            to { transform: scaleX(0); }
        }

        @keyframes pop-in {
            0% { transform: scale(0.8); opacity: 0; }
            65% { transform: scale(1.06); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }

        @media (max-width: 640px) {
            .shell {
                padding: 14px;
                border-radius: 24px;
            }

            .panel {
                padding: 28px 22px 24px;
                border-radius: 22px;
            }

            .hero {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .mark {
                width: 78px;
                height: 78px;
                border-radius: 22px;
            }

            p.lead {
                font-size: var(--type-body);
            }
        }
    </style>
</head>
<body data-compact-desktop style="--redirect-seconds: {{ max(1, (int) $redirectSeconds) }}s;">
    <main class="shell">
        <section class="panel">
            <div class="eyebrow">Activation complete</div>

            <div class="hero">
                <div class="mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M20 6 9 17l-5-5" />
                    </svg>
                </div>

                <div>
                    <h1>{{ __('Your workspace is ready') }}</h1>
                    <p class="lead">
                        {{ __('Your account has been activated successfully. We are preparing your session and will take you into PerfectLum in a moment.') }}
                    </p>
                </div>
            </div>

            <div class="status-row">
                <div class="pill">{{ __('Account activated successfully') }}</div>
                <div class="countdown">{{ __('Redirecting in') }} <strong id="redirect-count">{{ (int) $redirectSeconds }}</strong>s</div>
            </div>

            <div class="progress" aria-hidden="true">
                <span></span>
            </div>

            <div class="actions">
                <a class="button" href="{{ $redirectUrl }}">{{ __($redirectLabel) }}</a>
                <a class="link" href="{{ route('login') }}">{{ __('Return to sign in') }}</a>
            </div>

            <div class="footer-note">
                {{ __('If the page does not move automatically, use the button above to continue.') }}
            </div>
        </section>
    </main>

    <script>
        (function () {
            const redirectUrl = @json($redirectUrl);
            let seconds = {{ max(1, (int) $redirectSeconds) }};
            const count = document.getElementById('redirect-count');

            const interval = window.setInterval(() => {
                seconds -= 1;
                if (count) {
                    count.textContent = Math.max(seconds, 0);
                }

                if (seconds <= 0) {
                    window.clearInterval(interval);
                    window.location.replace(redirectUrl);
                }
            }, 1000);
        }());
    </script>
    @include('common.partials.enterprise-footer', ['variant' => 'auth'])
</body>
</html>
