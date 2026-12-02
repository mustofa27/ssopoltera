<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — SSO Portal</title>
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --border-color: #cbd5e1;
            --font-sans: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: var(--font-sans);
            font-size: 14px;
            line-height: 1.5;
            background:
                radial-gradient(circle at 18% 20%, rgba(59, 130, 246, 0.24), transparent 42%),
                radial-gradient(circle at 82% 80%, rgba(99, 102, 241, 0.2), transparent 44%),
                linear-gradient(155deg, #0f172a 0%, #1e293b 55%, #0f172a 100%);
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
        }

        .login-shell {
            width: 100%;
            max-width: 430px;
        }

        .card {
            width: 100%;
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 18px;
            padding: 32px 28px 28px;
            box-shadow: 0 24px 60px rgba(2, 6, 23, 0.45);
        }

        .brand-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .brand-mark {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            margin: 0 auto 14px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.35);
        }

        .title {
            margin: 0 0 6px;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            color: var(--text-primary);
        }

        .muted {
            color: var(--text-muted);
            margin: 0;
            font-size: 13.5px;
        }

        .label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .input {
            width: 100%;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text-primary);
            background: #fff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .mb-14 { margin-bottom: 14px; }

        .btn {
            width: 100%;
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 11px 14px;
            color: #fff;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease, box-shadow 0.15s ease;
        }

        .btn:active { transform: translateY(0.5px); }
        .btn:focus-visible { outline: 2px solid #93c5fd; outline-offset: 2px; }

        .btn-ms {
            background: #ffffff;
            color: var(--text-primary);
            border-color: var(--border-color);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        .btn-ms:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .btn-login {
            background: var(--primary);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .btn-login:hover { background: var(--primary-hover); }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 500;
            margin: 20px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            font-size: 13.5px;
            color: var(--text-secondary);
        }

        .remember input[type="checkbox"] {
            accent-color: var(--primary);
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .pw-wrap { position: relative; }

        .eye {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            cursor: pointer;
            color: var(--text-muted);
            width: 32px;
            height: 32px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .eye:hover { background: #f1f5f9; color: var(--text-primary); }
        .eye svg { width: 18px; height: 18px; }
        .input.pw { padding-right: 44px; }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 11px 13px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 500;
        }

        .alert svg { width: 17px; height: 17px; min-width: 17px; margin-top: 1px; }

        .login-footer {
            text-align: center;
            margin-top: 16px;
            color: #94a3b8;
            font-size: 12px;
        }

        .hidden { display: none; }
    </style>
</head>
<body>
    <div class="login-shell">
        <div class="card">
            <div class="brand-header">
                <div class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </div>
                <h1 class="title">SSO Portal</h1>
                <p class="muted">Centralized campus identity &amp; single sign-on</p>
            </div>

            @if(session('error'))
                <div class="alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <a class="btn btn-ms" href="{{ route('auth.microsoft') }}">
                <svg width="18" height="18" viewBox="0 0 21 21" aria-hidden="true">
                    <rect x="1" y="1" width="9" height="9" fill="#f25022"/>
                    <rect x="11" y="1" width="9" height="9" fill="#7fba00"/>
                    <rect x="1" y="11" width="9" height="9" fill="#00a4ef"/>
                    <rect x="11" y="11" width="9" height="9" fill="#ffb900"/>
                </svg>
                <span>Continue with Microsoft 365</span>
            </a>

            <div class="divider">or sign in with local credentials</div>

            <form method="POST" action="{{ route('login.authenticate') }}">
                @csrf
                <div class="mb-14">
                    <label class="label" for="email">Email Address</label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@campus.ac.id" autocomplete="username" required autofocus>
                </div>

                <div class="mb-14">
                    <label class="label" for="password">Password</label>
                    <div class="pw-wrap">
                        <input class="input pw" id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button class="eye" type="button" onclick="togglePw()" aria-label="Toggle password visibility">
                            <svg id="eyeOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="eyeClosed" class="hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="remember">
                    <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <label for="remember">Keep me signed in</label>
                </div>

                <button class="btn btn-login" type="submit">Sign In</button>
            </form>
        </div>

        <p class="login-footer">Protected by centralized authentication &amp; audit logging</p>
    </div>

    <script>
        function togglePw() {
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');
            if (! input || ! eyeOpen || ! eyeClosed) {
                return;
            }

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eyeOpen.classList.toggle('hidden', show);
            eyeClosed.classList.toggle('hidden', ! show);
        }
    </script>
</body>
</html>
