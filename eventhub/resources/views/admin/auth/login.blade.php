<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin sign in · {{ config('app.name', 'EventHub') }}</title>
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('eventhub-theme');
                const prefersDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)').matches : false;
                document.documentElement.dataset.theme = saved || (prefersDark ? 'dark' : 'light');
            } catch (_) { document.documentElement.dataset.theme = 'light'; }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-showcase">
            <div class="brand brand-light">
                <span class="brand-mark">E</span>
                <span>event<span class="brand-muted">hub</span></span>
            </div>
            <div class="showcase-copy">
                <span class="eyebrow eyebrow-light">EVENT OPERATIONS PLATFORM</span>
                <h1>Bring every great event together.</h1>
                <p>Manage your events, keep registrations organized, and give every guest a seamless experience.</p>
            </div>
            <div class="showcase-bottom">
                <div class="orbit orbit-one"></div>
                <div class="orbit orbit-two"></div>
                <div class="orbit-core"><span>EH</span></div>
                <div class="showcase-caption"><span class="live-dot"></span> Your event workspace, in one place</div>
            </div>
        </section>

        <section class="login-panel">
            <button class="theme-toggle login-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"><span data-theme-icon>☾</span><span data-theme-label>Dark mode</span></button>
            <div class="login-panel-inner">
                <div class="mobile-brand brand">
                    <span class="brand-mark">E</span>
                    <span>event<span class="brand-muted">hub</span></span>
                </div>
                <span class="eyebrow">ADMINISTRATOR ACCESS</span>
                <h2>Welcome back</h2>
                <p class="muted-copy">Sign in to continue to your EventHub dashboard.</p>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error">
                        <strong>Sign-in unsuccessful</strong>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="auth-form">
                    @csrf
                    <div class="field-group">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@example.com" autocomplete="username" required autofocus>
                    </div>
                    <div class="field-group">
                        <div class="field-label-row"><label for="password">Password</label><span class="field-hint">Admin account only</span></div>
                        <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                    </div>
                    <label class="check-line"><input type="checkbox" name="remember" value="1"><span>Keep me signed in</span></label>
                    <button type="submit" class="button button-primary button-wide">Sign in to dashboard <span aria-hidden="true">→</span></button>
                </form>
                <p class="login-footnote"><span class="shield-icon">◇</span> Protected administrator sign-in · {{ config('app.name', 'EventHub') }}</p>
            </div>
        </section>
    </main>
</body>
</html>
