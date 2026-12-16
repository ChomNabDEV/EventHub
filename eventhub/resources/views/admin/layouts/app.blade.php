<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $siteSettings?->organization_name ?: config('app.name', 'EventHub') }}</title>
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
    @stack('head')
</head>
<body class="app-body">
    <div class="app-shell">
        <aside class="sidebar" data-sidebar>
            <a href="{{ route('admin.dashboard') }}" class="brand sidebar-brand">
                @if ($siteSettings?->logo_path)
                    <img class="sidebar-brand-logo" src="{{ asset('storage/'.$siteSettings->logo_path) }}" alt="">
                @else
                    <span class="brand-mark">E</span>
                @endif
                <span>{{ $siteSettings?->organization_name ?: 'EventHub' }}</span>
            </a>
            <div class="workspace-label">WORKSPACE</div>
            <nav class="sidebar-nav" aria-label="Main navigation">
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><span class="nav-icon">▦</span><span>{{ __('messages.dashboard') }}</span></a>
                <a href="{{ route('admin.events.index') }}" class="nav-link {{ request()->routeIs('admin.events.*') ? 'active' : '' }}"><span class="nav-icon">▣</span><span>{{ __('messages.events') }}</span><span class="nav-count">{{ \App\Models\Event::count() }}</span></a>
                <a href="{{ route('admin.registrations.index') }}" class="nav-link {{ request()->routeIs('admin.registrations.*') ? 'active' : '' }}"><span class="nav-icon">♧</span><span>{{ __('messages.registrations') }}</span><span class="nav-count">{{ \App\Models\Registration::whereIn('status', ['registered', 'checked_in'])->count() }}</span></a>
                <a href="{{ route('admin.participants.index') }}" class="nav-link {{ request()->routeIs('admin.participants.*') ? 'active' : '' }}"><span class="nav-icon">◎</span><span>{{ __('messages.participants') }}</span></a>
                <a href="{{ route('admin.analytics.index') }}" class="nav-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}"><span class="nav-icon">▥</span><span>{{ __('messages.analytics') }}</span></a>
                <a href="{{ route('admin.categories.index') }}" class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"><span class="nav-icon">◇</span><span>{{ __('messages.categories') }}</span></a>
                <a href="{{ route('admin.settings.edit') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"><span class="nav-icon">⚙</span><span>{{ __('messages.settings') }}</span></a>
                <a href="{{ route('home') }}" class="nav-link" target="_blank" rel="noopener noreferrer"><span class="nav-icon">↗</span><span>{{ __('messages.view_website') }}</span></a>
                @if (auth()->user()->isSuperAdmin())<a href="{{ route('platform.dashboard') }}" class="nav-link {{ request()->routeIs('platform.*') ? 'active' : '' }}"><span class="nav-icon">⌘</span><span>Platform console</span></a>@endif
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-help"><div class="help-spark">✦</div><strong>Make it memorable.</strong><p>Your next great event starts here.</p></div>
                <div class="sidebar-profile">
                    <div class="avatar">{{ collect(explode(' ', auth()->user()->name))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</div>
                    <div class="profile-copy"><strong>{{ auth()->user()->name }}</strong><span>Administrator</span></div>
                    <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="icon-button logout-button" type="submit" title="Sign out" aria-label="Sign out">↗</button></form>
                </div>
            </div>
        </aside>
        <div class="app-main">
            <header class="topbar">
                <button class="icon-button mobile-menu-button" type="button" data-sidebar-toggle aria-label="Toggle menu">☰</button>
                <div class="breadcrumb"><span>Workspace</span><b>/</b><strong>@yield('breadcrumb', 'Overview')</strong></div>
                <div class="topbar-right">
                    <a class="language-toggle" href="{{ route('language.switch', app()->getLocale() === 'km' ? 'en' : 'km') }}" lang="{{ app()->getLocale() === 'km' ? 'en' : 'km' }}">{{ app()->getLocale() === 'km' ? 'EN' : 'ខ្មែរ' }}</a>
                    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch theme" aria-pressed="false"><span data-theme-icon>☾</span><span data-theme-label>Dark mode</span></button>
                    <span class="topbar-date">{{ now()->format('D, d M Y') }}</span>
                    <span class="topbar-avatar">{{ collect(explode(' ', auth()->user()->name))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</span>
                </div>
            </header>
            <main class="page-content">
                @if (session('success'))<div class="alert alert-success" role="status"><span>✓</span>{{ session('success') }}</div>@endif
                @if (session('error'))<div class="alert alert-error" role="alert"><span>!</span>{{ session('error') }}</div>@endif
                @if ($errors->any())<div class="alert alert-error" role="alert"><span>!</span><div><strong>Please review the form.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
                @yield('content')
            </main>
            <footer class="app-footer"><span>© {{ now()->year }} {{ $siteSettings?->organization_name ?: 'EventHub' }}</span><span>{{ $siteSettings?->tagline ?: 'Make every gathering count.' }}</span></footer>
        </div>
    </div>
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>
    @stack('scripts')
</body>
</html>
